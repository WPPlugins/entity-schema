// Entity Schema v2.0 - Admin JavaScript
jQuery(document).ready(function ($) {
    // Translated strings from PHP (wp_localize_script 'entiscAdmin'); the
    // English text is the fallback when a key is missing.
    var mediaI18n = (window.entiscAdmin && window.entiscAdmin.i18n) || {};
    function mediaText(key, fallback) {
        return mediaI18n[key] || fallback;
    }
    var entiscMediaFrame;

    /**
     * =========================================================================
     * MEDIA LIBRARY FUNCTIONS
     * =========================================================================
     */

    // Media upload for URL-based fields (legacy v1 compatibility)
    function openMediaFrame(targetSelector, previewSelector) {
        if (entiscMediaFrame) {
            entiscMediaFrame.off('select');
        }

        entiscMediaFrame = wp.media({
            title: mediaText('selectImage', 'Select Image'),
            button: { text: mediaText('useThisImage', 'Use this image') },
            multiple: false
        });

        entiscMediaFrame.on('select', function () {
            var attachment = entiscMediaFrame.state().get('selection').first().toJSON();
            if (!attachment || !attachment.url) {
                return;
            }

            var $input = $(targetSelector);
            var $preview = $(previewSelector);

            $input.val(attachment.url).trigger('change');

            if ($preview.length) {
                // Use jQuery attr() for safe URL insertion
                var $img = $('<img>').attr({
                    src: attachment.url,
                    alt: ''
                }).css({
                    maxWidth: '150px',
                    height: 'auto'
                });
                $preview.empty().append($img);
            }
        });

        entiscMediaFrame.open();
    }

    // Media upload for ID-based fields (new v2 base class)
    function openMediaFrameForID($button) {
        var $input = $($button.data('target'));
        var $urlField = $($button.data('url-field'));
        var $preview = $($button.data('target') + '-preview');

        if (entiscMediaFrame) {
            entiscMediaFrame.off('select');
        }

        entiscMediaFrame = wp.media({
            title: mediaText('selectImage', 'Select Image'),
            button: { text: mediaText('useThisImage', 'Use this image') },
            multiple: false
        });

        entiscMediaFrame.on('select', function () {
            var attachment = entiscMediaFrame.state().get('selection').first().toJSON();

            // Set the media ID
            $input.val(attachment.id);

            // Update URL field if it exists
            if ($urlField.length) {
                $urlField.val(attachment.url);
            }

            // Update preview - use jQuery attr() for safe URL insertion
            if ($preview.length) {
                var $img = $('<img>').attr({
                    src: attachment.url,
                    alt: ''
                }).css({
                    maxWidth: '150px',
                    height: 'auto',
                    border: '1px solid #ddd',
                    borderRadius: '4px'
                });
                $preview.empty().append($img);
            }

            // Update button text and show remove button
            $button.text(mediaText('changeImage', 'Change Image'));
            $button.next('.entisc-media-remove-btn').show();
        });

        entiscMediaFrame.open();
    }

    // Handle legacy media upload buttons (URL-based)
    $(document).on('click', '.entisc-media-upload', function (e) {
        e.preventDefault();
        var target = $(this).data('target');
        var preview = $(this).data('preview');
        if (target) {
            openMediaFrame(target, preview);
        }
    });

    // Handle new media upload buttons (ID-based)
    $(document).on('click', '.entisc-media-upload-btn', function (e) {
        e.preventDefault();
        openMediaFrameForID($(this));
    });

    // Handle media remove button
    $(document).on('click', '.entisc-media-remove-btn', function (e) {
        e.preventDefault();
        var $button = $(this);
        var $uploadBtn = $button.prev('.entisc-media-upload-btn');
        var $input = $($uploadBtn.data('target'));
        var $urlField = $($uploadBtn.data('url-field'));
        var $preview = $($uploadBtn.data('target') + '-preview');

        // Clear the input fields
        $input.val('');
        if ($urlField.length) {
            $urlField.val('');
        }

        // Clear preview
        $preview.empty();

        // Update button text and hide remove button
        $uploadBtn.text(mediaText('selectFromMedia', 'Select from Media Library'));
        $button.hide();
    });

    // Update preview when URL field changes (for both legacy and new fields)
    $(document).on('change input', '.entisc-media-url', function () {
        var $input = $(this);
        var previewSelector = $input.data('preview');
        if (!previewSelector) return;

        var $preview = $(previewSelector);
        var url = $input.val();

        if (url) {
            // Validate URL format. Accept any http(s) URL (covers externally
            // hosted logos and SVGs, which WordPress blocks from the media
            // library by default) plus relative paths ending in a known image
            // extension, including vector (svg) and avif.
            if (url.match(/\.(jpeg|jpg|gif|png|webp|svg|avif)$/i) || url.indexOf('http') === 0) {
                // Use jQuery attr() for safe URL insertion
                var $img = $('<img>').attr({
                    src: url,
                    alt: ''
                }).css({
                    maxWidth: '150px',
                    height: 'auto',
                    border: '1px solid #ddd',
                    borderRadius: '4px'
                });
                $preview.empty().append($img);

                // Update the "Change/Select" button text if image is set
                var idField = $input.data('id-field');
                if (idField) {
                    var $btn = $('button.entisc-media-upload-btn[data-url-field="#' + $input.attr('id') + '"]');
                    if ($btn.length) {
                        $btn.text(mediaText('changeImage', 'Change Image'));
                        $btn.next('.entisc-media-remove-btn').show();
                    }
                }
            }
        } else {
            $preview.empty();

            // Update button text if URL is cleared
            var idField = $input.data('id-field');
            if (idField) {
                var $btn = $('button.entisc-media-upload-btn[data-url-field="#' + $input.attr('id') + '"]');
                if ($btn.length) {
                    $btn.text(mediaText('selectFromMedia', 'Select from Media Library'));
                    $btn.next('.entisc-media-remove-btn').hide();
                }
            }
        }
    });

    // Trigger change on page load to show existing images
    $('.entisc-media-url').trigger('change');

    /**
     * =========================================================================
     * HOURS OF OPERATION
     * =========================================================================
     */

    // Copy Monday hours to all days
    $(document).on('click', '.entisc-copy-hours', function (e) {
        e.preventDefault();

        var target = $(this).data('target');
        var $mondayRow = $('.entisc-hours-row[data-day="monday"][data-group="' + target + '"]');

        if (!$mondayRow.length) return;

        var mondayOpen = $mondayRow.find('.entisc-hours-open').val();
        var mondayClose = $mondayRow.find('.entisc-hours-close').val();
        var mondayClosed = $mondayRow.find('.entisc-hours-closed').prop('checked');

        $('.entisc-hours-row[data-group="' + target + '"]').each(function() {
            if ($(this).data('day') !== 'monday') {
                $(this).find('.entisc-hours-open').val(mondayOpen);
                $(this).find('.entisc-hours-close').val(mondayClose);
                $(this).find('.entisc-hours-closed').prop('checked', mondayClosed);

                // Trigger the closed checkbox change to disable/enable times
                $(this).find('.entisc-hours-closed').trigger('change');
            }
        });

        alert(mediaText('hoursCopied', 'Monday hours copied to all days!'));
    });

    // Disable time fields when "Closed" is checked
    $(document).on('change', '.entisc-hours-closed', function() {
        var $row = $(this).closest('.entisc-hours-row');
        var $openTime = $row.find('.entisc-hours-open');
        var $closeTime = $row.find('.entisc-hours-close');

        if ($(this).prop('checked')) {
            $openTime.prop('disabled', true).val('');
            $closeTime.prop('disabled', true).val('');
        } else {
            $openTime.prop('disabled', false);
            $closeTime.prop('disabled', false);
        }
    });

    // Initialize closed checkboxes on page load
    $('.entisc-hours-closed:checked').each(function() {
        var $row = $(this).closest('.entisc-hours-row');
        $row.find('.entisc-hours-open, .entisc-hours-close').prop('disabled', true);
    });

    /**
     * =========================================================================
     * FOUNDERS (shared field group — markup from Entisc_Base_Template)
     * =========================================================================
     */

    // Toggle: checkbox reveals the founder repeater (Casino amenity pattern).
    $(document).on('change', '.entisc-has-founders-check', function () {
        $(this).closest('.entisc-founders-section').find('.entisc-founders-fields').toggle(this.checked);
    });

    // Next free founder index: scan existing input names (not row count) so a
    // removed middle row can never cause an index collision.
    function nextFounderIndex($section) {
        var max = -1;
        $section.find('.entisc-founders-items [name*="[founders]["]').each(function () {
            var match = this.name.match(/\[founders\]\[(\d+)\]/);
            if (match && parseInt(match[1], 10) > max) {
                max = parseInt(match[1], 10);
            }
        });
        return max + 1;
    }

    // Add founder: clone the inert <script> row template, substituting the
    // {{FIDX}} placeholder (the template is never POSTed, so a placeholder row
    // can never reach the save path).
    $(document).on('click', '.entisc-add-founder', function (e) {
        e.preventDefault();
        var $section = $(this).closest('.entisc-founders-section');
        var html = $section.find('.entisc-founder-row-template').html();
        if (!html) {
            return;
        }
        var idx = nextFounderIndex($section);
        $section.find('.entisc-founders-items').append(html.replace(/\{\{FIDX\}\}/g, idx));
    });

    $(document).on('click', '.entisc-remove-founder', function (e) {
        e.preventDefault();
        $(this).closest('.entisc-founder-item').remove();
    });

    // Add a social-profile URL row within ONE founder row: {{FIDX}} comes from
    // the row's data attribute, {{PIDX}} from the row's own sub-input names.
    $(document).on('click', '.entisc-add-founder-profile', function (e) {
        e.preventDefault();
        var $row = $(this).closest('.entisc-founder-item');
        var html = $(this).closest('.entisc-founders-section').find('.entisc-founder-profile-template').html();
        if (!html) {
            return;
        }
        var fidx = $row.attr('data-founder-index');
        var max = -1;
        $row.find('[name*="[same_as]["]').each(function () {
            var match = this.name.match(/\[same_as\]\[(\d+)\]/);
            if (match && parseInt(match[1], 10) > max) {
                max = parseInt(match[1], 10);
            }
        });
        $row.find('.entisc-founder-profile-items').append(
            html.replace(/\{\{FIDX\}\}/g, fidx).replace(/\{\{PIDX\}\}/g, max + 1)
        );
    });

    $(document).on('click', '.entisc-remove-founder-profile', function (e) {
        e.preventDefault();
        $(this).closest('.entisc-founder-profile-item').remove();
    });

    /**
     * =========================================================================
     * LISTING PROFILES (per-location sameAs; markup from Entisc_Base_Template)
     * =========================================================================
     */

    // Add a listing-profile URL row. The input name prefix comes from the
    // field's data-name-base (a location clone has already replaced {{INDEX}}
    // in it); the row index is the highest existing one + 1.
    $(document).on('click', '.entisc-add-listing-profile', function (e) {
        e.preventDefault();
        var html = $('#entisc-listing-profile-row-template').html();
        var $field = $(this).closest('.entisc-listing-profiles');
        var base = $field.attr('data-name-base') || '';
        if (!html || !base) {
            return;
        }
        var max = -1;
        $field.find('.entisc-listing-profile-item input').each(function () {
            var match = this.name.match(/\[(\d+)\]$/);
            if (match && parseInt(match[1], 10) > max) {
                max = parseInt(match[1], 10);
            }
        });
        var $row = $($.parseHTML($.trim(html)));
        $row.find('input').attr('name', base + '[' + (max + 1) + ']');
        $field.find('.entisc-listing-profile-items').append($row);
        $row.find('input').trigger('focus');
    });

    $(document).on('click', '.entisc-remove-listing-profile', function (e) {
        e.preventDefault();
        $(this).closest('.entisc-listing-profile-item').remove();
    });

    /**
     * =========================================================================
     * ABOUT / TEAM PAGE (shared field group — markup from Entisc_Base_Template)
     * =========================================================================
     */

    // Toggle: checkbox reveals the team repeater (founders pattern).
    $(document).on('change', '.entisc-has-team-check', function () {
        $(this).closest('.entisc-team-section').find('.entisc-team-fields').toggle(this.checked);
    });

    // Next free member index: scan existing input names (not row count) so a
    // removed middle row can never cause an index collision.
    function nextTeamIndex($section) {
        var max = -1;
        $section.find('.entisc-team-items [name*="[team_members]["]').each(function () {
            var match = this.name.match(/\[team_members\]\[(\d+)\]/);
            if (match && parseInt(match[1], 10) > max) {
                max = parseInt(match[1], 10);
            }
        });
        return max + 1;
    }

    // Add team member: clone the inert <script> row template, substituting
    // the {{TIDX}} placeholder (the template is never POSTed, so a
    // placeholder row can never reach the save path).
    $(document).on('click', '.entisc-add-team-member', function (e) {
        e.preventDefault();
        var $section = $(this).closest('.entisc-team-section');
        var html = $section.find('.entisc-team-row-template').html();
        if (!html) {
            return;
        }
        var idx = nextTeamIndex($section);
        $section.find('.entisc-team-items').append(html.replace(/\{\{TIDX\}\}/g, idx));
    });

    $(document).on('click', '.entisc-remove-team-member', function (e) {
        e.preventDefault();
        $(this).closest('.entisc-team-item').remove();
    });

    // Add a social-profile URL row within ONE member row: {{TIDX}} comes
    // from the row's data attribute, {{PIDX}} from the row's own sub-input
    // names.
    $(document).on('click', '.entisc-add-team-profile', function (e) {
        e.preventDefault();
        var $row = $(this).closest('.entisc-team-item');
        var html = $(this).closest('.entisc-team-section').find('.entisc-team-profile-template').html();
        if (!html) {
            return;
        }
        var tidx = $row.attr('data-team-index');
        var max = -1;
        $row.find('[name*="[same_as]["]').each(function () {
            var match = this.name.match(/\[same_as\]\[(\d+)\]/);
            if (match && parseInt(match[1], 10) > max) {
                max = parseInt(match[1], 10);
            }
        });
        $row.find('.entisc-team-profile-items').append(
            html.replace(/\{\{TIDX\}\}/g, tidx).replace(/\{\{PIDX\}\}/g, max + 1)
        );
    });

    $(document).on('click', '.entisc-remove-team-profile', function (e) {
        e.preventDefault();
        $(this).closest('.entisc-team-profile-item').remove();
    });

    // Add a credential row within ONE member row: same substitution scheme
    // as the profile rows, with {{CIDX}} from the row's own sub-input names.
    $(document).on('click', '.entisc-add-team-credential', function (e) {
        e.preventDefault();
        var $row = $(this).closest('.entisc-team-item');
        var html = $(this).closest('.entisc-team-section').find('.entisc-team-credential-template').html();
        if (!html) {
            return;
        }
        var tidx = $row.attr('data-team-index');
        var max = -1;
        $row.find('[name*="[credentials]["]').each(function () {
            var match = this.name.match(/\[credentials\]\[(\d+)\]/);
            if (match && parseInt(match[1], 10) > max) {
                max = parseInt(match[1], 10);
            }
        });
        $row.find('.entisc-team-credential-items').append(
            html.replace(/\{\{TIDX\}\}/g, tidx).replace(/\{\{CIDX\}\}/g, max + 1)
        );
    });

    $(document).on('click', '.entisc-remove-team-credential', function (e) {
        e.preventDefault();
        $(this).closest('.entisc-team-credential-item').remove();
    });

    /**
     * =========================================================================
     * TEMPLATE SELECTION
     * =========================================================================
     */

    // Template card click handling
    $('.entisc-template-card').click(function() {
        $('.entisc-template-card').removeClass('active');
        $(this).addClass('active');
        $(this).find('input[type="radio"]').prop('checked', true);
    });

    /**
     * =========================================================================
     * SCROLL RESTORATION
     * =========================================================================
     */

    // Save scroll position before form submission. Every template renders its
    // in-section "Save All Changes" controls as <button type="submit">, while
    // WordPress's submit_button() at the foot of the form is an
    // <input type="submit">; bind both so saving from ANY button restores the
    // user's place (previously only the lone <input> qualified, so saving from a
    // section button — e.g. the one under the Google Business Profile field —
    // dropped them back at the top).
    $(document).on('click', 'input[type="submit"], button[type="submit"]', function() {
        localStorage.setItem('entisc_scroll_position', $(window).scrollTop());
    });

    // A field-level validation error (e.g. a rejected Google Business Profile
    // URL) takes precedence over scroll restoration: jump to the FIRST errored
    // field and focus its input so the user lands on what needs fixing instead
    // of wherever they happened to be when they hit Save. The top-of-page
    // summary still lists every error.
    // Flag every errored field so the input gets a red highlight (CSS).
    $('.entisc-field-error').closest('.entisc-field').addClass('entisc-has-error');

    var $firstError = $('.entisc-field-error').first();
    if ($firstError.length) {
        // Discard any saved position so the two don't fight.
        localStorage.removeItem('entisc_scroll_position');
        var $erroredField = $firstError.closest('.entisc-field');
        var $scrollTarget = $erroredField.length ? $erroredField : $firstError;
        if ($scrollTarget[0] && $scrollTarget[0].scrollIntoView) {
            $scrollTarget[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
        } else {
            $(window).scrollTop($scrollTarget.offset().top - 60);
        }
        $erroredField.find('input, textarea, select').first().focus();
    } else {
        // No errors: restore the pre-submit scroll position as before.
        var savedScrollPos = localStorage.getItem('entisc_scroll_position');
        if (savedScrollPos) {
            $(window).scrollTop(savedScrollPos);
            localStorage.removeItem('entisc_scroll_position');
        }
    }
});