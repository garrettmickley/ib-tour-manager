<?php
/**
 * IB Tour Manager Settings Page
 *
 * Uses IBL_Tour_Manager_Settings for option values.
 * Premium section renders only when licensed.
 */
$settings = IBL_Tour_Manager_Settings::class;
$is_premium = IBL_Tour_Manager_License::is_premium();

$erase_done = isset($_GET['erl']) && $_GET['erl'] === 'done';
$erase_confirm = isset($_GET['erl']) && $_GET['erl'] === 'confirm';
$legacy_remove_done = isset($_GET['legacy_remove']) && $_GET['legacy_remove'] === 'done';
$legacy_remove_confirm = isset($_GET['legacy_remove']) && $_GET['legacy_remove'] === 'confirm';
$legacy_remove_not_ready = isset($_GET['legacy_remove']) && $_GET['legacy_remove'] === 'not_ready';
$legacy_remove_error = isset($_GET['legacy_remove']) && $_GET['legacy_remove'] === 'error';
$legacy_remove_error_msg = isset($_GET['msg']) ? sanitize_text_field(wp_unslash($_GET['msg'])) : '';
$show_legacy_remove = isset($this->database) && $this->database->can_show_remove_legacy_tables();
?>
<div class="wrap indie-backline-tour-manager-settings-page">
    <h1><?php _e('IB Tour Manager Settings', 'indie-backline-tour-manager'); ?></h1>

    <?php if ($erase_done) : ?>
    <div class="notice notice-success is-dismissible"><p><?php esc_html_e('All plugin data has been erased. Database tables are unchanged; you can add new tours and data again.', 'indie-backline-tour-manager'); ?></p></div>
    <?php endif; ?>
    <?php if ($erase_confirm) : ?>
    <div class="notice notice-warning is-dismissible"><p><?php esc_html_e('Please check the confirmation box below and submit again to erase all plugin data.', 'indie-backline-tour-manager'); ?></p></div>
    <?php endif; ?>
    <?php if ($legacy_remove_done) : ?>
    <div class="notice notice-success is-dismissible"><p><?php esc_html_e('Old tour timer tables have been removed. Your current tours and stops are unchanged.', 'indie-backline-tour-manager'); ?></p></div>
    <?php endif; ?>
    <?php if ($legacy_remove_confirm) : ?>
    <div class="notice notice-warning is-dismissible"><p><?php esc_html_e('Please check the confirmation box below and submit again to remove the old tables.', 'indie-backline-tour-manager'); ?></p></div>
    <?php endif; ?>
    <?php if ($legacy_remove_not_ready) : ?>
    <div class="notice notice-error is-dismissible"><p><?php esc_html_e('The legacy tables could not be removed at this time. They may already be gone or migration has not run.', 'indie-backline-tour-manager'); ?></p></div>
    <?php endif; ?>
    <?php if ($legacy_remove_error && $legacy_remove_error_msg) : ?>
    <div class="notice notice-error is-dismissible"><p><?php echo esc_html($legacy_remove_error_msg); ?></p></div>
    <?php endif; ?>
    
    <form method="post" action="options.php">
        <?php settings_fields(IBL_Tour_Manager_Settings::SETTINGS_GROUP); ?>
        <?php do_settings_sections(IBL_Tour_Manager_Settings::SETTINGS_GROUP); ?>
        
        <table class="form-table">
            <tr>
                <th scope="row">
                    <label for="ibl_tour_manager_google_maps_api_key"><?php _e('Google Maps API Key', 'indie-backline-tour-manager'); ?></label>
                </th>
                <td>
                    <input type="text" 
                           id="ibl_tour_manager_google_maps_api_key" 
                           name="ibl_tour_manager_google_maps_api_key" 
                           value="<?php echo esc_attr($settings::get_option('ibl_tour_manager_google_maps_api_key')); ?>" 
                           class="regular-text" />
                    <p class="description">
                        <?php _e('Enter your Google Maps API key. Get one at', 'indie-backline-tour-manager'); ?> 
                        <a href="https://console.cloud.google.com/google/maps-apis" target="_blank" rel="noopener noreferrer">Google Cloud Console</a>
                    </p>
                    <p class="description">
                        <?php _e('Required APIs: Maps JavaScript API, Geocoding API, Directions API, Places API', 'indie-backline-tour-manager'); ?>
                    </p>
                </td>
            </tr>
        </table>

        <h2 class="title"><?php _e('Gas Calculator', 'indie-backline-tour-manager'); ?></h2>
        <p class="description"><?php _e('Estimate fuel costs for your tour in Band View. The EIA API is used first for the US average; the price per gallon below is a fallback if the API key is blank or the API fails.', 'indie-backline-tour-manager'); ?></p>
        <table class="form-table">
            <tr>
                <th scope="row">
                    <label for="ibl_tour_manager_eia_api_key"><?php _e('EIA API Key', 'indie-backline-tour-manager'); ?></label>
                </th>
                <td>
                    <input type="text" 
                           id="ibl_tour_manager_eia_api_key" 
                           name="ibl_tour_manager_eia_api_key" 
                           value="<?php echo esc_attr($settings::get_option('ibl_tour_manager_eia_api_key')); ?>" 
                           class="regular-text" 
                           autocomplete="off" />
                    <p class="description">
                        <?php _e('Primary source for gas price (US average). Get a free key at', 'indie-backline-tour-manager'); ?> 
                        <a href="https://www.eia.gov/opendata/register.php" target="_blank" rel="noopener noreferrer"><?php _e('EIA Open Data', 'indie-backline-tour-manager'); ?></a>
                    </p>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="ibl_tour_manager_gas_price"><?php _e('Price per gallon ($)', 'indie-backline-tour-manager'); ?></label>
                </th>
                <td>
                    <input type="number" 
                           id="ibl_tour_manager_gas_price" 
                           name="ibl_tour_manager_gas_price" 
                           value="<?php echo esc_attr($settings::get_option('ibl_tour_manager_gas_price')); ?>" 
                           class="small-text" 
                           step="0.01" 
                           min="0" 
                           placeholder="3.50" />
                    <p class="description"><?php _e('Fallback when the EIA API key is blank or the API fails.', 'indie-backline-tour-manager'); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="ibl_tour_manager_mpg"><?php _e('Vehicle MPG', 'indie-backline-tour-manager'); ?></label>
                </th>
                <td>
                    <input type="number" 
                           id="ibl_tour_manager_mpg" 
                           name="ibl_tour_manager_mpg" 
                           value="<?php echo esc_attr($settings::get_option('ibl_tour_manager_mpg')); ?>" 
                           class="small-text" 
                           step="0.1" 
                           min="1" 
                           placeholder="15" />
                    <p class="description"><?php _e('Your vehicle’s miles per gallon (e.g. 15 for a loaded van).', 'indie-backline-tour-manager'); ?></p>
                </td>
            </tr>
        </table>

        <h2 class="title"><?php _e('Diagnostics', 'indie-backline-tour-manager'); ?></h2>
        <table class="form-table">
            <tr>
                <th scope="row">
                    <label for="ibl_tour_manager_verbose_logging"><?php _e('Verbose logging', 'indie-backline-tour-manager'); ?></label>
                </th>
                <td>
                    <label>
                        <input type="checkbox"
                               id="ibl_tour_manager_verbose_logging"
                               name="ibl_tour_manager_verbose_logging"
                               value="1"
                               <?php checked(1, (int) $settings::get_option('ibl_tour_manager_verbose_logging')); ?> />
                        <?php _e('Enable detailed logs for troubleshooting (off by default).', 'indie-backline-tour-manager'); ?>
                    </label>
                </td>
            </tr>
        </table>

        <?php if ($is_premium) : ?>
        <h2 class="title"><?php _e('Premium', 'indie-backline-tour-manager'); ?></h2>
        <p class="description"><?php _e('Premium settings appear here when the Premium Extension is active.', 'indie-backline-tour-manager'); ?></p>
        <table class="form-table">
            <?php
            $premium_settings = IBL_Tour_Manager_Settings::get_premium_settings();
            if (!empty($premium_settings)) :
                foreach ($premium_settings as $key => $def) :
                    $value = $settings::get_option($key);
                    ?>
            <tr>
                <th scope="row">
                    <label for="<?php echo esc_attr($key); ?>"><?php echo esc_html($def['label']); ?></label>
                </th>
                <td>
                    <input type="text" id="<?php echo esc_attr($key); ?>" name="<?php echo esc_attr($key); ?>" value="<?php echo esc_attr($value); ?>" class="regular-text" />
                    <?php if (!empty($def['description'])) : ?>
                    <p class="description"><?php echo esc_html($def['description']); ?></p>
                    <?php endif; ?>
                </td>
            </tr>
                    <?php
                endforeach;
            endif;
            ?>
        </table>
        <?php endif; ?>

        <?php submit_button(); ?>
    </form>

    <h2 class="title"><?php _e('Data &amp; Privacy', 'indie-backline-tour-manager'); ?></h2>
    <p class="description"><?php _e('To comply with data-erasure requests or to reset all content: erase every tour, stop, setlist, setlist song, and cached venue. Database tables are kept; only data is removed. Settings (e.g. API keys) are not changed.', 'indie-backline-tour-manager'); ?></p>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" id="ibl-tour-manager-erase-form" onsubmit="return confirm('<?php echo esc_js(__('Permanently erase ALL tours, stops, setlists, and cached venues? This cannot be undone.', 'indie-backline-tour-manager')); ?>');">
        <input type="hidden" name="action" value="ibl_tour_manager_erase_all_data" />
        <?php wp_nonce_field('ibl_tour_manager_erase_all_data', 'ibl_tour_manager_erase_data_nonce'); ?>
        <table class="form-table">
            <tr>
                <th scope="row"><?php _e('Erase all plugin data', 'indie-backline-tour-manager'); ?></th>
                <td>
                    <label>
                        <input type="checkbox" name="ibl_tour_manager_erase_confirm" value="1" />
                        <?php _e('I understand that all tours, stops, setlists, setlist songs, and cached venue data will be permanently deleted. This cannot be undone.', 'indie-backline-tour-manager'); ?>
                    </label>
                    <p class="description"><?php _e('Use this for data-privacy compliance or to start with a blank slate. Tables remain so the plugin continues to work.', 'indie-backline-tour-manager'); ?></p>
                    <p><button type="submit" class="button button-secondary"><?php esc_html_e('Erase all plugin data', 'indie-backline-tour-manager'); ?></button></p>
                </td>
            </tr>
        </table>
    </form>

    <?php if ($show_legacy_remove) : ?>
    <h2 class="title"><?php _e('Remove old tour timer tables', 'indie-backline-tour-manager'); ?></h2>
    <p class="description"><?php _e('If you previously used the old Tour Timer plugin, its data was copied into IB Tour Manager and the old database tables may still exist. They are no longer used. You can remove them to free space and avoid confusion. Your current tours and stops are not affected.', 'indie-backline-tour-manager'); ?></p>
    <div class="notice notice-info inline" style="margin: 0 0 1em 0;">
        <p><strong><?php esc_html_e('Warning:', 'indie-backline-tour-manager'); ?></strong> <?php esc_html_e('This will permanently delete the old tour_timer_* tables from your database. This cannot be undone. Your current IB Tour Manager data (tours, stops, setlists) will not be changed. Only the unused legacy tables are removed.', 'indie-backline-tour-manager'); ?></p>
    </div>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" id="ibl-tour-manager-remove-legacy-form" onsubmit="return confirm('<?php echo esc_js(__('Permanently remove the old tour timer tables? Your current tours and stops will not be affected. This cannot be undone.', 'indie-backline-tour-manager')); ?>');">
        <input type="hidden" name="action" value="ibl_tour_manager_remove_legacy_tables" />
        <?php wp_nonce_field('ibl_tour_manager_remove_legacy_tables', 'ibl_tour_manager_remove_legacy_nonce'); ?>
        <table class="form-table">
            <tr>
                <th scope="row"><?php _e('Remove legacy tables', 'indie-backline-tour-manager'); ?></th>
                <td>
                    <label>
                        <input type="checkbox" name="ibl_tour_manager_remove_legacy_confirm" value="1" />
                        <?php _e('I understand that the old tour_timer_* tables will be permanently deleted. My current tours and stops will not be affected.', 'indie-backline-tour-manager'); ?>
                    </label>
                    <p class="description"><?php _e('Only the unused tables from the previous plugin are dropped. IB Tour Manager continues to use its own tables.', 'indie-backline-tour-manager'); ?></p>
                    <p><button type="submit" class="button button-secondary"><?php esc_html_e('Remove old tour timer tables', 'indie-backline-tour-manager'); ?></button></p>
                </td>
            </tr>
        </table>
    </form>
    <?php endif; ?>
</div>
