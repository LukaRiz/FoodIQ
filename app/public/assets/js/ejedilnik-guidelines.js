/**
 * E-jedilnik Guidelines Checker
 *
 * Handles the "Preveri smernice" button functionality:
 * - Triggers AJAX validation request
 * - Updates button states (default, success, warning, error)
 * - Opens modal with results
 */

(function() {
  'use strict';

  const checkBtn = document.getElementById('checkGuidelinesBtn');
  const checkBtnText = document.getElementById('checkGuidelinesText');

  if (!checkBtn) {
    console.warn('[Guidelines] Button #checkGuidelinesBtn not found');
    return;
  }

  /**
   * Get current view type (week or month)
   */
  function getCurrentView() {
    // Check if CURRENT_VIEW global variable exists
    if (typeof CURRENT_VIEW !== 'undefined') {
      return CURRENT_VIEW;
    }

    // Fallback: check which view button is active
    const activeViewBtn = document.querySelector('.view-btn.active');
    if (activeViewBtn) {
      return activeViewBtn.dataset.view || 'week';
    }

    return 'week'; // Default to week view
  }

  /**
   * Get current date range based on view type
   */
  function getCurrentPeriod() {
    const viewType = getCurrentView();

    // Try to find any calendar day with a date (prefer non-other-month days)
    let calendarDay = document.querySelector('.calendar-day[data-date]:not(.other-month), .month-day[data-date]:not(.other-month)');

    // Fallback to any day if none found
    if (!calendarDay) {
      calendarDay = document.querySelector('.calendar-day[data-date], .month-day[data-date]');
    }

    if (!calendarDay || !calendarDay.dataset.date) {
      console.error('Could not determine current period from calendar');
      return null;
    }

    // Parse date from data-date attribute (format: YYYY-MM-DD)
    const dateStr = calendarDay.dataset.date;
    const dateParts = dateStr.split('-');

    if (dateParts.length !== 3) {
      console.error('Invalid date format:', dateStr);
      return null;
    }

    const year = parseInt(dateParts[0]);
    const month = parseInt(dateParts[1]);
    const day = parseInt(dateParts[2]);

    if (viewType === 'week') {
      // For week view, calculate week start and end dates
      const date = new Date(year, month - 1, day);
      const dayOfWeek = date.getDay();
      const diff = dayOfWeek === 0 ? -6 : 1 - dayOfWeek; // Adjust to Monday

      const weekStart = new Date(date);
      weekStart.setDate(date.getDate() + diff);

      const weekEnd = new Date(weekStart);
      weekEnd.setDate(weekStart.getDate() + 6); // Sunday

      const result = {
        view: 'week',
        year: year,
        month: month,
        start_date: formatDate(weekStart),
        end_date: formatDate(weekEnd)
      };
      return result;
    } else {
      // For month view, use whole month
      return {
        view: 'month',
        year: year,
        month: month
      };
    }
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
   * Update button appearance based on validation state
   * States: default, success, incomplete, warnings, error
   */
  function updateButtonState(state, data = null) {
    // Remove all state classes
    checkBtn.classList.remove('btn-success', 'btn-warning', 'btn-incomplete', 'btn-error');

    switch(state) {
      case 'success':
        checkBtn.classList.add('btn-success');
        checkBtnText.textContent = 'Uspešno sledite';
        break;

      case 'incomplete':
        checkBtn.classList.add('btn-incomplete');
        checkBtnText.textContent = 'Delno sledite';
        break;

      case 'warnings':
        checkBtn.classList.add('btn-warning');
        checkBtnText.textContent = 'Ne sledite';
        break;

      case 'error':
        checkBtn.classList.add('btn-error');
        checkBtnText.textContent = 'Napaka';
        break;

      default:
        checkBtnText.textContent = 'Preveri smernice';
    }
  }

  /**
   * Clear all guideline indicators from calendar
   */
  function clearCalendarIndicators() {
    const indicators = document.querySelectorAll('.guideline-indicator');
    indicators.forEach(indicator => indicator.remove());

    // Remove violation classes from days
    const days = document.querySelectorAll('.calendar-day, .month-day');
    days.forEach(day => {
      day.classList.remove('has-violations-high', 'has-violations-medium', 'has-violations-low');
    });
  }

  /**
   * Add visual indicators to calendar days
   * Now shows PER-DAY energy violations based on actual daily data
   */
  function updateCalendarIndicators(data) {
    // Don't clear existing indicators to prevent flashing
    // clearCalendarIndicators();

    // If we have per-day energy data, use it to show specific day indicators
    if (data.daily_energy_data) {
      const calendarDays = document.querySelectorAll('.calendar-day, .month-day');

      calendarDays.forEach(day => {
        // Get the date from this calendar day
        const dateAttr = day.getAttribute('data-date');
        if (!dateAttr) return;

        // Check if this day has energy data
        const dayData = data.daily_energy_data[dateAttr];
        if (!dayData) {
          return;
        }

        // Calculate severity for this specific day based on menu violations
        let severity = 'success';

        if (!dayData.is_valid && dayData.menus && dayData.menus.length > 0) {
          // Check how many menus are invalid and how severe the violations are
          let invalidCount = 0;
          let maxDeviation = 0;

          dayData.menus.forEach(menu => {
            if (!menu.is_valid) {
              invalidCount++;
              // Calculate percentage deviation from limits
              const deviation = Math.abs(menu.energy_kcal - menu.max_limit) / menu.max_limit * 100;
              if (deviation > maxDeviation) maxDeviation = deviation;
            }
          });

          // Determine severity based on deviation and count
          if (maxDeviation > 200 || invalidCount === dayData.menus.length) {
            severity = 'high'; // Red: Very high deviation or all menus invalid
          } else if (maxDeviation > 50 || invalidCount > 1) {
            severity = 'medium'; // Amber: Moderate deviation or multiple menus
          } else {
            severity = 'low'; // Yellow: Minor deviation or single menu
          }
        } else if (!dayData.is_valid) {
          // Has violations but no menu data
          severity = 'medium';
        }

        // Ensure parent has position relative
        if (!day.style.position || day.style.position === 'static') {
          day.style.position = 'relative';
        }

        // Check if indicator already exists for this day
        let indicator = day.querySelector('.guideline-indicator');
        if (!indicator) {
          // Create new indicator only if it doesn't exist
          indicator = document.createElement('div');
          indicator.className = `guideline-indicator severity-${severity}`;
        } else {
          // Update existing indicator's severity class
          indicator.className = `guideline-indicator severity-${severity}`;
        }

        // Map severity to colors
        const severityColors = {
          'high': '#ef4444',      // Red
          'medium': '#f59e0b',    // Amber
          'low': '#eab308',       // Yellow
          'success': '#10b981'    // Green
        };
        const backgroundColor = severityColors[severity] || '#10b981';

        // Check if this is a monthly view (smaller days)
        const isMonthView = day.classList.contains('month-day');

        // Adjust badge size based on view type
        const badgeStyles = isMonthView ? {
          top: '3px',
          left: '3px',
          padding: '7px 12px',
          borderRadius: '12px',
          border: '2px solid white',
          fontSize: '12px',
          fontWeight: '600',
          boxShadow: '0 2px 5px rgba(0, 0, 0, 0.25)',
          gap: '3px',
          minWidth: 'fit-content'
        } : {
          top: '4px',
          left: '4px',
          padding: '8px 14px',
          borderRadius: '14px',
          border: '2px solid white',
          fontSize: '12px',
          fontWeight: '700',
          boxShadow: '0 3px 8px rgba(0, 0, 0, 0.3)',
          gap: '3px',
          minWidth: 'fit-content'
        };

        indicator.style.cssText = `
          position: absolute;
          top: ${badgeStyles.top};
          left: ${badgeStyles.left};
          padding: ${badgeStyles.padding};
          border-radius: ${badgeStyles.borderRadius};
          border: ${badgeStyles.border};
          z-index: 100;
          cursor: pointer !important;
          box-shadow: ${badgeStyles.boxShadow};
          background-color: ${backgroundColor};
          pointer-events: auto !important;
          font-size: ${badgeStyles.fontSize};
          font-weight: ${badgeStyles.fontWeight};
          color: white;
          white-space: nowrap;
          display: inline-flex;
          align-items: center;
          gap: ${badgeStyles.gap};
          min-width: fit-content;
          width: auto;
        `;

        // Add text
        indicator.textContent = 'Preveri';

        // Tooltip shows specific violations for this day
        if (severity !== 'success') {
          const violationCount = dayData.violations ? dayData.violations.length : 0;
          const tooltipText = violationCount === 1
            ? `${dateAttr}: ${dayData.violations[0].meal_period} (${dayData.violations[0].type === 'energy_min' ? 'premalo' : 'preveč'} energije)`
            : `${dateAttr}: ${violationCount} kršitev`;
          indicator.setAttribute('title', tooltipText);
          day.classList.add(`has-violations-${severity}`);
        } else {
          indicator.setAttribute('title', `${dateAttr}: V skladu s smernicami - klikni za podrobnosti`);
        }

        // Store day data for click handler
        indicator.dataset.date = dateAttr;
        indicator.dataset.dayData = JSON.stringify(dayData);

        // Add click handler to show detailed modal for this day (only if not already added)
        if (!indicator.hasAttribute('data-has-handler')) {
          indicator.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            e.stopImmediatePropagation();
            const clickedDate = this.dataset.date;
            const clickedData = JSON.parse(this.dataset.dayData);
            showDayDetailsModal(clickedDate, clickedData, data.view);
            return false;
          }, true); // Use capture phase
          indicator.setAttribute('data-has-handler', 'true');
        }

        // Only append if indicator is new (not already in DOM)
        if (!indicator.parentElement) {
          day.appendChild(indicator);
        }
      });
    } else {
      let severity = 'success';
      if (data.is_incomplete) {
        severity = 'medium';
      } else if (!data.is_valid && data.warnings && data.warnings.length > 0) {
        let highestScore = 0;
        data.warnings.forEach(warning => {
          const score = calculateWarningSeverity(warning);
          if (score > highestScore) highestScore = score;
        });

        if (highestScore >= 50) {
          severity = 'high';
        } else if (highestScore >= 20) {
          severity = 'medium';
        } else {
          severity = 'low';
        }
      }

      const calendarDays = document.querySelectorAll('.calendar-day, .month-day');
      calendarDays.forEach(day => {
        const mealSlots = day.querySelectorAll('.meal-content, .meal-slot-small');
        let hasMenus = false;

        mealSlots.forEach(slot => {
          const bookmarks = slot.querySelectorAll('.menu-bookmark, .month-marker');
          if (bookmarks.length > 0) {
            hasMenus = true;
          }
        });

        if (hasMenus && severity !== 'success') {
          const indicator = document.createElement('div');
          indicator.className = `guideline-indicator severity-${severity}`;
          indicator.setAttribute('title', getSeverityTooltip(severity, data));
          day.appendChild(indicator);
          day.classList.add(`has-violations-${severity}`);
        }
      });
    }
  }

  /**
   * Calculate severity score for a warning (0-100, higher = more severe)
   */
  function calculateWarningSeverity(warning) {
    if (warning.type === 'energy_summary') {
      return 50;
    }

    if (warning.type === 'energy_min' || warning.type === 'energy_max') {
      const deviation = Math.abs(warning.actual - warning.limit);
      const percentDeviation = (deviation / warning.limit) * 100;
      return Math.min(percentDeviation, 100);
    }

    if (warning.type === 'frequency_min' || warning.type === 'frequency_max') {
      const compliance = warning.limit > 0 ? (warning.actual / warning.limit) * 100 : 100;
      return 100 - compliance;
    }

    if (warning.type === 'frequency_percent') {
      const compliance = warning.actual_percent || 0;
      const required = warning.required_percent || 100;
      return 100 - ((compliance / required) * 100);
    }

    return 50;
  }

  /**
   * Get tooltip text for severity
   */
  function getSeverityTooltip(severity, data) {
    if (data.is_incomplete) {
      return 'Mesec ni dokončan';
    }

    const warningCount = data.warnings ? data.warnings.length : 0;

    switch(severity) {
      case 'high':
        return `Kritična kršitev smernic (${warningCount} opozoril)`;
      case 'medium':
        return `Opozorilo (${warningCount} opozoril)`;
      case 'low':
        return `Manjša odstopanja (${warningCount} opozoril)`;
      default:
        return 'Skladnost preverjena';
    }
  }

  /**
   * Make AJAX request to check guidelines
   */
  function checkGuidelines() {
    const period = getCurrentPeriod();

    if (!period) {
      console.error('[Guidelines] Could not get period from calendar');
      if (window.GuidelinesModal) {
        window.GuidelinesModal.open();
        window.GuidelinesModal.showError('Ni mogoče določiti trenutnega obdobja.');
      }
      return;
    }

    // Open modal and show loading state
    if (window.GuidelinesModal) {
      window.GuidelinesModal.open();
      window.GuidelinesModal.showLoading();
    } else {
      console.error('[Guidelines] GuidelinesModal not found');
    }

    // Disable button during request
    checkBtn.disabled = true;

    // Prepare form data based on view type
    const formData = new FormData();
    formData.append('ajax', 'check_guidelines');
    formData.append('view', period.view);
    formData.append('year', period.year);
    formData.append('month', period.month);

    if (period.view === 'week') {
      formData.append('start_date', period.start_date);
      formData.append('end_date', period.end_date);
    }

    // Make AJAX request
    fetch(window.location.href, {
      method: 'POST',
      body: formData
    })
    .then(response => {
      if (!response.ok) {
        throw new Error(`HTTP error! status: ${response.status}`);
      }
      // First get the text to see what we're receiving
      return response.text().then(text => {
        try {
          return JSON.parse(text);
        } catch (e) {
          console.error('[Guidelines] JSON parse error:', e);
          console.error('[Guidelines] Response text:', text);
          throw new Error('Invalid JSON response from server');
        }
      });
    })
    .then(data => {
      // Re-enable button
      checkBtn.disabled = false;

      // Display results in modal
      if (window.GuidelinesModal) {
        window.GuidelinesModal.displayResults(data);
      } else {
        console.error('[Guidelines] GuidelinesModal not available for displaying results');
      }

      // Update button state
      if (!data.success) {
        updateButtonState('error');
      } else if (data.is_incomplete) {
        updateButtonState('incomplete');
        updateCalendarIndicators(data);
      } else if (data.is_valid) {
        updateButtonState('success');
        clearCalendarIndicators(); // Clear any previous indicators
      } else {
        updateButtonState('warnings');
        updateCalendarIndicators(data);
      }
    })
    .catch(error => {
      console.error('Guidelines check error:', error);

      // Re-enable button
      checkBtn.disabled = false;

      // Show error in modal
      if (window.GuidelinesModal) {
        window.GuidelinesModal.showError('Prišlo je do napake pri preverjanju smernic. Prosim poskusite znova.');
      }

      updateButtonState('error');
    });
  }

  // Add click event listener
  checkBtn.addEventListener('click', checkGuidelines);

  // Reset button state and clear indicators when calendar navigation occurs
  const prevBtn = document.getElementById('prevPeriod');
  const nextBtn = document.getElementById('nextPeriod');
  const viewBtns = document.querySelectorAll('.view-btn');

  if (prevBtn) {
    prevBtn.addEventListener('click', function() {
      // Delay to let calendar reload
      setTimeout(function() {
        updateButtonState('default');
        clearCalendarIndicators();
      }, 100);
    });
  }

  if (nextBtn) {
    nextBtn.addEventListener('click', function() {
      // Delay to let calendar reload
      setTimeout(function() {
        updateButtonState('default');
        clearCalendarIndicators();
      }, 100);
    });
  }

  // Reset when switching between week/month view
  viewBtns.forEach(function(btn) {
    btn.addEventListener('click', function() {
      setTimeout(function() {
        updateButtonState('default');
        clearCalendarIndicators();
      }, 100);
    });
  });

  /**
   * Show detailed modal for a specific day
   * Called when user clicks on a calendar day badge
   */
  function showDayDetailsModal(date, dayData, view) {
    // Open the modal
    const modal = document.getElementById('guidelinesModal');
    if (!modal) {
      console.error('[Guidelines] Modal element #guidelinesModal not found in DOM!');
      return;
    }

    // Show modal (use 'show' class to match guidelines-modal.js)
    modal.classList.add('show');
    modal.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden'; // Prevent background scrolling

    // Update modal title
    const titleEl = document.getElementById('guidelines-modal-title');
    if (titleEl) {
      const dayName = formatDateSlovenian(date);
      titleEl.textContent = `Smernice - ${dayName}`;
    }

    // Show loading state first
    const loadingState = document.getElementById('guidelinesLoading');
    const successState = document.getElementById('guidelinesSuccess');
    const warningsState = document.getElementById('guidelinesWarnings');
    const incompleteState = document.getElementById('guidelinesIncomplete');
    const errorState = document.getElementById('guidelinesError');

    [successState, warningsState, incompleteState, errorState].forEach(el => {
      if (el) el.style.display = 'none';
    });
    if (loadingState) loadingState.style.display = 'flex';

    // Render day details
    setTimeout(() => {
      if (loadingState) loadingState.style.display = 'none';
      if (warningsState) warningsState.style.display = 'block';

      // Update summary message
      const summaryEl = document.getElementById('guidelinesSummaryMessage');
      if (summaryEl) {
        summaryEl.textContent = dayData.is_valid
          ? 'Dan je skladen z energijskimi smernicami'
          : 'Dan ni v celoti skladen z energijskimi smernicami';
      }

      // Render detailed breakdown for this day
      renderDayDetailsView(date, dayData);
    }, 300);
  }

  /**
   * Render detailed view for a single day
   */
  function renderDayDetailsView(date, dayData) {
    const listContainer = document.getElementById('guidelinesWarningsList');
    if (!listContainer) {
      console.error('[Guidelines] Container #guidelinesWarningsList not found!');
      return;
    }

    listContainer.innerHTML = '';

    // Day header with summary
    const header = document.createElement('div');
    header.className = 'ejedilnik-day-details-header';

    const dayName = document.createElement('h3');
    dayName.className = 'ejedilnik-day-name';
    dayName.textContent = formatDateSlovenian(date);

    const summary = dayData.day_summary;
    const summaryInfo = document.createElement('div');
    summaryInfo.className = 'ejedilnik-summary-info';

    const statusIcon = document.createElement('span');
    statusIcon.className = `ejedilnik-status-icon ${summary.within_limits ? 'valid' : 'invalid'}`;
    statusIcon.textContent = summary.within_limits ? '✓' : '✕';

    const energyInfo = document.createElement('div');
    energyInfo.className = 'ejedilnik-energy-info';
    energyInfo.innerHTML = `
      <p style="margin: 0; font-size: 18px; font-weight: 700; color: #111827;">
        ${summary.total_energy} kcal
      </p>
      <p style="margin: 4px 0 0 0; font-size: 14px; color: #6b7280;">
        Priporočeno: ${summary.min_limit}-${summary.max_limit} kcal
      </p>
    `;

    summaryInfo.appendChild(statusIcon);
    summaryInfo.appendChild(energyInfo);

    const statusText = document.createElement('p');
    statusText.className = `ejedilnik-status-text ${dayData.is_valid ? 'valid' : 'invalid'}`;
    statusText.textContent = dayData.is_valid ? '✓ Dan ustreza smernicam' : '✕ Dan ne ustreza smernicam';

    header.appendChild(dayName);
    header.appendChild(summaryInfo);
    header.appendChild(statusText);
    listContainer.appendChild(header);

    // Show missing meal types warning if not complete
    if (!dayData.is_complete && dayData.missing_meal_types && dayData.missing_meal_types.length > 0) {
      const missingWarning = document.createElement('div');
      missingWarning.className = 'ejedilnik-missing-warning';
      missingWarning.innerHTML = `
        <div class="ejedilnik-missing-warning-header">
          <span class="ejedilnik-missing-warning-icon">⚠️</span>
          <strong class="ejedilnik-missing-warning-title">Manjkajoči obroki</strong>
        </div>
        <p class="ejedilnik-missing-warning-text">
          ${dayData.missing_meal_types.join(', ')}
        </p>
      `;
      listContainer.appendChild(missingWarning);
    }

    // Menus section
    const menusTitle = document.createElement('h4');
    menusTitle.className = 'ejedilnik-menus-title';
    menusTitle.textContent = 'Meniji za ta dan';
    listContainer.appendChild(menusTitle);

    if (dayData.menus && dayData.menus.length > 0) {
      dayData.menus.forEach((menu, index) => {
        const menuCard = createMenuCardForDay(menu);
        listContainer.appendChild(menuCard);
      });
    } else {
      const noMenus = document.createElement('p');
      noMenus.textContent = 'Ni menijev za ta dan.';
      noMenus.style.cssText = 'color: #6b7280; font-style: italic;';
      listContainer.appendChild(noMenus);
    }
  }

  /**
   * Create menu card for day details view
   */
  function createMenuCardForDay(menu) {
    const card = document.createElement('div');
    card.className = 'ejedilnik-menu-card';

    // Left side - meal name
    const leftSide = document.createElement('div');
    leftSide.className = 'ejedilnik-menu-card-left';

    const mealName = document.createElement('span');
    mealName.className = 'ejedilnik-menu-meal-name';
    mealName.textContent = menu.meal_period;

    leftSide.appendChild(mealName);

    // Right side - energy info
    const rightSide = document.createElement('div');
    rightSide.className = 'ejedilnik-menu-card-right';

    // Determine status class: valid, below-minimum, or above-maximum
    let statusClass = 'valid';
    if (!menu.is_valid) {
      statusClass = menu.warning === 'below_minimum' ? 'below-minimum' : 'above-maximum';
    }

    const energyValue = document.createElement('div');
    energyValue.className = `ejedilnik-menu-energy-value ${statusClass}`;
    energyValue.textContent = `${Math.round(menu.energy_kcal)} kcal`;

    const limitsInfo = document.createElement('div');
    limitsInfo.className = 'ejedilnik-menu-limits-info';
    limitsInfo.textContent = `(${menu.min_limit}-${menu.max_limit} kcal)`;

    // Show difference if not valid
    if (!menu.is_valid) {
      const difference = menu.warning === 'below_minimum'
        ? menu.min_limit - menu.energy_kcal
        : menu.energy_kcal - menu.max_limit;

      const diffText = document.createElement('div');
      diffText.className = `ejedilnik-menu-diff-text ${statusClass}`;
      diffText.textContent = menu.warning === 'below_minimum'
        ? `Manjka ${Math.round(difference)} kcal`
        : `Presežek ${Math.round(difference)} kcal`;

      rightSide.appendChild(diffText);
    }

    rightSide.insertBefore(limitsInfo, rightSide.firstChild);
    rightSide.insertBefore(energyValue, rightSide.firstChild);

    card.appendChild(leftSide);
    card.appendChild(rightSide);

    return card;
  }

  /**
   * Format date to Slovenian day name
   */
  function formatDateSlovenian(dateStr) {
    const date = new Date(dateStr + 'T00:00:00');
    const days = ['Nedelja', 'Ponedeljek', 'Torek', 'Sreda', 'Četrtek', 'Petek', 'Sobota'];
    const dayName = days[date.getDay()];
    const day = date.getDate();
    const month = date.getMonth() + 1;
    return `${dayName}, ${day}.${month}.`;
  }

  // Global delegated event listener for badge clicks (backup)
  // This catches clicks even if direct event listeners fail
  document.addEventListener('click', function(e) {
    const badge = e.target.closest('.guideline-indicator');
    if (badge) {
      e.preventDefault();
      e.stopPropagation();
      e.stopImmediatePropagation();

      const date = badge.dataset.date;
      const dayDataStr = badge.dataset.dayData;

      if (date && dayDataStr) {
        try {
          const dayData = JSON.parse(dayDataStr);
          const view = getCurrentView();
          showDayDetailsModal(date, dayData, view);
        } catch (err) {
          console.error('[Guidelines] Error parsing day data:', err);
        }
      } else {
        console.error('[Guidelines] Badge missing data attributes!', badge);
      }

      return false;
    }
  }, true); // Use capture phase to catch it early
})();
