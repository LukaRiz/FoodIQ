<?php
/**
 * Cantina Modal Component
 *
 * Reusable modal component for creating, editing, and deleting cantinas (delilnice)
 * Used on: cantinas.php (Cantinas/Delilnice page)
 *
 * @param array $modalConfig Configuration options:
 *   - modalId (string) - Unique modal ID (default: 'cantinaModal')
 *   - formAction (string) - Form submission action URL (default: BASE_URL . 'cantinas')
 *   - cantinaName (string) - Pre-filled cantina name for validation errors (default: '')
 *
 * Usage:
 *   include __DIR__ . '/../../components/modals/cantina-modal.php';
 *   renderCantinaModal([
 *       'modalId' => 'cantinaModal',
 *       'formAction' => BASE_URL . 'cantinas',
 *       'cantinaName' => $name ?? ''
 *   ]);
 *
 * Required CSS:
 *   <link rel="stylesheet" href="/app/public/assets/css/components/modals/cantina-modal.css">
 *
 * Required JavaScript:
 *   <script src="/app/public/assets/js/modals/cantina-modal.js"></script>
 */

function renderCantinaModal($modalConfig = []) {
    // Extract configuration with defaults
    $modalId = $modalConfig['modalId'] ?? 'cantinaModal';
    $formAction = $modalConfig['formAction'] ?? (defined('BASE_URL') ? BASE_URL . 'cantinas' : '/cantinas');
    $cantinaName = $modalConfig['cantinaName'] ?? '';
    ?>

    <!-- Cantina Modal -->
    <div id="<?= htmlspecialchars($modalId) ?>" class="cantina-modal hidden">
        <div class="cantina-modal-content">
            <span class="cantina-modal-close" onclick="closeCantinaModal()">&times;</span>
            <h2 id="cantina-modal-title">Dodaj novo delilnico</h2>
            <form method="POST" action="<?= htmlspecialchars($formAction) ?>" class="cantina-modal-form" id="cantina-form">
                <input type="hidden" name="id" id="cantina-id" value="" />

                <div class="cantina-form-group">
                    <label for="cantina-name" class="cantina-form-label">Ime delilnice:</label>
                    <input
                        type="text"
                        name="name"
                        value="<?= htmlspecialchars($cantinaName) ?>"
                        id="cantina-name"
                        class="cantina-form-control"
                        placeholder="Vnesite ime delilnice"
                        minlength="2"
                        required />
                </div>

                <div class="cantina-form-actions">
                    <button type="submit" class="cantina-btn cantina-btn-primary">Shrani</button>
                    <button
                        type="button"
                        class="cantina-btn cantina-btn-danger"
                        id="cantina-delete-btn"
                        onclick="deleteCantinaModal()"
                        style="display: none;">
                        Izbriši
                    </button>
                </div>
            </form>
        </div>
    </div>

    <?php
}

// Auto-render if $modalConfig is set (for backwards compatibility)
if (isset($modalConfig)) {
    renderCantinaModal($modalConfig);
}
?>
