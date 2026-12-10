<?php
/**
 * The one-send-per-order-event guard.
 *
 * @package Notivane_Order_Alerts
 */

defined( 'ABSPATH' ) || exit;

/**
 * Decides, atomically, whether one order event may be sent.
 *
 * The reservation is an option, not a table: `wp_options.option_name` is
 * unique, so `add_option()` succeeds for exactly one request and fails for
 * every other request that tries the same name at the same moment. That is the
 * atomic claim, and it is decided by the database, never by a read followed by
 * a write.
 *
 * The record holds a state and a time: `pending:<timestamp>` while the send is
 * in flight, `sent:<timestamp>` once the service answered 2xx with
 * success:true. A pending record older than PENDING_TTL is treated as abandoned
 * (the request that wrote it died) and may be taken over by one request, using
 * a conditional UPDATE on the old value. A failed send deletes its record, so
 * the same event can be retried at once.
 *
 * The option name carries a hash of the order, the event, the new status and the recipient, so
 * "order placed" and "order shipped" on the same order are two different
 * records and both are sent, an order that returns to an earlier status is a
 * new record too, and the same event arriving twice is the duplicate that is
 * stopped. The recipient is in the key because one event is sent once per number:
 * without it the first number would claim the event and every other number would
 * be suppressed, which is a lost notification. Options are written with autoload
 * off, so they are not loaded on every page.
 */
class W360N_Guard {

	/**
	 * Prefix every record shares, so cleanup can use one anchored LIKE.
	 */
	const PREFIX = 'w360n_seen_';

	/**
	 * One option holding every record that a run failed to move.
	 *
	 * One option, not one per record: the entries are pruned as they age, so a
	 * site whose claims keep failing does not leave a row behind for every
	 * event it ever handled.
	 */
	const MISS_OPTION = 'w360n_miss';

	/**
	 * Seconds an in-flight reservation may sit before it is treated as abandoned.
	 *
	 * Thirty minutes, not five: on a site that has Action Scheduler the send is
	 * queued and may run a few minutes after the claim was taken, and a claim
	 * that expired under it would be handed to a second request while the queued
	 * action was still on its way. Thirty minutes covers a delayed queue run and
	 * still frees a claim left by a request that died.
	 */
	const PENDING_TTL = 1800;

	/**
	 * Hours a delivered record is kept before cleanup removes it.
	 */
	const KEEP_HOURS = 48;

	/**
	 * Rows one sweep may delete.
	 */
	const BATCH = 200;

	/**
	 * Option that stops a second sweep in the same hour.
	 */
	const GATE = 'w360n_seen_swept';

	/**
	 * The option name for one order event.
	 *
	 * The order, the event and the new status are all in the hash: an order that
	 * goes from on-hold back to processing is a new event and must not be
	 * suppressed, while the same event arriving twice is the duplicate to stop.
	 *
	 * @param string $order_key Order number or id.
	 * @param string $event     Event key.
	 * @param string $status    New status of the order, when the event has one.
	 * @param string $recipient   Recipient JID this message is going to.
	 * @param string $integration Integration that produced the event, so two
	 *                            integrations reporting the same order do not
	 *                            silence each other.
	 * @return string Option name, or '' when there is no order to key on.
	 */
	public static function fingerprint( $order_key, $event, $status, $recipient, $integration = '' ) {
		$order_key = trim( (string) $order_key );

		if ( '' === $order_key ) {
			return '';
		}

		return self::PREFIX . md5( $order_key . '|' . (string) $event . '|' . trim( (string) $status ) . '|' . trim( (string) $recipient ) . '|' . trim( (string) $integration ) );
	}

	/**
	 * The network-level key for one order event, without the option-name prefix.
	 *
	 * The service stores this key for 24 hours and answers a repeated request with
	 * the first answer, so the key is what stops a second copy at the network
	 * level. It is the same hash the local guard uses, so the two agree on what
	 * "the same event" means: the order, the event, the status, the number and the
	 * integration.
	 *
	 * @param string $fingerprint Option name from fingerprint().
	 * @return string 32 lowercase hex characters, or '' when there is no event to
	 *                key on.
	 */
	public static function idempotency_key( $fingerprint ) {
		$fingerprint = (string) $fingerprint;

		if ( '' === $fingerprint || 0 !== strpos( $fingerprint, self::PREFIX ) ) {
			return '';
		}

		$key = substr( $fingerprint, strlen( self::PREFIX ) );

		return 1 === preg_match( '/^[0-9a-f]{32}$/', $key ) ? $key : '';
	}

	/**
	 * Try to claim one send.
	 *
	 * @param string $fingerprint Option name from fingerprint().
	 * @return array{state:string,token:string} state is 'reserved' when this
	 *         request may send, 'sent' when the event was already delivered,
	 *         'in_flight' when another request holds it, 'unknown' when an
	 *         earlier send may already have arrived, 'error' when the row
	 *         could not be written at all. token is what this
	 *         request must present again to prove the claim is still its own.
	 */
	public static function reserve( $fingerprint ) {
		global $wpdb;

		if ( '' === (string) $fingerprint ) {
			return array(
				'state' => 'reserved',
				'token' => '',
			);
		}

		$token = (string) wp_generate_password( 12, false, false );
		$value = 'pending:' . time() . ':' . $token;

		/*
		 * INSERT IGNORE, not add_option(). Since WordPress 6.0 add_option() runs
		 * "INSERT ... ON DUPLICATE KEY UPDATE" and returns true for an existing row
		 * whose stored value differs - and "pending:<time>" differs across a second
		 * boundary - so two concurrent requests would both believe they had
		 * reserved. INSERT IGNORE writes nothing when the name exists, and the
		 * affected-row count is what decides, so exactly one request can win.
		 */
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- inserting one row of the options table by exact name.
		$inserted = $wpdb->query(
			$wpdb->prepare(
				"INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no')",
				$fingerprint,
				$value
			)
		);

		/*
		 * The row was written behind the options cache, so the two entries
		 * WordPress would otherwise answer from are dropped before anything reads
		 * this option again.
		 */
		wp_cache_delete( $fingerprint, 'options' );
		wp_cache_delete( 'notoptions', 'options' );

		/*
		 * A database error is not a claim that already exists. $wpdb->query()
		 * returns false when the statement failed, and (int) false is 0, which
		 * used to fall through to the takeover step and come back as "in_flight":
		 * the event was then dropped silently. The caller is told the truth and
		 * decides; it never sends on an unproven claim, so a database error cannot
		 * produce a double send either.
		 */
		if ( false === $inserted ) {
			return array(
				'state' => 'error',
				'token' => '',
			);
		}

		if ( 1 === (int) $inserted ) {
			return array(
				'state' => 'reserved',
				'token' => $token,
			);
		}

		$stored = (string) get_option( $fingerprint, '' );

		if ( 0 === strpos( $stored, 'sent:' ) ) {
			return array(
				'state' => 'sent',
				'token' => '',
			);
		}

		$parts = explode( ':', $stored );
		$since = isset( $parts[1] ) ? (int) $parts[1] : 0;

		/*
		 * A claim marked unknown is final, not abandoned. The request that made it
		 * could not tell whether the message arrived, so it may already have been
		 * delivered; taking the claim over after the pending TTL would send the
		 * same event a second time, which is the double send this guard exists to
		 * stop. Only cleanup() removes it, after KEEP_HOURS.
		 */
		if ( isset( $parts[3] ) && 'unknown' === $parts[3] ) {
			return array(
				'state' => 'unknown',
				'token' => '',
			);
		}

		/*
		 * A claim waiting for a scheduled retry is held like any fresh claim: the
		 * retry is going to run, so a second copy of the event must not go out
		 * while it waits. Said here rather than left to the TTL test below, so the
		 * rule is visible where the states are decided. Once the window has passed
		 * with no retry run, the claim is abandoned like any other.
		 */
		if ( isset( $parts[3] ) && 'retry' === $parts[3] && $since > 0 && ( time() - $since ) <= self::PENDING_TTL ) {
			return array(
				'state' => 'in_flight',
				'token' => '',
			);
		}

		/*
		 * A claim that was handed to the queue carries the action id it was handed
		 * to, as a fourth segment "q<id>". When that action is no longer waiting -
		 * it failed, it was cancelled, it ran and finished without writing an
		 * outcome, or the queue dropped it - nothing is going to send this
		 * message, so the claim must not be held for the rest of the pending
		 * window. It is released here and the reservation is taken again, which is
		 * what lets a retry go out at once instead of being refused for thirty
		 * minutes by a queue that lost the message.
		 *
		 * A claim whose action is still pending or running is kept: releasing it
		 * would let a second copy of the same event be queued and both would run.
		 */
		if ( isset( $parts[3] ) && 0 === strpos( (string) $parts[3], 'q' ) && $since > 0 && ( time() - $since ) <= self::PENDING_TTL ) {
			$queue_state = W360N_Queue::action_state( (int) substr( (string) $parts[3], 1 ) );

			if ( in_array( $queue_state, array( 'failed', 'canceled', 'complete', 'missing' ), true ) ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- deleting one row of the options table by exact name and exact value.
				$released = $wpdb->query(
					$wpdb->prepare(
						"DELETE FROM {$wpdb->options} WHERE option_name = %s AND option_value = %s",
						$fingerprint,
						$stored
					)
				);

				wp_cache_delete( $fingerprint, 'options' );

				if ( 1 === (int) $released ) {
					// The lost claim is gone, so the insert above can succeed now.
					return self::reserve( $fingerprint );
				}
			}
		}

		if ( $since > 0 && ( time() - $since ) <= self::PENDING_TTL ) {
			return array(
				'state' => 'in_flight',
				'token' => '',
			);
		}

		/*
		 * An abandoned reservation: the request that made it never finished. The
		 * WHERE clause on the old value is what decides which single request takes
		 * it over, so two requests cannot both win. The new value carries this
		 * request's token, so the run that lost the takeover cannot later pass
		 * itself off as the owner.
		 */
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- updating one row of the options table by exact name.
		$taken = $wpdb->query(
			$wpdb->prepare(
				"UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND option_value = %s",
				$value,
				$fingerprint,
				$stored
			)
		);

		wp_cache_delete( $fingerprint, 'options' );

		return array(
			'state' => 1 === (int) $taken ? 'reserved' : 'in_flight',
			'token' => 1 === (int) $taken ? $token : '',
		);
	}

	/**
	 * Record which queued action holds a claim.
	 *
	 * Written as a fourth segment on the claim, "pending:<time>:<token>:q<id>",
	 * so the claim itself says where the message is waiting. reserve() reads it
	 * when a second attempt asks for the same event: an action that is gone,
	 * failed or finished without an outcome means the claim is not holding
	 * anything, and it is released instead of locking the event out.
	 *
	 * Only the run that holds the claim may write this, and only onto a claim
	 * that has no fourth segment yet.
	 *
	 * @param string $fingerprint Option name from fingerprint().
	 * @param string $token       Token the run got from reserve().
	 * @param int    $action_id   Action Scheduler action id the payload was queued as.
	 * @return bool Whether the claim was marked.
	 */
	public static function note_queue( $fingerprint, $token, $action_id ) {
		global $wpdb;

		$fingerprint = (string) $fingerprint;
		$action_id   = (int) $action_id;

		if ( '' === $fingerprint || $action_id <= 0 ) {
			return false;
		}

		$stored = (string) get_option( $fingerprint, '' );

		if ( 0 !== strpos( $stored, 'pending:' ) ) {
			return false;
		}

		$parts = explode( ':', $stored );

		if ( ! isset( $parts[2] ) || ! hash_equals( (string) $parts[2], (string) $token ) ) {
			return false;
		}

		if ( isset( $parts[3] ) && '' !== (string) $parts[3] ) {
			return false;
		}

		$value = $stored . ':q' . $action_id;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- updating one row of the options table by exact name and exact value.
		$updated = $wpdb->query(
			$wpdb->prepare(
				"UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND option_value = %s",
				$value,
				$fingerprint,
				$stored
			)
		);

		wp_cache_delete( $fingerprint, 'options' );

		return 1 === (int) $updated;
	}

	/**
	 * What state a claim is in right now, for the run that made it.
	 *
	 * The token matters: if the claim expired and another run took it over, the
	 * stored token is no longer this run's, so this run must not send. That is
	 * what stops a queued action and a takeover from both delivering.
	 *
	 * @param string $fingerprint Option name from fingerprint().
	 * @param string $token       Token this run got from reserve().
	 * @return string 'sent', 'pending', 'taken', 'expired', 'unknown' or 'none'.
	 *                A claim waiting for a scheduled retry reads as 'pending'.
	 */
	public static function claim_state( $fingerprint, $token = '' ) {
		if ( '' === (string) $fingerprint ) {
			return 'none';
		}

		$stored = (string) get_option( $fingerprint, '' );

		if ( 0 === strpos( $stored, 'sent:' ) ) {
			return 'sent';
		}

		if ( 0 !== strpos( $stored, 'pending:' ) ) {
			return 'none';
		}

		$parts        = explode( ':', $stored );
		$stored_token = isset( $parts[2] ) ? (string) $parts[2] : '';

		/*
		 * The outcome is unknown: the send may have arrived. That is its own
		 * state, not 'expired', because the pending TTL does not make it safe to
		 * send again. Only cleanup() clears it, after KEEP_HOURS.
		 */
		if ( isset( $parts[3] ) && 'unknown' === $parts[3] ) {
			return 'unknown';
		}

		if ( '' !== (string) $token && ! hash_equals( $stored_token, (string) $token ) ) {
			return 'taken';
		}

		$since = isset( $parts[1] ) ? (int) $parts[1] : 0;

		if ( $since > 0 && ( time() - $since ) > self::PENDING_TTL ) {
			return 'expired';
		}

		return 'pending';
	}

	/**
	 * Move a claim to its new state, if this run still holds it.
	 *
	 * owns() says what the record should hold; the UPDATE is what decides. Two
	 * runs that both believe they hold the claim cannot both move it, because the
	 * statement only matches the value this run wrote. A change of zero rows is
	 * recorded as "this run did not move the state" instead of being taken for
	 * success, so a lost claim is never written over.
	 *
	 * @param string $fingerprint Option name from fingerprint().
	 * @param string $token       Token the run got from reserve().
	 * @param string $new_value   Value the record should hold afterwards.
	 * @param string $to          Short name of the new state, for the log row.
	 * @return bool Whether this run moved the record.
	 */
	private static function transition( $fingerprint, $token, $new_value, $to ) {
		$fingerprint = (string) $fingerprint;
		$token       = (string) $token;

		if ( '' === $fingerprint || ! self::owns( $fingerprint, $token ) ) {
			self::note_not_transition( $fingerprint, $to );
			return false;
		}

		global $wpdb;

		$expected = (string) get_option( $fingerprint, '' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- conditional move of one of this plugin's own options; the cache is cleared right after.
		$changed = $wpdb->query(
			$wpdb->prepare(
				"UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND option_value = %s",
				(string) $new_value,
				$fingerprint,
				$expected
			)
		);

		wp_cache_delete( $fingerprint, 'options' );

		if ( 1 !== (int) $changed ) {
			self::note_not_transition( $fingerprint, $to );
			return false;
		}

		return true;
	}

	/**
	 * Record that this run did not move a claim.
	 *
	 * The row is skipped, not sent: nothing was written and nothing was sent. It
	 * exists so a lost claim is visible in the log instead of passing as success.
	 *
	 * @param string $fingerprint Option name from fingerprint().
	 * @param string $to          Short name of the state that was not reached.
	 * @return void
	 */
	private static function note_not_transition( $fingerprint, $to ) {
		if ( ! class_exists( 'W360N_Log' ) ) {
			return;
		}

		/*
		 * The misses are counted per record. One miss is a run that lost its
		 * claim; two misses on the same record in normal use would mean the same
		 * send can be attempted twice, which is a real repeat path and not a
		 * race. Every record used to get an option of its own that nothing ever
		 * removed, so a failing site left one row in the options table per event
		 * for good. They are one option now, each entry carrying when it was
		 * last seen, pruned to KEEP_HOURS on write and removed by cleanup() and
		 * by uninstall.
		 */
		$id   = substr( md5( (string) $fingerprint ), 0, 20 );
		$now  = time();
		$cut  = $now - ( self::KEEP_HOURS * HOUR_IN_SECONDS );
		$all  = get_option( self::MISS_OPTION, array() );

		if ( ! is_array( $all ) ) {
			$all = array();
		}

		foreach ( $all as $key => $entry ) {
			if ( ! is_array( $entry ) || (int) ( isset( $entry['at'] ) ? $entry['at'] : 0 ) < $cut ) {
				unset( $all[ $key ] );
			}
		}

		$all[ $id ] = array(
			'count' => ( isset( $all[ $id ]['count'] ) ? (int) $all[ $id ]['count'] : 0 ) + 1,
			'at'    => $now,
		);

		// A cap on the map itself, so a burst of failures cannot grow it without end.
		if ( count( $all ) > 200 ) {
			$all = array_slice( $all, -200, null, true );
		}

		update_option( self::MISS_OPTION, $all, 'no' );

		W360N_Log::add(
			array(
				'integration' => 'core',
				'event'       => 'claim',
				'recipient'   => '',
				'status'      => 'skipped',
				'attempts'    => 1,
				'message'     => '',
				/* translators: %s: the state the record was not moved to. */
				'response'    => sprintf( __( 'The record was not moved to %s: this run no longer holds it, so nothing was changed.', 'notivane-order-alerts' ), (string) $to ),
				'device'      => '',
				'campaign_id' => '',
				'http_code'   => 0,
				'context'     => wp_json_encode(
					array(
						'record' => substr( (string) $fingerprint, 0, 80 ),
						'misses' => isset( $all[ $id ]['count'] ) ? (int) $all[ $id ]['count'] : 0,
					)
				),
			)
		);
	}

	/**
	 * Whether this run still owns the claim it is about to change.
	 *
	 * The token in the claim is the proof. A run that lost the claim (it expired
	 * and another request took it over) must not write anything: marking someone
	 * else's claim as sent would lose that message, and releasing it would let it
	 * go out twice.
	 *
	 * @param string $fingerprint Option name from fingerprint().
	 * @param string $token       Token the run got from reserve().
	 * @return bool
	 */
	private static function owns( $fingerprint, $token ) {
		$token = (string) $token;

		if ( '' === $token ) {
			return false;
		}

		$stored = (string) get_option( (string) $fingerprint, '' );

		if ( 0 !== strpos( $stored, 'pending:' ) ) {
			return false;
		}

		$parts        = explode( ':', $stored );
		$stored_token = isset( $parts[2] ) ? (string) $parts[2] : '';

		return '' !== $stored_token && hash_equals( $stored_token, $token );
	}

	/**
	 * Mark a reservation as delivered. Called only after a 2xx with success:true.
	 *
	 * @param string $fingerprint Option name from fingerprint().
	 * @param string $token       Token the run got from reserve().
	 * @return void
	 */
	public static function mark_sent( $fingerprint, $token ) {
		self::transition( $fingerprint, $token, 'sent:' . time(), 'sent' );
	}

	/**
	 * Mark a reservation whose outcome is unknown, and keep it in place.
	 *
	 * A request that timed out may already have delivered the message. Giving
	 * the claim back would let the next attempt at the same event send the
	 * message again, so the claim stays and is marked unknown: every later
	 * attempt finds it taken. The timestamp is refreshed so the record is not
	 * taken over as abandoned while the message may still be in flight.
	 *
	 * @param string $fingerprint Option name from fingerprint().
	 * @param string $token       Token the run got from reserve().
	 * @return void
	 */
	public static function mark_unknown( $fingerprint, $token ) {
		$stored = (string) get_option( (string) $fingerprint, '' );

		if ( 0 !== strpos( $stored, 'pending:' ) ) {
			self::note_not_transition( (string) $fingerprint, 'unknown' );
			return;
		}

		$parts = explode( ':', $stored );
		$own   = isset( $parts[2] ) ? (string) $parts[2] : '';

		self::transition( $fingerprint, $token, 'pending:' . time() . ':' . $own . ':unknown', 'unknown' );
	}

	/**
	 * Mark a reservation as waiting for a scheduled retry.
	 *
	 * The token is kept, so the retry that runs later still owns the claim and
	 * claim_state() answers pending for it. The timestamp is refreshed, because
	 * the pending window is counted from here and the retry has to fit inside it.
	 *
	 * @param string $fingerprint Option name from fingerprint().
	 * @param string $token       Token the run got from reserve().
	 * @return void
	 */
	public static function mark_retry( $fingerprint, $token ) {
		$stored = (string) get_option( (string) $fingerprint, '' );

		if ( 0 !== strpos( $stored, 'pending:' ) ) {
			self::note_not_transition( (string) $fingerprint, 'retry' );
			return;
		}

		$parts = explode( ':', $stored );
		$own   = isset( $parts[2] ) ? (string) $parts[2] : '';

		self::transition( $fingerprint, $token, 'pending:' . time() . ':' . $own . ':retry', 'retry' );
	}

	/**
	 * Give a reservation back, so a failed send can be retried at once.
	 *
	 * The pending TTL is the safety net behind this: if the delete itself never
	 * runs (a fatal, a killed request), the record expires on its own.
	 *
	 * @param string $fingerprint Option name from fingerprint().
	 * @param string $token       Token the run got from reserve().
	 * @return void
	 */
	public static function release( $fingerprint, $token ) {
		$fingerprint = (string) $fingerprint;

		if ( '' === $fingerprint || ! self::owns( $fingerprint, $token ) ) {
			self::note_not_transition( $fingerprint, 'released' );
			return;
		}

		global $wpdb;

		$expected = (string) get_option( $fingerprint, '' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- conditional delete of one of this plugin's own options; the cache is cleared right after.
		$deleted = $wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name = %s AND option_value = %s",
				$fingerprint,
				$expected
			)
		);

		wp_cache_delete( $fingerprint, 'options' );

		if ( 1 !== (int) $deleted ) {
			self::note_not_transition( $fingerprint, 'released' );
		}
	}

	/**
	 * Remove records older than KEEP_HOURS.
	 *
	 * Anchored LIKE on the prefix, so the index on option_name is used.
	 *
	 * The timestamp is the second segment, not the last one. A claim is stored as
	 * "pending:<time>:<token>", where the last segment is the token, so reading
	 * the last segment gave a token, cast it to 0 and deleted claims that were
	 * still running. Taking the first two segments and then the second one reads
	 * "pending:<time>" and "sent:<time>" correctly.
	 *
	 * @return int Rows removed.
	 */
	public static function cleanup() {
		global $wpdb;

		$cutoff = time() - ( self::KEEP_HOURS * HOUR_IN_SECONDS );
		// esc_like() escapes the underscore, which LIKE would otherwise read as
		// "any single character" and match options this plugin never wrote.
		$like = $wpdb->esc_like( self::PREFIX ) . '%';

		/*
		 * A batch, not one big delete: this can run inside a request that placed
		 * an order, so it never holds the options table for long. The next sweep
		 * takes the next batch.
		 */
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- removing this plugin's own options, prefix is a constant.
		$deleted = $wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s AND CAST( SUBSTRING_INDEX( SUBSTRING_INDEX( option_value, ':', 2 ), ':', -1 ) AS UNSIGNED ) < %d LIMIT %d",
				$like,
				$cutoff,
				self::BATCH
			)
		);

		/*
		 * The misses kept in one option are pruned on write, and the option is
		 * removed here once nothing is left, so cleanup leaves nothing behind
		 * either.
		 */
		$misses = get_option( self::MISS_OPTION, array() );

		if ( is_array( $misses ) ) {
			$kept = array();

			foreach ( $misses as $key => $entry ) {
				if ( is_array( $entry ) && (int) ( isset( $entry['at'] ) ? $entry['at'] : 0 ) >= $cutoff ) {
					$kept[ $key ] = $entry;
				}
			}

			if ( $kept ) {
				update_option( self::MISS_OPTION, $kept, 'no' );
			} else {
				delete_option( self::MISS_OPTION );
			}
		}

		return is_numeric( $deleted ) ? (int) $deleted : 0;
	}

	/**
	 * Run cleanup now and then, so it does not depend on WP-Cron.
	 *
	 * WP-Cron only runs when a site is visited, so a low-traffic shop could let
	 * these records pile up for weeks. One event in fifty triggers a sweep, and
	 * an hourly option stops a busy shop from sweeping on every order.
	 *
	 * @return void
	 */
	public static function maybe_cleanup() {
		/*
		 * The gate is read before the roll, so a burst of ten simultaneous
		 * requests cannot all decide to sweep: the first one sets the transient
		 * and the other nine see it. The roll then keeps the work rare on a busy
		 * shop; the transient alone would still sweep once an hour.
		 */
		if ( false !== get_transient( self::GATE ) ) {
			return;
		}

		if ( 1 !== wp_rand( 1, 50 ) ) {
			return;
		}

		set_transient( self::GATE, 1, HOUR_IN_SECONDS );
		self::cleanup();
	}
}
