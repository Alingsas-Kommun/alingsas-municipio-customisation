<?php

namespace AlingsasCustomisation\Lib;

/**
 * Imagick editor that caps the resolution WordPress renders PDF previews at.
 *
 * Core always renders page one at 128 dpi, which turns a large-format PDF
 * (a plan drawing or map of several metres) into a JPG of tens of thousands of
 * pixels. That file is saved as the attachment's "full" size and then has to be
 * loaded again to make thumbnails, which runs out of memory.
 *
 * This file extends a core class that is not loaded until an image is edited,
 * so it must only be required from PdfPreview::selectEditor(), never from the
 * plugin bootstrap.
 */
class PdfPreviewImageEditor extends \WP_Image_Editor_Imagick
{
    /** Core's default rendering resolution. */
    public const DEFAULT_DPI = 128;

    /** Never go below this, so the render stays legible and valid. */
    private const MIN_DPI = 8;

    /**
     * @return string|\WP_Error Source to read, as in core.
     */
    protected function pdf_setup()
    {
        $source = parent::pdf_setup();

        if (is_wp_error($source)) {
            return $source;
        }

        try {
            $dpi = $this->resolveDpi();
            $this->image->setResolution($dpi, $dpi);
        } catch (\Throwable $e) {
            // Keep core's resolution if the page size can't be determined.
        }

        return $source;
    }

    /**
     * Highest dpi, up to core's default, that keeps the longest side of the
     * rendered page within the allowed pixel size.
     */
    private function resolveDpi(): int
    {
        /**
         * Filters the longest side, in pixels, of a rendered PDF preview.
         *
         * @param int $maxSide Default 2560, matching WordPress's big image threshold.
         */
        $maxSide = (int) apply_filters('alingsas/pdf_preview_max_side', 2560);

        $probe = new \Imagick();
        $probe->setResolution(72, 72);
        $probe->pingImage($this->file . '[0]');

        // At 72 dpi one pixel is one PDF point.
        $longestPt = max($probe->getImageWidth(), $probe->getImageHeight());
        $probe->clear();

        if ($maxSide < 1 || $longestPt < 1) {
            return self::DEFAULT_DPI;
        }

        $dpi = (int) floor($maxSide / $longestPt * 72);

        return max(self::MIN_DPI, min(self::DEFAULT_DPI, $dpi));
    }
}
