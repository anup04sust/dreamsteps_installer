/**
 * @file
 * JavaScript behaviors for the dreamSteps Installation Wizard.
 */

(function (Drupal) {
  'use strict';

  Drupal.behaviors.dreamstepsInstallationWizard = {
    attach: function (context, settings) {
      // Template preview images mapping
      const templatePreviews = {
        'base_theme': '/modules/custom/dreamsteps_installer/templates/previews/dreamstep-default.svg',
        'personal_blog': '/modules/custom/dreamsteps_installer/templates/previews/personal_blog.svg',
        'magazine': '/modules/custom/dreamsteps_installer/templates/previews/magazine.svg',
        'news_portal': '/modules/custom/dreamsteps_installer/templates/previews/news_portal.svg'
      };

      // Handle template selection preview (for radio buttons)
      const templateRadios = context.querySelectorAll('input[name="template"]');
      const previewContainer = context.querySelector('#template-preview');

      if (templateRadios.length > 0 && previewContainer) {
        // Function to update preview
        const updatePreview = function(selectedTemplate) {
          // Clear the container first
          previewContainer.innerHTML = '';

          if (templatePreviews[selectedTemplate]) {
            const img = document.createElement('img');
            img.src = templatePreviews[selectedTemplate];
            img.alt = selectedTemplate.replace(/_/g, ' ') + ' preview';
            img.style.maxWidth = '100%';
            img.style.height = 'auto';
            img.style.borderRadius = '4px';
            img.style.boxShadow = '0 2px 8px rgba(0, 0, 0, 0.1)';
            previewContainer.appendChild(img);
          } else {
            const placeholder = document.createElement('p');
            placeholder.textContent = Drupal.t('Template preview will appear here.');
            placeholder.style.textAlign = 'center';
            placeholder.style.color = '#666';
            previewContainer.appendChild(placeholder);
          }
        };

        // Add change event to all radio buttons
        templateRadios.forEach(function(radio) {
          radio.addEventListener('change', function() {
            if (this.checked) {
              updatePreview(this.value);
            }
          });

          // Show preview for already selected radio on page load
          if (radio.checked) {
            updatePreview(radio.value);
          }
        });
      }

      // Smooth scroll to top on step change
      const wizardContainer = context.querySelector('.ds-wizard-container');
      if (wizardContainer) {
        wizardContainer.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }
    }
  };

})(Drupal);
