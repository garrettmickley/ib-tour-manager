<?php
/**
 * Setlists admin page – all setlists (standalone, tour, venue). Single source of truth; edits sync everywhere.
 * Free: 1 active standalone setlist. Premium: unlimited.
 */
if (!defined('ABSPATH')) {
    exit;
}
$setlists_js_config = array(
    'ajaxUrl' => admin_url('admin-ajax.php'),
    'nonce' => wp_create_nonce('ibl_tour_manager_admin_nonce'),
    'isPremium' => IBL_Tour_Manager_License::is_premium(),
    'maxActiveSetlists' => IBL_Tour_Manager_License::is_premium() ? 0 : 1,
    'i18n' => array(
        'confirmDelete' => __('Are you sure you want to delete this setlist?', 'indie-backline-tour-manager'),
        'confirmArchive' => __('Archive this setlist? You can restore it later.', 'indie-backline-tour-manager'),
        'freeLimitReached' => __('Free version allows one active setlist. Archive an existing setlist or upgrade to Premium for unlimited.', 'indie-backline-tour-manager'),
    ),
);
?>
<script type="text/javascript">
var iblTourManagerSetlists = <?php echo json_encode($setlists_js_config); ?>;
</script>
<div class="wrap indie-backline-tour-manager-admin">
    <h1><?php _e('Setlists', 'indie-backline-tour-manager'); ?></h1>
    <p class="description">
        <?php _e('Create and manage setlists you can reuse for tours or different shows. Free version allows one active setlist; Premium allows unlimited.', 'indie-backline-tour-manager'); ?>
    </p>

    <div class="setlist-management-section">
        <h2><?php _e('Your Setlists', 'indie-backline-tour-manager'); ?></h2>

        <div class="indie-backline-tour-manager-controls">
            <?php if ($can_add) : ?>
            <button type="button" class="button button-primary" id="add-setlist-btn">
                <?php _e('Add New Setlist', 'indie-backline-tour-manager'); ?>
            </button>
            <?php else : ?>
            <button type="button" class="button button-primary" id="add-setlist-btn" disabled title="<?php esc_attr_e('Free version allows one active setlist. Archive an existing setlist or upgrade to Premium for unlimited.', 'indie-backline-tour-manager'); ?>">
                <?php _e('Add New Setlist', 'indie-backline-tour-manager'); ?>
            </button>
            <p class="description" style="display: inline-block; margin-left: 10px;">
                <?php _e('Free version allows one active setlist. Archive an existing setlist or upgrade to Premium for unlimited.', 'indie-backline-tour-manager'); ?>
            </p>
            <?php endif; ?>
        </div>

        <div id="setlists-list" class="setlists-list">
            <?php if (empty($setlists)) : ?>
                <p><?php _e('No setlists yet. Click "Add New Setlist" to create one.', 'indie-backline-tour-manager'); ?></p>
            <?php else : ?>
                <?php foreach ($setlists as $setlist) :
                    $archived = !empty($setlist['archived']);
                    $song_count = isset($setlist['song_count']) ? (int) $setlist['song_count'] : 0;
                    $name = isset($setlist['name']) && $setlist['name'] !== '' ? $setlist['name'] : __('(Unnamed setlist)', 'indie-backline-tour-manager');
                    $context = '';
                    if (!empty($setlist['stop_id']) && !empty($setlist['stop_venue_name'])) {
                        $context = sprintf(__('Venue: %s', 'indie-backline-tour-manager'), $setlist['stop_venue_name']);
                    } elseif (!empty($setlist['tour_id']) && !empty($setlist['tour_name'])) {
                        $context = sprintf(__('Tour: %s', 'indie-backline-tour-manager'), $setlist['tour_name']);
                    }
                ?>
                    <div class="setlist-item" data-id="<?php echo esc_attr($setlist['id']); ?>" data-archived="<?php echo $archived ? '1' : '0'; ?>" style="margin-bottom: 12px; padding: 12px; border: 1px solid #ddd; background: #fff;">
                        <div class="setlist-item-header" style="display: flex; align-items: center; flex-wrap: wrap; gap: 10px;">
                            <h3 style="margin: 0; flex: 1;"><?php echo esc_html($name); ?></h3>
                            <?php if ($context) : ?>
                                <span class="setlist-context" style="color: #646970; font-size: 12px;"><?php echo esc_html($context); ?></span>
                            <?php endif; ?>
                            <?php if ($archived) : ?>
                                <span class="setlist-archived-badge" style="background: #f0f0f1; color: #50575e; padding: 4px 8px; border-radius: 3px; font-size: 12px;"><?php _e('Archived', 'indie-backline-tour-manager'); ?></span>
                            <?php endif; ?>
                            <span class="setlist-meta" style="color: #646970; font-size: 13px;">
                                <?php echo esc_html(sprintf(_n('%d song', '%d songs', $song_count, 'indie-backline-tour-manager'), $song_count)); ?>
                            </span>
                            <div class="setlist-actions">
                                <button type="button" class="button edit-setlist-btn" data-id="<?php echo esc_attr($setlist['id']); ?>"><?php _e('Edit', 'indie-backline-tour-manager'); ?></button>
                                <?php if ($archived) : ?>
                                    <button type="button" class="button restore-setlist-btn" data-id="<?php echo esc_attr($setlist['id']); ?>"><?php _e('Restore', 'indie-backline-tour-manager'); ?></button>
                                <?php else : ?>
                                    <button type="button" class="button archive-setlist-btn" data-id="<?php echo esc_attr($setlist['id']); ?>"><?php _e('Archive', 'indie-backline-tour-manager'); ?></button>
                                <?php endif; ?>
                                <button type="button" class="button delete-setlist-btn" data-id="<?php echo esc_attr($setlist['id']); ?>"><?php _e('Delete', 'indie-backline-tour-manager'); ?></button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Add/Edit Setlist Modal -->
    <div id="setlist-modal" class="indie-backline-tour-manager-modal" style="display:none;">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="setlist-modal-title"><?php _e('Add Setlist', 'indie-backline-tour-manager'); ?></h2>
                <span class="close-modal">&times;</span>
            </div>
            <form id="setlist-form">
                <input type="hidden" id="standalone-setlist-id" name="id" value="0">

                <table class="form-table">
                    <tr>
                        <th><label for="standalone-setlist-name"><?php _e('Setlist Name', 'indie-backline-tour-manager'); ?></label></th>
                        <td>
                            <input type="text" id="standalone-setlist-name" name="name" class="regular-text" placeholder="<?php esc_attr_e('e.g. Summer Tour 2025', 'indie-backline-tour-manager'); ?>" />
                            <p class="description"><?php _e('Optional name for this setlist', 'indie-backline-tour-manager'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="standalone-setlist-notes"><?php _e('Notes', 'indie-backline-tour-manager'); ?></label></th>
                        <td>
                            <textarea id="standalone-setlist-notes" name="notes" class="large-text" rows="3"></textarea>
                            <p class="description"><?php _e('General notes about this setlist', 'indie-backline-tour-manager'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th><label><?php _e('Full Setlist Audio', 'indie-backline-tour-manager'); ?></label></th>
                        <td>
                            <button type="button" class="button" id="standalone-setlist-audio-upload-btn"><?php _e('Select Audio File', 'indie-backline-tour-manager'); ?></button>
                            <button type="button" class="button" id="standalone-setlist-audio-remove-btn" style="display:none;"><?php _e('Remove Audio', 'indie-backline-tour-manager'); ?></button>
                            <input type="hidden" id="standalone-setlist-full-audio-id" name="full_setlist_audio_id" value="" />
                            <div id="standalone-setlist-audio-preview" style="margin-top: 10px;"></div>
                            <p class="description"><?php _e('Upload or select a full setlist recording from Media Library', 'indie-backline-tour-manager'); ?></p>
                        </td>
                    </tr>
                </table>

                <h4><?php _e('Songs', 'indie-backline-tour-manager'); ?></h4>
                <button type="button" class="button" id="standalone-add-song-btn"><?php _e('Add Song', 'indie-backline-tour-manager'); ?></button>
                <div id="standalone-setlist-songs-list"></div>

                <p class="submit">
                    <button type="button" class="button button-primary" id="save-standalone-setlist-btn"><?php _e('Save Setlist', 'indie-backline-tour-manager'); ?></button>
                    <button type="button" class="button cancel-modal"><?php _e('Cancel', 'indie-backline-tour-manager'); ?></button>
                </p>
            </form>
        </div>
    </div>
</div>
