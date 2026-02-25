/**
 * @file
 * Clipboard copy functionality for composer commands.
 */

(function (Drupal) {
  'use strict';

  /**
   * Copy text to clipboard from a specific element.
   *
   * @param {string} elementId - The ID of the element containing the text to copy.
   * @param {HTMLElement} button - The button element that was clicked.
   */
  window.copyToClipboard = function (elementId, button) {
    var element = document.getElementById(elementId);
    var text = element.textContent || element.innerText;

    // Use modern Clipboard API if available.
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(text).then(function () {
        showCopySuccess(button);
      }).catch(function (err) {
        console.error('Failed to copy:', err);
        alert('Failed to copy: ' + err);
      });
    }
    else {
      // Fallback for older browsers.
      fallbackCopyToClipboard(text, button);
    }
  };

  /**
   * Show visual feedback when copy is successful.
   *
   * @param {HTMLElement} button - The button element.
   */
  function showCopySuccess(button) {
    var copyIcon = button.querySelector('.copy-icon');
    var checkIcon = button.querySelector('.check-icon');
    var copyText = button.querySelector('.copy-text');

    if (copyIcon && checkIcon) {
      copyIcon.style.display = 'none';
      checkIcon.style.display = 'inline-block';
    }

    if (copyText) {
      var originalText = copyText.textContent;
      copyText.textContent = 'Copied!';

      setTimeout(function () {
        copyText.textContent = originalText;
        if (copyIcon && checkIcon) {
          copyIcon.style.display = 'inline-block';
          checkIcon.style.display = 'none';
        }
      }, 2000);
    }

    button.style.background = '#d4edda';
    button.style.borderColor = '#c3e6cb';
    button.style.color = '#155724';

    setTimeout(function () {
      button.style.background = '#ffffff';
      button.style.borderColor = '#ced4da';
      button.style.color = '#495057';
    }, 2000);
  }

  /**
   * Fallback copy method for older browsers.
   *
   * @param {string} text - The text to copy.
   * @param {HTMLElement} button - The button element.
   */
  function fallbackCopyToClipboard(text, button) {
    var textArea = document.createElement('textarea');
    textArea.value = text;
    textArea.style.position = 'fixed';
    textArea.style.left = '-999999px';
    document.body.appendChild(textArea);
    textArea.focus();
    textArea.select();

    try {
      var successful = document.execCommand('copy');
      if (successful) {
        showCopySuccess(button);
      }
      else {
        alert('Failed to copy text');
      }
    }
    catch (err) {
      console.error('Fallback copy failed:', err);
      alert('Failed to copy: ' + err);
    }

    document.body.removeChild(textArea);
  }

})(Drupal);
