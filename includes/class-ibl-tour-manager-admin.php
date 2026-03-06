<?php
/**
 * Admin interface for IB Tour Manager (Indie Backline Tour Manager)
 */

if (!defined('ABSPATH')) {
    exit;
}

class IBL_Tour_Manager_Admin {

    private $database;
    /** @var string|null Hook suffix for Setlists submenu (for script enqueue) */
    private $setlists_page_hook = null;

    /**
     * Constructor
     */
    public function __construct() {
        $this->database = new IBL_Tour_Manager_Database();
        
        // Add admin menu
        add_action('admin_menu', array($this, 'add_admin_menu'));
        
        // Handle AJAX requests
        add_action('wp_ajax_ibl_tour_manager_save_tour', array($this, 'ajax_save_tour'));
        add_action('wp_ajax_ibl_tour_manager_get_tour', array($this, 'ajax_get_tour'));
        add_action('wp_ajax_ibl_tour_manager_delete_tour', array($this, 'ajax_delete_tour'));
        add_action('wp_ajax_ibl_tour_manager_save_stop', array($this, 'ajax_save_stop'));
        add_action('wp_ajax_ibl_tour_manager_get_stop', array($this, 'ajax_get_stop'));
        add_action('wp_ajax_ibl_tour_manager_delete_stop', array($this, 'ajax_delete_stop'));
        add_action('wp_ajax_ibl_tour_manager_reorder_stops', array($this, 'ajax_reorder_stops'));
        add_action('wp_ajax_ibl_tour_manager_geocode_address', array($this, 'ajax_geocode_address'));
        add_action('wp_ajax_ibl_tour_manager_search_venue', array($this, 'ajax_search_venue'));
        add_action('wp_ajax_ibl_tour_manager_search_address', array($this, 'ajax_search_address'));
        
        // Setlist AJAX handlers
        add_action('wp_ajax_ibl_tour_manager_get_setlist', array($this, 'ajax_get_setlist'));
        add_action('wp_ajax_ibl_tour_manager_get_tour_setlist', array($this, 'ajax_get_tour_setlist'));
        add_action('wp_ajax_ibl_tour_manager_save_setlist', array($this, 'ajax_save_setlist'));
        add_action('wp_ajax_ibl_tour_manager_delete_setlist', array($this, 'ajax_delete_setlist'));
        add_action('wp_ajax_ibl_tour_manager_save_setlist_song', array($this, 'ajax_save_setlist_song'));
        add_action('wp_ajax_ibl_tour_manager_delete_setlist_song', array($this, 'ajax_delete_setlist_song'));
        add_action('wp_ajax_ibl_tour_manager_reorder_setlist_songs', array($this, 'ajax_reorder_setlist_songs'));
        add_action('wp_ajax_ibl_tour_manager_get_audio_meta', array($this, 'ajax_get_audio_meta'));
        
        // Standalone setlists (Setlists admin page)
        add_action('wp_ajax_ibl_tour_manager_get_standalone_setlist', array($this, 'ajax_get_standalone_setlist'));
        add_action('wp_ajax_ibl_tour_manager_save_standalone_setlist', array($this, 'ajax_save_standalone_setlist'));
        add_action('wp_ajax_ibl_tour_manager_archive_setlist', array($this, 'ajax_archive_setlist'));
        add_action('wp_ajax_ibl_tour_manager_unarchive_setlist', array($this, 'ajax_unarchive_setlist'));
        add_action('wp_ajax_ibl_tour_manager_delete_standalone_setlist', array($this, 'ajax_delete_standalone_setlist'));
        
        // Register settings
        add_action('admin_init', array($this, 'register_settings'));
        add_action('admin_init', array($this, 'handle_keep_single_tour_post'), 5);
        add_action('admin_init', array($this, 'maybe_set_pending_single_tour_selection'));
        add_action('admin_post_ibl_tour_manager_erase_all_data', array($this, 'handle_erase_all_data'));
        add_action('admin_post_ibl_tour_manager_remove_legacy_tables', array($this, 'handle_remove_legacy_tables'));
        
        add_action('wp_ajax_ibl_tour_manager_keep_single_tour', array($this, 'ajax_keep_single_tour'));
        add_action('wp_ajax_ibl_tour_manager_unarchive_tour', array($this, 'ajax_unarchive_tour'));
        
        // Enqueue admin scripts and styles
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));
    }

    /**
     * Handle form POST when user selects one tour to keep (no JavaScript required).
     */
    public function handle_keep_single_tour_post() {
        if (empty($_POST['ibl_tour_manager_keep_tour']) || empty($_POST['ibl_tour_manager_keep_single_nonce'])) {
            return;
        }
        if (!current_user_can('manage_options')) {
            return;
        }
        if (!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['ibl_tour_manager_keep_single_nonce'])), 'ibl_tour_manager_admin_nonce')) {
            return;
        }
        $tour_id = absint($_POST['ibl_tour_manager_keep_tour']);
        if (!$tour_id) {
            return;
        }
        $tour = $this->database->get_tour($tour_id);
        if (!$tour) {
            return;
        }
        $this->database->get_all_tours(true);
        $this->database->archive_all_except($tour_id);
        delete_option('ibl_tour_manager_pending_single_tour_selection');
        wp_safe_redirect(admin_url('admin.php?page=indie-backline-tour-manager&tour_id=' . $tour_id));
        exit;
    }

    /**
     * Handle request to erase all plugin data (tours, stops, setlists, songs, venue cache).
     * Tables are kept; only rows are removed. For data-privacy / legal compliance.
     */
    public function handle_erase_all_data() {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to perform this action.', 'indie-backline-tour-manager'), 403);
        }
        if (empty($_POST['ibl_tour_manager_erase_data_nonce']) ||
            !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['ibl_tour_manager_erase_data_nonce'])), 'ibl_tour_manager_erase_all_data')) {
            wp_die(esc_html__('Security check failed. Please try again.', 'indie-backline-tour-manager'), 403);
        }
        if (empty($_POST['ibl_tour_manager_erase_confirm']) || $_POST['ibl_tour_manager_erase_confirm'] !== '1') {
            wp_safe_redirect(admin_url('admin.php?page=ibl-tour-manager-settings&erl=confirm'));
            exit;
        }
        $this->database->erase_all_plugin_data();
        delete_option('ibl_tour_manager_pending_single_tour_selection');
        wp_safe_redirect(admin_url('admin.php?page=ibl-tour-manager-settings&erl=done'));
        exit;
    }

    /**
     * Handle request to remove legacy tour_timer_* tables. Only runs when safe:
     * migration has run, tables exist, user confirmed. Drops only whitelisted table names.
     */
    public function handle_remove_legacy_tables() {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to perform this action.', 'indie-backline-tour-manager'), 403);
        }
        if (empty($_POST['ibl_tour_manager_remove_legacy_nonce']) ||
            !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['ibl_tour_manager_remove_legacy_nonce'])), 'ibl_tour_manager_remove_legacy_tables')) {
            wp_die(esc_html__('Security check failed. Please try again.', 'indie-backline-tour-manager'), 403);
        }
        if (empty($_POST['ibl_tour_manager_remove_legacy_confirm']) || $_POST['ibl_tour_manager_remove_legacy_confirm'] !== '1') {
            wp_safe_redirect(admin_url('admin.php?page=ibl-tour-manager-settings&legacy_remove=confirm'));
            exit;
        }
        if (!$this->database->can_show_remove_legacy_tables()) {
            wp_safe_redirect(admin_url('admin.php?page=ibl-tour-manager-settings&legacy_remove=not_ready'));
            exit;
        }
        $result = $this->database->remove_legacy_tables_if_safe();
        if ($result['success']) {
            wp_safe_redirect(admin_url('admin.php?page=ibl-tour-manager-settings&legacy_remove=done'));
        } else {
            wp_safe_redirect(admin_url('admin.php?page=ibl-tour-manager-settings&legacy_remove=error&msg=' . rawurlencode($result['message'])));
        }
        exit;
    }

    /**
     * When free and multiple tours exist, set pending so user must choose one to keep active.
     * When Premium is active, always clear the option so we never show the free-tier flow.
     */
    public function maybe_set_pending_single_tour_selection() {
        if (IBL_Tour_Manager_License::is_premium()) {
            delete_option('ibl_tour_manager_pending_single_tour_selection');
            return;
        }
        $all = $this->database->get_all_tours(true);
        if (count($all) < 2) {
            delete_option('ibl_tour_manager_pending_single_tour_selection');
            return;
        }
        $active_count = $this->database->count_active_tours();
        if ($active_count > 1) {
            update_option('ibl_tour_manager_pending_single_tour_selection', 1);
        }
    }

    /**
     * AJAX: Keep one tour active and archive the rest (free-tier downgrade flow).
     */
    public function ajax_keep_single_tour() {
        if (ob_get_length()) {
            ob_clean();
        }
        check_ajax_referer('ibl_tour_manager_admin_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Unauthorized', 'indie-backline-tour-manager')));
        }
        $tour_id = isset($_POST['tour_id']) ? absint($_POST['tour_id']) : 0;
        if (!$tour_id) {
            wp_send_json_error(array('message' => __('Invalid tour.', 'indie-backline-tour-manager')));
        }
        $tour = $this->database->get_tour($tour_id);
        if (!$tour) {
            wp_send_json_error(array('message' => __('Tour not found.', 'indie-backline-tour-manager')));
        }
        // Ensure archived column exists (self-heal for upgraded installs)
        $this->database->get_all_tours(true);
        $this->database->archive_all_except($tour_id);
        delete_option('ibl_tour_manager_pending_single_tour_selection');
        wp_send_json_success(array(
            'message' => __('One tour is now active; the others are archived. Upgrade to Premium to manage multiple tours.', 'indie-backline-tour-manager')
        ));
    }

    /**
     * AJAX: Unarchive a tour (set archived = 0). On free tier, unarchiving may result in
     * multiple active tours; the existing "keep one tour" flow will prompt on next load.
     */
    public function ajax_unarchive_tour() {
        if (ob_get_length()) {
            ob_clean();
        }
        check_ajax_referer('ibl_tour_manager_admin_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Unauthorized', 'indie-backline-tour-manager')));
        }
        $tour_id = isset($_POST['tour_id']) ? absint($_POST['tour_id']) : 0;
        if (!$tour_id) {
            wp_send_json_error(array('message' => __('Invalid tour.', 'indie-backline-tour-manager')));
        }
        $tour = $this->database->get_tour($tour_id);
        if (!$tour) {
            wp_send_json_error(array('message' => __('Tour not found.', 'indie-backline-tour-manager')));
        }
        $this->database->get_all_tours(true);
        $result = $this->database->update_tour($tour_id, array('archived' => 0));
        if ($result === false) {
            wp_send_json_error(array('message' => __('Failed to restore tour.', 'indie-backline-tour-manager')));
        }
        wp_send_json_success(array(
            'message' => __('Tour restored. It is now active again.', 'indie-backline-tour-manager')
        ));
    }
    
    /**
     * AJAX: Get setlist (for venue)
     */
    public function ajax_get_setlist() {
        check_ajax_referer('ibl_tour_manager_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Unauthorized', 'indie-backline-tour-manager')));
        }
        
        $stop_id = isset($_POST['stop_id']) ? intval($_POST['stop_id']) : 0;
        
        if ($stop_id > 0) {
            $setlist = $this->database->get_setlist($stop_id);
            if ($setlist) {
                $songs = $this->database->get_setlist_songs($setlist['id']);
                $setlist['songs'] = $songs;
                wp_send_json_success(array('data' => $setlist));
            } else {
                wp_send_json_success(array('data' => null));
            }
        } else {
            wp_send_json_error(array('message' => __('Invalid stop ID', 'indie-backline-tour-manager')));
        }
    }
    
    /**
     * AJAX: Get tour setlist (default tour setlist)
     */
    public function ajax_get_tour_setlist() {
        check_ajax_referer('ibl_tour_manager_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Unauthorized', 'indie-backline-tour-manager')));
        }
        
        $tour_id = isset($_POST['tour_id']) ? intval($_POST['tour_id']) : 0;
        
        if ($tour_id > 0) {
            $setlist = $this->database->get_tour_setlist($tour_id);
            if ($setlist) {
                $songs = $this->database->get_setlist_songs($setlist['id']);
                $setlist['songs'] = $songs;
                wp_send_json_success(array('data' => $setlist));
            } else {
                wp_send_json_success(array('data' => null));
            }
        } else {
            wp_send_json_error(array('message' => __('Invalid tour ID', 'indie-backline-tour-manager')));
        }
    }
    
    /**
     * AJAX: Save setlist (can be for tour or stop)
     */
    public function ajax_save_setlist() {
        check_ajax_referer('ibl_tour_manager_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Unauthorized', 'indie-backline-tour-manager')));
        }
        
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        $tour_id = isset($_POST['tour_id']) && !empty($_POST['tour_id']) ? intval($_POST['tour_id']) : null;
        $stop_id = isset($_POST['stop_id']) && !empty($_POST['stop_id']) ? intval($_POST['stop_id']) : null;
        
        // Must have either tour_id or stop_id
        if (empty($tour_id) && empty($stop_id)) {
            wp_send_json_error(array('message' => __('Tour ID or Stop ID is required', 'indie-backline-tour-manager')));
        }
        
        $data = array(
            'name' => isset($_POST['name']) ? sanitize_text_field($_POST['name']) : '',
            'notes' => isset($_POST['notes']) ? sanitize_textarea_field($_POST['notes']) : '',
            'full_setlist_audio_id' => isset($_POST['full_setlist_audio_id']) && !empty($_POST['full_setlist_audio_id']) ? intval($_POST['full_setlist_audio_id']) : null
        );
        
        if ($tour_id) {
            $data['tour_id'] = $tour_id;
        }
        if ($stop_id) {
            $data['stop_id'] = $stop_id;
        }
        
        if ($id > 0) {
            $result = $this->database->update_setlist($id, $data);
            $setlist_id = $id;
        } else {
            $result = $this->database->insert_setlist($data);
            global $wpdb;
            $setlist_id = $wpdb->insert_id;
        }
        
        if ($result !== false) {
            // Ensure we have a valid setlist_id
            if ($setlist_id == 0 && $id > 0) {
                $setlist_id = $id;
            }
            wp_send_json_success(array(
                'message' => __('Setlist saved successfully', 'indie-backline-tour-manager'),
                'setlist_id' => intval($setlist_id)
            ));
        } else {
            global $wpdb;
            $error_message = __('Failed to save setlist', 'indie-backline-tour-manager');
            if ($wpdb->last_error) {
                $error_message .= ': ' . $wpdb->last_error;
                IBL_Tour_Manager_Logger::log('DB Error (save setlist): ' . $wpdb->last_error);
            }
            wp_send_json_error(array('message' => $error_message));
        }
    }
    
    /**
     * AJAX: Delete setlist
     */
    public function ajax_delete_setlist() {
        check_ajax_referer('ibl_tour_manager_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Unauthorized', 'indie-backline-tour-manager')));
        }
        
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        
        if ($id > 0) {
            $result = $this->database->delete_setlist($id);
            if ($result !== false) {
                wp_send_json_success(array('message' => __('Setlist deleted successfully', 'indie-backline-tour-manager')));
            } else {
                wp_send_json_error(array('message' => __('Failed to delete setlist', 'indie-backline-tour-manager')));
            }
        } else {
            wp_send_json_error(array('message' => __('Invalid setlist ID', 'indie-backline-tour-manager')));
        }
    }
    
    /**
     * AJAX: Save setlist song
     */
    public function ajax_save_setlist_song() {
        check_ajax_referer('ibl_tour_manager_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Unauthorized', 'indie-backline-tour-manager')));
        }
        
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        $setlist_id = isset($_POST['setlist_id']) ? intval($_POST['setlist_id']) : 0;
        $song_name = isset($_POST['song_name']) ? trim($_POST['song_name']) : '';
        
        if (empty($setlist_id)) {
            wp_send_json_error(array('message' => __('Setlist ID is required', 'indie-backline-tour-manager')));
        }
        
        if (empty($song_name)) {
            wp_send_json_error(array('message' => __('Song name is required', 'indie-backline-tour-manager')));
        }
        
        $data = array(
            'setlist_id' => $setlist_id,
            'song_name' => $song_name,
            'song_order' => isset($_POST['song_order']) ? intval($_POST['song_order']) : 0,
            'notes' => isset($_POST['notes']) ? sanitize_textarea_field($_POST['notes']) : '',
            'audio_file_id' => isset($_POST['audio_file_id']) && !empty($_POST['audio_file_id']) ? intval($_POST['audio_file_id']) : null,
            'bpm' => isset($_POST['bpm']) && !empty($_POST['bpm']) ? intval($_POST['bpm']) : null,
            'song_key' => isset($_POST['song_key']) && !empty($_POST['song_key']) ? sanitize_text_field($_POST['song_key']) : null
        );
        
        if ($id > 0) {
            $result = $this->database->update_setlist_song($id, $data);
            $song_id = $id;
        } else {
            $result = $this->database->insert_setlist_song($data);
            global $wpdb;
            $song_id = $wpdb->insert_id;
        }
        
        if ($result !== false) {
            wp_send_json_success(array(
                'message' => __('Song saved successfully', 'indie-backline-tour-manager'),
                'song_id' => $song_id
            ));
        } else {
            wp_send_json_error(array('message' => __('Failed to save song', 'indie-backline-tour-manager')));
        }
    }
    
    /**
     * AJAX: Delete setlist song
     */
    public function ajax_delete_setlist_song() {
        check_ajax_referer('ibl_tour_manager_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Unauthorized', 'indie-backline-tour-manager')));
        }
        
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        
        if ($id > 0) {
            $result = $this->database->delete_setlist_song($id);
            if ($result !== false) {
                wp_send_json_success(array('message' => __('Song deleted successfully', 'indie-backline-tour-manager')));
            } else {
                wp_send_json_error(array('message' => __('Failed to delete song', 'indie-backline-tour-manager')));
            }
        } else {
            wp_send_json_error(array('message' => __('Invalid song ID', 'indie-backline-tour-manager')));
        }
    }
    
    /**
     * AJAX: Reorder setlist songs
     */
    public function ajax_reorder_setlist_songs() {
        check_ajax_referer('ibl_tour_manager_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Unauthorized', 'indie-backline-tour-manager')));
        }
        
        $setlist_id = isset($_POST['setlist_id']) ? intval($_POST['setlist_id']) : 0;
        $orders = isset($_POST['orders']) ? $_POST['orders'] : array();
        
        if ($setlist_id > 0 && is_array($orders)) {
            $song_orders = array();
            foreach ($orders as $order_data) {
                if (isset($order_data['id']) && isset($order_data['order'])) {
                    $song_orders[intval($order_data['id'])] = intval($order_data['order']);
                }
            }
            
            if (!empty($song_orders)) {
                $result = $this->database->reorder_setlist_songs($setlist_id, $song_orders);
                if ($result) {
                    wp_send_json_success(array('message' => __('Songs reordered successfully', 'indie-backline-tour-manager')));
                } else {
                    wp_send_json_error(array('message' => __('Failed to reorder songs', 'indie-backline-tour-manager')));
                }
            } else {
                wp_send_json_error(array('message' => __('No songs to reorder', 'indie-backline-tour-manager')));
            }
        } else {
            wp_send_json_error(array('message' => __('Invalid data', 'indie-backline-tour-manager')));
        }
    }

    /**
     * AJAX: Get audio metadata (duration, bpm, key)
     */
    public function ajax_get_audio_meta() {
        check_ajax_referer('ibl_tour_manager_admin_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Unauthorized', 'indie-backline-tour-manager')));
        }

        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        if ($id <= 0) {
            wp_send_json_error(array('message' => __('Invalid audio ID', 'indie-backline-tour-manager')));
        }

        $bpm = null;
        $song_key = null;

        $file = get_attached_file($id);
        if ($file && file_exists($file)) {
            $meta = wp_read_audio_metadata($file);
            if (is_array($meta)) {
                if (!empty($meta['bpm'])) {
                    $bpm = (int) $meta['bpm'];
                }
                if (!empty($meta['initial_key'])) {
                    $song_key = sanitize_text_field($meta['initial_key']);
                }
                if (!empty($meta['id3']) && is_array($meta['id3'])) {
                    if ($bpm === null && !empty($meta['id3']['bpm'])) {
                        $bpm = (int) $meta['id3']['bpm'];
                    }
                    if ($song_key === null) {
                        if (!empty($meta['id3']['initial_key'])) {
                            $song_key = sanitize_text_field($meta['id3']['initial_key']);
                        } elseif (!empty($meta['id3']['key'])) {
                            $song_key = sanitize_text_field($meta['id3']['key']);
                        }
                    }
                }
            }
        }

        wp_send_json_success(array(
            'bpm' => $bpm,
            'song_key' => $song_key
        ));
    }
    
    /**
     * AJAX: Get a single setlist (by ID) with songs — works for standalone, tour, or venue setlists.
     */
    public function ajax_get_standalone_setlist() {
        check_ajax_referer('ibl_tour_manager_admin_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Unauthorized', 'indie-backline-tour-manager')));
        }
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        if ($id <= 0) {
            wp_send_json_error(array('message' => __('Invalid setlist ID', 'indie-backline-tour-manager')));
        }
        $setlist = $this->database->get_setlist_by_id($id);
        if (!$setlist) {
            wp_send_json_error(array('message' => __('Setlist not found', 'indie-backline-tour-manager')));
        }
        $setlist['songs'] = $this->database->get_setlist_songs($id);
        wp_send_json_success(array('data' => $setlist));
    }
    
    /**
     * AJAX: Save standalone setlist (create or update). Enforces free = 1 active standalone setlist.
     * When updating a setlist that belongs to a tour or venue, preserves tour_id/stop_id so edits sync everywhere.
     */
    public function ajax_save_standalone_setlist() {
        check_ajax_referer('ibl_tour_manager_admin_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Unauthorized', 'indie-backline-tour-manager')));
        }
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        $name = isset($_POST['name']) ? sanitize_text_field($_POST['name']) : '';
        $data = array(
            'name' => $name,
            'notes' => isset($_POST['notes']) ? sanitize_textarea_field($_POST['notes']) : '',
            'full_setlist_audio_id' => isset($_POST['full_setlist_audio_id']) && $_POST['full_setlist_audio_id'] !== '' ? intval($_POST['full_setlist_audio_id']) : null
        );
        
        if ($id > 0) {
            $existing = $this->database->get_setlist_by_id($id);
            if (!$existing) {
                wp_send_json_error(array('message' => __('Setlist not found', 'indie-backline-tour-manager')));
            }
            // When setlist is linked to tour or venue, only update name/notes/audio — preserve tour_id/stop_id so it stays in sync.
            if (!empty($existing['tour_id']) || !empty($existing['stop_id'])) {
                // Do not pass tour_id or stop_id; update_setlist will only change the fields we send.
            } else {
                $data['tour_id'] = null;
                $data['stop_id'] = null;
            }
            $result = $this->database->update_setlist($id, $data);
            if ($result !== false) {
                wp_send_json_success(array('message' => __('Setlist updated.', 'indie-backline-tour-manager'), 'setlist_id' => $id));
            }
            wp_send_json_error(array('message' => __('Failed to update setlist', 'indie-backline-tour-manager')));
        }
        
        // Creating new standalone setlist: enforce free limit (1 active)
        $data['tour_id'] = null;
        $data['stop_id'] = null;
        if (!IBL_Tour_Manager_License::is_premium() && $this->database->count_active_standalone_setlists() >= 1) {
            wp_send_json_error(array('message' => __('Free version allows one active setlist. Archive an existing setlist or upgrade to Premium for unlimited setlists.', 'indie-backline-tour-manager')));
        }
        
        $data['archived'] = 0;
        $result = $this->database->insert_setlist($data);
        if ($result !== false) {
            global $wpdb;
            $setlist_id = (int) $wpdb->insert_id;
            wp_send_json_success(array('message' => __('Setlist created.', 'indie-backline-tour-manager'), 'setlist_id' => $setlist_id));
        }
        global $wpdb;
        $err_msg = __('Failed to create setlist.', 'indie-backline-tour-manager');
        if (!empty($wpdb->last_error)) {
            $err_msg .= ' ' . $wpdb->last_error;
        }
        wp_send_json_error(array('message' => $err_msg));
    }
    
    /**
     * AJAX: Archive a setlist (standalone, tour, or venue). Changes sync everywhere.
     */
    public function ajax_archive_setlist() {
        check_ajax_referer('ibl_tour_manager_admin_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Unauthorized', 'indie-backline-tour-manager')));
        }
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        if ($id <= 0) {
            wp_send_json_error(array('message' => __('Invalid setlist ID', 'indie-backline-tour-manager')));
        }
        $setlist = $this->database->get_setlist_by_id($id);
        if (!$setlist) {
            wp_send_json_error(array('message' => __('Setlist not found', 'indie-backline-tour-manager')));
        }
        $result = $this->database->update_setlist($id, array('archived' => 1));
        if ($result !== false) {
            wp_send_json_success(array('message' => __('Setlist archived.', 'indie-backline-tour-manager')));
        }
        wp_send_json_error(array('message' => __('Failed to archive setlist', 'indie-backline-tour-manager')));
    }
    
    /**
     * AJAX: Unarchive a setlist. Enforces free = 1 active standalone setlist only when unarchiving a standalone setlist.
     */
    public function ajax_unarchive_setlist() {
        check_ajax_referer('ibl_tour_manager_admin_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Unauthorized', 'indie-backline-tour-manager')));
        }
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        if ($id <= 0) {
            wp_send_json_error(array('message' => __('Invalid setlist ID', 'indie-backline-tour-manager')));
        }
        $setlist = $this->database->get_setlist_by_id($id);
        if (!$setlist) {
            wp_send_json_error(array('message' => __('Setlist not found', 'indie-backline-tour-manager')));
        }
        $is_standalone = empty($setlist['tour_id']) && empty($setlist['stop_id']);
        if ($is_standalone && !IBL_Tour_Manager_License::is_premium() && $this->database->count_active_standalone_setlists() >= 1) {
            wp_send_json_error(array('message' => __('Free version allows one active setlist. Archive your active setlist first, or upgrade to Premium.', 'indie-backline-tour-manager')));
        }
        $result = $this->database->update_setlist($id, array('archived' => 0));
        if ($result !== false) {
            wp_send_json_success(array('message' => __('Setlist restored.', 'indie-backline-tour-manager')));
        }
        wp_send_json_error(array('message' => __('Failed to restore setlist', 'indie-backline-tour-manager')));
    }
    
    /**
     * AJAX: Delete a setlist (and its songs). Works for any setlist; removal reflects in tour/venue as well.
     */
    public function ajax_delete_standalone_setlist() {
        check_ajax_referer('ibl_tour_manager_admin_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Unauthorized', 'indie-backline-tour-manager')));
        }
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        if ($id <= 0) {
            wp_send_json_error(array('message' => __('Invalid setlist ID', 'indie-backline-tour-manager')));
        }
        $setlist = $this->database->get_setlist_by_id($id);
        if (!$setlist) {
            wp_send_json_error(array('message' => __('Setlist not found', 'indie-backline-tour-manager')));
        }
        $result = $this->database->delete_setlist($id);
        if ($result !== false) {
            wp_send_json_success(array('message' => __('Setlist deleted.', 'indie-backline-tour-manager')));
        }
        wp_send_json_error(array('message' => __('Failed to delete setlist', 'indie-backline-tour-manager')));
    }
    
    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_menu_page(
            __('IB Tour Manager', 'indie-backline-tour-manager'),
            __('IB Tour Manager', 'indie-backline-tour-manager'),
            'manage_options',
            'indie-backline-tour-manager',
            array($this, 'render_admin_page'),
            'dashicons-location-alt',
            30
        );
        
        $this->setlists_page_hook = add_submenu_page(
            'indie-backline-tour-manager',
            __('Setlists', 'indie-backline-tour-manager'),
            __('Setlists', 'indie-backline-tour-manager'),
            'manage_options',
            'ibl-tour-manager-setlists',
            array($this, 'render_setlists_page')
        );
        
        add_submenu_page(
            'indie-backline-tour-manager',
            __('Settings', 'indie-backline-tour-manager'),
            __('Settings', 'indie-backline-tour-manager'),
            'manage_options',
            'ibl-tour-manager-settings',
            array($this, 'render_settings_page')
        );
    }
    
    /**
     * Enqueue admin assets
     */
    public function enqueue_admin_assets($hook) {
        $main_page = ('toplevel_page_indie-backline-tour-manager' === $hook);
        $settings_page = ('indie-backline-tour-manager_page_ibl-tour-manager-settings' === $hook);
        $setlists_page = ($this->setlists_page_hook && $hook === $this->setlists_page_hook);
        if (!$main_page && !$settings_page && !$setlists_page) {
            return;
        }
        
        wp_enqueue_style(
            'ibl-tour-manager-admin',
            IBL_TOUR_MANAGER_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            IBL_TOUR_MANAGER_VERSION
        );
        
        wp_enqueue_script('jquery');
        wp_enqueue_script('jquery-ui-sortable');
        wp_enqueue_media(); // WordPress Media Library
        wp_enqueue_script(
            'ibl-tour-manager-admin',
            IBL_TOUR_MANAGER_PLUGIN_URL . 'assets/js/admin.js',
            array('jquery', 'jquery-ui-sortable'),
            IBL_TOUR_MANAGER_VERSION,
            true
        );
        
        $localize = array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('ibl_tour_manager_admin_nonce'),
            'googleMapsApiKey' => IBL_Tour_Manager_Settings::get_option('ibl_tour_manager_google_maps_api_key'),
            'page' => $setlists_page ? 'setlists' : ($main_page ? 'tours' : 'settings')
        );
        wp_localize_script('ibl-tour-manager-admin', 'iblTourManagerAdmin', $localize);
        
        if ($setlists_page) {
            wp_enqueue_script(
                'ibl-tour-manager-setlists-admin',
                IBL_TOUR_MANAGER_PLUGIN_URL . 'assets/js/setlists-admin.js',
                array('jquery', 'jquery-ui-sortable'),
                IBL_TOUR_MANAGER_VERSION,
                true
            );
            wp_localize_script('ibl-tour-manager-setlists-admin', 'iblTourManagerSetlists', array(
                'ajaxUrl' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('ibl_tour_manager_admin_nonce'),
                'isPremium' => IBL_Tour_Manager_License::is_premium(),
                'maxActiveSetlists' => IBL_Tour_Manager_License::is_premium() ? 0 : 1,
                'i18n' => array(
                    'confirmDelete' => __('Are you sure you want to delete this setlist?', 'indie-backline-tour-manager'),
                    'confirmArchive' => __('Archive this setlist? You can restore it later.', 'indie-backline-tour-manager'),
                    'freeLimitReached' => __('Free version allows one active setlist. Archive an existing setlist or upgrade to Premium for unlimited setlists.', 'indie-backline-tour-manager'),
                )
            ));
        }
        
        // Google Maps API
        $api_key = IBL_Tour_Manager_Settings::get_option('ibl_tour_manager_google_maps_api_key');
        if ($api_key) {
            wp_enqueue_script(
                'google-maps',
                'https://maps.googleapis.com/maps/api/js?key=' . esc_attr($api_key) . '&libraries=places,geometry',
                array(),
                null,
                true
            );
        }
    }
    
    /**
     * Render admin page
     */
    public function render_admin_page() {
        $pending_selection = (bool) get_option('ibl_tour_manager_pending_single_tour_selection', 0);
        // Never show free-tier "select one tour" flow when Premium is active (avoids bad UX after reactivation).
        if (IBL_Tour_Manager_License::is_premium()) {
            $pending_selection = false;
        }
        if ($pending_selection) {
            $tours = $this->database->get_all_tours(true);
            $selected_tour_id = 0;
            $stops = array();
            $standalone_setlists = array();
        } else {
            $tours = $this->database->get_all_tours(true);
            $selected_tour_id = isset($_GET['tour_id']) ? absint($_GET['tour_id']) : (count($tours) > 0 ? $tours[0]['id'] : 0);
            $stops = $selected_tour_id > 0 ? $this->database->get_all_stops($selected_tour_id) : array();
            $standalone_setlists = $this->database->get_all_setlists_for_library_dropdown();
        }
        if (!isset($standalone_setlists)) {
            $standalone_setlists = array();
        }
        include IBL_TOUR_MANAGER_PLUGIN_DIR . 'templates/admin-page.php';
    }
    
    /**
     * Render Setlists admin page (all setlists: standalone, tour, and venue — single source of truth)
     */
    public function render_setlists_page() {
        $setlists = $this->database->get_all_setlists_with_archived();
        foreach ($setlists as &$setlist) {
            $setlist['song_count'] = count($this->database->get_setlist_songs($setlist['id']));
        }
        unset($setlist);
        $active_count = $this->database->count_active_standalone_setlists();
        $is_premium = IBL_Tour_Manager_License::is_premium();
        $can_add = $is_premium || $active_count < 1;
        include IBL_TOUR_MANAGER_PLUGIN_DIR . 'templates/setlists-page.php';
    }
    
    /**
     * Render settings page
     */
    public function render_settings_page() {
        include IBL_TOUR_MANAGER_PLUGIN_DIR . 'templates/settings-page.php';
    }
    
    /**
     * Register settings via centralized registry.
     */
    public function register_settings() {
        IBL_Tour_Manager_Settings::register_settings();
    }
    
    /**
     * AJAX: Save tour
     */
    public function ajax_save_tour() {
        check_ajax_referer('ibl_tour_manager_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Unauthorized', 'indie-backline-tour-manager')));
        }
        
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        $tour_name = isset($_POST['tour_name']) ? sanitize_text_field(wp_unslash($_POST['tour_name'])) : '';
        
        if (empty($tour_name)) {
            wp_send_json_error(array('message' => __('Tour name is required', 'indie-backline-tour-manager')));
        }

        // Free tier: only one active tour; block creating a second
        if ($id == 0 && !IBL_Tour_Manager_License::is_premium() && $this->database->count_active_tours() >= 1) {
            wp_send_json_error(array('message' => __('The free version allows one tour at a time. Upgrade to the Premium Extension to manage multiple tours.', 'indie-backline-tour-manager')));
        }
        
        // Check for duplicate tour name (excluding current tour if editing)
        $existing_tour = $this->database->get_tour_by_name($tour_name);
        if ($existing_tour && ($id == 0 || $existing_tour['id'] != $id)) {
            wp_send_json_error(array('message' => __('A tour with this name already exists. Please choose a different name.', 'indie-backline-tour-manager')));
        }
        
        $data = array(
            'tour_name' => $tour_name,
            'description' => isset($_POST['description']) ? sanitize_textarea_field(wp_unslash($_POST['description'])) : ''
        );
        
        if ($id > 0) {
            $result = $this->database->update_tour($id, $data);
            $tour_id = $id;
        } else {
            $result = $this->database->insert_tour($data);
            global $wpdb;
            $tour_id = $wpdb->insert_id;
        }
        
        if ($result !== false) {
            wp_send_json_success(array(
                'message' => __('Tour saved successfully', 'indie-backline-tour-manager'),
                'tour_id' => $tour_id
            ));
        } else {
            wp_send_json_error(array('message' => __('Failed to save tour', 'indie-backline-tour-manager')));
        }
    }
    
    /**
     * AJAX: Get tour
     */
    public function ajax_get_tour() {
        check_ajax_referer('ibl_tour_manager_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Unauthorized', 'indie-backline-tour-manager')));
        }
        
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        
        if ($id > 0) {
            $tour = $this->database->get_tour($id);
            if ($tour) {
                wp_send_json_success(array('data' => $tour));
            } else {
                wp_send_json_error(array('message' => __('Tour not found', 'indie-backline-tour-manager')));
            }
        } else {
            wp_send_json_error(array('message' => __('Invalid tour ID', 'indie-backline-tour-manager')));
        }
    }
    
    /**
     * AJAX: Delete tour
     */
    public function ajax_delete_tour() {
        check_ajax_referer('ibl_tour_manager_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Unauthorized', 'indie-backline-tour-manager')));
        }
        
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        
        if ($id > 0) {
            $result = $this->database->delete_tour($id);
            if ($result !== false) {
                wp_send_json_success(array('message' => __('Tour deleted successfully', 'indie-backline-tour-manager')));
            } else {
                wp_send_json_error(array('message' => __('Failed to delete tour', 'indie-backline-tour-manager')));
            }
        } else {
            wp_send_json_error(array('message' => __('Invalid tour ID', 'indie-backline-tour-manager')));
        }
    }
    
    /**
     * AJAX: Get stop
     */
    public function ajax_get_stop() {
        check_ajax_referer('ibl_tour_manager_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Unauthorized', 'indie-backline-tour-manager')));
        }
        
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        
        if ($id > 0) {
            $stop = $this->database->get_stop($id);
            if ($stop) {
                wp_send_json_success(array('data' => $stop));
            } else {
                wp_send_json_error(array('message' => __('Stop not found', 'indie-backline-tour-manager')));
            }
        } else {
            wp_send_json_error(array('message' => __('Invalid stop ID', 'indie-backline-tour-manager')));
        }
    }
    
    /**
     * AJAX: Save stop
     */
    public function ajax_save_stop() {
        check_ajax_referer('ibl_tour_manager_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Unauthorized', 'indie-backline-tour-manager')));
        }
        
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        $tour_id = isset($_POST['tour_id']) ? intval($_POST['tour_id']) : 0;
        
        // Combine date and time fields into datetime format
        $stop_date = isset($_POST['stop_date']) ? sanitize_text_field(wp_unslash($_POST['stop_date'])) : '';
        $doors_open_time = isset($_POST['doors_open_time']) ? sanitize_text_field(wp_unslash($_POST['doors_open_time'])) : '';
        $sound_check_time = isset($_POST['sound_check_time']) ? sanitize_text_field(wp_unslash($_POST['sound_check_time'])) : '';
        $load_in_time = isset($_POST['load_in_time']) ? sanitize_text_field(wp_unslash($_POST['load_in_time'])) : '';
        $play_time = isset($_POST['play_time']) ? sanitize_text_field(wp_unslash($_POST['play_time'])) : '';
        
        $stop_type = isset($_POST['stop_type']) ? sanitize_text_field(wp_unslash($_POST['stop_type'])) : 'venue';
        $allowed_stop_types = array('launching_point', 'stop', 'venue', 'ending_point');
        if (!in_array($stop_type, $allowed_stop_types, true)) {
            $stop_type = 'venue';
        }
        $time_spent = isset($_POST['time_spent']) ? intval($_POST['time_spent']) : 0;
        // Normalize checkbox-like values safely (also handles duplicate params that may arrive as arrays).
        $normalize_flag = function($value, $default = 0) {
            if ($value === null) {
                return (int) $default;
            }
            if (is_array($value)) {
                $value = end($value);
            }
            if (is_string($value)) {
                $value = trim($value);
            }
            return ($value === 1 || $value === '1' || $value === true || $value === 'true' || $value === 'on') ? 1 : 0;
        };
        $is_tba = $normalize_flag(isset($_POST['is_tba']) ? $_POST['is_tba'] : null, 0) === 1;
        $posted_flags = null;
        if (isset($_POST['ibl_save_flags']) && is_string($_POST['ibl_save_flags']) && $_POST['ibl_save_flags'] !== '') {
            $decoded_flags = json_decode(wp_unslash($_POST['ibl_save_flags']), true);
            if (is_array($decoded_flags)) {
                $posted_flags = $decoded_flags;
                if (array_key_exists('is_tba', $posted_flags)) {
                    $is_tba = $normalize_flag($posted_flags['is_tba'], 0) === 1;
                }
            }
        }
        
        // Validate date is required for all types (including TBA)
        if (empty($stop_date)) {
            wp_send_json_error(array('message' => __('Date is required', 'indie-backline-tour-manager')));
        }
        
        // Check if launching point already exists (only one allowed per tour)
        if ($stop_type === 'launching_point') {
            $existing_launching_point = $this->database->get_launching_point($tour_id, $id);
            if ($existing_launching_point) {
                wp_send_json_error(array('message' => __('A launching point already exists for this tour. Only one launching point is allowed.', 'indie-backline-tour-manager')));
            }
        }
        
        // Check if ending point already exists (only one allowed per tour)
        if ($stop_type === 'ending_point') {
            $existing_ending_point = $this->database->get_ending_point($tour_id, $id);
            if ($existing_ending_point) {
                wp_send_json_error(array('message' => __('An ending point already exists for this tour. Only one ending point is allowed.', 'indie-backline-tour-manager')));
            }
        }
        
        // Validate based on stop type (when not TBA, location/time_spent required as usual)
        if ($stop_type === 'venue') {
            // Venues: all times optional
        } elseif ($stop_type === 'stop' && !$is_tba) {
            // Stops require time_spent (in minutes) when not TBA
            if (empty($time_spent) || $time_spent <= 0) {
                wp_send_json_error(array('message' => __('Time spent (in minutes) is required for stops', 'indie-backline-tour-manager')));
            }
        }
        // Launching points don't require any times; TBA makes other fields optional
        
        // Build datetime strings
        $doors_open_datetime = '';
        $sound_check_datetime = '';
        $load_in_datetime = '';
        $play_datetime = '';
        
        if ($stop_type === 'venue') {
            $doors_open_datetime = ($stop_date && $doors_open_time) ? $stop_date . ' ' . $doors_open_time . ':00' : '';
            $sound_check_datetime = ($stop_date && $sound_check_time) ? $stop_date . ' ' . $sound_check_time . ':00' : '';
            $load_in_datetime = ($stop_date && $load_in_time) ? $stop_date . ' ' . $load_in_time . ':00' : '';
            $play_datetime = ($stop_date && $play_time) ? $stop_date . ' ' . $play_time . ':00' : '';
        } elseif ($stop_type === 'stop') {
            // Stops don't have user-facing time fields; leave load_in_time empty.
            // stop_date handles ordering; calculator skips departure calc when no real time exists.
            $load_in_datetime = '';
        } elseif ($stop_type === 'launching_point' || $stop_type === 'ending_point') {
            // For launching point: store date with midnight for calculator reference.
            // For ending point: optional "arrive by" time; store date + time or date + midnight.
            if ($stop_type === 'ending_point') {
                $arrive_by_time = isset($_POST['arrive_by_time']) ? sanitize_text_field(wp_unslash($_POST['arrive_by_time'])) : '';
                $load_in_datetime = ($stop_date && $arrive_by_time !== '') ? $stop_date . ' ' . $arrive_by_time . ':00' : ($stop_date ? $stop_date . ' 00:00:00' : '');
            } else {
                $load_in_datetime = $stop_date . ' 00:00:00';
            }
        }
        // TBA venues: rely on stop_date for ordering; don't store a placeholder time
        // Venues: leave load_in_time/play_time null when user left them blank; date is stored in stop_date
        $latitude = (isset($_POST['latitude']) && is_numeric($_POST['latitude'])) ? (float) $_POST['latitude'] : null;
        $longitude = (isset($_POST['longitude']) && is_numeric($_POST['longitude'])) ? (float) $_POST['longitude'] : null;

        $data = array(
            'tour_id' => $tour_id,
            'venue_name' => isset($_POST['venue_name']) ? sanitize_text_field(wp_unslash($_POST['venue_name'])) : '',
            'address' => isset($_POST['address']) ? sanitize_text_field(wp_unslash($_POST['address'])) : '',
            'city' => isset($_POST['city']) ? sanitize_text_field(wp_unslash($_POST['city'])) : '',
            'state' => isset($_POST['state']) ? sanitize_text_field(wp_unslash($_POST['state'])) : '',
            'zip' => isset($_POST['zip']) ? sanitize_text_field(wp_unslash($_POST['zip'])) : '',
            'full_address' => isset($_POST['full_address']) ? sanitize_text_field(wp_unslash($_POST['full_address'])) : '',
            'stop_date' => $stop_date,
            'doors_open_time' => $doors_open_datetime,
            'sound_check_time' => $sound_check_datetime,
            'load_in_time' => $load_in_datetime,
            'play_time' => $play_datetime,
            'stop_type' => $stop_type,
            'time_spent' => $time_spent > 0 ? $time_spent : null,
            'buy_tickets_url' => isset($_POST['buy_tickets_url']) ? esc_url_raw(wp_unslash($_POST['buy_tickets_url'])) : null,
            'is_tba' => $is_tba ? 1 : 0,
            'flyer_image_id' => isset($_POST['flyer_image_id']) && $_POST['flyer_image_id'] !== '' ? absint($_POST['flyer_image_id']) : null,
            'latitude' => $latitude,
            'longitude' => $longitude,
        );
        // Display flags: use dedicated keys from our AJAX payload so nothing else can override (e.g. form or plugin)
        $band_val = isset($_POST['ibl_save_show_in_band_view']) ? $_POST['ibl_save_show_in_band_view'] : (isset($_POST['show_in_band_view']) ? $_POST['show_in_band_view'] : null);
        $fan_val = isset($_POST['ibl_save_show_in_fan_view']) ? $_POST['ibl_save_show_in_fan_view'] : (isset($_POST['show_in_fan_view']) ? $_POST['show_in_fan_view'] : null);
        if (is_array($posted_flags)) {
            if (array_key_exists('show_in_band_view', $posted_flags)) {
                $band_val = $posted_flags['show_in_band_view'];
            }
            if (array_key_exists('show_in_fan_view', $posted_flags)) {
                $fan_val = $posted_flags['show_in_fan_view'];
            }
        }
        if ($id > 0) {
            // Update: only set from POST when we have our explicit value (so unchecked = 0 is preserved)
            if ($band_val !== null) {
                $data['show_in_band_view'] = $normalize_flag($band_val, 0);
            }
            if ($fan_val !== null) {
                $data['show_in_fan_view'] = $normalize_flag($fan_val, 0);
            }
        } else {
            // New stop: use POST value or defaults (band=1, fan=1 for venue else 0)
            $data['show_in_band_view'] = ($band_val !== null) ? $normalize_flag($band_val, 1) : 1;
            $data['show_in_fan_view'] = ($fan_val !== null) ? $normalize_flag($fan_val, ($stop_type === 'venue') ? 1 : 0) : (($stop_type === 'venue') ? 1 : 0);
        }
        $normalized_band = isset($data['show_in_band_view']) ? (int) $data['show_in_band_view'] : null;
        $normalized_fan = isset($data['show_in_fan_view']) ? (int) $data['show_in_fan_view'] : null;
        if ($id == 0) {
            $existing_stops = $this->database->get_all_stops($data['tour_id']);
            $data['stop_order'] = count($existing_stops);
        } else {
            // Keep existing order when updating
            $existing_stop = $this->database->get_stop($id);
            $data['stop_order'] = $existing_stop ? $existing_stop['stop_order'] : 0;
        }
        
        if ($id > 0) {
            $result = $this->database->update_stop($id, $data);
            $stop_id = $id;
        } else {
            $result = $this->database->insert_stop($data);
            global $wpdb;
            $stop_id = $wpdb->insert_id;
        }
        
        if ($result !== false) {
            // Hard lock display/TBA flags to the normalized values in this request.
            // This protects against any intermediate parsing or update edge-case that may skip a column.
            $force_update = array('is_tba' => $is_tba ? 1 : 0);
            $force_format = array('%d');
            if ($normalized_band !== null) {
                $force_update['show_in_band_view'] = (int) $normalized_band;
                $force_format[] = '%d';
            }
            if ($normalized_fan !== null) {
                $force_update['show_in_fan_view'] = (int) $normalized_fan;
                $force_format[] = '%d';
            }
            if (!empty($force_update)) {
                global $wpdb;
                $wpdb->update(
                    $this->database->get_stops_table_name(),
                    $force_update,
                    array('id' => (int) $stop_id),
                    $force_format,
                    array('%d')
                );
            }

            $saved_stop = $this->database->get_stop($stop_id);
            wp_send_json_success(array(
                'message' => __('Stop saved successfully', 'indie-backline-tour-manager'),
                'stop_id' => (int) $stop_id,
                'debug' => array(
                    'received' => array(
                        'is_tba' => isset($_POST['is_tba']) ? $_POST['is_tba'] : null,
                        'show_in_band_view' => isset($_POST['show_in_band_view']) ? $_POST['show_in_band_view'] : null,
                        'show_in_fan_view' => isset($_POST['show_in_fan_view']) ? $_POST['show_in_fan_view'] : null,
                        'ibl_save_show_in_band_view' => isset($_POST['ibl_save_show_in_band_view']) ? $_POST['ibl_save_show_in_band_view'] : null,
                        'ibl_save_show_in_fan_view' => isset($_POST['ibl_save_show_in_fan_view']) ? $_POST['ibl_save_show_in_fan_view'] : null,
                    ),
                    'normalized' => array(
                        'is_tba' => $is_tba ? 1 : 0,
                        'show_in_band_view' => $normalized_band,
                        'show_in_fan_view' => $normalized_fan,
                    ),
                    'saved' => array(
                        'is_tba' => isset($saved_stop['is_tba']) ? (int) $saved_stop['is_tba'] : null,
                        'show_in_band_view' => isset($saved_stop['show_in_band_view']) ? (int) $saved_stop['show_in_band_view'] : null,
                        'show_in_fan_view' => isset($saved_stop['show_in_fan_view']) ? (int) $saved_stop['show_in_fan_view'] : null,
                    ),
                ),
            ));
        } else {
            global $wpdb;
            $error_message = __('Failed to save stop', 'indie-backline-tour-manager');
            if ($wpdb->last_error) {
                IBL_Tour_Manager_Logger::log('DB Error: ' . $wpdb->last_error);
                $error_message .= ' ' . $wpdb->last_error;
            }
            
            // Validate which fields might be missing
            $missing_fields = array();
            if (empty($data['tour_id'])) $missing_fields[] = 'Tour ID';
            if (empty($data['venue_name'])) $missing_fields[] = 'Venue Name';
            if (empty($data['address'])) $missing_fields[] = 'Address';
            if (empty($data['city'])) $missing_fields[] = 'City';
            if (empty($data['state'])) $missing_fields[] = 'State';
            
            // Only require times for venues, not launching points
            if ($stop_type === 'venue') {
                // Times are optional for venues
            }
            
            if (!empty($missing_fields)) {
                $error_message .= '. Missing Required Fields: ' . implode(', ', $missing_fields);
            }
            
            wp_send_json_error(array('message' => $error_message));
        }
    }
    
    /**
     * AJAX: Delete stop
     */
    public function ajax_delete_stop() {
        check_ajax_referer('ibl_tour_manager_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Unauthorized', 'indie-backline-tour-manager')));
        }
        
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        
        if ($id > 0) {
            $existing_stop = $this->database->get_stop($id);
            if (!$existing_stop) {
                wp_send_json_error(array('message' => __('Stop not found', 'indie-backline-tour-manager')));
            }

            $result = $this->database->delete_stop($id);
            if ($result !== false && $result > 0) {
                wp_send_json_success(array('message' => __('Stop deleted successfully', 'indie-backline-tour-manager')));
            } else {
                wp_send_json_error(array('message' => __('Failed to delete stop', 'indie-backline-tour-manager')));
            }
        } else {
            wp_send_json_error(array('message' => __('Invalid stop ID', 'indie-backline-tour-manager')));
        }
    }
    
    /**
     * AJAX: Reorder stops
     */
    public function ajax_reorder_stops() {
        check_ajax_referer('ibl_tour_manager_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Unauthorized', 'indie-backline-tour-manager')));
        }
        
        $orders = isset($_POST['orders']) ? $_POST['orders'] : array();
        
        if (is_array($orders)) {
            foreach ($orders as $order_data) {
                if (isset($order_data['id']) && isset($order_data['order'])) {
                    $this->database->update_stop(
                        intval($order_data['id']),
                        array('stop_order' => intval($order_data['order']))
                    );
                }
            }
            wp_send_json_success(array('message' => __('Order updated successfully', 'indie-backline-tour-manager')));
        } else {
            wp_send_json_error(array('message' => __('Invalid data', 'indie-backline-tour-manager')));
        }
    }
    
    /**
     * AJAX: Geocode address
     */
    public function ajax_geocode_address() {
        check_ajax_referer('ibl_tour_manager_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Unauthorized', 'indie-backline-tour-manager')));
        }
        
        $address = isset($_POST['address']) ? sanitize_text_field($_POST['address']) : '';
        $api_key = IBL_Tour_Manager_Settings::get_option('ibl_tour_manager_google_maps_api_key');
        
        if (empty($address) || empty($api_key)) {
            wp_send_json_error(array('message' => __('Address or API key missing', 'indie-backline-tour-manager')));
        }
        
        $url = 'https://maps.googleapis.com/maps/api/geocode/json?address=' . urlencode($address) . '&key=' . urlencode($api_key);
        $response = wp_remote_get($url);
        
        if (is_wp_error($response)) {
            wp_send_json_error(array('message' => $response->get_error_message()));
        }
        
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        if ($data && isset($data['status']) && $data['status'] === 'OK' && !empty($data['results'])) {
            $location = $data['results'][0]['geometry']['location'];
            wp_send_json_success(array(
                'latitude' => $location['lat'],
                'longitude' => $location['lng'],
                'formatted_address' => $data['results'][0]['formatted_address']
            ));
        } else {
            wp_send_json_error(array('message' => __('Geocoding failed', 'indie-backline-tour-manager')));
        }
    }
    
    /**
     * AJAX: Search venue by name
     */
    public function ajax_search_venue() {
        check_ajax_referer('ibl_tour_manager_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Unauthorized', 'indie-backline-tour-manager')));
        }
        
        $query = isset($_POST['query']) ? sanitize_text_field($_POST['query']) : '';
        $api_key = IBL_Tour_Manager_Settings::get_option('ibl_tour_manager_google_maps_api_key');
        
        if (empty($query) || empty($api_key)) {
            wp_send_json_error(array('message' => __('Query or API key missing', 'indie-backline-tour-manager')));
        }
        
        // First, check cache
        $cached_results = $this->database->search_venue_cache($query);
        if (!empty($cached_results)) {
            $results = array();
            foreach ($cached_results as $cached) {
                $results[] = array(
                    'name' => $cached['venue_name'],
                    'formatted_address' => $cached['full_address'],
                    'address' => $cached['address'],
                    'city' => $cached['city'],
                    'state' => $cached['state'],
                    'zip' => $cached['zip'],
                    'latitude' => $cached['latitude'],
                    'longitude' => $cached['longitude'],
                    'from_cache' => true
                );
            }
            wp_send_json_success(array('results' => $results, 'from_cache' => true));
        }
        
        // If not in cache, use Places API Text Search
        $url = 'https://maps.googleapis.com/maps/api/place/textsearch/json?query=' . urlencode($query) . '&key=' . urlencode($api_key);
        $response = wp_remote_get($url);
        
        if (is_wp_error($response)) {
            wp_send_json_error(array('message' => $response->get_error_message()));
        }
        
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        if ($data && isset($data['status']) && $data['status'] === 'OK' && !empty($data['results'])) {
            $results = array();
            foreach ($data['results'] as $place) {
                $formattedAddress = isset($place['formatted_address']) ? $place['formatted_address'] : '';
                $latitude = isset($place['geometry']['location']['lat']) ? $place['geometry']['location']['lat'] : null;
                $longitude = isset($place['geometry']['location']['lng']) ? $place['geometry']['location']['lng'] : null;
                
                // Initialize address components
                $streetNumber = '';
                $route = '';
                $city = '';
                $state = '';
                $zip = '';
                $address = '';
                
                // Try to get address components from the place data
                if (isset($place['address_components']) && is_array($place['address_components'])) {
                    foreach ($place['address_components'] as $component) {
                        $types = $component['types'];
                        if (in_array('street_number', $types)) {
                            $streetNumber = $component['long_name'];
                        }
                        if (in_array('route', $types)) {
                            $route = $component['long_name'];
                        }
                        if (in_array('locality', $types)) {
                            $city = $component['long_name'];
                        }
                        if (in_array('administrative_area_level_1', $types)) {
                            $state = $component['short_name'];
                        }
                        if (in_array('postal_code', $types)) {
                            $zip = $component['long_name'];
                        }
                    }
                    $address = trim($streetNumber . ' ' . $route);
                }
                
                // If address components are missing, geocode the formatted address
                if (empty($address) && !empty($formattedAddress)) {
                    $geocodeUrl = 'https://maps.googleapis.com/maps/api/geocode/json?address=' . urlencode($formattedAddress) . '&key=' . urlencode($api_key);
                    $geocodeResponse = wp_remote_get($geocodeUrl);
                    
                    if (!is_wp_error($geocodeResponse)) {
                        $geocodeBody = wp_remote_retrieve_body($geocodeResponse);
                        $geocodeData = json_decode($geocodeBody, true);
                        
                        if ($geocodeData && isset($geocodeData['status']) && $geocodeData['status'] === 'OK' && !empty($geocodeData['results'])) {
                            $geocodeResult = $geocodeData['results'][0];
                            if (isset($geocodeResult['address_components'])) {
                                foreach ($geocodeResult['address_components'] as $component) {
                                    $types = $component['types'];
                                    if (in_array('street_number', $types)) {
                                        $streetNumber = $component['long_name'];
                                    }
                                    if (in_array('route', $types)) {
                                        $route = $component['long_name'];
                                    }
                                    if (in_array('locality', $types)) {
                                        $city = $component['long_name'];
                                    }
                                    if (in_array('administrative_area_level_1', $types)) {
                                        $state = $component['short_name'];
                                    }
                                    if (in_array('postal_code', $types)) {
                                        $zip = $component['long_name'];
                                    }
                                }
                                $address = trim($streetNumber . ' ' . $route);
                                
                                // Update coordinates if not already set
                                if (!$latitude && isset($geocodeResult['geometry']['location']['lat'])) {
                                    $latitude = $geocodeResult['geometry']['location']['lat'];
                                }
                                if (!$longitude && isset($geocodeResult['geometry']['location']['lng'])) {
                                    $longitude = $geocodeResult['geometry']['location']['lng'];
                                }
                            }
                        }
                    }
                }
                
                // Save to cache
                $this->database->save_venue_cache(array(
                    'venue_name' => $place['name'],
                    'address' => $address,
                    'city' => $city,
                    'state' => $state,
                    'zip' => $zip,
                    'full_address' => $formattedAddress,
                    'latitude' => $latitude,
                    'longitude' => $longitude
                ), $query);
                
                $results[] = array(
                    'name' => $place['name'],
                    'formatted_address' => $formattedAddress,
                    'address' => $address,
                    'city' => $city,
                    'state' => $state,
                    'zip' => $zip,
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'from_cache' => false
                );
            }
            wp_send_json_success(array('results' => $results, 'from_cache' => false));
        } else {
            wp_send_json_error(array('message' => __('Venue search failed', 'indie-backline-tour-manager')));
        }
    }
    
    /**
     * AJAX: Search address (for launching points)
     */
    public function ajax_search_address() {
        check_ajax_referer('ibl_tour_manager_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Unauthorized', 'indie-backline-tour-manager')));
        }
        
        $query = isset($_POST['query']) ? sanitize_text_field($_POST['query']) : '';
        $api_key = IBL_Tour_Manager_Settings::get_option('ibl_tour_manager_google_maps_api_key');
        
        if (empty($query) || empty($api_key)) {
            wp_send_json_error(array('message' => __('Query or API key missing', 'indie-backline-tour-manager')));
        }
        
        // First check cache
        $cached_results = $this->database->search_venue_cache($query);
        if (!empty($cached_results)) {
            $results = array();
            foreach ($cached_results as $cached) {
                $results[] = array(
                    'name' => $cached['venue_name'],
                    'formatted_address' => $cached['full_address'],
                    'address' => $cached['address'],
                    'city' => $cached['city'],
                    'state' => $cached['state'],
                    'zip' => $cached['zip'],
                    'latitude' => $cached['latitude'],
                    'longitude' => $cached['longitude'],
                    'from_cache' => true
                );
            }
            wp_send_json_success(array('results' => $results, 'from_cache' => true));
        }
        
        // Use Geocoding API for address search
        $url = 'https://maps.googleapis.com/maps/api/geocode/json?address=' . urlencode($query) . '&key=' . urlencode($api_key);
        $response = wp_remote_get($url);
        
        if (is_wp_error($response)) {
            wp_send_json_error(array('message' => $response->get_error_message()));
        }
        
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        if ($data && isset($data['status']) && $data['status'] === 'OK' && !empty($data['results'])) {
            $results = array();
            foreach ($data['results'] as $result) {
                $formatted_address = isset($result['formatted_address']) ? $result['formatted_address'] : '';
                $latitude = isset($result['geometry']['location']['lat']) ? $result['geometry']['location']['lat'] : null;
                $longitude = isset($result['geometry']['location']['lng']) ? $result['geometry']['location']['lng'] : null;
                
                $address_components = array(
                    'street_number' => '',
                    'route' => '',
                    'city' => '',
                    'state' => '',
                    'zip' => ''
                );
                
                if (isset($result['address_components'])) {
                    foreach ($result['address_components'] as $component) {
                        $types = $component['types'];
                        if (in_array('street_number', $types)) {
                            $address_components['street_number'] = $component['long_name'];
                        }
                        if (in_array('route', $types)) {
                            $address_components['route'] = $component['long_name'];
                        }
                        if (in_array('locality', $types)) {
                            $address_components['city'] = $component['long_name'];
                        }
                        if (in_array('administrative_area_level_1', $types)) {
                            $address_components['state'] = $component['short_name'];
                        }
                        if (in_array('postal_code', $types)) {
                            $address_components['zip'] = $component['long_name'];
                        }
                    }
                }
                
                $address = trim($address_components['street_number'] . ' ' . $address_components['route']);
                $name = !empty($address) ? $address : $formatted_address;
                
                // Save to cache
                $this->database->save_venue_cache(array(
                    'venue_name' => $name,
                    'address' => $address,
                    'city' => $address_components['city'],
                    'state' => $address_components['state'],
                    'zip' => $address_components['zip'],
                    'full_address' => $formatted_address,
                    'latitude' => $latitude,
                    'longitude' => $longitude
                ), $query);
                
                $results[] = array(
                    'name' => $name,
                    'formatted_address' => $formatted_address,
                    'address' => $address,
                    'city' => $address_components['city'],
                    'state' => $address_components['state'],
                    'zip' => $address_components['zip'],
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'from_cache' => false
                );
            }
            wp_send_json_success(array('results' => $results, 'from_cache' => false));
        } else {
            wp_send_json_error(array('message' => __('Address search failed', 'indie-backline-tour-manager')));
        }
    }
}
