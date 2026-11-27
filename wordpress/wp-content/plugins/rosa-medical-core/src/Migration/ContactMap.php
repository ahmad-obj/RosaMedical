<?php

declare(strict_types=1);

namespace RosaMedical\Core\Migration;

use RosaMedical\Core\Elementor\ElementorSeedData;
use RosaMedical\Core\Settings\ContentSettings;

/**
 * Adds the owner-requested map widget to existing Contact Elementor pages.
 *
 * This is additive: existing page elements and settings are retained, while a
 * missing Rosa-owned map widget is appended once to each Contact document.
 */
final class ContactMap
{
    public const OPTION = 'rosa_contact_map_migration_version';
    public const VERSION = '2';

    public static function register(): void
    {
        add_action('init', [self::class, 'migrate'], 26);
    }

    public static function migrate(): void
    {
        if ((string) get_option(self::OPTION, '') === self::VERSION) {
            return;
        }

        foreach (self::contactPages() as $page) {
            $postId = (int) $page->ID;
            $locale = self::localeForPage($postId);
            self::appendToPage($postId, $locale);
            self::migrateSavedMapLabel($postId, $locale);
        }

        update_option(self::OPTION, self::VERSION, false);
    }

    /** @return list<object> */
    private static function contactPages(): array
    {
        $pages = get_posts([
            'post_type' => 'page',
            'post_status' => 'any',
            'numberposts' => -1,
            'meta_key' => '_wp_page_template',
            'meta_value' => 'page-templates/rosa-elementor-authoring.php',
        ]);

        return array_values(array_filter((array) $pages, static function (mixed $page): bool {
            if (! is_object($page) || ! isset($page->ID)) {
                return false;
            }
            $uri = trim((string) get_page_uri((int) $page->ID), '/');
            return $uri === 'contact' || $uri === 'ar/contact';
        }));
    }

    private static function appendToPage(int $postId, string $locale): void
    {
        $raw = (string) get_post_meta($postId, '_elementor_data', true);
        if ($raw === '') {
            return;
        }

        $elements = json_decode($raw, true);
        if (! is_array($elements) || self::containsWidget($elements, 'rosa-contact-map')) {
            return;
        }

        $widget = [
            'id' => ElementorSeedData::deterministicId('contact-' . $locale . '-03-rosa-contact-map'),
            'elType' => 'widget',
            'widgetType' => 'rosa-contact-map',
            'isInner' => false,
            'settings' => [
                'map_eyebrow' => ContentSettings::get('contact', 'map_eyebrow', $locale),
                'map_button' => ContentSettings::get('contact', 'map_button', $locale),
            ],
            'elements' => [],
        ];

        $changed = false;
        foreach ($elements as &$element) {
            if (! is_array($element) || (string) ($element['elType'] ?? '') !== 'container') {
                continue;
            }
            $children = is_array($element['elements'] ?? null) ? $element['elements'] : [];
            $children[] = $widget;
            $element['elements'] = $children;
            $changed = true;
            break;
        }
        unset($element);

        if (! $changed) {
            return;
        }

        $encoded = wp_json_encode($elements, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if (! is_string($encoded) || $encoded === '') {
            return;
        }

        update_post_meta($postId, '_elementor_data', function_exists('wp_slash') ? wp_slash($encoded) : $encoded);
        delete_post_meta($postId, '_elementor_element_cache');
        delete_post_meta($postId, '_elementor_css');
        clean_post_cache($postId);
    }

    private static function migrateSavedMapLabel(int $postId, string $locale): void
    {
        $raw = (string) get_post_meta($postId, '_elementor_data', true);
        if ($raw === '') {
            return;
        }

        $elements = json_decode($raw, true);
        if (! is_array($elements)) {
            return;
        }

        $legacyLabels = $locale === 'ar'
            ? ['البحث في الخرائط', 'فتح في OpenStreetMap']
            : ['Search on maps', 'Open in OpenStreetMap'];
        $replacement = ContentSettings::get('contact', 'map_button', $locale);
        $changed = false;
        $walk = static function (&$items) use (&$walk, $legacyLabels, $replacement, &$changed): void {
            if (! is_array($items)) {
                return;
            }
            foreach ($items as &$item) {
                if (! is_array($item)) {
                    continue;
                }
                if ((string) ($item['widgetType'] ?? '') === 'rosa-contact-map') {
                    $current = (string) ($item['settings']['map_button'] ?? '');
                    if (in_array($current, $legacyLabels, true)) {
                        $item['settings']['map_button'] = $replacement;
                        $changed = true;
                    }
                }
                $walk($item['elements']);
            }
            unset($item);
        };
        $walk($elements);

        if (! $changed) {
            return;
        }

        $encoded = wp_json_encode($elements, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if (! is_string($encoded) || $encoded === '') {
            return;
        }
        update_post_meta($postId, '_elementor_data', function_exists('wp_slash') ? wp_slash($encoded) : $encoded);
        delete_post_meta($postId, '_elementor_element_cache');
        delete_post_meta($postId, '_elementor_css');
        clean_post_cache($postId);
    }

    /** @param mixed $elements */
    private static function containsWidget(mixed $elements, string $widgetType): bool
    {
        if (! is_array($elements)) {
            return false;
        }
        foreach ($elements as $element) {
            if (! is_array($element)) {
                continue;
            }
            if ((string) ($element['widgetType'] ?? '') === $widgetType) {
                return true;
            }
            if (self::containsWidget($element['elements'] ?? [], $widgetType)) {
                return true;
            }
        }
        return false;
    }

    private static function localeForPage(int $postId): string
    {
        return (string) get_post_meta($postId, '_rosa_preview_locale', true) === 'ar' ? 'ar' : 'en';
    }
}
