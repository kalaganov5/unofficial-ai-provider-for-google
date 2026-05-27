<?php

declare(strict_types=1);

namespace WordPress\GoogleAiProvider\Settings;

/**
 * Plugin settings for AI Provider for Google.
 *
 * @since 1.2.0
 */
class PluginSettings
{
    public const OPTION_API_BASE_DOMAIN = 'aipfg_api_base_domain';
    public const DEFAULT_API_BASE_DOMAIN = 'https://generativelanguage.googleapis.com';

    /**
     * Registers WordPress admin hooks.
     *
     * @since 1.2.0
     *
     * @return void
     */
    public static function init(): void
    {
        if (!function_exists('add_action')) {
            return;
        }

        add_action('admin_menu', [self::class, 'registerSettingsPage']);
        add_action('admin_init', [self::class, 'registerSettings']);
    }

    /**
     * Adds plugin settings page.
     *
     * @since 1.2.0
     *
     * @return void
     */
    public static function registerSettingsPage(): void
    {
        add_options_page(
            __('AI Provider for Google', 'ai-provider-for-google'),
            __('AI Provider for Google', 'ai-provider-for-google'),
            'manage_options',
            'ai-provider-for-google',
            [self::class, 'renderSettingsPage']
        );
    }

    /**
     * Registers plugin settings and fields.
     *
     * @since 1.2.0
     *
     * @return void
     */
    public static function registerSettings(): void
    {
        register_setting(
            'aipfg_settings',
            self::OPTION_API_BASE_DOMAIN,
            [
                'type'              => 'string',
                'sanitize_callback' => [self::class, 'sanitizeApiBaseDomain'],
                'default'           => self::DEFAULT_API_BASE_DOMAIN,
            ]
        );

        add_settings_section(
            'aipfg_connection',
            __('Connection', 'ai-provider-for-google'),
            '__return_false',
            'ai-provider-for-google'
        );

        add_settings_field(
            self::OPTION_API_BASE_DOMAIN,
            __('API Base Domain', 'ai-provider-for-google'),
            [self::class, 'renderApiBaseDomainField'],
            'ai-provider-for-google',
            'aipfg_connection'
        );
    }

    /**
     * Sanitizes configured API base domain.
     *
     * Only scheme + host are allowed, no path/query/fragment.
     *
     * @since 1.2.0
     *
     * @param mixed $value Raw value.
     * @return string
     */
    public static function sanitizeApiBaseDomain($value): string
    {
        if (!is_string($value)) {
            return self::DEFAULT_API_BASE_DOMAIN;
        }

        $value = trim($value);
        if ($value === '') {
            return self::DEFAULT_API_BASE_DOMAIN;
        }

        $url = esc_url_raw($value, ['http', 'https']);
        if ($url === '') {
            return self::DEFAULT_API_BASE_DOMAIN;
        }

        $parts = wp_parse_url($url);
        if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            return self::DEFAULT_API_BASE_DOMAIN;
        }

        if (!in_array($parts['scheme'], ['http', 'https'], true)) {
            return self::DEFAULT_API_BASE_DOMAIN;
        }

        if (!empty($parts['path']) || isset($parts['query']) || isset($parts['fragment']) || isset($parts['user']) || isset($parts['pass'])) {
            return self::DEFAULT_API_BASE_DOMAIN;
        }

        $sanitized = $parts['scheme'] . '://' . $parts['host'];
        if (isset($parts['port']) && is_numeric($parts['port'])) {
            $sanitized .= ':' . (int) $parts['port'];
        }

        return untrailingslashit($sanitized);
    }

    /**
     * Renders API base domain field.
     *
     * @since 1.2.0
     *
     * @return void
     */
    public static function renderApiBaseDomainField(): void
    {
        $value = get_option(self::OPTION_API_BASE_DOMAIN, self::DEFAULT_API_BASE_DOMAIN);
        ?>
        <input
            type="url"
            class="regular-text code"
            name="<?php echo esc_attr(self::OPTION_API_BASE_DOMAIN); ?>"
            value="<?php echo esc_attr((string) $value); ?>"
            placeholder="<?php echo esc_attr(self::DEFAULT_API_BASE_DOMAIN); ?>"
        />
        <p class="description">
            <?php esc_html_e('Enter only the API domain, e.g. https://proxy.example.com. The /v1beta path is added automatically.', 'ai-provider-for-google'); ?>
        </p>
        <?php
    }

    /**
     * Renders settings page.
     *
     * @since 1.2.0
     *
     * @return void
     */
    public static function renderSettingsPage(): void
    {
        if (!current_user_can('manage_options')) {
            return;
        }
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('AI Provider for Google', 'ai-provider-for-google'); ?></h1>
            <form action="options.php" method="post">
                <?php
                settings_fields('aipfg_settings');
                do_settings_sections('ai-provider-for-google');
                submit_button();
                ?>
            </form>
        </div>
        <?php
    }
}
