<div class="wrap indie-backline-tour-manager-admin">
    <h1><?php _e('IB Tour Manager', 'indie-backline-tour-manager'); ?></h1>

    <!-- Add/Edit Tour Modal (at top so form is visible when opened) -->
    <div id="tour-modal" class="indie-backline-tour-manager-modal" style="display:none;">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="tour-modal-title"><?php _e('Add Tour', 'indie-backline-tour-manager'); ?></h2>
                <span class="close-modal">&times;</span>
            </div>
            <form id="tour-form">
                <input type="hidden" id="tour-id" name="id" value="0">
                
                <table class="form-table">
                    <tr>
                        <th><label for="tour_name"><?php _e('Tour Name', 'indie-backline-tour-manager'); ?> *</label></th>
                        <td><input type="text" id="tour_name" name="tour_name" class="regular-text" required /></td>
                    </tr>
                    <tr>
                        <th><label for="tour_description"><?php _e('Description', 'indie-backline-tour-manager'); ?></label></th>
                        <td><textarea id="tour_description" name="description" class="large-text" rows="3"></textarea></td>
                    </tr>
                </table>
                
                <h3 style="margin-top: 20px; margin-bottom: 15px;"><?php _e('Default Tour Setlist', 'indie-backline-tour-manager'); ?></h3>
                <p class="description" style="margin-bottom: 15px;">
                    <?php _e('Set a default setlist for this tour. Venues can optionally override this with their own custom setlist.', 'indie-backline-tour-manager'); ?>
                </p>
                <table class="form-table">
                    <tr>
                        <th><label for="tour-load-setlist-library"><?php _e('Load from setlist library', 'indie-backline-tour-manager'); ?></label></th>
                        <td>
                            <select id="tour-load-setlist-library" class="regular-text" style="max-width: 320px;">
                                <option value=""><?php _e('— Build from scratch —', 'indie-backline-tour-manager'); ?></option>
                                <?php if (!empty($standalone_setlists)) : foreach ($standalone_setlists as $sl) :
                                    $label = isset($sl['name']) && $sl['name'] !== '' ? $sl['name'] : __('(Unnamed setlist)', 'indie-backline-tour-manager');
                                    if (!empty($sl['tour_name'])) {
                                        $label .= ' (' . sprintf(__('Tour: %s', 'indie-backline-tour-manager'), esc_html($sl['tour_name'])) . ')';
                                    } elseif (!empty($sl['stop_venue_name'])) {
                                        $label .= ' (' . sprintf(__('Venue: %s', 'indie-backline-tour-manager'), esc_html($sl['stop_venue_name'])) . ')';
                                    }
                                ?>
                                    <option value="<?php echo esc_attr($sl['id']); ?>"><?php echo esc_html($label); ?></option>
                                <?php endforeach; endif; ?>
                            </select>
                            <button type="button" class="button" id="tour-apply-setlist-library-btn"><?php _e('Load into tour default', 'indie-backline-tour-manager'); ?></button>
                            <p class="description"><?php _e('Choose a saved setlist to copy into this tour\'s default. This does not link the tour to the library setlist—only copies it once.', 'indie-backline-tour-manager'); ?></p>
                        </td>
                    </tr>
                </table>
                <input type="hidden" id="tour-setlist-id" name="tour_setlist_id" value="0" />
                
                <table class="form-table">
                    <tr>
                        <th><label for="tour_setlist_name"><?php _e('Setlist Name', 'indie-backline-tour-manager'); ?></label></th>
                        <td>
                            <input type="text" id="tour_setlist_name" name="tour_setlist_name" class="regular-text" />
                            <p class="description"><?php _e('Optional name for this setlist', 'indie-backline-tour-manager'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="tour_setlist_notes"><?php _e('Setlist Notes', 'indie-backline-tour-manager'); ?></label></th>
                        <td>
                            <textarea id="tour_setlist_notes" name="tour_setlist_notes" class="large-text" rows="3"></textarea>
                            <p class="description"><?php _e('General notes about this setlist', 'indie-backline-tour-manager'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th><label><?php _e('Full Setlist Audio', 'indie-backline-tour-manager'); ?></label></th>
                        <td>
                            <button type="button" class="button" id="tour-setlist-audio-upload-btn">
                                <?php _e('Select Audio File', 'indie-backline-tour-manager'); ?>
                            </button>
                            <button type="button" class="button" id="tour-setlist-audio-remove-btn" style="display:none;">
                                <?php _e('Remove Audio', 'indie-backline-tour-manager'); ?>
                            </button>
                            <input type="hidden" id="tour_setlist_full_audio_id" name="tour_setlist_full_audio_id" value="" />
                            <div id="tour-setlist-audio-preview" style="margin-top: 10px;"></div>
                            <p class="description"><?php _e('Upload or select a full setlist recording from Media Library', 'indie-backline-tour-manager'); ?></p>
                        </td>
                    </tr>
                </table>
                
                <h4 style="margin-top: 20px; margin-bottom: 10px;"><?php _e('Songs', 'indie-backline-tour-manager'); ?></h4>
                <button type="button" class="button" id="add-tour-song-btn">
                    <?php _e('Add Song', 'indie-backline-tour-manager'); ?>
                </button>
                <div id="tour-setlist-songs-list" style="margin-top: 15px;">
                    <!-- Songs will be populated by JavaScript -->
                </div>
                
                <p class="submit">
                    <button type="button" class="button button-primary" id="save-tour-btn">
                        <?php _e('Save Tour', 'indie-backline-tour-manager'); ?>
                    </button>
                    <button type="button" class="button cancel-modal">
                        <?php _e('Cancel', 'indie-backline-tour-manager'); ?>
                    </button>
                </p>
            </form>
        </div>
    </div>

    <!-- Add/Edit Stop Modal (at top so form is visible when opened) -->
    <div id="stop-modal" class="indie-backline-tour-manager-modal" style="display:none;">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="modal-title"><?php _e('Add Stop', 'indie-backline-tour-manager'); ?></h2>
                <span class="close-modal">&times;</span>
            </div>
            <form id="stop-form">
                <input type="hidden" id="stop-id" name="id" value="0">
                <input type="hidden" id="tour_id" name="tour_id" value="<?php echo esc_attr($selected_tour_id); ?>">
                
                <table class="form-table">
                    <tr>
                        <th><label for="stop_type"><?php _e('Type', 'indie-backline-tour-manager'); ?> *</label></th>
                        <td>
                            <select id="stop_type" name="stop_type" class="regular-text" required>
                                <option value="launching_point"><?php _e('Launching Point', 'indie-backline-tour-manager'); ?></option>
                                <option value="stop"><?php _e('Stop', 'indie-backline-tour-manager'); ?></option>
                                <option value="venue" selected><?php _e('Venue', 'indie-backline-tour-manager'); ?></option>
                                <option value="ending_point"><?php _e('Ending Point', 'indie-backline-tour-manager'); ?></option>
                            </select>
                            <p class="description">
                                <strong><?php _e('Launching Point:', 'indie-backline-tour-manager'); ?></strong> <?php _e('Starting location (only one allowed per tour)', 'indie-backline-tour-manager'); ?><br>
                                <strong><?php _e('Stop:', 'indie-backline-tour-manager'); ?></strong> <?php _e('Roadside attraction, gas station, etc. (requires time spent)', 'indie-backline-tour-manager'); ?><br>
                                <strong><?php _e('Venue:', 'indie-backline-tour-manager'); ?></strong> <?php _e('Concert venue or show location (times optional)', 'indie-backline-tour-manager'); ?><br>
                                <strong><?php _e('Ending Point:', 'indie-backline-tour-manager'); ?></strong> <?php _e('Ending location (only one allowed per tour)', 'indie-backline-tour-manager'); ?>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php _e('Display options', 'indie-backline-tour-manager'); ?></th>
                        <td>
                            <fieldset class="ibl-display-options">
                                <label for="is_tba">
                                    <input type="checkbox" id="is_tba" name="is_tba" value="1" />
                                    <?php _e('TBA (to be announced)', 'indie-backline-tour-manager'); ?>
                                </label>
                                <p class="description" style="margin: 4px 0 10px 0;"><?php _e('Check to make location and other details optional; only date is required. Fill in whatever you know; leave the rest blank and it will show as TBA.', 'indie-backline-tour-manager'); ?></p>
                                <label for="show_in_band_view">
                                    <input type="checkbox" id="show_in_band_view" name="show_in_band_view" value="1" checked="checked" />
                                    <?php _e('Show in Band View', 'indie-backline-tour-manager'); ?>
                                </label>
                                <p class="description" style="margin: 4px 0 10px 0;"><?php _e('Show this stop on the Band View map and schedule.', 'indie-backline-tour-manager'); ?></p>
                                <label for="show_in_fan_view">
                                    <input type="checkbox" id="show_in_fan_view" name="show_in_fan_view" value="1" />
                                    <?php _e('Show in Fan View', 'indie-backline-tour-manager'); ?>
                                </label>
                                <p class="description" style="margin: 4px 0 0 0;"><?php _e('Show this stop on the Fan View map and schedule.', 'indie-backline-tour-manager'); ?></p>
                            </fieldset>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="venue_name"><?php _e('Location Name', 'indie-backline-tour-manager'); ?> *</label></th>
                        <td>
                            <input type="text" id="venue_name" name="venue_name" class="regular-text" required />
                            <button type="button" class="button" id="search-btn" style="margin-left: 10px;">
                                <?php _e('Search', 'indie-backline-tour-manager'); ?>
                            </button>
                            <div id="venue-search-results" style="display:none; margin-top: 10px; max-height: 200px; overflow-y: auto; border: 1px solid #ddd; padding: 10px; background: #fff;"></div>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="address"><?php _e('Street Address', 'indie-backline-tour-manager'); ?> *</label></th>
                        <td><input type="text" id="address" name="address" class="regular-text" required /></td>
                    </tr>
                    <tr>
                        <th><label for="city"><?php _e('City', 'indie-backline-tour-manager'); ?> *</label></th>
                        <td><input type="text" id="city" name="city" class="regular-text" required /></td>
                    </tr>
                    <tr>
                        <th><label for="state"><?php _e('State', 'indie-backline-tour-manager'); ?> *</label></th>
                        <td><input type="text" id="state" name="state" class="regular-text" required /></td>
                    </tr>
                    <tr>
                        <th><label for="zip"><?php _e('ZIP Code', 'indie-backline-tour-manager'); ?></label></th>
                        <td><input type="text" id="zip" name="zip" class="regular-text" /></td>
                    </tr>
                    <tr>
                        <th><label for="stop_date"><?php _e('Date', 'indie-backline-tour-manager'); ?> *</label></th>
                        <td>
                            <input type="date" id="stop_date" name="stop_date" class="regular-text" required />
                            <p class="description"><?php _e('Date for this stop', 'indie-backline-tour-manager'); ?></p>
                        </td>
                    </tr>
                    <tr class="stop-times" style="display:none;">
                        <th><label for="time_spent"><?php _e('Time Spent (minutes)', 'indie-backline-tour-manager'); ?> *</label></th>
                        <td>
                            <input type="number" id="time_spent" name="time_spent" class="regular-text" min="1" />
                            <p class="description"><?php _e('Estimated time spent at this location in minutes', 'indie-backline-tour-manager'); ?></p>
                        </td>
                    </tr>
                    <tr class="ending-point-times" style="display:none;">
                        <th><label for="arrive_by_time"><?php _e('Arrive by time', 'indie-backline-tour-manager'); ?></label></th>
                        <td>
                            <input type="time" id="arrive_by_time" name="arrive_by_time" class="regular-text" />
                            <p class="description"><?php _e('When the band needs to reach this ending location. The tour calculator will use this to compute when to leave the previous stop.', 'indie-backline-tour-manager'); ?></p>
                        </td>
                    </tr>
                    <tr class="venue-times" style="display:none;">
                        <th><label for="load_in_time"><?php _e('Load-in Time', 'indie-backline-tour-manager'); ?></label></th>
                        <td>
                            <input type="time" id="load_in_time" name="load_in_time" class="regular-text" />
                            <p class="description"><?php _e('When you need to arrive at the venue', 'indie-backline-tour-manager'); ?></p>
                        </td>
                    </tr>
                    <tr class="venue-times" style="display:none;">
                        <th><label for="sound_check_time"><?php _e('Sound Check Time', 'indie-backline-tour-manager'); ?></label></th>
                        <td>
                            <input type="time" id="sound_check_time" name="sound_check_time" class="regular-text" />
                            <p class="description"><?php _e('When sound check is scheduled', 'indie-backline-tour-manager'); ?></p>
                        </td>
                    </tr>
                    <tr class="venue-times" style="display:none;">
                        <th><label for="doors_open_time"><?php _e('Doors Open Time', 'indie-backline-tour-manager'); ?></label></th>
                        <td>
                            <input type="time" id="doors_open_time" name="doors_open_time" class="regular-text" />
                            <p class="description"><?php _e('When doors open to the public', 'indie-backline-tour-manager'); ?></p>
                        </td>
                    </tr>
                    <tr class="venue-times" style="display:none;">
                        <th><label for="play_time"><?php _e('Play Time', 'indie-backline-tour-manager'); ?></label></th>
                        <td>
                            <input type="time" id="play_time" name="play_time" class="regular-text" />
                            <p class="description"><?php _e('When the show starts', 'indie-backline-tour-manager'); ?></p>
                        </td>
                    </tr>
                    <tr class="venue-times" style="display:none;">
                        <th><label for="buy_tickets_url"><?php _e('Buy Tickets URL', 'indie-backline-tour-manager'); ?></label></th>
                        <td>
                            <input type="url" id="buy_tickets_url" name="buy_tickets_url" class="regular-text" placeholder="https://example.com/tickets" />
                            <p class="description"><?php _e('Link to buy tickets (shown in Fan View only)', 'indie-backline-tour-manager'); ?></p>
                        </td>
                    </tr>
                    <tr class="venue-times" style="display:none;">
                        <th><label><?php _e('Gig Flyer', 'indie-backline-tour-manager'); ?></label></th>
                        <td>
                            <button type="button" class="button" id="flyer-image-upload-btn">
                                <?php _e('Select Flyer Image', 'indie-backline-tour-manager'); ?>
                            </button>
                            <button type="button" class="button" id="flyer-image-remove-btn" style="display:none;">
                                <?php _e('Remove Flyer', 'indie-backline-tour-manager'); ?>
                            </button>
                            <input type="hidden" id="flyer_image_id" name="flyer_image_id" value="" />
                            <div id="flyer-image-preview" style="margin-top: 10px;"></div>
                            <p class="description"><?php _e('Flyer image for this gig (shown in Fan View; thumbnail + download in Band View)', 'indie-backline-tour-manager'); ?></p>
                        </td>
                    </tr>
                    <tr class="setlist-section" style="display:none;">
                        <td colspan="2">
                            <h3 style="margin-top: 20px; margin-bottom: 15px;"><?php _e('Setlist', 'indie-backline-tour-manager'); ?></h3>
                            <p class="description" style="margin-bottom: 10px;">
                                <?php _e('Use the tour default setlist for this venue, or customize it for this stop only. If you customize, changing the tour default later will not affect this stop.', 'indie-backline-tour-manager'); ?>
                            </p>
                            <label for="use-tour-default-setlist" style="display: inline-block; margin-bottom: 12px;">
                                <input type="checkbox" id="use-tour-default-setlist" name="use_tour_default_setlist" value="1" checked />
                                <?php _e('Use tour default setlist', 'indie-backline-tour-manager'); ?>
                            </label>
                            <p class="description" style="margin-top: 0;"><?php _e('Uncheck to set a custom setlist for this venue only.', 'indie-backline-tour-manager'); ?></p>
                            <button type="button" class="button" id="reset-setlist-to-tour" style="margin-left: 0;">
                                <?php _e('Reset to Tour Default', 'indie-backline-tour-manager'); ?>
                            </button>
                            <div style="margin-top: 15px;"></div>
                            <input type="hidden" id="setlist-id" name="setlist_id" value="0" />
                            <input type="hidden" id="setlist-stop-id" name="setlist_stop_id" value="0" />
                            
                            <table class="form-table">
                                <tr>
                                    <th><label for="setlist_name"><?php _e('Setlist Name', 'indie-backline-tour-manager'); ?></label></th>
                                    <td>
                                        <input type="text" id="setlist_name" name="setlist_name" class="regular-text" />
                                        <p class="description"><?php _e('Optional name for this setlist (defaults to venue name)', 'indie-backline-tour-manager'); ?></p>
                                    </td>
                                </tr>
                                <tr>
                                    <th><label for="setlist_notes"><?php _e('Setlist Notes', 'indie-backline-tour-manager'); ?></label></th>
                                    <td>
                                        <textarea id="setlist_notes" name="setlist_notes" class="large-text" rows="3"></textarea>
                                        <p class="description"><?php _e('General notes about this setlist', 'indie-backline-tour-manager'); ?></p>
                                    </td>
                                </tr>
                                <tr>
                                    <th><label><?php _e('Full Setlist Audio', 'indie-backline-tour-manager'); ?></label></th>
                                    <td>
                                        <button type="button" class="button" id="setlist-audio-upload-btn">
                                            <?php _e('Select Audio File', 'indie-backline-tour-manager'); ?>
                                        </button>
                                        <button type="button" class="button" id="setlist-audio-remove-btn" style="display:none;">
                                            <?php _e('Remove Audio', 'indie-backline-tour-manager'); ?>
                                        </button>
                                        <input type="hidden" id="setlist_full_audio_id" name="setlist_full_audio_id" value="" />
                                        <div id="setlist-audio-preview" style="margin-top: 10px;"></div>
                                        <p class="description"><?php _e('Upload or select a full setlist recording from Media Library', 'indie-backline-tour-manager'); ?></p>
                                    </td>
                                </tr>
                            </table>
                            
                            <h4 style="margin-top: 20px; margin-bottom: 10px;"><?php _e('Songs', 'indie-backline-tour-manager'); ?></h4>
                            <button type="button" class="button" id="add-song-btn">
                                <?php _e('Add Song', 'indie-backline-tour-manager'); ?>
                            </button>
                            <div id="setlist-songs-list" style="margin-top: 15px;">
                                <!-- Songs will be populated by JavaScript -->
                            </div>
                        </td>
                    </tr>
                    <input type="hidden" id="stop_order" name="stop_order" value="0" />
                </table>
                
                <input type="hidden" id="full_address" name="full_address" />
                <input type="hidden" id="latitude" name="latitude" />
                <input type="hidden" id="longitude" name="longitude" />
                
                <p class="submit">
                    <button type="button" class="button button-primary" id="save-stop-btn">
                        <?php _e('Save Stop', 'indie-backline-tour-manager'); ?>
                    </button>
                    <button type="button" class="button cancel-modal">
                        <?php _e('Cancel', 'indie-backline-tour-manager'); ?>
                    </button>
                </p>
            </form>
        </div>
    </div>

    <?php if (!empty($pending_selection) && count($tours) >= 2): ?>
        <div class="notice notice-warning ibl-tour-manager-pending-selection" style="margin: 1em 0;">
            <p><strong><?php _e('You have multiple tours but are using the free version.', 'indie-backline-tour-manager'); ?></strong></p>
            <p><?php _e('Select one tour to keep active and display on your site. The others will be archived (hidden from the public) until you upgrade to the Premium Extension to manage multiple tours.', 'indie-backline-tour-manager'); ?></p>
            <form id="ibl-tour-manager-keep-single-tour-form" method="post" action="<?php echo esc_url(admin_url('admin.php?page=indie-backline-tour-manager')); ?>" style="margin-top: 1em;">
                <?php wp_nonce_field('ibl_tour_manager_admin_nonce', 'ibl_tour_manager_keep_single_nonce'); ?>
                <label for="ibl-keep-tour-id"><strong><?php _e('Keep this tour active:', 'indie-backline-tour-manager'); ?></strong></label>
                <select id="ibl-keep-tour-id" name="ibl_tour_manager_keep_tour" class="regular-text">
                    <?php foreach ($tours as $tour): ?>
                        <option value="<?php echo esc_attr($tour['id']); ?>"><?php echo esc_html($tour['tour_name']); ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="button button-primary"><?php _e('Keep this tour & archive others', 'indie-backline-tour-manager'); ?></button>
            </form>
            <p id="ibl-keep-single-tour-message" class="description" style="margin-top: 0.5em;"></p>
        </div>
        <p class="description"><?php _e('Until you select one tour, Band View and Fan View shortcodes/blocks will ask visitors to upgrade.', 'indie-backline-tour-manager'); ?></p>
    <?php else: ?>
    
    <div class="tour-management-section">
        <h2><?php _e('Tours', 'indie-backline-tour-manager'); ?></h2>
        
        <div class="indie-backline-tour-manager-controls">
            <?php if (IBL_Tour_Manager_License::is_premium()) : ?>
            <button type="button" class="button button-primary" id="add-tour-btn">
                <?php _e('Add New Tour', 'indie-backline-tour-manager'); ?>
            </button>
            <?php else : ?>
            <button type="button" class="button button-primary" id="add-tour-btn" title="<?php esc_attr_e('Free version allows one tour. Upgrade to Premium for multiple tours.', 'indie-backline-tour-manager'); ?>">
                <?php _e('Add New Tour', 'indie-backline-tour-manager'); ?>
            </button>
            <?php endif; ?>
        </div>
        
        <div class="tours-list">
            <?php if (empty($tours)): ?>
                <p><?php _e('No tours created yet. Click "Add New Tour" to get started.', 'indie-backline-tour-manager'); ?></p>
            <?php else: ?>
                <?php
                $selected_tour_archived = false;
                foreach ($tours as $t) {
                    if (isset($t['id']) && (int) $t['id'] === (int) $selected_tour_id) {
                        $selected_tour_archived = isset($t['archived']) && (int) $t['archived'] === 1;
                        break;
                    }
                }
                ?>
                <div class="tour-selector">
                    <label for="tour-select"><strong><?php _e('Select Tour:', 'indie-backline-tour-manager'); ?></strong></label>
                    <select id="tour-select" class="regular-text">
                        <?php foreach ($tours as $tour): 
                            $archived = isset($tour['archived']) && (int) $tour['archived'] === 1;
                        ?>
                            <option value="<?php echo esc_attr($tour['id']); ?>" <?php selected($selected_tour_id, $tour['id']); ?> data-archived="<?php echo $archived ? '1' : '0'; ?>">
                                <?php echo esc_html(isset($tour['tour_name']) ? $tour['tour_name'] : ''); ?><?php echo $archived ? ' (' . esc_html__('Archived', 'indie-backline-tour-manager') . ')' : ''; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button type="button" class="button edit-tour" data-id="<?php echo esc_attr($selected_tour_id); ?>">
                        <?php _e('Edit Tour', 'indie-backline-tour-manager'); ?>
                    </button>
                    <button type="button" class="button restore-tour" data-id="<?php echo esc_attr($selected_tour_id); ?>" style="display: <?php echo $selected_tour_archived ? 'inline-block' : 'none'; ?>;" title="<?php esc_attr_e('Restore this tour so it is active again', 'indie-backline-tour-manager'); ?>">
                        <?php _e('Restore', 'indie-backline-tour-manager'); ?>
                    </button>
                    <button type="button" class="button delete-tour" data-id="<?php echo esc_attr($selected_tour_id); ?>">
                        <?php _e('Delete Tour', 'indie-backline-tour-manager'); ?>
                    </button>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <hr>
    
    <?php if ($selected_tour_id > 0): ?>
        <div class="tour-stops-section">
            <h2><?php _e('Tour Stops', 'indie-backline-tour-manager'); ?></h2>
            
            <div class="indie-backline-tour-manager-controls">
                <button type="button" class="button button-primary" id="add-stop-btn">
                    <?php _e('Add New Stop', 'indie-backline-tour-manager'); ?>
                </button>
            </div>
            
            <div id="tour-stops-list" class="tour-stops-list" style="position: relative;">
                <?php if (empty($stops)): ?>
                    <p><?php _e('No stops added yet. Click "Add New Stop" to get started.', 'indie-backline-tour-manager'); ?></p>
                <?php else: ?>
                    <p class="description" style="margin-bottom: 15px;">
                        <strong><?php _e('Tip:', 'indie-backline-tour-manager'); ?></strong> 
                        <?php _e('Drag stops to reorder them. The launching point should be at the top.', 'indie-backline-tour-manager'); ?>
                    </p>
                    <?php foreach ($stops as $stop): 
                        $stop_type = isset($stop['stop_type']) ? $stop['stop_type'] : (isset($stop['is_launching_point']) && $stop['is_launching_point'] == 1 ? 'launching_point' : 'venue');
                        $is_tba = !empty($stop['is_tba']);
                        // TBA stops: show actual date when set; only show "Date TBA" when date is missing
                        if ($is_tba) {
                            $stop_date_display = '';
                            if (!empty($stop['stop_date']) && strpos($stop['stop_date'], '0000-00-00') === false) {
                                try {
                                    $dt = new DateTime($stop['stop_date']);
                                    $stop_date_display = $dt->format('F j, Y');
                                } catch (Exception $e) {}
                            }
                            if (empty($stop_date_display)) {
                                $date_source = ($stop_type === 'venue' && !empty($stop['play_time'])) ? $stop['play_time'] : (isset($stop['load_in_time']) ? $stop['load_in_time'] : '');
                                if ($date_source && strpos($date_source, '0000-00-00') === false) {
                                    try {
                                        $dt = new DateTime($date_source);
                                        $stop_date_display = $dt->format('F j, Y');
                                    } catch (Exception $e) {}
                                }
                            }
                            if (empty($stop_date_display)) {
                                $stop_date_display = __('Date TBA', 'indie-backline-tour-manager');
                            }
                        } else {
                            $stop_date_display = '';
                            if (!empty($stop['stop_date']) && strpos($stop['stop_date'], '0000-00-00') === false) {
                                try {
                                    $dt = new DateTime($stop['stop_date']);
                                    $stop_date_display = $dt->format('F j, Y');
                                } catch (Exception $e) {}
                            }
                            if (empty($stop_date_display)) {
                                $date_source = ($stop_type === 'venue' && !empty($stop['play_time'])) ? $stop['play_time'] : (isset($stop['load_in_time']) ? $stop['load_in_time'] : '');
                                if ($date_source && strpos($date_source, '0000-00-00') === false) {
                                    try {
                                        $dt = new DateTime($date_source);
                                        $stop_date_display = $dt->format('F j, Y');
                                    } catch (Exception $e) {}
                                }
                            }
                            if (empty($stop_date_display)) {
                                $stop_date_display = __('Date TBA', 'indie-backline-tour-manager');
                            }
                        }
                    ?>
                        <div class="tour-stop-item" data-id="<?php echo esc_attr($stop['id']); ?>" data-order="<?php echo esc_attr($stop['stop_order']); ?>" style="cursor: move; margin-bottom: 10px; padding: 10px; border: 1px solid #ddd; background: #fff;">
                            <div class="stop-header">
                                <?php if ($stop_type === 'launching_point'): ?>
                                    <span class="stop-order" style="background: #d1ecf1; color: #0c5460; border-color: #0c5460;">🚀</span>
                                <?php elseif ($stop_type === 'ending_point'): ?>
                                    <span class="stop-order" style="background: #e2e3e5; color: #383d41; border-color: #383d41;">🏁</span>
                                <?php elseif ($stop_type === 'stop'): ?>
                                    <span class="stop-order" style="background: #fff3cd; color: #856404; border-color: #ffc107;">⛽</span>
                                <?php else: ?>
                                    <span class="stop-order"><?php echo esc_html($stop['stop_order']); ?></span>
                                <?php endif; ?>
                                <h3><?php echo esc_html($stop['venue_name'] ?: ($is_tba ? __('TBA', 'indie-backline-tour-manager') : '')); ?><?php if ($stop_date_display): ?> <span class="stop-date" style="font-weight: normal; color: #50575e;">— <?php echo esc_html($stop_date_display); ?></span><?php endif; ?></h3>
                                <div class="stop-actions">
                                    <button type="button" class="button move-stop-up" data-id="<?php echo esc_attr($stop['id']); ?>" aria-label="<?php esc_attr_e('Move stop up', 'indie-backline-tour-manager'); ?>">
                                        <?php _e('Move Up', 'indie-backline-tour-manager'); ?>
                                    </button>
                                    <button type="button" class="button move-stop-down" data-id="<?php echo esc_attr($stop['id']); ?>" aria-label="<?php esc_attr_e('Move stop down', 'indie-backline-tour-manager'); ?>">
                                        <?php _e('Move Down', 'indie-backline-tour-manager'); ?>
                                    </button>
                                    <button type="button" class="button edit-stop" data-id="<?php echo esc_attr($stop['id']); ?>">
                                        <?php _e('Edit', 'indie-backline-tour-manager'); ?>
                                    </button>
                                    <button type="button" class="button delete-stop" data-id="<?php echo esc_attr($stop['id']); ?>">
                                        <?php _e('Delete', 'indie-backline-tour-manager'); ?>
                                    </button>
                                </div>
                            </div>
                            <div class="stop-details">
                                <?php 
                                $address_display = isset($stop['full_address']) ? trim($stop['full_address']) : '';
                                if (str_replace([',', ' ', "\t"], '', $address_display) === '') {
                                    $address_display = '';
                                }
                                if ($is_tba && $address_display === '') {
                                    $address_display = __('TBA', 'indie-backline-tour-manager');
                                }
                                $has_any_times = false;
                                if ($stop_type === 'venue' && !$is_tba) {
                                    $is_valid_datetime = function($v) {
                                        if (empty($v)) return false;
                                        return strpos($v, '0000-00-00') === false;
                                    };
                                    $stop_date_val = isset($stop['stop_date']) ? trim($stop['stop_date']) : '';
                                    $is_placeholder_time = function($dt) use ($stop_date_val) {
                                        if (!$stop_date_val || !$dt) return false;
                                        return strpos($dt, '0000-00-00') === false && $dt === $stop_date_val . ' 12:00:00';
                                    };
                                    $has_any_times = (isset($stop['doors_open_time']) && $stop['doors_open_time'] && $is_valid_datetime($stop['doors_open_time']))
                                        || (isset($stop['load_in_time']) && $stop['load_in_time'] && $is_valid_datetime($stop['load_in_time']) && !(strpos($stop['load_in_time'], '0000-00-00') === false && $stop['load_in_time'] === $stop_date_val . ' 12:00:00'))
                                        || (isset($stop['play_time']) && $stop['play_time'] && $is_valid_datetime($stop['play_time']) && !(strpos($stop['play_time'], '0000-00-00') === false && $stop['play_time'] === $stop_date_val . ' 12:00:00'));
                                }
                                $tba_nothing_filled = $is_tba && $address_display === __('TBA', 'indie-backline-tour-manager') && ($stop_type !== 'venue' || !$has_any_times);
                                ?>
                                <p><strong><?php _e('Type:', 'indie-backline-tour-manager'); ?></strong>
                                    <?php
                                    if ($stop_type === 'launching_point') {
                                        _e('Launching Point', 'indie-backline-tour-manager');
                                    } elseif ($stop_type === 'ending_point') {
                                        _e('Ending Point', 'indie-backline-tour-manager');
                                    } elseif ($stop_type === 'stop') {
                                        _e('Stop', 'indie-backline-tour-manager');
                                    } else {
                                        _e('Venue', 'indie-backline-tour-manager');
                                    }
                                    ?>
                                </p>
                                <?php
                                $show_band = isset($stop['show_in_band_view']) ? (int) $stop['show_in_band_view'] : 1;
                                $show_fan = isset($stop['show_in_fan_view']) ? (int) $stop['show_in_fan_view'] : ($stop_type === 'venue' ? 1 : 0);
                                $show_band = ($show_band === 1);
                                $show_fan = ($show_fan === 1);
                                ?>
                                <p><strong><?php _e('Display:', 'indie-backline-tour-manager'); ?></strong> <?php echo $show_band ? __('Band View', 'indie-backline-tour-manager') . ' ✓' : __('Band View', 'indie-backline-tour-manager') . ' ✗'; ?> &nbsp;|&nbsp; <?php echo $show_fan ? __('Fan View', 'indie-backline-tour-manager') . ' ✓' : __('Fan View', 'indie-backline-tour-manager') . ' ✗'; ?></p>
                                <?php if ($tba_nothing_filled): ?>
                                    <p><em><?php _e('Details TBA', 'indie-backline-tour-manager'); ?></em></p>
                                <?php else: ?>
                                <p><strong><?php _e('Address:', 'indie-backline-tour-manager'); ?></strong> <?php echo esc_html($address_display ?: '—'); ?></p>
                                <?php if ($stop_type === 'launching_point'): ?>
                                    <p><em><?php _e('Launching Point - No times required', 'indie-backline-tour-manager'); ?></em></p>
                                <?php elseif ($stop_type === 'ending_point'): ?>
                                    <?php
                                    $ending_arrive = (isset($stop['load_in_time']) && $stop['load_in_time'] && strpos($stop['load_in_time'], '0000-00-00') === false && substr(trim($stop['load_in_time']), -8) !== '00:00:00') ? $stop['load_in_time'] : '';
                                    if ($ending_arrive): ?>
                                        <p><strong><?php _e('Arrive by:', 'indie-backline-tour-manager'); ?></strong> <?php echo esc_html($ending_arrive); ?></p>
                                    <?php else: ?>
                                        <p><em><?php _e('Ending Point - Optional arrive-by time', 'indie-backline-tour-manager'); ?></em></p>
                                    <?php endif; ?>
                                <?php elseif ($stop_type === 'stop'): ?>
                                    <?php if (isset($stop['time_spent']) && $stop['time_spent']): ?>
                                        <p><strong><?php _e('Time Spent:', 'indie-backline-tour-manager'); ?></strong> <?php echo esc_html($stop['time_spent']); ?> <?php _e('minutes', 'indie-backline-tour-manager'); ?></p>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <?php 
                                    $is_valid_datetime = function($v) {
                                        if (empty($v)) return false;
                                        return strpos($v, '0000-00-00') === false;
                                    };
                                    $stop_date_val = isset($stop['stop_date']) ? trim($stop['stop_date']) : '';
                                    $is_placeholder_time = function($dt) use ($stop_date_val) {
                                        if (!$stop_date_val || !$dt) return false;
                                        return strpos($dt, '0000-00-00') === false && $dt === $stop_date_val . ' 12:00:00';
                                    };
                                    ?>
                                    <?php if ($is_tba): ?>
                                        <p><em><?php _e('Times TBA', 'indie-backline-tour-manager'); ?></em></p>
                                    <?php else: ?>
                                        <?php if (isset($stop['doors_open_time']) && $stop['doors_open_time'] && $is_valid_datetime($stop['doors_open_time'])): ?>
                                            <p><strong><?php _e('Doors Open:', 'indie-backline-tour-manager'); ?></strong> <?php echo esc_html($stop['doors_open_time']); ?></p>
                                        <?php endif; ?>
                                        <?php if (isset($stop['load_in_time']) && $stop['load_in_time'] && $is_valid_datetime($stop['load_in_time']) && !$is_placeholder_time($stop['load_in_time'])): ?>
                                            <p><strong><?php _e('Load-in Time:', 'indie-backline-tour-manager'); ?></strong> <?php echo esc_html($stop['load_in_time']); ?></p>
                                        <?php endif; ?>
                                        <?php if (isset($stop['play_time']) && $stop['play_time'] && $is_valid_datetime($stop['play_time']) && !$is_placeholder_time($stop['play_time'])): ?>
                                            <p><strong><?php _e('Play Time:', 'indie-backline-tour-manager'); ?></strong> <?php echo esc_html($stop['play_time']); ?></p>
                                        <?php endif; ?>
                                        <?php if ( (empty($stop['load_in_time']) || $is_placeholder_time($stop['load_in_time'])) && (empty($stop['play_time']) || $is_placeholder_time($stop['play_time'])) && empty($stop['doors_open_time']) && !$is_tba && isset($stop['stop_date']) && $stop['stop_date'] ): ?>
                                            <p><em><?php _e('Times TBA', 'indie-backline-tour-manager'); ?></em></p>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    <?php else: ?>
        <p><?php _e('Please create a tour first to add stops.', 'indie-backline-tour-manager'); ?></p>
    <?php endif; ?>
    <?php endif; ?>
</div>
