<?php

declare(strict_types=1);

namespace RosaMedical\Core\Catalogue;

/**
 * Applies narrow, source-verified identity corrections to legacy Rosa records.
 *
 * This is intentionally opt-in and separate from routine imports. It refuses
 * to overwrite products whose title, slug, reference set, or image ownership
 * no longer matches the audited pre-migration state.
 */
final class CatalogueSourceReconciler
{
    public const LEGACY_ALIAS_TARGET_META = '_rosa_legacy_alias_to_product_id';
    public const LEGACY_ALIAS_REFERENCE_META = '_rosa_legacy_alias_reference';
    public const LEGACY_ALIAS_VARIATIONS_META = '_rosa_legacy_alias_variations';

    /** @return array{actions: list<array<string, mixed>>, blocked: list<string>} */
    public static function preview(): array
    {
        return self::buildPlan();
    }

    /** @return array{renamed: int, linkedLegacy: int, repairedVariationMedia: int, repairedVariationAttributes: int, archivedDuplicates: int, mergedParents: int, productIds: list<int>} */
    public static function apply(string $mediaRoot, ?callable $logger = null): array
    {
        if ($mediaRoot === '' || ! is_dir($mediaRoot)) {
            throw new \RuntimeException('A readable product media root is required for source reconciliation.');
        }

        $plan = self::buildPlan();
        if ($plan['blocked'] !== []) {
            throw new \RuntimeException("Source reconciliation stopped; no records were changed:\n" . implode("\n", $plan['blocked']));
        }

        // Scissors product identities swap public slugs in pairs. Temporarily
        // free the existing slugs before assigning their verified targets so
        // WordPress does not silently append "-2" to one of the product URLs.
        foreach ($plan['actions'] as $action) {
            if (! in_array((string) ($action['type'] ?? ''), ['correct-parent', 'finalize-parent-slug'], true)) {
                continue;
            }
            $productId = (int) ($action['productId'] ?? 0);
            $product = $productId > 0 ? wc_get_product($productId) : null;
            if (! $product instanceof \WC_Product) {
                throw new \RuntimeException("Source reconciliation lost product {$productId}; no further records were changed.");
            }
            $product->set_slug('rosa-source-reconciliation-' . $productId);
            $product->save();
        }

        $renamed = 0;
        $linkedLegacy = 0;
        $repairedVariationMedia = 0;
        $repairedVariationAttributes = 0;
        $archivedDuplicates = 0;
        $mergedParents = 0;
        $productIds = [];
        foreach ($plan['actions'] as $action) {
            $type = (string) ($action['type'] ?? '');
            $productId = (int) ($action['productId'] ?? 0);
            $product = $productId > 0 ? wc_get_product($productId) : null;
            if (! $product instanceof \WC_Product) {
                throw new \RuntimeException("Source reconciliation lost product {$productId}; no further records were changed.");
            }

            if ($type === 'repair-scissors-page-two-variation-attributes') {
                foreach (($action['variations'] ?? []) as $variationAction) {
                    $variationId = (int) ($variationAction['variationId'] ?? 0);
                    $codeEntry = $variationAction['codeEntry'] ?? null;
                    $variation = $variationId > 0 ? wc_get_product($variationId) : null;
                    if (! $variation instanceof \WC_Product_Variation || ! is_array($codeEntry)
                        || (int) $variation->get_parent_id() !== $productId) {
                        throw new \RuntimeException("Unable to repair a verified page-2 variation for {$action['canonicalId']}; stop and inspect the group before retrying.");
                    }
                    $variation->set_attributes([
                        'size' => (string) ($codeEntry['size'] ?? ''),
                        'direction' => (string) ($codeEntry['direction'] ?? ''),
                        'blade-configuration' => (string) ($codeEntry['bladeConfiguration'] ?? ''),
                    ]);
                    $variation->save();
                    delete_post_meta($variationId, 'attribute_blade_configuration');
                    $repairedVariationAttributes++;
                    $productIds[] = $productId;
                }
                if ($product instanceof \WC_Product_Variable) {
                    \WC_Product_Variable::sync($productId);
                }
                if ($logger) {
                    $logger("Repaired the known pre-taxonomy blade-configuration key mismatch for {$action['canonicalId']}.");
                }
                continue;
            }

            if (in_array($type, ['merge-scissors-page-two-group', 'merge-scissors-page-three-group'], true)) {
                $target = $action['target'];
                $mediaRoot = rtrim($mediaRoot, '/');
                $parentImageId = self::sourceImageId($target, $mediaRoot);
                if ($parentImageId <= 0) {
                    throw new \RuntimeException("Unable to load the reviewed source image for {$action['canonicalId']}; no product records in this group were changed.");
                }

                $targetSlug = (string) $target['slug'];
                $oldKeeperSlug = (string) get_post_field('post_name', $productId);
                $legacySourceIds = array_values(array_unique(array_map(
                    static fn (array $sourceParent): string => (string) ($sourceParent['canonicalId'] ?? ''),
                    $action['sourceParents'] ?? []
                )));
                sort($legacySourceIds, SORT_STRING);
                update_post_meta($productId, '_rosa_legacy_source_parent_ids', $legacySourceIds);
                $product->set_slug('rosa-source-reconciliation-' . $productId);
                $product->save();
                $product->set_name((string) $target['name']);
                $product->set_slug($targetSlug);
                $product->set_image_id($parentImageId);
                $product->set_attributes(self::variationProductAttributes($target));
                $product->save();
                self::rememberOldSlug($productId, $oldKeeperSlug);
                update_post_meta($productId, CatalogueImporter::PRODUCT_ID_META, (string) $target['id']);
                update_post_meta($productId, CatalogueImporter::PRIMARY_CODE_META, (string) $target['code']);

                foreach (($action['variations'] ?? []) as $variationAction) {
                    $variationId = (int) ($variationAction['variationId'] ?? 0);
                    $variation = $variationId > 0 ? wc_get_product($variationId) : null;
                    $codeEntry = $variationAction['codeEntry'] ?? null;
                    if (! $variation instanceof \WC_Product_Variation || ! is_array($codeEntry)) {
                        throw new \RuntimeException("Unable to load a reviewed page-2 variation for {$action['canonicalId']}; stop and inspect the group before retrying.");
                    }

                    $variation->set_parent_id($productId);
                    $variationAttributes = [];
                    foreach ([
                        'size' => 'size',
                        'direction' => 'direction',
                        'bladeConfiguration' => 'blade-configuration',
                        'pointStyle' => 'point-style',
                        'figure' => 'figure',
                        'tipDiameter' => 'tip-diameter',
                        'catalogueOption' => 'catalogue-option',
                        'shaftLength' => 'shaft-length',
                    ] as $sourceKey => $attributeKey) {
                        $value = trim((string) ($codeEntry[$sourceKey] ?? ''));
                        if ($value !== '') {
                            $variationAttributes[$attributeKey] = $value;
                        }
                    }
                    $variation->set_attributes($variationAttributes);

                    $variationImageId = $parentImageId;
                    $variationMediaPath = (string) ($codeEntry['mediaFallbackPath'] ?? $codeEntry['mediaPath'] ?? '');
                    if ($variationMediaPath !== '') {
                        $variationImageId = CatalogueImporter::ensureMediaFile(
                            $variationMediaPath,
                            $mediaRoot,
                            (string) ($codeEntry['mediaPath'] ?? '') ?: null
                        );
                    }
                    if ($variationImageId <= 0) {
                        throw new \RuntimeException("Unable to load the reviewed image for variation {$variation->get_sku()}; stop and inspect the group before retrying.");
                    }
                    $variation->set_image_id($variationImageId);
                    $variation->save();
                    $productIds[] = $productId;
                }

                foreach (($action['sourceParents'] ?? []) as $sourceParent) {
                    $sourceParentId = (int) ($sourceParent['productId'] ?? 0);
                    if ($sourceParentId <= 0 || $sourceParentId === $productId) {
                        continue;
                    }
                    $legacyParent = wc_get_product($sourceParentId);
                    if (! $legacyParent instanceof \WC_Product_Variable) {
                        throw new \RuntimeException("Unable to load verified legacy parent {$sourceParentId}; inspect this group before retrying.");
                    }

                    $sourceVariations = [];
                    foreach (($sourceParent['variationIds'] ?? []) as $sourceVariation) {
                        $sourceVariations[] = [
                            'variationId' => (int) ($sourceVariation['variationId'] ?? 0),
                            'sku' => (string) ($sourceVariation['sku'] ?? ''),
                        ];
                    }
                    update_post_meta($sourceParentId, self::LEGACY_ALIAS_TARGET_META, (string) $productId);
                    update_post_meta($sourceParentId, self::LEGACY_ALIAS_REFERENCE_META, '');
                    update_post_meta($sourceParentId, self::LEGACY_ALIAS_VARIATIONS_META, $sourceVariations);
                    update_post_meta($sourceParentId, '_rosa_legacy_alias_source_id', (string) ($sourceParent['canonicalId'] ?? ''));
                    self::rememberOldSlug($productId, (string) ($sourceParent['slug'] ?? ''));
                    $legacyParent->set_status('draft');
                    $legacyParent->set_catalog_visibility('hidden');
                    $legacyParent->set_sku('');
                    $legacyParent->set_slug('rosa-legacy-scissors-' . $sourceParentId);
                    $legacyParent->save();
                    $mergedParents++;
                    $productIds[] = $sourceParentId;
                }

                if ($product instanceof \WC_Product_Variable) {
                    \WC_Product_Variable::sync($productId);
                }
                $renamed++;
                $productIds[] = $productId;
                if ($logger) {
                    $logger("Merged the printed Scissors page-2 configuration group {$action['canonicalId']} without deleting parent, variation, or image records.");
                }
                continue;
            }

            if ($type === 'repair-variation-media') {
                $target = $action['target'];
                foreach ($product->get_children() as $variationId) {
                    $variation = wc_get_product((int) $variationId);
                    if (! $variation instanceof \WC_Product_Variation) {
                        continue;
                    }
                    $codeEntry = self::catalogueCode($target, trim((string) $variation->get_sku()));
                    if ($codeEntry === null || empty($codeEntry['mediaPath'])) {
                        continue;
                    }
                    $expectedImageId = CatalogueImporter::ensureMediaFile(
                        (string) ($codeEntry['mediaFallbackPath'] ?? $codeEntry['mediaPath']),
                        $mediaRoot,
                        (string) $codeEntry['mediaPath']
                    );
                    $currentImageId = (int) $variation->get_image_id();
                    $currentSource = $currentImageId > 0
                        ? (string) get_post_meta($currentImageId, CatalogueImporter::SOURCE_PATH_META, true)
                        : '';
                    if ($expectedImageId <= 0 || $currentImageId === $expectedImageId
                        || ($currentImageId > 0 && ! str_starts_with($currentSource, '/media/catalogue-preview/'))) {
                        continue;
                    }
                    $variation->set_image_id($expectedImageId);
                    $variation->save();
                    $repairedVariationMedia++;
                    $productIds[] = $productId;
                    if ($logger) {
                        $logger("Repaired source-owned image for verified variation {$variation->get_sku()} on product {$productId}.");
                    }
                }
                continue;
            }

            if ($type === 'correct-title') {
                $target = $action['target'];
                $product->set_name((string) $target['name']);
                $product->save();
                $renamed++;
                $productIds[] = $productId;
                if ($logger) {
                    $logger("Updated reviewed product title for {$action['canonicalId']} without changing its URL or media.");
                }
                continue;
            }

            if ($type === 'correct-parent' || $type === 'finalize-parent-slug') {
                $target = $action['target'];
                $oldImageId = (int) $product->get_image_id();
                $newImageId = self::sourceImageId($target, $mediaRoot);
                $product->set_name((string) $target['name']);
                $product->set_slug((string) $target['slug']);
                if ($newImageId > 0) {
                    $product->set_image_id($newImageId);
                }
                $product->save();
                self::rememberOldSlug($productId, (string) $action['fromSlug']);

                foreach ($product->get_children() as $variationId) {
                    $variation = wc_get_product((int) $variationId);
                    if (! $variation instanceof \WC_Product_Variation) {
                        continue;
                    }
                    $code = trim((string) $variation->get_sku());
                    $codeEntry = self::catalogueCode($target, $code);
                    if ($codeEntry === null || empty($codeEntry['mediaPath'])) {
                        if ((int) $variation->get_image_id() === $oldImageId && $newImageId > 0) {
                            $variation->set_image_id($newImageId);
                            $variation->save();
                        }
                        continue;
                    }

                    $variationImageId = CatalogueImporter::ensureMediaFile(
                        (string) ($codeEntry['mediaFallbackPath'] ?? $codeEntry['mediaPath']),
                        $mediaRoot,
                        (string) $codeEntry['mediaPath']
                    );
                    if ($variationImageId > 0 && ((int) $variation->get_image_id() === $oldImageId || (int) $variation->get_image_id() === 0)) {
                        $variation->set_image_id($variationImageId);
                        $variation->save();
                    }
                }

                update_post_meta($productId, CatalogueImporter::PRIMARY_CODE_META, (string) $target['code']);
                $renamed++;
                $productIds[] = $productId;
                if ($logger) {
                    $logger("Corrected audited catalogue title/slug/media for product {$productId} ({$target['name']}).");
                }
                continue;
            }

            if ($type === 'link-legacy-parent') {
                $target = $action['target'];
                $imageId = self::sourceImageId($target, $mediaRoot);
                if ($imageId > 0) {
                    $product->set_image_id($imageId);
                }
                $product->set_name((string) $target['name']);
                $product->set_slug((string) $target['slug']);
                $product->save();
                update_post_meta($productId, CatalogueImporter::PRODUCT_ID_META, (string) $target['id']);
                update_post_meta($productId, CatalogueImporter::PRIMARY_CODE_META, (string) $target['code']);
                self::rememberOldSlug($productId, (string) $action['fromSlug']);

                foreach ($product->get_children() as $variationId) {
                    $variation = wc_get_product((int) $variationId);
                    if (! $variation instanceof \WC_Product_Variation) {
                        continue;
                    }
                    $codeEntry = self::catalogueCode($target, trim((string) $variation->get_sku()));
                    if ($codeEntry === null || empty($codeEntry['mediaPath'])) {
                        continue;
                    }
                    $variationImageId = CatalogueImporter::ensureMediaFile(
                        (string) ($codeEntry['mediaFallbackPath'] ?? $codeEntry['mediaPath']),
                        $mediaRoot,
                        (string) $codeEntry['mediaPath']
                    );
                    $currentImageId = (int) $variation->get_image_id();
                    $currentSource = $currentImageId > 0
                        ? (string) get_post_meta($currentImageId, CatalogueImporter::SOURCE_PATH_META, true)
                        : '';
                    if ($variationImageId > 0 && ($currentImageId === 0
                        || ($currentImageId !== $variationImageId && str_starts_with($currentSource, '/media/catalogue-preview/')))) {
                        $variation->set_image_id($variationImageId);
                        $variation->save();
                    }
                }

                if ($product instanceof \WC_Product_Variable) {
                    \WC_Product_Variable::sync($productId);
                }
                $linkedLegacy++;
                $productIds[] = $productId;
                if ($logger) {
                    $logger("Linked verified legacy Scissors parent {$productId} to canonical identity {$target['id']}.");
                }
                continue;
            }

            if ($type === 'archive-duplicate') {
                $targetIds = self::parentIdsForCanonical((string) $action['targetCanonicalId']);
                if (count($targetIds) !== 1) {
                    throw new \RuntimeException('The verified target for the duplicate Knife record is not unique.');
                }
                $product->set_status('draft');
                $product->set_catalog_visibility('hidden');
                $product->set_sku('');
                $product->save();
                update_post_meta($productId, self::LEGACY_ALIAS_TARGET_META, (string) $targetIds[0]);
                update_post_meta($productId, self::LEGACY_ALIAS_REFERENCE_META, (string) $action['reference']);
                $archivedDuplicates++;
                $productIds[] = $productId;
                if ($logger) {
                    $logger("Archived duplicate public Knife listing {$productId} without deleting its record or media.");
                }
            }
        }

        foreach (array_unique($productIds) as $productId) {
            if (function_exists('wc_delete_product_transients')) {
                wc_delete_product_transients((int) $productId);
            }
            if (function_exists('clean_post_cache')) {
                clean_post_cache((int) $productId);
            }
        }

        return [
            'renamed' => $renamed,
            'linkedLegacy' => $linkedLegacy,
            'repairedVariationMedia' => $repairedVariationMedia,
            'repairedVariationAttributes' => $repairedVariationAttributes,
            'archivedDuplicates' => $archivedDuplicates,
            'mergedParents' => $mergedParents,
            'productIds' => array_values(array_unique($productIds)),
        ];
    }

    /** @return array{actions: list<array<string, mixed>>, blocked: list<string>} */
    private static function buildPlan(): array
    {
        $dataset = CatalogueImporter::getCanonicalDataset();
        $canonical = [];
        foreach (($dataset['products'] ?? []) as $entry) {
            $canonical[(string) ($entry['id'] ?? '')] = $entry;
        }

        $actions = [];
        $blocked = [];
        self::planScissorsSourceGroupMerges($canonical, $actions, $blocked, 3, 'merge-scissors-page-two-group', 'Scissors page 2');
        self::planScissorsSourceGroupMerges($canonical, $actions, $blocked, 4, 'merge-scissors-page-three-group', 'Scissors page 3');
        $renames = [
            'product-scissors-iris-super-cut-straight' => ['Iris Scissors', 'iris-scissors-super-cut-straight', 'scissors-iris-super-cut-straight.webp'],
            'product-scissors-iris-super-cut-curved' => ['Iris Scissors', 'iris-scissors-super-cut-curved', 'scissors-iris-super-cut-curved.webp'],
            'product-scissors-iris-tungsten-carbide-straight' => ['Iris Scissors', 'iris-scissors-tungsten-carbide-straight', 'scissors-iris-tungsten-carbide-straight.webp'],
            'product-scissors-iris-tungsten-carbide-curved' => ['Iris Scissors', 'iris-scissors-tungsten-carbide-curved', 'scissors-iris-tungsten-carbide-curved.webp'],
            'product-scissors-stevens-regular-straight' => ['Stevens Scissors', 'stevens-scissors-regular-straight', 'scissors-stevens-regular-straight.webp'],
            'product-scissors-stevens-regular-curved' => ['Stevens Scissors', 'stevens-scissors-regular-curved', 'scissors-stevens-regular-curved.webp'],
            'product-scissors-stevens-super-cut-straight' => ['Stevens Scissors', 'stevens-scissors-super-cut-straight', 'scissors-stevens-super-cut-straight.webp'],
            'product-scissors-stevens-super-cut-curved' => ['Stevens Scissors', 'stevens-scissors-super-cut-curved', 'scissors-stevens-super-cut-curved.webp'],
            'product-scissors-stevens-tungsten-carbide-straight' => ['Stevens Scissors', 'stevens-scissors-tungsten-carbide-straight', 'scissors-stevens-tungsten-carbide-straight.webp'],
            'product-scissors-stevens-tungsten-carbide-curved' => ['Stevens Scissors', 'stevens-scissors-tungsten-carbide-curved', 'scissors-stevens-tungsten-carbide-curved.webp'],
        ];

        foreach ($renames as $canonicalId => [$oldName, $oldSlug, $oldImage]) {
            $target = $canonical[$canonicalId] ?? null;
            if (! is_array($target)) {
                $blocked[] = "Missing canonical target {$canonicalId} for a verified Scissors correction.";
                continue;
            }
            $ids = self::parentIdsForCanonical($canonicalId);
            if ($ids === []) {
                continue;
            }
            if (count($ids) !== 1) {
                $blocked[] = "{$canonicalId}: expected one existing parent, found " . count($ids) . '.';
                continue;
            }
            $productId = $ids[0];
            $product = wc_get_product($productId);
            if (! $product instanceof \WC_Product) {
                $blocked[] = "{$canonicalId}: existing parent {$productId} could not be loaded.";
                continue;
            }
            $currentCodes = self::productCodes($product);
            $targetCodes = self::targetCodes($target);
            $currentSlug = (string) get_post_field('post_name', $productId);
            $currentImagePath = self::imageSourcePath($product);
            $targetImagePath = self::targetImageSourcePath($target);
            $alreadyCorrect = $product->get_name() === (string) $target['name']
                && $currentSlug === (string) $target['slug']
                && $currentCodes === $targetCodes
                && ($currentImagePath === $targetImagePath || $targetImagePath === '');
            if ($alreadyCorrect) {
                continue;
            }

            // Recover a previous interrupted migration from the known Woo
            // slug collision behavior; only the generated "-2" case is
            // accepted, and the rest of the source identity must match.
            if ($product->get_name() === (string) $target['name']
                && $currentSlug === (string) $target['slug'] . '-2'
                && $currentCodes === $targetCodes
                && $currentImagePath === $targetImagePath) {
                $actions[] = [
                    'type' => 'finalize-parent-slug',
                    'canonicalId' => $canonicalId,
                    'productId' => $productId,
                    'fromSlug' => $oldSlug,
                    'target' => $target,
                ];
                continue;
            }

            $oldImagePath = '/media/catalogue-preview/scissors/' . $oldImage;
            if ($product->get_name() !== $oldName || $currentSlug !== $oldSlug || $currentCodes !== $targetCodes) {
                $blocked[] = "{$canonicalId}: existing title, URL, or SKU set was edited; expected the audited pre-correction state.";
                continue;
            }
            if ($currentImagePath !== $oldImagePath && $currentImagePath !== $targetImagePath) {
                $blocked[] = "{$canonicalId}: current featured image is not the audited source asset; leaving it for manual review.";
                continue;
            }
            $actions[] = [
                'type' => 'correct-parent',
                'canonicalId' => $canonicalId,
                'productId' => $productId,
                'fromName' => $oldName,
                'fromSlug' => $oldSlug,
                'target' => $target,
            ];
        }

        self::planVerifiedPageFourTitles($canonical, $actions, $blocked);
        self::planVerifiedFergusonConfigurationImages($canonical, $actions, $blocked);
        self::planLegacyStevensRegular($canonical, $actions, $blocked);
        self::planDuplicateKnife($canonical, $actions, $blocked);

        return ['actions' => $actions, 'blocked' => $blocked];
    }

    /**
     * Collapse the earlier size-only Scissors page-2 Woo parents into the six
     * source-supported products. The plan is intentionally strict: every old
     * parent, exact reference, image, and prior variation shape must still be
     * source-owned before any identity is reparented.
     *
     * @param array<string, array<string, mixed>> $canonical
     * @param list<array<string, mixed>> $actions
     * @param list<string> $blocked
     */
    private static function planScissorsSourceGroupMerges(
        array $canonical,
        array &$actions,
        array &$blocked,
        int $physicalPage,
        string $actionType,
        string $pageLabel
    ): void
    {
        $blockedBefore = count($blocked);
        $targets = array_values(array_filter(
            $canonical,
            static fn (array $product): bool => str_contains((string) ($product['mediaSourceUrl'] ?? ''), 'rosa-scissors-catalogue.pdf#page=' . $physicalPage)
        ));
        if ($targets === []) {
            return;
        }

        foreach ($targets as $target) {
            $canonicalId = (string) ($target['id'] ?? '');
            $legacyParents = is_array($target['legacyParents'] ?? null) ? $target['legacyParents'] : [];
            $catalogueCodes = is_array($target['catalogueCodes'] ?? null) ? $target['catalogueCodes'] : [];
            if ($canonicalId === '' || $legacyParents === [] || $catalogueCodes === []) {
                $blocked[] = "{$pageLabel} grouping: canonical target is missing its reviewed legacy-parent or reference mapping.";
                continue;
            }

            $sourceCodeGroups = [];
            foreach ($catalogueCodes as $codeEntry) {
                $code = trim((string) ($codeEntry['code'] ?? ''));
                $legacyId = trim((string) ($codeEntry['legacyParentId'] ?? ''));
                if ($code === '' || $legacyId === '' || ! isset($codeEntry['size'], $codeEntry['direction'])) {
                    $blocked[] = "{$canonicalId}: reviewed reference is missing its source parent, size, or direction.";
                    continue 2;
                }
                $sourceCodeGroups[$legacyId][$code] = $codeEntry;
            }

            $targetParentIds = self::parentIdsForCanonical($canonicalId);
            if (count($targetParentIds) > 1) {
                $blocked[] = "{$canonicalId}: more than one parent already claims the final canonical identity.";
                continue;
            }

            $completedParent = count($targetParentIds) === 1 ? wc_get_product($targetParentIds[0]) : null;
            if ($completedParent instanceof \WC_Product_Variable) {
                $completedSourceIds = array_map('strval', (array) get_post_meta($completedParent->get_id(), '_rosa_legacy_source_parent_ids', true));
                $expectedLegacyIds = array_values(array_map(static fn (array $parent): string => (string) ($parent['id'] ?? ''), $legacyParents));
                sort($completedSourceIds, SORT_STRING);
                sort($expectedLegacyIds, SORT_STRING);
                if ($completedParent->get_status() === 'publish'
                    && $completedParent->get_name() === (string) ($target['name'] ?? '')
                    && (string) get_post_field('post_name', $completedParent->get_id()) === (string) ($target['slug'] ?? '')
                    && self::productCodes($completedParent) === self::targetCodes($target)
                    && self::imageSourcePath($completedParent) === self::targetImageSourcePath($target)
                    && $completedSourceIds === $expectedLegacyIds
                    && self::scissorsLegacyAliasesComplete($completedParent->get_id(), $legacyParents, $sourceCodeGroups)) {
                    $repairEntries = self::scissorsVariationAttributeRepairs($completedParent, $target, $blocked);
                    if ($repairEntries === null) {
                        continue;
                    }
                    if ($repairEntries !== []) {
                        $actions[] = [
                            'type' => 'repair-scissors-page-two-variation-attributes',
                            'canonicalId' => $canonicalId,
                            'productId' => (int) $completedParent->get_id(),
                            'target' => $target,
                            'variations' => $repairEntries,
                        ];
                    }
                    continue;
                }
            }

            $sourceParents = [];
            $variations = [];
            $missingSourceParents = [];
            $sourceParentIds = [];
            foreach ($legacyParents as $legacyParent) {
                $legacyId = trim((string) ($legacyParent['id'] ?? ''));
                $parentMatches = $legacyId !== '' ? self::parentIdsForCanonical($legacyId) : [];
                if (count($parentMatches) !== 1) {
                    $missingSourceParents[] = $legacyId;
                    continue;
                }

                $legacyProductId = $parentMatches[0];
                $legacyProduct = wc_get_product($legacyProductId);
                if (! $legacyProduct instanceof \WC_Product_Variable) {
                    $blocked[] = "{$canonicalId}: legacy parent {$legacyId} is no longer a variable product.";
                    continue 2;
                }
                $expectedCodes = array_keys($sourceCodeGroups[$legacyId] ?? []);
                sort($expectedCodes, SORT_STRING);
                $currentCodes = self::productCodes($legacyProduct);
                if ($legacyProduct->get_status() !== 'publish'
                    || $legacyProduct->get_name() !== (string) ($legacyParent['name'] ?? '')
                    || (string) get_post_field('post_name', $legacyProductId) !== (string) ($legacyParent['slug'] ?? '')
                    || $expectedCodes === [] || $currentCodes !== $expectedCodes) {
                    $blocked[] = "{$canonicalId}: legacy parent {$legacyId} title, URL, status, or reference set has changed; leaving the group for manual review.";
                    continue 2;
                }

                $legacyImagePath = self::imageSourcePath($legacyProduct);
                $legacyAssetId = trim((string) ($legacyParent['mediaAssetId'] ?? ''));
                $legacyImageNames = $legacyAssetId !== ''
                    ? [$legacyAssetId . '.webp', $legacyAssetId . '.avif']
                    : [];
                if ($legacyImagePath === '' || ! in_array(basename($legacyImagePath), $legacyImageNames, true)) {
                    $blocked[] = "{$canonicalId}: legacy parent {$legacyId} no longer has its audited source-owned image.";
                    continue 2;
                }

                $variationIds = [];
                foreach ($expectedCodes as $code) {
                    $variationId = function_exists('wc_get_product_id_by_sku') ? (int) wc_get_product_id_by_sku($code) : 0;
                    $variation = $variationId > 0 ? wc_get_product($variationId) : null;
                    $codeEntry = $sourceCodeGroups[$legacyId][$code] ?? null;
                    if (! $variation instanceof \WC_Product_Variation || ! is_array($codeEntry)
                        || (int) $variation->get_parent_id() !== $legacyProductId
                        || $variation->get_status() !== 'publish') {
                        $blocked[] = "{$canonicalId}: source variation {$code} is missing, unpublished, or no longer belongs to legacy parent {$legacyId}.";
                        continue 3;
                    }

                    $attributes = $variation->get_attributes();
                    $currentSize = (string) ($attributes['size'] ?? $attributes['pa_size'] ?? '');
                    $otherAttributeNames = array_values(array_diff(array_keys($attributes), ['size', 'pa_size']));
                    if ($currentSize !== (string) ($codeEntry['size'] ?? '') || $otherAttributeNames !== []) {
                        $blocked[] = "{$canonicalId}: source variation {$code} attributes differ from the reviewed pre-merge state.";
                        continue 3;
                    }
                    $variationImageId = (int) $variation->get_image_id();
                    if ($variationImageId > 0) {
                        $variationImagePath = (string) get_post_meta($variationImageId, CatalogueImporter::SOURCE_PATH_META, true);
                        if ($variationImagePath !== $legacyImagePath) {
                            $blocked[] = "{$canonicalId}: source variation {$code} has a non-matching image assignment; leaving the group for manual review.";
                            continue 3;
                        }
                    }

                    $variationIds[] = ['variationId' => $variationId, 'sku' => $code];
                    $variations[] = ['variationId' => $variationId, 'codeEntry' => $codeEntry];
                }
                $sourceParentIds[] = $legacyProductId;
                $sourceParents[] = [
                    'canonicalId' => $legacyId,
                    'productId' => $legacyProductId,
                    'slug' => (string) ($legacyParent['slug'] ?? ''),
                    'variationIds' => $variationIds,
                ];
            }

            if ($missingSourceParents !== []) {
                $completedParent = count($targetParentIds) === 1 ? wc_get_product($targetParentIds[0]) : null;
                $completedSourceIds = $completedParent instanceof \WC_Product
                    ? array_map('strval', (array) get_post_meta($completedParent->get_id(), '_rosa_legacy_source_parent_ids', true))
                    : [];
                $expectedLegacyIds = array_values(array_map(static fn (array $parent): string => (string) ($parent['id'] ?? ''), $legacyParents));
                sort($completedSourceIds, SORT_STRING);
                sort($expectedLegacyIds, SORT_STRING);
                $finalImagePath = $completedParent instanceof \WC_Product ? self::imageSourcePath($completedParent) : '';
                if ($completedParent instanceof \WC_Product_Variable
                    && $completedParent->get_status() === 'publish'
                    && $completedParent->get_name() === (string) ($target['name'] ?? '')
                    && (string) get_post_field('post_name', $completedParent->get_id()) === (string) ($target['slug'] ?? '')
                    && self::productCodes($completedParent) === self::targetCodes($target)
                    && $finalImagePath === self::targetImageSourcePath($target)
                    && $completedSourceIds === $expectedLegacyIds
                    && self::scissorsLegacyAliasesComplete($completedParent->get_id(), $legacyParents, $sourceCodeGroups)) {
                    continue;
                }
                $blocked[] = "{$canonicalId}: one or more reviewed legacy parents are missing; the group is neither untouched nor fully reconciled.";
                continue;
            }

            $sourceParentIds = array_values(array_unique(array_map('intval', $sourceParentIds)));
            $targetParentId = count($targetParentIds) === 1 ? (int) $targetParentIds[0] : 0;
            if ($targetParentId > 0 && ! in_array($targetParentId, $sourceParentIds, true)) {
                $blocked[] = "{$canonicalId}: a separate canonical parent exists alongside the reviewed legacy parents; refusing an ambiguous automatic merge.";
                continue;
            }
            $keeperId = $targetParentId > 0 ? $targetParentId : (int) ($sourceParentIds[0] ?? 0);
            $keeper = $keeperId > 0 ? wc_get_product($keeperId) : null;
            if (! $keeper instanceof \WC_Product_Variable) {
                $blocked[] = "{$canonicalId}: no verified source parent is available to preserve as the canonical product.";
                continue;
            }

            $actions[] = [
                'type' => $actionType,
                'canonicalId' => $canonicalId,
                'productId' => $keeperId,
                'target' => $target,
                'sourceParents' => $sourceParents,
                'variations' => $variations,
            ];
        }

        // The page is one reviewed identity set. If any source row differs,
        // suppress all related merge operations instead of partially
        // reconciling only the groups which happened to pass their guards.
        if (count($blocked) > $blockedBefore) {
            $actions = array_values(array_filter(
                $actions,
                static fn (array $action): bool => ! in_array(
                    ($action['type'] ?? ''),
                    [$actionType, 'repair-scissors-page-two-variation-attributes'],
                    true
                )
            ));
        }
    }

    /**
     * @param list<array<string, mixed>> $legacyParents
     * @param array<string, array<string, mixed>> $sourceCodeGroups
     */
    private static function scissorsLegacyAliasesComplete(int $targetId, array $legacyParents, array $sourceCodeGroups): bool
    {
        foreach ($legacyParents as $legacyParent) {
            $legacyId = (string) ($legacyParent['id'] ?? '');
            $matches = self::parentIdsForCanonical($legacyId);
            if (count($matches) !== 1) {
                $targetSourceIds = array_map('strval', (array) get_post_meta($targetId, '_rosa_legacy_source_parent_ids', true));
                if ($matches === [] && in_array($legacyId, $targetSourceIds, true)) {
                    continue;
                }
                return false;
            }
            $legacyIdValue = $matches[0];
            if ($legacyIdValue === $targetId) {
                continue;
            }
            $legacyProduct = wc_get_product($legacyIdValue);
            $expected = [];
            $codes = array_keys($sourceCodeGroups[$legacyId] ?? []);
            sort($codes, SORT_STRING);
            foreach ($codes as $code) {
                $expected[] = ['variationId' => (int) wc_get_product_id_by_sku((string) $code), 'sku' => (string) $code];
            }
            if (! $legacyProduct instanceof \WC_Product
                || $legacyProduct->get_status() !== 'draft'
                || (int) get_post_meta($legacyIdValue, self::LEGACY_ALIAS_TARGET_META, true) !== $targetId
                || (array) get_post_meta($legacyIdValue, self::LEGACY_ALIAS_VARIATIONS_META, true) !== $expected) {
                return false;
            }
        }

        return true;
    }

    /**
     * Verify migrated Scissors attributes and identify only the exact known
     * page-2 migration artifact: bladeConfiguration was
     * first persisted with an underscore, while Woo reads the custom attribute
     * using the sanitized hyphenated key. Other attribute edits are blocked.
     *
     * @param array<string, mixed> $target
     * @param list<string> $blocked
     * @return list<array{variationId: int, codeEntry: array<string, mixed>}>|null
     */
    private static function scissorsVariationAttributeRepairs(\WC_Product_Variable $product, array $target, array &$blocked): ?array
    {
        $repairs = [];
        foreach (($target['catalogueCodes'] ?? []) as $codeEntry) {
            $sku = trim((string) ($codeEntry['code'] ?? ''));
            $variationId = $sku !== '' && function_exists('wc_get_product_id_by_sku') ? (int) wc_get_product_id_by_sku($sku) : 0;
            $variation = $variationId > 0 ? wc_get_product($variationId) : null;
            if (! $variation instanceof \WC_Product_Variation || (int) $variation->get_parent_id() !== (int) $product->get_id()) {
                $blocked[] = (string) ($target['id'] ?? 'Scissors page-2 group') . ": variation {$sku} is no longer attached to its verified source parent.";
                return null;
            }
            $attributes = $variation->get_attributes();
            $actualSize = (string) ($attributes['size'] ?? $attributes['pa_size'] ?? '');
            $actualDirection = (string) ($attributes['direction'] ?? $attributes['pa_direction'] ?? '');
            if ($actualSize !== (string) ($codeEntry['size'] ?? '')
                || $actualDirection !== (string) ($codeEntry['direction'] ?? '')) {
                $blocked[] = (string) ($target['id'] ?? 'Scissors page-2 group') . ": size/direction for {$sku} was edited; leaving it untouched.";
                return null;
            }

            $expectedBlade = trim((string) ($codeEntry['bladeConfiguration'] ?? ''));
            if ($expectedBlade === '') {
                $expectedPointStyle = trim((string) ($codeEntry['pointStyle'] ?? ''));
                if ($expectedPointStyle !== '') {
                    $actualPointStyle = (string) ($attributes['point-style'] ?? $attributes['pa_point-style'] ?? '');
                    if ($actualPointStyle !== $expectedPointStyle) {
                        $blocked[] = (string) ($target['id'] ?? 'Scissors product group') . ": point style for {$sku} differs from the reviewed source; leaving it untouched.";
                        return null;
                    }
                }
                continue;
            }
            $actualBlade = (string) ($attributes['blade-configuration'] ?? $attributes['pa_blade-configuration'] ?? '');
            if ($actualBlade === $expectedBlade) {
                continue;
            }
            $legacyRaw = (string) get_post_meta($variationId, 'attribute_blade_configuration', true);
            $canonicalRaw = (string) get_post_meta($variationId, 'attribute_blade-configuration', true);
            if ($actualBlade === '' && $legacyRaw === $expectedBlade && ($canonicalRaw === '' || $canonicalRaw === $expectedBlade)) {
                $repairs[] = ['variationId' => $variationId, 'codeEntry' => $codeEntry];
                continue;
            }

            $expectedPointStyle = trim((string) ($codeEntry['pointStyle'] ?? ''));
            if ($expectedPointStyle !== '') {
                $actualPointStyle = (string) ($attributes['point-style'] ?? $attributes['pa_point-style'] ?? '');
                if ($actualPointStyle !== $expectedPointStyle) {
                    $blocked[] = (string) ($target['id'] ?? 'Scissors product group') . ": point style for {$sku} differs from the reviewed source; leaving it untouched.";
                    return null;
                }
            }

            $blocked[] = (string) ($target['id'] ?? 'Scissors page-2 group') . ": blade configuration for {$sku} differs from the reviewed source and is not the known generated key mismatch.";
            return null;
        }

        return $repairs;
    }

    /** @param array<string, array<string, mixed>> $canonical @param list<array<string, mixed>> $actions @param list<string> $blocked */
    private static function planVerifiedPageFourTitles(array $canonical, array &$actions, array &$blocked): void
    {
        $oldNames = [
            'product-scissors-sims-regular' => 'Sims Scissors',
            'product-scissors-sims-super-cut' => 'Sims Scissors',
            'product-scissors-sims-tungsten-carbide' => 'Sims Scissors',
            'product-scissors-jameson-regular' => 'Jameson Scissors',
            'product-scissors-jameson-super-cut' => 'Jameson Scissors',
            'product-scissors-jameson-tungsten-carbide' => 'Jameson Scissors',
            'product-scissors-goldman-fox-regular' => 'Goldman Fox Scissors',
            'product-scissors-goldman-fox-super-cut' => 'Goldman Fox Scissors',
        ];

        foreach ($oldNames as $canonicalId => $oldName) {
            $target = $canonical[$canonicalId] ?? null;
            if (! is_array($target)) {
                $blocked[] = "Missing canonical target {$canonicalId} for a verified Scissors product-title correction.";
                continue;
            }
            $ids = self::parentIdsForCanonical($canonicalId);
            if ($ids === []) {
                continue;
            }
            if (count($ids) !== 1) {
                $blocked[] = "{$canonicalId}: expected one existing parent, found " . count($ids) . '.';
                continue;
            }

            $productId = $ids[0];
            $product = wc_get_product($productId);
            if (! $product instanceof \WC_Product) {
                $blocked[] = "{$canonicalId}: existing parent {$productId} could not be loaded.";
                continue;
            }

            $currentSlug = (string) get_post_field('post_name', $productId);
            $targetSlug = (string) ($target['slug'] ?? '');
            $currentCodes = self::productCodes($product);
            $targetCodes = self::targetCodes($target);
            $currentImagePath = self::imageSourcePath($product);
            $targetImagePath = self::targetImageSourcePath($target);
            if ($product->get_name() === (string) ($target['name'] ?? '')
                && $currentSlug === $targetSlug && $currentCodes === $targetCodes
                && $currentImagePath === $targetImagePath) {
                continue;
            }

            if ($product->get_name() !== $oldName || $currentSlug !== $targetSlug
                || $currentCodes !== $targetCodes || $currentImagePath !== $targetImagePath) {
                $blocked[] = "{$canonicalId}: title, URL, reference set, or source-owned image differs from the audited pre-title-correction state; leaving the product untouched.";
                continue;
            }

            $actions[] = [
                'type' => 'correct-title',
                'canonicalId' => $canonicalId,
                'productId' => $productId,
                'fromName' => $oldName,
                'target' => $target,
            ];
        }
    }

    /**
     * Migrate the two exact Ferguson configuration-detail composites without
     * replacing a parent image or any unrelated/client-selected variation media.
     *
     * @param array<string, array<string, mixed>> $canonical
     * @param list<array<string, mixed>> $actions
     * @param list<string> $blocked
     */
    private static function planVerifiedFergusonConfigurationImages(array $canonical, array &$actions, array &$blocked): void
    {
        $canonicalId = 'product-scissors-ferguson';
        $target = $canonical[$canonicalId] ?? null;
        if (! is_array($target)) {
            $blocked[] = "Missing canonical target {$canonicalId} for verified Ferguson configuration images.";
            return;
        }

        $ids = self::parentIdsForCanonical($canonicalId);
        if ($ids === []) {
            return;
        }
        if (count($ids) !== 1) {
            $blocked[] = "{$canonicalId}: expected one existing parent, found " . count($ids) . '.';
            return;
        }

        $productId = $ids[0];
        $product = wc_get_product($productId);
        $targetImagePath = self::targetImageSourcePath($target);
        if (! $product instanceof \WC_Product_Variable
            || $product->get_name() !== (string) ($target['name'] ?? '')
            || (string) get_post_field('post_name', $productId) !== (string) ($target['slug'] ?? '')
            || self::productCodes($product) !== self::targetCodes($target)
            || self::imageSourcePath($product) !== $targetImagePath) {
            $blocked[] = "{$canonicalId}: existing product title, URL, reference set, or parent image differs from the reviewed source; leaving all media untouched.";
            return;
        }

        $legacySourcePaths = [
            '/media/catalogue-preview/scissors/scissors-ferguson-right-cvd.avif',
            '/media/catalogue-preview/scissors/scissors-ferguson-right-cvd.webp',
            '/media/catalogue-preview/scissors/scissors-ferguson-front-cvd.avif',
            '/media/catalogue-preview/scissors/scissors-ferguson-front-cvd.webp',
        ];
        $needsRepair = false;
        foreach (($target['catalogueCodes'] ?? []) as $codeEntry) {
            if (! is_array($codeEntry) || empty($codeEntry['mediaPath'])) {
                continue;
            }
            $sku = trim((string) ($codeEntry['code'] ?? ''));
            $variationId = $sku !== '' && function_exists('wc_get_product_id_by_sku') ? (int) wc_get_product_id_by_sku($sku) : 0;
            $variation = $variationId > 0 ? wc_get_product($variationId) : null;
            if (! $variation instanceof \WC_Product_Variation || (int) $variation->get_parent_id() !== $productId) {
                $blocked[] = "{$canonicalId}: reviewed configuration {$sku} is missing or belongs to another parent.";
                continue;
            }

            $imageId = (int) $variation->get_image_id();
            $sourcePath = $imageId > 0
                ? (string) get_post_meta($imageId, CatalogueImporter::SOURCE_PATH_META, true)
                : '';
            $targetPaths = array_filter([
                (string) ($codeEntry['mediaPath'] ?? ''),
                (string) ($codeEntry['mediaFallbackPath'] ?? ''),
            ]);
            if ($imageId > 0 && in_array($sourcePath, $targetPaths, true)) {
                continue;
            }
            if ($imageId === 0 || in_array($sourcePath, $legacySourcePaths, true)) {
                $needsRepair = true;
                continue;
            }

            $blocked[] = "{$canonicalId}: configuration {$sku} has a non-reviewed image assignment; leaving it untouched.";
        }

        if ($needsRepair && $blocked === []) {
            $actions[] = [
                'type' => 'repair-variation-media',
                'canonicalId' => $canonicalId,
                'productId' => $productId,
                'target' => $target,
            ];
        }
    }

    /** @param array<string, array<string, mixed>> $canonical @param list<array<string, mixed>> $actions @param list<string> $blocked */
    private static function planLegacyStevensRegular(array $canonical, array &$actions, array &$blocked): void
    {
        $target = $canonical['product-scissors-stevens-regular'] ?? null;
        if (! is_array($target) || ! function_exists('wc_get_product_id_by_sku')) {
            $blocked[] = 'Stevens Regular: canonical target or WooCommerce SKU lookup is unavailable.';
            return;
        }

        $variationIds = [];
        foreach (['04-0901', '04-0911'] as $sku) {
            $variationId = (int) wc_get_product_id_by_sku($sku);
            $variation = $variationId > 0 ? wc_get_product($variationId) : null;
            if (! $variation instanceof \WC_Product_Variation) {
                if ($variationId === 0 && self::parentIdsForCanonical((string) $target['id']) === []) {
                    return;
                }
                $blocked[] = "Stevens Regular: expected existing variation {$sku}.";
                return;
            }
            $variationIds[$sku] = $variation;
        }

        $parentIds = array_values(array_unique(array_map(static fn (\WC_Product_Variation $variation): int => (int) $variation->get_parent_id(), $variationIds)));
        if (count($parentIds) !== 1) {
            $blocked[] = 'Stevens Regular: the verified straight/curved references are not children of one legacy parent.';
            return;
        }
        $productId = $parentIds[0];
        $product = wc_get_product($productId);
        if (! $product instanceof \WC_Product_Variable) {
            $blocked[] = 'Stevens Regular: the legacy parent is not a variable product.';
            return;
        }

        $canonicalMatches = self::parentIdsForCanonical((string) $target['id']);
        if ($canonicalMatches === [$productId] && $product->get_name() === (string) $target['name'] && (string) get_post_field('post_name', $productId) === (string) $target['slug']) {
            if (self::hasRepairableVariationMedia($product, $target)) {
                $actions[] = [
                    'type' => 'repair-variation-media',
                    'productId' => $productId,
                    'target' => $target,
                ];
            }
            return;
        }
        if ($canonicalMatches !== [] || (string) get_post_meta($productId, CatalogueImporter::PRODUCT_ID_META, true) !== '') {
            $blocked[] = "Stevens Regular: a canonical identity is already assigned to legacy parent {$productId}.";
            return;
        }

        $codes = self::productCodes($product);
        if ($product->get_name() !== 'Stevens Scissors — Regular'
            || $codes !== ['04-0901', '04-0911']
            || (string) get_post_field('post_name', $productId) !== 'rosa-foundation-stevens-scissors-regular') {
            $blocked[] = "Stevens Regular: legacy parent {$productId} no longer matches the verified title, URL, or reference set.";
            return;
        }

        $actions[] = [
            'type' => 'link-legacy-parent',
            'productId' => $productId,
            'fromSlug' => 'rosa-foundation-stevens-scissors-regular',
            'target' => $target,
        ];
    }

    /** @param array<string, mixed> $target */
    private static function hasRepairableVariationMedia(\WC_Product_Variable $product, array $target): bool
    {
        foreach ($product->get_children() as $variationId) {
            $variation = wc_get_product((int) $variationId);
            if (! $variation instanceof \WC_Product_Variation) {
                continue;
            }
            $codeEntry = self::catalogueCode($target, trim((string) $variation->get_sku()));
            if ($codeEntry === null || empty($codeEntry['mediaPath'])) {
                continue;
            }
            $imageId = (int) $variation->get_image_id();
            $sourcePath = $imageId > 0
                ? (string) get_post_meta($imageId, CatalogueImporter::SOURCE_PATH_META, true)
                : '';
            $targetPaths = array_filter([
                (string) ($codeEntry['mediaFallbackPath'] ?? ''),
                (string) ($codeEntry['mediaPath'] ?? ''),
            ]);
            if ($imageId === 0 || ($sourcePath !== ''
                && str_starts_with($sourcePath, '/media/catalogue-preview/')
                && ! in_array($sourcePath, $targetPaths, true))) {
                return true;
            }
        }

        return false;
    }

    /** @param array<string, array<string, mixed>> $canonical @param list<array<string, mixed>> $actions @param list<string> $blocked */
    private static function planDuplicateKnife(array $canonical, array &$actions, array &$blocked): void
    {
        $legacyId = 'product_scalpel_handle_3';
        $matches = self::parentIdsForCanonical($legacyId);
        if ($matches === []) {
            return;
        }
        if (count($matches) !== 1) {
            $blocked[] = "Legacy Knife {$legacyId}: expected one parent, found " . count($matches) . '.';
            return;
        }

        $productId = $matches[0];
        $product = wc_get_product($productId);
        if (! $product instanceof \WC_Product_Simple) {
            $blocked[] = "Legacy Knife {$legacyId}: expected the verified simple product record.";
            return;
        }
        $targetId = 'product-knives-round-straight';
        $targetIds = self::parentIdsForCanonical($targetId);
        $aliasTarget = (int) get_post_meta($productId, self::LEGACY_ALIAS_TARGET_META, true);
        if ($aliasTarget > 0 && $product->get_status() === 'draft' && (string) get_post_meta($productId, self::LEGACY_ALIAS_REFERENCE_META, true) === '18-0644') {
            return;
        }
        if (count($targetIds) !== 1) {
            $blocked[] = "Legacy Knife {$legacyId}: verified Round Scalpel Handle target is not unique.";
            return;
        }
        if ($product->get_name() !== 'Scalpel Handle No. 3'
            || (string) get_post_field('post_name', $productId) !== 'scalpel-handle-no-3'
            || ! in_array($product->get_sku(), ['', '18-0644'], true)
            || CatalogueImporter::publicReference($product) !== '18-0644') {
            $blocked[] = "Legacy Knife {$legacyId}: existing title, URL, or code was edited; refusing to archive it.";
            return;
        }

        $actions[] = [
            'type' => 'archive-duplicate',
            'productId' => $productId,
            'targetCanonicalId' => $targetId,
            'reference' => '18-0644',
        ];
    }

    /** @return list<int> */
    private static function parentIdsForCanonical(string $canonicalId): array
    {
        if (! function_exists('get_posts')) {
            return [];
        }
        $ids = get_posts([
            'post_type' => 'product',
            'post_status' => 'any',
            'post_parent' => 0,
            'posts_per_page' => -1,
            'fields' => 'ids',
            'meta_key' => CatalogueImporter::PRODUCT_ID_META,
            'meta_value' => $canonicalId,
        ]);

        return array_values(array_unique(array_map('intval', is_array($ids) ? $ids : [])));
    }

    /** @return list<string> */
    private static function productCodes(\WC_Product $product): array
    {
        $codes = [];
        if ($product instanceof \WC_Product_Variable) {
            foreach ($product->get_children() as $variationId) {
                $variation = wc_get_product((int) $variationId);
                if ($variation instanceof \WC_Product_Variation && $variation->get_sku() !== '') {
                    $codes[] = (string) $variation->get_sku();
                }
            }
        } elseif ($product->get_sku() !== '') {
            $codes[] = (string) $product->get_sku();
        } else {
            $reference = CatalogueImporter::publicReference($product);
            if ($reference !== '') {
                $codes[] = $reference;
            }
        }
        $codes = array_values(array_unique($codes));
        sort($codes, SORT_STRING);

        return $codes;
    }

    /** @param array<string, mixed> $product @return list<string> */
    private static function targetCodes(array $product): array
    {
        $codes = array_map(static fn (array $reference): string => (string) ($reference['code'] ?? ''), $product['catalogueCodes'] ?? []);
        $codes = array_values(array_filter(array_unique($codes)));
        sort($codes, SORT_STRING);

        return $codes;
    }

    /** @param array<string, mixed> $product */
    private static function targetImageSourcePath(array $product): string
    {
        $path = (string) ($product['mediaFallbackPath'] ?? $product['mediaPath'] ?? '');
        return $path !== '' ? $path : '';
    }

    /** @param array<string, mixed> $product @return list<\WC_Product_Attribute> */
    private static function variationProductAttributes(array $product): array
    {
        $labels = [
            'size' => 'Size',
            'direction' => 'Direction',
            'bladeConfiguration' => 'Blade Configuration',
            'pointStyle' => 'Point Style',
            'figure' => 'Figure',
            'tipDiameter' => 'Tip Diameter',
            'catalogueOption' => 'Catalogue Option',
            'shaftLength' => 'Shaft Length',
        ];
        $options = [];
        foreach (($product['catalogueCodes'] ?? []) as $codeEntry) {
            foreach ($labels as $key => $label) {
                $value = trim((string) ($codeEntry[$key] ?? ''));
                if ($value !== '') {
                    $options[$key][$value] = $value;
                }
            }
        }

        $attributes = [];
        foreach ($options as $key => $values) {
            $attribute = new \WC_Product_Attribute();
            $attribute->set_name($labels[$key]);
            $attribute->set_options(array_values($values));
            $attribute->set_position(count($attributes));
            $attribute->set_visible(true);
            $attribute->set_variation(true);
            $attributes[] = $attribute;
        }

        return $attributes;
    }

    private static function imageSourcePath(\WC_Product $product): string
    {
        $imageId = (int) $product->get_image_id();
        return $imageId > 0 ? (string) get_post_meta($imageId, CatalogueImporter::SOURCE_PATH_META, true) : '';
    }

    /** @param array<string, mixed> $product */
    private static function sourceImageId(array $product, string $mediaRoot): int
    {
        $mediaPath = (string) ($product['mediaPath'] ?? '');
        $fallbackPath = (string) ($product['mediaFallbackPath'] ?? '');
        if ($mediaPath === '' && $fallbackPath === '') {
            return 0;
        }

        return CatalogueImporter::ensureMediaFile($fallbackPath !== '' ? $fallbackPath : $mediaPath, $mediaRoot, $mediaPath !== '' ? $mediaPath : null);
    }

    /** @param array<string, mixed> $product @return array<string, mixed>|null */
    private static function catalogueCode(array $product, string $code): ?array
    {
        foreach (($product['catalogueCodes'] ?? []) as $reference) {
            if ((string) ($reference['code'] ?? '') === $code) {
                return $reference;
            }
        }

        return null;
    }

    private static function rememberOldSlug(int $productId, string $oldSlug): void
    {
        if ($oldSlug !== '' && ! in_array($oldSlug, (array) get_post_meta($productId, '_wp_old_slug', false), true)) {
            add_post_meta($productId, '_wp_old_slug', $oldSlug, false);
        }
    }
}
