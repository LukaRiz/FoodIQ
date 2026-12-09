<?php
/**
 * Guidelines Modal Component
 *
 * Displays guideline validation results in a modal overlay
 * Shows warnings sorted by severity (red → orange → green)
 *
 * Usage:
 *   include __DIR__ . '/components/modals/guidelines-modal.php';
 *   renderGuidelinesModal();
 *
 * Required CSS: app/public/assets/css/components/guidelines-modal.css
 * Required JS: app/public/assets/js/modals/guidelines-modal.js
 */

function renderGuidelinesModal() {
?>
<!-- Guidelines Modal -->
<div id="guidelinesModal" class="guidelines-modal" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="guidelines-modal-title">
    <div class="guidelines-modal-backdrop" data-close-modal></div>
    <div class="guidelines-modal-content">
        <!-- Header -->
        <div class="guidelines-modal-header">
            <h2 id="guidelines-modal-title">Skladnost s smernicami</h2>
            <button class="guidelines-modal-close" data-close-modal aria-label="Zapri" title="Zapri">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        </div>

        <!-- Body -->
        <div class="guidelines-modal-body">
            <!-- Loading State -->
            <div class="guidelines-loading" id="guidelinesLoading">
                <div class="guidelines-spinner"></div>
                <p>Preverjanje smernic...</p>
            </div>

            <!-- Success State (No Violations) -->
            <div class="guidelines-success" id="guidelinesSuccess" style="display: none;">
                <div class="guidelines-success-icon">
                    <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"></circle>
                        <path d="M9 12l2 2 4-4"></path>
                    </svg>
                </div>
                <h3>Uspešno sledite smernicam!</h3>
                <p>Jedilnik je skladen z vsemi smernicami.</p>
            </div>

            <!-- Incomplete State -->
            <div class="guidelines-incomplete" id="guidelinesIncomplete" style="display: none;">
                <div class="guidelines-incomplete-icon">
                    <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="12" y1="8" x2="12" y2="12"></line>
                        <line x1="12" y1="16" x2="12.01" y2="16"></line>
                    </svg>
                </div>
                <h3>Jedilnik ni dokončan</h3>
                <p id="guidelinesIncompleteMessage">Prosim dokončajte jedilnik za mesec preden preverite skladnost s smernicami.</p>
            </div>

            <!-- Warnings State (Has Violations) -->
            <div class="guidelines-warnings" id="guidelinesWarnings" style="display: none;">
                <div class="guidelines-summary">
                    <p id="guidelinesSummaryMessage">Jedilnik ni v celoti skladen s smernicami</p>
                </div>

                <div class="guidelines-title-section">
                    <h3>Sledite sledečim smernicam</h3>
                </div>

                <!-- Warnings List (populated by JavaScript) -->
                <div class="guidelines-warnings-list" id="guidelinesWarningsList">
                    <!-- Warning cards will be inserted here by JavaScript -->
                </div>
            </div>

            <!-- Error State -->
            <div class="guidelines-error" id="guidelinesError" style="display: none;">
                <div class="guidelines-error-icon">
                    <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="15" y1="9" x2="9" y2="15"></line>
                        <line x1="9" y1="9" x2="15" y2="15"></line>
                    </svg>
                </div>
                <h3>Napaka pri preverjanju</h3>
                <p id="guidelinesErrorMessage">Prišlo je do napake. Prosim poskusite znova.</p>
            </div>
        </div>

        <!-- Footer -->
        <div class="guidelines-modal-footer">
            <button class="btn btn-primary" data-close-modal>Zapri</button>
        </div>
    </div>
</div>
<?php
}
?>
