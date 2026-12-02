<?php
/**
 * LoginPress Uninstall Functions.
 *
 * This file contains functions to uninstall LoginPress.
 * Purpose of this file is to clean up plugin data when the plugin is uninstalled.
 *
 * @package LoginPress
 * @since 1.1.9
 * @version 7.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'LoginPress_Options_Registry' ) ) {
	require_once LOGINPRESS_DIR_PATH . 'classes/class-loginpress-options-registry.php';
}

$loginpress_uninstall_options = LoginPress_Options_Registry::loginpress_get_uninstall_option_keys();

if ( ! is_multisite() ) {
	loginpress_run_uninstall_for_current_blog( $loginpress_uninstall_options, false );
} else {

	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Required for multisite uninstall to get all blog IDs.
	$loginpress_blog_ids = $wpdb->get_col( "SELECT blog_id FROM $wpdb->blogs" );

	foreach ( $loginpress_blog_ids as $loginpress_blog_id ) {

		switch_to_blog( $loginpress_blog_id );
		loginpress_run_uninstall_for_current_blog( $loginpress_uninstall_options, true );
		restore_current_blog();
	}
}


/**
 * Uninstall LoginPress data for the current blog when opted in.
 *
 * @since 7.0.0
 * @param string[] $loginpress_uninstall_options Option keys to delete.
 * @param bool     $trash_loginpress_page        Whether to trash the LoginPress page.
 * @return void
 */
function loginpress_run_uninstall_for_current_blog( $loginpress_uninstall_options, $trash_loginpress_page ) {
	// Error logs are diagnostics, not settings: remove them and their cron even when settings are kept.
	wp_clear_scheduled_hook( 'loginpress_cleanup_error_logs' );
	if ( function_exists( 'loginpress_delete_error_logs_directory' ) ) {
		loginpress_delete_error_logs_directory();
	}

	$loginpress_setting   = get_option( 'loginpress_setting' );
	$loginpress_uninstall = isset( $loginpress_setting['loginpress_uninstall'] ) ? $loginpress_setting['loginpress_uninstall'] : 'off';
	if ( 'on' !== $loginpress_uninstall ) {
		return;
	}

	loginpress_force_reset_password_remove();

	if ( $trash_loginpress_page ) {
		$loginpress_page_id = 0;
		if ( is_array( $loginpress_setting ) && ! empty( $loginpress_setting['loginpress_page'] ) ) {
			$loginpress_page_id = absint( $loginpress_setting['loginpress_page'] );
		}
		if ( $loginpress_page_id ) {
			wp_trash_post( $loginpress_page_id );
		}
	}

	foreach ( $loginpress_uninstall_options as $loginpress_option ) {
		delete_option( $loginpress_option );
	}

	$loginpress_transients = array( 'loginpress_api_addons', loginpress_addons_catalog_transient_key(), 'loginpress_hcaptcha_key_mismatch' );
	foreach ( $loginpress_transients as $loginpress_transient ) {
		delete_transient( $loginpress_transient );
	}

	$loginpress_user_meta_keys = array(
		LoginPress_Dashboard::DASHBOARD_LAYOUT_META_KEY,
		LoginPress_Dashboard::LEGACY_WIDGET_ORDER_META_KEY,
		LoginPress_Notifications::REVIEW_DISMISS_META_KEY,
		LoginPress_Notifications::REVIEW_ACTIVE_TIME_META_KEY,
	);
	foreach ( $loginpress_user_meta_keys as $loginpress_meta_key ) {
		delete_metadata( 'user', 0, $loginpress_meta_key, '', true );
	}
}

/**
 * Handle the delete loginpress force reset password for all users.
 *
 * @since 3.0.0
 * @return void
 */
function loginpress_force_reset_password_remove() {

	$args = array(
		// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Required for uninstall to find users with password reset meta.
		'meta_query' => array(
			array(
				'key' => 'loginpress_password_reset_limit',
			),
		),
		'fields'     => 'ID',
	);

	$blog_users = get_users( $args );

	if ( $blog_users ) {
		foreach ( $blog_users as $users ) {
			delete_user_meta( $users->ID, 'loginpress_password_reset_limit' );
		}
	}
}
