<?php
/**
 * Gutenberg blocks for IB Tour Manager (Indie Backline Tour Manager)
 */

if (!defined('ABSPATH')) {
    exit;
}

class IBL_Tour_Manager_Blocks {

    private $database;

    /**
     * Setlists embed (block/shortcode) is hidden by default for v1 launch.
     * Can be re-enabled later via filter.
     *
     * @return bool
     */
    private function is_setlists_embed_enabled() {
        return (bool) apply_filters('ibl_tour_manager_enable_setlists_embed', false);
    }

    /**
     * Constructor
     */
    public function __construct() {
        $this->database = new IBL_Tour_Manager_Database();

        add_action('init', array($this, 'register_blocks'));
        add_action('enqueue_block_editor_assets', array($this, 'enqueue_block_assets'));
    }

    /**
     * Register blocks (IB Tour Manager and legacy Tour Timer namespace)
     */
    public function register_blocks() {
        if (!function_exists('register_block_type')) {
            return;
        }

        $internal_attrs = array('tourId' => array('type' => 'number', 'default' => 0), 'height' => array('type' => 'string', 'default' => '420px'), 'width' => array('type' => 'string', 'default' => ''));
        $public_attrs = array('tourId' => array('type' => 'number', 'default' => 0), 'height' => array('type' => 'string', 'default' => '420px'), 'width' => array('type' => 'string', 'default' => ''));
        $setlists_attrs = array('tourId' => array('type' => 'number', 'default' => 0));

        register_block_type('ibl-tour-manager/internal', array('render_callback' => array($this, 'render_internal_block'), 'attributes' => $internal_attrs));
        register_block_type('ibl-tour-manager/public', array('render_callback' => array($this, 'render_public_block'), 'attributes' => $public_attrs));
        if ($this->is_setlists_embed_enabled()) {
            register_block_type('ibl-tour-manager/setlists', array('render_callback' => array($this, 'render_setlists_block'), 'attributes' => $setlists_attrs));
        }
        // Legacy
        register_block_type('tour-timer/internal', array('render_callback' => array($this, 'render_internal_block'), 'attributes' => $internal_attrs));
        register_block_type('tour-timer/public', array('render_callback' => array($this, 'render_public_block'), 'attributes' => $public_attrs));
        if ($this->is_setlists_embed_enabled()) {
            register_block_type('tour-timer/setlists', array('render_callback' => array($this, 'render_setlists_block'), 'attributes' => $setlists_attrs));
        }
    }
    
    /**
     * Enqueue block editor assets
     */
    public function enqueue_block_assets() {
        $editor_dependency = function_exists('wp_block_editor') ? 'wp-blockEditor' : 'wp-editor';

        wp_enqueue_script(
            'ibl-tour-manager-blocks',
            IBL_TOUR_MANAGER_PLUGIN_URL . 'assets/js/blocks.js',
            array('wp-blocks', 'wp-element', $editor_dependency, 'wp-components', 'wp-i18n'),
            IBL_TOUR_MANAGER_VERSION,
            true
        );

        $tours = $this->database->get_all_tours();
        if (!IBL_Tour_Manager_License::is_premium() && get_option('ibl_tour_manager_pending_single_tour_selection', 0)) {
            $tours = array();
        }
        wp_localize_script('ibl-tour-manager-blocks', 'iblTourManagerBlocks', array(
            'tours' => $tours,
            'enableSetlistsEmbed' => $this->is_setlists_embed_enabled(),
        ));

        wp_enqueue_style(
            'ibl-tour-manager-blocks',
            IBL_TOUR_MANAGER_PLUGIN_URL . 'assets/css/blocks.css',
            array(),
            IBL_TOUR_MANAGER_VERSION
        );
    }
    
    /**
     * Render internal block (Band View)
     */
    public function render_internal_block($attributes) {
        $tour_id = isset($attributes['tourId']) ? intval($attributes['tourId']) : 0;
        $height = isset($attributes['height']) ? $attributes['height'] : '420px';
        $width = isset($attributes['width']) ? $attributes['width'] : '';
        $frontend = new IBL_Tour_Manager_Frontend();
        return $frontend->render_display($tour_id, 'band', $height, $width);
    }
    
    /**
     * Render public block (Fan View)
     */
    public function render_public_block($attributes) {
        $tour_id = isset($attributes['tourId']) ? intval($attributes['tourId']) : 0;
        $height = isset($attributes['height']) ? $attributes['height'] : '420px';
        $width = isset($attributes['width']) ? $attributes['width'] : '';
        $frontend = new IBL_Tour_Manager_Frontend();
        return $frontend->render_display($tour_id, 'fan', $height, $width);
    }
    
    /**
     * Render setlists block
     */
    public function render_setlists_block($attributes) {
        $tour_id = isset($attributes['tourId']) ? intval($attributes['tourId']) : 0;
        $frontend = new IBL_Tour_Manager_Frontend();
        return $frontend->render_setlists($tour_id);
    }
}
