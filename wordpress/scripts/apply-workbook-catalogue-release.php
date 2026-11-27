<?php

declare(strict_types=1);

use RosaMedical\Core\Catalogue\CatalogueImporter;

if (! defined('ABSPATH') || ! defined('WP_CLI') || ! WP_CLI) {
    exit(1);
}

final class RosaWorkbookRelease
{
    private const FAMILIES = ['knives', 'scissors', 'punches', 'chisels', 'cutters'];
    private const ATTRIBUTES = ['Size', 'Profile', 'Finish', 'Catalogue Option', 'Tip'];

    public function run(string $directory, bool $apply): array
    {
        global $wpdb;
        if (! class_exists(CatalogueImporter::class) || ! class_exists(WC_Product_Simple::class)) {
            throw new RuntimeException('Activate Rosa Medical Core and WooCommerce first.');
        }
        $data = json_decode((string) file_get_contents($directory . '/catalogue-additions.json'), true, 32, JSON_THROW_ON_ERROR);
        $rows = $this->validate($data, $directory);
        $lockName = 'rosa_workbook_' . substr(hash('sha256', DB_NAME . ':' . $wpdb->prefix), 0, 32);
        if ($apply && (int) $wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s,0)', $lockName)) !== 1) {
            throw new RuntimeException('Another workbook import already holds the database lock.');
        }

        try {
            return $this->process($rows, $data, $directory, $apply);
        } finally {
            if ($apply) {
                $wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)', $lockName));
            }
        }
    }

    private function validate(array $data, string $directory): array
    {
        $rows = $data['additions'] ?? null;
        $oldReferences = $data['existing_references'] ?? null;
        $duplicates = $data['repeat_references'] ?? null;
        if (($data['version'] ?? null) !== 1 || ! is_array($rows) || $rows === []
            || ! is_array($oldReferences) || ! is_array($duplicates)
            || count($rows) !== ($data['counts']['ADD_IF_ABSENT'] ?? null)
            || count($oldReferences) !== ($data['counts']['PRESERVE_BASELINE_REFERENCE'] ?? null)) {
            throw new RuntimeException('The audited catalogue payload is incomplete.');
        }

        $ids = [];
        $found = [];
        $verifiedAssets = [];
        $mediaRoot = realpath($directory . '/media');
        if ($mediaRoot === false) {
            throw new RuntimeException('The reviewed media folder is missing.');
        }
        foreach ($rows as $row) {
            $source = $row['row'] ?? 0;
            $id = sprintf('rosa-workbook-row-%04d', (int) $source);
            $slug = sprintf('workbook-row-%04d', (int) $source);
            $media = $row['media'] ?? '';
            $expectedHash = $row['sha256'] ?? '';
            if (! is_int($source) || $source < 2 || ($row['id'] ?? '') !== $id || ($row['slug'] ?? '') !== $slug
                || isset($ids[$id]) || ! in_array($row['family'] ?? '', self::FAMILIES, true)
                || ! preg_match('~\A[A-Za-z0-9+./ -]{1,60}\z~', $row['code'] ?? '')
                || ! is_string($row['name'] ?? null) || trim($row['name']) === ''
                || ! is_string($row['description'] ?? null) || trim($row['description']) === ''
                || ! is_array($row['configuration'] ?? null)
                || ! preg_match('~\Amedia/catalogue-workbook/[-a-z0-9_./]+\.(?:avif|webp|png|jpg|jpeg)\z~i', $media)
                || in_array('..', explode('/', $media), true)
                || ! preg_match('/\A[a-f0-9]{64}\z/', $expectedHash)) {
                throw new RuntimeException('Invalid audited product at workbook row ' . $source);
            }
            foreach ($row['configuration'] as $label => $value) {
                if (! in_array($label, self::ATTRIBUTES, true) || ! is_string($value) || trim($value) === '') {
                    throw new RuntimeException('Invalid configuration at workbook row ' . $source);
                }
            }

            if (! isset($verifiedAssets[$media])) {
                $path = realpath($directory . '/' . $media);
                $checksum = $path !== false && str_starts_with($path, $mediaRoot . DIRECTORY_SEPARATOR)
                    && is_readable($path) && is_file($path) ? hash_file('sha256', $path) : false;
                if (! is_string($checksum)) {
                    throw new RuntimeException('Missing reviewed image at workbook row ' . $source);
                }
                $verifiedAssets[$media] = $checksum;
            }
            if (! hash_equals($verifiedAssets[$media], $expectedHash)) {
                throw new RuntimeException('Image checksum mismatch at workbook row ' . $source);
            }

            $ids[$id] = true;
            $found[$row['code']][] = $source;
        }
        if (array_filter($found, static fn (array $group): bool => count($group) > 1) !== $duplicates) {
            throw new RuntimeException('Repeated references differ from the audited groups.');
        }
        foreach ($oldReferences as $reference) {
            if (! in_array($reference['family'] ?? '', self::FAMILIES, true)
                || ! preg_match('~\A[A-Za-z0-9+./ -]{1,60}\z~', $reference['code'] ?? '')) {
                throw new RuntimeException('The protected baseline reference list is invalid.');
            }
        }

        return $rows;
    }

    private function inventory(): array
    {
        global $wpdb;
        $keys = [CatalogueImporter::PRODUCT_ID_META, CatalogueImporter::PRIMARY_CODE_META, '_sku'];
        $sql = $wpdb->prepare(
            "SELECT p.ID, p.post_parent, p.post_name, m.meta_key, m.meta_value
             FROM {$wpdb->posts} AS p LEFT JOIN {$wpdb->postmeta} AS m
               ON m.post_id = p.ID AND m.meta_key IN (%s,%s,%s)
             WHERE p.post_type IN ('product','product_variation')",
            ...$keys
        );
        $records = $wpdb->get_results($sql, ARRAY_A);
        if (! is_array($records) || $wpdb->last_error !== '') {
            throw new RuntimeException('The existing WooCommerce inventory could not be read.');
        }

        $identities = [];
        $slugs = [];
        $references = [];
        $parents = [];
        foreach ($records as $entry) {
            $productId = (int) $entry['ID'];
            $parentId = (int) $entry['post_parent'];
            $parents[$productId] = $parentId > 0 ? $parentId : $productId;
            if ($parentId === 0 && $entry['post_name'] !== '') {
                $slugs[$entry['post_name']][$productId] = true;
            }
            $value = (string) $entry['meta_value'];
            if ($value === '') {
                continue;
            }
            if ($entry['meta_key'] === CatalogueImporter::PRODUCT_ID_META) {
                $identities[$value][$productId] = true;
            } else {
                $references[strtolower($value)][$productId] = true;
            }
        }

        return [$identities, $slugs, $references, $parents];
    }

    private function process(array $rows, array $data, string $directory, bool $apply): array
    {
        [$identities, $slugs, $references, $parents] = $this->inventory();
        $familyTerms = [];
        foreach (self::FAMILIES as $family) {
            $term = get_term_by('slug', $family, 'product_cat');
            if (! $term instanceof WP_Term) {
                throw new RuntimeException('The target store is missing the existing family ' . $family . '.');
            }
            $familyTerms[$family] = (int) $term->term_id;
        }

        $baselineMissing = [];
        foreach ($data['existing_references'] as $reference) {
            $inFamily = false;
            foreach (array_keys($references[strtolower($reference['code'])] ?? []) as $productId) {
                if (has_term($familyTerms[$reference['family']], 'product_cat', $parents[$productId])) {
                    $inFamily = true;
                    break;
                }
            }
            if (! $inFamily) {
                $baselineMissing[] = $reference['code'];
            }
        }
        if ($baselineMissing !== []) {
            WP_CLI::warning(count($baselineMissing) . ' known baseline references were not found in their expected families: '
                . implode(', ', array_slice($baselineMissing, 0, 20)) . (count($baselineMissing) > 20 ? ', …' : ''));
        }

        $repeatOwners = [];
        $rowsByNumber = array_column($rows, null, 'row');
        foreach ($data['repeat_references'] as $code => $group) {
            $key = strtolower($code);
            foreach ($group as $number) {
                $rowId = $rowsByNumber[$number]['id'];
                $repeatOwners[$key] = ($repeatOwners[$key] ?? []) + ($identities[$rowId] ?? []);
            }
        }

        $counts = ['available' => 0, 'added' => 0, 'already_present' => 0, 'conflicting_reference' => 0, 'baseline_missing' => count($baselineMissing)];
        $mediaIds = [];
        foreach ($rows as $row) {
            $key = strtolower($row['code']);
            if (isset($identities[$row['id']])) {
                $counts['already_present']++;
                continue;
            }

            $occupants = $references[$key] ?? [];
            if (isset($slugs[$row['slug']]) || array_diff_key($occupants, $repeatOwners[$key] ?? []) !== []) {
                $counts['conflicting_reference']++;
                WP_CLI::log('Preserved existing WordPress record for workbook row ' . $row['row'] . ' (' . $row['code'] . ').');
                continue;
            }

            $counts['available']++;
            if (! $apply) {
                continue;
            }
            $media = $row['media'];
            if (! isset($mediaIds[$media])) {
                $mediaIds[$media] = CatalogueImporter::ensureMediaFile('/' . $media, $directory . '/media');
                $imageId = $mediaIds[$media];
                $original = $imageId > 0 ? wp_get_original_image_path($imageId) : false;
                if (! is_string($original) || ! is_file($original)
                    || hash_file('sha256', $original) !== $row['sha256']) {
                    throw new RuntimeException('WordPress could not retain the reviewed image for workbook row ' . $row['row']);
                }
            }
            $imageId = $mediaIds[$media];

            $product = new WC_Product_Simple();
            $product->set_name($row['name']);
            $product->set_slug($row['slug']);
            $product->set_description($row['description']);
            $product->set_short_description($row['description']);
            $product->set_category_ids([$familyTerms[$row['family']]]);
            $product->set_catalog_visibility('visible');
            $product->set_status('publish');
            $product->set_image_id($imageId);
            $product->set_attributes($this->attributes($row['configuration']));
            if ($occupants === [] && wc_get_product_id_by_sku($row['code']) === 0) {
                $product->set_sku($row['code']);
            }

            $product->update_meta_data(CatalogueImporter::PRODUCT_ID_META, $row['id']);
            $product->update_meta_data(CatalogueImporter::PRIMARY_CODE_META, $row['code']);
            $product->update_meta_data('_rosa_workbook_configuration', implode(' · ', $row['configuration']));
            $productId = $product->save();
            if ($productId <= 0) {
                throw new RuntimeException('WooCommerce could not save workbook row ' . $row['row']);
            }

            $references[$key][$productId] = true;
            if (isset($data['repeat_references'][$row['code']])) {
                $repeatOwners[$key][$productId] = true;
            }
            $counts['added']++;
            if ($counts['added'] % 50 === 0) {
                WP_CLI::log('Added ' . $counts['added'] . ' rows.');
            }
        }

        return $counts;
    }

    private function attributes(array $configuration): array
    {
        $result = [];
        foreach ($configuration as $label => $value) {
            $attribute = new WC_Product_Attribute();
            $attribute->set_name($label);
            $attribute->set_options([$value]);
            $attribute->set_position(count($result));
            $attribute->set_visible(true);
            $attribute->set_variation(false);
            $result[] = $attribute;
        }
        return $result;
    }
}

try {
    $mode = getenv('ROSA_WORKBOOK_RELEASE_MODE') ?: 'preview';
    if (! in_array($mode, ['preview', 'apply'], true)) {
        throw new RuntimeException('Use preview or apply mode.');
    }
    $report = (new RosaWorkbookRelease())->run(__DIR__, $mode === 'apply');
} catch (Throwable $error) {
    WP_CLI::error($error->getMessage());
}
WP_CLI::success($mode . ' ' . wp_json_encode($report, JSON_UNESCAPED_SLASHES));
