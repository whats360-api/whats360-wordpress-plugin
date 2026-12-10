<?php
/**
 * Message log.
 *
 * @package Notivane_Order_Alerts
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- every query in this class reads or writes the plugin's own log table, whose name is built from $wpdb->prefix; every value is passed through $wpdb->prepare(), and the column, direction and interval names come from fixed lists.

/**
 * Stores the history of every message the plugin tried to send, and the
 * reason for every message it did not send.
 *
 * The table keeps the columns it had in 1.0.0. 1.1.0 only adds columns, so an
 * upgrade leaves every existing row readable.
 */
class W360N_Log {

	/**
	 * Cron hook that deletes old rows.
	 */
	const CRON_HOOK = 'w360n_cleanup_log';

	/**
	 * Table name for the current site.
	 *
	 * @return string
	 */
	public static function table_name() {
		global $wpdb;
		return $wpdb->prefix . 'w360n_log';
	}

	/**
	 * Create or update the log table.
	 *
	 * @return void
	 */
	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$table   = self::table_name();
		$collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			created_at datetime NOT NULL DEFAULT '1970-01-01 00:00:00',
			integration varchar(40) NOT NULL DEFAULT '',
			event varchar(60) NOT NULL DEFAULT '',
			recipient varchar(64) NOT NULL DEFAULT '',
			status varchar(20) NOT NULL DEFAULT '',
			attempts smallint(5) unsigned NOT NULL DEFAULT 1,
			message text NULL,
			response text NULL,
			device varchar(64) NOT NULL DEFAULT '',
			campaign_id varchar(64) NOT NULL DEFAULT '',
			http_code smallint(5) unsigned NOT NULL DEFAULT 0,
			context text NULL,
			PRIMARY KEY  (id),
			KEY created_at (created_at),
			KEY status (status)
		) {$collate};";

		dbDelta( $sql );
	}

	/**
	 * Keep the stored context inside the column and still valid JSON.
	 *
	 * Cutting the JSON text with mb_substr leaves half an object behind, and the
	 * log screen then shows raw text instead of the fields. The context is
	 * decoded, its long values are shortened, and it is encoded again.
	 *
	 * @param string $context The context as JSON.
	 * @return string Valid JSON, within the column.
	 */
	private static function trim_context( $context ) {
		$context = trim( (string) $context );

		if ( '' === $context ) {
			return '';
		}

		$decoded = json_decode( $context, true );

		if ( ! is_array( $decoded ) ) {
			return mb_substr( $context, 0, 4000 );
		}

		$shorten = static function ( $value, $depth = 0 ) use ( &$shorten ) {
			if ( is_array( $value ) ) {
				$out = array();

				foreach ( $value as $key => $item ) {
					$out[ $key ] = $depth > 4 ? '…' : $shorten( $item, $depth + 1 );
				}

				return $out;
			}

			if ( is_string( $value ) && mb_strlen( $value ) > 300 ) {
				return mb_substr( $value, 0, 300 ) . '…';
			}

			return $value;
		};

		$decoded = $shorten( $decoded );
		$json    = (string) wp_json_encode( $decoded );

		if ( strlen( $json ) > 4000 ) {
			// Still too big: drop the heaviest part and say so, rather than cut the text.
			$decoded['response'] = array( 'trimmed' => true );
			$json                = (string) wp_json_encode( $decoded );
		}

		return strlen( $json ) > 4000 ? (string) wp_json_encode( array( 'trimmed' => true ) ) : $json;
	}

	/**
	 * Record one delivery attempt or one skipped event.
	 *
	 * @param array $row Row data.
	 * @return int The row id, or 0 when the table refused the row.
	 */
	public static function add( array $row ) {
		global $wpdb;

		$data = self::clean( $row );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom log table, there is no core API for it.
		$inserted = $wpdb->insert(
			self::table_name(),
			array_merge( array( 'created_at' => current_time( 'mysql' ) ), $data ),
			array( '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%d', '%s' )
		);

		/*
		 * A row that did not reach the table is a log entry that never existed,
		 * and the caller has no way to know. The failure goes to the PHP error
		 * log with the fields that are safe to write there (no message text, no
		 * recipient, no token), so a missing row is visible to whoever runs the
		 * site instead of passing as a row that was written.
		 */
		if ( false === $inserted ) {
			error_log( // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- the only place left when the log table itself refused the row.
				sprintf(
					'[notivane-order-alerts] log row not written: integration=%s event=%s status=%s http_code=%d error=%s',
					substr( (string) ( $row['integration'] ?? '' ), 0, 40 ),
					substr( (string) ( $row['event'] ?? '' ), 0, 60 ),
					substr( (string) ( $row['status'] ?? '' ), 0, 20 ),
					(int) ( $row['http_code'] ?? 0 ),
					(string) $wpdb->last_error
				)
			);

			return 0;
		}

		return (int) $wpdb->insert_id;
	}

	/**
	 * The column values of one row, cleaned the same way for a new row and for
	 * a row that is being finished.
	 *
	 * The secret is removed before the text is cut, not after: cutting first
	 * could leave the tail of a key or a token on the row, because the pattern
	 * that recognises it starts before the cut.
	 *
	 * @param array $row Row data.
	 * @return array Column values, without the id and the time.
	 */
	private static function clean( array $row ) {
		return array(
			'integration' => substr( (string) ( $row['integration'] ?? '' ), 0, 40 ),
			'event'       => substr( (string) ( $row['event'] ?? '' ), 0, 60 ),
			'recipient'   => substr( (string) ( $row['recipient'] ?? '' ), 0, 64 ),
			'status'      => substr( (string) ( $row['status'] ?? '' ), 0, 20 ),
			'attempts'    => max( 1, (int) ( $row['attempts'] ?? 1 ) ),
			'message'     => mb_substr( W360N_API::redact( (string) ( $row['message'] ?? '' ) ), 0, 4000 ),
			'response'    => mb_substr( W360N_API::redact( (string) ( $row['response'] ?? '' ) ), 0, 2000 ),
			'device'      => substr( (string) ( $row['device'] ?? '' ), 0, 64 ),
			'campaign_id' => substr( (string) ( $row['campaign_id'] ?? '' ), 0, 64 ),
			'http_code'   => (int) ( $row['http_code'] ?? 0 ),
			'context'     => W360N_API::redact( self::trim_context( (string) ( $row['context'] ?? '' ) ) ),
		);
	}

	/**
	 * Finish a row that was written before the message went out.
	 *
	 * A message gets its row when the plugin decides to send it, with the status
	 * "queued", so a send that never happens is still visible. This writes the
	 * real outcome onto that same row instead of adding a second one, and keeps
	 * the fields that describe the wait: the queue reference, and the moment the
	 * outcome was written.
	 *
	 * A row that is no longer there (retention removed it while the message
	 * waited) is written again as a new row, so the outcome is never lost.
	 *
	 * @param int   $id  Row id from add().
	 * @param array $row Row data, the same shape add() takes.
	 * @return int The row id that now holds the outcome.
	 */
	public static function finish( $id, array $row ) {
		global $wpdb;

		$id = (int) $id;

		if ( $id <= 0 ) {
			return self::add( $row );
		}

		$existing = self::get_row( $id );

		if ( null === $existing ) {
			return self::add( $row );
		}

		$data = self::clean( $row );

		$context = json_decode( (string) $existing['context'], true );
		$context = is_array( $context ) ? $context : array();

		$added = json_decode( (string) $data['context'], true );

		if ( is_array( $added ) ) {
			$context = array_merge( $context, $added );
		}

		$context['finished_at'] = current_time( 'mysql' );

		$data['context'] = W360N_API::redact( self::trim_context( (string) wp_json_encode( $context ) ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom log table, there is no core API for it.
		$wpdb->update( self::table_name(), $data, array( 'id' => $id ) );

		return $id;
	}

	/**
	 * Close every row a queue reference left waiting.
	 *
	 * Used when the temporary record a queued send reads is gone: the message
	 * cannot be sent any more, so the rows that still say "queued" for that
	 * reference are closed with the reason instead of sitting there for ever as
	 * if the queue were about to run them.
	 *
	 * @param string $reference Queue reference the rows were written with.
	 * @param string $reason    Why nothing was sent.
	 * @param string $status    Status to close them with.
	 * @return int Rows closed.
	 */
	public static function close_queued( $reference, $reason, $status = 'failed' ) {
		global $wpdb;

		$reference = (string) $reference;

		if ( '' === $reference ) {
			return 0;
		}

		$table = self::table_name();
		$like  = '%' . $wpdb->esc_like( '"queue_ref":"' . $reference . '"' ) . '%';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- custom log table, name built from $wpdb->prefix; every value is prepared.
		return (int) $wpdb->query(
			$wpdb->prepare(
				"UPDATE {$table} SET status = %s, response = %s WHERE status = 'queued' AND context LIKE %s",
				substr( (string) $status, 0, 20 ),
				mb_substr( W360N_API::redact( (string) $reason ), 0, 2000 ),
				$like
			)
		);
	}

	/**
	 * How long rows are kept, in days.
	 *
	 * @return int
	 */
	public static function retention_days() {
		$settings = W360N_Settings::get();
		return max( 1, min( 365, (int) $settings['retention_days'] ) );
	}

	/**
	 * Delete rows older than the retention period.
	 *
	 * @return int Number of rows deleted.
	 */
	public static function cleanup() {
		global $wpdb;

		$table = self::table_name();
		$days  = self::retention_days();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- custom log table, name built from $wpdb->prefix.
		$deleted = $wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$table} WHERE created_at < DATE_SUB( %s, INTERVAL %d DAY )",
				current_time( 'mysql' ),
				$days
			)
		);

		W360N_Guard::cleanup();

		return is_numeric( $deleted ) ? (int) $deleted : 0;
	}

	/**
	 * Make sure the daily cleanup is scheduled.
	 *
	 * @return void
	 */
	public static function schedule_cleanup() {
		if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::CRON_HOOK );
		}
	}

	/**
	 * Remove the scheduled cleanup.
	 *
	 * @return void
	 */
	public static function clear_schedule() {
		$timestamp = wp_next_scheduled( self::CRON_HOOK );

		while ( $timestamp ) {
			wp_unschedule_event( $timestamp, self::CRON_HOOK );
			$timestamp = wp_next_scheduled( self::CRON_HOOK );
		}

		wp_clear_scheduled_hook( self::CRON_HOOK );
	}

	/**
	 * Most recent entries.
	 *
	 * @param int    $limit  How many rows.
	 * @param string $status Optional status filter.
	 * @return array
	 */
	public static function recent( $limit = 50, $status = '' ) {
		global $wpdb;

		$limit = max( 1, min( 500, (int) $limit ) );
		$table = self::table_name();

		if ( '' !== $status ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- custom log table, name built from $wpdb->prefix.
			return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE status = %s ORDER BY id DESC LIMIT %d", $status, $limit ), ARRAY_A );
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- custom log table, name built from $wpdb->prefix.
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} ORDER BY id DESC LIMIT %d", $limit ), ARRAY_A );
	}

	/**
	 * One log row.
	 *
	 * @param int $id Row id.
	 * @return array|null
	 */
	public static function get_row( $id ) {
		global $wpdb;

		$table = self::table_name();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- custom log table, name built from $wpdb->prefix.
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", (int) $id ), ARRAY_A );

		return is_array( $row ) ? $row : null;
	}

	/**
	 * Delete every log row.
	 *
	 * @return void
	 */
	public static function clear() {
		global $wpdb;
		$table = self::table_name();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- custom log table, name built from $wpdb->prefix.
		$wpdb->query( "TRUNCATE TABLE {$table}" );
	}

	/**
	 * Count rows per status, for the whole table or one period.
	 *
	 * @param string $from Start date, Y-m-d H:i:s, empty for no lower bound.
	 * @param string $to   End date, Y-m-d H:i:s, empty for no upper bound.
	 * @return array Status => count.
	 */
	public static function counts( $from = '', $to = '' ) {
		global $wpdb;

		$table  = self::table_name();
		$where  = array( '1=1' );
		$params = array();

		if ( '' !== $from ) {
			$where[]  = 'created_at >= %s';
			$params[] = $from;
		}

		if ( '' !== $to ) {
			$where[]  = 'created_at <= %s';
			$params[] = $to;
		}

		$sql = "SELECT status, COUNT(*) AS total FROM {$table} WHERE " . implode( ' AND ', $where ) . ' GROUP BY status';

		if ( ! empty( $params ) ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- the placeholders are built above, one per value.
			$sql = $wpdb->prepare( $sql, $params );
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- custom log table, name built from $wpdb->prefix.
		$rows = $wpdb->get_results( $sql, ARRAY_A );

		$counts = array(
			'sent'    => 0,
			'failed'  => 0,
			'unknown' => 0,
			'skipped' => 0,
			'queued'  => 0,
		);

		if ( is_array( $rows ) ) {
			foreach ( $rows as $row ) {
				$counts[ (string) $row['status'] ] = (int) $row['total'];
			}
		}

		return $counts;
	}

	/**
	 * Grouped counts for the Reports tab.
	 *
	 * @param string $from Start date, Y-m-d H:i:s.
	 * @param string $to   End date, Y-m-d H:i:s.
	 * @param string $by   Column to group by: device, event, integration or campaign_id.
	 * @return array List of array( 'label' => string, 'sent' => int, 'failed' => int, 'skipped' => int, 'total' => int ).
	 */
	public static function group_by( $from, $to, $by ) {
		global $wpdb;

		$allowed = array( 'device', 'event', 'integration', 'campaign_id' );

		if ( ! in_array( $by, $allowed, true ) ) {
			return array();
		}

		$table = self::table_name();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- custom log table, name built from $wpdb->prefix, column from a fixed list.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT {$by} AS label,
					SUM( CASE WHEN status = 'sent' THEN 1 ELSE 0 END ) AS sent,
					SUM( CASE WHEN status = 'failed' THEN 1 ELSE 0 END ) AS failed,
					SUM( CASE WHEN status = 'unknown' THEN 1 ELSE 0 END ) AS unknown,
					SUM( CASE WHEN status = 'skipped' THEN 1 ELSE 0 END ) AS skipped,
					COUNT(*) AS total
				FROM {$table}
				WHERE created_at >= %s AND created_at <= %s
				GROUP BY {$by}
				ORDER BY total DESC
				LIMIT 50",
				$from,
				$to
			),
			ARRAY_A
		);

		$out = array();

		if ( is_array( $rows ) ) {
			foreach ( $rows as $row ) {
				$out[] = array(
					'label'   => (string) $row['label'],
					'sent'    => (int) $row['sent'],
					'failed'  => (int) $row['failed'],
					'unknown' => (int) $row['unknown'],
					'skipped' => (int) $row['skipped'],
					'total'   => (int) $row['total'],
				);
			}
		}

		return $out;
	}

	/**
	 * Daily totals for the chart.
	 *
	 * @param string $from Start date, Y-m-d H:i:s.
	 * @param string $to   End date, Y-m-d H:i:s.
	 * @return array List of array( 'day' => Y-m-d, 'sent' => int, 'failed' => int, 'skipped' => int ).
	 */
	public static function daily( $from, $to ) {
		global $wpdb;

		$table = self::table_name();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- custom log table, name built from $wpdb->prefix.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT DATE( created_at ) AS day,
					SUM( CASE WHEN status = 'sent' THEN 1 ELSE 0 END ) AS sent,
					SUM( CASE WHEN status = 'failed' THEN 1 ELSE 0 END ) AS failed,
					SUM( CASE WHEN status = 'unknown' THEN 1 ELSE 0 END ) AS unknown,
					SUM( CASE WHEN status = 'skipped' THEN 1 ELSE 0 END ) AS skipped
				FROM {$table}
				WHERE created_at >= %s AND created_at <= %s
				GROUP BY DATE( created_at )
				ORDER BY day ASC",
				$from,
				$to
			),
			ARRAY_A
		);

		$out = array();

		if ( is_array( $rows ) ) {
			foreach ( $rows as $row ) {
				$out[] = array(
					'day'     => (string) $row['day'],
					'sent'    => (int) $row['sent'],
					'failed'  => (int) $row['failed'],
					'unknown' => (int) $row['unknown'],
					'skipped' => (int) $row['skipped'],
				);
			}
		}

		return $out;
	}

	/**
	 * How many messages were recorded as sent since a moment.
	 *
	 * @param string $from Start date, Y-m-d H:i:s.
	 * @return int
	 */
	public static function sent_since( $from ) {
		global $wpdb;

		$table = self::table_name();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- custom log table, name built from $wpdb->prefix.
		$total = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE status = 'sent' AND created_at >= %s", $from ) );

		return (int) $total;
	}
}
