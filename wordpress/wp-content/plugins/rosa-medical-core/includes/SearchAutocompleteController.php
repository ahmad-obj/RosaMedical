<?php

namespace RosaMedical\Core\Catalogue;

if (! defined('ABSPATH')) {
    exit;
}

class SearchAutocompleteController
{
    public static function init(): void
    {
        add_action('rest_api_init', [self::class, 'registerRoutes']);
    }

    public static function registerRoutes(): void
    {
        register_rest_route('rosa/v1', '/search', [
            'methods' => 'GET',
            'callback' => [self::class, 'handleSearch'],
            'permission_callback' => '__return_true',
            'args' => [
                'q' => [
                    'required' => true,
                    'type' => 'string',
                    'sanitize_callback' => 'sanitize_text_field',
                ],
                'lang' => [
                    'required' => false,
                    'type' => 'string',
                    'default' => 'en',
                    'sanitize_callback' => 'sanitize_text_field',
                ],
            ],
        ]);
    }

    /**
     * @param \WP_REST_Request $request
     * @return \WP_REST_Response
     */
    public static function handleSearch(\WP_REST_Request $request): \WP_REST_Response
    {
        $query = trim((string) $request->get_param('q'));
        $locale = (string) $request->get_param('lang') === 'ar' ? 'ar' : 'en';

        if (mb_strlen($query) < 2) {
            return new \WP_REST_Response([], 200);
        }

        $args = [
            'post_type' => 'product',
            'post_status' => 'publish',
            'posts_per_page' => 12,
            's' => $query,
        ];

        // Search both Woo's unique internal SKU and Rosa's public catalogue
        // reference. The latter deliberately supports source-backed duplicate
        // references across distinct instruments.
        $skuQuery = new \WP_Query([
            'post_type' => 'product',
            'post_status' => 'publish',
            'posts_per_page' => 12,
            'meta_query' => [
                'relation' => 'OR',
                [
                    'key' => '_sku',
                    'value' => $query,
                    'compare' => 'LIKE',
                ],
                [
                    'key' => '_rosa_primary_code',
                    'value' => $query,
                    'compare' => 'LIKE',
                ],
            ],
        ]);

        // A procurement user may know a variation SKU rather than the parent
        // product reference. Search variation metadata and return its parent
        // product once, so the result still routes to the canonical detail
        // page without publishing duplicate variation cards.
        $variationSkuQuery = new \WP_Query([
            'post_type' => 'product_variation',
            'post_status' => 'publish',
            'posts_per_page' => 12,
            'meta_query' => [
                [
                    'key' => '_sku',
                    'value' => $query,
                    'compare' => 'LIKE',
                ],
            ],
            'fields' => 'ids',
        ]);

        // Family/category terms are part of the public catalogue vocabulary,
        // so a search for "knives" or "scissors" should discover the family
        // even when those words are not repeated in every product title.
        $familyTermIds = get_terms([
            'taxonomy' => 'product_cat',
            'hide_empty' => true,
            'search' => $query,
            'fields' => 'ids',
            'number' => 12,
        ]);
        $categoryQuery = [];
        if (! is_wp_error($familyTermIds) && ! empty($familyTermIds)) {
            $categoryQuery = new \WP_Query([
                'post_type' => 'product',
                'post_status' => 'publish',
                'posts_per_page' => 12,
                'tax_query' => [[
                    'taxonomy' => 'product_cat',
                    'field' => 'term_id',
                    'terms' => array_map('intval', $familyTermIds),
                ]],
            ]);
        }

        $textQuery = new \WP_Query($args);
        $variationParentIds = [];
        $exactVariationSkuByParent = [];
        foreach ((array) $variationSkuQuery->posts as $variationId) {
            $parentId = (int) wp_get_post_parent_id((int) $variationId);
            if ($parentId > 0) {
                $variationParentIds[] = $parentId;
                $variationSku = trim((string) get_post_meta((int) $variationId, '_sku', true));
                if ($variationSku !== '' && strcasecmp($variationSku, $query) === 0) {
                    $exactVariationSkuByParent[$parentId] = $variationSku;
                }
            }
        }
        $postIds = array_unique(array_merge(
            $variationParentIds,
            wp_list_pluck($textQuery->posts, 'ID'),
            wp_list_pluck($skuQuery->posts, 'ID'),
            is_array($categoryQuery) ? [] : wp_list_pluck($categoryQuery->posts, 'ID')
        ));
        $postIds = array_slice($postIds, 0, 6);

        $results = [];
        foreach ($postIds as $postId) {
            $product = wc_get_product($postId);
            if (! $product instanceof \WC_Product) {
                continue;
            }

            $terms = wc_get_product_terms($product->get_id(), 'product_cat', ['fields' => 'names']);
            $family = ! empty($terms) ? (string) $terms[0] : '';
            if (function_exists('rosa_preview_family_label')) {
                $family = rosa_preview_family_label($family, $locale);
            }

            $imageId = (int) $product->get_image_id();
            $thumbnail = $imageId > 0 ? (wp_get_attachment_image_url($imageId, 'medium') ?: '') : '';

            $url = function_exists('rosa_preview_product_url')
                ? rosa_preview_product_url($product->get_id(), $locale)
                : get_permalink($product->get_id());
            $matchedSku = (string) ($exactVariationSkuByParent[$product->get_id()] ?? '');
            if ($matchedSku !== '') {
                $url = add_query_arg('rosa_sku', $matchedSku, $url);
            }

            $sku = trim((string) get_post_meta($product->get_id(), '_rosa_primary_code', true));
            if ($sku === '') {
                $sku = (string) $product->get_sku();
            }
            if ($sku === '') {
                $sku = 'ROSA-' . $product->get_id();
            }

            $results[] = [
                'id' => $product->get_id(),
                'name' => function_exists('rosa_preview_normalize_brand_copy')
                    ? rosa_preview_normalize_brand_copy($product->get_name(), $locale)
                    : $product->get_name(),
                'slug' => $product->get_slug(),
                'sku' => $sku,
                'matchedSku' => $matchedSku,
                'family' => $family,
                'thumbnail' => $thumbnail,
                'url' => $url,
            ];
        }

        return new \WP_REST_Response($results, 200);
    }
}
