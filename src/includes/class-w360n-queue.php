<?php
/**
 * The queue a send waits in, and how to read its health.
 *
 * @package Notivane_Order_Alerts
 */

defined( 'ABSPATH' ) || exit;

/**
 * Reads the state of the queue a queued send waits in.
 *
 * A site that ships Action Scheduler (WooCommerce brings it) hands a send to
 * that queue; every other site sends in the request that saw the event, and a
 * delayed retry waits on WP-Cron instead. This class answers the three
 * questions the screens and the guard need: whether one action is still
 * waiting, how many are waiting, and whether any of them was due already and
 * has not run.
 *
 * The scheduled time is what separates a broken queue from a working one, not
 * the age of the action. A delayed send scheduled for a minute from now is a
 * message doing what it was told; an action whose time has passed is a queue
 * that is not running. Only the second one is counted as a problem.
 */
class W360N_Queue {

	/**
	 * Whether the site has the Action Scheduler functions the plugin queues with.
	 *
	 * @return bool
	 */
	public static function available() {
		return function_exists( 'as_enqueue_async_action' );
	}

	/**
	 * Action Scheduler's own table, for the current site.
	 *
	 * @return string
	 */
	private static function table() {
		global $wpdb;

		return $wpdb->prefix . 'actionscheduler_actions';
	}

	/**
	 * Whether that table exists on this site.
	 *
	 * Asked once per request: the answer cannot change inside one request, and
	 * the query is a schema lookup that has no reason to run twice.
	 *
	 * @return bool
	 */
	private static function has_table() {
		global $wpdb;

		static $has = null;

		if ( null === $has ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- a schema lookup on Action Scheduler's table, which has no API for this.
			$found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', self::table() ) );
			$has   = ( self::table() === (string) $found );
		}

		return (bool) $has;
	}

	/**
	 * The state of one queued action.
	 *
	 * @param int $action_id Action Scheduler action id.
	 * @return string 'pending', 'in-progress', 'complete', 'failed', 'canceled',
	 *                'missing' when the queue no longer has that action, or an
	 *                empty string when the queue cannot be read at all.
	 */
	public static function action_state( $action_id ) {
		global $wpdb;

		$action_id = (int) $action_id;

		/*
		 * An unreadable queue is not an answer. Returning "missing" here would
		 * let the guard release a claim whose action may still be waiting, so a
		 * site without the table reads as "cannot say" and the claim is kept.
		 */
		if ( $action_id <= 0 || ! self::has_table() ) {
			return '';
		}

		$table = self::table();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Action Scheduler's table, name built from $wpdb->prefix; the value is prepared.
		$status = $wpdb->get_var( $wpdb->prepare( "SELECT status FROM {$table} WHERE action_id = %d", $action_id ) );

		return null === $status ? 'missing' : (string) $status;
	}

	/**
	 * What the queue looks like right now.
	 *
	 * @return array{store:string,pending:int,in_progress:int,due:int,oldest_due:int,next_at:string}
	 *         store is 'action-scheduler', 'wp-cron' or 'none'; due counts only
	 *         the actions whose scheduled time has passed; oldest_due is the age
	 *         in seconds of the oldest of those, 0 when none is due; next_at is
	 *         the next future scheduled time in GMT, empty when none is waiting.
	 */
	public static function health() {
		global $wpdb;

		$health = array(
			'store'       => 'none',
			'pending'     => 0,
			'in_progress' => 0,
			'due'         => 0,
			'oldest_due'  => 0,
			'next_at'     => '',
		);

		if ( self::available() && self::has_table() ) {
			$table = self::table();
			$now   = gmdate( 'Y-m-d H:i:s' );

			$health['store'] = 'action-scheduler';

			/*
			 * The hook is part of the question, not a detail: the Action Scheduler
			 * table is shared. Every plugin that uses it writes there, and
			 * WooCommerce alone schedules actions for subscriptions, memberships and
			 * its own updates. Without this filter, pending, due and oldest_due
			 * count other plugins' work, and a stuck action of theirs raises the
			 * alarm on a shop whose own sends are fine: the false alarm that gets a
			 * health check switched off and never switched back on. The WP-Cron
			 * branch below asks the same question of the same hook, so both branches
			 * now answer it the same way.
			 */
			$hook = W360N_Events::QUEUE_HOOK;

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Action Scheduler's table, name built from $wpdb->prefix; every value is prepared.
			$row = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT
						SUM( CASE WHEN status = 'pending' THEN 1 ELSE 0 END ) AS pending,
						SUM( CASE WHEN status = 'in-progress' THEN 1 ELSE 0 END ) AS in_progress,
						SUM( CASE WHEN status = 'pending' AND scheduled_date_gmt <= %s THEN 1 ELSE 0 END ) AS due,
						MIN( CASE WHEN status = 'pending' AND scheduled_date_gmt <= %s THEN scheduled_date_gmt END ) AS oldest_due,
						MIN( CASE WHEN status = 'pending' AND scheduled_date_gmt > %s THEN scheduled_date_gmt END ) AS next_at
					FROM {$table}
					WHERE hook = %s",
					$now,
					$now,
					$now,
					$hook
				),
				ARRAY_A
			);

			if ( is_array( $row ) ) {
				$health['pending']     = (int) $row['pending'];
				$health['in_progress'] = (int) $row['in_progress'];
				$health['due']         = (int) $row['due'];

				if ( ! empty( $row['oldest_due'] ) ) {
					$since = strtotime( (string) $row['oldest_due'] . ' UTC' );

					if ( false !== $since ) {
						$health['oldest_due'] = max( 0, time() - (int) $since );
					}
				}

				if ( ! empty( $row['next_at'] ) ) {
					$health['next_at'] = (string) $row['next_at'];
				}
			}

			return $health;
		}

		/*
		 * No Action Scheduler: a delayed retry is a WP-Cron event on the same
		 * hook, so the same question is asked of the cron array. The two are
		 * read the same way: an event whose time has passed and that is still
		 * listed has not run.
		 */
		if ( function_exists( '_get_cron_array' ) ) {
			$cron = _get_cron_array();
			$now  = time();

			if ( is_array( $cron ) ) {
				foreach ( $cron as $timestamp => $hooks ) {
					if ( ! isset( $hooks[ W360N_Events::QUEUE_HOOK ] ) || ! is_array( $hooks[ W360N_Events::QUEUE_HOOK ] ) ) {
						continue;
					}

					$count = count( $hooks[ W360N_Events::QUEUE_HOOK ] );

					$health['store']    = 'wp-cron';
					$health['pending'] += $count;

					if ( (int) $timestamp <= $now ) {
						$health['due'] += $count;

						$age = $now - (int) $timestamp;

						if ( $age > $health['oldest_due'] ) {
							$health['oldest_due'] = $age;
						}
					} elseif ( '' === $health['next_at'] ) {
						$health['next_at'] = gmdate( 'Y-m-d H:i:s', (int) $timestamp );
					}
				}
			}
		}

		return $health;
	}
}
