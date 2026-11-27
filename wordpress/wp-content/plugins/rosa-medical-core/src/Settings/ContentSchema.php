<?php

declare(strict_types=1);

namespace RosaMedical\Core\Settings;

final class ContentSchema
{
    /** @return array<string, array{option:string,title:string,groups:array<string,list<string>>,fields:array<string,array{type:string,en:string,ar:string}>}> */
    public static function sections(): array
    {
        return [
            'site' => [
                'option' => 'rosa_site_content',
                'title' => 'Site & CTA',
                'groups' => [
                    'Header' => ['announcement_text', 'nav_home', 'nav_about', 'nav_shop', 'nav_contact', 'nav_news'],
                    'Footer' => ['footer_description', 'footer_company_heading', 'footer_about_label', 'footer_contact_label', 'footer_products_label', 'footer_support_heading', 'footer_touch_heading', 'footer_bottom_location'],
                    'Shared labels' => ['request_quote', 'price_request', 'view_details', 'catalogue_family', 'medical_instrument', 'browse_family'],
                ],
                'fields' => [
                    'announcement_text' => self::field('text', 'Catalogue and quotation support', 'دعم الكتالوج وطلبات عروض الأسعار'),
                    'nav_home' => self::field('text', 'Home', 'الرئيسية'),
                    'nav_about' => self::field('text', 'About us', 'من نحن'),
                    'nav_shop' => self::field('text', 'Products', 'المنتجات'),
                    'nav_contact' => self::field('text', 'Contact us', 'اتصل بنا'),
                    'nav_news' => self::field('text', 'News', 'الأخبار'),
                    'footer_description' => self::field('textarea', 'Medical and surgical instruments with clear catalogue and quotation support.', 'أدوات طبية وجراحية مع دعم واضح للكتالوج وطلبات عروض الأسعار.'),
                    'footer_company_heading' => self::field('text', 'Company', 'الشركة'),
                    'footer_about_label' => self::field('text', 'About us', 'من نحن'),
                    'footer_contact_label' => self::field('text', 'Contact us', 'اتصل بنا'),
                    'footer_products_label' => self::field('text', 'Products', 'المنتجات'),
                    'footer_support_heading' => self::field('text', 'Support', 'الدعم'),
                    'footer_touch_heading' => self::field('text', 'Get in touch', 'تواصل معنا'),
                    'footer_bottom_location' => self::field('text', 'Riyadh, Saudi Arabia', 'الرياض، المملكة العربية السعودية'),
                    'request_quote' => self::field('text', 'Request a quote', 'اطلب عرض سعر'),
                    'price_request' => self::field('text', 'Price on request', 'السعر عند الطلب'),
                    'view_details' => self::field('text', 'View details', 'عرض التفاصيل'),
                    'catalogue_family' => self::field('text', 'Catalogue family', 'فئة كتالوج'),
                    'medical_instrument' => self::field('text', 'Medical instrument', 'أداة طبية'),
                    'browse_family' => self::field('text', 'Browse family', 'تصفح الفئة'),
                ],
            ],
            'home' => [
                'option' => 'rosa_home_content',
                'title' => 'Homepage',
                'groups' => [
                    'Hero' => ['hero_eyebrow', 'hero_title', 'hero_body', 'hero_button'],
                    'Who We Are' => [
                        'who_eyebrow', 'who_title', 'who_body', 'who_button',
                        'stat_1_value', 'stat_1_label', 'stat_2_value', 'stat_2_label', 'stat_3_value', 'stat_3_label',
                    ],
                    'Featured Products' => [
                        'featured_title',
                        'benefit_1_title', 'benefit_1_body',
                        'benefit_2_title', 'benefit_2_body',
                        'benefit_3_title', 'benefit_3_body',
                    ],
                    'Feature Banner' => ['feature_eyebrow', 'feature_title', 'feature_body', 'feature_button'],
                    'Promotions' => [
                        'promo_1_title', 'promo_1_body', 'promo_2_title', 'promo_2_body',
                        'promo_3_title', 'promo_3_body', 'promo_4_title', 'promo_4_body',
                    ],
                    'Why Rosa' => [
                        'why_eyebrow', 'why_title',
                        'why_1_title', 'why_1_body', 'why_2_title', 'why_2_body', 'why_3_title', 'why_3_body',
                    ],
                    'Logo Placeholders' => ['proof_1', 'proof_2', 'proof_3', 'proof_4', 'proof_5'],
                ],
                'fields' => [
                    'hero_eyebrow' => self::field('text', 'Rosa Medical', 'روسا الطبية'),
                    'hero_title' => self::field('text', 'Surgical instruments for professional procurement.', 'أدوات جراحية مخصصة لاحتياجات التوريد المهني.'),
                    'hero_body' => self::field('textarea', 'Explore Rosa instrument families and contact our team for catalogue and quotation support.', 'استكشف فئات أدوات روسا وتواصل مع فريقنا للحصول على الكتالوج ودعم عروض الأسعار.'),
                    'hero_button' => self::field('text', 'Browse products', 'تصفح المنتجات'),

                    'who_eyebrow' => self::field('text', 'Who we are', 'من نحن'),
                    'who_title' => self::field('text', 'Expect more than an instrument catalogue.', 'توقع شريكًا يركز على تفاصيل الأدوات.'),
                    'who_body' => self::field('textarea', 'Rosa helps professional buyers identify instrument families, confirm catalogue references and prepare a clear quotation request.', 'نساعد المشترين على استكشاف فئات الأدوات ومراجع الكتالوج والتواصل للحصول على دعم التوريد.'),
                    'who_button' => self::field('text', 'Discover Rosa', 'تعرف علينا'),
                    'stat_1_value' => self::field('text', '1000+', '1000+'),
                    'stat_1_label' => self::field('text', 'Happy Customers', 'عملاء سعداء'),
                    'stat_2_value' => self::field('text', '10K+', '10K+'),
                    'stat_2_label' => self::field('text', 'Products Sold', 'منتجات مباعة'),
                    'stat_3_value' => self::field('text', '8+', '8+'),
                    'stat_3_label' => self::field('text', 'Years Experience', 'سنوات من الخبرة'),

                    'featured_title' => self::field('text', 'Featured Products', 'منتجات مختارة'),
                    'benefit_1_title' => self::field('text', 'Catalogue references', 'مراجع الكتالوج'),
                    'benefit_1_body' => self::field('textarea', 'Find the right family and reference.', 'اعثر على الفئة والمرجع المناسبين.'),
                    'benefit_2_title' => self::field('text', 'Configuration clarity', 'وضوح التكوينات'),
                    'benefit_2_body' => self::field('textarea', 'Review available instrument options before you request a quote.', 'راجع خيارات الأداة المتاحة قبل طلب عرض السعر.'),
                    'benefit_3_title' => self::field('text', 'Quotation support', 'دعم عروض الأسعار'),
                    'benefit_3_body' => self::field('textarea', 'Share your requirement for a clear procurement conversation.', 'شارك متطلباتك لتبدأ محادثة توريد واضحة.'),

                    'feature_eyebrow' => self::field('text', 'Procurement support', 'دعم التوريد'),
                    'feature_title' => self::field('text', 'From catalogue reference to a clear quotation request.', 'من مرجع الكتالوج إلى طلب عرض سعر واضح.'),
                    'feature_body' => self::field('textarea', 'Browse instruments by family and share the exact references your procurement team needs.', 'استكشف الأدوات حسب الفئة وشارك المراجع المطلوبة مع فريق روسا.'),
                    'feature_button' => self::field('text', 'Contact us', 'اتصل بنا'),


                    'promo_1_title' => self::field('text', 'Surgical knives', 'السكاكين الجراحية'),
                    'promo_1_body' => self::field('text', 'Browse family references', 'تصفح مراجع الفئة'),
                    'promo_2_title' => self::field('text', 'Precision scissors', 'مقصات دقيقة'),
                    'promo_2_body' => self::field('text', 'Straight and curved options', 'خيارات مستقيمة ومنحنية'),
                    'promo_3_title' => self::field('text', 'Punches and chisels', 'المثاقب والأزاميل'),
                    'promo_3_body' => self::field('text', 'Identify the instrument needed', 'حدد الأداة المطلوبة'),
                    'promo_4_title' => self::field('text', 'Five instrument catalogues', 'خمسة كتالوجات للأدوات'),
                    'promo_4_body' => self::field('text', 'Start with the right family', 'ابدأ من الفئة المناسبة'),

                    'why_eyebrow' => self::field('text', 'ROSA', 'روسا'),
                    'why_title' => self::field('text', 'Support built around instrument procurement', 'دعم يركز على احتياجات توريد الأدوات'),
                    'why_1_title' => self::field('text', 'Clear references', 'مراجع واضحة'),
                    'why_1_body' => self::field('textarea', 'Work with family names and product references.', 'استخدم أسماء الفئات ومراجع المنتجات.'),
                    'why_2_title' => self::field('text', 'Exact configurations', 'تكوينات دقيقة'),
                    'why_2_body' => self::field('textarea', 'Review the real options available for each instrument.', 'راجع الخيارات الفعلية لكل أداة.'),
                    'why_3_title' => self::field('text', 'Direct support', 'تواصل مباشر'),
                    'why_3_body' => self::field('textarea', 'Share requirements for quotation support.', 'شارك متطلباتك لطلب عرض سعر.'),

                    'proof_1' => self::field('text', 'Logo 1', 'الشعار 1'),
                    'proof_2' => self::field('text', 'Logo 2', 'الشعار 2'),
                    'proof_3' => self::field('text', 'Logo 3', 'الشعار 3'),
                    'proof_4' => self::field('text', 'Logo 4', 'الشعار 4'),
                    'proof_5' => self::field('text', 'Logo 5', 'الشعار 5'),
                ],
            ],
            'about' => [
                'option' => 'rosa_about_content',
                'title' => 'About',
                'groups' => [
                    'Page Hero' => ['page_eyebrow', 'page_title', 'page_body'],
                    'Who We Are' => ['who_eyebrow', 'who_title', 'who_body'],
                    'Statistics' => ['stat_1_value', 'stat_1_label', 'stat_2_value', 'stat_2_label', 'stat_3_value', 'stat_3_label'],
                    'Information Cards' => ['card_1_title', 'card_1_body', 'card_2_title', 'card_2_body', 'card_3_title', 'card_3_body'],
                    'Feature Banner' => ['feature_eyebrow', 'feature_title', 'feature_body'],
                    'Why Rosa' => ['why_title', 'why_1_title', 'why_1_body', 'why_2_title', 'why_2_body', 'why_3_title', 'why_3_body'],
                    'Careful where it matters' => ['proof_eyebrow', 'proof_title', 'proof_body', 'proof_1_title', 'proof_1_body', 'proof_2_title', 'proof_2_body', 'proof_3_title', 'proof_3_body'],
                ],
                'fields' => [
                    'page_eyebrow' => self::field('text', 'ROSA', 'روسا'),
                    'page_title' => self::field('text', 'About us', 'من نحن'),
                    'page_body' => self::field('textarea', 'Learn about Rosa’s approach to medical-instrument discovery and procurement support.', 'تعرف على نهج روسا في دعم اكتشاف الأدوات الطبية والتوريد.'),
                    'who_eyebrow' => self::field('text', 'Who we are', 'من نحن'),
                    'who_title' => self::field('text', 'A focused medical-instrument supply partner.', 'شريك متخصص في توريد الأدوات الطبية.'),
                    'who_body' => self::field('textarea', 'Rosa helps buyers navigate instrument families and catalogue references, then contact the team for procurement support.', 'يساعد موقع روسا المشترين على التنقل بين فئات الأدوات ومراجع الكتالوج والتواصل للحصول على دعم التوريد.'),
                    'stat_1_value' => self::field('text', '1000+', '1000+'),
                    'stat_1_label' => self::field('text', 'Happy Customers', 'عملاء سعداء'),
                    'stat_2_value' => self::field('text', '10K+', '10K+'),
                    'stat_2_label' => self::field('text', 'Products Sold', 'منتجات مباعة'),
                    'stat_3_value' => self::field('text', '8+', '8+'),
                    'stat_3_label' => self::field('text', 'Years Experience', 'سنوات من الخبرة'),
                    'card_1_title' => self::field('text', 'Focused Expertise', 'خبرة متخصصة'),
                    'card_1_body' => self::field('textarea', 'Our work centers on surgical and dental instrumentation, with careful attention to product type, specification, and intended use.', 'يركز عملنا على الأدوات الجراحية وأدوات طب الأسنان، مع اهتمام دقيق بنوع المنتج ومواصفاته والاستخدام المقصود منه.'),
                    'card_2_title' => self::field('text', 'Trusted Quality', 'جودة موثوقة'),
                    'card_2_body' => self::field('textarea', 'We value consistency, precision, and dependable product standards across the Rosa Medical range.', 'نقدّر الثبات والدقة ومعايير المنتج الموثوقة في مجموعة روسا الطبية.'),
                    'card_3_title' => self::field('text', 'Client Commitment', 'التزام تجاه العملاء'),
                    'card_3_body' => self::field('textarea', 'We believe in clear communication, responsive service, and building dependable long-term relationships with our customers.', 'نؤمن بالتواصل الواضح والخدمة المتجاوبة وبناء علاقات موثوقة وطويلة الأمد مع عملائنا.'),
                    'feature_eyebrow' => self::field('text', 'ROSA', 'روسا'),
                    'feature_title' => self::field('text', 'Details matter here', 'التفاصيل مهمة هنا'),
                    'feature_body' => self::field('textarea', 'A few millimetres, a different curve, or a different edge can completely change an instrument. That is why precision sits at the centre of how Rosa Medical presents and supplies its range.', 'بضعة مليمترات أو انحناءة مختلفة أو حافة مختلفة يمكن أن تغيّر الأداة تمامًا. لذلك تحتل الدقة مكانًا أساسيًا في طريقة عرض روسا الطبية لمجموعتها وتوريدها.'),
                    'why_title' => self::field('text', 'Support built around instrument procurement', 'دعم يركز على احتياجات توريد الأدوات'),
                    'why_1_title' => self::field('text', 'Organized families', 'فئات منظمة'),
                    'why_1_body' => self::field('textarea', 'Browse instruments across five primary families.', 'تصفح الأدوات ضمن خمس فئات رئيسية.'),
                    'why_2_title' => self::field('text', 'Shareable references', 'مراجع قابلة للمشاركة'),
                    'why_2_body' => self::field('textarea', 'Use product names and references when contacting Rosa.', 'استخدم أسماء المنتجات والمراجع عند التواصل.'),
                    'why_3_title' => self::field('text', 'Direct contact', 'قناة تواصل مباشرة'),
                    'why_3_body' => self::field('textarea', 'Use email or phone for procurement support.', 'تواصل بالبريد أو الهاتف للحصول على مساعدة التوريد.'),
                    'proof_eyebrow' => self::field('text', 'Careful where it matters.', 'العناية حيثما تهم التفاصيل'),
                    'proof_title' => self::field('text', 'Careful where it matters.', 'العناية حيثما تهم التفاصيل.'),
                    'proof_body' => self::field('textarea', 'Surgical instruments are defined by small details. We pay attention to those details while keeping the way we work straightforward and dependable.', 'تُعرَّف الأدوات الجراحية بتفاصيل صغيرة. ننتبه إلى هذه التفاصيل مع الحفاظ على أسلوب عمل واضح ويمكن الاعتماد عليه.'),
                    'proof_1_title' => self::field('text', 'Attention to Detail', 'اهتمام بالتفاصيل'),
                    'proof_1_body' => self::field('textarea', 'We take the small differences in instruments and specifications seriously.', 'نأخذ الفروقات الصغيرة في الأدوات والمواصفات على محمل الجد.'),
                    'proof_2_title' => self::field('text', 'Straightforward Process', 'عملية واضحة'),
                    'proof_2_body' => self::field('textarea', 'Clear information and direct communication without unnecessary complexity.', 'معلومات واضحة وتواصل مباشر بلا تعقيد غير ضروري.'),
                    'proof_3_title' => self::field('text', 'Long-Term Thinking', 'تفكير طويل الأمد'),
                    'proof_3_body' => self::field('textarea', 'We aim to build dependable working relationships rather than treat every enquiry as a one-off transaction.', 'نسعى لبناء علاقات عمل موثوقة بدلاً من التعامل مع كل استفسار كمعاملة لمرة واحدة.'),
                ],
            ],
            'contact' => [
                'option' => 'rosa_contact_content',
                'title' => 'Contact',
                'groups' => [
                    'Page Hero' => ['page_eyebrow', 'page_title', 'page_body'],
                    'Contact Details' => ['location_label', 'phone_label', 'email_label'],
                    'Inquiry Form' => ['form_title', 'field_name', 'field_phone', 'field_subject', 'field_message', 'send_email'],
                    'Map' => ['map_eyebrow', 'map_button'],
                ],
                'fields' => [
                    'page_eyebrow' => self::field('text', 'ROSA', 'روسا'),
                    'page_title' => self::field('text', 'Contact us', 'اتصل بنا'),
                    'page_body' => self::field('textarea', 'Get in touch and let us know how we can help.', 'تواصل معنا وأخبرنا كيف يمكننا مساعدتك.'),
                    'location_label' => self::field('text', 'Location', 'الموقع'),
                    'phone_label' => self::field('text', 'Call us', 'اتصل بنا'),
                    'email_label' => self::field('text', 'Email us', 'البريد الإلكتروني'),
                    'form_title' => self::field('text', 'Share your requirements', 'شارك متطلباتك'),
                    'field_name' => self::field('text', 'Name', 'الاسم'),
                    'field_phone' => self::field('text', 'Phone', 'الهاتف'),
                    'field_subject' => self::field('text', 'Subject', 'الموضوع'),
                    'field_message' => self::field('text', 'Message', 'الرسالة'),
                    'send_email' => self::field('text', 'Send by email', 'إرسال عبر البريد الإلكتروني'),
                    'map_eyebrow' => self::field('text', 'OUR RIYADH LOCATION', 'موقعنا في الرياض'),
                    'map_button' => self::field('text', 'Open in Google Maps', 'فتح في خرائط Google'),
                ],
            ],
            'shop' => [
                'option' => 'rosa_shop_content',
                'title' => 'Shop',
                'groups' => [
                    'Shop Hero' => ['hero_eyebrow', 'hero_title', 'hero_body'],
                    'Search & Empty State' => ['search_label', 'search_button', 'empty_state'],
                ],
                'fields' => [
                    'hero_eyebrow' => self::field('text', 'ROSA', 'روسا'),
                    'hero_title' => self::field('text', 'Products', 'المنتجات'),
                    'hero_body' => self::field('textarea', 'Browse Rosa medical-instrument products and contact us for catalogue and quotation support.', 'تصفح منتجات روسا الطبية وتواصل معنا للحصول على دعم الكتالوج وعروض الأسعار.'),
                    'search_label' => self::field('text', 'Search products', 'البحث في المنتجات'),
                    'search_button' => self::field('text', 'Search', 'بحث'),
                    'empty_state' => self::field('text', 'No products matched this view.', 'لا توجد منتجات متاحة في هذه المعاينة.'),
                ],
            ],
            'news' => [
                'option' => 'rosa_news_content',
                'title' => 'News',
                'groups' => [
                    'News page' => ['page_eyebrow', 'page_title', 'page_body', 'empty_title', 'empty_body'],
                ],
                'fields' => [
                    'page_eyebrow' => self::field('text', 'ROSA updates', 'تحديثات روسا'),
                    'page_title' => self::field('text', 'News', 'الأخبار'),
                    'page_body' => self::field('textarea', 'Updates from Rosa Medical, shared here.', 'تحديثات روسا الطبية تجدونها هنا.'),
                    'empty_title' => self::field('text', 'No announcements yet', 'لا توجد إعلانات بعد'),
                    'empty_body' => self::field('textarea', 'We will share new Rosa Medical announcements on this page.', 'سنشارك إعلانات روسا الطبية الجديدة في هذه الصفحة.'),
                ],
            ],
        ];
    }

    /** @return array<string, mixed> */
    public static function section(string $section): array
    {
        $sections = self::sections();
        return $sections[$section] ?? [];
    }

    public static function defaultValue(string $section, string $locale, string $key): string
    {
        $locale = $locale === 'ar' ? 'ar' : 'en';
        $definition = self::section($section);
        $field = $definition['fields'][$key] ?? null;
        if (! is_array($field) || ! isset($field[$locale]) || ! is_scalar($field[$locale])) {
            return '';
        }
        return (string) $field[$locale];
    }

    /** @return array{type:string,en:string,ar:string} */
    private static function field(string $type, string $en, string $ar): array
    {
        return ['type' => $type, 'en' => $en, 'ar' => $ar];
    }
}
