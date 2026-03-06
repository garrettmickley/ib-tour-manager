<?php
/**
 * Logging helper for IB Tour Manager
 */

if (!defined('ABSPATH')) {
    exit;
}

class IBL_Tour_Manager_Logger {
    /**
     * Check if verbose logging is enabled.
     */
    public static function is_enabled() {
        return (bool) IBL_Tour_Manager_Settings::get_option('ibl_tour_manager_verbose_logging');
    }

    /**
     * Log a message when verbose logging is enabled.
     */
    public static function log($message) {
        if (!self::is_enabled()) {
            return;
        }

        $message = is_string($message) ? $message : wp_json_encode($message);
        if ($message === false) {
            return;
        }

        error_log('[IB Tour Manager] ' . $message);
    }
}
