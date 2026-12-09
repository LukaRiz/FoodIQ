/**
 * Cantina Modal Component JavaScript
 * Centralized modal logic for cantina (delilnica) creation, editing, and deletion
 * Used on: cantinas.php (Cantinas/Delilnice page)
 *
 * Global Functions:
 *   - openCantinaModal() - Open modal for creating new cantina
 *   - openEditCantinaModal(cantina) - Open modal for editing existing cantina
 *   - closeCantinaModal() - Close the cantina modal
 *   - deleteCantinaModal() - Delete the currently selected cantina
 *
 * Legacy Functions (for backwards compatibility):
 *   - openModal() - Alias for openCantinaModal()
 *   - openEditModal(cantina) - Alias for openEditCantinaModal(cantina)
 *   - closeModal() - Alias for closeCantinaModal()
 *   - deleteCantina() - Alias for deleteCantinaModal()
 *
 * Usage:
 *   // Create new cantina
 *   openCantinaModal();
 *
 *   // Edit existing cantina
 *   openEditCantinaModal({ id: 1, name: 'Main Kitchen' });
 *
 *   // Delete cantina
 *   deleteCantinaModal();
 */

(function() {
    'use strict';

    // ===== Configuration =====
    const MODAL_ID = 'cantinaModal';
    const FORM_ID = 'cantina-form';
    const ANIMATION_DELAY = 10; // Delay for triggering CSS transitions
    const CLOSE_ANIMATION_DURATION = 300; // Duration of close animation in ms

    // ===== Modal State Management =====

    /**
     * Check if modal is currently open
     * @returns {boolean}
     */
    function isModalOpen() {
        const modal = document.getElementById(MODAL_ID);
        return modal && !modal.classList.contains('hidden');
    }

    /**
     * Open cantina modal for creating new cantina
     */
    window.openCantinaModal = function() {
        const modal = document.getElementById(MODAL_ID);
        const form = document.getElementById(FORM_ID);
        const titleEl = document.getElementById('cantina-modal-title');
        const deleteBtn = document.getElementById('cantina-delete-btn');

        if (!modal) {
            console.error('[CantinaModal] Modal not found');
            return;
        }

        // Show modal with animation
        modal.classList.remove('hidden');
        // Trigger reflow to ensure transition works
        setTimeout(() => modal.classList.add('show'), ANIMATION_DELAY);

        // Reset form
        if (form) {
            form.reset();
            document.getElementById('cantina-id').value = '';
        }

        // Set title for create mode
        if (titleEl) {
            titleEl.textContent = 'Dodaj novo delilnico';
        }

        // Hide delete button in create mode
        if (deleteBtn) {
            deleteBtn.style.display = 'none';
        }
    };

    /**
     * Open cantina modal for editing existing cantina
     * @param {Object} cantina - Cantina object with id and name properties
     */
    window.openEditCantinaModal = function(cantina) {
        const modal = document.getElementById(MODAL_ID);
        const titleEl = document.getElementById('cantina-modal-title');
        const nameInput = document.getElementById('cantina-name');
        const idInput = document.getElementById('cantina-id');
        const deleteBtn = document.getElementById('cantina-delete-btn');

        if (!modal || !cantina) {
            console.error('[CantinaModal] Modal or cantina data not found');
            return;
        }

        // Show modal with animation
        modal.classList.remove('hidden');
        // Trigger reflow to ensure transition works
        setTimeout(() => modal.classList.add('show'), ANIMATION_DELAY);

        // Populate form with cantina data
        if (nameInput && cantina.name) {
            nameInput.value = cantina.name;
        }
        if (idInput && cantina.id) {
            idInput.value = cantina.id;
        }

        // Set title for edit mode
        if (titleEl) {
            titleEl.textContent = 'Uredi delilnico';
        }

        // Show delete button in edit mode
        if (deleteBtn) {
            deleteBtn.style.display = 'inline-block';
        }
    };

    /**
     * Close cantina modal with animation
     */
    window.closeCantinaModal = function() {
        const modal = document.getElementById(MODAL_ID);

        if (!modal) {
            console.error('[CantinaModal] Modal not found');
            return;
        }

        // Remove show class to trigger fade out animation
        modal.classList.remove('show');

        // Wait for animation to complete before hiding
        setTimeout(() => {
            modal.classList.add('hidden');
        }, CLOSE_ANIMATION_DURATION);
    };

    /**
     * Delete the currently selected cantina
     */
    window.deleteCantinaModal = function() {
        const cantinaId = document.getElementById('cantina-id').value;

        if (!cantinaId) {
            console.warn('[CantinaModal] No cantina ID found');
            return;
        }

        // Show confirmation dialog using warning modal
        showWarningModal({
            type: 'danger',
            title: 'Potrditev brisanja',
            message: 'Ali ste prepričani, da želite izbrisati delilnico?',
            confirmText: 'Izbriši',
            cancelText: 'Prekliči',
            onConfirm: () => {
                // Create and submit delete form
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = window.BASE_URL ? window.BASE_URL + 'cantinas' : '/cantinas';

                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'delete_id';
                input.value = cantinaId;

                form.appendChild(input);
                document.body.appendChild(form);
                form.submit();
            }
        });
    };

    // ===== Legacy Functions (for backwards compatibility) =====

    /**
     * Legacy function - alias for openCantinaModal()
     */
    window.openModal = function() {
        openCantinaModal();
    };

    /**
     * Legacy function - alias for openEditCantinaModal()
     * @param {Object} cantina - Cantina object
     */
    window.openEditModal = function(cantina) {
        openEditCantinaModal(cantina);
    };

    /**
     * Legacy function - alias for closeCantinaModal()
     */
    window.closeModal = function() {
        closeCantinaModal();
    };

    /**
     * Legacy function - alias for deleteCantinaModal()
     */
    window.deleteCantina = function() {
        deleteCantinaModal();
    };

    // ===== Event Handlers =====

    /**
     * Initialize cantina modal
     */
    function initCantinaModal() {
        const modal = document.getElementById(MODAL_ID);

        if (!modal) {
            console.warn('[CantinaModal] Modal not found, skipping initialization');
            return;
        }

        // Close modal when clicking outside (on backdrop)
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                closeCantinaModal();
            }
        });

        // Close modal on ESC key
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && isModalOpen()) {
                closeCantinaModal();
            }
        });
    }

    // Initialize when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initCantinaModal);
    } else {
        initCantinaModal();
    }

})();
