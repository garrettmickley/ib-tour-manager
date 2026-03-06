<?php
/**
 * Settings registry for IB Tour Manager (Indie Backline Tour Manager)
 *
 * Centralized definition of all plugin options (free and premium).
 * Single source of truth for settings; easy to add or change.
 */

if (!defined('ABSPATH')) {
    exit;
}

class IBL_Tour_Manager_Settings {

    const TIER_FREE = 'free';
    const TIER_PREMIUM = 'premium';

    const SANITIZE_API_KEY = 'api_key';
    const SANITIZE_GAS_PRICE = 'gas_price';
    const SANITIZE_MPG = 'mpg';
    const SANITIZE_CHECKBOX = 'checkbox';

    /**
     * Settings group name for register_setting.
     */
    const SETTINGS_GROUP = 'ibl_tour_manager_settings';

    /**
     * Setting definitions: key => array{default, sanitize, tier, label?, description?}
     *
     * @var array<string, array>
     */
    private static $definitions = array(
        'ibl_tour_manager_google_maps_api_key' => array(
            'default'     => '',
            'sanitize'    => self::SANITIZE_API_KEY,
            'tier'        => self::TIER_FREE,
            'label'       => 'Google Maps API Key',
            'description' => '',
        ),
        'ibl_tour_manager_eia_api_key' => array(
            'default'     => '',
            'sanitize'    => self::SANITIZE_API_KEY,
            'tier'        => self::TIER_FREE,
            'label'       => 'EIA API Key',
            'description' => '',
        ),
        'ibl_tour_manager_gas_price' => array(
            'default'     => '',
            'sanitize'    => self::SANITIZE_GAS_PRICE,
            'tier'        => self::TIER_FREE,
            'label'       => 'Price per gallon ($)',
            'description' => '',
        ),
        'ibl_tour_manager_mpg' => array(
            'default'     => '',
            'sanitize'    => self::SANITIZE_MPG,
            'tier'        => self::TIER_FREE,
            'label'       => 'Vehicle MPG',
            'description' => '',
        ),
        'ibl_tour_manager_verbose_logging' => array(
            'default'     => 0,
            'sanitize'    => self::SANITIZE_CHECKBOX,
            'tier'        => self::TIER_FREE,
            'label'       => 'Verbose logging',
            'description' => '',
        ),
    );

    /**
     * Get a setting value with default.
     *
     * @param string $key Option key.
     * @return mixed
     */
    public static function get_option($key) {
        $def = self::get_definition($key);
        $default = $def ? $def['default'] : '';
        return get_option($key, $default);
    }

    /**
     * Get definition for a setting key.
     *
     * @param string $key Option key.
     * @return array|null
     */
    public static function get_definition($key) {
        return isset(self::$definitions[$key]) ? self::$definitions[$key] : null;
    }

    /**
     * Get all setting definitions, optionally filtered by tier and license.
     *
     * @param string|null $tier Optional. 'free' or 'premium' to filter.
     * @param bool        $include_premium Whether to include premium settings (when tier is null).
     * @return array<string, array>
     */
    public static function get_all_settings_definitions($tier = null, $include_premium = null) {
        if (null === $include_premium) {
            $include_premium = IBL_Tour_Manager_License::is_premium();
        }
        $out = array();
        foreach (self::$definitions as $key => $def) {
            if (null !== $tier && $def['tier'] !== $tier) {
                continue;
            }
            if (self::TIER_PREMIUM === $def['tier'] && !$include_premium) {
                continue;
            }
            $out[$key] = $def;
        }
        return $out;
    }

    /**
     * Get free setting definitions.
     *
     * @return array<string, array>
     */
    public static function get_free_settings() {
        return self::get_all_settings_definitions(self::TIER_FREE);
    }

    /**
     * Get premium setting definitions (only when licensed).
     *
     * @return array<string, array>
     */
    public static function get_premium_settings() {
        return self::get_all_settings_definitions(self::TIER_PREMIUM, true);
    }

    /**
     * Register all applicable settings with WordPress.
     * Premium settings are only registered when licensed.
     */
    public static function register_settings() {
        $definitions = self::get_all_settings_definitions();
        foreach ($definitions as $key => $def) {
            $callback = self::get_sanitize_callback_for_key($key);
            register_setting(self::SETTINGS_GROUP, $key, array(
                'sanitize_callback' => $callback,
            ));
        }
    }

    /**
     * Get a sanitize callback for a given option key.
     * Returns a closure that binds the key for WordPress's sanitize_callback.
     *
     * @param string $key Option key.
     * @return callable
     */
    public static function get_sanitize_callback_for_key($key) {
        return function ($value) use ($key) {
            $def = self::get_definition($key);
            if (!$def) {
                return $value;
            }
            switch ($def['sanitize']) {
                case self::SANITIZE_API_KEY:
                    return self::sanitize_api_key($value);
                case self::SANITIZE_GAS_PRICE:
                    return self::sanitize_gas_price($value);
                case self::SANITIZE_MPG:
                    return self::sanitize_mpg($value);
                case self::SANITIZE_CHECKBOX:
                    return self::sanitize_checkbox($value);
                default:
                    return sanitize_text_field($value);
            }
        };
    }

    /**
     * Sanitize API key.
     *
     * @param mixed $value
     * @return string
     */
    public static function sanitize_api_key($value) {
        $value = is_string($value) ? wp_unslash($value) : $value;
        return sanitize_text_field($value);
    }

    /**
     * Sanitize gas price.
     *
     * @param mixed $value
     * @return string|float
     */
    public static function sanitize_gas_price($value) {
        $value = is_string($value) ? wp_unslash($value) : $value;
        if ($value === '' || $value === null) {
            return '';
        }
        $value = is_numeric($value) ? (float) $value : null;
        return ($value !== null && $value >= 0) ? $value : '';
    }

    /**
     * Sanitize MPG.
     *
     * @param mixed $value
     * @return string|float
     */
    public static function sanitize_mpg($value) {
        $value = is_string($value) ? wp_unslash($value) : $value;
        if ($value === '' || $value === null) {
            return '';
        }
        $value = is_numeric($value) ? (float) $value : null;
        return ($value !== null && $value > 0) ? $value : '';
    }

    /**
     * Sanitize checkbox.
     *
     * @param mixed $value
     * @return int
     */
    public static function sanitize_checkbox($value) {
        return $value ? 1 : 0;
    }
}
