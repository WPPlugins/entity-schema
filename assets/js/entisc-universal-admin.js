/**
 * Entity Schema - Universal Template Admin JavaScript
 * Handles hours copying and template switching
 *
 * Expects entiscUniversalAdmin object to be localized with:
 * - optionName: The option name prefix for form fields
 * - orgSideTypes: blocked-primary business types (hide additional-types
 *   multi-select when the primary type is one of these). Not the full
 *   Organization side: Education-group types are absent by design — an
 *   edu primary may carry additional types.
 * - maxAdditionalTypes: selection cap for the additional-types multi-select
 * - typeConditionalFields: field key => applicable business types, for the
 *   generic show/hide of [data-entisc-conditional-field] wrappers
 */
jQuery(document).ready(function($) {
    'use strict';

    // Get localized data
    var config = window.entiscUniversalAdmin || {};
    var optionName = config.optionName || 'entisc_schema_data';

    // Physical location toggle
    $('.entisc-location-toggle').on('change', function() {
        var hasLocation = $(this).val() === 'yes';
        if (hasLocation) {
            $('#entisc-locations-section').slideDown(300);
        } else {
            $('#entisc-locations-section').slideUp(300);
        }
    });

    // Organization is a parent type with no physical customer-facing location.
    // When selected, default the physical-location toggle to "No" (which hides the
    // Locations section via the handler above). The toggle remains changeable, so a
    // user who does have a location can switch it back to "Yes".
    $('#entisc-business-type').on('change', function() {
        if ($(this).val() === 'Organization') {
            $('.entisc-location-toggle[value="no"]').prop('checked', true).trigger('change');
        }
    });

    // Additional business types (multi-@type). The multi-select only applies
    // to LocalBusiness-side primaries and is capped at maxAdditionalTypes
    // selections. Both disable reasons (option matches the primary; cap
    // reached and option unselected) are computed together in one pass —
    // setting them from separate handlers would clobber each other's state.
    // Selected options always stay enabled so they can be deselected.
    // validate_settings() mirrors both rules server-side.
    var orgSideTypes = config.orgSideTypes || [];
    var maxAdditionalTypes = config.maxAdditionalTypes || 3;

    function syncAdditionalTypeOptions() {
        var primary = $('#entisc-business-type').val();
        var $select = $('#entisc-additional-business-types');
        if (!$select.length) {
            return;
        }
        var atCap = $select.find('option:selected').length >= maxAdditionalTypes;
        $select.find('option').each(function() {
            var isPrimary = $(this).val() === primary;
            var isSelected = $(this).is(':selected');
            $(this).prop('disabled', isPrimary || (atCap && !isSelected));
        });
    }

    // Primary change: hide + clear for an Organization-side primary (a
    // display:none multi-select still POSTs selected options, so the clear
    // matters); otherwise show, deselect the option matching the new primary,
    // and re-sync disabled state.
    $('#entisc-business-type').on('change', function() {
        var primary = $(this).val();
        var $field = $('#entisc-additional-types-field');
        var $select = $('#entisc-additional-business-types');
        if (!$select.length) {
            return;
        }
        if (orgSideTypes.indexOf(primary) !== -1) {
            $select.find('option:selected').prop('selected', false);
            $field.hide();
            return;
        }
        $field.show();
        $select.find('option[value="' + primary + '"]').prop('selected', false);
        syncAdditionalTypeOptions();
    });

    // Selection change: enforce the cap live.
    $('#entisc-additional-business-types').on('change', syncAdditionalTypeOptions);

    // Type-specific conditional fields (registry-driven). Each entry in
    // config.typeConditionalFields maps a field key to the business types it
    // applies to; the wrapper [data-entisc-conditional-field="<key>"] shows
    // when any current @type member matches (custom type overrides the
    // primary; additional types count — same union resolution as the PHP
    // render and emit paths). Values are NOT cleared on hide: storage is
    // preserved across type switches, gating is emit-time only.
    var typeConditionalFields = config.typeConditionalFields || {};

    function syncTypeConditionalFields() {
        var custom = ($('#universal_custom_business_type').val() || '').trim();
        var nodeTypes = [custom || $('#entisc-business-type').val()];
        var additional = $('#entisc-additional-business-types').val() || [];
        nodeTypes = nodeTypes.concat(additional);
        $.each(typeConditionalFields, function(fieldKey, fieldTypes) {
            var matches = nodeTypes.some(function(t) {
                return fieldTypes.indexOf(t) !== -1;
            });
            $('[data-entisc-conditional-field="' + fieldKey + '"]').toggle(matches);
        });
    }

    $('#entisc-business-type, #entisc-additional-business-types').on('change', syncTypeConditionalFields);
    $('#universal_custom_business_type').on('input change', syncTypeConditionalFields);

    // Toggle a location's hours editor when "Open 24/7" is (un)checked. The
    // hours wrapper is hidden while 24/7 is on, mirroring the server-rendered
    // state (Casino amenity pattern; delegated because location rows are
    // added dynamically).
    $(document).on('change', '.entisc-open-24-7-check', function() {
        $(this).closest('.entisc-field').next('.entisc-hours-wrap').toggle(!this.checked);
    });

    // Copy hours from Monday to all days (existing locations)
    $(document).on('click', '.entisc-copy-hours', function(e) {
        e.preventDefault();
        var target = $(this).data('target');
        var $group = $('[data-group="' + target + '"]');
        var $monday = $group.filter('[data-day="monday"]');

        var mondayOpen = $monday.find('.entisc-hours-open').val();
        var mondayClose = $monday.find('.entisc-hours-close').val();
        var mondayClosed = $monday.find('.entisc-hours-closed').prop('checked');

        $group.not('[data-day="monday"]').each(function() {
            $(this).find('.entisc-hours-open').val(mondayOpen);
            $(this).find('.entisc-hours-close').val(mondayClose);
            $(this).find('.entisc-hours-closed').prop('checked', mondayClosed);
        });
    });

    // "Closed" checkbox - disable time fields when checked
    $(document).on('change', '.entisc-hours-closed', function() {
        var $row = $(this).closest('.entisc-hours-row');
        var isClosed = $(this).prop('checked');
        $row.find('.entisc-hours-open, .entisc-hours-close').prop('disabled', isClosed);
    });

    // Initialize existing closed checkboxes
    $('.entisc-hours-closed:checked').each(function() {
        var $row = $(this).closest('.entisc-hours-row');
        $row.find('.entisc-hours-open, .entisc-hours-close').prop('disabled', true);
    });

    // ============================================
    // Location Management (Pro multi-location)
    // ============================================
    // Derive the next index from existing field names rather than a running
    // counter, so we never reuse an index left behind by a removed location
    // (location indices can be gappy after removals).
    function nextLocationIndex() {
        var max = -1;
        $('#entisc-locations-container').find('[name*="[locations]["]').each(function() {
            var match = this.name.match(/\[locations\]\[(\d+)\]/);
            if (match) {
                max = Math.max(max, parseInt(match[1], 10));
            }
        });
        return max + 1;
    }

    // Add location: clone the hidden template and fill in the new index.
    $(document).on('click', '.entisc-add-location', function(e) {
        e.preventDefault();
        var templateHtml = $('#entisc-location-template').html();
        if (!templateHtml) {
            return;
        }
        var index = nextLocationIndex();
        var html = templateHtml
            .replace(/\{\{INDEX_PLUS_1\}\}/g, index + 1)
            .replace(/\{\{INDEX\}\}/g, index);
        $('#entisc-locations-container').append(html);
    });

    // Remove location.
    $(document).on('click', '.entisc-remove-location', function(e) {
        e.preventDefault();
        if (confirm('Remove this location?')) {
            $(this).closest('.entisc-location-item').fadeOut(300, function() {
                $(this).remove();
            });
        }
    });

    // ============================================
    // Service Management
    // ============================================
    // Derive the next index from existing field names rather than the localized
    // count. When no services are saved the form still renders a seeded row at
    // index 0, so a count-based counter starts at 0 too and the new row reuses
    // index 0 -- its ids/names then collide with the seeded row, which is why a
    // 2nd item's image overwrote the 1st. Scanning the DOM avoids reused indices
    // (and gaps left by removals), exactly like nextLocationIndex() above.
    function nextServiceIndex() {
        var max = -1;
        $('.entisc-services-container').find('[name*="[services]["]').each(function() {
            var match = this.name.match(/\[services\]\[(\d+)\]/);
            if (match) {
                max = Math.max(max, parseInt(match[1], 10));
            }
        });
        return max + 1;
    }

    // Add service
    $('.entisc-add-service').click(function(e) {
        e.preventDefault();
        var serviceIndex = nextServiceIndex();
        var template = '<div class="entisc-service-item" style="background: #f9f9f9; padding: 15px; margin-bottom: 10px; border-radius: 4px; border: 1px solid #ddd;">' +
            '<div class="entisc-field">' +
                '<label>Service/Product Name</label>' +
                '<input type="text" name="' + optionName + '[services][' + serviceIndex + '][name]" placeholder="e.g., Managed IT Services, Computer Sales">' +
            '</div>' +
            '<div class="entisc-field">' +
                '<label>Type</label>' +
                '<select name="' + optionName + '[services][' + serviceIndex + '][type]" style="width: 200px;">' +
                    '<option value="service" selected>Service</option>' +
                    '<option value="product">Product</option>' +
                '</select>' +
                '<span class="description" style="display: block; margin-top: 5px; color: #646970;">' +
                    'Services are intangible (consulting, repairs). Products are tangible items or digital goods.' +
                '</span>' +
            '</div>' +
            '<div class="entisc-field">' +
                '<label>Description</label>' +
                '<textarea name="' + optionName + '[services][' + serviceIndex + '][description]" rows="2"></textarea>' +
            '</div>' +
            '<div class="entisc-field">' +
                '<label>Price (optional)</label>' +
                '<input type="text" name="' + optionName + '[services][' + serviceIndex + '][price]" placeholder="e.g., 99.99" style="width: 150px;">' +
                '<span class="description" style="display: inline-block; margin-left: 10px; color: #646970;">' +
                    'Enter price without currency symbol. Required for Products to appear in rich results.' +
                '</span>' +
            '</div>' +
            '<div class="entisc-field">' +
                '<label>Image</label>' +
                '<div class="entisc-media-field">' +
                    '<input type="url" id="service_image_' + serviceIndex + '_url" name="' + optionName + '[services][' + serviceIndex + '][image_url]" class="entisc-media-url" data-id-field="#service_image_' + serviceIndex + '" data-preview="#service_image_' + serviceIndex + '-preview" placeholder="https://yoursite.com/image.jpg" style="width: 100%; max-width: 500px;">' +
                    '<input type="hidden" id="service_image_' + serviceIndex + '" name="' + optionName + '[services][' + serviceIndex + '][image_id]" class="entisc-media-id">' +
                    '<div style="margin-top: 8px;">' +
                        '<button type="button" class="button entisc-media-upload-btn" data-target="#service_image_' + serviceIndex + '" data-url-field="#service_image_' + serviceIndex + '_url">Select from Media Library</button>' +
                        '<button type="button" class="button button-link-delete entisc-media-remove-btn" data-target="#service_image_' + serviceIndex + '" data-url-field="#service_image_' + serviceIndex + '_url" style="display: none;">Delete Image</button>' +
                    '</div>' +
                    '<div class="entisc-media-preview" id="service_image_' + serviceIndex + '-preview" style="margin-top: 10px;"></div>' +
                '</div>' +
                '<span class="description" style="display: block; margin-top: 5px; color: #646970;">' +
                    'Required for Products to appear in rich results. Minimum 696x696 pixels recommended.' +
                '</span>' +
            '</div>' +
            '<div class="entisc-field-row">' +
                '<div class="entisc-field">' +
                    '<label>Service URL (optional)</label>' +
                    '<input type="url" name="' + optionName + '[services][' + serviceIndex + '][url]">' +
                    '<span class="description" style="display: block; margin-top: 5px; color: #646970;">' +
                        'Set this to the page about this item. On that page Entity Schema outputs a standalone Product/Service node (with price &amp; image) — what Google needs for Product / Merchant Listing rich results. Listed here either way as part of your organization.' +
                    '</span>' +
                '</div>' +
                '<div class="entisc-field">' +
                    '<label>Category (optional)</label>' +
                    '<input type="text" name="' + optionName + '[services][' + serviceIndex + '][category]">' +
                '</div>' +
            '</div>' +
            '<button type="button" class="button button-small button-link-delete entisc-remove-service">Remove Service/Product</button>' +
        '</div>';
        $('.entisc-services-container').append(template);
    });

    // Remove service
    $(document).on('click', '.entisc-remove-service', function(e) {
        e.preventDefault();
        if (confirm('Remove this service/product?')) {
            $(this).closest('.entisc-service-item').fadeOut(300, function() {
                $(this).remove();
            });
        }
    });

    // ============================================
    // Service Area Management
    // ============================================
    var serviceAreaIndex = parseInt(config.serviceAreaIndex, 10) || 1;

    // Add service area
    $('.entisc-add-service-area').click(function(e) {
        e.preventDefault();
        var template = '<div class="entisc-service-area-item" style="background: #f9f9f9; padding: 15px; margin-bottom: 10px; border-radius: 4px; border: 1px solid #ddd;">' +
            '<div class="entisc-field-row">' +
                '<div class="entisc-field">' +
                    '<label>Area Type</label>' +
                    '<select name="' + optionName + '[service_areas][' + serviceAreaIndex + '][type]" style="width: 200px;">' +
                        '<option value="City" selected>City</option>' +
                        '<option value="State">State</option>' +
                        '<option value="Country">Country</option>' +
                        '<option value="AdministrativeArea">AdministrativeArea</option>' +
                    '</select>' +
                '</div>' +
                '<div class="entisc-field" style="flex: 2;">' +
                    '<label>Area Name *</label>' +
                    '<input type="text" name="' + optionName + '[service_areas][' + serviceAreaIndex + '][name]" placeholder="e.g., Santa Fe, New Mexico">' +
                '</div>' +
            '</div>' +
            '<div class="entisc-field">' +
                '<label>Wikipedia/Wikidata URL (Optional)</label>' +
                '<input type="url" name="' + optionName + '[service_areas][' + serviceAreaIndex + '][same_as]" placeholder="https://en.wikipedia.org/wiki/Santa_Fe,_New_Mexico">' +
                '<small>Link to the Wikipedia or Wikidata page for this area for stronger entity signals.</small>' +
            '</div>' +
            '<button type="button" class="button button-small button-link-delete entisc-remove-service-area">Remove Area</button>' +
        '</div>';
        $('#entisc-service-areas-container').append(template);
        serviceAreaIndex++;
    });

    // Remove service area
    $(document).on('click', '.entisc-remove-service-area', function(e) {
        e.preventDefault();
        if (confirm('Remove this service area?')) {
            $(this).closest('.entisc-service-area-item').fadeOut(300, function() {
                $(this).remove();
            });
        }
    });

    // Add a per-location service-area override row. Delegated so it works for
    // dynamically cloned location blocks. Indices come from the location's
    // data-loc-index and the current row count, so cloned locations stay isolated.
    $(document).on('click', '.entisc-loc-add-service-area', function(e) {
        e.preventDefault();
        var $block = $(this).closest('.entisc-loc-service-areas');
        var $items = $block.find('.entisc-loc-sa-items').first();
        var locIndex = $block.data('loc-index');
        var areaIndex = $items.children('.entisc-loc-sa-item').length;
        var row = $('#entisc-loc-sa-row-template').html()
            .replace(/\{\{LOC\}\}/g, locIndex)
            .replace(/\{\{AREA\}\}/g, areaIndex);
        $items.append(row);
    });

    // Remove a per-location service-area override row.
    $(document).on('click', '.entisc-loc-remove-service-area', function(e) {
        e.preventDefault();
        $(this).closest('.entisc-loc-sa-item').remove();
    });

    // ============================================
    // Template Switching
    // ============================================
    var $form = $('#entisc-template-form');
    if ($form.length === 0) {
        $form = $('form[action="options.php"]').first();
    }

    // Handle Switch Template button click
    $('button[name="entisc_switch_template"]').on('click', function(e) {
        e.preventDefault();
        e.stopPropagation();

        var selectedType = $('#entisc-business-type').val();

        if (!selectedType) {
            alert('Please select a business type first.');
            return false;
        }

        // Determine if switching to a specialized template. The map is localized
        // from PHP (Entisc_Admin_UI::specialized_template_labels) so the dialog
        // always matches the server-side routing and can't drift from it.
        var specializedTemplates = config.specializedTemplates || {};

        var typeName = $('#entisc-business-type option:selected').text().trim();
        var message = '';

        if (specializedTemplates[selectedType]) {
            message = 'Switch to "' + specializedTemplates[selectedType] + '" template?\n\n';
            message += '\u2713 Common fields (name, description, contact info, locations) will be preserved.\n';
            message += '\u2713 You\'ll see a specialized form for ' + specializedTemplates[selectedType] + '.\n\n';
            message += 'Continue?';
        } else {
            message = 'Save with ' + typeName + ' business type?\n\n';
            message += '\u2713 Your information will be preserved\n';
            message += '\u2713 You\'ll continue using the Universal template\n\n';
            message += 'Continue?';
        }

        if (!confirm(message)) {
            return false;
        }

        // Remove validation attributes to allow template switching
        var requiredFields = $form.find('input[required], select[required], textarea[required]');
        requiredFields.each(function() {
            $(this).removeAttr('required');
            $(this).prop('required', false);
        });

        // Disable HTML5 validation on the form
        $form.attr('novalidate', 'novalidate');

        // Ensure the switch template flag is set
        if ($form.find('input[name="entisc_switch_template"]').length === 0) {
            $('<input>').attr({
                type: 'hidden',
                name: 'entisc_switch_template',
                value: '1'
            }).appendTo($form);
        }

        // Submit the form using native DOM method
        setTimeout(function() {
            if ($form.length > 0 && $form[0]) {
                HTMLFormElement.prototype.submit.call($form[0]);
            }
        }, 100);

        return false;
    });

    // Restore validation for normal save button
    $('input[type="submit"]:not([name="entisc_switch_template"]), button[type="submit"]:not([name="entisc_switch_template"])').on('click', function() {
        $form.removeAttr('novalidate');
    });
});
