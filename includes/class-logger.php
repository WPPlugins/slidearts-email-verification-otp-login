<?php
/**
 * Activity log.
 *
 * @package EmailValidationOTP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Stores verification events for admins.
 */
class Wcve_Logger {

	const TABLE      = 'wcve_logs';
	const PURGE_HOOK = 'wcve_purge_logs';
	const DB_VERSION = '1';

	/**
	 * Whether the install fallback already ran this request.
	 *
	 * @var bool
	 */
	private static $fallback_installed = false;

	/**
	 * Full table name.
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;
		return $wpdb->prefix . self::TABLE;
	}

	/**
	 * Create the table if needed.
	 *
	 * @return void
	 */
	public static function install() {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$table   = self::table();
		$charset = $wpdb->get_charset_collate();
		$sql     = "CREATE TABLE {$table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			created_at datetime NOT NULL,
			event varchar(32) NOT NULL,
			email varchar(191) NOT NULL DEFAULT '',
			user_id bigint(20) unsigned NOT NULL DEFAULT 0,
			context varchar(32) NOT NULL DEFAULT '',
			ip varchar(45) NOT NULL DEFAULT '',
			detail varchar(255) NOT NULL DEFAULT '',
			otp_code varchar(12) NOT NULL DEFAULT '',
			PRIMARY KEY  (id),
			KEY event (event),
			KEY email (email),
			KEY created_at (created_at)
		) {$charset};";

		dbDelta( $sql );
		update_option( 'wcve_logs_db_version', self::DB_VERSION );
	}

	/**
	 * Install the table when the stored schema version changes.
	 *
	 * @return void
	 */
	public static function maybe_install() {
		if ( self::DB_VERSION !== (string) get_option( 'wcve_logs_db_version', '' ) ) {
			self::install();
		}
	}

	/**
	 * Configured retention window in days.
	 *
	 * @return int
	 */
	public static function retention_days() {
		$choice = (string) Wcve_Settings::get_one( 'log_retention', '30' );
		$days   = 'custom' === $choice
			? absint( Wcve_Settings::get_one( 'log_retention_custom', 30 ) )
			: absint( $choice );

		return max( 1, min( 3650, $days ? $days : 30 ) );
	}

	/**
	 * Delete log rows older than the retention window.
	 *
	 * @return int Rows deleted.
	 */
	public static function purge_expired() {
		global $wpdb;

		$table   = self::table();
		$cutoff  = wp_date( 'Y-m-d H:i:s', time() - ( self::retention_days() * DAY_IN_SECONDS ) );
		$deleted = $wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE created_at < %s', $table, $cutoff ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return false === $deleted ? 0 : (int) $deleted;
	}

	/**
	 * Purge at most once per hour during normal traffic.
	 *
	 * @return void
	 */
	public static function maybe_purge() {
		if ( false !== get_transient( 'wcve_log_purge_lock' ) ) {
			return;
		}
		set_transient( 'wcve_log_purge_lock', 1, HOUR_IN_SECONDS );
		self::purge_expired();
	}

	/**
	 * Add a row.
	 *
	 * @param string $event Event key.
	 * @param array  $args  email, user_id, context, detail, otp_code.
	 * @return void
	 */
	public static function add( $event, $args = array() ) {
		global $wpdb;

		$table = self::table();
		self::maybe_purge();

		$otp = '';
		if ( ! empty( $args['otp_code'] ) && '1' === (string) Wcve_Settings::get_one( 'log_otp', '0' ) ) {
			$otp = preg_replace( '/[^0-9]/', '', (string) $args['otp_code'] );
		}

		$data = array(
			'created_at' => current_time( 'mysql' ),
			'event'      => sanitize_key( $event ),
			'email'      => isset( $args['email'] ) ? wcve_canonical_email( $args['email'] ) : '',
			'user_id'    => isset( $args['user_id'] ) ? absint( $args['user_id'] ) : get_current_user_id(),
			'context'    => isset( $args['context'] ) ? sanitize_key( $args['context'] ) : '',
			'ip'         => wcve_client_ip(),
			'detail'     => isset( $args['detail'] ) ? sanitize_text_field( $args['detail'] ) : '',
			'otp_code'   => $otp,
		);
		$formats = array( '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s' );

		$inserted = $wpdb->insert( $table, $data, $formats ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		if ( false === $inserted && ! self::$fallback_installed ) {
			self::$fallback_installed = true;
			self::install();
			$wpdb->insert( $table, $data, $formats ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		}
	}

	/**
	 * Query rows newest first.
	 *
	 * @param array $args event, email, page, per_page.
	 * @return array { rows, total }
	 */
	public static function query( $args = array() ) {
		global $wpdb;

		$table    = self::table();
		self::maybe_purge();
		$per_page = isset( $args['per_page'] ) ? max( 1, (int) $args['per_page'] ) : 50;
		$page     = isset( $args['page'] ) ? max( 1, (int) $args['page'] ) : 1;
		$offset   = ( $page - 1 ) * $per_page;
		$where    = '1=1';
		$params   = array();

		if ( ! empty( $args['event'] ) ) {
			$where   .= ' AND event = %s';
			$params[] = sanitize_key( $args['event'] );
		}
		if ( ! empty( $args['email'] ) ) {
			$where   .= ' AND email LIKE %s';
			$params[] = '%' . $wpdb->esc_like( sanitize_text_field( $args['email'] ) ) . '%';
		}
		if ( ! empty( $args['context'] ) ) {
			$where   .= ' AND context = %s';
			$params[] = sanitize_key( $args['context'] );
		}

		$count_sql = "SELECT COUNT(*) FROM %i WHERE {$where}";
		$list_sql  = "SELECT * FROM %i WHERE {$where} ORDER BY id DESC LIMIT %d OFFSET %d";

		if ( $params ) {
			$total = (int) $wpdb->get_var( $wpdb->prepare( $count_sql, array_merge( array( $table ), $params ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Query is prepared; table identifier is passed via %i.
			$rows  = $wpdb->get_results( $wpdb->prepare( $list_sql, array_merge( array( $table ), $params, array( $per_page, $offset ) ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Query is prepared; table identifier is passed via %i.
		} else {
			$total = (int) $wpdb->get_var( $wpdb->prepare( $count_sql, $table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Query is prepared; table identifier is passed via %i.
			$rows  = $wpdb->get_results( $wpdb->prepare( $list_sql, $table, $per_page, $offset ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Query is prepared; table identifier is passed via %i.
		}

		return array(
			'rows'  => is_array( $rows ) ? $rows : array(),
			'total' => $total,
		);
	}

	/**
	 * Today's headline counts.
	 *
	 * @return array checks, codes, verified, blocked
	 */
	public static function stats_today() {
		global $wpdb;

		$table = self::table();
		$start = current_time( 'Y-m-d' ) . ' 00:00:00';
		$rows  = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare(
				'SELECT event, COUNT(*) AS total FROM %i WHERE created_at >= %s GROUP BY event',
				$table,
				$start
			)
		);

		$counts = array(
			'checks'   => 0,
			'codes'    => 0,
			'verified' => 0,
			'blocked'  => 0,
		);
		foreach ( is_array( $rows ) ? $rows : array() as $row ) {
			$event = isset( $row->event ) ? (string) $row->event : '';
			$total = isset( $row->total ) ? (int) $row->total : 0;
			if ( in_array( $event, array( 'check_ok', 'check_blocked' ), true ) ) {
				$counts['checks'] += $total;
			}
			if ( 'otp_sent' === $event ) {
				$counts['codes'] += $total;
			}
			if ( in_array( $event, array( 'otp_verified', 'submit_ok' ), true ) ) {
				$counts['verified'] += $total;
			}
			if ( in_array( $event, array( 'check_blocked', 'submit_blocked', 'otp_failed', 'mail_failed' ), true ) ) {
				$counts['blocked'] += $total;
			}
		}
		return $counts;
	}

	/**
	 * Human form labels.
	 *
	 * @return array
	 */
	public static function context_labels() {
		return array(
			'checkout'     => __( 'Checkout', 'slidearts-email-verification-otp-login' ),
			'wc_register'  => __( 'Woo registration', 'slidearts-email-verification-otp-login' ),
			'register'     => __( 'WP registration', 'slidearts-email-verification-otp-login' ),
			'login'        => __( 'Login', 'slidearts-email-verification-otp-login' ),
			'lostpassword' => __( 'Password reset', 'slidearts-email-verification-otp-login' ),
			'admin_test'   => __( 'Admin test', 'slidearts-email-verification-otp-login' ),
		);
	}

	/**
	 * Human labels.
	 *
	 * @return array
	 */
	public static function event_labels() {
		return array(
			'check_ok'      => __( 'Email allowed', 'slidearts-email-verification-otp-login' ),
			'check_blocked' => __( 'Email blocked', 'slidearts-email-verification-otp-login' ),
			'otp_sent'      => __( 'OTP sent', 'slidearts-email-verification-otp-login' ),
			'otp_verified'  => __( 'OTP verified', 'slidearts-email-verification-otp-login' ),
			'otp_failed'    => __( 'OTP failed', 'slidearts-email-verification-otp-login' ),
			'submit_ok'     => __( 'Form accepted', 'slidearts-email-verification-otp-login' ),
			'submit_blocked'=> __( 'Form blocked', 'slidearts-email-verification-otp-login' ),
			'user_login'    => __( 'Logged in', 'slidearts-email-verification-otp-login' ),
			'mail_failed'   => __( 'OTP mail failed', 'slidearts-email-verification-otp-login' ),
		);
	}

	/**
	 * Wipe the log.
	 *
	 * @return void
	 */
	public static function clear() {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'TRUNCATE TABLE %i', self::table() ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
	}
}
