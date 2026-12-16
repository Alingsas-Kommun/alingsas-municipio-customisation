<?php

namespace AlingsasCustomisation\Includes;

/**
 * Stops large-format PDFs from producing gigantic preview images.
 *
 * WordPress renders the first page of an uploaded PDF at a fixed 128 dpi and
 * keeps the result as a JPG in the media library. For a plan drawing or map
 * that is tens of thousands of pixels wide, which can't be turned into
 * thumbnails within the memory limit and slows the media library down.
 *
 * The preview is rendered with a dpi derived from the page size instead, so
 * the longest side never exceeds 2560 px (filter: alingsas/pdf_preview_max_side).
 * Ordinary A4 PDFs are unaffected.
 *
 * Existing previews are not changed; regenerate them with
 * `wp media regenerate <attachment id>`.
 */
class PdfPreview
{
    public function __construct()
    {
        add_filter('wp_image_editors', [$this, 'selectEditor'], 20);
    }

    /**
     * @param string[] $editors Editor class names in order of preference.
     * @return string[]
     */
    public function selectEditor($editors): array
    {
        $editors = (array) $editors;
        $index = array_search('WP_Image_Editor_Imagick', $editors, true);

        if ($index === false || !extension_loaded('imagick')) {
            return $editors;
        }

        if (!class_exists('WP_Image_Editor_Imagick', false)) {
            require_once ABSPATH . WPINC . '/class-wp-image-editor.php';
            require_once ABSPATH . WPINC . '/class-wp-image-editor-imagick.php';
        }

        if (!class_exists('AlingsasCustomisation\Lib\PdfPreviewImageEditor', false)) {
            require_once dirname(__DIR__) . '/lib/PdfPreviewImageEditor.php';
        }

        $editors[$index] = 'AlingsasCustomisation\Lib\PdfPreviewImageEditor';

        return $editors;
    }
}
