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
	 * Try to claim one send.
	 *
	 * @param string $fingerprint Option name from fingerprint().
	 * @return array{state:string,token:string} state is 'reserved' when this
	 *         request may send, 'sent' when the event was already delivered,
	 *         'in_flight' when another request holds it, 'error' when the row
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
	 * What state a claim is in right now, for the run that made it.
	 *
	 * The token matters: if the claim expired and another run took it over, the
	 * stored token is no longer this run's, so this run must not send. That is
	 * what stops a queued action and a takeover from both delivering.
	 *
	 * @param string $fingerprint Option name from fingerprint().
	 * @param string $token       Token this run got from reserve().
	 * @return string 'sent', 'pending', 'taken', 'expired' or 'none'.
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
	 * Mark a reservation as delivered. Called only after a 2xx with success:true.
	 *
	 * @param string $fingerprint Option name from fingerprint().
	 * @return void
	 */
	public static function mark_sent( $fingerprint ) {
		if ( '' === (string) $fingerprint ) {
			return;
		}

		update_option( $fingerprint, 'sent:' . time(), 'no' );
	}

	/**
	 * Give a reservation back, so a failed send can be retried at once.
	 *
	 * The pending TTL is the safety net behind this: if the delete itself never
	 * runs (a fatal, a killed request), the record expires on its own.
	 *
	 * @param string $fingerprint Option name from fingerprint().
	 * @return void
	 */
	public static function release( $fingerprint ) {
		if ( '' === (string) $fingerprint ) {
			return;
		}

		delete_option( $fingerprint );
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
