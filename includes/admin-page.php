<?php
function mla_render_admin_overview_page(   )
{
    if (!current_user_can('manage_options')) {
        wp_die('Zur Durchführung sind nicht die erforderlichen Berechtigungen vorhanden.');
    }
    ?>
    <div class="wrap">
    <h1>Magic Link Zugriffsverwaltung</h1>
    <?php
    $form_errors = get_transient("settings_errors");
    delete_transient("settings_errors");
    if(!empty($form_errors)){
        foreach($form_errors as $error){
            echo '<div id="message" class="' . $error['type'] . ' is-dismissible"><p>' . $error['message'] . '</p></div>';
        }
    }

    global $wpdb;
    $table_name = $wpdb->prefix . 'magic_link_autoregister_email_whitelist';
    $countEmails = (int)$wpdb->get_var("SELECT COUNT(*) FROM $table_name");
    $table_name = $wpdb->prefix . 'magic_link_autoregister_domain_whitelist';
    $countDomains = (int)$wpdb->get_var("SELECT COUNT(*) FROM $table_name");
    $table_name = $wpdb->prefix . 'magic_link_autoregister_email_token';
    $countLinks = (int)$wpdb->get_var("SELECT COUNT(*) FROM $table_name");
    ?>

    <p>
        <code><?php echo $countEmails; ?></code> E-Mail Adressen und
        <code><?php echo $countDomains; ?></code> Domains sind auf der Whitelist,
        <code><?php echo $countLinks; ?></code> Links können zur Anmeldung verwendet werden.
    </p>
    <?php
}


