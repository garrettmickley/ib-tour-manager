<?php
/**
 * Premium Extension check for IB Tour Manager (Indie Backline Tour Manager)
 *
 * Premium = Premium Extension plugin is installed and active.
 * No license server; detection is via constant IBL_TOUR_MANAGER_PREMIUM_VERSION.
 */

if (!defined('ABSPATH')) {
    exit;
}

class IBL_Tour_Manager_License {

    /**
     * Check if the Premium Extension plugin is active.
     * We do not cache this result so that it remains correct regardless of
     * plugin load order (core may load before premium; caching would freeze false).
     *
     * @return bool True if Premium Extension is active, false otherwise.
     */
    public static function is_premium() {
        return defined('IBL_TOUR_MANAGER_PREMIUM_VERSION');
    }

    /**
     * Get status for display or debugging.
     *
     * @return array{status: string, message: string} Status and human-readable message.
     */
    public static function get_license_status() {
        if (self::is_premium()) {
            return array(
                'status' => 'active',
                'message' => __('Premium Extension is active.', 'indie-backline-tour-manager'),
            );
        }
        return array(
            'status' => 'inactive',
            'message' => __('Free version.', 'indie-backline-tour-manager'),
        );
    }
}
