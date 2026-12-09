/**
 * Daily Energy Validation JavaScript
 * Displays per-day energy warnings on calendar with visual badges
 * Used on: ejedilnik.php (e-Jedilnik page)
 */

(function() {
    'use strict';

    // Cache for validation data
    let validationCache = null;

    /**
     * Check daily energy for current week/month view
     */
    window.checkWeekDailyEnergy = async function() {
        try {
            // Get current view type and period
            const period = getCurrentPeriod();

            // Make API request
            const response = await fetch(window.location.href.split('#')[0], {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8'
                },
                body: new URLSearchParams({
                    ajax: 'check_daily_energy',
                    view: period.view,
                    year: period.year,
                    month: period.month,
                    start_date: period.start_date || '',
                    end_date: period.end_date || ''
                })
            });

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const data = await response.json();

            if (data.success && data.daily_validations) {
                // Cache the validation data
                validationCache = data.daily_validations;

                // Update calendar badges
                updateDailyBadges(data.daily_validations);
            } else {
                console.error('[DailyEnergy] API returned unsuccessful response:', data);
            }

        } catch (error) {
            console.error('[DailyEnergy] Error checking daily energy:', error);
        }
    };

    /**
     * Get current view type and date range
     * Reuses logic from ejedilnik-guidelines.js
     */
    function getCurrentPeriod() {
        const viewType = getCurrentView();

        // Find a calendar day to get current date
        let calendarDay = document.querySelector('.calendar-day[data-date]:not(.other-month)');

        if (!calendarDay) {
            // Fallback to any calendar day
            calendarDay = document.querySelector('.calendar-day[data-date]');
        }

        if (!calendarDay) {
            console.error('[DailyEnergy] No calendar day found');
            return { view: 'week', year: new Date().getFullYear(), month: new Date().getMonth() + 1 };
        }

        const dateStr = calendarDay.dataset.date;
        const [year, month, day] = dateStr.split('-').map(Number);

        if (viewType === 'week') {
            // Calculate week start (Monday) and end (Sunday)
            const date = new Date(year, month - 1, day);
            const dayOfWeek = date.getDay();
            const diff = dayOfWeek === 0 ? -6 : 1 - dayOfWeek;

            const weekStart = new Date(date);
            weekStart.setDate(date.getDate() + diff);

            const weekEnd = new Date(weekStart);
            weekEnd.setDate(weekStart.getDate() + 6);

            return {
                view: 'week',
                year: year,
                month: month,
                start_date: formatDate(weekStart),
                end_date: formatDate(weekEnd)
            };
        } else {
            return {
                view: 'month',
                year: year,
                month: month
            };
        }
    }

    /**
     * Get current view type (week or month)
     */
    function getCurrentView() {
        if (typeof CURRENT_VIEW !== 'undefined') {
            return CURRENT_VIEW;
        }
        const activeViewBtn = document.querySelector('.view-btn.active');
        if (activeViewBtn) {
            return activeViewBtn.dataset.view || 'week';
        }
        return 'week';
    }

    /**
     * Format date as YYYY-MM-DD
     */
    function formatDate(date) {
        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');
        return `${year}-${month}-${day}`;
    }

    /**
     * Update calendar with daily energy badges
     */
    function updateDailyBadges(dailyValidations) {
        // Clear existing badges
        clearDailyBadges();

        // Add badge to each day
        for (const [date, validation] of Object.entries(dailyValidations)) {
            const calendarDay = document.querySelector(`.calendar-day[data-date="${date}"]`);

            if (!calendarDay) {
                console.warn('[DailyEnergy] Calendar day not found for date:', date);
                continue;
            }

            // Don't show badge if everything is perfect
            if (validation.warning_state === 'none') {
                continue;
            }

            // Create badge element
            const badge = createBadge(validation);

            // Add to calendar day
            calendarDay.appendChild(badge);
        }
    }

    /**
     * Create badge element
     */
    function createBadge(validation) {
        const badge = document.createElement('div');
        badge.className = 'daily-energy-badge';

        // Determine badge class
        let badgeClass = 'badge-success';
        let tooltipText = 'Vse v redu';

        if (validation.warning_state === 'error') {
            badgeClass = 'badge-error';
            tooltipText = 'Dnevna energija izven priporočil';
        } else if (validation.warning_state === 'warning') {
            badgeClass = 'badge-warning';
            tooltipText = `${validation.warning_count} obroki izven priporočil`;
        } else if (!validation.is_complete) {
            badgeClass = 'badge-info';
            tooltipText = 'Nepopoln dan';
        }

        badge.classList.add(badgeClass);

        // Add warning count if applicable
        if (validation.warning_count > 0) {
            badge.setAttribute('data-warning-count', validation.warning_count);
        }

        // Create tooltip
        const tooltip = document.createElement('div');
        tooltip.className = 'badge-tooltip';
        tooltip.textContent = tooltipText;
        badge.appendChild(tooltip);

        // Add click handler to show details
        badge.addEventListener('click', (e) => {
            e.stopPropagation();
            showDayEnergyDetails(validation);
        });

        return badge;
    }

    /**
     * Clear all existing daily energy badges
     */
    function clearDailyBadges() {
        const badges = document.querySelectorAll('.daily-energy-badge');
        badges.forEach(badge => badge.remove());
    }

    /**
     * Show detailed modal for a day's energy validation
     */
    function showDayEnergyDetails(validation) {
        // Create or get modal
        let modal = document.getElementById('dailyEnergyDetailsModal');

        if (!modal) {
            modal = createDetailsModal();
            document.body.appendChild(modal);
        }

        // Update modal content
        updateModalContent(modal, validation);

        // Show modal
        modal.classList.add('show');
    }

    /**
     * Create details modal element
     */
    function createDetailsModal() {
        const modal = document.createElement('div');
        modal.id = 'dailyEnergyDetailsModal';
        modal.className = 'daily-energy-details-modal';

        modal.innerHTML = `
            <div class="daily-energy-details-content">
                <div class="daily-energy-details-header">
                    <h3 id="modalDetailsTitle">Energijska vrednost</h3>
                    <button class="daily-energy-details-close" id="closeDetailsModal">&times;</button>
                </div>
                <div class="daily-energy-details-body" id="modalDetailsBody">
                    <!-- Content will be inserted here -->
                </div>
            </div>
        `;

        // Close on backdrop click
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                modal.classList.remove('show');
            }
        });

        // Close button handler
        modal.querySelector('#closeDetailsModal').addEventListener('click', () => {
            modal.classList.remove('show');
        });

        // ESC key handler
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && modal.classList.contains('show')) {
                modal.classList.remove('show');
            }
        });

        return modal;
    }

    /**
     * Update modal content with validation details
     */
    function updateModalContent(modal, validation) {
        const titleEl = modal.querySelector('#modalDetailsTitle');
        const bodyEl = modal.querySelector('#modalDetailsBody');

        // Format date for title
        const date = new Date(validation.date + 'T00:00:00');
        const dateStr = date.toLocaleDateString('sl-SI', {
            weekday: 'long',
            year: 'numeric',
            month: 'long',
            day: 'numeric'
        });

        titleEl.textContent = dateStr;

        // Build content
        let html = '';

        // Meal validations
        if (validation.meal_validations && Object.keys(validation.meal_validations).length > 0) {
            html += '<h4 style="margin-top: 0;">Obroki:</h4>';

            for (const [mealType, mealData] of Object.entries(validation.meal_validations)) {
                const isValid = mealData.is_valid;
                const validClass = isValid ? 'valid' : 'invalid';
                const statusIcon = isValid ? '✓' : '⚠';

                html += `
                    <div class="meal-validation-item ${validClass}">
                        <h4>${statusIcon} ${mealType}</h4>
                        <p><strong>Vsota energije:</strong> ${mealData.total_energy} kcal</p>
                        <p><strong>Število menijev:</strong> ${mealData.menu_count}</p>
                        <p><strong>Priporočeno:</strong> ${mealData.min}-${mealData.max} kcal</p>
                        ${!isValid ? `<p style="color: #ef4444; font-weight: 600;">
                            ${mealData.warning === 'below_minimum' ? '⚠ Pod minimumom' : '⚠ Nad maksimumom'}
                        </p>` : ''}
                    </div>
                `;
            }
        }

        // Daily total
        if (validation.daily_total) {
            const dailyValid = validation.daily_total.is_valid;
            const dailyClass = dailyValid ? '' : 'invalid';

            html += `
                <div class="daily-total-summary ${dailyClass}">
                    <h4>Skupna dnevna energija</h4>
                    <p><strong>Skupaj:</strong> ${validation.daily_total.total_energy} kcal</p>
                    <p><strong>Priporočeno:</strong> ${validation.daily_total.expected_min}-${validation.daily_total.expected_max} kcal</p>
                    ${!dailyValid ? `<p style="color: #ef4444; font-weight: 600;">
                        ${validation.daily_total.warning === 'below_minimum' ?
                            '🔴 Dnevna energija je pod priporočenim minimumom' :
                            '🔴 Dnevna energija presega priporočeni maksimum'}
                    </p>` : `<p style="color: #10b981; font-weight: 600;">✓ Znotraj priporočil</p>`}
                </div>
            `;
        }

        // Missing meals
        if (validation.missing_meal_types && validation.missing_meal_types.length > 0) {
            html += `
                <div style="margin-top: 16px; padding: 12px; background: #fffbeb; border: 1px solid #f59e0b; border-radius: 8px;">
                    <p style="margin: 0; font-weight: 600; color: #92400e;">
                        ℹ️ Manjkajoči obroki: ${validation.missing_meal_types.join(', ')}
                    </p>
                </div>
            `;
        }

        bodyEl.innerHTML = html;
    }

    /**
     * Initialize daily energy validation
     */
    function init() {
        // DO NOT auto-check on page load
        // DO NOT auto-check on view/period changes
        // Validation is now ONLY triggered manually when "Preveri smernice" button is clicked
        // (handled in ejedilnik-guidelines.js)
    }

    // Initialize
    init();

})();
