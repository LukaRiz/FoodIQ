<?php
/**
 * Warning Modal Component
 *
 * Reusable modal component for displaying warnings, confirmations, alerts, and prompts
 * Replaces native browser alert(), confirm(), and prompt() dialogs
 *
 * @param array $modalConfig Configuration options:
 *   - modalId (string) - Unique modal ID (default: 'warningModal')
 *
 * Modal Types (set via JavaScript):
 *   - 'warning' - Yellow warning icon, used for caution messages
 *   - 'danger' - Red danger icon, used for delete confirmations
 *   - 'info' - Blue info icon, used for informational alerts
 *   - 'confirm' - Question icon, used for yes/no confirmations
 *   - 'prompt' - Input field, used for user text input
 *
 * Usage:
 *   include __DIR__ . '/../../components/modals/warning-modal.php';
 *   renderWarningModal(['modalId' => 'warningModal']);
 *
 * Required CSS:
 *   <link rel="stylesheet" href="<?= BASE_URL ?>public/assets/css/components/modals/warning-modal.css">
 *
 * Required JavaScript:
 *   <script src="<?= BASE_URL ?>public/assets/js/modals/warning-modal.js"></script>
 *
 * Display the modal with JavaScript:
 *
 *   // Show alert (replaces alert())
 *   showWarningModal({
 *       type: 'info',
 *       title: 'Napaka',
 *       message: 'Prosimo, izpolnite vsa polja.',
 *       confirmText: 'V redu'
 *   });
 *
 *   // Show confirmation (replaces confirm())
 *   showWarningModal({
 *       type: 'danger',
 *       title: 'Potrditev brisanja',
 *       message: 'Ali ste prepričani, da želite izbrisati ta element?',
 *       confirmText: 'Izbriši',
 *       cancelText: 'Prekliči',
 *       onConfirm: () => {
 *           // Delete logic here
 *       },
 *       onCancel: () => {
 *           // Cancel logic here
 *       }
 *   });
 *
 *   // Show prompt (replaces prompt())
 *   showWarningModal({
 *       type: 'prompt',
 *       title: 'Nova jed',
 *       message: 'Vnesite ime nove jedi:',
 *       confirmText: 'Dodaj',
 *       cancelText: 'Prekliči',
 *       inputPlaceholder: 'Ime jedi...',
 *       onConfirm: (inputValue) => {
 *           // Use inputValue here
 *       }
 *   });
 */

function renderWarningModal($modalConfig = []) {
    // Extract configuration with defaults
    $modalId = $modalConfig['modalId'] ?? 'warningModal';
    ?>

    <!-- Warning Modal Overlay -->
    <div id="<?= htmlspecialchars($modalId) ?>" class="warning-modal-overlay" style="display: none;">
        <div class="warning-modal-container">
            <div class="warning-modal-content">

                <!-- Icon Container -->
                <div class="warning-modal-icon-container">
                    <!-- Warning Icon (Yellow) -->
                    <svg class="warning-modal-icon warning-icon" viewBox="0 0 52 52">
                        <circle class="warning-icon-circle" cx="26" cy="26" r="25" fill="none"/>
                        <path class="warning-icon-exclamation" fill="none" d="M26 16v12M26 32v2"/>
                    </svg>

                    <!-- Danger Icon (Red) -->
                    <svg class="warning-modal-icon danger-icon" viewBox="0 0 52 52">
                        <circle class="danger-icon-circle" cx="26" cy="26" r="25" fill="none"/>
                        <path class="danger-icon-x" fill="none" d="M18 18l16 16M34 18l-16 16"/>
                    </svg>

                    <!-- Info Icon (Blue) -->
                    <svg class="warning-modal-icon info-icon" viewBox="0 0 52 52">
                        <circle class="info-icon-circle" cx="26" cy="26" r="25" fill="none"/>
                        <path class="info-icon-i" fill="none" d="M26 24v12M26 18v2"/>
                    </svg>

                    <!-- Confirm Icon (Question) -->
                    <svg class="warning-modal-icon confirm-icon" viewBox="0 0 52 52">
                        <circle class="confirm-icon-circle" cx="26" cy="26" r="25" fill="none"/>
                        <path class="confirm-icon-question" fill="none" d="M20 20c0-3.3 2.7-6 6-6s6 2.7 6 6c0 2.4-1.4 4.4-3.5 5.4-.9.4-1.5 1.3-1.5 2.3v1.3M26 36v2"/>
                    </svg>
                </div>

                <!-- Title -->
                <h3 class="warning-modal-title">Opozorilo</h3>

                <!-- Message -->
                <p class="warning-modal-message">Ali ste prepričani?</p>

                <!-- Input Field (for prompt type) -->
                <input type="text" class="warning-modal-input" placeholder="Vnesite..." style="display: none;">

                <!-- Action Buttons -->
                <div class="warning-modal-actions">
                    <button type="button" class="warning-modal-btn warning-modal-btn-cancel">Prekliči</button>
                    <button type="button" class="warning-modal-btn warning-modal-btn-confirm">Potrdi</button>
                </div>

            </div>
        </div>
    </div>

    <?php
}

// Note: Always call renderWarningModal() explicitly in your pages
?>
