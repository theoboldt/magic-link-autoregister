<?php


if (!class_exists('WP_List_Table')) {
    require_once(ABSPATH. 'wp-admin/includes/class-wp-list-table.php');
}

class Mla_Email_List_Table extends WP_List_Table {
    /**
     * Constructor.
     */
    public function __construct() {
        parent::__construct([
            'singular' => 'E-Mail Adresse',
            'plural'   => 'E-Mail Adressen',
            'ajax'     => true,
        ]);
    }

    /**
     * Define the columns that are going to be used in the table.
     * @return array
     */
    public function get_columns() {
        return [
//            'cb'         => '<input type="checkbox" />',
            'email'       => 'E-Mail Adresse',
            'created_at' => 'Hinzugefügt',
            'actions'    => 'Aktionen',
        ];
    }

    /**
     * Get bulk actions.
     * @return array
     */
    public function get_bulk_actions() {
        return [
//            'bulk-delete' => 'Löschen',
        ];
    }

    /**
     * Process bulk actions.
     */
    public function process_bulk_action() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'magic_link_autoregister_email_whitelist';

        // Single delete
        if ($this->current_action() === 'delete' && !empty($_GET['wid'])) {
            $wid = absint($_GET['wid']);
            $wpdb->delete($table_name, ['wid' => $wid]);
            add_settings_error('ct_msg', 'ct_msg_option', 'E-Mail Adresse gelöscht.', 'updated');
            set_transient('settings_errors', get_settings_errors(), 30);
        }

        // Bulk delete
        if (($this->current_action() === 'bulk-delete') && !empty($_POST['email'])) {
            $wids = array_map('absint', (array) $_POST['email']);
            foreach ($wids as $wid) {
                $wpdb->delete($table_name, ['wid' => $wid]);
            }
            add_settings_error('ct_msg', 'ct_msg_option', count($wids).' E-Mail Adressen gelöscht.', 'updated');
            set_transient('settings_errors', get_settings_errors(), 30);
        }
    }

    /**
     * Define sortable columns.
     * @return array
     */
    public function get_sortable_columns() {
        return [
            'created_at' => ['created_at', true],
            'email'       => ['email', false],
        ];
    }

    private function validateColumParameter(string $parameter, array $allowedParameters, string $defaultValue)
    {
        if (!empty($_REQUEST[$parameter]) || !in_array(!empty($_REQUEST[$parameter]), $allowedParameters)) {
            return $defaultValue;
        }
        return !empty($_REQUEST[$parameter]) ? esc_sql($_REQUEST[$parameter]) : $defaultValue;
    }

    /**
     * Prepare the items for the table to process (with search, sort, pagination).
     */
    public function prepare_items() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'magic_link_autoregister_email_whitelist';

        $per_page = 10;
        $columns  = $this->get_columns();
        $hidden   = [];
        $sortable = $this->get_sortable_columns();
        $this->_column_headers = [$columns, $hidden, $sortable];

        $this->process_bulk_action();

        $search = isset($_REQUEST['s']) ? wp_unslash($_REQUEST['s']) : '';
        $orderby = $this->validateColumParameter('orderby', ['created_at', 'email'], 'created_at');

        $order = !empty($_REQUEST['order']) ? esc_sql($_REQUEST['order']) : 'DESC';


        $where = ' WHERE 1 = %d';
        $params = ['1'];
        if (!empty($search)) {
            $where .= " AND email LIKE %s";
            $params[] = '%' . $wpdb->esc_like($search) . '%';
        }

        $sql = "SELECT * FROM $table_name $where ORDER BY $orderby $order";
        $data = $wpdb->get_results($wpdb->prepare($sql, ...$params), ARRAY_A);

        $current_page = $this->get_pagenum();
        $total_items  = count($data);
        $this->set_pagination_args([
            'total_items' => $total_items,
            'per_page'    => $per_page,
        ]);
        $this->items = array_slice($data, (($current_page - 1) * $per_page), $per_page);
    }

    /**
     * Default column rendering.
     * @param array $item
     * @param string $column_name
     * @return mixed
     */
    public function column_default($item, $column_name) {
        switch ($column_name) {
            case 'created_at':
                return $item[$column_name];
            case 'email':
                return $this->column_email($item);
            case 'actions':
                $actions = [
                    'delete' => sprintf('<a href="?page=mla-email&action=delete&wid=%s" onclick="return confirm(\'Soll die E-Mail Adresse wirklich von der Whiteliste entfernt werden?\')">Löschen</a>', $item['wid']),
                ];
                return sprintf('%s', implode(' | ', $actions));
            case 'cb':
                return '';
//                return $this->column_cb($item);
            default:
                return print_r($item, true);
        }
    }

    /**
     * Render the 'email' column.
     * @param array $item
     * @return string
     */
    public function column_email($item) {
        return esc_html($item['email']);
    }

    /**
     * Render the checkbox column.
     * @param array $item
     * @return string
     */
    public function column_cb($item) {
        return sprintf(
            '<input type="checkbox" name="email" value="%s" />', $item['wid']
        );
    }

    /**
     * Add search box above the table.
     */
    public function search_box($text, $input_id) {
        echo '<form method="get">';
        foreach ($_GET as $key => $value) {
            if ($key === 's') continue;
            echo '<input type="hidden" name="' . esc_attr($key) . '" value="' . esc_attr($value) . '" />';
        }
        echo '<p class="search-box">';
        echo '<label class="screen-reader-text" for="' . esc_attr($input_id) . '">' . esc_html($text) . ':</label>';
        echo '<input type="search" id="' . esc_attr($input_id) . '" name="s" value="' . esc_attr(isset($_REQUEST['s']) ? $_REQUEST['s'] : '') . '" />';
        submit_button($text, '', '', false, ['id' => 'search-submit']);
        echo '</p>';
        echo '</form>';
    }

    /**
     * Display the table with a custom ID for JS access.
     */
    public function display() {
        $singular = $this->_args['singular'];

        $this->display_tablenav('top');

        $this->screen->render_screen_reader_content('heading_list');
        ?>
        <table id="mla-email-table" class="wp-list-table <?php echo implode(' ', $this->get_table_classes()); ?>">
            <?php $this->print_table_description(); ?>
            <thead>
            <tr>
                <?php $this->print_column_headers(); ?>
            </tr>
            </thead>

            <tbody id="the-list"
                <?php
                if ($singular) {
                    echo " data-wp-lists='list:$singular'";
                }
                ?>
            >
            <?php $this->display_rows_or_placeholder(); ?>
            </tbody>

            <tfoot>
            <tr>
                <?php $this->print_column_headers(false); ?>
            </tr>
            </tfoot>
        </table>
        <?php
        $this->display_tablenav('bottom');
    }
}
