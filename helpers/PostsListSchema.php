<?php

declare(strict_types=1);

namespace AlingsasCustomisation\Helpers;

/**
 * Runtime introspection of Municipio's posts-list block and related enums.
 *
 * Every lookup is guarded so a Municipio upgrade cannot fatal this plugin.
 */
class PostsListSchema
{
    public const BLOCK_NAME = 'municipio/posts-list-block';

    public const HANDLED_ATTRIBUTES = [
        'postType',
        'postsPerPage',
        'paginationEnabled',
        'archiveLinkEnabled',
        'order',
        'orderBy',
        'dateFrom',
        'dateTo',
        'terms',
        'design',
        'numberOfColumns',
        'dateSource',
        'dateFormat',
        'textSearchEnabled',
        'dateFilterEnabled',
        'taxonomiesEnabledForFiltering',
    ];

    public const IGNORED_ATTRIBUTES = [
        'anchor',
        'includedPostIds',
        // WordPress core injects these global block-support attributes onto every WP_Block_Type.
        'lock',
        'metadata',
        'className',
        'style',
        'align',
        'backgroundColor',
        'textColor',
        'gradient',
        'fontSize',
    ];

    /**
     * Defaults from municipio/posts-list-block block.json.
     * Guarantees every key BlockAttributesTo*ConfigMapper reads is present.
     *
     * @var array<string, mixed>
     */
    private const FALLBACK_DEFAULTS = [
        'dateFilterEnabled' => false,
        'dateFormat' => 'date',
        'dateFrom' => '',
        'dateTo' => '',
        'dateSource' => 'post_date',
        'design' => 'card',
        'numberOfColumns' => 3,
        'order' => 'desc',
        'orderBy' => 'date',
        'paginationEnabled' => true,
        'archiveLinkEnabled' => false,
        'postsPerPage' => 12,
        'postType' => 'post',
        'includedPostIds' => [],
        'taxonomiesEnabledForFiltering' => [],
        'terms' => [],
        'textSearchEnabled' => false,
        'anchor' => '',
    ];

    /**
     * @return array<string, mixed>
     */
    public static function getBlockAttributeDefaults(): array
    {
        $blockType = self::getRegisteredBlockType();
        if ($blockType === null || !is_array($blockType->attributes ?? null)) {
            return self::FALLBACK_DEFAULTS;
        }

        $fromBlock = [];
        foreach ($blockType->attributes as $name => $spec) {
            if (!is_string($name) || $name === '') {
                continue;
            }
            if (in_array($name, self::IGNORED_ATTRIBUTES, true) && !array_key_exists($name, self::FALLBACK_DEFAULTS)) {
                continue;
            }
            $fromBlock[$name] = is_array($spec) ? ($spec['default'] ?? null) : null;
        }

        return array_merge(self::FALLBACK_DEFAULTS, $fromBlock);
    }

    /**
     * @return array<string, string>
     */
    public static function getDesignChoices(): array
    {
        return self::choicesFromEnum(
            \Municipio\PostsList\Config\AppearanceConfig\PostDesign::class,
            [
                'card' => __('Kort', 'municipio-customisation'),
                'compressed' => __('Kompakt', 'municipio-customisation'),
                'collection' => __('Samling', 'municipio-customisation'),
                'block' => __('Block', 'municipio-customisation'),
                'newsitem' => __('Nyhet', 'municipio-customisation'),
                'schema' => __('Schema (t.ex. evenemang/jobb)', 'municipio-customisation'),
                'table' => __('Tabell', 'municipio-customisation'),
            ]
        );
    }

    /**
     * @return array<string, string>
     */
    public static function getDateFormatChoices(): array
    {
        return self::choicesFromEnum(
            \Municipio\PostsList\Config\AppearanceConfig\DateFormat::class,
            [
                'date' => __('Datum', 'municipio-customisation'),
                'time' => __('Tid', 'municipio-customisation'),
                'date-time' => __('Datum och tid', 'municipio-customisation'),
                'date-badge' => __('Datumbricka', 'municipio-customisation'),
                'none' => __('Ingen', 'municipio-customisation'),
            ]
        );
    }

    /**
     * Choice keys are lowercase. OrderDirection itself is 'ASC' / 'DESC', but
     * block.json and BlockAttributesToGetPostsConfigMapper compare 'asc' / 'desc'.
     *
     * @return array<string, string>
     */
    public static function getOrderChoices(): array
    {
        return self::choicesFromEnum(
            \Municipio\PostsList\Config\GetPostsConfig\OrderDirection::class,
            [
                'asc' => __('Stigande (äldst / A–Ö)', 'municipio-customisation'),
                'desc' => __('Fallande (senast / Ö–A)', 'municipio-customisation'),
            ],
            true
        );
    }

    /**
     * @return array<string, string>
     */
    public static function getTaxonomyFilterTypeChoices(): array
    {
        return self::choicesFromEnum(
            \Municipio\PostsList\Config\FilterConfig\TaxonomyFilterConfig\TaxonomyFilterType::class,
            [
                'multi' => __('Flerval (kryssrutor)', 'municipio-customisation'),
                'single' => __('Enval (radioknappar)', 'municipio-customisation'),
            ]
        );
    }

    /**
     * @return array<string, string>
     */
    public static function getPostTypeChoices(): array
    {
        if (!function_exists('get_post_types') || !function_exists('is_post_type_viewable')) {
            return [];
        }

        $postTypes = get_post_types(['public' => true], 'objects');
        if (!is_array($postTypes)) {
            return [];
        }

        $choices = [];
        foreach ($postTypes as $postTypeObject) {
            if (!is_object($postTypeObject) || !is_post_type_viewable($postTypeObject)) {
                continue;
            }

            $slug = $postTypeObject->name ?? '';
            if (!is_string($slug) || $slug === '') {
                continue;
            }

            $label = $postTypeObject->labels->name ?? $postTypeObject->label ?? $slug;
            $choices[$slug] = is_string($label) && $label !== '' ? $label : $slug;
        }

        asort($choices, SORT_NATURAL | SORT_FLAG_CASE);

        return $choices;
    }

    /**
     * @return array<string, string>
     */
    public static function getOrderByChoices(string $postType): array
    {
        $choices = [
            'date' => __('Publiceringsdatum', 'municipio-customisation'),
            'title' => __('Titel', 'municipio-customisation'),
            'modified' => __('Ändringsdatum', 'municipio-customisation'),
        ];

        foreach (self::getMetaKeysForPostType($postType) as $key) {
            $choices[$key] = sprintf(__('Metadata: %s', 'municipio-customisation'), $key);
        }

        $preset = self::getPresetForPostType($postType);
        if (!empty($preset['orderBy']) && !array_key_exists($preset['orderBy'], $choices)) {
            $choices[$preset['orderBy']] = sprintf(__('Metadata: %s', 'municipio-customisation'), $preset['orderBy']);
        }

        return $choices;
    }

    /**
     * @return array<string, string>
     */
    public static function getDateSourceChoices(string $postType): array
    {
        $choices = [
            'post_date' => __('Publiceringsdatum', 'municipio-customisation'),
            'post_modified' => __('Ändringsdatum', 'municipio-customisation'),
        ];

        foreach (self::getMetaKeysForPostType($postType) as $key) {
            $choices[$key] = sprintf(__('Metadata: %s', 'municipio-customisation'), $key);
        }

        $preset = self::getPresetForPostType($postType);
        if (!empty($preset['dateSource']) && !array_key_exists($preset['dateSource'], $choices)) {
            $choices[$preset['dateSource']] = sprintf(__('Metadata: %s', 'municipio-customisation'), $preset['dateSource']);
        }

        return $choices;
    }

    /**
     * @return list<string>
     */
    public static function getMetaKeysForPostType(string $postType): array
    {
        if (
            $postType === ''
            || !class_exists(\Municipio\Helper\Post::class)
            || !method_exists(\Municipio\Helper\Post::class, 'getPosttypeMetaKeys')
        ) {
            return [];
        }

        try {
            $keys = \Municipio\Helper\Post::getPosttypeMetaKeys($postType);
        } catch (\Throwable) {
            return [];
        }

        if (!is_array($keys)) {
            return [];
        }

        $keys = array_values(array_filter(
            $keys,
            static fn ($key): bool => is_string($key) && $key !== ''
        ));
        $keys = array_values(array_unique($keys));
        sort($keys, SORT_NATURAL | SORT_FLAG_CASE);

        return $keys;
    }

    /**
     * @return array<string, array{slug: string, label: string, terms: list<array{id: int, name: string, count: int}>}>
     */
    public static function getTaxonomiesForPostType(string $postType): array
    {
        if ($postType === '' || !function_exists('get_object_taxonomies')) {
            return [];
        }

        $taxonomies = get_object_taxonomies($postType, 'objects');
        if (!is_array($taxonomies)) {
            return [];
        }

        $result = [];
        foreach ($taxonomies as $slug => $tax) {
            if (!is_object($tax)) {
                continue;
            }

            $taxonomySlug = is_string($tax->name ?? null) ? $tax->name : (is_string($slug) ? $slug : '');
            if ($taxonomySlug === '' || $taxonomySlug === 'post_format') {
                continue;
            }

            if (empty($tax->public) && empty($tax->show_in_rest)) {
                continue;
            }

            $label = $tax->labels->name ?? $tax->label ?? $taxonomySlug;
            $result[$taxonomySlug] = [
                'slug' => $taxonomySlug,
                'label' => is_string($label) && $label !== '' ? $label : $taxonomySlug,
                'terms' => self::getTermsForTaxonomy($taxonomySlug),
            ];
        }

        return $result;
    }

    public static function getSchemaTypeForPostType(string $postType): ?string
    {
        if ($postType === '') {
            return null;
        }

        if (
            class_exists(\Municipio\SchemaData\Helper\GetSchemaType::class)
            && method_exists(\Municipio\SchemaData\Helper\GetSchemaType::class, 'getSchemaTypeFromPostType')
        ) {
            try {
                $schemaType = \Municipio\SchemaData\Helper\GetSchemaType::getSchemaTypeFromPostType($postType);
                if (is_string($schemaType) && $schemaType !== '') {
                    return $schemaType;
                }
                if ($schemaType === false || $schemaType === '' || $schemaType === null) {
                    return null;
                }
            } catch (\Throwable) {
                // AcfService is not always injected. Fall through to get_field().
            }
        }

        if (!function_exists('get_field')) {
            return null;
        }

        $rows = get_field('post_type_schema_types', 'option');
        if (!is_array($rows)) {
            return null;
        }

        foreach ($rows as $row) {
            if (!is_array($row) || ($row['post_type'] ?? null) !== $postType) {
                continue;
            }

            $schemaType = $row['schema_type'] ?? null;
            return is_string($schemaType) && $schemaType !== '' ? $schemaType : null;
        }

        return null;
    }

    /**
     * @return array<string, string>
     */
    public static function getPresetForPostType(string $postType): array
    {
        $schemaType = self::getSchemaTypeForPostType($postType);
        if ($schemaType === null || $schemaType === '') {
            return [];
        }

        if ($schemaType === 'Event') {
            return [
                'design' => 'schema',
                'dateSource' => 'startDate',
                'orderBy' => 'startDate',
                'order' => 'asc',
            ];
        }

        return [
            'design' => 'schema',
        ];
    }

    /**
     * @return array{added: list<string>, removed: list<string>}
     */
    public static function getAttributeDrift(): array
    {
        $empty = ['added' => [], 'removed' => []];
        $blockType = self::getRegisteredBlockType();
        if ($blockType === null || !is_array($blockType->attributes ?? null)) {
            return $empty;
        }

        $registered = [];
        foreach ($blockType->attributes as $name => $spec) {
            if (is_string($name) && $name !== '') {
                $registered[] = $name;
            }
        }

        $known = array_merge(self::HANDLED_ATTRIBUTES, self::IGNORED_ATTRIBUTES);

        return [
            'added' => array_values(array_diff($registered, $known)),
            'removed' => array_values(array_diff(self::HANDLED_ATTRIBUTES, $registered)),
        ];
    }

    /**
     * @param array<string, string> $labels
     * @return array<string, string>
     */
    private static function choicesFromEnum(string $enumClass, array $labels, bool $lowercaseKeys = false): array
    {
        if (!enum_exists($enumClass) || !method_exists($enumClass, 'cases')) {
            return $labels;
        }

        try {
            $cases = $enumClass::cases();
        } catch (\Throwable) {
            return $labels;
        }

        if (!is_array($cases)) {
            return $labels;
        }

        $choices = [];
        foreach ($cases as $case) {
            if (!is_object($case) || !isset($case->value) || !is_string($case->value)) {
                continue;
            }

            $raw = $case->value;
            $key = $lowercaseKeys ? strtolower($raw) : $raw;
            $choices[$key] = $labels[$key] ?? $labels[$raw] ?? ucfirst($raw);
        }

        return $choices;
    }

    private static function getRegisteredBlockType(): ?object
    {
        if (!class_exists(\WP_Block_Type_Registry::class)) {
            return null;
        }

        try {
            $registry = \WP_Block_Type_Registry::get_instance();
        } catch (\Throwable) {
            return null;
        }

        if (!is_object($registry) || !method_exists($registry, 'get_registered')) {
            return null;
        }

        try {
            $blockType = $registry->get_registered(self::BLOCK_NAME);
        } catch (\Throwable) {
            return null;
        }

        return is_object($blockType) ? $blockType : null;
    }

    /**
     * @return list<array{id: int, name: string, count: int}>
     */
    private static function getTermsForTaxonomy(string $taxonomy): array
    {
        if (!function_exists('get_terms')) {
            return [];
        }

        $found = get_terms([
            'taxonomy' => $taxonomy,
            'hide_empty' => false,
        ]);

        if ((function_exists('is_wp_error') && is_wp_error($found)) || !is_array($found)) {
            return [];
        }

        $terms = [];
        foreach ($found as $term) {
            if (!is_object($term)) {
                continue;
            }

            $terms[] = [
                'id' => (int) ($term->term_id ?? 0),
                'name' => (string) ($term->name ?? ''),
                'count' => (int) ($term->count ?? 0),
            ];
        }

        return $terms;
    }
}
