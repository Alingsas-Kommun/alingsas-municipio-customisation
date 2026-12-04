<?php

namespace AlingsasCustomisation\Includes;

/**
 * Shows the Rek.ai filter fields that modularity-recommend hides in admin.
 *
 * @upstream-shim id=modularity-recommend-rekai-hidden
 * @upstream-repo modularity-recommend (source/php/AcfFields/php/recommended.php field_628c958c693a9)
 * @upstream-broken The RekAI field group wrapper class is "hidden", so WordPress admin paints it with display:none. The values are still saved and sent to Rek.ai.
 * @upstream-fix-needed Leave the wrapper class empty. helsingborg-stad/modularity-recommend#30.
 * @remove-when field_628c958c693a9 in modularity-recommend/source/php/AcfFields/php/recommended.php has an empty wrapper class.
 * @verify-removal Open a Recommend module and confirm Filter from current page, URL level, and Include pages are visible.
 */
class RecommendRekAiFields
{
    private const GROUP_KEY = 'field_628c958c693a9';

    public function __construct()
    {
        add_filter('acf/prepare_field/key=' . self::GROUP_KEY, [$this, 'unhide']);
    }

    /**
     * @param mixed $field
     * @return mixed
     */
    public function unhide(mixed $field): mixed
    {
        if (!is_array($field)) {
            return $field;
        }

        $class = preg_split('/\s+/', (string) ($field['wrapper']['class'] ?? '')) ?: [];
        $field['wrapper']['class'] = implode(' ', array_values(array_filter(
            $class,
            static fn (string $token): bool => $token !== '' && $token !== 'hidden',
        )));

        return $field;
    }
}
