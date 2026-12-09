<?php

namespace AlingsasCustomisation\Includes;

/**
 * Apply the flexible header's mobile margin setting below the desktop breakpoint.
 *
 * Municipio only emits u-margin__*--2 from the desktop value when an item is in
 * both header orders. The mobile value is stored, but it never reaches the markup.
 * Spacing utilities are range breakpoints, so desktop (lg and xl) and mobile
 * (xs, sm and md) need their own classes.
 */
class HeaderResponsiveMargin {
    private const MOBILE_BREAKPOINTS = ['xs', 'sm', 'md'];

    private const DESKTOP_BREAKPOINTS = ['lg', 'xl'];

    private const MARGINS = ['none', 'left', 'right', 'both'];

    public function __construct() {
        add_filter('Municipio/viewData', [$this, 'applyResponsiveMargins'], 20);
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function applyResponsiveMargins(array $data): array {
        if (empty($data['headerData']) || !is_array($data['headerData'])) {
            return $data;
        }

        $storage = $this->hiddenStorage();

        foreach (['upperItems' => 'main_upper', 'lowerItems' => 'main_lower'] as $itemsKey => $section) {
            if (empty($data['headerData'][$itemsKey]) || !is_array($data['headerData'][$itemsKey])) {
                continue;
            }

            $setting = 'header_sortable_section_' . $section;
            $shared = array_intersect(
                $this->orderedItems($setting),
                $this->orderedItems($setting . '_responsive')
            );

            if ($shared === []) {
                continue;
            }

            $desktopSettings = $storage[$setting] ?? [];
            $mobileSettings = $storage[$setting . '_responsive'] ?? [];

            foreach ($data['headerData'][$itemsKey] as $align => $items) {
                if (!is_array($items)) {
                    continue;
                }

                foreach ($items as $name => $classes) {
                    if (!is_string($name) || !is_array($classes) || !in_array($name, $shared, true)) {
                        continue;
                    }

                    $data['headerData'][$itemsKey][$align][$name] = $this->classesForItem(
                        $classes,
                        $this->marginFrom($desktopSettings, $name),
                        $this->marginFrom($mobileSettings, $name)
                    );
                }
            }
        }

        return $data;
    }

    /**
     * Replace the theme's unscoped margin utilities when the two sizes differ.
     *
     * @param array<int, string> $classes
     * @return array<int, string>
     */
    public function classesForItem(array $classes, string $desktopMargin, string $mobileMargin): array {
        $desktopMargin = $this->normalizeMargin($desktopMargin);
        $mobileMargin = $this->normalizeMargin($mobileMargin);

        if ($desktopMargin === $mobileMargin) {
            return $classes;
        }

        $classes = array_values(array_filter(
            $classes,
            static fn ($class): bool => !in_array($class, ['u-margin__left--2', 'u-margin__right--2'], true)
        ));

        return array_merge(
            $classes,
            $this->scopedUtilities($mobileMargin, self::MOBILE_BREAKPOINTS),
            $this->scopedUtilities($desktopMargin, self::DESKTOP_BREAKPOINTS)
        );
    }

    /**
     * @param array<string, mixed> $settings
     */
    private function marginFrom(array $settings, string $name): string {
        $item = $settings[$name] ?? null;

        if (is_object($item)) {
            $item = (array) $item;
        }

        if (!is_array($item)) {
            return 'none';
        }

        return is_string($item['margin'] ?? null) ? $item['margin'] : 'none';
    }

    private function normalizeMargin(string $margin): string {
        return in_array($margin, self::MARGINS, true) ? $margin : 'none';
    }

    /**
     * @param array<int, string> $breakpoints
     * @return array<int, string>
     */
    private function scopedUtilities(string $margin, array $breakpoints): array {
        $directions = match ($margin) {
            'left', 'right' => [$margin],
            'both' => ['left', 'right'],
            default => [],
        };

        $classes = [];

        foreach ($directions as $direction) {
            foreach ($breakpoints as $breakpoint) {
                $classes[] = "u-margin__{$direction}--2@{$breakpoint}";
            }
        }

        return $classes;
    }

    /**
     * @return array<string, mixed>
     */
    private function hiddenStorage(): array {
        $storage = get_theme_mod('header_sortable_hidden_storage', []);

        if (is_object($storage)) {
            $storage = (array) $storage;
        }

        if (is_string($storage)) {
            $decoded = json_decode($storage, true);
            $storage = is_array($decoded) ? $decoded : [];
        }

        if (!is_array($storage)) {
            return [];
        }

        $normalized = [];

        foreach ($storage as $setting => $items) {
            if (!is_string($setting)) {
                continue;
            }

            if (is_object($items)) {
                $items = (array) $items;
            }

            if (!is_array($items)) {
                continue;
            }

            $normalized[$setting] = $items;
        }

        return $normalized;
    }

    /**
     * @return array<int, string>
     */
    private function orderedItems(string $setting): array {
        $items = get_theme_mod($setting, []);

        if (is_object($items)) {
            $items = (array) $items;
        }

        if (is_string($items)) {
            $decoded = json_decode($items, true);
            $items = is_array($decoded) ? $decoded : [];
        }

        if (!is_array($items)) {
            return [];
        }

        return array_values(array_filter(
            $items,
            static fn ($item): bool => is_string($item) && $item !== ''
        ));
    }
}
