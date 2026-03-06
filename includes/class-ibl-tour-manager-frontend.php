<?php
/**
 * Frontend display for IB Tour Manager (Indie Backline Tour Manager)
 */

if (!defined('ABSPATH')) {
    exit;
}

class IBL_Tour_Manager_Frontend {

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

        // Register shortcodes (IB Tour Manager)
        add_shortcode('ibl_tour_manager_band_view', array($this, 'render_internal_shortcode'));
        add_shortcode('ibl_tour_manager_fan_view', array($this, 'render_public_shortcode'));
        if ($this->is_setlists_embed_enabled()) {
            add_shortcode('ibl_tour_manager_setlists', array($this, 'render_setlists_shortcode'));
        }
        // Legacy aliases (Tour Timer)
        add_shortcode('tour_timer', array($this, 'render_shortcode'));
        add_shortcode('ibl_tour_manager_internal', array($this, 'render_internal_shortcode'));
        add_shortcode('ibl_tour_manager_public', array($this, 'render_public_shortcode'));
        
        // Enqueue frontend assets
        add_action('wp_enqueue_scripts', array($this, 'enqueue_frontend_assets'));
    }
    
    /**
     * Enqueue frontend assets
     */
    public function enqueue_frontend_assets() {
        // Only load on pages with the shortcode or blocks
        global $post;
        
        // Check for shortcodes
        $has_shortcode = false;
        if (is_a($post, 'WP_Post')) {
            $has_shortcode = has_shortcode($post->post_content, 'tour_timer') ||
                            has_shortcode($post->post_content, 'ibl_tour_manager_internal') ||
                            has_shortcode($post->post_content, 'ibl_tour_manager_public') ||
                            has_shortcode($post->post_content, 'ibl_tour_manager_band_view') ||
                            has_shortcode($post->post_content, 'ibl_tour_manager_fan_view');

            if ($this->is_setlists_embed_enabled()) {
                $has_shortcode = $has_shortcode || has_shortcode($post->post_content, 'ibl_tour_manager_setlists');
            }
        }

        // Check for blocks (both legacy and new namespace)
        $has_block = false;
        if (is_a($post, 'WP_Post') && function_exists('has_block')) {
            $has_block = has_block('tour-timer/internal', $post) ||
                        has_block('tour-timer/public', $post) ||
                        has_block('ibl-tour-manager/internal', $post) ||
                        has_block('ibl-tour-manager/public', $post);

            if ($this->is_setlists_embed_enabled()) {
                $has_block = $has_block ||
                            has_block('tour-timer/setlists', $post) ||
                            has_block('ibl-tour-manager/setlists', $post);
            }
        }

        // Also check if we're in the block editor or if blocks are in the content
        if (!$has_shortcode && !$has_block && is_a($post, 'WP_Post')) {
            $has_block = strpos($post->post_content, '<!-- wp:tour-timer/') !== false ||
                         strpos($post->post_content, '<!-- wp:ibl-tour-manager/') !== false;
        }
        
        // Only enqueue when a shortcode or block is present
        if ($has_shortcode || $has_block) {
            wp_enqueue_style(
                'ibl-tour-manager-frontend',
                IBL_TOUR_MANAGER_PLUGIN_URL . 'assets/css/frontend.css',
                array(),
                IBL_TOUR_MANAGER_VERSION
            );

            wp_enqueue_script('jquery');
            wp_enqueue_script(
                'ibl-tour-manager-frontend',
                IBL_TOUR_MANAGER_PLUGIN_URL . 'assets/js/frontend.js',
                array('jquery'),
                IBL_TOUR_MANAGER_VERSION,
                true
            );

            $stops = $this->database->get_all_stops();
            $api_key = IBL_Tour_Manager_Settings::get_option('ibl_tour_manager_google_maps_api_key');

            $tours = $this->database->get_all_tours();
            if (!IBL_Tour_Manager_License::is_premium() && get_option('ibl_tour_manager_pending_single_tour_selection', 0)) {
                $tours = array();
            }
            $gas = $this->get_gas_options_for_frontend();
            $settings_url = current_user_can('manage_options') ? admin_url('admin.php?page=ibl-tour-manager-settings') : '';

            wp_localize_script('ibl-tour-manager-frontend', 'iblTourManagerFrontend', array(
                'tours' => $tours,
                'googleMapsApiKey' => $api_key,
                'gasPrice' => $gas['gasPrice'],
                'gasPriceLabel' => $gas['gasPriceLabel'],
                'mpg' => $gas['mpg'],
                'settingsUrl' => $settings_url
            ));
            
            // Google Maps API
            if ($api_key) {
                wp_enqueue_script(
                    'google-maps',
                    'https://maps.googleapis.com/maps/api/js?key=' . esc_attr($api_key) . '&libraries=places,geometry,directions',
                    array(),
                    null,
                    true
                );
            }
        }
    }
    
    /**
     * Render shortcode (defaults to internal)
     */
    public function render_shortcode($atts) {
        $atts = shortcode_atts(array(
            'tour_id' => 0,
            'height' => '420px',
            'width' => ''
        ), $atts);
        
        // Support both 'internal' and 'band' for backward compatibility
        return $this->render_display(intval($atts['tour_id']), 'band', $atts['height'], $atts['width']);
    }
    
    /**
     * Render internal shortcode
     */
    public function render_internal_shortcode($atts) {
        $atts = shortcode_atts(array(
            'tour_id' => 0,
            'height' => '420px',
            'width' => ''
        ), $atts);
        
        // Support both 'internal' and 'band' for backward compatibility
        return $this->render_display(intval($atts['tour_id']), 'band', $atts['height'], $atts['width']);
    }
    
    /**
     * Render public shortcode
     */
    public function render_public_shortcode($atts) {
        $atts = shortcode_atts(array(
            'tour_id' => 0,
            'height' => '420px',
            'width' => ''
        ), $atts);
        
        // Support both 'public' and 'fan' for backward compatibility
        return $this->render_display(intval($atts['tour_id']), 'fan', $atts['height'], $atts['width']);
    }
    
    /**
     * Render setlists shortcode
     */
    public function render_setlists_shortcode($atts) {
        $atts = shortcode_atts(array(
            'tour_id' => 0
        ), $atts);
        
        return $this->render_setlists(intval($atts['tour_id']));
    }
    
    /**
     * Render setlists for a tour
     */
    public function render_setlists($tour_id) {
        if (!IBL_Tour_Manager_License::is_premium() && get_option('ibl_tour_manager_pending_single_tour_selection', 0)) {
            return $this->render_upgrade_message();
        }
        if ($tour_id === 0) {
            $tours = $this->database->get_all_tours();
            if (empty($tours)) {
                return '<p>' . __('No tours have been created yet.', 'indie-backline-tour-manager') . '</p>';
            }
            $tour_id = $tours[0]['id'];
        }
        $tour = $this->database->get_tour($tour_id);
        if ($tour && !empty($tour['archived']) && !IBL_Tour_Manager_License::is_premium()) {
            return $this->render_upgrade_message();
        }
        
        $stops = $this->database->get_all_stops($tour_id);
        
        if (empty($stops)) {
            return '<p>' . __('No tour stops have been added yet.', 'indie-backline-tour-manager') . '</p>';
        }
        
        $tour = $this->database->get_tour($tour_id);
        
        // Get tour default setlist
        $tour_setlist = $this->database->get_tour_setlist($tour_id);
        $tour_setlist_songs = array();
        if ($tour_setlist) {
            $tour_setlist_songs = $this->database->get_setlist_songs($tour_setlist['id']);
        }
        
        // Filter to only venues with setlists (either override or tour default)
        $venues_with_setlists = array();
        foreach ($stops as $stop) {
            if (isset($stop['stop_type']) && $stop['stop_type'] === 'venue') {
                // First check for venue override setlist
                $setlist = $this->database->get_setlist($stop['id']);
                
                if ($setlist) {
                    // Venue has override setlist
                    $stop['setlist'] = $setlist;
                    $stop['setlist']['is_override'] = true;
                    $songs = $this->database->get_setlist_songs($setlist['id']);
                } elseif ($tour_setlist) {
                    // Use tour default setlist
                    $stop['setlist'] = $tour_setlist;
                    $stop['setlist']['is_override'] = false;
                    $songs = $tour_setlist_songs;
                } else {
                    // No setlist at all
                    continue;
                }
                
                $stop['setlist']['songs'] = $songs;
                
                // Get audio file URLs
                if (!empty($stop['setlist']['full_setlist_audio_id'])) {
                    $stop['setlist']['full_setlist_audio_url'] = wp_get_attachment_url($stop['setlist']['full_setlist_audio_id']);
                }
                
                foreach ($stop['setlist']['songs'] as &$song) {
                    if (!empty($song['audio_file_id'])) {
                        $song['audio_file_url'] = wp_get_attachment_url($song['audio_file_id']);
                    }
                }
                unset($song);
                
                $venues_with_setlists[] = $stop;
            }
        }
        
        if (empty($venues_with_setlists)) {
            return '<p>' . __('No setlists have been created for this tour yet.', 'indie-backline-tour-manager') . '</p>';
        }
        
        // Generate HTML
        ob_start();
        ?>
        <div class="ibl-tour-manager-setlists">
            <?php if ($tour): ?>
                <h3><?php echo esc_html($tour['tour_name']); ?> - Setlists</h3>
            <?php else: ?>
                <h3><?php _e('Tour Setlists', 'indie-backline-tour-manager'); ?></h3>
            <?php endif; ?>
            
            <div class="setlists-list">
                <?php foreach ($venues_with_setlists as $stop): 
                    $setlist = $stop['setlist'];
                    $play_time = !empty($stop['play_time']) && strpos($stop['play_time'], '0000-00-00') === false ? new DateTime($stop['play_time']) : null;
                    $date_display = null;
                    if ($play_time) {
                        $date_display = $play_time->format('F j, Y');
                    } elseif (!empty($stop['stop_date']) && strpos($stop['stop_date'], '0000-00-00') === false) {
                        try {
                            $dt = new DateTime($stop['stop_date']);
                            $date_display = $dt->format('F j, Y');
                        } catch (Exception $e) {}
                    }
                    $is_tba = !empty($stop['is_tba']);
                    $venue_label = ($is_tba && empty($stop['venue_name'])) ? __('TBA', 'indie-backline-tour-manager') : $stop['venue_name'];
                ?>
                    <div class="setlist-venue-item">
                        <h4 class="venue-name">
                            <?php echo esc_html($venue_label); ?>
                            <?php if ($date_display): ?>
                                <span class="venue-date">- <?php echo esc_html($date_display); ?></span>
                            <?php elseif ($is_tba): ?>
                                <span class="venue-date">- <?php _e('Date TBA', 'indie-backline-tour-manager'); ?></span>
                            <?php endif; ?>
                        </h4>
                        
                        <?php if ($setlist['name']): ?>
                            <div class="setlist-name"><?php echo esc_html($setlist['name']); ?></div>
                        <?php endif; ?>
                        
                        <?php if ($setlist['notes']): ?>
                            <div class="setlist-notes"><?php echo esc_html($setlist['notes']); ?></div>
                        <?php endif; ?>
                        
                        <?php if (!empty($setlist['full_setlist_audio_url'])): ?>
                            <div class="setlist-full-audio">
                                <strong><?php _e('Full Setlist Recording:', 'indie-backline-tour-manager'); ?></strong>
                                <audio controls style="width: 100%; max-width: 500px; margin-top: 5px; display: block;">
                                    <source src="<?php echo esc_url($setlist['full_setlist_audio_url']); ?>" type="audio/mpeg">
                                    <?php _e('Your browser does not support the audio element.', 'indie-backline-tour-manager'); ?>
                                </audio>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($setlist['songs'])): ?>
                            <div class="setlist-songs">
                                <strong><?php _e('Songs:', 'indie-backline-tour-manager'); ?></strong>
                                <ol class="setlist-songs-list">
                                    <?php foreach ($setlist['songs'] as $song): ?>
                                        <li class="setlist-song-item">
                                            <div class="song-name"><?php echo esc_html($song['song_name']); ?></div>
                                            
                                            <?php if ($song['notes']): ?>
                                                <div class="song-notes"><?php echo esc_html($song['notes']); ?></div>
                                            <?php endif; ?>

                                            <?php if (!empty($song['bpm']) || !empty($song['song_key'])): ?>
                                                <div class="song-notes">
                                                    <?php if (!empty($song['bpm'])): ?>
                                                        <?php echo esc_html(sprintf(__('BPM: %s', 'indie-backline-tour-manager'), $song['bpm'])); ?>
                                                    <?php endif; ?>
                                                    <?php if (!empty($song['bpm']) && !empty($song['song_key'])): ?>
                                                        <?php echo esc_html(' • '); ?>
                                                    <?php endif; ?>
                                                    <?php if (!empty($song['song_key'])): ?>
                                                        <?php echo esc_html(sprintf(__('Key: %s', 'indie-backline-tour-manager'), $song['song_key'])); ?>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endif; ?>
                                            
                                            <?php if (!empty($song['audio_file_url'])): ?>
                                                <div class="song-audio">
                                                    <audio controls style="width: 100%; max-width: 400px; height: 32px;">
                                                        <source src="<?php echo esc_url($song['audio_file_url']); ?>" type="audio/mpeg">
                                                        <?php _e('Your browser does not support the audio element.', 'indie-backline-tour-manager'); ?>
                                                    </audio>
                                                </div>
                                            <?php endif; ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ol>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Render display (used by blocks and shortcodes)
     */
    public function render_display($tour_id, $view_type, $height, $width = '') {
        if (!IBL_Tour_Manager_License::is_premium() && get_option('ibl_tour_manager_pending_single_tour_selection', 0)) {
            return $this->render_upgrade_message();
        }
        if ($tour_id === 0) {
            $tours = $this->database->get_all_tours();
            if (empty($tours)) {
                return '<p>' . __('No tours have been created yet.', 'indie-backline-tour-manager') . '</p>';
            }
            $tour_id = $tours[0]['id'];
        }
        $tour = $this->database->get_tour($tour_id);
        if ($tour && !empty($tour['archived']) && !IBL_Tour_Manager_License::is_premium()) {
            return $this->render_upgrade_message();
        }
        
        $stops = $this->database->get_all_stops($tour_id);
        
        if (empty($stops)) {
            return '<p>' . __('No tour stops have been added yet.', 'indie-backline-tour-manager') . '</p>';
        }
        
        // Get tour default setlist
        $tour_setlist = $this->database->get_tour_setlist($tour_id);
        $tour_setlist_songs = array();
        if ($tour_setlist) {
            $tour_setlist_songs = $this->database->get_setlist_songs($tour_setlist['id']);
        }
        
        // Add setlist data to stops (for venues only)
        foreach ($stops as &$stop) {
            if (isset($stop['stop_type']) && $stop['stop_type'] === 'venue') {
                // First check for venue override setlist
                $setlist = $this->database->get_setlist($stop['id']);
                
                if ($setlist) {
                    // Venue has override setlist
                    $stop['setlist'] = $setlist;
                    $stop['setlist']['is_override'] = true;
                } elseif ($tour_setlist) {
                    // Use tour default setlist
                    $stop['setlist'] = $tour_setlist;
                    $stop['setlist']['is_override'] = false;
                }
                
                if (isset($stop['setlist'])) {
                    // Get songs (from override or tour default)
                    if ($stop['setlist']['is_override']) {
                        $songs = $this->database->get_setlist_songs($stop['setlist']['id']);
                    } else {
                        $songs = $tour_setlist_songs;
                    }
                    $stop['setlist']['songs'] = $songs;
                    
                    // Get audio file URLs for full setlist and songs
                    if (!empty($stop['setlist']['full_setlist_audio_id'])) {
                        $stop['setlist']['full_setlist_audio_url'] = wp_get_attachment_url($stop['setlist']['full_setlist_audio_id']);
                    }
                    
                    foreach ($stop['setlist']['songs'] as &$song) {
                        if (!empty($song['audio_file_id'])) {
                            $song['audio_file_url'] = wp_get_attachment_url($song['audio_file_id']);
                        }
                    }
                    unset($song);
                }
            }
            // Add flyer URLs for display (Fan View: full image; Band View: thumbnail + download)
            if (!empty($stop['flyer_image_id'])) {
                $stop['flyer_url'] = wp_get_attachment_image_url($stop['flyer_image_id'], 'full');
                $stop['flyer_thumbnail_url'] = wp_get_attachment_image_url($stop['flyer_image_id'], 'medium');
                if (!$stop['flyer_thumbnail_url']) {
                    $stop['flyer_thumbnail_url'] = $stop['flyer_url'];
                }
            } else {
                $stop['flyer_url'] = '';
                $stop['flyer_thumbnail_url'] = '';
            }
            // Ensure display flags exist for frontend (defaults when columns missing or null)
            if (!array_key_exists('show_in_band_view', $stop) || $stop['show_in_band_view'] === null || $stop['show_in_band_view'] === '') {
                $stop['show_in_band_view'] = 1;
            }
            $stop_type_for_display = isset($stop['stop_type']) ? $stop['stop_type'] : (isset($stop['is_launching_point']) && (int) $stop['is_launching_point'] === 1 ? 'launching_point' : 'venue');
            if (!array_key_exists('show_in_fan_view', $stop) || $stop['show_in_fan_view'] === null || $stop['show_in_fan_view'] === '') {
                $stop['show_in_fan_view'] = ($stop_type_for_display === 'venue') ? 1 : 0;
            }
        }
        unset($stop); // Break reference
        
        $tour = $this->database->get_tour($tour_id);
        
        // Pass variables to template
        $template_vars = array(
            'tour_id' => $tour_id,
            'tour' => $tour,
            'stops' => $stops,
            'view_type' => $view_type,
            'height' => $height,
            'width' => $width
        );
        
        extract($template_vars);
        
        ob_start();
        include IBL_TOUR_MANAGER_PLUGIN_DIR . 'templates/frontend-display.php';
        return ob_get_clean();
    }

    /**
     * Message shown when free tier has multiple tours (pending selection) or archived tour requested.
     */
    private function render_upgrade_message() {
        $msg = __('You have multiple tours. Upgrade to the Premium Extension to manage and display multiple tours.', 'indie-backline-tour-manager');
        return '<p class="ibl-tour-manager-upgrade-message">' . esc_html($msg) . '</p>';
    }
    
    /**
     * Resolve gas price (EIA first, then manual fallback) and MPG for the frontend gas calculator.
     *
     * @return array{gasPrice: float|null, gasPriceLabel: string, mpg: float|null}
     */
    private function get_gas_options_for_frontend() {
        $user_price = IBL_Tour_Manager_Settings::get_option('ibl_tour_manager_gas_price');
        $user_price = (is_numeric($user_price) && (float) $user_price > 0) ? (float) $user_price : null;
        
        $mpg = IBL_Tour_Manager_Settings::get_option('ibl_tour_manager_mpg');
        $mpg = (is_numeric($mpg) && (float) $mpg > 0) ? (float) $mpg : null;
        
        $eia_key = trim((string) IBL_Tour_Manager_Settings::get_option('ibl_tour_manager_eia_api_key'));
        
        // Prefer EIA when the key is set; use manual price only as fallback when key is blank or API fails
        if ($eia_key !== '' && ($eia = $this->get_eia_gas_price($eia_key)) !== null) {
            return array(
                'gasPrice' => $eia,
                'gasPriceLabel' => __('US average', 'indie-backline-tour-manager'),
                'mpg' => $mpg
            );
        }
        
        if ($user_price !== null) {
            return array(
                'gasPrice' => $user_price,
                'gasPriceLabel' => '',
                'mpg' => $mpg
            );
        }
        
        return array(
            'gasPrice' => null,
            'gasPriceLabel' => '',
            'mpg' => $mpg
        );
    }
    
    /**
     * Fetch US average retail gasoline price from EIA API v2. Uses a 48-hour cache.
     * EIA deprecated the v1 /series/ endpoint in 2022; v2 uses petroleum/pri/wfr (Weekly Fuel Report).
     *
     * @param string $api_key EIA Open Data API key.
     * @return float|null Price per gallon or null on failure.
     */
    private function get_eia_gas_price($api_key) {
        $cache_time = (int) get_option('ibl_tour_manager_eia_gas_price_cache_time', 0);
        $cache_ttl = 48 * HOUR_IN_SECONDS;
        if ($cache_time && (time() - $cache_time) < $cache_ttl) {
            $cached = get_option('ibl_tour_manager_eia_gas_price_cache', null);
            return is_numeric($cached) && (float) $cached > 0 ? (float) $cached : null;
        }

        // EIA API v2: petroleum/pri/wfr = Weekly Fuel Report.
        // series W_EPD2F_PRS_SCT_DPG = U.S. conventional regular gasoline retail price, $/gallon.
        $args = array(
            'api_key' => $api_key,
            'frequency' => 'weekly',
            'data[0]' => 'value',
            'facets[series][]' => 'W_EPD2F_PRS_SCT_DPG',
            'sort[0][column]' => 'period',
            'sort[0][direction]' => 'desc',
            'length' => 1,
            'offset' => 0,
        );
        $url = 'https://api.eia.gov/v2/petroleum/pri/wfr/data/?' . http_build_query($args);
        $response = wp_remote_get($url, array('timeout' => 15));

        if (is_wp_error($response)) {
            return null;
        }

        $code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if ($code !== 200 || ! is_array($data)) {
            return null;
        }

        // v2 can return { "error": { "code": "...", "message": "..." } }
        if (isset($data['error'])) {
            return null;
        }

        // v2 structure: { "response": { "data": [ { "period": "2024-01-15", "value": "3.087", ... } ] } }
        // "value" is a string as of v2.1.6
        $value = null;
        if (! empty($data['response']['data'][0]['value'])) {
            $value = $data['response']['data'][0]['value'];
        }

        if ($value === null || $value === '' || ! is_numeric($value)) {
            return null;
        }

        $price = (float) $value;
        if ($price <= 0 || $price > 20) {
            return null;
        }

        update_option('ibl_tour_manager_eia_gas_price_cache', $price);
        update_option('ibl_tour_manager_eia_gas_price_cache_time', time());

        return $price;
    }
}
