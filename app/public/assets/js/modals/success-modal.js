/**
 * Success Modal Component JavaScript
 * Centralized modal logic for success messages across insert.php, menu.php
 *
 * Usage:
 *   - Include this file in pages that use the success modal
 *   - Call showSuccessModal(message) to display the modal with a custom message
 *   - Call showSuccessModal() to display with the default message
 *   - Call closeSuccessModal() to close manually
 */

/**
 * Show the success modal with an optional custom message
 * @param {string} customMessage - Optional custom success message
 */
function showSuccessModal(customMessage = null) {
    const modal = document.getElementById("successModal");
    if (!modal) {
        console.error('Success modal not found on page');
        return;
    }

    // Update message if custom message provided
    if (customMessage) {
        const messageElement = modal.querySelector('.success-message');
        if (messageElement) {
            messageElement.textContent = customMessage;
        }
    }

    // Show modal
    modal.style.display = 'block';

    // Remove closing class if it exists (for reopening)
    modal.classList.remove('closing');

    // Auto-close if configured
    const autoClose = modal.dataset.autoClose === 'true';
    const autoCloseDelay = parseInt(modal.dataset.autoCloseDelay) || 2000;

    if (autoClose) {
        setTimeout(() => {
            closeSuccessModal();
        }, autoCloseDelay);
    }
}

/**
 * Close the success modal
 */
function closeSuccessModal() {
    const modal = document.getElementById("successModal");
    if (!modal) return;

    // Add closing animation
    modal.classList.add('closing');

    // Wait for animation to finish before hiding
    setTimeout(() => {
        modal.style.display = 'none';
        modal.classList.remove('closing');
    }, 200);
}

/**
 * Initialize success modal if shown via URL parameter
 * This handles server-side redirects with success parameter
 */
document.addEventListener('DOMContentLoaded', function() {
    // Check URL parameters for success indicator
    const urlParams = new URLSearchParams(window.location.search);
    const showSuccess = urlParams.get('success');
    const successMessage = urlParams.get('message');

    if (showSuccess === 'true' || showSuccess === '1') {
        showSuccessModal(successMessage);

        // Clean up URL parameters after showing modal
        if (window.history && window.history.replaceState) {
            const cleanUrl = window.location.pathname;
            window.history.replaceState({}, document.title, cleanUrl);
        }
    }
});

// Make functions globally available
window.showSuccessModal = showSuccessModal;
window.closeSuccessModal = closeSuccessModal;
