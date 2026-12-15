<?php

/**
 * Inläggslista module: registration, ACF choice loaders, and admin settings UI.
 *
 * @package AlingsasCustomisation
 */

namespace AlingsasCustomisation\Includes\Modules;

use AlingsasCustomisation\Helpers\PostsListSchema;
use AlingsasCustomisation\Plugin;

class PostsList {
    private const FIELD_POST_TYPE = 'field_6940a1b200002';
    private const FIELD_POSTS_PER_PAGE = 'field_6940a1b200003';
    private const FIELD_PAGINATION_ENABLED = 'field_6940a1b200004';
    private const FIELD_ARCHIVE_LINK_ENABLED = 'field_6940a1b200005';
    private const FIELD_ORDER_BY = 'field_6940a1b200006';
    private const FIELD_ORDER = 'field_6940a1b200007';
    private const FIELD_TERMS_REPEATER = 'field_6940a1b200010';
    private const FIELD_TERMS_TAXONOMY = 'field_6940a1b200011';
    private const FIELD_TERMS_VALUES = 'field_6940a1b200012';
    private const FIELD_DESIGN = 'field_6940a1b200021';
    private const FIELD_DATE_SOURCE = 'field_6940a1b200023';
    private const FIELD_DATE_FORMAT = 'field_6940a1b200024';
    private const FIELD_TAXONOMY_FILTERS_REPEATER = 'field_6940a1b200033';
    private const FIELD_TAXONOMY_FILTERS_TAXONOMY = 'field_6940a1b200034';
    private const FIELD_TAXONOMY_FILTERS_TYPE = 'field_6940a1b200035';

    public function __construct() {
        add_action('init', [$this, 'registerModule'], 5);
        add_filter('/Modularity/externalViewPath', [$this, 'addExternalViewPath']);
        add_filter('Modularity/Module/posts-list/TemplatePath', [$this, 'addTemplatePath']);

        add_filter('acf/load_field/key=' . self::FIELD_POST_TYPE, [$this, 'loadPostTypeField']);
        add_filter('acf/load_field/key=' . self::FIELD_POSTS_PER_PAGE, [$this, 'loadPostsPerPageField']);
        add_filter('acf/load_field/key=' . self::FIELD_PAGINATION_ENABLED, [$this, 'loadPaginationEnabledField']);
        add_filter('acf/load_field/key=' . self::FIELD_ARCHIVE_LINK_ENABLED, [$this, 'loadArchiveLinkEnabledField']);
        add_filter('acf/load_field/key=' . self::FIELD_ORDER_BY, [$this, 'loadOrderByField']);
        add_filter('acf/load_field/key=' . self::FIELD_ORDER, [$this, 'loadOrderField']);
        add_filter('acf/load_field/key=' . self::FIELD_TERMS_TAXONOMY, [$this, 'loadTaxonomyField']);
        add_filter('acf/load_field/key=' . self::FIELD_TERMS_VALUES, [$this, 'loadTermsField']);
        add_filter('acf/load_field/key=' . self::FIELD_DESIGN, [$this, 'loadDesignField']);
        add_filter('acf/load_field/key=' . self::FIELD_DATE_SOURCE, [$this, 'loadDateSourceField']);
        add_filter('acf/load_field/key=' . self::FIELD_DATE_FORMAT, [$this, 'loadDateFormatField']);
        add_filter('acf/load_field/key=' . self::FIELD_TAXONOMY_FILTERS_TAXONOMY, [$this, 'loadTaxonomyField']);
        add_filter('acf/load_field/key=' . self::FIELD_TAXONOMY_FILTERS_TYPE, [$this, 'loadTaxonomyFilterTypeField']);

        add_action('wp_ajax_alingsas_posts_list_post_type_config', [$this, 'ajaxPostTypeConfig']);
        add_action('acf/input/admin_enqueue_scripts', [$this, 'enqueueSettingsScript']);
        add_action('admin_notices', [$this, 'renderAttributeDriftNotice']);
    }

    /**
     * Register before Modularity's ModuleManager::init() on priority 10.
     */
    public function registerModule(): void {
        if (function_exists('modularity_register_module')) {
            modularity_register_module(Plugin::PATH . '/modules/PostsList/', 'PostsList');
        }
    }

    /**
     * @param array<string, string> $paths
     * @return array<string, string>
     */
    public function addExternalViewPath(array $paths): array {
        $paths['mod-posts-list'] = Plugin::PATH . '/views/modules/posts-list';

        return $paths;
    }

    /**
     * @param array<int, string> $paths
     * @return array<int, string>
     */
    public function addTemplatePath(array $paths): array {
        $paths[] = Plugin::PATH . '/views/modules/posts-list';

        return $paths;
    }

    /**
     * @param array<string, mixed> $field
     * @return array<string, mixed>
     */
    public function loadPostTypeField(array $field): array {
        if ($this->isFieldGroupEditor()) {
            return $field;
        }

        $defaults = PostsListSchema::getBlockAttributeDefaults();
        $field['choices'] = PostsListSchema::getPostTypeChoices();
        $field['default_value'] = $defaults['postType'] ?? 'post';

        return $field;
    }

    /**
     * @param array<string, mixed> $field
     * @return array<string, mixed>
     */
    public function loadPostsPerPageField(array $field): array {
        if ($this->isFieldGroupEditor()) {
            return $field;
        }

        $defaults = PostsListSchema::getBlockAttributeDefaults();
        $postsPerPage = $defaults['postsPerPage'] ?? 12;
        $field['default_value'] = is_numeric($postsPerPage) ? (int) $postsPerPage : 12;

        return $field;
    }

    /**
     * @param array<string, mixed> $field
     * @return array<string, mixed>
     */
    public function loadPaginationEnabledField(array $field): array {
        if ($this->isFieldGroupEditor()) {
            return $field;
        }

        $field['default_value'] = $this->defaultFlag('paginationEnabled');

        return $field;
    }

    /**
     * @param array<string, mixed> $field
     * @return array<string, mixed>
     */
    public function loadArchiveLinkEnabledField(array $field): array {
        if ($this->isFieldGroupEditor()) {
            return $field;
        }

        $field['default_value'] = $this->defaultFlag('archiveLinkEnabled');

        return $field;
    }

    /**
     * @param array<string, mixed> $field
     * @return array<string, mixed>
     */
    public function loadOrderByField(array $field): array {
        if ($this->isFieldGroupEditor()) {
            return $field;
        }

        $defaults = PostsListSchema::getBlockAttributeDefaults();
        $field['choices'] = $this->choicesWithSavedValue(
            PostsListSchema::getOrderByChoices($this->resolveCurrentPostType()),
            'pl_order_by'
        );
        $field['default_value'] = $defaults['orderBy'] ?? 'date';

        return $field;
    }

    /**
     * @param array<string, mixed> $field
     * @return array<string, mixed>
     */
    public function loadOrderField(array $field): array {
        if ($this->isFieldGroupEditor()) {
            return $field;
        }

        $defaults = PostsListSchema::getBlockAttributeDefaults();
        $field['choices'] = PostsListSchema::getOrderChoices();
        $field['default_value'] = $defaults['order'] ?? 'desc';

        return $field;
    }

    /**
     * Taxonomy selects in both the pre-filter repeater and the visitor filter repeater.
     *
     * @param array<string, mixed> $field
     * @return array<string, mixed>
     */
    public function loadTaxonomyField(array $field): array {
        if ($this->isFieldGroupEditor()) {
            return $field;
        }

        $choices = [];
        foreach (PostsListSchema::getTaxonomiesForPostType($this->resolveCurrentPostType()) as $slug => $taxonomy) {
            if (!is_array($taxonomy)) {
                continue;
            }

            $choices[(string) $slug] = (string) ($taxonomy['label'] ?? $slug);
        }

        $field['choices'] = $choices;

        return $field;
    }

    /**
     * Every term for the current post type, keyed by term ID.
     * Admin JS limits each repeater row to the terms of its selected taxonomy.
     *
     * @param array<string, mixed> $field
     * @return array<string, mixed>
     */
    public function loadTermsField(array $field): array {
        if ($this->isFieldGroupEditor()) {
            return $field;
        }

        $choices = [];
        foreach (PostsListSchema::getTaxonomiesForPostType($this->resolveCurrentPostType()) as $taxonomy) {
            if (!is_array($taxonomy)) {
                continue;
            }

            foreach ($taxonomy['terms'] ?? [] as $term) {
                if (!is_array($term) || !isset($term['id'])) {
                    continue;
                }

                $choices[(string) $term['id']] = (string) ($term['name'] ?? $term['id']);
            }
        }

        $field['choices'] = $choices;

        return $field;
    }

    /**
     * @param array<string, mixed> $field
     * @return array<string, mixed>
     */
    public function loadDesignField(array $field): array {
        if ($this->isFieldGroupEditor()) {
            return $field;
        }

        $defaults = PostsListSchema::getBlockAttributeDefaults();
        $field['choices'] = PostsListSchema::getDesignChoices();
        $field['default_value'] = $defaults['design'] ?? 'card';

        return $field;
    }

    /**
     * @param array<string, mixed> $field
     * @return array<string, mixed>
     */
    public function loadDateSourceField(array $field): array {
        if ($this->isFieldGroupEditor()) {
            return $field;
        }

        $defaults = PostsListSchema::getBlockAttributeDefaults();
        $field['choices'] = $this->choicesWithSavedValue(
            PostsListSchema::getDateSourceChoices($this->resolveCurrentPostType()),
            'pl_date_source'
        );
        $field['default_value'] = $defaults['dateSource'] ?? 'post_date';

        return $field;
    }

    /**
     * @param array<string, mixed> $field
     * @return array<string, mixed>
     */
    public function loadDateFormatField(array $field): array {
        if ($this->isFieldGroupEditor()) {
            return $field;
        }

        $defaults = PostsListSchema::getBlockAttributeDefaults();
        $field['choices'] = PostsListSchema::getDateFormatChoices();
        $field['default_value'] = $defaults['dateFormat'] ?? 'date';

        return $field;
    }

    /**
     * @param array<string, mixed> $field
     * @return array<string, mixed>
     */
    public function loadTaxonomyFilterTypeField(array $field): array {
        if ($this->isFieldGroupEditor()) {
            return $field;
        }

        $field['choices'] = PostsListSchema::getTaxonomyFilterTypeChoices();

        return $field;
    }

    public function ajaxPostTypeConfig(): void {
        check_ajax_referer('alingsas_posts_list_config', 'nonce');

        if (!current_user_can('edit_posts')) {
            wp_send_json_error(null, 403);
        }

        $postType = sanitize_key(wp_unslash((string) ($_REQUEST['postType'] ?? '')));
        if (!post_type_exists($postType)) {
            wp_send_json_error(null, 400);
        }

        wp_send_json_success($this->buildPostTypeConfig($postType));
    }

    public function enqueueSettingsScript(): void {
        $screen = get_current_screen();
        if (!$screen || $screen->post_type !== 'mod-posts-list') {
            return;
        }

        wp_enqueue_script(
            'alingsas-posts-list-settings',
            dirname(plugin_dir_url(__DIR__)) . '/assets/admin/posts-list-settings.js',
            ['acf-input', 'jquery'],
            Plugin::VERSION,
            true
        );

        wp_localize_script('alingsas-posts-list-settings', 'alingsasPostsListSettings', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('alingsas_posts_list_config'),
            'action' => 'alingsas_posts_list_post_type_config',
            'fieldKeys' => [
                'postType' => self::FIELD_POST_TYPE,
                'orderBy' => self::FIELD_ORDER_BY,
                'order' => self::FIELD_ORDER,
                'termsRepeater' => self::FIELD_TERMS_REPEATER,
                'termsTaxonomy' => self::FIELD_TERMS_TAXONOMY,
                'termsValues' => self::FIELD_TERMS_VALUES,
                'design' => self::FIELD_DESIGN,
                'dateSource' => self::FIELD_DATE_SOURCE,
                'taxonomyFiltersRepeater' => self::FIELD_TAXONOMY_FILTERS_REPEATER,
                'taxonomyFiltersTaxonomy' => self::FIELD_TAXONOMY_FILTERS_TAXONOMY,
            ],
            'initialConfig' => $this->buildPostTypeConfig($this->resolveCurrentPostType()),
            'labels' => [
                'emptyTaxonomy' => __('- Välj taxonomi -', 'municipio-customisation'),
            ],
        ]);
    }

    public function renderAttributeDriftNotice(): void {
        if (!current_user_can('manage_options')) {
            return;
        }

        $screen = get_current_screen();
        if (!$screen || $screen->post_type !== 'mod-posts-list') {
            return;
        }

        $drift = PostsListSchema::getAttributeDrift();
        $added = $this->stringList($drift['added'] ?? []);
        $removed = $this->stringList($drift['removed'] ?? []);
        if ($added === [] && $removed === []) {
            return;
        }

        echo '<div class="notice notice-warning"><p>';
        echo esc_html(sprintf(
            /* translators: %s: Gutenberg block name */
            __('Inläggslistan speglar inte längre attributen i blocket %s.', 'municipio-customisation'),
            PostsListSchema::BLOCK_NAME
        ));

        if ($added !== []) {
            echo ' ';
            echo esc_html(sprintf(
                /* translators: %s: comma-separated attribute keys added on the block */
                __('Tillagda attribut: %s.', 'municipio-customisation'),
                implode(', ', $added)
            ));
        }

        if ($removed !== []) {
            echo ' ';
            echo esc_html(sprintf(
                /* translators: %s: comma-separated attribute keys removed from the block */
                __('Borttagna attribut: %s.', 'municipio-customisation'),
                implode(', ', $removed)
            ));
        }

        echo '</p></div>';
    }

    /**
     * @return array<string, mixed>
     */
    private function buildPostTypeConfig(string $postType): array {
        $defaults = PostsListSchema::getBlockAttributeDefaults();

        return [
            'postType' => $postType,
            'orderByChoices' => PostsListSchema::getOrderByChoices($postType),
            'dateSourceChoices' => PostsListSchema::getDateSourceChoices($postType),
            'taxonomies' => array_values(PostsListSchema::getTaxonomiesForPostType($postType)),
            'schemaType' => PostsListSchema::getSchemaTypeForPostType($postType),
            'preset' => PostsListSchema::getPresetForPostType($postType),
            'defaults' => [
                'orderBy' => $defaults['orderBy'] ?? 'date',
                'order' => $defaults['order'] ?? 'desc',
                'dateSource' => $defaults['dateSource'] ?? 'post_date',
                'design' => $defaults['design'] ?? 'card',
            ],
        ];
    }

    /**
     * Posted pl_post_type wins so validation after a post-type change uses the new choices.
     */
    private function resolveCurrentPostType(): string {
        if (isset($_POST['acf'][self::FIELD_POST_TYPE]) && is_string($_POST['acf'][self::FIELD_POST_TYPE])) {
            $posted = sanitize_key(wp_unslash($_POST['acf'][self::FIELD_POST_TYPE]));
            if ($posted !== '') {
                return $posted;
            }
        }

        $postId = $this->resolveCurrentPostId();
        if ($postId > 0) {
            $saved = get_post_meta($postId, 'pl_post_type', true);
            if (is_string($saved) && $saved !== '') {
                $saved = sanitize_key($saved);
                if ($saved !== '') {
                    return $saved;
                }
            }
        }

        $defaults = PostsListSchema::getBlockAttributeDefaults();
        $fallback = $defaults['postType'] ?? 'post';
        $fallback = is_string($fallback) ? sanitize_key($fallback) : 'post';

        return $fallback !== '' ? $fallback : 'post';
    }

    private function resolveCurrentPostId(): int {
        if (isset($_GET['post'])) {
            return (int) $_GET['post'];
        }

        if (isset($_POST['post_ID'])) {
            return (int) $_POST['post_ID'];
        }

        if (isset($_POST['post_id']) && is_scalar($_POST['post_id'])) {
            return (int) $_POST['post_id'];
        }

        $postId = get_the_ID();

        return is_numeric($postId) ? (int) $postId : 0;
    }

    /**
     * Keep a stored choice visible when the post type's live list no longer includes it.
     *
     * @param array<int|string, string> $choices
     * @return array<int|string, string>
     */
    private function choicesWithSavedValue(array $choices, string $metaKey): array {
        $postId = $this->resolveCurrentPostId();
        if ($postId <= 0) {
            return $choices;
        }

        $saved = get_post_meta($postId, $metaKey, true);
        if (!is_string($saved) && !is_numeric($saved)) {
            return $choices;
        }

        $saved = (string) $saved;
        if ($saved === '' || array_key_exists($saved, $choices)) {
            return $choices;
        }

        $choices[$saved] = $saved;

        return $choices;
    }

    private function defaultFlag(string $key): int {
        $defaults = PostsListSchema::getBlockAttributeDefaults();

        return !empty($defaults[$key]) ? 1 : 0;
    }

    private function isFieldGroupEditor(): bool {
        return get_post_type() === 'acf-field-group';
    }

    /**
     * @param mixed $values
     * @return array<int, string>
     */
    private function stringList($values): array {
        if (!is_array($values)) {
            return [];
        }

        $list = [];
        foreach ($values as $value) {
            if (is_string($value) && $value !== '') {
                $list[] = $value;
            }
        }

        return $list;
    }
}
