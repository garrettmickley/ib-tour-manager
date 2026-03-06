<?php
// Get variables from render_display
$view_type = isset($view_type) ? $view_type : 'band';
// Map old 'internal' to 'band' for backward compatibility
if ($view_type === 'internal') $view_type = 'band';
// Map old 'public' to 'fan' for backward compatibility
if ($view_type === 'public') $view_type = 'fan';
$height = isset($height) ? $height : '420px';
$width  = isset($width) ? $width : '';
// Sanitize height/width for use in CSS (allow digits + px, em, rem, %, vh, vw)
$safe_length = function($v) {
    if (!is_string($v) || $v === '') return null;
    $v = trim($v);
    return preg_match('/^\d+(\.\d+)?(px|em|rem|%|vh|vw)?$/i', $v) ? $v : null;
};
$height_css = $safe_length($height);
$height_css = ($height_css !== null && $height_css !== '') ? $height_css : '420px';
$width_css  = $safe_length($width);
$map_container_style = 'height: ' . esc_attr($height_css) . ';';
if ($width_css !== null) {
    $map_container_style .= ' width: ' . esc_attr($width_css) . ';';
}
// Create unique identifier for this instance to prevent conflicts when multiple blocks use same tour_id
// Use tour_id + view_type + unique hash to ensure each instance has its own data variable
$unique_hash = substr(md5(uniqid('', true) . microtime(true)), 0, 8);
// Sanitize for use as JavaScript variable name (alphanumeric and underscore only)
$instance_id = 'tour_' . intval($tour_id) . '_' . preg_replace('/[^a-zA-Z0-9_]/', '', $view_type) . '_' . $unique_hash;
// Ensure instance_id is safe for use as JavaScript variable name (already sanitized above)
$js_var_name = 'tourTimerData_' . $instance_id;
// Double-check that js_var_name is a valid JavaScript identifier
$js_var_name = preg_replace('/[^a-zA-Z0-9_$]/', '', $js_var_name);
?>
<script type="text/javascript">
// Debug: log variable name
console.log('IB Tour Manager: Creating data variable:', '<?php echo esc_js($js_var_name); ?>');
var <?php echo $js_var_name; ?> = {
    tourId: <?php echo intval($tour_id); ?>,
    viewType: '<?php echo esc_js($view_type); ?>',
    stops: <?php echo wp_json_encode($stops); ?>
};
console.log('IB Tour Manager: Data variable created, stops count:', <?php echo $js_var_name; ?>.stops ? <?php echo $js_var_name; ?>.stops.length : 0);
</script>
<div class="ibl-tour-manager-frontend" data-view-type="<?php echo esc_attr($view_type); ?>" data-tour-id="<?php echo esc_attr($tour_id); ?>" data-tour-data="<?php echo esc_attr($js_var_name); ?>">
    <div class="ibl-tour-manager-container">
        <div class="ibl-tour-manager-header">
            <?php if ($tour): ?>
                <h3><?php echo esc_html($tour['tour_name']); ?></h3>
                <?php if (!empty($tour['description'])): ?>
                    <p class="ibl-tour-manager-description"><?php echo nl2br(esc_html($tour['description'])); ?></p>
                <?php endif; ?>
            <?php else: ?>
                <h3><?php _e('Tour Schedule', 'ibl-tour-manager'); ?></h3>
            <?php endif; ?>
        </div>
        <div class="ibl-tour-manager-map-container" style="<?php echo $map_container_style; ?>">
            <div class="ibl-tour-manager-map" style="width: 100%; height: 100%;"></div>
        </div>
        <div class="ibl-tour-manager-schedule">
            <div id="tour-schedule-list-<?php echo esc_attr($instance_id); ?>" class="tour-schedule-list">
                <!-- Schedule items will be populated by JavaScript -->
            </div>
            <div class="ibl-tour-manager-gas-estimate" aria-live="polite"></div>
        </div>
    </div>
    <p class="ibl-tour-manager-credit">
        <?php echo esc_html__('Built By:', 'indie-backline-tour-manager'); ?>
        <a href="<?php echo esc_url('https://indiebackline.com/tour-manager'); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Indie Backline Tour Manager', 'indie-backline-tour-manager'); ?></a>
    </p>
</div>
