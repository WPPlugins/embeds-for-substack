<?php
/**
 * Clean uninstall: remove every option and transient the plugin created and
 * revoke this site's Supascribe connection. Content in posts (blocks and
 * shortcodes) is left untouched, as WordPress expects.
 *
 * @package Supascribe
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Remove plugin data for the current site.
 */
function supascribe_uninstall_site() {
	$connection = get_option( 'supascribe_connection' );
	if ( is_array( $connection ) && ! empty( $connection['refresh_token'] ) ) {
		$app = defined( 'SUPASCRIBE_API_URL' ) ? SUPASCRIBE_API_URL : ( defined( 'SUPASCRIBE_APP_URL' ) ? SUPASCRIBE_APP_URL : 'https://supascribe.com' );
		wp_remote_post(
			untrailingslashit( $app ) . '/api/oauth/revoke',
			array(
				'timeout'  => 3,
				'blocking' => false,
				'headers'  => array( 'Content-Type' => 'application/json' ),
				'body'     => wp_json_encode( array( 'refresh_token' => $connection['refresh_token'] ) ),
			)
		);
	}

	foreach ( array( 'supascribe_connection', 'supascribe_settings', 'supascribe_account_cache', 'supascribe_widgets_cache' ) as $option ) {
		delete_option( $option );
	}
	delete_transient( 'supascribe_usage' );
	delete_transient( 'supascribe_activation_redirect' );

	// One-time OAuth state and per-user notices use dynamic transient names.
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-off cleanup of our own transients on uninstall.
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s",
			$wpdb->esc_like( '_transient_supascribe_' ) . '%',
			$wpdb->esc_like( '_transient_timeout_supascribe_' ) . '%',
			$wpdb->esc_like( '_site_transient_supascribe_' ) . '%',
			$wpdb->esc_like( '_site_transient_timeout_supascribe_' ) . '%'
		)
	);
}

if ( is_multisite() ) {
	$supascribe_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $supascribe_site_ids as $supascribe_site_id ) {
		switch_to_blog( $supascribe_site_id );
		supascribe_uninstall_site();
		restore_current_blog();
	}
} else {
	supascribe_uninstall_site();
}
