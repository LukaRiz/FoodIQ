<?php
/**
 * Success Modal Component
 *
 * Reusable modal component for displaying success messages
 * Used across: insert.php, menu.php
 *
 * @param array $modalConfig Configuration options:
 *   - modalId (string) - Unique modal ID (default: 'successModal')
 *   - message (string) - Success message to display (default: 'Podatki so uspešno zapisani!')
 *   - autoClose (bool) - Auto close after delay (default: true)
 *   - autoCloseDelay (int) - Delay in milliseconds before auto close (default: 2000)
 *
 * Usage:
 *   include __DIR__ . '/../../components/modals/success-modal.php';
 *   renderSuccessModal([
 *       'modalId' => 'successModal',
 *       'message' => 'Uspešno shranjeno!',
 *       'autoClose' => true,
 *       'autoCloseDelay' => 2000
 *   ]);
 *
 * Required CSS:
 *   <link rel="stylesheet" href="/app/public/assets/css/components/modals/success-modal.css">
 *
 * Required JavaScript:
 *   <script src="/app/public/assets/js/modals/success-modal.js"></script>
 *
 * Display the modal with JavaScript:
 *   showSuccessModal('Custom success message');
 *   // or use default message
 *   showSuccessModal();
 */

function renderSuccessModal($modalConfig = []) {
    // Extract configuration with defaults
    $modalId = $modalConfig['modalId'] ?? 'successModal';
    $message = $modalConfig['message'] ?? 'Podatki so uspešno zapisani!';
    $autoClose = $modalConfig['autoClose'] ?? true;
    $autoCloseDelay = $modalConfig['autoCloseDelay'] ?? 2000;
    ?>

    <!-- Success Modal -->
    <div id="<?= htmlspecialchars($modalId) ?>"
         class="success-modal"
         style="display: none;"
         data-auto-close="<?= $autoClose ? 'true' : 'false' ?>"
         data-auto-close-delay="<?= htmlspecialchars($autoCloseDelay) ?>">
        <div class="success-content">
            <!-- Animated Checkmark SVG -->
            <svg class="success-checkmark" viewBox="0 0 52 52">
                <circle class="success-checkmark-circle" cx="26" cy="26" r="25" fill="none"/>
                <path class="success-checkmark-check" fill="none" d="M14.1 27.2l7.1 7.2 16.7-16.8"/>
            </svg>

            <!-- Success Message -->
            <p class="success-message"><?= htmlspecialchars($message) ?></p>
        </div>
    </div>

    <?php
}

// Note: Auto-render removed - always call renderSuccessModal() explicitly
?>
