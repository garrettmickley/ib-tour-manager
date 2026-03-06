<?php
/**
 * Database operations for IB Tour Manager (Indie Backline Tour Manager)
 */

if (!defined('ABSPATH')) {
    exit;
}

class IBL_Tour_Manager_Database {

    private $tours_table_name;
    private $stops_table_name;
    private $setlists_table_name;
    private $setlist_songs_table_name;

    /**
     * Constructor
     */
    public function __construct() {
        global $wpdb;
        $this->tours_table_name = $wpdb->prefix . 'ibl_tour_manager_tours';
        $this->stops_table_name = $wpdb->prefix . 'ibl_tour_manager_stops';
        $this->setlists_table_name = $wpdb->prefix . 'ibl_tour_manager_setlists';
        $this->setlist_songs_table_name = $wpdb->prefix . 'ibl_tour_manager_setlist_songs';
    }
    
    /**
     * Create database tables on plugin activation
     * Also runs migrations for existing installations
     */
    public function create_tables() {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();
        
        // Tours table
        $tours_sql = "CREATE TABLE IF NOT EXISTS {$this->tours_table_name} (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            tour_name varchar(255) NOT NULL,
            description text,
            archived TINYINT(1) NOT NULL DEFAULT 0,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY archived (archived)
        ) $charset_collate;";
        
        // Stops table
        $stops_sql = "CREATE TABLE IF NOT EXISTS {$this->stops_table_name} (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            tour_id mediumint(9) NOT NULL,
            venue_name varchar(255) NOT NULL,
            address text NOT NULL,
            city varchar(255) NOT NULL,
            state varchar(100) NOT NULL,
            zip varchar(20) NOT NULL,
            full_address text NOT NULL,
            doors_open_time datetime,
            sound_check_time datetime,
            load_in_time datetime,
            play_time datetime,
            stop_order int(11) NOT NULL DEFAULT 0,
            stop_type ENUM('launching_point', 'stop', 'venue', 'ending_point') NOT NULL DEFAULT 'venue',
            time_spent int(11) DEFAULT NULL,
            buy_tickets_url varchar(500) DEFAULT NULL,
            is_tba TINYINT(1) NOT NULL DEFAULT 0,
            flyer_image_id mediumint(9) DEFAULT NULL,
            latitude decimal(10, 8) DEFAULT NULL,
            longitude decimal(11, 8) DEFAULT NULL,
            show_in_band_view TINYINT(1) NOT NULL DEFAULT 1,
            show_in_fan_view TINYINT(1) NOT NULL DEFAULT 0,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY tour_id (tour_id),
            KEY stop_order (stop_order)
        ) $charset_collate;";
        
        // Setlists table (tour_id/stop_id for tour/venue setlists; both NULL for standalone library setlists)
        $setlists_sql = "CREATE TABLE IF NOT EXISTS {$this->setlists_table_name} (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            tour_id mediumint(9) DEFAULT NULL,
            stop_id mediumint(9) DEFAULT NULL,
            name varchar(255) DEFAULT NULL,
            notes text,
            full_setlist_audio_id mediumint(9) DEFAULT NULL,
            archived TINYINT(1) NOT NULL DEFAULT 0,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY tour_id (tour_id),
            KEY stop_id (stop_id),
            KEY archived (archived)
        ) $charset_collate;";
        
        // Setlist songs table
        $setlist_songs_sql = "CREATE TABLE IF NOT EXISTS {$this->setlist_songs_table_name} (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            setlist_id mediumint(9) NOT NULL,
            song_name varchar(255) NOT NULL,
            song_order int(11) NOT NULL DEFAULT 0,
            duration int(11) DEFAULT NULL,
            notes text,
            audio_file_id mediumint(9) DEFAULT NULL,
            bpm int(11) DEFAULT NULL,
            song_key varchar(50) DEFAULT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY setlist_id (setlist_id),
            KEY song_order (song_order)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        
        // Suppress output during table creation
        ob_start();
        dbDelta($tours_sql);
        dbDelta($stops_sql);
        dbDelta($setlists_sql);
        dbDelta($setlist_songs_sql);
        ob_end_clean();
        
        // One-time migration from legacy tour_timer_* tables (if present)
        $this->migrate_from_legacy_tables();

        // Run migrations for existing installations
        $this->migrate_tables();

        // Update version after successful migration
        update_option('ibl_tour_manager_version', IBL_TOUR_MANAGER_VERSION);
        update_option('ibl_tour_manager_db_version', IBL_TOUR_MANAGER_VERSION);
    }

    /**
     * One-time migration: copy data from legacy tour_timer_* tables to ibl_tour_manager_* and copy options.
     * Runs only once; after that, updating the plugin will not re-import legacy data (so deleted stops stay deleted).
     */
    private function migrate_from_legacy_tables() {
        global $wpdb;
        if (get_option('ibl_tour_manager_legacy_migrated', '') === '1') {
            return;
        }
        $prefix = $wpdb->prefix;
        $legacy_tours = $prefix . 'tour_timer_tours';
        $legacy_exists = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $legacy_tours));
        if (!$legacy_exists) {
            update_option('ibl_tour_manager_legacy_migrated', '1');
            return;
        }
        $tours = $wpdb->get_results("SELECT * FROM {$legacy_tours}", ARRAY_A);
        if (!empty($tours)) {
            foreach ($tours as $row) {
                $wpdb->insert($this->tours_table_name, $row);
            }
        }
        $legacy_stops = $prefix . 'tour_timer_stops';
        $stops = $wpdb->get_results("SELECT * FROM {$legacy_stops}", ARRAY_A);
        if (!empty($stops)) {
            foreach ($stops as $row) {
                $wpdb->insert($this->stops_table_name, $row);
            }
        }
        $legacy_setlists = $prefix . 'tour_timer_setlists';
        if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $legacy_setlists))) {
            $setlists = $wpdb->get_results("SELECT * FROM {$legacy_setlists}", ARRAY_A);
            if (!empty($setlists)) {
                foreach ($setlists as $row) {
                    $wpdb->insert($this->setlists_table_name, $row);
                }
            }
        }
        $legacy_songs = $prefix . 'tour_timer_setlist_songs';
        if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $legacy_songs))) {
            $songs = $wpdb->get_results("SELECT * FROM {$legacy_songs}", ARRAY_A);
            if (!empty($songs)) {
                foreach ($songs as $row) {
                    $wpdb->insert($this->setlist_songs_table_name, $row);
                }
            }
        }
        $legacy_cache = $prefix . 'tour_timer_venue_cache';
        if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $legacy_cache))) {
            $cache_table = $prefix . 'ibl_tour_manager_venue_cache';
            $cache_exists = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $cache_table));
            if (!$cache_exists) {
                $charset_collate = $wpdb->get_charset_collate();
                $cache_sql = "CREATE TABLE IF NOT EXISTS {$cache_table} (
                    id mediumint(9) NOT NULL AUTO_INCREMENT,
                    venue_name varchar(255) NOT NULL,
                    address text NOT NULL,
                    city varchar(255) NOT NULL,
                    state varchar(100) NOT NULL,
                    zip varchar(20) DEFAULT NULL,
                    full_address text NOT NULL,
                    latitude decimal(10, 8) DEFAULT NULL,
                    longitude decimal(11, 8) DEFAULT NULL,
                    search_query varchar(255) NOT NULL,
                    created_at datetime DEFAULT CURRENT_TIMESTAMP,
                    updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (id),
                    KEY search_query (search_query),
                    KEY venue_name (venue_name)
                ) $charset_collate;";
                require_once ABSPATH . 'wp-admin/includes/upgrade.php';
                dbDelta($cache_sql);
            }
            $cache_rows = $wpdb->get_results("SELECT * FROM {$legacy_cache}", ARRAY_A);
            if (!empty($cache_rows)) {
                foreach ($cache_rows as $row) {
                    $wpdb->insert($cache_table, $row);
                }
            }
        }
        $option_map = array(
            'tour_timer_db_version' => 'ibl_tour_manager_db_version',
            'tour_timer_version' => 'ibl_tour_manager_version',
            'tour_timer_google_maps_api_key' => 'ibl_tour_manager_google_maps_api_key',
            'tour_timer_gas_price' => 'ibl_tour_manager_gas_price',
            'tour_timer_mpg' => 'ibl_tour_manager_mpg',
            'tour_timer_eia_api_key' => 'ibl_tour_manager_eia_api_key',
            'tour_timer_eia_gas_price_cache' => 'ibl_tour_manager_eia_gas_price_cache',
            'tour_timer_eia_gas_price_cache_time' => 'ibl_tour_manager_eia_gas_price_cache_time',
        );
        foreach ($option_map as $old_key => $new_key) {
            $val = get_option($old_key, null);
            if ($val !== null) {
                update_option($new_key, $val);
            }
        }
        update_option('ibl_tour_manager_legacy_migrated', '1');
    }
    
    /**
     * Migrate existing tables to new structure
     */
    public function migrate_tables() {
        global $wpdb;
        
        // Check if stops table exists and needs migration
        $table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$this->stops_table_name}'");
        if ($table_exists) {
            // Check if tour_id column exists
            $column_exists = $wpdb->get_results("SHOW COLUMNS FROM {$this->stops_table_name} LIKE 'tour_id'");
            if (empty($column_exists)) {
                // Add tour_id column
                $wpdb->query("ALTER TABLE {$this->stops_table_name} ADD COLUMN tour_id mediumint(9) NOT NULL DEFAULT 0 AFTER id");
                // Add index
                $wpdb->query("ALTER TABLE {$this->stops_table_name} ADD INDEX tour_id (tour_id)");
            }
            
            // Check if doors_open_time column exists
            $doors_column = $wpdb->get_results("SHOW COLUMNS FROM {$this->stops_table_name} LIKE 'doors_open_time'");
            if (empty($doors_column)) {
                // Add doors_open_time column
                $wpdb->query("ALTER TABLE {$this->stops_table_name} ADD COLUMN doors_open_time datetime DEFAULT NULL AFTER full_address");
            }
            
            // Check if sound_check_time column exists
            $sound_check_column = $wpdb->get_results("SHOW COLUMNS FROM {$this->stops_table_name} LIKE 'sound_check_time'");
            if (empty($sound_check_column)) {
                // Add sound_check_time column
                $wpdb->query("ALTER TABLE {$this->stops_table_name} ADD COLUMN sound_check_time datetime DEFAULT NULL AFTER doors_open_time");
            }
            
            // Check if stop_type column exists (replaces is_launching_point)
            $stop_type_column = $wpdb->get_results("SHOW COLUMNS FROM {$this->stops_table_name} LIKE 'stop_type'");
            if (empty($stop_type_column)) {
                // Check if is_launching_point exists (old column)
                $old_column = $wpdb->get_results("SHOW COLUMNS FROM {$this->stops_table_name} LIKE 'is_launching_point'");
                if (!empty($old_column)) {
                    // Migrate from is_launching_point to stop_type
                    $wpdb->query("ALTER TABLE {$this->stops_table_name} ADD COLUMN stop_type ENUM('launching_point', 'stop', 'venue', 'ending_point') NOT NULL DEFAULT 'venue' AFTER stop_order");
                    $wpdb->query("UPDATE {$this->stops_table_name} SET stop_type = 'launching_point' WHERE is_launching_point = 1");
                    $wpdb->query("ALTER TABLE {$this->stops_table_name} DROP COLUMN is_launching_point");
                } else {
                    // Add stop_type column
                    $wpdb->query("ALTER TABLE {$this->stops_table_name} ADD COLUMN stop_type ENUM('launching_point', 'stop', 'venue', 'ending_point') NOT NULL DEFAULT 'venue' AFTER stop_order");
                }
            } else {
                // Check if stop_type is ENUM with ending_point, if not, update it
                $column_info = $wpdb->get_row("SHOW COLUMNS FROM {$this->stops_table_name} WHERE Field = 'stop_type'");
                if ($column_info && strpos($column_info->Type, 'ending_point') === false) {
                    // Update ENUM to include ending_point
                    $wpdb->query("ALTER TABLE {$this->stops_table_name} MODIFY COLUMN stop_type ENUM('launching_point', 'stop', 'venue', 'ending_point') NOT NULL DEFAULT 'venue'");
                }
            }
            
            // Check if time_spent column exists
            $time_spent_column = $wpdb->get_results("SHOW COLUMNS FROM {$this->stops_table_name} LIKE 'time_spent'");
            if (empty($time_spent_column)) {
                $wpdb->query("ALTER TABLE {$this->stops_table_name} ADD COLUMN time_spent int(11) DEFAULT NULL AFTER stop_type");
            }
            
            // Check if buy_tickets_url column exists
            $buy_tickets_url_column = $wpdb->get_results("SHOW COLUMNS FROM {$this->stops_table_name} LIKE 'buy_tickets_url'");
            if (empty($buy_tickets_url_column)) {
                $wpdb->query("ALTER TABLE {$this->stops_table_name} ADD COLUMN buy_tickets_url varchar(500) DEFAULT NULL AFTER time_spent");
            }
            
            // Check if is_tba column exists
            $is_tba_column = $wpdb->get_results("SHOW COLUMNS FROM {$this->stops_table_name} LIKE 'is_tba'");
            if (empty($is_tba_column)) {
                $wpdb->query("ALTER TABLE {$this->stops_table_name} ADD COLUMN is_tba TINYINT(1) NOT NULL DEFAULT 0 AFTER buy_tickets_url");
            }
            
            // Check if flyer_image_id column exists
            $flyer_column = $wpdb->get_results("SHOW COLUMNS FROM {$this->stops_table_name} LIKE 'flyer_image_id'");
            if (empty($flyer_column)) {
                $wpdb->query("ALTER TABLE {$this->stops_table_name} ADD COLUMN flyer_image_id mediumint(9) DEFAULT NULL AFTER is_tba");
            }
            // Per-stop display options: show in Band View / Fan View
            $show_band_column = $wpdb->get_results("SHOW COLUMNS FROM {$this->stops_table_name} LIKE 'show_in_band_view'");
            if (empty($show_band_column)) {
                $wpdb->query("ALTER TABLE {$this->stops_table_name} ADD COLUMN show_in_band_view TINYINT(1) NOT NULL DEFAULT 1 AFTER longitude");
            }
            $show_fan_column = $wpdb->get_results("SHOW COLUMNS FROM {$this->stops_table_name} LIKE 'show_in_fan_view'");
            if (empty($show_fan_column)) {
                $wpdb->query("ALTER TABLE {$this->stops_table_name} ADD COLUMN show_in_fan_view TINYINT(1) NOT NULL DEFAULT 0 AFTER show_in_band_view");
                // Preserve previous behavior: venues visible in Fan View by default
                $wpdb->query("UPDATE {$this->stops_table_name} SET show_in_fan_view = 1 WHERE stop_type = 'venue'");
            }
            
            // Make load_in_time and play_time nullable
            // Try to modify - if it fails, the column might already be nullable
            $wpdb->query("ALTER TABLE {$this->stops_table_name} MODIFY COLUMN load_in_time datetime DEFAULT NULL");
            $wpdb->query("ALTER TABLE {$this->stops_table_name} MODIFY COLUMN play_time datetime DEFAULT NULL");
            
            // stop_date: date-only column so we don't invent times when user leaves them blank
            $stop_date_column = $wpdb->get_results("SHOW COLUMNS FROM {$this->stops_table_name} LIKE 'stop_date'");
            if (empty($stop_date_column)) {
                $wpdb->query("ALTER TABLE {$this->stops_table_name} ADD COLUMN stop_date date DEFAULT NULL AFTER full_address");
                // Backfill from load_in_time or play_time where we have a valid date
                $wpdb->query($wpdb->prepare(
                    "UPDATE {$this->stops_table_name} SET stop_date = DATE(load_in_time) WHERE load_in_time IS NOT NULL AND load_in_time != '' AND load_in_time NOT LIKE %s",
                    '0000-00-00%'
                ));
                $wpdb->query($wpdb->prepare(
                    "UPDATE {$this->stops_table_name} SET stop_date = DATE(play_time) WHERE (stop_date IS NULL OR stop_date = '0000-00-00') AND play_time IS NOT NULL AND play_time != '' AND play_time NOT LIKE %s",
                    '0000-00-00%'
                ));
            }
        }
        
        // Create venue cache table
        $cache_table_name = $wpdb->prefix . 'ibl_tour_manager_venue_cache';
        $cache_table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$cache_table_name}'");
        if (!$cache_table_exists) {
            $cache_sql = "CREATE TABLE IF NOT EXISTS {$cache_table_name} (
                id mediumint(9) NOT NULL AUTO_INCREMENT,
                venue_name varchar(255) NOT NULL,
                address text NOT NULL,
                city varchar(255) NOT NULL,
                state varchar(100) NOT NULL,
                zip varchar(20) DEFAULT NULL,
                full_address text NOT NULL,
                latitude decimal(10, 8) DEFAULT NULL,
                longitude decimal(11, 8) DEFAULT NULL,
                search_query varchar(255) NOT NULL,
                created_at datetime DEFAULT CURRENT_TIMESTAMP,
                updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY search_query (search_query),
                KEY venue_name (venue_name)
            ) $charset_collate;";
            // Suppress output during table creation
            ob_start();
            dbDelta($cache_sql);
            ob_end_clean();
        }
        
        // Ensure tours table exists
        $tours_table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$this->tours_table_name}'");
        if (!$tours_table_exists) {
            $charset_collate = $wpdb->get_charset_collate();
            $tours_sql = "CREATE TABLE IF NOT EXISTS {$this->tours_table_name} (
                id mediumint(9) NOT NULL AUTO_INCREMENT,
                tour_name varchar(255) NOT NULL,
                description text,
                archived TINYINT(1) NOT NULL DEFAULT 0,
                created_at datetime DEFAULT CURRENT_TIMESTAMP,
                updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY archived (archived)
            ) $charset_collate;";
            dbDelta($tours_sql);
        } else {
            $archived_column = $wpdb->get_results("SHOW COLUMNS FROM {$this->tours_table_name} LIKE 'archived'");
            if (empty($archived_column)) {
                $wpdb->query("ALTER TABLE {$this->tours_table_name} ADD COLUMN archived TINYINT(1) NOT NULL DEFAULT 0 AFTER description");
                $wpdb->query("ALTER TABLE {$this->tours_table_name} ADD KEY archived (archived)");
            }
        }
        
        // Create setlists table if it doesn't exist
        $setlists_table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$this->setlists_table_name}'");
        if (!$setlists_table_exists) {
            $charset_collate = $wpdb->get_charset_collate();
            $setlists_sql = "CREATE TABLE IF NOT EXISTS {$this->setlists_table_name} (
                id mediumint(9) NOT NULL AUTO_INCREMENT,
                tour_id mediumint(9) DEFAULT NULL,
                stop_id mediumint(9) DEFAULT NULL,
                name varchar(255) DEFAULT NULL,
                notes text,
                full_setlist_audio_id mediumint(9) DEFAULT NULL,
                created_at datetime DEFAULT CURRENT_TIMESTAMP,
                updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY tour_id (tour_id),
                KEY stop_id (stop_id)
            ) $charset_collate;";
            ob_start();
            dbDelta($setlists_sql);
            ob_end_clean();
        } else {
            // Migrate existing setlists table to add tour_id column
            $tour_id_column = $wpdb->get_results("SHOW COLUMNS FROM {$this->setlists_table_name} LIKE 'tour_id'");
            if (empty($tour_id_column)) {
                $wpdb->query("ALTER TABLE {$this->setlists_table_name} ADD COLUMN tour_id mediumint(9) DEFAULT NULL AFTER id");
                $wpdb->query("ALTER TABLE {$this->setlists_table_name} ADD INDEX tour_id (tour_id)");
            }
            // Ensure stop_id is nullable for tour-level setlists
            $stop_id_column = $wpdb->get_row("SHOW COLUMNS FROM {$this->setlists_table_name} WHERE Field = 'stop_id'");
            if ($stop_id_column && stripos($stop_id_column->Null, 'YES') === false) {
                $wpdb->query("ALTER TABLE {$this->setlists_table_name} MODIFY COLUMN stop_id mediumint(9) DEFAULT NULL");
            }
            // Add archived column for standalone setlists (free = 1 active, premium = unlimited)
            $archived_col = $wpdb->get_results("SHOW COLUMNS FROM {$this->setlists_table_name} LIKE 'archived'");
            if (empty($archived_col)) {
                $wpdb->query("ALTER TABLE {$this->setlists_table_name} ADD COLUMN archived TINYINT(1) NOT NULL DEFAULT 0 AFTER full_setlist_audio_id");
                $wpdb->query("ALTER TABLE {$this->setlists_table_name} ADD KEY archived (archived)");
            }
        }
        
        // Create setlist songs table if it doesn't exist
        $setlist_songs_table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$this->setlist_songs_table_name}'");
        if (!$setlist_songs_table_exists) {
            $charset_collate = $wpdb->get_charset_collate();
            $setlist_songs_sql = "CREATE TABLE IF NOT EXISTS {$this->setlist_songs_table_name} (
                id mediumint(9) NOT NULL AUTO_INCREMENT,
                setlist_id mediumint(9) NOT NULL,
                song_name varchar(255) NOT NULL,
                song_order int(11) NOT NULL DEFAULT 0,
                duration int(11) DEFAULT NULL,
                notes text,
                audio_file_id mediumint(9) DEFAULT NULL,
                bpm int(11) DEFAULT NULL,
                song_key varchar(50) DEFAULT NULL,
                created_at datetime DEFAULT CURRENT_TIMESTAMP,
                updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY setlist_id (setlist_id),
                KEY song_order (song_order)
            ) $charset_collate;";
            ob_start();
            dbDelta($setlist_songs_sql);
            ob_end_clean();
        } else {
            $bpm_column = $wpdb->get_results("SHOW COLUMNS FROM {$this->setlist_songs_table_name} LIKE 'bpm'");
            if (empty($bpm_column)) {
                $wpdb->query("ALTER TABLE {$this->setlist_songs_table_name} ADD COLUMN bpm int(11) DEFAULT NULL AFTER audio_file_id");
            }
            $song_key_column = $wpdb->get_results("SHOW COLUMNS FROM {$this->setlist_songs_table_name} LIKE 'song_key'");
            if (empty($song_key_column)) {
                $wpdb->query("ALTER TABLE {$this->setlist_songs_table_name} ADD COLUMN song_key varchar(50) DEFAULT NULL AFTER bpm");
            }
        }
    }
    
    /**
     * Whether the tours table has the archived column (safe for pre-migration installs).
     * If missing, attempts to add it once so existing installs self-heal.
     *
     * @return bool
     */
    private function tours_have_archived_column() {
        global $wpdb;
        static $has = null;
        if ($has === null) {
            $cols = $wpdb->get_results($wpdb->prepare("SHOW COLUMNS FROM {$this->tours_table_name} LIKE %s", 'archived'));
            $has = (bool) $cols;
            if (!$has && $wpdb->get_var("SHOW TABLES LIKE '{$this->tours_table_name}'") === $this->tours_table_name) {
                $wpdb->query("ALTER TABLE {$this->tours_table_name} ADD COLUMN archived TINYINT(1) NOT NULL DEFAULT 0 AFTER description");
                $has = (bool) $wpdb->get_results($wpdb->prepare("SHOW COLUMNS FROM {$this->tours_table_name} LIKE %s", 'archived'));
            }
        }
        return $has;
    }

    /**
     * Get all tours
     *
     * @param bool $include_archived If false, only non-archived tours (default). If true, all tours.
     * @return array
     */
    public function get_all_tours($include_archived = false) {
        global $wpdb;
        $where = '';
        if (!$include_archived && $this->tours_have_archived_column()) {
            $where = " WHERE (archived = 0 OR archived IS NULL)";
        }
        $results = $wpdb->get_results(
            "SELECT * FROM {$this->tours_table_name}{$where} ORDER BY tour_name ASC",
            ARRAY_A
        );
        return is_array($results) ? $results : array();
    }

    /**
     * Count non-archived tours (for free tier single-tour limit).
     *
     * @return int
     */
    public function count_active_tours() {
        global $wpdb;
        if (!$this->tours_have_archived_column()) {
            return (int) $wpdb->get_var("SELECT COUNT(*) FROM {$this->tours_table_name}");
        }
        return (int) $wpdb->get_var("SELECT COUNT(*) FROM {$this->tours_table_name} WHERE (archived = 0 OR archived IS NULL)");
    }
    
    /**
     * Get a single tour by ID
     */
    public function get_tour($id) {
        global $wpdb;
        return $wpdb->get_row(
            $wpdb->prepare("SELECT * FROM {$this->tours_table_name} WHERE id = %d", $id),
            ARRAY_A
        );
    }
    
    /**
     * Get a tour by name
     */
    public function get_tour_by_name($tour_name) {
        global $wpdb;
        return $wpdb->get_row(
            $wpdb->prepare("SELECT * FROM {$this->tours_table_name} WHERE tour_name = %s", $tour_name),
            ARRAY_A
        );
    }
    
    /**
     * Insert a new tour
     *
     * @param array $data tour_name, description, optional archived.
     * @return false|int False on failure (e.g. free tier already has one tour), or insert result.
     */
    public function insert_tour($data) {
        global $wpdb;

        if (!IBL_Tour_Manager_License::is_premium() && $this->count_active_tours() >= 1) {
            return false;
        }
        
        $defaults = array(
            'tour_name' => '',
            'description' => '',
            'archived' => 0
        );
        
        $data = wp_parse_args($data, $defaults);
        
        return $wpdb->insert(
            $this->tours_table_name,
            array(
                'tour_name' => sanitize_text_field($data['tour_name']),
                'description' => sanitize_textarea_field($data['description']),
                'archived' => isset($data['archived']) ? (int) $data['archived'] : 0
            ),
            array('%s', '%s', '%d')
        );
    }
    
    /**
     * Update a tour
     */
    public function update_tour($id, $data) {
        global $wpdb;
        
        $update_data = array();
        $format = array();
        
        if (isset($data['tour_name'])) {
            $update_data['tour_name'] = sanitize_text_field($data['tour_name']);
            $format[] = '%s';
        }
        if (isset($data['description'])) {
            $update_data['description'] = sanitize_textarea_field($data['description']);
            $format[] = '%s';
        }
        if (array_key_exists('archived', $data)) {
            $update_data['archived'] = (int) $data['archived'];
            $format[] = '%d';
        }
        
        if (empty($update_data)) {
            return false;
        }
        
        return $wpdb->update(
            $this->tours_table_name,
            $update_data,
            array('id' => intval($id)),
            $format,
            array('%d')
        );
    }

    /**
     * Archive all tours except the one with the given ID (for free-tier downgrade).
     *
     * @param int $keep_tour_id The tour to keep active (archived = 0).
     * @return void
     */
    public function archive_all_except($keep_tour_id) {
        global $wpdb;
        $keep_tour_id = (int) $keep_tour_id;
        if (!$this->tours_have_archived_column()) {
            return;
        }
        $wpdb->query($wpdb->prepare(
            "UPDATE {$this->tours_table_name} SET archived = 1 WHERE id != %d",
            $keep_tour_id
        ));
        $wpdb->update(
            $this->tours_table_name,
            array('archived' => 0),
            array('id' => $keep_tour_id),
            array('%d'),
            array('%d')
        );
    }
    
    /**
     * Delete a tour
     */
    public function delete_tour($id) {
        global $wpdb;
        // Also delete all stops for this tour
        $wpdb->delete(
            $this->stops_table_name,
            array('tour_id' => intval($id)),
            array('%d')
        );
        return $wpdb->delete(
            $this->tours_table_name,
            array('id' => intval($id)),
            array('%d')
        );
    }
    
    /**
     * Get all tour stops for a specific tour, ordered by stop_order
     */
    public function get_all_stops($tour_id = null) {
        global $wpdb;
        
        if ($tour_id) {
            return $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT * FROM {$this->stops_table_name} WHERE tour_id = %d ORDER BY stop_order ASC, id ASC",
                    $tour_id
                ),
                ARRAY_A
            );
        }
        
        return $wpdb->get_results(
            "SELECT * FROM {$this->stops_table_name} ORDER BY tour_id ASC, stop_order ASC, id ASC",
            ARRAY_A
        );
    }
    
    /**
     * Get a single stop by ID
     */
    public function get_stop($id) {
        global $wpdb;
        return $wpdb->get_row(
            $wpdb->prepare("SELECT * FROM {$this->stops_table_name} WHERE id = %d", $id),
            ARRAY_A
        );
    }
    
    /**
     * Get ending point for a tour (if exists)
     */
    public function get_ending_point($tour_id, $exclude_id = 0) {
        global $wpdb;
        if ($exclude_id > 0) {
            return $wpdb->get_row(
                $wpdb->prepare(
                    "SELECT * FROM {$this->stops_table_name} WHERE tour_id = %d AND stop_type = 'ending_point' AND id != %d",
                    $tour_id,
                    $exclude_id
                ),
                ARRAY_A
            );
        }
        return $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM {$this->stops_table_name} WHERE tour_id = %d AND stop_type = 'ending_point'",
                $tour_id
            ),
            ARRAY_A
        );
    }
    
    /**
     * Get launching point for a tour (if exists)
     */
    public function get_launching_point($tour_id, $exclude_id = 0) {
        global $wpdb;
        if ($exclude_id > 0) {
            return $wpdb->get_row(
                $wpdb->prepare(
                    "SELECT * FROM {$this->stops_table_name} WHERE tour_id = %d AND stop_type = 'launching_point' AND id != %d",
                    $tour_id,
                    $exclude_id
                ),
                ARRAY_A
            );
        }
        return $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM {$this->stops_table_name} WHERE tour_id = %d AND stop_type = 'launching_point'",
                $tour_id
            ),
            ARRAY_A
        );
    }
    
    /**
     * Insert a new stop
     */
    public function insert_stop($data) {
        global $wpdb;
        
        $defaults = array(
            'tour_id' => 0,
            'venue_name' => '',
            'address' => '',
            'city' => '',
            'state' => '',
            'zip' => '',
            'full_address' => '',
            'doors_open_time' => '',
            'sound_check_time' => '',
            'load_in_time' => '',
            'play_time' => '',
            'stop_order' => 0,
            'stop_type' => 'venue',
            'time_spent' => null,
            'is_tba' => 0,
            'latitude' => null,
            'longitude' => null,
            'show_in_band_view' => 1,
            'show_in_fan_view' => 0
        );
        
        $data = wp_parse_args($data, $defaults);
        $is_tba = !empty($data['is_tba']);
        
        // Validate required fields
        if (empty($data['tour_id'])) {
            return false;
        }
        if (!$is_tba && (empty($data['venue_name']) || empty($data['address']) || empty($data['city']) || empty($data['state']))) {
            return false;
        }
        
        // Validate based on stop type (when not TBA)
        $stop_type = isset($data['stop_type']) ? $data['stop_type'] : 'venue';
        
        if (!$is_tba && $stop_type === 'stop') {
            // Stops require time_spent (in minutes) when not TBA
            if (empty($data['time_spent']) || intval($data['time_spent']) <= 0) {
                return false;
            }
        }
        // Launching points don't require any times; TBA makes all non-date fields optional
        
        // Prepare all values (empty string allowed for venue/address when is_tba)
        $insert_array = array(
            'tour_id' => intval($data['tour_id']),
            'venue_name' => sanitize_text_field($data['venue_name']),
            'address' => sanitize_text_field($data['address']),
            'city' => sanitize_text_field($data['city']),
            'state' => sanitize_text_field($data['state']),
            'zip' => !empty($data['zip']) ? sanitize_text_field($data['zip']) : '',
            'full_address' => sanitize_text_field($data['full_address']),
            'stop_order' => intval($data['stop_order']),
            'stop_type' => sanitize_text_field($stop_type),
            'is_tba' => $is_tba ? 1 : 0
        );
        
        $format_array = array('%d', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%d');
        
        // stop_date: date only (no invented times when user leaves times blank)
        if (!empty($data['stop_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $data['stop_date'])) {
            $insert_array['stop_date'] = $data['stop_date'];
            $format_array[] = '%s';
        }
        
        // Add time_spent for stops
        if ($stop_type === 'stop' && !empty($data['time_spent'])) {
            $insert_array['time_spent'] = intval($data['time_spent']);
            $format_array[] = '%d';
        }
        
        // Add times only when provided (venues: optional; non-venues use load_in_time for date+time)
        if ($stop_type === 'venue') {
            if (!empty($data['doors_open_time'])) {
                $insert_array['doors_open_time'] = sanitize_text_field($data['doors_open_time']);
                $format_array[] = '%s';
            }
            if (!empty($data['sound_check_time'])) {
                $insert_array['sound_check_time'] = sanitize_text_field($data['sound_check_time']);
                $format_array[] = '%s';
            }
            if (!empty($data['load_in_time'])) {
                $insert_array['load_in_time'] = sanitize_text_field($data['load_in_time']);
                $format_array[] = '%s';
            }
            if (!empty($data['play_time'])) {
                $insert_array['play_time'] = sanitize_text_field($data['play_time']);
                $format_array[] = '%s';
            }
            if (!empty($data['buy_tickets_url'])) {
                $insert_array['buy_tickets_url'] = esc_url_raw($data['buy_tickets_url']);
                $format_array[] = '%s';
            }
            if (!empty($data['flyer_image_id'])) {
                $insert_array['flyer_image_id'] = intval($data['flyer_image_id']);
                $format_array[] = '%d';
            }
        } else {
            if (!empty($data['load_in_time'])) {
                $insert_array['load_in_time'] = sanitize_text_field($data['load_in_time']);
                $format_array[] = '%s';
            }
        }
        
        // Add optional coordinates
        if (!empty($data['latitude']) && is_numeric($data['latitude'])) {
            $insert_array['latitude'] = floatval($data['latitude']);
            $format_array[] = '%f';
        }
        if (!empty($data['longitude']) && is_numeric($data['longitude'])) {
            $insert_array['longitude'] = floatval($data['longitude']);
            $format_array[] = '%f';
        }
        $insert_array['show_in_band_view'] = (isset($data['show_in_band_view']) && $data['show_in_band_view'] !== '' && $data['show_in_band_view'] !== '0') ? 1 : 0;
        $format_array[] = '%d';
        $insert_array['show_in_fan_view'] = (isset($data['show_in_fan_view']) && $data['show_in_fan_view'] !== '' && $data['show_in_fan_view'] !== '0') ? 1 : 0;
        $format_array[] = '%d';
        
        $result = $wpdb->insert(
            $this->stops_table_name,
            $insert_array,
            $format_array
        );
        
        // Check for errors
        if ($result === false && $wpdb->last_error) {
            IBL_Tour_Manager_Logger::log('DB Error: ' . $wpdb->last_error);
        }
        
        return $result;
    }
    
    /**
     * Update a stop
     */
    public function update_stop($id, $data) {
        global $wpdb;
        
        $update_data = array();
        $format = array();
        
        if (isset($data['venue_name'])) {
            $update_data['venue_name'] = sanitize_text_field($data['venue_name']);
            $format[] = '%s';
        }
        if (isset($data['address'])) {
            $update_data['address'] = sanitize_text_field($data['address']);
            $format[] = '%s';
        }
        if (isset($data['city'])) {
            $update_data['city'] = sanitize_text_field($data['city']);
            $format[] = '%s';
        }
        if (isset($data['state'])) {
            $update_data['state'] = sanitize_text_field($data['state']);
            $format[] = '%s';
        }
        if (isset($data['zip'])) {
            $update_data['zip'] = sanitize_text_field($data['zip']);
            $format[] = '%s';
        }
        if (isset($data['full_address'])) {
            $update_data['full_address'] = sanitize_text_field($data['full_address']);
            $format[] = '%s';
        }
        if (isset($data['stop_date'])) {
            $d = trim((string) $data['stop_date']);
            $update_data['stop_date'] = (preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) ? $d : null;
            $format[] = '%s';
        }
        if (isset($data['doors_open_time'])) {
            $update_data['doors_open_time'] = $data['doors_open_time'] ? sanitize_text_field($data['doors_open_time']) : null;
            $format[] = '%s';
        }
        if (isset($data['sound_check_time'])) {
            $update_data['sound_check_time'] = $data['sound_check_time'] ? sanitize_text_field($data['sound_check_time']) : null;
            $format[] = '%s';
        }
        if (isset($data['load_in_time'])) {
            $update_data['load_in_time'] = (trim((string) $data['load_in_time']) !== '') ? sanitize_text_field($data['load_in_time']) : null;
            $format[] = '%s';
        }
        if (isset($data['play_time'])) {
            $update_data['play_time'] = (trim((string) $data['play_time']) !== '') ? sanitize_text_field($data['play_time']) : null;
            $format[] = '%s';
        }
        if (isset($data['stop_order'])) {
            $update_data['stop_order'] = intval($data['stop_order']);
            $format[] = '%d';
        }
        if (isset($data['stop_type'])) {
            $update_data['stop_type'] = sanitize_text_field($data['stop_type']);
            $format[] = '%s';
        }
        if (isset($data['time_spent'])) {
            $update_data['time_spent'] = intval($data['time_spent']);
            $format[] = '%d';
        }
        if (isset($data['buy_tickets_url'])) {
            $update_data['buy_tickets_url'] = !empty($data['buy_tickets_url']) ? esc_url_raw($data['buy_tickets_url']) : null;
            $format[] = '%s';
        }
        if (isset($data['is_tba'])) {
            $update_data['is_tba'] = !empty($data['is_tba']) ? 1 : 0;
            $format[] = '%d';
        }
        if (isset($data['flyer_image_id'])) {
            $update_data['flyer_image_id'] = !empty($data['flyer_image_id']) ? intval($data['flyer_image_id']) : null;
            $format[] = '%d';
        }
        if (isset($data['latitude'])) {
            $update_data['latitude'] = $data['latitude'] ? floatval($data['latitude']) : null;
            $format[] = '%f';
        }
        if (isset($data['longitude'])) {
            $update_data['longitude'] = $data['longitude'] ? floatval($data['longitude']) : null;
            $format[] = '%f';
        }
        $has_display_columns = !empty($wpdb->get_results("SHOW COLUMNS FROM {$this->stops_table_name} LIKE 'show_in_band_view'"));
        if ($has_display_columns && isset($data['show_in_band_view'])) {
            $update_data['show_in_band_view'] = (isset($data['show_in_band_view']) && $data['show_in_band_view'] !== '' && $data['show_in_band_view'] !== '0') ? 1 : 0;
            $format[] = '%d';
        }
        if ($has_display_columns && isset($data['show_in_fan_view'])) {
            $update_data['show_in_fan_view'] = (isset($data['show_in_fan_view']) && $data['show_in_fan_view'] !== '' && $data['show_in_fan_view'] !== '0') ? 1 : 0;
            $format[] = '%d';
        }
        
        if (empty($update_data)) {
            return false;
        }
        
        if (isset($data['tour_id'])) {
            $update_data['tour_id'] = intval($data['tour_id']);
            $format[] = '%d';
        }
        
        return $wpdb->update(
            $this->stops_table_name,
            $update_data,
            array('id' => intval($id)),
            $format,
            array('%d')
        );
    }
    
    /**
     * Delete a stop permanently from the database.
     * The row is removed from the stops table (and linked setlists are deleted); it will not reappear on reload or plugin update.
     */
    public function delete_stop($id) {
        global $wpdb;
        $id = intval($id);
        if ($id <= 0) {
            return 0;
        }

        // Remove any venue override setlist(s) tied to this stop first.
        $setlists = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT id FROM {$this->setlists_table_name} WHERE stop_id = %d",
                $id
            ),
            ARRAY_A
        );
        if (!empty($setlists)) {
            foreach ($setlists as $setlist_row) {
                if (!empty($setlist_row['id'])) {
                    $this->delete_setlist((int) $setlist_row['id']);
                }
            }
        }

        return $wpdb->delete(
            $this->stops_table_name,
            array('id' => $id),
            array('%d')
        );
    }
    
    /**
     * Get tours table name
     */
    public function get_tours_table_name() {
        return $this->tours_table_name;
    }
    
    /**
     * Get stops table name
     */
    public function get_stops_table_name() {
        return $this->stops_table_name;
    }
    
    /**
     * Get venue cache table name
     */
    private function get_cache_table_name() {
        global $wpdb;
        return $wpdb->prefix . 'ibl_tour_manager_venue_cache';
    }
    
    /**
     * Search venue cache by query
     */
    public function search_venue_cache($query) {
        global $wpdb;
        $cache_table = $this->get_cache_table_name();
        
        $query_like = '%' . $wpdb->esc_like($query) . '%';
        return $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM {$cache_table} WHERE search_query LIKE %s OR venue_name LIKE %s OR full_address LIKE %s ORDER BY updated_at DESC LIMIT 10",
                $query_like,
                $query_like,
                $query_like
            ),
            ARRAY_A
        );
    }
    
    /**
     * Save venue to cache
     */
    public function save_venue_cache($venue_data, $search_query) {
        global $wpdb;
        $cache_table = $this->get_cache_table_name();
        
        // Check if already exists
        $existing = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT id FROM {$cache_table} WHERE venue_name = %s AND full_address = %s",
                $venue_data['venue_name'],
                $venue_data['full_address']
            )
        );
        
        if ($existing) {
            // Update existing
            $wpdb->update(
                $cache_table,
                array(
                    'search_query' => sanitize_text_field($search_query),
                    'updated_at' => current_time('mysql')
                ),
                array('id' => $existing->id),
                array('%s', '%s'),
                array('%d')
            );
            return $existing->id;
        } else {
            // Insert new
            $wpdb->insert(
                $cache_table,
                array(
                    'venue_name' => sanitize_text_field($venue_data['venue_name']),
                    'address' => sanitize_text_field($venue_data['address']),
                    'city' => sanitize_text_field($venue_data['city']),
                    'state' => sanitize_text_field($venue_data['state']),
                    'zip' => !empty($venue_data['zip']) ? sanitize_text_field($venue_data['zip']) : '',
                    'full_address' => sanitize_text_field($venue_data['full_address']),
                    'latitude' => !empty($venue_data['latitude']) ? floatval($venue_data['latitude']) : null,
                    'longitude' => !empty($venue_data['longitude']) ? floatval($venue_data['longitude']) : null,
                    'search_query' => sanitize_text_field($search_query)
                ),
                array('%s', '%s', '%s', '%s', '%s', '%s', '%f', '%f', '%s')
            );
            return $wpdb->insert_id;
        }
    }
    
    /**
     * Update stop order for multiple stops
     */
    public function update_stop_orders($stop_orders) {
        global $wpdb;
        
        foreach ($stop_orders as $stop_id => $order) {
            $wpdb->update(
                $this->stops_table_name,
                array('stop_order' => intval($order)),
                array('id' => intval($stop_id)),
                array('%d'),
                array('%d')
            );
        }
        
        return true;
    }
    
    /**
     * Get setlist by primary key (any setlist: standalone, tour, or venue).
     */
    public function get_setlist_by_id($id) {
        global $wpdb;
        if (empty($id)) {
            return null;
        }
        return $wpdb->get_row(
            $wpdb->prepare("SELECT * FROM {$this->setlists_table_name} WHERE id = %d", intval($id)),
            ARRAY_A
        );
    }
    
    /**
     * Get setlist for a stop (venue override)
     */
    public function get_setlist($stop_id) {
        global $wpdb;
        return $wpdb->get_row(
            $wpdb->prepare("SELECT * FROM {$this->setlists_table_name} WHERE stop_id = %d", $stop_id),
            ARRAY_A
        );
    }
    
    /**
     * Get setlist for a tour (default tour setlist)
     */
    public function get_tour_setlist($tour_id) {
        global $wpdb;
        return $wpdb->get_row(
            $wpdb->prepare("SELECT * FROM {$this->setlists_table_name} WHERE tour_id = %d AND stop_id IS NULL", $tour_id),
            ARRAY_A
        );
    }
    
    /**
     * Insert a new setlist (can be for tour or stop)
     */
    public function insert_setlist($data) {
        global $wpdb;
        
        $defaults = array(
            'tour_id' => null,
            'stop_id' => null,
            'name' => '',
            'notes' => '',
            'full_setlist_audio_id' => null
        );
        
        $data = wp_parse_args($data, $defaults);
        
        // Standalone setlists have both tour_id and stop_id null; otherwise one is required
        $is_standalone = empty($data['tour_id']) && empty($data['stop_id']);
        if (!$is_standalone && empty($data['tour_id']) && empty($data['stop_id'])) {
            return false;
        }
        
        $insert_data = array(
            'name' => !empty($data['name']) ? sanitize_text_field($data['name']) : null,
            'notes' => !empty($data['notes']) ? sanitize_textarea_field($data['notes']) : null,
            'full_setlist_audio_id' => !empty($data['full_setlist_audio_id']) ? intval($data['full_setlist_audio_id']) : null,
            'archived' => isset($data['archived']) ? (int) $data['archived'] : 0
        );
        
        $format = array('%s', '%s', '%d', '%d');
        
        if (!empty($data['tour_id'])) {
            $insert_data['tour_id'] = intval($data['tour_id']);
            $format[] = '%d';
        } else {
            $insert_data['tour_id'] = null;
            $format[] = '%d';
        }
        
        if (!empty($data['stop_id'])) {
            $insert_data['stop_id'] = intval($data['stop_id']);
            $format[] = '%d';
        } else {
            $insert_data['stop_id'] = null;
            $format[] = '%d';
        }
        
        return $wpdb->insert(
            $this->setlists_table_name,
            $insert_data,
            $format
        );
    }
    
    /**
     * Update a setlist
     */
    public function update_setlist($id, $data) {
        global $wpdb;
        
        $update_data = array();
        $format = array();
        
        if (isset($data['name'])) {
            $update_data['name'] = !empty($data['name']) ? sanitize_text_field($data['name']) : null;
            $format[] = '%s';
        }
        if (isset($data['notes'])) {
            $update_data['notes'] = !empty($data['notes']) ? sanitize_textarea_field($data['notes']) : null;
            $format[] = '%s';
        }
        if (isset($data['full_setlist_audio_id'])) {
            $update_data['full_setlist_audio_id'] = !empty($data['full_setlist_audio_id']) ? intval($data['full_setlist_audio_id']) : null;
            $format[] = '%d';
        }
        if (isset($data['tour_id'])) {
            $update_data['tour_id'] = !empty($data['tour_id']) ? intval($data['tour_id']) : null;
            $format[] = '%d';
        }
        if (isset($data['stop_id'])) {
            $update_data['stop_id'] = !empty($data['stop_id']) ? intval($data['stop_id']) : null;
            $format[] = '%d';
        }
        if (isset($data['archived'])) {
            $update_data['archived'] = (int) $data['archived'];
            $format[] = '%d';
        }
        
        if (empty($update_data)) {
            return false;
        }
        
        return $wpdb->update(
            $this->setlists_table_name,
            $update_data,
            array('id' => intval($id)),
            $format,
            array('%d')
        );
    }
    
    /**
     * Get all standalone setlists (tour_id IS NULL AND stop_id IS NULL).
     *
     * @param bool $include_archived If false, only active. If true, all.
     * @return array
     */
    public function get_all_standalone_setlists($include_archived = false) {
        global $wpdb;
        $where = " WHERE tour_id IS NULL AND stop_id IS NULL";
        if (!$include_archived) {
            $where .= " AND (archived = 0 OR archived IS NULL)";
        }
        $results = $wpdb->get_results(
            "SELECT * FROM {$this->setlists_table_name}{$where} ORDER BY name ASC, id ASC",
            ARRAY_A
        );
        return is_array($results) ? $results : array();
    }
    
    /**
     * Get all standalone setlists including archived (for Setlists admin page).
     *
     * @return array
     */
    public function get_all_standalone_setlists_with_archived() {
        return $this->get_all_standalone_setlists(true);
    }
    
    /**
     * Get all setlists (standalone, tour, and venue) including archived, with tour/venue context for display.
     *
     * @return array
     */
    public function get_all_setlists_with_archived() {
        global $wpdb;
        $results = $wpdb->get_results(
            "SELECT s.*, t.tour_name, st.venue_name AS stop_venue_name
            FROM {$this->setlists_table_name} s
            LEFT JOIN {$this->tours_table_name} t ON s.tour_id = t.id
            LEFT JOIN {$this->stops_table_name} st ON s.stop_id = st.id
            ORDER BY s.name ASC, s.id ASC",
            ARRAY_A
        );
        return is_array($results) ? $results : array();
    }
    
    /**
     * Get all non-archived setlists for the "Load from setlist library" dropdown when creating/editing a tour.
     * Includes standalone, tour default, and venue setlists so users can copy any existing setlist.
     *
     * @return array Each item has id, name, tour_name, stop_venue_name for display.
     */
    public function get_all_setlists_for_library_dropdown() {
        global $wpdb;
        $results = $wpdb->get_results(
            "SELECT s.id, s.name, t.tour_name, st.venue_name AS stop_venue_name
            FROM {$this->setlists_table_name} s
            LEFT JOIN {$this->tours_table_name} t ON s.tour_id = t.id
            LEFT JOIN {$this->stops_table_name} st ON s.stop_id = st.id
            WHERE (s.archived = 0 OR s.archived IS NULL)
            ORDER BY s.name ASC, s.id ASC",
            ARRAY_A
        );
        return is_array($results) ? $results : array();
    }
    
    /**
     * Count active (non-archived) standalone setlists (for free tier limit).
     *
     * @return int
     */
    public function count_active_standalone_setlists() {
        global $wpdb;
        return (int) $wpdb->get_var("SELECT COUNT(*) FROM {$this->setlists_table_name} WHERE tour_id IS NULL AND stop_id IS NULL AND (archived = 0 OR archived IS NULL)");
    }
    
    /**
     * Get a single standalone setlist by ID (must be standalone).
     *
     * @param int $id
     * @return array|null
     */
    public function get_standalone_setlist($id) {
        global $wpdb;
        $row = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM {$this->setlists_table_name} WHERE id = %d AND tour_id IS NULL AND stop_id IS NULL",
                $id
            ),
            ARRAY_A
        );
        return $row;
    }
    
    /**
     * Delete a setlist (cascade delete songs)
     */
    public function delete_setlist($id) {
        global $wpdb;
        
        // Delete all songs first
        $wpdb->delete(
            $this->setlist_songs_table_name,
            array('setlist_id' => intval($id)),
            array('%d')
        );
        
        // Delete setlist
        return $wpdb->delete(
            $this->setlists_table_name,
            array('id' => intval($id)),
            array('%d')
        );
    }
    
    /**
     * Get all songs for a setlist
     */
    public function get_setlist_songs($setlist_id) {
        global $wpdb;
        return $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM {$this->setlist_songs_table_name} WHERE setlist_id = %d ORDER BY song_order ASC, id ASC",
                $setlist_id
            ),
            ARRAY_A
        );
    }
    
    /**
     * Insert a setlist song
     */
    public function insert_setlist_song($data) {
        global $wpdb;
        
        $defaults = array(
            'setlist_id' => 0,
            'song_name' => '',
            'song_order' => 0,
            'duration' => null,
            'notes' => '',
            'audio_file_id' => null
        );
        
        $data = wp_parse_args($data, $defaults);
        
        if (empty($data['setlist_id']) || empty($data['song_name'])) {
            return false;
        }
        
        // Auto-assign order if not provided
        if (empty($data['song_order'])) {
            $existing_songs = $this->get_setlist_songs($data['setlist_id']);
            $data['song_order'] = count($existing_songs);
        }
        
        return $wpdb->insert(
            $this->setlist_songs_table_name,
            array(
                'setlist_id' => intval($data['setlist_id']),
                'song_name' => sanitize_text_field($data['song_name']),
                'song_order' => intval($data['song_order']),
                'notes' => !empty($data['notes']) ? sanitize_textarea_field($data['notes']) : null,
                'audio_file_id' => !empty($data['audio_file_id']) ? intval($data['audio_file_id']) : null,
                'bpm' => !empty($data['bpm']) ? intval($data['bpm']) : null,
                'song_key' => !empty($data['song_key']) ? sanitize_text_field($data['song_key']) : null
            ),
            array('%d', '%s', '%d', '%s', '%d', '%d', '%s')
        );
    }
    
    /**
     * Update a setlist song
     */
    public function update_setlist_song($id, $data) {
        global $wpdb;
        
        $update_data = array();
        $format = array();
        
        if (isset($data['song_name'])) {
            $update_data['song_name'] = sanitize_text_field($data['song_name']);
            $format[] = '%s';
        }
        if (isset($data['song_order'])) {
            $update_data['song_order'] = intval($data['song_order']);
            $format[] = '%d';
        }
        if (isset($data['notes'])) {
            $update_data['notes'] = !empty($data['notes']) ? sanitize_textarea_field($data['notes']) : null;
            $format[] = '%s';
        }
        if (isset($data['audio_file_id'])) {
            $update_data['audio_file_id'] = !empty($data['audio_file_id']) ? intval($data['audio_file_id']) : null;
            $format[] = '%d';
        }
        if (isset($data['bpm'])) {
            $update_data['bpm'] = !empty($data['bpm']) ? intval($data['bpm']) : null;
            $format[] = '%d';
        }
        if (isset($data['song_key'])) {
            $update_data['song_key'] = !empty($data['song_key']) ? sanitize_text_field($data['song_key']) : null;
            $format[] = '%s';
        }
        
        if (empty($update_data)) {
            return false;
        }
        
        return $wpdb->update(
            $this->setlist_songs_table_name,
            $update_data,
            array('id' => intval($id)),
            $format,
            array('%d')
        );
    }
    
    /**
     * Delete a setlist song
     */
    public function delete_setlist_song($id) {
        global $wpdb;
        return $wpdb->delete(
            $this->setlist_songs_table_name,
            array('id' => intval($id)),
            array('%d')
        );
    }
    
    /**
     * Reorder setlist songs
     */
    public function reorder_setlist_songs($setlist_id, $song_orders) {
        global $wpdb;
        
        foreach ($song_orders as $song_id => $order) {
            $wpdb->update(
                $this->setlist_songs_table_name,
                array('song_order' => intval($order)),
                array('id' => intval($song_id), 'setlist_id' => intval($setlist_id)),
                array('%d'),
                array('%d', '%d')
            );
        }
        
        return true;
    }

    /**
     * Erase all plugin data (all table rows). Does not drop tables or change schema.
     * Use for data-privacy / legal compliance (e.g. right to erasure). Settings (options) are not removed.
     *
     * @return bool True on success.
     */
    public function erase_all_plugin_data() {
        global $wpdb;

        $cache_table = $this->get_cache_table_name();

        // Order: child tables first, then parent (no FK constraints but keeps logic clear)
        $tables = array(
            $this->setlist_songs_table_name,
            $this->setlists_table_name,
            $this->stops_table_name,
            $this->tours_table_name,
            $cache_table,
        );

        foreach ($tables as $table) {
            // Table names are from class properties (wpdb prefix + constant suffix); safe to use.
            $wpdb->query("TRUNCATE TABLE `" . esc_sql($table) . "`");
        }

        return true;
    }

    /**
     * Legacy table name suffixes (from the old tour_timer plugin). No prefix.
     * Used only for "remove legacy tables" feature; we never create or write to these.
     *
     * @return string[]
     */
    private function get_legacy_table_suffixes() {
        return array(
            'tour_timer_tours',
            'tour_timer_stops',
            'tour_timer_setlists',
            'tour_timer_setlist_songs',
            'tour_timer_venue_cache',
        );
    }

    /**
     * Full legacy table names (with wpdb prefix). Used for existence check and safe DROP.
     *
     * @return string[]
     */
    public function get_legacy_table_names() {
        global $wpdb;
        $names = array();
        foreach ($this->get_legacy_table_suffixes() as $suffix) {
            $names[] = $wpdb->prefix . $suffix;
        }
        return $names;
    }

    /**
     * Whether any legacy tour_timer_* tables exist in the database.
     *
     * @return bool
     */
    public function legacy_tables_exist() {
        global $wpdb;
        foreach ($this->get_legacy_table_names() as $table) {
            $found = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table));
            if ($found) {
                return true;
            }
        }
        return false;
    }

    /**
     * Whether the "Remove legacy tables" option should be shown on the Settings page.
     * Ready only when: migration has run, we haven't already removed them, and at least one legacy table exists.
     *
     * @return bool
     */
    public function can_show_remove_legacy_tables() {
        if (get_option('ibl_tour_manager_legacy_migrated', '') !== '1') {
            return false;
        }
        if (get_option('ibl_tour_manager_legacy_tables_removed', '') === '1') {
            return false;
        }
        return $this->legacy_tables_exist();
    }

    /**
     * Permanently drop legacy tour_timer_* tables. Call only after all safety checks.
     * Drops only the whitelisted table names (prefix + known suffix). No user input used.
     *
     * @return array{ 'success': bool, 'message': string }
     */
    public function remove_legacy_tables_if_safe() {
        global $wpdb;

        if (get_option('ibl_tour_manager_legacy_migrated', '') !== '1') {
            return array('success' => false, 'message' => __('Legacy migration has not been run; nothing to remove.', 'indie-backline-tour-manager'));
        }
        if (get_option('ibl_tour_manager_legacy_tables_removed', '') === '1') {
            return array('success' => false, 'message' => __('Legacy tables were already removed.', 'indie-backline-tour-manager'));
        }

        $dropped = 0;
        foreach ($this->get_legacy_table_names() as $table) {
            $found = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table));
            if ($found) {
                $wpdb->query('DROP TABLE IF EXISTS `' . esc_sql($table) . '`');
                if ($wpdb->last_error) {
                    return array('success' => false, 'message' => sprintf(
                        /* translators: 1: table name, 2: db error */
                        __('Error dropping table %1$s: %2$s', 'indie-backline-tour-manager'),
                        $table,
                        $wpdb->last_error
                    ));
                }
                $dropped++;
            }
        }

        if ($dropped > 0) {
            update_option('ibl_tour_manager_legacy_tables_removed', '1');
        }
        return array('success' => true, 'message' => $dropped > 0
            ? sprintf(
                /* translators: number of tables dropped */
                _n('%d legacy table removed.', '%d legacy tables removed.', $dropped, 'indie-backline-tour-manager'),
                $dropped
            )
            : __('No legacy tables were found.', 'indie-backline-tour-manager'));
    }
}
