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

    $table_name = $wpdb->prefix . 'magic_link_autoregister_email_token';
    $sql = "CREATE TABLE $table_name (
		tid mediumint(9) NOT NULL AUTO_INCREMENT,
		email varchar(255) DEFAULT '' NOT NULL,
		token varchar(255) DEFAULT '' NOT NULL,
		created_at DATETIME NOT NULL,
		valid_until DATETIME NOT NULL,
		PRIMARY KEY  (tid)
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



add_shortcode( 'mla_magic_link_form', 'mla_handle_magic_link_form' );
function mla_handle_magic_link_form($atts, $content, $tag )
{
    $output = '';

    if (isset($_POST['mla_email_request_link_nonce'])) {
        $output = '<div class="notice notice-success is-dismissible">
<p>Sofern die hinterlegte E-Mail Adresse zum Empfang von Links zur Anmeldung freigegeben ist, wurde eine E-Mail mit einem Link zur Anmeldung versendet.</p>
<p>Bitte überprüfen Sie Ihren Posteingang und nutzen sie den Link zur Anmeldung.</p>
</div>';
    } else {
        $output .= '
    <form
			name="mla_email_request_link_form"
			id="mla_email_request_link_form"
			class="mla_email_request_link_form"
			method="post"
			autocomplete="off"
                >';

        $output .= '<label for="mla_email_request_link_email">E-Mail-Adresse: 
    <input type="email" name="mla_email_request_link_email" id="mla_email_request_link_email" class="input ltr" value="" size="20" autocapitalize="off" autocomplete="email" required="required">
</label>';

        $output .= wp_nonce_field('mla_email_request_link', 'mla_email_request_link_nonce', true, false);

        $output .= '<br />';

        $output .= '<input type="submit" style="margin-top: 10px;" value="Link zur Anmeldung zusenden" class="button button-primary wp-block-button__link wp-element-button" id="mla_email_address_button_send" />';

        $output .= '</form>';
    }

    return $output;
}

/**
 * Handle code login
 *
 * @return void|string|WP_Error
 * @since 2.4
 */
function handle_magic_login_form()
{
    if (!isset($_POST['mla_email_request_link_nonce'])) {
        return;
    }

    if (!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['mla_email_request_link_nonce'])), 'mla_email_request_link')) {
        $err = new WP_Error('invalid_nonce', esc_html__('Bitte laden Sie die Seite neu und versuchen Sie die Anmeldung erneut.'));

        if (defined('DOING_AJAX') && DOING_AJAX) {
            wp_send_json_error(['message' => $err->get_error_message()]);
        }

        return $err;
    }

    $requestingEmail = $_POST['mla_email_request_link_email'];
    if (!filter_var($requestingEmail, FILTER_VALIDATE_EMAIL)) {
        $err = new WP_Error('invalid_email', esc_html__('Bitte geben Sie eine gültige E-Mail-Adresse ein.'));

        if (defined('DOING_AJAX') && DOING_AJAX) {
            wp_send_json_error(['message' => $err->get_error_message()]);
        }

        return $err;
    }

    $acceptEmail = false;

    global $wpdb;

    $table_name = $wpdb->prefix . 'magic_link_autoregister_email_whitelist';
    $countEmails = (int)$wpdb->get_var(
        $wpdb->prepare(
            "SELECT COUNT(*) FROM $table_name WHERE `email` = %s",
            $requestingEmail
            )
    );

    if ($countEmails) {
        $acceptEmail = true;
    } else {
        $emailDomain = explode('@', $requestingEmail);
        $emailDomain = isset($emailDomain) ? $emailDomain[1] : null;

        $table_name = $wpdb->prefix . 'magic_link_autoregister_domain_whitelist';
        $countDomains = (int)$wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM $table_name WHERE `domain` = %s",
                $emailDomain
            )
        );

        if ($countDomains) {
            $acceptEmail = true;
        }
    }

    if ($acceptEmail) {
        $token = bin2hex(random_bytes(16));
        $table_name = $wpdb->prefix . 'magic_link_autoregister_email_token';
        $wpdb->delete(
            $table_name,
            array(
                'email' => $requestingEmail,
            ),
            array(
                '%s',
            )
        );
        $wpdb->insert(
            $table_name,
            array(
                'created_at' => current_time( 'mysql' ),
                'valid_until' => wp_date( 'Y-m-d H:i:s', strtotime('+1 day') ),
                'email' => $requestingEmail,
                'token' => $token,
            )
        );

        wp_mail(
            $requestingEmail,
            'IO PoC Anmeldelink',
            home_url().'?mla_email_hash='.$token
        );

        $redirect_to = home_url();
        if ( defined( 'DOING_AJAX' ) && DOING_AJAX ) {
            wp_send_json_success(
                [
                    'message'     => esc_html__( 'Ihnen wurde per E-Mail ein Link zur Anmeldung zugeschickt. Bitte klicken Sie auf den Link, um sich anzumelden.' ),
                    'redirect_to' => $redirect_to,
                ]
            );
        }

        //let page render
    } else {
        $redirect_to = home_url();
        if ( defined( 'DOING_AJAX' ) && DOING_AJAX ) {
            wp_send_json_success(
                [
                    'message'     => esc_html__( 'Wenn sie zur Anmeldung berechtigt sind, wurde ihnen per E-Mail ein Link zur Anmeldung zugeschickt. Bitte klicken Sie auf den Link, um sich anzumelden.' ),
                    'redirect_to' => $redirect_to,
                ]
            );
        }

        //let page render
    }
}
add_action( 'init', 'handle_magic_login_form' );


function handle_magic_login_link()
{
    if (!isset($_GET['mla_email_hash']) || mb_strlen($_GET['mla_email_hash']) !== 32) {
        return;
    }
    global $wpdb;

    $table_name = $wpdb->prefix . 'magic_link_autoregister_email_token';
    $tokenSet = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT * FROM $table_name WHERE `token` = %s AND `valid_until` > %s",
            $_GET['mla_email_hash'],
            date('Y-m-d H:i:s')
        ),
        'ARRAY_A'
    );

    if (!$tokenSet) {
        $err = new WP_Error('invalid_nonce', esc_html__('Die Anmeldung per Link konnte nicht durchgeführt werden. Möglicherweise ist die Gültigkeit des Links abgelaufen oder die verwendete E-Mail Adresse ist nicht zur Anmeldung freigegeben.'));

        if (defined('DOING_AJAX') && DOING_AJAX) {
            wp_send_json_error(['message' => $err->get_error_message()]);
            exit;
        }

        return $err;
    }

    $wpdb->delete(
        $table_name,
        array(
            'token' => $_GET['mla_email_hash'],
        ),
        array(
            '%s',
        )
    );

    $user = get_user_by('email', $tokenSet['email']);
    if (!$user instanceof \WP_User && username_exists($tokenSet['email'])) {
        $user = get_user_by('login', $tokenSet['email']);
    }
    if ($user instanceof \WP_User) {
        $userId = $user->ID;
    } else {
        //auto create user
        $userId = wp_insert_user([
            'user_login' => wp_slash( $tokenSet['email'] ),
            'user_email' => wp_slash( $tokenSet['email'] ),
            'user_pass' => wp_generate_password(),
            'show_admin_bar_front' => 'false',
            'meta_input' => [
                'mla_email_hash' => $_GET['mla_email_hash'],
                'is_created_by_mla_link' => true
            ]
        ]);
    }
    if (is_numeric($userId)) {
        wp_set_auth_cookie($userId, false);

        $redirect_to = home_url('protected');
        if ( defined( 'DOING_AJAX' ) && DOING_AJAX ) {
            wp_send_json_success(
                [
                    'message'     => esc_html__( 'Die Anmeldung war erfolgreich. Sie werden automatisch weitergeleitet.' ),
                    'redirect_to' => $redirect_to,
                ]
            );
        } else {
            wp_redirect($redirect_to);
        }
        exit;
    }
}
add_action( 'init', 'handle_magic_login_link' );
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