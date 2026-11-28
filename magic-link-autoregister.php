<?php
/*
 * Plugin Name:       Magic Link Autoregister Users
 * Description:       Allow user login via magic link, automatically register new users of whitelisted domains
 * Version:           0.1
 * Requires at least: 5.2
 * Requires PHP:      7.2
 * Author:            Erik Theoboldt
 * Author URI:        https://theoboldt.eu/
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Update URI:        https://example.com/my-plugin/
 * Text Domain:       magic-link-autoregister
 */


global $magic_link_autoregister_db_version;
$magic_link_autoregister_db_version = '1';

function magic_link_autoregister_db_version_install()
{
    global $wpdb;
    global $magic_link_autoregister_db_version;

    $table_name = $wpdb->prefix . 'magic_link_autoregister_domain_whitelist';

    $charset_collate = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE $table_name (
		wid mediumint(9) NOT NULL AUTO_INCREMENT,
		domain varchar(255) DEFAULT '' NOT NULL,
		created_at DATETIME NOT NULL,
		PRIMARY KEY  (wid)
	) $charset_collate;";

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta($sql);


    $table_name = $wpdb->prefix . 'magic_link_autoregister_email_whitelist';
    $sql = "CREATE TABLE $table_name (
		eid mediumint(9) NOT NULL AUTO_INCREMENT,
		email varchar(255) DEFAULT '' NOT NULL,
		created_at DATETIME NOT NULL,
		PRIMARY KEY  (eid)
	) $charset_collate;";
    dbDelta($sql);

    add_option('magic_link_autoregister_db_version', $magic_link_autoregister_db_version);
}

register_activation_hook(__FILE__, 'magic_link_autoregister_db_version_install');


/**
 * Adds the admin menu page for Magic Link Autoregister Users
 */
function magic_link_autoregister_add_admin_menu()
{
    add_menu_page(
            'Magic Link Zugriffsverwaltung',      // Page Title
            'Magic Link Zugriff',             // Menu Title
            'manage_options',          // Capability
            'mla-magic-link-autoregister',              // Menu Slug
            'mla_render_admin_overview_page',   // Callback Function
            'dashicons-edit-page',     // Icon
            25                         // Position
    );
    add_submenu_page(
            'mla-magic-link-autoregister',                  // Parent-Slug (z. B. 'tools.php' für Werkzeuge, 'options-general.php' für Einstellungen)
            'Magic Link Domains verwalten',      // Page Title
            'Domain Whitelist',             // Menu Title
            'manage_options',             // Benötigte Berechtigung (z. B. Administrator)
            'mla-domains',              // Menu Slug
            'mla_render_admin_domain_page',   // Callback Function
            10                            // Optionale Position im Untermenü
    );
    add_submenu_page(
            'mla-magic-link-autoregister',                  // Parent-Slug (z. B. 'tools.php' für Werkzeuge, 'options-general.php' für Einstellungen)
            'Magic Link E-Mail Adressen verwalten',      // Page Title
            'E-Mail Adressen',             // Menu Title
            'manage_options',          // Capability
            'mla-email',              // Menu Slug
            'mla_render_admin_email_page',   // Callback Function
            25                         // Position
    );
}
add_action('admin_menu', 'magic_link_autoregister_add_admin_menu');
require_once plugin_dir_path(__FILE__) . 'includes/admin-page.php';
require_once plugin_dir_path(__FILE__) . 'includes/admin-page-email.php';
require_once plugin_dir_path(__FILE__) . 'includes/admin-page-domain.php';




/*
function magic_link_autoregister_db_version_install_data() {
    global $wpdb;

    $welcome_name = 'Mr. WordPress';
    $welcome_text = 'Congratulations, you just completed the installation!';

    $table_name = $wpdb->prefix . 'liveshoutbox';

    $wpdb->insert(
        $table_name,
        array(
            'time' => current_time( 'mysql' ),
            'name' => $welcome_name,
            'text' => $welcome_text,
        )
    );
}
*/