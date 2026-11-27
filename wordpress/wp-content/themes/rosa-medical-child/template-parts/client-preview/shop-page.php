<?php
if (! defined('ABSPATH')) { exit; }

$sectionArgs = isset($args) && is_array($args) ? $args : [];
$locale = (string) ($sectionArgs['locale'] ?? rosa_preview_locale());
$locale = $locale === 'ar' ? 'ar' : 'en';
$c = static fn(string $key, string $en, string $ar): string => rosa_preview_content('shop', $key, $locale, $locale === 'ar' ? $ar : $en);

$search = is_string($_GET['s'] ?? null) ? sanitize_text_field(wp_unslash($_GET['s'])) : '';
$shopUrl = $locale === 'ar' ? home_url('/ar/shop/') : (get_post_type_archive_link('product') ?: home_url('/shop/'));

$heroTitle = $c('hero_title', 'Find Product', 'اعثر على المنتج');
if (($locale === 'en' && trim($heroTitle) === 'Shop') || ($locale === 'ar' && trim($heroTitle) === 'المنتجات')) {
    $heroTitle = $locale === 'ar' ? 'اعثر على المنتج' : 'Find Product';
}

// Retrieve dynamic families via FamilyService
$familyService = class_exists(\RosaMedical\Core\Catalogue\FamilyService::class)
    ? new \RosaMedical\Core\Catalogue\FamilyService()
    : null;

$allFamilies = $familyService ? $familyService->getFamilies(false, $locale) : [];

if (empty($allFamilies) && taxonomy_exists('product_cat')) {
    $terms = get_terms([
        'taxonomy' => 'product_cat',
        'hide_empty' => false,
        'exclude' => [get_option('default_product_cat', 0)],
    ]);
    if (! is_wp_error($terms) && is_array($terms)) {
        foreach ($terms as $term) {
            $allFamilies[] = (object) [
                'id' => (int) $term->term_id,
                'name' => (string) $term->name,
                'slug' => (string) $term->slug,
                'description' => (string) $term->description,
                'pdfUrl' => '',
                'coverUrl' => '',
                'productCount' => (int) $term->count,
            ];
        }
    }
}

// Query all published products
$queryArgs = [
    'post_type' => 'product',
    'post_status' => 'publish',
    'posts_per_page' => -1,
    'no_found_rows' => true,
    'orderby' => [
        'menu_order' => 'ASC',
        'title' => 'ASC',
    ],
];
if ($search !== '') {
    $referenceParents = [];
    if (preg_match('~\A(?=.*[0-9])[A-Za-z0-9+./ -]{2,60}\z~', $search)) {
        $referenceMatches = new WP_Query([
            'post_type' => ['product', 'product_variation'],
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'no_found_rows' => true,
            'meta_query' => [
                'relation' => 'OR',
                ['key' => '_sku', 'value' => $search],
                ['key' => '_rosa_primary_code', 'value' => $search],
            ],
        ]);
        foreach ($referenceMatches->posts as $match) {
            $referenceParents[] = (int) ($match->post_type === 'product_variation' ? $match->post_parent : $match->ID);
        }
    }
    if ($referenceParents !== []) {
        $queryArgs['post__in'] = array_unique($referenceParents);
    } else {
        $queryArgs['s'] = $search;
    }
}

$q = new WP_Query($queryArgs);
$allProducts = [];
$familyCounts = [];
$profileCounts = ['straight' => 0, 'curved' => 0, 'angled' => 0];
$gradeCounts = ['regular' => 0, 'tc' => 0, 'supercut' => 0];
$lengthCounts = ['small' => 0, 'medium' => 0, 'large' => 0, 'xlarge' => 0];

if ($q->have_posts()) {
    while ($q->have_posts()) {
        $q->the_post();
        $p = wc_get_product(get_the_ID());
        if (! $p instanceof WC_Product) {
            continue;
        }

        $pTitle = strtolower($p->get_name());
        $pDesc = strtolower($p->get_short_description() . ' ' . $p->get_description());

        // Use WooCommerce's explicit product attribute values first. Some source-backed
        // dimensions only exist on the product name/description, so those are a fallback
        // for length only; unknown profile/finish values stay unclassified.
        $productAttributeText = [];
        foreach ($p->get_attributes() as $attribute) {
            if (! $attribute instanceof WC_Product_Attribute) {
                continue;
            }

            $attributeValues = $attribute->get_options();
            if ($attribute->is_taxonomy()) {
                $termNames = wc_get_product_terms($p->get_id(), $attribute->get_name(), ['fields' => 'names']);
                if (! is_wp_error($termNames) && is_array($termNames)) {
                    $attributeValues = $termNames;
                }
            }

            $attributeText = array_map(
                static fn($value): string => is_scalar($value) ? (string) $value : '',
                $attributeValues
            );
            $productAttributeText[] = $attribute->get_name() . ' ' . wc_attribute_label($attribute->get_name(), $p) . ' ' . implode(' ', $attributeText);
        }
        $productAttributeText = implode(' ', $productAttributeText);

        // Extract family slug
        $pTerms = wc_get_product_terms($p->get_id(), 'product_cat');
        $pFamilySlug = (! empty($pTerms) && ! is_wp_error($pTerms)) ? $pTerms[0]->slug : 'other';
        $familyCounts[$pFamilySlug] = ($familyCounts[$pFamilySlug] ?? 0) + 1;

        // One product may offer more than one explicitly recorded profile or finish.
        // Serialize every supported value so a multi-configuration product can match
        // any accurate option without being duplicated in the product grid.
        $profileSource = $pTitle . ' ' . $productAttributeText;
        $profileRules = [
            'straight' => '/\bstraight\b|مستقيم(?:ة)?/iu',
            'curved' => '/\bcurved\b|\bcurvature\b|منحن(?:ي|ية|ٍ)?/iu',
            'angled' => '/\b(?:angled|angulated)\b|\bangle[d]?\s+profile\b|بزاوية|زاوي(?:ة)?/iu',
        ];
        $pProfiles = [];
        foreach ($profileRules as $profile => $pattern) {
            if (preg_match($pattern, $profileSource) === 1) {
                $pProfiles[] = $profile;
                $profileCounts[$profile]++;
            }
        }

        $finishSource = $pTitle . ' ' . $productAttributeText;
        $finishRules = [
            'regular' => '/\b(?:regular|standard)\b|عادي(?:ة)?/iu',
            'tc' => '/\b(?:tc|tungsten\s+carbide)\b|كربيد/iu',
            'supercut' => '/\bsuper[\s-]?cut\b|سوبر\s*كت/iu',
        ];
        $pGrades = [];
        foreach ($finishRules as $grade => $pattern) {
            if (preg_match($pattern, $finishSource) === 1) {
                $pGrades[] = $grade;
                $gradeCounts[$grade]++;
            }
        }

        $attributeLengthMatches = [];
        preg_match_all('/(\d+(?:\.\d+)?)\s*(?:cm|سم)/iu', $productAttributeText, $attributeLengthMatches);
        $lengthMatches = $attributeLengthMatches[1] ?? [];
        if ($lengthMatches === []) {
            preg_match_all('/(\d+(?:\.\d+)?)\s*(?:cm|سم)/iu', $pTitle . ' ' . $pDesc, $textLengthMatches);
            $lengthMatches = $textLengthMatches[1] ?? [];
        }

        $pLengths = [];
        foreach (array_unique(array_map('floatval', $lengthMatches)) as $lengthVal) {
            if ($lengthVal < 12.0) {
                $length = 'small';
            } elseif ($lengthVal <= 16.0) {
                $length = 'medium';
            } elseif ($lengthVal <= 20.0) {
                $length = 'large';
            } else {
                $length = 'xlarge';
            }
            if (! in_array($length, $pLengths, true)) {
                $pLengths[] = $length;
                $lengthCounts[$length]++;
            }
        }

        $allProducts[] = [
            'product' => $p,
            'family' => $pFamilySlug,
            'profile' => implode(',', $pProfiles),
            'grade' => implode(',', $pGrades),
            'length' => implode(',', $pLengths),
        ];
    }
    wp_reset_postdata();
}
?>
<?php
$shopHeroDesktop = trailingslashit(get_stylesheet_directory_uri()) . 'assets/media/home-hero/v1/home-hero-03-desktop.webp';
$shopHeroMobile = trailingslashit(get_stylesheet_directory_uri()) . 'assets/media/home-hero/v1/home-hero-03-mobile.webp';
$shopHeroEyebrow = $c('hero_eyebrow', 'ROSA', 'روسا');
?>
<section class="rosa-preview-shop-hero rosa-live-shop-hero" data-preview-shop-hero>
  <picture class="rosa-live-shop-hero__media" aria-hidden="true">
    <source media="(max-width: 40rem)" srcset="<?php echo esc_url($shopHeroMobile); ?>" type="image/webp">
    <img src="<?php echo esc_url($shopHeroDesktop); ?>" alt="" decoding="async" fetchpriority="high">
  </picture>
  <div class="rosa-preview-rail rosa-live-shop-hero__inner">
    <?php if (! rosa_preview_is_brand_label($shopHeroEyebrow, $locale)) : ?><p class="rosa-preview-eyebrow"><?php echo esc_html($shopHeroEyebrow); ?></p><?php endif; ?>
    <h1><?php echo esc_html($heroTitle); ?></h1>
    <p><?php echo esc_html($c('hero_body', 'Search Rosa instrument families and catalogue references.', 'ابحث في فئات أدوات روسا ومراجع الكتالوج.')); ?></p>
    <form class="rosa-live-shop-search rosa-preview-shop-search" role="search" method="get" action="<?php echo esc_url($shopUrl); ?>">
      <label class="screen-reader-text" for="rosa-live-shop-search"><?php echo esc_html($c('search_label', 'Search products', 'البحث في المنتجات')); ?></label>
      <input id="rosa-live-shop-search" name="s" type="search" value="<?php echo esc_attr($search); ?>" placeholder="<?php echo esc_attr($c('search_label', 'Search products', 'البحث في المنتجات')); ?>" autocomplete="off">
      <?php if ($locale === 'en') : ?><input type="hidden" name="post_type" value="product"><?php endif; ?>
      <button type="submit" class="rosa-preview-button rosa-preview-button--accent"><?php echo esc_html($c('search_button', 'Search', 'بحث')); ?></button>
    </form>
    <?php get_template_part('template-parts/client-preview/catalogue-downloads-popup', null, ['locale' => $locale]); ?>
  </div>
</section>

<!-- Amazon-Style 2-Column Catalogue Layout -->
<div class="rosa-shop-container rosa-preview-rail">

  <!-- Mobile Filter Toggle Button -->
  <button type="button" class="rosa-shop-filter-toggle" data-rosa-filter-toggle aria-expanded="false" aria-controls="rosa-shop-filters">
    <svg class="rosa-shop-filter-toggle__icon" aria-hidden="true" viewBox="0 0 24 24" focusable="false"><path d="M4 7h10m4 0h2M4 17h3m4 0h9M14 5a2 2 0 1 1 0 4 2 2 0 0 1 0-4ZM9 15a2 2 0 1 1 0 4 2 2 0 0 1 0-4Z"/></svg>
    <span><?php echo esc_html($locale === 'ar' ? 'تصفية وترتيب الأدوات' : 'Filter & Sort'); ?></span>
    <span class="rosa-filter-count-badge" data-rosa-active-count hidden>0</span>
  </button>

  <!-- Left Sidebar Filters -->
  <aside id="rosa-shop-filters" class="rosa-shop-sidebar" data-rosa-shop-sidebar aria-labelledby="rosa-shop-filters-title">
    <div class="rosa-shop-sidebar__header">
      <h3 id="rosa-shop-filters-title"><?php echo esc_html($locale === 'ar' ? 'تصفية الكتالوج' : 'Filter Catalogue'); ?></h3>
      <button type="button" class="rosa-shop-sidebar__close" data-rosa-filter-close aria-label="<?php echo esc_attr($locale === 'ar' ? 'إغلاق الفلاتر' : 'Close filters'); ?>">×</button>
    </div>

    <!-- Active Filter Chips -->
    <div class="rosa-active-filters" data-rosa-active-filters hidden>
      <div class="rosa-active-filters__header">
        <span><?php echo esc_html($locale === 'ar' ? 'الفلاتر النشطة' : 'Active Filters'); ?></span>
        <button type="button" class="rosa-clear-all-btn" data-rosa-clear-filters><?php echo esc_html($locale === 'ar' ? 'مسح الكل' : 'Clear All'); ?></button>
      </div>
      <div class="rosa-active-filters__chips" data-rosa-filter-chips></div>
    </div>

    <!-- Filter Group 1: Families -->
    <div class="rosa-filter-group" data-filter-group="family">
      <h4 class="rosa-filter-group__title"><?php echo esc_html($locale === 'ar' ? 'فئات الأدوات' : 'Instrument Family'); ?></h4>
      <div class="rosa-filter-group__options">
        <label class="rosa-filter-option">
          <input type="radio" name="filter_family" value="all" checked data-filter="family">
          <span class="rosa-filter-option__name"><?php echo esc_html($locale === 'ar' ? 'جميع الفئات' : 'All Families'); ?></span>
          <span class="rosa-filter-option__count">(<?php echo count($allProducts); ?>)</span>
        </label>
        <?php foreach ($allFamilies as $f) :
          $navLabel = $f instanceof \RosaMedical\Core\Catalogue\FamilyModel ? $f->getDisplayName($locale) : $f->name;
          $count = $familyCounts[$f->slug] ?? 0;
        ?>
          <label class="rosa-filter-option" data-family-option="<?php echo esc_attr($f->slug); ?>">
            <input type="radio" name="filter_family" value="<?php echo esc_attr($f->slug); ?>" data-filter="family">
            <span class="rosa-filter-option__name"><?php echo esc_html($navLabel); ?></span>
            <span class="rosa-filter-option__count" data-count-family="<?php echo esc_attr($f->slug); ?>">(<?php echo $count; ?>)</span>
          </label>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Filter Group 2: Profile / Curvature -->
    <div class="rosa-filter-group" data-filter-group="profile">
      <h4 class="rosa-filter-group__title"><?php echo esc_html($locale === 'ar' ? 'انحناء وشكل الشفرة' : 'Profile / Curvature'); ?></h4>
      <div class="rosa-filter-group__options">
        <label class="rosa-filter-option">
          <input type="checkbox" name="filter_profile" value="straight" data-filter="profile">
          <span class="rosa-filter-option__name"><?php echo esc_html($locale === 'ar' ? 'مستقيم (Straight)' : 'Straight'); ?></span>
          <span class="rosa-filter-option__count" data-count-profile="straight">(<?php echo $profileCounts['straight']; ?>)</span>
        </label>
        <label class="rosa-filter-option">
          <input type="checkbox" name="filter_profile" value="curved" data-filter="profile">
          <span class="rosa-filter-option__name"><?php echo esc_html($locale === 'ar' ? 'منحني (Curved)' : 'Curved'); ?></span>
          <span class="rosa-filter-option__count" data-count-profile="curved">(<?php echo $profileCounts['curved']; ?>)</span>
        </label>
        <label class="rosa-filter-option">
          <input type="checkbox" name="filter_profile" value="angled" data-filter="profile">
          <span class="rosa-filter-option__name"><?php echo esc_html($locale === 'ar' ? 'بزاوية (Angled)' : 'Angled'); ?></span>
          <span class="rosa-filter-option__count" data-count-profile="angled">(<?php echo $profileCounts['angled']; ?>)</span>
        </label>
      </div>
    </div>

    <!-- Filter Group 3: Finish / Feature -->
    <div class="rosa-filter-group" data-filter-group="grade">
      <h4 class="rosa-filter-group__title"><?php echo esc_html($locale === 'ar' ? 'التشطيب والميزة' : 'Finish / Feature'); ?></h4>
      <div class="rosa-filter-group__options">
        <label class="rosa-filter-option">
          <input type="checkbox" name="filter_grade" value="regular" data-filter="grade">
          <span class="rosa-filter-option__name"><?php echo esc_html($locale === 'ar' ? 'عادي (Regular)' : 'Regular'); ?></span>
          <span class="rosa-filter-option__count" data-count-grade="regular">(<?php echo $gradeCounts['regular']; ?>)</span>
        </label>
        <label class="rosa-filter-option">
          <input type="checkbox" name="filter_grade" value="tc" data-filter="grade">
          <span class="rosa-filter-option__name"><?php echo esc_html($locale === 'ar' ? 'تنجستن كاربايد (TC / Gold)' : 'Tungsten Carbide (TC)'); ?></span>
          <span class="rosa-filter-option__count" data-count-grade="tc">(<?php echo $gradeCounts['tc']; ?>)</span>
        </label>
        <label class="rosa-filter-option">
          <input type="checkbox" name="filter_grade" value="supercut" data-filter="grade">
          <span class="rosa-filter-option__name"><?php echo esc_html($locale === 'ar' ? 'سوبركت فائق الحدة (Supercut)' : 'Supercut (Black Handles)'); ?></span>
          <span class="rosa-filter-option__count" data-count-grade="supercut">(<?php echo $gradeCounts['supercut']; ?>)</span>
        </label>
      </div>
    </div>

    <!-- Filter Group 4: Length / Reach -->
    <div class="rosa-filter-group" data-filter-group="length">
      <h4 class="rosa-filter-group__title"><?php echo esc_html($locale === 'ar' ? 'الطول والمدى' : 'Length / Reach'); ?></h4>
      <div class="rosa-filter-group__options">
        <label class="rosa-filter-option">
          <input type="checkbox" name="filter_length" value="small" data-filter="length">
          <span class="rosa-filter-option__name">< 12 cm</span>
          <span class="rosa-filter-option__count" data-count-length="small">(<?php echo $lengthCounts['small']; ?>)</span>
        </label>
        <label class="rosa-filter-option">
          <input type="checkbox" name="filter_length" value="medium" data-filter="length">
          <span class="rosa-filter-option__name">12 – 16 cm</span>
          <span class="rosa-filter-option__count" data-count-length="medium">(<?php echo $lengthCounts['medium']; ?>)</span>
        </label>
        <label class="rosa-filter-option">
          <input type="checkbox" name="filter_length" value="large" data-filter="length">
          <span class="rosa-filter-option__name"><?php echo esc_html($locale === 'ar' ? 'أكثر من 16 وحتى 20 سم' : 'Over 16 – 20 cm'); ?></span>
          <span class="rosa-filter-option__count" data-count-length="large">(<?php echo $lengthCounts['large']; ?>)</span>
        </label>
        <label class="rosa-filter-option">
          <input type="checkbox" name="filter_length" value="xlarge" data-filter="length">
          <span class="rosa-filter-option__name">> 20 cm</span>
          <span class="rosa-filter-option__count" data-count-length="xlarge">(<?php echo $lengthCounts['xlarge']; ?>)</span>
        </label>
      </div>
    </div>
  </aside>

  <!-- Right Main Products Area -->
  <section class="rosa-shop-main" aria-label="<?php echo esc_attr($locale === 'ar' ? 'نتائج الكتالوج' : 'Catalogue results'); ?>">
    <div class="rosa-shop-toolbar">
      <div class="rosa-shop-results-info">
        <span class="rosa-shop-count-label" data-rosa-results-count>
          <?php echo esc_html(sprintf(
            $locale === 'ar' ? 'عرض %d منتج' : 'Showing %d instruments',
            count($allProducts)
          )); ?>
        </span>
      </div>
      <div class="rosa-shop-sort-wrap">
        <label for="rosa-shop-sort" class="screen-reader-text"><?php echo esc_html($locale === 'ar' ? 'ترتيب حسب' : 'Sort by'); ?></label>
        <select id="rosa-shop-sort" class="rosa-shop-sort-select" data-rosa-sort aria-label="<?php echo esc_attr($locale === 'ar' ? 'ترتيب حسب' : 'Sort by'); ?>">
          <option value="featured"><?php echo esc_html($locale === 'ar' ? 'الترتيب الافتراضي' : 'Featured Catalogue Order'); ?></option>
          <option value="alpha-asc"><?php echo esc_html($locale === 'ar' ? 'الاسم: أ إلى ي' : 'Name: A to Z'); ?></option>
          <option value="alpha-desc"><?php echo esc_html($locale === 'ar' ? 'الاسم: ي إلى أ' : 'Name: Z to A'); ?></option>
          <option value="sku"><?php echo esc_html($locale === 'ar' ? 'رمز الكتالوج / SKU' : 'Catalogue Reference / SKU'); ?></option>
        </select>
      </div>
    </div>

    <!-- Product Grid: 4-Columns on Desktop -->
    <div class="rosa-shop-products-grid" data-rosa-products-grid data-preview-shop-grid>
      <?php foreach ($allProducts as $item) :
        $prod = $item['product'];
      ?>
        <div class="rosa-shop-grid-item"
             data-product-card-wrap
             data-family="<?php echo esc_attr($item['family']); ?>"
             data-profile="<?php echo esc_attr($item['profile']); ?>"
             data-grade="<?php echo esc_attr($item['grade']); ?>"
             data-length="<?php echo esc_attr($item['length']); ?>"
             data-name="<?php echo esc_attr(strtolower($prod->get_name())); ?>"
             data-sku="<?php echo esc_attr(strtolower(rosa_preview_product_reference($prod))); ?>">
          <?php get_template_part('template-parts/client-preview/product-card', null, [
            'product' => $prod,
            'locale' => $locale,
          ]); ?>
        </div>
      <?php endforeach; ?>
    </div>

    <nav class="rosa-shop-pagination" data-rosa-shop-pagination aria-label="<?php echo esc_attr($locale === 'ar' ? 'صفحات المنتجات' : 'Product pages'); ?>" hidden>
      <button type="button" class="rosa-shop-pagination__arrow" data-rosa-page-prev aria-label="<?php echo esc_attr($locale === 'ar' ? 'الصفحة السابقة' : 'Previous page'); ?>" disabled>
        <span aria-hidden="true">‹</span><span class="screen-reader-text"><?php echo esc_html($locale === 'ar' ? 'السابق' : 'Previous'); ?></span>
      </button>
      <div class="rosa-shop-pagination__pages" data-rosa-page-pages></div>
      <button type="button" class="rosa-shop-pagination__arrow" data-rosa-page-next aria-label="<?php echo esc_attr($locale === 'ar' ? 'الصفحة التالية' : 'Next page'); ?>" disabled>
        <span aria-hidden="true">›</span><span class="screen-reader-text"><?php echo esc_html($locale === 'ar' ? 'التالي' : 'Next'); ?></span>
      </button>
    </nav>

    <!-- Empty State -->
    <div class="rosa-shop-empty" data-rosa-empty-state <?php echo count($allProducts) > 0 ? 'hidden' : ''; ?>>
      <div class="rosa-shop-empty__card">
        <p class="rosa-shop-empty__msg"><?php echo esc_html($locale === 'ar' ? 'لا توجد أدوات تطابق الفلاتر المحددة.' : 'No instruments match the selected filters.'); ?></p>
        <button type="button" class="rosa-preview-button rosa-preview-button--secondary" data-rosa-clear-filters>
          <?php echo esc_html($locale === 'ar' ? 'إعادة تعيين الفلاتر' : 'Clear All Filters'); ?>
        </button>
      </div>
    </div>
  </section>
</div>
