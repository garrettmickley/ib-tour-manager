<?php
/**
 * Feature definitions for IB Tour Manager (Indie Backline Tour Manager)
 *
 * Central list of feature slugs and their tiers (free vs premium).
 * Use is_feature_available() to gate premium UI or logic.
 */

if (!defined('ABSPATH')) {
    exit;
}

class IBL_Tour_Manager_Features {

    const TIER_FREE = 'free';
    const TIER_PREMIUM = 'premium';

    /**
     * Feature definitions: slug => tier
     *
     * @var array<string, string>
     */
    private static $features = array(
        'tours'            => self::TIER_FREE,
        'band_view'        => self::TIER_FREE,
        'fan_view'         => self::TIER_FREE,
        'setlists'         => self::TIER_FREE,
        'gas_calculator'   => self::TIER_FREE,
        'hub_sync'         => self::TIER_PREMIUM,
        'advanced_reports' => self::TIER_PREMIUM,
    );

    /**
     * Check if a feature is available (free features always; premium when licensed).
     *
     * @param string $slug Feature slug.
     * @return bool True if the feature is available.
     */
    public static function is_feature_available($slug) {
        if (!isset(self::$features[$slug])) {
            return false;
        }
        $tier = self::$features[$slug];
        if (self::TIER_FREE === $tier) {
            return true;
        }
        if (self::TIER_PREMIUM === $tier) {
            return IBL_Tour_Manager_License::is_premium();
        }
        return false;
    }

    /**
     * Get all free feature slugs.
     *
     * @return array<int, string>
     */
    public static function get_free_features() {
        return array_keys(array_filter(self::$features, function ($tier) {
            return self::TIER_FREE === $tier;
        }));
    }

    /**
     * Get all premium feature slugs.
     *
     * @return array<int, string>
     */
    public static function get_premium_features() {
        return array_keys(array_filter(self::$features, function ($tier) {
            return self::TIER_PREMIUM === $tier;
        }));
    }

    /**
     * Get tier for a feature slug.
     *
     * @param string $slug Feature slug.
     * @return string|null Tier constant or null if unknown.
     */
    public static function get_feature_tier($slug) {
        return isset(self::$features[$slug]) ? self::$features[$slug] : null;
    }
}
