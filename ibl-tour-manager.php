<?php
/**
 * Plugin Name: IB Tour Manager
 * Plugin URI: https://a15ahosting.com
 * Description: Indie Backline – Manage tour schedules, calculate travel times, and display interactive maps for bands and performers.
 * Version: 1.3.7
 * Author: A15A Hosting
 * Author URI: https://a15ahosting.com
 * License: GPL v2 or later
 * Text Domain: indie-backline-tour-manager
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('IBL_TOUR_MANAGER_VERSION', '1.3.7');
define('IBL_TOUR_MANAGER_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('IBL_TOUR_MANAGER_PLUGIN_URL', plugin_dir_url(__FILE__));

// Include required files (order matters: License -> Features -> Settings -> Admin)
require_once IBL_TOUR_MANAGER_PLUGIN_DIR . 'includes/class-ibl-tour-manager-license.php';
require_once IBL_TOUR_MANAGER_PLUGIN_DIR . 'includes/class-ibl-tour-manager-features.php';
require_once IBL_TOUR_MANAGER_PLUGIN_DIR . 'includes/class-ibl-tour-manager-settings.php';
require_once IBL_TOUR_MANAGER_PLUGIN_DIR . 'includes/class-ibl-tour-manager-database.php';
require_once IBL_TOUR_MANAGER_PLUGIN_DIR . 'includes/class-ibl-tour-manager-logger.php';
require_once IBL_TOUR_MANAGER_PLUGIN_DIR . 'includes/class-ibl-tour-manager-admin.php';
require_once IBL_TOUR_MANAGER_PLUGIN_DIR . 'includes/class-ibl-tour-manager-frontend.php';
require_once IBL_TOUR_MANAGER_PLUGIN_DIR . 'includes/class-ibl-tour-manager-blocks.php';

/**
 * Main IB Tour Manager Class (Indie Backline Tour Manager)
 */
class IBL_Tour_Manager {
    
    private static $instance = null;
    private $database;
    private $admin;
    private $frontend;
    
    /**
     * Get singleton instance
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Constructor
     */
    private function __construct() {
        $this->database = new IBL_Tour_Manager_Database();
        $this->admin = new IBL_Tour_Manager_Admin();
        $this->frontend = new IBL_Tour_Manager_Frontend();
        new IBL_Tour_Manager_Blocks();
        
        // Activation and deactivation hooks
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
        
        // Run migrations on admin init (for existing installations)
        add_action('admin_init', array($this, 'maybe_run_migrations'));
        
        // Initialize plugin
        add_action('plugins_loaded', array($this, 'init'));
    }
    
    /**
     * Initialize plugin
     */
    public function init() {
        // Load text domain for translations
        load_plugin_textdomain('indie-backline-tour-manager', false, dirname(plugin_basename(__FILE__)) . '/languages');
    }
    
    /**
     * Plugin activation
     */
    public function activate() {
        // Create tables and run migrations
        $this->database->create_tables();
    }
    
    /**
     * Plugin deactivation
     */
    public function deactivate() {
        // Clean up if needed
    }
    
    /**
     * Run migrations if needed
     */
    public function maybe_run_migrations() {
        // Only run in admin
        if (!is_admin()) {
            return;
        }
        
        $current_db_version = get_option('ibl_tour_manager_db_version', '0');
        if (version_compare($current_db_version, IBL_TOUR_MANAGER_VERSION, '<')) {
            $this->database->create_tables();
            update_option('ibl_tour_manager_db_version', IBL_TOUR_MANAGER_VERSION);
        } else {
            // Apply schema patches (e.g. new columns) even when plugin version unchanged
            $this->database->migrate_tables();
        }
    }
}

// Initialize the plugin
IBL_Tour_Manager::get_instance();
