/**
 * Entity Schema - FAQ Admin Metabox JavaScript
 * Handles add/remove/reorder FAQ functionality and link insertion
 *
 * Expects entiscFaqAdmin object with faqIndex property to be localized
 */
jQuery(document).ready(function($) {
    // Get initial FAQ index from localized data
    var faqIndex = (typeof entiscFaqAdmin !== 'undefined' && entiscFaqAdmin.faqIndex)
        ? parseInt(entiscFaqAdmin.faqIndex, 10)
        : 1;

    // Initialize sortable for drag-and-drop reordering
    $('#entisc-faq-repeater').sortable({
        handle: '.entisc-faq-drag-handle',
        placeholder: 'ui-sortable-placeholder',
        cursor: 'move',
        opacity: 0.8,
        tolerance: 'pointer',
        start: function(e, ui) {
            ui.placeholder.height(ui.item.height());
        },
        update: function(e, ui) {
            // Renumber items after reordering
            renumberItems();
        }
    });

    // Function to renumber all items and update field names
    function renumberItems() {
        $('.entisc-faq-item').each(function(i) {
            var $item = $(this);
            var type = $item.data('type') || 'faq';

            // Update field names to preserve order on save
            $item.find('.entisc-faq-type-field').attr('name', 'entisc_faqs[' + i + '][type]');

            if (type === 'heading') {
                $item.find('.entisc-faq-heading-field').attr('name', 'entisc_faqs[' + i + '][text]');
            } else {
                $item.find('.entisc-faq-question-field').attr('name', 'entisc_faqs[' + i + '][question]');
                $item.find('.entisc-faq-answer-field').attr('name', 'entisc_faqs[' + i + '][answer]');
            }
        });
    }

    // Link toolbar HTML template
    var linkToolbarHtml = '<div class="entisc-faq-answer-toolbar">' +
        '<button type="button" class="button button-small entisc-insert-link" title="Insert Link"><span class="dashicons dashicons-admin-links"></span></button>' +
        '<button type="button" class="button button-small entisc-remove-link" title="Remove Link"><span class="dashicons dashicons-editor-unlink"></span></button>' +
        '</div>';

    // Add FAQ button
    $('#entisc-add-faq').on('click', function() {
        var newRow = '<div class="entisc-faq-item entisc-faq-type-faq" data-type="faq">' +
            '<h4>' +
                '<span class="entisc-faq-drag-handle" title="Drag to reorder">\u22EE\u22EE</span>' +
                '<span class="entisc-faq-number">FAQ</span>' +
                '<a href="#" class="entisc-remove-faq">Remove</a>' +
            '</h4>' +
            '<input type="hidden" name="entisc_faqs[' + faqIndex + '][type]" value="faq" class="entisc-faq-type-field" />' +
            '<div class="entisc-faq-field">' +
                '<label>Question:</label>' +
                '<input type="text" name="entisc_faqs[' + faqIndex + '][question]" value="" class="entisc-faq-question-field" />' +
            '</div>' +
            '<div class="entisc-faq-field">' +
                '<label>Answer:</label>' +
                linkToolbarHtml +
                '<textarea name="entisc_faqs[' + faqIndex + '][answer]" class="entisc-faq-answer-field"></textarea>' +
            '</div>' +
        '</div>';
        $('#entisc-faq-repeater').append(newRow);
        faqIndex++;
        renumberItems();
    });

    // Add Heading button
    $('#entisc-add-heading').on('click', function() {
        var newRow = '<div class="entisc-faq-item entisc-faq-type-heading" data-type="heading">' +
            '<h4>' +
                '<span class="entisc-faq-drag-handle" title="Drag to reorder">\u22EE\u22EE</span>' +
                '<span class="entisc-faq-number">Section Heading</span>' +
                '<a href="#" class="entisc-remove-faq">Remove</a>' +
            '</h4>' +
            '<input type="hidden" name="entisc_faqs[' + faqIndex + '][type]" value="heading" class="entisc-faq-type-field" />' +
            '<div class="entisc-faq-field">' +
                '<label>Heading Text:</label>' +
                '<input type="text" name="entisc_faqs[' + faqIndex + '][text]" value="" class="entisc-faq-heading-field" placeholder="e.g., Getting Started, Features, etc." />' +
            '</div>' +
        '</div>';
        $('#entisc-faq-repeater').append(newRow);
        faqIndex++;
        renumberItems();
    });

    // Remove item button (delegated event)
    $(document).on('click', '.entisc-remove-faq', function(e) {
        e.preventDefault();
        var itemType = $(this).closest('.entisc-faq-item').data('type') || 'FAQ';
        var confirmMsg = itemType === 'heading' ? 'Remove this heading?' : 'Remove this FAQ?';
        if (confirm(confirmMsg)) {
            $(this).closest('.entisc-faq-item').remove();
            renumberItems();
        }
    });

    // Insert Link button (delegated for dynamic items)
    $(document).on('click', '.entisc-insert-link', function(e) {
        e.preventDefault();
        var $textarea = $(this).closest('.entisc-faq-field').find('.entisc-faq-answer-field');
        if (!$textarea.length) {
            return;
        }

        var textarea = $textarea[0];
        var start = textarea.selectionStart;
        var end = textarea.selectionEnd;
        var text = textarea.value;
        var selectedText = text.substring(start, end);

        var url = prompt('Enter URL:', 'https://');
        if (!url || url === 'https://') {
            return;
        }

        var linkText = selectedText;
        if (!linkText) {
            linkText = prompt('Enter link text:');
            if (!linkText) {
                return;
            }
        }

        var newTab = confirm('Open link in a new tab?');
        var tag;
        if (newTab) {
            tag = '<a href="' + url + '" target="_blank" rel="noopener noreferrer">' + linkText + '</a>';
        } else {
            tag = '<a href="' + url + '">' + linkText + '</a>';
        }

        textarea.value = text.substring(0, start) + tag + text.substring(end);
        textarea.focus();
        var cursorPos = start + tag.length;
        textarea.setSelectionRange(cursorPos, cursorPos);
        $textarea.trigger('change');
    });

    // Remove Link button (delegated for dynamic items)
    $(document).on('click', '.entisc-remove-link', function(e) {
        e.preventDefault();
        var $textarea = $(this).closest('.entisc-faq-field').find('.entisc-faq-answer-field');
        if (!$textarea.length) {
            return;
        }

        var textarea = $textarea[0];
        var start = textarea.selectionStart;
        var end = textarea.selectionEnd;
        var text = textarea.value;

        // If text is selected, strip <a> tags only within the selection
        if (start !== end) {
            var selected = text.substring(start, end);
            var stripped = selected.replace(/<a\s[^>]*>(.*?)<\/a>/gi, '$1');
            textarea.value = text.substring(0, start) + stripped + text.substring(end);
            textarea.focus();
            textarea.setSelectionRange(start, start + stripped.length);
        } else {
            // No selection - strip all <a> tags in the entire textarea
            var stripped = text.replace(/<a\s[^>]*>(.*?)<\/a>/gi, '$1');
            textarea.value = stripped;
            textarea.focus();
        }
        $textarea.trigger('change');
    });
});
