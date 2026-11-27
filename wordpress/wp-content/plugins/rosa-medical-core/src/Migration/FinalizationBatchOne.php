<?php

declare(strict_types=1);

namespace RosaMedical\Core\Migration;

/**
 * Applies the owner-approved Batch 1 content/topology corrections without
 * replacing client-authored Elementor work. Exact legacy defaults move to
 * their new approved values; any differing value remains client-owned.
 */
final class FinalizationBatchOne
{
    public const OPTION = 'rosa_finalization_batch_one_version';
    public const VERSION = '2';

    public static function register(): void
    {
        add_action('init', [self::class, 'migrate'], 25);
    }

    public static function migrate(): void
    {
        if ((string) get_option(self::OPTION, '') === self::VERSION) {
            return;
        }

        self::migrateContentOptions();
        self::migrateElementorDocuments();
        update_option(self::OPTION, self::VERSION, false);
    }

    private static function migrateContentOptions(): void
    {
        foreach (self::replacements() as $section => $locales) {
            $option = match ($section) {
                'site' => 'rosa_site_content',
                'home' => 'rosa_home_content',
                'about' => 'rosa_about_content',
                'contact' => 'rosa_contact_content',
                'shop' => 'rosa_shop_content',
                default => '',
            };
            if ($option === '') {
                continue;
            }
            $stored = get_option($option, []);
            if (! is_array($stored)) {
                continue;
            }

            $changed = false;
            foreach ($locales as $locale => $fields) {
                if (! isset($stored[$locale]) || ! is_array($stored[$locale])) {
                    continue;
                }
                foreach ($fields as $key => [$legacy, $replacement]) {
                    if (($stored[$locale][$key] ?? null) === $legacy) {
                        $stored[$locale][$key] = $replacement;
                        $changed = true;
                    }
                }
            }

            if ($changed) {
                update_option($option, $stored, false);
            }
        }
    }

    private static function migrateElementorDocuments(): void
    {
        $postIds = get_posts([
            'post_type' => 'page',
            'post_status' => 'any',
            'numberposts' => -1,
            'fields' => 'ids',
        ]);

        foreach ((array) $postIds as $postId) {
            $postId = (int) $postId;
            if ($postId <= 0) {
                continue;
            }
            $raw = (string) get_post_meta($postId, '_elementor_data', true);
            if ($raw === '') {
                continue;
            }
            $elements = json_decode($raw, true);
            if (! is_array($elements)) {
                continue;
            }

            [$migrated, $changed] = self::migrateElements($elements);
            if (! $changed) {
                continue;
            }
            $encoded = wp_json_encode($migrated, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            if (! is_string($encoded) || $encoded === '') {
                continue;
            }
            update_post_meta($postId, '_elementor_data', function_exists('wp_slash') ? wp_slash($encoded) : $encoded);
            delete_post_meta($postId, '_elementor_element_cache');
            delete_post_meta($postId, '_elementor_css');
            clean_post_cache($postId);
        }

        if (class_exists('\\Elementor\\Plugin')
            && isset(\Elementor\Plugin::$instance)
            && isset(\Elementor\Plugin::$instance->files_manager)
            && method_exists(\Elementor\Plugin::$instance->files_manager, 'clear_cache')) {
            \Elementor\Plugin::$instance->files_manager->clear_cache();
        }
    }

    /** @return array{0:list<array<string,mixed>>,1:bool} */
    private static function migrateElements(array $elements): array
    {
        $result = [];
        $changed = false;
        foreach ($elements as $element) {
            if (! is_array($element)) {
                $result[] = $element;
                continue;
            }
            $widget = (string) ($element['widgetType'] ?? '');
            if (in_array($widget, ['rosa-home-latest', 'rosa-home-evidence'], true)) {
                $changed = true;
                continue;
            }

            $settings = is_array($element['settings'] ?? null) ? $element['settings'] : [];
            [$settings, $settingsChanged] = self::migrateWidgetSettings($widget, $settings);
            if ($settingsChanged) {
                $element['settings'] = $settings;
                $changed = true;
            }
            if (isset($element['elements']) && is_array($element['elements'])) {
                [$children, $childrenChanged] = self::migrateElements($element['elements']);
                if ($childrenChanged) {
                    $element['elements'] = $children;
                    $changed = true;
                }
            }
            $result[] = $element;
        }
        return [$result, $changed];
    }

    /** @return array{0:array<string,mixed>,1:bool} */
    private static function migrateWidgetSettings(string $widget, array $settings): array
    {
        $section = match ($widget) {
            'rosa-home-who', 'rosa-home-featured', 'rosa-home-proof' => 'home',
            'rosa-about-stats', 'rosa-about-cards', 'rosa-about-feature' => 'about',
            default => '',
        };
        $locale = self::localeForSettings($settings);
        $changed = false;

        if ($section !== '') {
            foreach (self::replacements()[$section][$locale] ?? [] as $key => [$legacy, $replacement]) {
                if (($settings[$key] ?? null) === $legacy) {
                    $settings[$key] = $replacement;
                    $changed = true;
                }
            }
        }

        if ($locale === 'ar' && str_starts_with($widget, 'rosa-')) {
            foreach ($settings as $key => $value) {
                if ($value === 'ROSA') {
                    $settings[$key] = 'روسا';
                    $changed = true;
                }
            }
        }

        if ($widget === 'rosa-about-proof') {
            foreach (self::aboutProofDefaults($locale) as $key => $value) {
                if (! array_key_exists($key, $settings)) {
                    $settings[$key] = $value;
                    $changed = true;
                }
            }
        }

        return [$settings, $changed];
    }

    private static function localeForSettings(array $settings): string
    {
        foreach ($settings as $value) {
            if (is_string($value) && preg_match('/[\x{0600}-\x{06FF}]/u', $value)) {
                return 'ar';
            }
        }
        return 'en';
    }

    /** @return array<string,array<string,array<string,array{0:string,1:string}>>> */
    private static function replacements(): array
    {
        return [
            'site' => [
                'en' => [
                    'nav_shop' => ['Shop', 'Products'],
                ],
                'ar' => [],
            ],
            'home' => [
                'en' => [
                    'stat_1_value' => ['5', '1000+'], 'stat_1_label' => ['Product families', 'Happy Customers'],
                    'stat_2_value' => ['5', '10K+'], 'stat_2_label' => ['Catalogue PDFs', 'Products Sold'],
                    'stat_3_value' => ['2', '8+'], 'stat_3_label' => ['Preview languages', 'Years Experience'],
                    'benefit_1_title' => ['Catalogue support', 'Catalogue references'], 'benefit_1_body' => ['Identify the right reference', 'Find the right family and reference.'],
                    'benefit_2_title' => ['Quotation route', 'Configuration clarity'], 'benefit_2_body' => ['Ask about price and supply', 'Review available instrument options before you request a quote.'],
                    'benefit_3_title' => ['Five families', 'Quotation support'], 'benefit_3_body' => ['Browse instrument ranges', 'Share your requirement for a clear procurement conversation.'],
                    'proof_1' => ['Knives', 'Logo 1'], 'proof_2' => ['Scissors', 'Logo 2'], 'proof_3' => ['Punches', 'Logo 3'],
                    'proof_4' => ['Chisels', 'Logo 4'], 'proof_5' => ['Cutters', 'Logo 5'],
                ],
                'ar' => [
                    'why_eyebrow' => ['ROSA', 'روسا'],
                    'stat_1_value' => ['5', '1000+'], 'stat_1_label' => ['فئات منتجات', 'عملاء سعداء'],
                    'stat_2_value' => ['5', '10K+'], 'stat_2_label' => ['كتالوجات', 'منتجات مباعة'],
                    'stat_3_value' => ['2', '8+'], 'stat_3_label' => ['لغات للمعاينة', 'سنوات من الخبرة'],
                    'benefit_1_title' => ['دعم الكتالوج', 'مراجع الكتالوج'], 'benefit_1_body' => ['حدد المرجع الصحيح', 'اعثر على الفئة والمرجع المناسبين.'],
                    'benefit_2_title' => ['عرض السعر', 'وضوح التكوينات'], 'benefit_2_body' => ['اسأل عن السعر والتوريد', 'راجع خيارات الأداة المتاحة قبل طلب عرض السعر.'],
                    'benefit_3_title' => ['خمس فئات', 'دعم عروض الأسعار'], 'benefit_3_body' => ['تصفح عائلات الأدوات', 'شارك متطلباتك لتبدأ محادثة توريد واضحة.'],
                    'proof_1' => ['السكاكين', 'الشعار 1'], 'proof_2' => ['المقصات', 'الشعار 2'], 'proof_3' => ['المثاقب', 'الشعار 3'],
                    'proof_4' => ['الأزاميل', 'الشعار 4'], 'proof_5' => ['القواطع', 'الشعار 5'],
                ],
            ],
            'about' => [
                'en' => [
                    'stat_1_value' => ['5', '1000+'], 'stat_1_label' => ['Product families', 'Happy Customers'],
                    'stat_2_value' => ['5', '10K+'], 'stat_2_label' => ['Catalogue PDFs', 'Products Sold'],
                    'stat_3_value' => ['2', '8+'], 'stat_3_label' => ['Preview languages', 'Years Experience'],
                    'card_1_title' => ['Product Families', 'Focused Expertise'], 'card_1_body' => ['Five focused catalogue families for instrument discovery.', 'Our work centers on surgical and dental instrumentation, with careful attention to product type, specification, and intended use.'],
                    'card_2_title' => ['Catalogue Support', 'Trusted Quality'], 'card_2_body' => ['Use family catalogues and product references to identify requirements.', 'We value consistency, precision, and dependable product standards across the Rosa Medical range.'],
                    'card_3_title' => ['Quotation Support', 'Client Commitment'], 'card_3_body' => ['Contact Rosa with the required instrument/reference for procurement assistance.', 'We believe in clear communication, responsive service, and building dependable long-term relationships with our customers.'],
                    'feature_title' => ['Clear support for procurement requirements', 'Details matter here'],
                    'feature_body' => ['Start with a family or product reference, then contact us with what you need.', 'A few millimetres, a different curve, or a different edge can completely change an instrument. That is why precision sits at the centre of how Rosa Medical presents and supplies its range.'],
                ],
                'ar' => [
                    'page_eyebrow' => ['ROSA', 'روسا'],
                    'feature_eyebrow' => ['ROSA', 'روسا'],
                    'stat_1_value' => ['5', '1000+'], 'stat_1_label' => ['فئات منتجات', 'عملاء سعداء'],
                    'stat_2_value' => ['5', '10K+'], 'stat_2_label' => ['كتالوجات', 'منتجات مباعة'],
                    'stat_3_value' => ['2', '8+'], 'stat_3_label' => ['لغات للمعاينة', 'سنوات من الخبرة'],
                    'card_1_title' => ['فئات المنتجات', 'خبرة متخصصة'], 'card_1_body' => ['خمس فئات كتالوج رئيسية لاكتشاف الأدوات.', 'يركز عملنا على الأدوات الجراحية وأدوات طب الأسنان، مع اهتمام دقيق بنوع المنتج ومواصفاته والاستخدام المقصود منه.'],
                    'card_2_title' => ['دعم الكتالوج', 'جودة موثوقة'], 'card_2_body' => ['استخدم الكتالوجات والمراجع لتحديد المتطلبات.', 'نقدّر الثبات والدقة ومعايير المنتج الموثوقة في مجموعة روسا الطبية.'],
                    'card_3_title' => ['دعم عروض الأسعار', 'التزام تجاه العملاء'], 'card_3_body' => ['تواصل مع روسا بالمراجع المطلوبة للحصول على مساعدة التوريد.', 'نؤمن بالتواصل الواضح والخدمة المتجاوبة وبناء علاقات موثوقة وطويلة الأمد مع عملائنا.'],
                    'feature_title' => ['دعم واضح لاحتياجات التوريد', 'التفاصيل مهمة هنا'],
                    'feature_body' => ['ابدأ بالفئة أو مرجع المنتج ثم تواصل معنا بالمطلوب.', 'بضعة مليمترات أو انحناءة مختلفة أو حافة مختلفة يمكن أن تغيّر الأداة تمامًا. لذلك تحتل الدقة مكانًا أساسيًا في طريقة عرض روسا الطبية لمجموعتها وتوريدها.'],
                ],
            ],
            'contact' => [
                'en' => [],
                'ar' => [
                    'page_eyebrow' => ['ROSA', 'روسا'],
                ],
            ],
            'shop' => [
                'en' => [
                    'hero_title' => ['Shop', 'Products'],
                ],
                'ar' => [
                    'hero_eyebrow' => ['ROSA', 'روسا'],
                ],
            ],
        ];
    }

    /** @return array<string,string> */
    private static function aboutProofDefaults(string $locale): array
    {
        return $locale === 'ar'
            ? [
                'proof_eyebrow' => 'العناية حيثما تهم التفاصيل',
                'proof_title' => 'العناية حيثما تهم التفاصيل.',
                'proof_body' => 'تُعرَّف الأدوات الجراحية بتفاصيل صغيرة. ننتبه إلى هذه التفاصيل مع الحفاظ على أسلوب عمل واضح ويمكن الاعتماد عليه.',
                'proof_1_title' => 'اهتمام بالتفاصيل', 'proof_1_body' => 'نأخذ الفروقات الصغيرة في الأدوات والمواصفات على محمل الجد.',
                'proof_2_title' => 'عملية واضحة', 'proof_2_body' => 'معلومات واضحة وتواصل مباشر بلا تعقيد غير ضروري.',
                'proof_3_title' => 'تفكير طويل الأمد', 'proof_3_body' => 'نسعى لبناء علاقات عمل موثوقة بدلاً من التعامل مع كل استفسار كمعاملة لمرة واحدة.',
            ]
            : [
                'proof_eyebrow' => 'Careful where it matters.',
                'proof_title' => 'Careful where it matters.',
                'proof_body' => 'Surgical instruments are defined by small details. We pay attention to those details while keeping the way we work straightforward and dependable.',
                'proof_1_title' => 'Attention to Detail', 'proof_1_body' => 'We take the small differences in instruments and specifications seriously.',
                'proof_2_title' => 'Straightforward Process', 'proof_2_body' => 'Clear information and direct communication without unnecessary complexity.',
                'proof_3_title' => 'Long-Term Thinking', 'proof_3_body' => 'We aim to build dependable working relationships rather than treat every enquiry as a one-off transaction.',
            ];
    }
}
