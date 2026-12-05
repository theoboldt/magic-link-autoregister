<?php
// if uninstall.php is not called by WordPress, die
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    die;
}


$option_name = 'magic_link_autoregister_db_version';
delete_option( $option_name );

// drop a custom database table
global $wpdb;
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}magic_link_autoregister_domain_whitelist" );
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}magic_link_autoregister_email_whitelist" );
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}magic_link_autoregister_email_token" );
