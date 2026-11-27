<?php
/**
 * Plugin Name: Rosa Medical Core
 * Description: Rosa Medical catalogue and business-logic foundation.
 * Version: 0.1.0
 * Text Domain: rosa-medical
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

define('ROSA_MEDICAL_CORE_FILE', __FILE__);
define('ROSA_MEDICAL_VERSION', '0.1.0');

require_once __DIR__ . '/src/Settings/BusinessSettings.php';
require_once __DIR__ . '/src/Settings/ContentSchema.php';
require_once __DIR__ . '/src/Settings/ContentSettings.php';
require_once __DIR__ . '/src/Settings/MediaSettings.php';
require_once __DIR__ . '/src/Admin/Capabilities.php';
require_once __DIR__ . '/src/Admin/ContentPage.php';
require_once __DIR__ . '/src/Admin/MediaField.php';
require_once __DIR__ . '/src/Admin/ElementorShortcutPage.php';
require_once __DIR__ . '/src/Elementor/WidgetRegistry.php';
require_once __DIR__ . '/src/Elementor/ElementorIntegration.php';
require_once __DIR__ . '/src/Elementor/ElementorSeedData.php';
require_once __DIR__ . '/src/Elementor/ElementorPageSeeder.php';
require_once __DIR__ . '/src/Elementor/ElementorRenderCache.php';
require_once __DIR__ . '/src/Migration/FinalizationBatchOne.php';
require_once __DIR__ . '/src/Migration/CataloguesPage.php';
require_once __DIR__ . '/src/Migration/ContactMap.php';
require_once __DIR__ . '/src/Migration/BusinessAddress.php';
require_once __DIR__ . '/src/Migration/NewsPage.php';
require_once __DIR__ . '/src/News/AnnouncementPostType.php';
require_once __DIR__ . '/src/Elementor/ProductTemplate.php';
require_once __DIR__ . '/src/Catalogue/FamilyModel.php';
require_once __DIR__ . '/src/Catalogue/FamilyService.php';
require_once __DIR__ . '/src/Catalogue/CatalogueImporter.php';
require_once __DIR__ . '/src/Catalogue/CatalogueSourceReconciler.php';
require_once __DIR__ . '/src/Catalogue/CatalogueDownloads.php';
require_once __DIR__ . '/src/Admin/CatalogueDashboardPage.php';
require_once __DIR__ . '/src/Admin/FamilyEditorPage.php';
require_once __DIR__ . '/src/Admin/ProductTemplatePage.php';
require_once __DIR__ . '/src/Admin/RosaAdmin.php';
require_once __DIR__ . '/includes/ProductAdminHelper.php';
require_once __DIR__ . '/includes/SearchAutocompleteController.php';
require_once __DIR__ . '/src/Inquiry/Schema.php';
require_once __DIR__ . '/src/Inquiry/RateLimiter.php';
require_once __DIR__ . '/src/Inquiry/RequestStore.php';
require_once __DIR__ . '/src/Inquiry/InquiryMailer.php';
require_once __DIR__ . '/src/Inquiry/VerificationService.php';
require_once __DIR__ . '/src/Inquiry/VerificationRoutes.php';
require_once __DIR__ . '/src/Inquiry/Submission.php';
require_once __DIR__ . '/src/Plugin.php';

use RosaMedical\Core\Plugin;
use RosaMedical\Core\Migration\FinalizationBatchOne;
use RosaMedical\Core\Migration\CataloguesPage;
use RosaMedical\Core\Migration\ContactMap;
use RosaMedical\Core\Migration\BusinessAddress;
use RosaMedical\Core\Migration\NewsPage;
use RosaMedical\Core\News\AnnouncementPostType;
use RosaMedical\Core\Settings\BusinessSettings;
use RosaMedical\Core\Settings\ContentSettings;
use RosaMedical\Core\Catalogue\CatalogueDownloads;

function rosa_business_value(string $key, string $default = ''): string
{
    return BusinessSettings::get($key, $default);
}

function rosa_content_value(string $section, string $key, string $locale = 'en', string $fallback = ''): string
{
    return ContentSettings::get($section, $key, $locale, $fallback);
}

Plugin::register();
FinalizationBatchOne::register();
CatalogueDownloads::register();
CataloguesPage::register();
ContactMap::register();
BusinessAddress::register();
NewsPage::register();
AnnouncementPostType::register();
