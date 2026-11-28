<?php
require_once plugin_dir_path(__FILE__) . 'class-mla-email-table.php';


function mla_render_admin_email_page(   )
{
    if (!current_user_can('manage_options')) {
        wp_die('Zur Durchführung sind nicht die erforderlichen Berechtigungen vorhanden.');
    }
    ?>
    <div class="wrap">
        <h1>E-Mail Whitelist verwalten</h1>
        <?php
        $form_errors = get_transient("settings_errors");
        delete_transient("settings_errors");
        if(!empty($form_errors)){
            foreach($form_errors as $error){
                echo '<div id="message" class="' . $error['type'] . ' is-dismissible"><p>' . $error['message'] . '</p></div>';
            }
        }


        ?>

        <p>Versuchen Nutzer Zugriff zu erlangen mit einer E-Mail Adresse, die auf der Whitelist steht, werden automatisch registriert.</p>

        <h2>E-Mail Adressen auf der Whitelist</h2>
        <?php
        $list_table = new Mla_Email_List_Table();
        $list_table->prepare_items();
        $list_table->search_box('E-Mail Adresse Suchen', 'mla-search');
        $list_table->display();
        ?>
    </div>

    <hr>
    <h2>E-Mail Adresse hinzufügen</h2>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <input type="hidden" name="action" value="mla_add_email">
        <?php wp_nonce_field('mla_add_email_nonce', 'mla_nonce_field'); ?>
        <input name="mla_email" required></input>
        <?php submit_button('E-Mail Adresse hinzufügen'); ?>
    </form>
    <?php
}


/**
 * Handles the submission of the 'Add email' form.
 */
function mla_handle_add_email_form() {
    // 1. Verify the nonce
    if (!isset($_POST['mla_nonce_field']) || !wp_verify_nonce($_POST['mla_nonce_field'], 'mla_add_email_nonce')) {
        wp_die('Teile der Seite haben sich im Verlauf der Bearbeitung geändert. Bitte aktualisieren Sie die Seite und versuchen Sie es erneut.');
    }

    // 2. Check user capabilities
    if (!current_user_can('manage_options')) {
        wp_die('Zur Durchführung sind nicht die erforderlichen Berechtigungen vorhanden.');
    }

    // 3. Sanitize the input
    $email_content = isset($_POST['mla_email']) ? sanitize_text_field($_POST['mla_email']) : '';

    if (empty($email_content)) {
        // Redirect back with an error if the email is empty
        add_settings_error('ct_msg', 'ct_msg_option', 'Die E-Mail Adresse darf nicht leer sein', 'notice notice-warning');
        set_transient('settings_errors', get_settings_errors(), 30);
        wp_safe_redirect(admin_url('admin.php?page=mla-email&email-added=false'));
        exit;
    }

    if (is_email($email_content) === false) {
        // Redirect back with an error if the email is empty
        add_settings_error('ct_msg', 'ct_msg_option', 'Die Eingabe hat nicht die Form einer E-Mail Adresse', 'notice notice-warning');
        set_transient('settings_errors', get_settings_errors(), 30);
        wp_safe_redirect(admin_url('admin.php?page=mla-email&email-added=false'));
        exit;
    }

    global $wpdb;
    $table_name = $wpdb->prefix . 'magic_link_autoregister_email_whitelist';

    $countDomains = $wpdb->get_var(
            $wpdb->prepare(
                    "SELECT COUNT(*) FROM $table_name WHERE `email` = %s",
                    $email_content
            )
    );
    if ($countDomains) {
        // Redirect back with an error if the email is empty
        add_settings_error('ct_msg', 'ct_msg_option', 'Die E-Mail Adresse ist bereits eingetragen', 'notice notice-warning');
        set_transient('settings_errors', get_settings_errors(), 30);
        wp_safe_redirect(admin_url('admin.php?page=mla-email&email-added=false'));
        exit;
    }


    // 4. Insert into the database

    $wpdb->insert(
            $table_name,
            array(
                    'email' => $email_content,
                    'created_at' => current_time( 'mysql' ),
            ),
            array(
                    '%s', // format for the 'email' column
                    '%s', // format for the 'create_at' column
            )
    );

    // 5. Redirect back to the admin page with a success message
    add_settings_error('ct_msg', 'ct_msg_option', 'E-Mail Adresse hinzugefügt.', 'updated');
    set_transient('settings_errors', get_settings_errors(), 30);
    wp_safe_redirect(admin_url('admin.php?page=mla-email&email-added=true'));
    exit;
}
add_action('admin_post_mla_add_email', 'mla_handle_add_email_form');
