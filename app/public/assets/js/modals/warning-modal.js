/**
 * Show the warning modal with customizable options
 * @param {Object} options - Configuration options
 * @param {string} options.type - Modal type: 'info', 'warning', 'danger', 'confirm', 'prompt'
 * @param {string} options.title - Modal title
 * @param {string} options.message - Modal message
 * @param {string} [options.confirmText='V redu'] - Confirm button text
 * @param {string} [options.cancelText='Prekliči'] - Cancel button text (hidden if not provided for alerts)
 * @param {string} [options.inputPlaceholder=''] - Placeholder for input field (prompt type only)
 * @param {string} [options.inputValue=''] - Default value for input field (prompt type only)
 * @param {Function} [options.onConfirm] - Callback when confirm button is clicked
 * @param {Function} [options.onCancel] - Callback when cancel button is clicked or modal is closed
 */
function showWarningModal(options = {}) {
    const modal = document.getElementById('warningModal');
    if (!modal) {
        console.error('Warning modal not found on page. Make sure to include warning-modal.php');
        return;
    }

    // Default options
    const config = {
        type: options.type || 'info', // 'info', 'warning', 'danger', 'confirm', 'prompt'
        title: options.title || 'Opozorilo',
        message: options.message || '',
        confirmText: options.confirmText || 'V redu',
        cancelText: options.cancelText || 'Prekliči',
        inputPlaceholder: options.inputPlaceholder || '',
        inputValue: options.inputValue || '',
        onConfirm: options.onConfirm || null,
        onCancel: options.onCancel || null
    };

    // Set modal type
    modal.setAttribute('data-type', config.type);

    // Update title and message
    const titleElement = modal.querySelector('.warning-modal-title');
    const messageElement = modal.querySelector('.warning-modal-message');
    if (titleElement) titleElement.textContent = config.title;
    if (messageElement) messageElement.textContent = config.message;

    // Update button texts
    const confirmBtn = modal.querySelector('.warning-modal-btn-confirm');
    const cancelBtn = modal.querySelector('.warning-modal-btn-cancel');
    const actionsContainer = modal.querySelector('.warning-modal-actions');

    if (confirmBtn) confirmBtn.textContent = config.confirmText;
    if (cancelBtn) cancelBtn.textContent = config.cancelText;

    // Handle input field for prompt type
    const inputField = modal.querySelector('.warning-modal-input');
    if (config.type === 'prompt' && inputField) {
        inputField.style.display = 'block';
        inputField.placeholder = config.inputPlaceholder;
        inputField.value = config.inputValue;
        // Focus input after modal opens
        setTimeout(() => inputField.focus(), 100);
    } else if (inputField) {
        inputField.style.display = 'none';
        inputField.value = '';
    }

    // Show/hide cancel button (for simple alerts, hide cancel button)
    if (config.type === 'info' && !options.cancelText && !options.onCancel) {
        actionsContainer.classList.add('single-button');
    } else {
        actionsContainer.classList.remove('single-button');
    }

    // Store callbacks in modal dataset for event handlers
    modal._onConfirm = config.onConfirm;
    modal._onCancel = config.onCancel;

    // Show modal
    modal.classList.remove('closing');
    modal.style.display = 'flex';
    setTimeout(() => modal.classList.add('show'), 10);

    // Focus confirm button by default (unless it's a prompt)
    if (config.type !== 'prompt' && confirmBtn) {
        setTimeout(() => confirmBtn.focus(), 100);
    }
}

/**
 * Close the warning modal
 * @param {Function} callback - Optional callback to execute after closing
 */
function closeWarningModal(callback = null) {
    const modal = document.getElementById('warningModal');
    if (!modal) return;

    // Add closing animation
    modal.classList.add('closing');
    modal.classList.remove('show');

    // Wait for animation to finish before hiding
    setTimeout(() => {
        modal.style.display = 'none';
        modal.classList.remove('closing');

        // Reset callbacks
        modal._onConfirm = null;
        modal._onCancel = null;

        // Execute callback if provided
        if (callback) callback();
    }, 200);
}

/**
 * Handle confirm button click
 */
function handleWarningConfirm() {
    const modal = document.getElementById('warningModal');
    if (!modal) return;

    const type = modal.getAttribute('data-type');
    const callback = modal._onConfirm;

    // For prompt type, get input value
    if (type === 'prompt') {
        const inputField = modal.querySelector('.warning-modal-input');
        const inputValue = inputField ? inputField.value : '';

        closeWarningModal(() => {
            if (callback) callback(inputValue);
        });
    } else {
        closeWarningModal(() => {
            if (callback) callback();
        });
    }
}

/**
 * Handle cancel button click
 */
function handleWarningCancel() {
    const modal = document.getElementById('warningModal');
    if (!modal) return;

    const callback = modal._onCancel;

    closeWarningModal(() => {
        if (callback) callback();
    });
}

/**
 * Initialize warning modal event listeners
 */
document.addEventListener('DOMContentLoaded', function() {
    const modal = document.getElementById('warningModal');
    if (!modal) return;

    // Confirm button
    const confirmBtn = modal.querySelector('.warning-modal-btn-confirm');
    if (confirmBtn) {
        confirmBtn.addEventListener('click', handleWarningConfirm);
    }

    // Cancel button
    const cancelBtn = modal.querySelector('.warning-modal-btn-cancel');
    if (cancelBtn) {
        cancelBtn.addEventListener('click', handleWarningCancel);
    }

    // Close on overlay click (clicking outside modal)
    modal.addEventListener('click', function(e) {
        if (e.target === modal) {
            handleWarningCancel();
        }
    });

    // Handle Enter key in prompt input
    const inputField = modal.querySelector('.warning-modal-input');
    if (inputField) {
        inputField.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                handleWarningConfirm();
            }
        });
    }

    // Handle Escape key to close modal
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && modal.classList.contains('show')) {
            handleWarningCancel();
        }
    });
});

// Make functions globally available
window.showWarningModal = showWarningModal;
window.closeWarningModal = closeWarningModal;
