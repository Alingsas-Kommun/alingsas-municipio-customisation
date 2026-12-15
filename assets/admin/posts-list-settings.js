/**
 * Inläggslista: keep ordering, date source, and taxonomy filters aligned
 * with the selected post type.
 *
 * Plain ES5, served as-is (see includes/modules/PostsList.php).
 * Saved orderBy, order, dateSource, and design are left as the editor saved
 * them on load. Changing post type loads a fresh config over AJAX.
 */
(function ($) {
    if (typeof acf === 'undefined' || !window.alingsasPostsListSettings) {
        return;
    }

    var settings = window.alingsasPostsListSettings;
    var keys = settings.fieldKeys || {};
    var labels = settings.labels || {};
    var currentConfig = settings.initialConfig || {};
    var taxonomyMap = {};
    var requestSerial = 0;

    buildTaxonomyMap(currentConfig);

    function buildTaxonomyMap(config) {
        taxonomyMap = {};
        var taxonomies = (config && config.taxonomies) || [];

        for (var i = 0; i < taxonomies.length; i++) {
            var taxonomy = taxonomies[i];
            if (taxonomy && taxonomy.slug) {
                taxonomyMap[String(taxonomy.slug)] = taxonomy;
            }
        }
    }

    function hasKeys(obj) {
        if (!obj || typeof obj !== 'object') {
            return false;
        }

        return Object.keys(obj).length > 0;
    }

    // Post edit screen: one form. Block editor: each block has its own fields.
    function scopeOf($el) {
        var $scope = $el.closest('.acf-block-fields, .acf-block-form, form');
        return $scope.length ? $scope : $(document);
    }

    function fieldBox(key, $scope) {
        return $scope.find('.acf-field[data-key="' + key + '"]').first();
    }

    function configFromResponse(response) {
        if (!response || typeof response !== 'object' || response.success === false) {
            return null;
        }

        var data = response;
        if (response.success === true && response.data && typeof response.data === 'object') {
            data = response.data;
        }

        if (!data.orderByChoices && !data.dateSourceChoices && !data.taxonomies && !data.defaults && !data.preset) {
            return null;
        }

        return data;
    }

    function choicesToOptions(choices, targetValue) {
        var options = [];
        var hasTarget = false;
        var target = targetValue == null ? '' : String(targetValue);

        if (choices) {
            for (var value in choices) {
                if (!Object.prototype.hasOwnProperty.call(choices, value)) {
                    continue;
                }
                options.push({ value: String(value), label: choices[value] });
                if (String(value) === target) {
                    hasTarget = true;
                }
            }
        }

        // Presets such as startDate may not exist until the first import.
        if (target !== '' && !hasTarget) {
            options.push({ value: target, label: target });
        }

        return options;
    }

    function taxonomyOptions() {
        var options = [{
            value: '',
            label: labels.emptyTaxonomy || '- Välj taxonomi -'
        }];
        var taxonomies = currentConfig.taxonomies || [];

        for (var i = 0; i < taxonomies.length; i++) {
            var taxonomy = taxonomies[i];
            if (!taxonomy || !taxonomy.slug) {
                continue;
            }
            options.push({
                value: String(taxonomy.slug),
                label: taxonomy.label || taxonomy.slug
            });
        }

        return options;
    }

    /**
     * Rebuild options in place. ACF ui:1 wraps the terms <select> in Select2,
     * which refreshes when the underlying select fires change.
     */
    function fillSelect($select, options, selected, multiple) {
        var element = $select.get(0);
        if (!element) {
            return;
        }

        var selectedMap = {};
        var selectedList = [];
        var values = multiple
            ? ($.isArray(selected) ? selected : (selected === undefined || selected === null || selected === '' ? [] : [selected]))
            : [selected == null ? '' : String(selected)];

        for (var i = 0; i < values.length; i++) {
            var selectedValue = String(values[i]);
            if (multiple && selectedValue === '') {
                continue;
            }
            if (!selectedMap[selectedValue]) {
                selectedMap[selectedValue] = true;
                selectedList.push(selectedValue);
            }
        }

        var allowed = {};
        element.options.length = 0;

        for (var j = 0; j < options.length; j++) {
            var value = String(options[j].value);
            var label = options[j].label == null ? '' : String(options[j].label);
            var isSelected = !!selectedMap[value];
            allowed[value] = true;
            element.add(new Option(label, value, isSelected, isSelected));
        }

        if (multiple) {
            var keep = [];
            for (var k = 0; k < selectedList.length; k++) {
                if (allowed[selectedList[k]]) {
                    keep.push(selectedList[k]);
                }
            }
            $select.val(keep);
        } else {
            var single = selectedList.length ? selectedList[0] : '';
            $select.val(allowed[single] ? single : '');
        }

        $select.trigger('change');
    }

    function ensureOption($select, value) {
        var stringValue = String(value);
        var exists = false;

        $select.find('option').each(function () {
            if (String(this.value) === stringValue) {
                exists = true;
            }
        });

        if (!exists) {
            $select.append(new Option(stringValue, stringValue));
        }
    }

    function readSingleValue($field) {
        if (!$field || !$field.length) {
            return '';
        }

        var $select = $field.find('select').first();
        if ($select.length) {
            var current = $select.val();
            if ($.isArray(current)) {
                return current.length ? String(current[0]) : '';
            }
            return current == null ? '' : String(current);
        }

        var $checked = $field.find('input:checked').first();
        return $checked.length ? String($checked.val()) : '';
    }

    function writeSingleValue($field, value) {
        if (!$field || !$field.length || value == null) {
            return;
        }

        var stringValue = String(value);
        var $select = $field.find('select').first();
        if ($select.length) {
            ensureOption($select, stringValue);
            $select.val(stringValue).trigger('change');
            return;
        }

        var $input = $field.find('input').filter(function () {
            return String($(this).val()) === stringValue;
        }).first();

        if ($input.length) {
            $input.prop('checked', true).trigger('change');
        }
    }

    function nudgeField($field) {
        if (!$field || !$field.length) {
            return;
        }

        var $select = $field.find('select').first();
        if ($select.length) {
            $select.trigger('change');
            return;
        }

        var $checked = $field.find('input:checked').first();
        if ($checked.length) {
            $checked.trigger('change');
        }
    }

    function rebuildFieldSelect($field, choices, targetValue) {
        if (!$field || !$field.length) {
            return;
        }

        var $select = $field.find('select').first();
        var target = targetValue == null ? '' : String(targetValue);
        if (!$select.length) {
            writeSingleValue($field, target);
            return;
        }

        fillSelect($select, choicesToOptions(choices, target), target, false);
    }

    function selectInRow($row, key) {
        return $row.find('.acf-field[data-key="' + key + '"] select').first();
    }

    function refreshTermsSelect($row) {
        if (!$row || !$row.length || $row.hasClass('acf-clone')) {
            return;
        }

        var $taxonomy = selectInRow($row, keys.termsTaxonomy);
        var $terms = selectInRow($row, keys.termsValues);
        if (!$terms.length) {
            return;
        }

        var slug = $taxonomy.length ? $taxonomy.val() : '';
        if ($.isArray(slug)) {
            slug = slug.length ? slug[0] : '';
        }
        slug = slug == null ? '' : String(slug);

        // Leave rows for a post type this config does not describe untouched.
        if (slug && !taxonomyMap[slug]) {
            return;
        }

        var taxonomy = slug ? taxonomyMap[slug] : null;
        var terms = (taxonomy && taxonomy.terms) || [];
        var allowed = {};
        var options = [];

        for (var i = 0; i < terms.length; i++) {
            var term = terms[i];
            if (!term || term.id === undefined || term.id === null) {
                continue;
            }
            var id = String(term.id);
            allowed[id] = true;
            options.push({ value: id, label: term.name || id });
        }

        var current = $terms.val() || [];
        if (!$.isArray(current)) {
            current = current ? [current] : [];
        }

        var keep = [];
        for (var j = 0; j < current.length; j++) {
            var currentId = String(current[j]);
            if (allowed[currentId]) {
                keep.push(currentId);
            }
        }

        fillSelect($terms, options, keep, true);
    }

    function rebuildTaxonomySelect($select) {
        var current = $select.val() || '';
        if ($.isArray(current)) {
            current = current.length ? current[0] : '';
        }
        current = current == null ? '' : String(current);
        var next = current && taxonomyMap[current] ? current : '';
        fillSelect($select, taxonomyOptions(), next, false);
    }

    function rebuildRowTaxonomySelects($row) {
        if (!$row || !$row.length || $row.hasClass('acf-clone')) {
            return;
        }

        var $selects = selectInRow($row, keys.termsTaxonomy);
        var $filters = selectInRow($row, keys.taxonomyFiltersTaxonomy);
        if ($filters.length) {
            $selects = $selects.add($filters);
        }

        $selects.each(function () {
            rebuildTaxonomySelect($(this));
        });
    }

    function eachTermRow($scope, callback) {
        $scope.find('.acf-field[data-key="' + keys.termsRepeater + '"] .acf-row').each(function () {
            var $row = $(this);
            if ($row.hasClass('acf-clone')) {
                return;
            }
            callback($row);
        });
    }

    function eachTaxonomyRow($scope, callback) {
        var selector = [
            '.acf-field[data-key="' + keys.termsRepeater + '"] .acf-row',
            '.acf-field[data-key="' + keys.taxonomyFiltersRepeater + '"] .acf-row'
        ].join(', ');

        $scope.find(selector).each(function () {
            var $row = $(this);
            if ($row.hasClass('acf-clone')) {
                return;
            }
            if (!selectInRow($row, keys.termsTaxonomy).length && !selectInRow($row, keys.taxonomyFiltersTaxonomy).length) {
                return;
            }
            callback($row);
        });
    }

    function applyConfig(data, $scope) {
        currentConfig = data || {};
        buildTaxonomyMap(currentConfig);

        var preset = currentConfig.preset;
        var usePreset = hasKeys(preset);
        var defaults = currentConfig.defaults || {};
        var $orderBy = fieldBox(keys.orderBy, $scope);
        var $dateSource = fieldBox(keys.dateSource, $scope);
        var orderByTarget;
        var dateSourceTarget;

        if (usePreset) {
            orderByTarget = preset.orderBy != null ? preset.orderBy : readSingleValue($orderBy);
            dateSourceTarget = preset.dateSource != null ? preset.dateSource : readSingleValue($dateSource);
        } else {
            orderByTarget = defaults.orderBy;
            dateSourceTarget = defaults.dateSource;
        }

        rebuildFieldSelect($orderBy, currentConfig.orderByChoices, orderByTarget);
        rebuildFieldSelect($dateSource, currentConfig.dateSourceChoices, dateSourceTarget);

        if (usePreset && preset.order != null) {
            writeSingleValue(fieldBox(keys.order, $scope), preset.order);
        }

        if (usePreset && preset.design != null) {
            writeSingleValue(fieldBox(keys.design, $scope), preset.design);
        } else {
            // Re-evaluate ACF conditionals (columns hidden when design is table).
            nudgeField(fieldBox(keys.design, $scope));
        }

        eachTaxonomyRow($scope, rebuildRowTaxonomySelects);
    }

    function onPostTypeChange($select) {
        var postType = $select.val() || '';
        if ($.isArray(postType)) {
            postType = postType.length ? postType[0] : '';
        }
        postType = String(postType);

        var loadedPostType = currentConfig.postType == null ? '' : String(currentConfig.postType);
        if (postType === loadedPostType) {
            return;
        }

        var serial = ++requestSerial;
        if (!postType) {
            return;
        }

        var $scope = scopeOf($select);

        $.post(settings.ajaxUrl, {
            action: settings.action,
            nonce: settings.nonce,
            postType: postType
        }, null, 'json').done(function (response) {
            if (serial !== requestSerial) {
                return;
            }

            var selectedNow = $select.val() || '';
            if ($.isArray(selectedNow)) {
                selectedNow = selectedNow.length ? selectedNow[0] : '';
            }
            if (String(selectedNow) !== postType) {
                return;
            }

            var data = configFromResponse(response);
            if (!data) {
                return;
            }

            data.postType = postType;
            applyConfig(data, $scope);
        });
    }

    acf.addAction('ready', function ($el) {
        var $scope = ($el && $el.jquery) ? $el : $(document);
        eachTermRow($scope, refreshTermsSelect);
    });

    acf.addAction('append', function ($el) {
        if (!$el) {
            return;
        }

        var $appended = $el.jquery ? $el : $($el);
        if (!$appended.length) {
            return;
        }

        var $rows = $appended.filter('.acf-row').add($appended.find('.acf-row'));
        if (!$rows.length) {
            var $row = $appended.closest('.acf-row');
            if ($row.length) {
                $rows = $row;
            }
        }

        $rows.each(function () {
            var $row = $(this);
            if ($row.hasClass('acf-clone')) {
                return;
            }
            if (!selectInRow($row, keys.termsTaxonomy).length && !selectInRow($row, keys.taxonomyFiltersTaxonomy).length) {
                return;
            }
            rebuildRowTaxonomySelects($row);
        });
    });

    $(document).on(
        'change',
        '.acf-field[data-key="' + keys.termsTaxonomy + '"] select',
        function () {
            var $select = $(this);
            if ($select.closest('.acf-clone').length) {
                return;
            }
            refreshTermsSelect($select.closest('.acf-row'));
        }
    );

    $(document).on(
        'change',
        '.acf-field[data-key="' + keys.postType + '"] select',
        function () {
            onPostTypeChange($(this));
        }
    );
})(jQuery);
