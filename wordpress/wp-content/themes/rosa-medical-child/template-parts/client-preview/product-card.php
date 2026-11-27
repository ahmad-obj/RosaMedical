<?php
if (! defined('ABSPATH')) { exit; }
$locale = (string) ($args['locale'] ?? rosa_preview_locale());
$product = $args['product'] ?? null;
$family = $args['family'] ?? null;
$mediaSlot = (string) ($args['media_slot'] ?? 'catalogue-product');
$placeholder = ! empty($args['placeholder']);
$detailLabel = rosa_preview_content('site', 'view_details', $locale, $locale === 'ar' ? 'تفاصيل المنتج' : 'View details');

if ($product instanceof WC_Product) {
    $imageId = $product->get_image_id();
    $name = rosa_preview_normalize_brand_copy($product->get_name(), $locale);
    $url = function_exists('rosa_preview_product_url')
        ? rosa_preview_product_url($product->get_id(), $locale)
        : get_permalink($product->get_id());
    $terms = wc_get_product_terms($product->get_id(), 'product_cat', ['fields' => 'names']);
    $termObjs = wc_get_product_terms($product->get_id(), 'product_cat');
    $familySlug = ! empty($termObjs) && ! is_wp_error($termObjs) ? $termObjs[0]->slug : '';
    $fallbackInstrument = rosa_preview_content('site', 'medical_instrument', $locale, $locale === 'ar' ? 'أداة طبية' : 'Medical instrument');
    $familyLabel = $terms ? rosa_preview_family_label((string) $terms[0], $locale) : $fallbackInstrument;
    if ($locale === 'ar' && $familySlug === 'chisels') {
        $familyLabel = 'الأزاميل والمباضع';
    }

    $sku = rosa_preview_product_reference($product);
    $isVariable = $product->is_type('variable');
    $descriptionSource = $product->get_short_description() ?: $product->get_description();
    $description = rosa_preview_normalize_brand_copy(wp_trim_words(wp_strip_all_tags((string) $descriptionSource), 24, '…'), $locale);
    $imageUrl = $imageId > 0 ? (string) (wp_get_attachment_image_url($imageId, 'medium_large') ?: '') : '';
    $variationOptions = [];
    if ($isVariable) {
        $children = $product->get_children();
        foreach ($children as $childId) {
            $variation = wc_get_product($childId);
            if (! $variation instanceof WC_Product_Variation || $variation->get_status() !== 'publish') {
                continue;
            }
            $variationSku = trim((string) $variation->get_sku());
            if ($variationSku === '') {
                continue;
            }
            $parts = [];
            foreach ($variation->get_attributes() as $taxonomy => $value) {
                $value = (string) $value;
                if ($value === '') {
                    continue;
                }
                $label = function_exists('wc_attribute_label')
                    ? wc_attribute_label((string) $taxonomy, $product)
                    : ucwords(str_replace(['pa_', '-', '_'], ['', ' ', ' '], (string) $taxonomy));
                $display = $value;
                if (taxonomy_exists((string) $taxonomy)) {
                    $term = get_term_by('slug', $value, (string) $taxonomy);
                    if ($term instanceof WP_Term) {
                        $display = $term->name;
                    }
                }
                $parts[] = trim((string) $label) . ': ' . $display;
            }
            $label = $parts !== [] ? implode(' · ', $parts) : $variationSku;
            $variationOptions[] = [
                'id' => (int) $variation->get_id(),
                'sku' => $variationSku,
                'label' => $label,
                'imageUrl' => (string) (wp_get_attachment_image_url(
                    $variation->get_image_id() > 0 ? $variation->get_image_id() : $imageId,
                    'medium_large'
                ) ?: ''),
            ];
            if ($sku === '') {
                $sku = $variationSku;
            }
        }
    }
    if ($sku === '') {
        $sku = 'ROSA-' . $product->get_id();
    }
    ?>
    <article class="rosa-preview-product" data-product-id="<?php echo esc_attr((string) $product->get_id()); ?>" data-product-type="<?php echo esc_attr($isVariable ? 'variable' : 'simple'); ?>" data-family="<?php echo esc_attr($familySlug); ?>">
      <a class="rosa-preview-product__media" href="<?php echo esc_url($url); ?>"><?php if (! $placeholder && $imageId > 0) { echo wp_get_attachment_image($imageId, 'medium_large', false, ['alt' => $name, 'loading' => 'lazy']); } else { get_template_part('template-parts/client-preview/media-slot', null, ['slot' => $mediaSlot, 'label' => $name]); } ?><?php if ($imageId > 0 && get_post_meta($imageId, '_rosa_catalogue_reference_image', true)) : ?><span class="rosa-preview-product__image-note"><?php echo esc_html($locale === 'ar' ? 'صورة توضيحية' : 'Reference image'); ?></span><?php endif; ?></a>
      <div class="rosa-preview-product__body">
        <div class="rosa-preview-product__meta-top">
          <span class="rosa-preview-product__family"><?php echo esc_html($familyLabel); ?></span>
          <span class="rosa-preview-product__sku">REF: <?php echo esc_html($sku); ?></span>
        </div>
        <h3 class="rosa-preview-product__title"><a href="<?php echo esc_url($url); ?>"><?php echo esc_html($name); ?></a></h3>
        <p class="rosa-preview-product__price"><?php echo esc_html(rosa_preview_price_label($locale)); ?></p>
        <div class="rosa-preview-product__quote-bar">
          <button type="button" class="rosa-preview-button rosa-preview-button--accent rosa-card-quote-btn" data-rosa-quick-add
            data-product-id="<?php echo esc_attr((string) $product->get_id()); ?>"
            data-product-type="<?php echo esc_attr($isVariable ? 'variable' : 'simple'); ?>"
            data-sku="<?php echo esc_attr($sku); ?>"
            data-product-name="<?php echo esc_attr($name); ?>"
            data-product-description="<?php echo esc_attr($description); ?>"
            data-product-image="<?php echo esc_attr($imageUrl); ?>">
            <span class="rosa-card-quote-btn__icon" aria-hidden="true">+</span>
            <span class="rosa-card-quote-btn__text"><?php echo esc_html($locale === 'ar' ? 'أضف إلى طلب عرض السعر' : 'Add to Quote'); ?></span>
          </button>
          <?php if ($isVariable && $variationOptions !== []) : ?>
            <template data-rosa-quick-configurations>
              <?php foreach ($variationOptions as $option) : ?>
                <option value="<?php echo esc_attr((string) $option['id']); ?>" data-variation-id="<?php echo esc_attr((string) $option['id']); ?>" data-sku="<?php echo esc_attr($option['sku']); ?>" data-configuration-label="<?php echo esc_attr($option['label']); ?>" data-image-url="<?php echo esc_url($option['imageUrl']); ?>"><?php echo esc_html($option['label'] . ' — ' . $option['sku']); ?></option>
              <?php endforeach; ?>
            </template>
          <?php endif; ?>
        </div>
      </div>
    </article>
    <?php return;
}

if (is_array($family)) {
    $label = rosa_preview_family_label((string) ($family['label'] ?? ''), $locale);
    $url = (string) ($family['url'] ?? home_url('/shop/'));
    $familyType = rosa_preview_content('site', 'catalogue_family', $locale, $locale === 'ar' ? 'فئة كتالوج' : 'Catalogue family');
    $browseFamily = rosa_preview_content('site', 'browse_family', $locale, $locale === 'ar' ? 'تصفح الفئة' : 'Browse family');
    ?>
    <article class="rosa-preview-product rosa-preview-product--family">
      <a class="rosa-preview-product__media" href="<?php echo esc_url($url); ?>"><?php get_template_part('template-parts/client-preview/media-slot', null, ['slot' => $mediaSlot, 'label' => $label]); ?></a>
      <div class="rosa-preview-product__body">
        <p class="rosa-preview-product__family"><?php echo esc_html($familyType); ?></p>
        <h3><a href="<?php echo esc_url($url); ?>"><?php echo esc_html($label); ?></a></h3>
        <p class="rosa-preview-product__price"><?php echo esc_html(rosa_preview_price_label($locale)); ?></p>
        <a class="rosa-preview-product__action" href="<?php echo esc_url($url); ?>"><?php echo esc_html($browseFamily); ?></a>
      </div>
    </article>
<?php }
