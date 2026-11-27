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

    add_option('magic_link_autoregister_db_version', $magic_link_autoregister_db_version);
}

register_activation_hook(__FILE__, 'magic_link_autoregister_db_version_install');


/**
 * Adds the admin menu page for Magic Link Autoregister Users
 */
function magic_link_autoregister_add_admin_menu()
{
    add_menu_page(
            'Magic Link Zugriff',      // Page Title
            'Magic Link Zugriff Domains Whitelist',             // Menu Title
            'manage_options',          // Capability
            'mla-domains',              // Menu Slug
            'magic_link_autoregister_render_admin_page',   // Callback Function
            'dashicons-edit-page',     // Icon
            25                         // Position
    );
}

add_action('admin_menu', 'magic_link_autoregister_add_admin_menu');
require_once plugin_dir_path(__FILE__) . 'includes/class-mla-table.php';


function ct_admin_message($message, $msg_type = 'info') {
    return ;
}
function magic_link_autoregister_render_admin_page()
{
    ?>
    <div class="wrap">
        <h1>Domain Whitelist verwalten</h1>
        <?php
        $form_errors = get_transient("settings_errors");
        delete_transient("settings_errors");
        if(!empty($form_errors)){
            foreach($form_errors as $error){
                echo '<div id="message" class="' . $error['type'] . ' is-dismissible"><p>' . $error['message'] . '</p></div>';
            }
        }


        ?>

        <p>Versuchen Nutzer Zugriff zu erlangen mit einer E-Mail Adresse, deren Domain auf der Whitelist steht, werden automatisch registriert.</p>

        <h2>Domains auf der Whitelist</h2>
    <?php
    $list_table = new Mla_List_Table();
    $list_table->prepare_items();
    $list_table->search_box('Domains Suchen', 'mla-search');
    $list_table->display();
    ?>
    </div>

    <hr>
    <h2>Domain hinzufügen</h2>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <input type="hidden" name="action" value="mla_add_domain">
        <?php wp_nonce_field('mla_add_domain_nonce', 'mla_nonce_field'); ?>
        <input name="mla_domain" required></input>
        <?php submit_button('Domain hinzufügen'); ?>
    </form>
    <?php
}


/**
 * Handles the submission of the 'Add domain' form.
 */
function mla_handle_add_domain_form() {
    // 1. Verify the nonce
    if (!isset($_POST['mla_nonce_field']) || !wp_verify_nonce($_POST['mla_nonce_field'], 'mla_add_domain_nonce')) {
        wp_die('Teile der Seite haben sich im Verlauf der Bearbeitung geändert. Bitte aktualisieren Sie die Seite und versuchen Sie es erneut.');
    }

    // 2. Check user capabilities
    if (!current_user_can('manage_options')) {
        wp_die('Zur Durchführung sind nicht die erforderlichen Berechtigungen vorhanden.');
    }

    // 3. Sanitize the input
    $domain_content = isset($_POST['mla_domain']) ? sanitize_text_field($_POST['mla_domain']) : '';

    if (empty($domain_content)) {
        // Redirect back with an error if the domain is empty
        add_settings_error('ct_msg', 'ct_msg_option', 'Die Domain darf nicht leer sein', 'notice notice-warning');
        set_transient('settings_errors', get_settings_errors(), 30);
        wp_safe_redirect(admin_url('admin.php?page=mla-domains&domain-added=false'));
        exit;
    }

    if (preg_match('!\b((?=[a-z0-9-]{1,63}\.)[a-z0-9]+(-[a-z0-9]+)*\.)+[a-z]{2,63}\b!', $domain_content) !== false) {
        // Redirect back with an error if the domain is empty
        add_settings_error('ct_msg', 'ct_msg_option', 'Die Eingabe hat nicht die Form einer Domain', 'notice notice-warning');
        set_transient('settings_errors', get_settings_errors(), 30);
        wp_safe_redirect(admin_url('admin.php?page=mla-domains&domain-added=false'));
        exit;
    }

    global $wpdb;
    $table_name = $wpdb->prefix . 'magic_link_autoregister_domain_whitelist';

    $countDomains = $wpdb->get_var(
            $wpdb->prepare(
                    "SELECT COUNT(*) FROM $table_name WHERE `domain` = %s",
                    $domain_content
            )
    );
    if ($countDomains) {
        // Redirect back with an error if the domain is empty
        add_settings_error('ct_msg', 'ct_msg_option', 'Die Domain ist bereits eingetragen', 'notice notice-warning');
        set_transient('settings_errors', get_settings_errors(), 30);
        wp_safe_redirect(admin_url('admin.php?page=mla-domains&domain-added=false'));
        exit;
    }


    // 4. Insert into the database

    $wpdb->insert(
            $table_name,
            array(
                    'domain' => $domain_content,
                    'created_at' => current_time( 'mysql' ),
            ),
            array(
                    '%s', // format for the 'domain' column
                    '%s', // format for the 'create_at' column
            )
    );

    // 5. Redirect back to the admin page with a success message
    add_settings_error('ct_msg', 'ct_msg_option', 'Domain hinzugefügt.', 'updated');
    set_transient('settings_errors', get_settings_errors(), 30);
    wp_safe_redirect(admin_url('admin.php?page=mla-domains&domain-added=true'));
    exit;
}
add_action('admin_post_mla_add_domain', 'mla_handle_add_domain_form');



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