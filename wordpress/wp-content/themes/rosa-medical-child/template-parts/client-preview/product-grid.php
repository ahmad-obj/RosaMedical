<?php
if (! defined('ABSPATH')) { exit; }
$locale = (string) ($args['locale'] ?? rosa_preview_locale()); $title = (string) ($args['title'] ?? ''); $limit = max(1, (int) ($args['limit'] ?? 4)); $context = (string) ($args['context'] ?? 'latest');
$featuredFamilySlugs = ['knives', 'scissors', 'punches', 'chisels', 'cutters'];
$featuredReferences = ['punches' => '38-5102'];
$products = [];

if ($context === 'featured') {
    // Keep the homepage showcase balanced: each card represents a different
    // catalogue family, regardless of which family was imported most recently.
    foreach ($featuredFamilySlugs as $familySlug) {
        if (count($products) >= $limit) {
            break;
        }

        $familyQueryArgs = [
            'post_type' => 'product',
            'post_status' => 'publish',
            'posts_per_page' => 1,
            'orderby' => ['menu_order' => 'ASC', 'title' => 'ASC'],
            'no_found_rows' => true,
            'tax_query' => [[
                'taxonomy' => 'product_cat',
                'field' => 'slug',
                'terms' => $familySlug,
            ]],
        ];

        if (isset($featuredReferences[$familySlug])) {
            $familyQueryArgs['meta_query'] = [[
                'key' => '_sku',
                'value' => $featuredReferences[$familySlug],
                'compare' => '=',
            ]];
        }

        $familyQuery = new WP_Query($familyQueryArgs);
        if (! $familyQuery->have_posts() && isset($featuredReferences[$familySlug])) {
            unset($familyQueryArgs['meta_query']);
            $familyQuery = new WP_Query($familyQueryArgs);
        }

        if ($familyQuery->have_posts()) {
            $familyQuery->the_post();
            $product = wc_get_product(get_the_ID());
            if ($product instanceof WC_Product) {
                $products[] = $product;
            }
        }
        wp_reset_postdata();
    }
} else {
    $query = new WP_Query([
        'post_type' => 'product',
        'post_status' => 'publish',
        'posts_per_page' => $limit,
        'orderby' => 'date',
        'order' => 'DESC',
    ]);

    while ($query->have_posts()) {
        $query->the_post();
        $product = wc_get_product(get_the_ID());
        if ($product instanceof WC_Product) {
            $products[] = $product;
        }
    }
    wp_reset_postdata();
}

$rendered = 0;
$families = ['Knives','Scissors','Punches','Chisels','Cutters'];
?>
<div class="rosa-preview-section-heading"><div><p class="rosa-preview-eyebrow"><?php echo esc_html($locale === 'ar' ? 'كتالوج روسا' : 'Rosa catalogue'); ?></p><h2><?php echo esc_html($title); ?></h2></div><a href="<?php echo esc_url(home_url($locale === 'ar' ? '/ar/shop/' : '/shop/')); ?>"><?php echo esc_html($locale === 'ar' ? 'عرض الكل' : 'View all products'); ?></a></div><div class="rosa-preview-products rosa-preview-products--<?php echo esc_attr($context); ?>"><?php foreach ($products as $product) { get_template_part('template-parts/client-preview/product-card', null, ['product'=>$product,'locale'=>$locale,'media_slot'=>'home-'.$context.'-'.str_pad((string) ($rendered + 1), 2, '0', STR_PAD_LEFT)]); $rendered++; } ?><?php for ($i=$rendered; $i<$limit; $i++) : $family=$families[$i % count($families)]; get_template_part('template-parts/client-preview/product-card', null, ['family'=>['label'=>$family,'url'=>home_url($locale === 'ar' ? '/ar/shop/' : '/shop/')],'locale'=>$locale,'media_slot'=>'home-'.$context.'-'.str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT),'placeholder'=>true]); endfor; ?></div>
