<?php

declare(strict_types=1);

namespace AlingsasCustomisation\Modules\PostsList;

use AlingsasCustomisation\Helpers\PostsListSchema;

/**
 * Modularity module that renders Municipio's native posts-list block.
 *
 * This must not register an acf/posts-list Gutenberg block, and it must not be
 * fragment-cached: filters, pagination and hourly event syncs are request-live.
 */
class PostsList extends \Modularity\Module
{
    public $slug = 'posts-list';

    public $supports = [];

    public $isBlockCompatible = false;

    public $cacheTtl = 0;

    /**
     * Declared so Modularity can copy the WP_Post field onto this instance
     * without creating a dynamic property.
     */
    public $post_title = '';

    public function init(): void
    {
        $this->nameSingular = __('Inläggslista', 'municipio-customisation');
        $this->namePlural = __('Inläggslistor', 'municipio-customisation');
        $this->description = __('Visar en filtrerbar inläggs- eller evenemangslista via Municipios inläggslista-API.', 'municipio-customisation');
    }

    public function data(): array
    {
        $fields = $this->getFields();
        if (!is_array($fields)) {
            $fields = [];
        }

        $attributes = $this->buildBlockAttributes($fields);
        $html = '';

        if (function_exists('render_block')) {
            try {
                $rendered = render_block([
                    'blockName' => PostsListSchema::BLOCK_NAME,
                    'attrs' => $attributes,
                    'innerBlocks' => [],
                    'innerHTML' => '',
                    'innerContent' => [],
                ]);
                $html = is_string($rendered) ? $rendered : '';
            } catch (\Throwable) {
                $html = '';
            }
        }

        return [
            'postsListHtml' => $html,
            'ID' => $this->getID(),
            'postTitle' => $this->post_title ?? '',
            'hideTitle' => !empty($this->hideTitle),
        ];
    }

    public function template(): string
    {
        return 'posts-list.blade.php';
    }

    /**
     * @param array<string, mixed> $fields
     * @return array<string, mixed>
     */
    private function buildBlockAttributes(array $fields): array
    {
        $attributes = PostsListSchema::getBlockAttributeDefaults();

        $this->mapNonEmptyString($fields, 'pl_post_type', $attributes, 'postType');

        if (isset($fields['pl_posts_per_page']) && $fields['pl_posts_per_page'] !== '' && $fields['pl_posts_per_page'] !== null) {
            $attributes['postsPerPage'] = max(1, min(40, (int) $fields['pl_posts_per_page']));
        }

        $this->mapBool($fields, 'pl_pagination_enabled', $attributes, 'paginationEnabled');
        $this->mapBool($fields, 'pl_archive_link_enabled', $attributes, 'archiveLinkEnabled');
        $this->mapNonEmptyString($fields, 'pl_order_by', $attributes, 'orderBy');

        if (isset($fields['pl_order']) && is_scalar($fields['pl_order'])) {
            $order = strtolower(trim((string) $fields['pl_order']));
            if ($order === 'asc' || $order === 'desc') {
                $attributes['order'] = $order;
            }
        }

        $this->mapString($fields, 'pl_date_from', $attributes, 'dateFrom');
        $this->mapString($fields, 'pl_date_to', $attributes, 'dateTo');

        if (array_key_exists('pl_terms', $fields)) {
            $attributes['terms'] = $this->mapTerms($fields['pl_terms']);
        }

        $this->mapNonEmptyString($fields, 'pl_design', $attributes, 'design');
        $attributes['design'] = $this->validatedDesign((string) ($attributes['design'] ?? 'card'));

        if (isset($fields['pl_number_of_columns']) && $fields['pl_number_of_columns'] !== '' && $fields['pl_number_of_columns'] !== null) {
            $attributes['numberOfColumns'] = max(1, min(4, (int) $fields['pl_number_of_columns']));
        }

        $this->mapNonEmptyString($fields, 'pl_date_source', $attributes, 'dateSource');
        $this->mapNonEmptyString($fields, 'pl_date_format', $attributes, 'dateFormat');
        $this->mapBool($fields, 'pl_text_search_enabled', $attributes, 'textSearchEnabled');
        $this->mapBool($fields, 'pl_date_filter_enabled', $attributes, 'dateFilterEnabled');

        if (array_key_exists('pl_taxonomy_filters', $fields)) {
            $attributes['taxonomiesEnabledForFiltering'] = $this->mapTaxonomyFilters($fields['pl_taxonomy_filters']);
        }

        $id = $this->getID() ?: uniqid();
        $attributes['anchor'] = 'mod-posts-list-' . $id;

        return $attributes;
    }

    /**
     * @param array<string, mixed> $fields
     * @param array<string, mixed> $attributes
     */
    private function mapNonEmptyString(array $fields, string $key, array &$attributes, string $attribute): void
    {
        if (!isset($fields[$key]) || !is_scalar($fields[$key])) {
            return;
        }

        $value = trim((string) $fields[$key]);
        if ($value !== '') {
            $attributes[$attribute] = $value;
        }
    }

    /**
     * @param array<string, mixed> $fields
     * @param array<string, mixed> $attributes
     */
    private function mapString(array $fields, string $key, array &$attributes, string $attribute): void
    {
        if (!array_key_exists($key, $fields)) {
            return;
        }

        $value = $fields[$key];
        $attributes[$attribute] = is_scalar($value) ? (string) $value : '';
    }

    /**
     * ACF true/false fields arrive as 1/0 or "1"/"0". A plain (bool) cast would
     * treat the string "0" as true.
     *
     * @param array<string, mixed> $fields
     * @param array<string, mixed> $attributes
     */
    private function mapBool(array $fields, string $key, array &$attributes, string $attribute): void
    {
        if (!array_key_exists($key, $fields)) {
            return;
        }

        $attributes[$attribute] = filter_var($fields[$key], FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * @return list<array{taxonomy: string, terms: list<int>}>
     */
    private function mapTerms(mixed $rows): array
    {
        if (!is_array($rows)) {
            return [];
        }

        $byTaxonomy = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }

            $taxonomy = isset($row['taxonomy']) ? trim((string) $row['taxonomy']) : '';
            $termIds = array_values(array_filter(array_map('intval', (array) ($row['terms'] ?? []))));
            if ($taxonomy === '' || $termIds === []) {
                continue;
            }

            $byTaxonomy[$taxonomy] = array_values(array_unique(array_merge(
                $byTaxonomy[$taxonomy] ?? [],
                $termIds
            )));
        }

        $terms = [];
        foreach ($byTaxonomy as $taxonomy => $termIds) {
            $terms[] = [
                'taxonomy' => (string) $taxonomy,
                'terms' => $termIds,
            ];
        }

        return $terms;
    }

    /**
     * @return list<array{taxonomy: string, type: string}>
     */
    private function mapTaxonomyFilters(mixed $rows): array
    {
        if (!is_array($rows)) {
            return [];
        }

        $filters = [];
        $seen = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }

            $taxonomy = isset($row['taxonomy']) ? trim((string) $row['taxonomy']) : '';
            $type = isset($row['type']) ? (string) $row['type'] : '';
            if ($taxonomy === '' || ($type !== 'single' && $type !== 'multi') || isset($seen[$taxonomy])) {
                continue;
            }

            $seen[$taxonomy] = true;
            $filters[] = [
                'taxonomy' => $taxonomy,
                'type' => $type,
            ];
        }

        return $filters;
    }

    private function validatedDesign(string $design): string
    {
        $enum = \Municipio\PostsList\Config\AppearanceConfig\PostDesign::class;
        if ($design === '' || !enum_exists($enum) || !method_exists($enum, 'tryFrom')) {
            return $design !== '' ? $design : 'card';
        }

        try {
            $case = $enum::tryFrom($design);
        } catch (\Throwable) {
            return 'card';
        }

        return is_object($case) && isset($case->value) ? (string) $case->value : 'card';
    }
}
