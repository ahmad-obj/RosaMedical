<?php

declare(strict_types=1);

namespace RosaMedical\Core\Migration;

/**
 * Moves the known seeded address to the owner-confirmed Rosa International
 * Trading Co. Riyadh address while
 * leaving any later business-setting edits untouched.
 */
final class BusinessAddress
{
    public const OPTION = 'rosa_business_address_migration_version';
    public const VERSION = '2';

    private const ADDRESS = 'Nahda Road, Exit 17, Al Faisaliyyah, Riyadh 17225, Saudi Arabia';
    private const ADDRESS_AR = 'طريق النهضة، مخرج 17، الفيصلية، الرياض 17225، المملكة العربية السعودية';

    public static function register(): void
    {
        add_action('init', [self::class, 'migrate'], 24);
    }

    public static function migrate(): void
    {
        if ((string) get_option(self::OPTION, '') === self::VERSION) {
            return;
        }

        $settings = get_option('rosa_business_settings', []);
        if (! is_array($settings)) {
            $settings = [];
        }

        $legacyEnglish = [
            '',
            'King Fahd Road, Al Olaya, Riyadh 12214, Saudi Arabia',
            'Building No. 8868, An Nahdah Rd, Al Faisaliyah Dist - 12881, Riyadh, Saudi Arabia',
        ];
        $legacyArabic = [
            '',
            'طريق الملك فهد، العليا، الرياض 12214، المملكة العربية السعودية',
            'مبنى رقم 8868، طريق النهضة، حي الفيصلية، 12881، الرياض، المملكة العربية السعودية',
        ];

        $changed = false;
        if (in_array(trim((string) ($settings['address'] ?? '')), $legacyEnglish, true)) {
            $settings['address'] = self::ADDRESS;
            $changed = true;
        }
        if (in_array(trim((string) ($settings['address_ar'] ?? '')), $legacyArabic, true)) {
            $settings['address_ar'] = self::ADDRESS_AR;
            $changed = true;
        }

        if ($changed) {
            update_option('rosa_business_settings', $settings, false);
        }
        update_option(self::OPTION, self::VERSION, false);
    }
}
