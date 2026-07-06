/**
 * Entity Schema - FAQ Frontend Accordion
 * Handles accordion expand/collapse behavior
 */
(function() {
    'use strict';

    document.addEventListener('DOMContentLoaded', function() {
        // Only add accordion behavior to accordion-style FAQs
        var accordionContainer = document.querySelector('.entisc-faq-style-accordion');

        if (!accordionContainer) {
            return; // No accordion style, skip JavaScript
        }

        var faqQuestions = accordionContainer.querySelectorAll('.entisc-faq-question');

        faqQuestions.forEach(function(button) {
            button.addEventListener('click', function() {
                var expanded = this.getAttribute('aria-expanded') === 'true';
                var answer = document.getElementById(this.getAttribute('aria-controls'));

                // Toggle this FAQ
                this.setAttribute('aria-expanded', !expanded);
                if (answer) {
                    answer.setAttribute('aria-hidden', expanded);
                    answer.hidden = expanded;
                }
            });
        });
    });
})();
