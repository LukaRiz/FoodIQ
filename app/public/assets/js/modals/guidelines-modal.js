/**
 * Guidelines Modal JavaScript
 *
 * Handles opening/closing the guidelines modal and rendering validation results
 */

(function() {
  'use strict';

  const modal = document.getElementById('guidelinesModal');
  if (!modal) return;

  const backdrop = modal.querySelector('.guidelines-modal-backdrop');
  const closeButtons = modal.querySelectorAll('[data-close-modal]');

  // State containers
  const loadingState = document.getElementById('guidelinesLoading');
  const successState = document.getElementById('guidelinesSuccess');
  const incompleteState = document.getElementById('guidelinesIncomplete');
  const warningsState = document.getElementById('guidelinesWarnings');
  const errorState = document.getElementById('guidelinesError');

  /**
   * Open the modal
   */
  function openModal() {
    modal.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';

    // Trigger animation
    setTimeout(() => {
      modal.classList.add('show');
    }, 10);

    // Focus trap
    const firstFocusable = modal.querySelector('button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])');
    if (firstFocusable) {
      firstFocusable.focus();
    }
  }

  /**
   * Close the modal
   */
  function closeModal() {
    modal.classList.remove('show');

    setTimeout(() => {
      modal.setAttribute('aria-hidden', 'true');
      document.body.style.overflow = '';
      hideAllStates();
    }, 300);
  }

  /**
   * Hide all state containers
   */
  function hideAllStates() {
    loadingState.style.display = 'none';
    successState.style.display = 'none';
    incompleteState.style.display = 'none';
    warningsState.style.display = 'none';
    errorState.style.display = 'none';
  }

  /**
   * Show loading state
   */
  function showLoading() {
    hideAllStates();
    loadingState.style.display = 'flex';
  }

  /**
   * Show success state (no violations)
   */
  function showSuccess() {
    hideAllStates();
    successState.style.display = 'flex';
  }

  /**
   * Show incomplete state
   */
  function showIncomplete(message) {
    hideAllStates();
    incompleteState.style.display = 'flex';

    const messageEl = document.getElementById('guidelinesIncompleteMessage');
    if (messageEl && message) {
      messageEl.textContent = message;
    }
  }

  /**
   * Show warnings state with violations
   */
  function showWarnings(data) {
    hideAllStates();
    warningsState.style.display = 'block';

    // Update summary message
    const summaryEl = document.getElementById('guidelinesSummaryMessage');
    if (summaryEl && data.summary_message) {
      summaryEl.textContent = data.summary_message;
    }

    // For WEEKLY view: show simple summary
    // For MONTHLY view: show detailed hierarchical warnings
    if (data.view === 'week' && data.menu_compliance) {
      renderSimpleSummary(data);
    } else if (data.daily_energy_data) {
      renderHierarchicalWarnings(data.daily_energy_data, data.warnings, data.view, data.kosilo_frequency, data.ostalo_frequency);
    } else {
      // Fallback to flat warnings list
      renderWarningsList(data.warnings);
    }
  }

  /**
   * Show error state
   */
  function showError(message) {
    hideAllStates();
    errorState.style.display = 'flex';

    const errorMessageEl = document.getElementById('guidelinesErrorMessage');
    if (errorMessageEl && message) {
      errorMessageEl.textContent = message;
    }
  }

  /**
   * Render simple summary (for button click in weekly view)
   */
  function renderSimpleSummary(data) {
    const listContainer = document.getElementById('guidelinesWarningsList');
    if (!listContainer) return;

    // Clear existing content
    listContainer.innerHTML = '';

    const compliance = data.menu_compliance || { valid_menus: 0, total_menus: 0, percentage: 0 };
    const isValid = data.is_valid;

    // Create summary card
    const summaryCard = document.createElement('div');
    summaryCard.className = 'guidelines-summary-card';

    // Icon
    const icon = document.createElement('div');
    icon.className = `guidelines-summary-icon ${isValid ? 'valid' : 'invalid'}`;
    icon.textContent = isValid ? '✓' : '✕';

    // Status message
    const statusMsg = document.createElement('h3');
    statusMsg.className = `guidelines-status-message ${isValid ? 'valid' : 'invalid'}`;
    statusMsg.textContent = isValid
      ? 'Teden je skladen s smernicami'
      : 'Teden ni v celoti skladen s smernicami';

    // Menu compliance
    const complianceText = document.createElement('p');
    complianceText.className = 'guidelines-compliance-text';
    complianceText.textContent = `${compliance.valid_menus}/${compliance.total_menus}`;

    const complianceLabel = document.createElement('p');
    complianceLabel.className = 'guidelines-compliance-label';
    complianceLabel.textContent = 'menijev ustreza energijskim smernicam';

    // Percentage bar
    const progressBar = document.createElement('div');
    progressBar.className = 'guidelines-progress-bar';

    const progressFill = document.createElement('div');
    progressFill.className = `guidelines-progress-fill ${isValid ? 'valid' : 'invalid'}`;
    progressFill.style.width = `${compliance.percentage}%`;
    progressBar.appendChild(progressFill);

    const percentText = document.createElement('p');
    percentText.className = 'guidelines-percent-text';
    percentText.textContent = `${compliance.percentage}%`;

    // Info message
    const infoMsg = document.createElement('p');
    infoMsg.className = 'guidelines-info-message';
    infoMsg.textContent = 'Klikni na dan v koledarju za podrobnosti';

    summaryCard.appendChild(icon);
    summaryCard.appendChild(statusMsg);
    summaryCard.appendChild(complianceText);
    summaryCard.appendChild(complianceLabel);
    summaryCard.appendChild(progressBar);
    summaryCard.appendChild(percentText);
    summaryCard.appendChild(infoMsg);

    listContainer.appendChild(summaryCard);
  }

  /**
   * Render hierarchical warnings (Day > Menus structure)
   * Used for badge clicks - shows detailed breakdown
   */
  function renderHierarchicalWarnings(dailyEnergyData, allWarnings, view, kosiloFrequency, ostaloFrequency) {
    const listContainer = document.getElementById('guidelinesWarningsList');
    if (!listContainer) return;

    // Clear existing content
    listContainer.innerHTML = '';

    if (!dailyEnergyData || Object.keys(dailyEnergyData).length === 0) {
      listContainer.innerHTML = '<p style="text-align: center; color: #6b7280;">Ni podatkov za prikaz.</p>';
      return;
    }

    // Check for incomplete month info warning
    const incompleteWarning = (view === 'month') ? allWarnings.find(w => w.type === 'incomplete_month_info') : null;

    if (incompleteWarning) {
      // Show polite info message about incomplete month
      const infoSection = document.createElement('div');
      infoSection.className = 'guidelines-section';
      infoSection.innerHTML = `
        <div style="background-color: #f0f9ff; border-left: 4px solid #3b82f6; padding: 16px; border-radius: 8px; margin-bottom: 20px;">
          <div style="display: flex; align-items: start; gap: 12px;">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#3b82f6" stroke-width="2" style="flex-shrink: 0; margin-top: 2px;">
              <circle cx="12" cy="12" r="10"></circle>
              <line x1="12" y1="16" x2="12" y2="12"></line>
              <line x1="12" y1="8" x2="12.01" y2="8"></line>
            </svg>
            <div>
              <h4 style="margin: 0 0 8px 0; color: #1e40af; font-size: 15px; font-weight: 600;">Informacija</h4>
              <p style="margin: 0; color: #1e3a8a; font-size: 14px; line-height: 1.5;">${incompleteWarning.message}</p>
            </div>
          </div>
        </div>
      `;
      listContainer.appendChild(infoSection);
    } else if (view === 'month' && (kosiloFrequency || ostaloFrequency)) {
      // Render structured food group sections for monthly view
      if (kosiloFrequency && Object.keys(kosiloFrequency).length > 0) {
        const kosiloSection = renderFoodGroupSection('Kosilo — frekvenca skupin živil', kosiloFrequency);
        listContainer.appendChild(kosiloSection);
      }
      if (ostaloFrequency && Object.keys(ostaloFrequency).length > 0) {
        const ostaloSection = renderFoodGroupSection('Ostali obroki — frekvenca skupin živil', ostaloFrequency);
        listContainer.appendChild(ostaloSection);
      }
    }

    // Add energy violations section
    const energySection = document.createElement('div');
    energySection.className = 'guidelines-section';

    const headerTitle = view === 'week' ? 'Energijske vrednosti po dnevih tedna' : 'Energijske vrednosti po dnevih';
    const hasAbove = view === 'month' && !incompleteWarning && (kosiloFrequency || ostaloFrequency);
    energySection.innerHTML = `<h4 class="guidelines-section-title${hasAbove ? ' guidelines-section-title--spaced' : ''}">${headerTitle}</h4>`;

    // Sort dates
    const sortedDates = Object.keys(dailyEnergyData).sort();
    let hasEnergyViolations = false;

    sortedDates.forEach(date => {
      const dayData = dailyEnergyData[date];

      // Only show days with violations
      if (!dayData.is_valid) {
        hasEnergyViolations = true;
        const dayCard = createDayCard(date, dayData);
        energySection.appendChild(dayCard);
      }
    });

    if (hasEnergyViolations) {
      listContainer.appendChild(energySection);
    } else {
      // All days are energy-valid — only append the energy section title if there's food group content above
      if (view === 'month' && !incompleteWarning && (kosiloFrequency || ostaloFrequency)) {
        const allOkMsg = document.createElement('p');
        allOkMsg.className = 'guidelines-all-ok-msg';
        allOkMsg.textContent = '✓ Vsi dnevi so v skladu z energijskimi smernicami';
        energySection.appendChild(allOkMsg);
        listContainer.appendChild(energySection);
      } else {
        // No food group section above either — just show overall success message
        const successMsg = view === 'week'
          ? '✓ Vsi dnevi tedna so v skladu z energijskimi smernicami!'
          : '✓ Vsi dnevi so v skladu s smernicami!';
        listContainer.innerHTML = `<p style="text-align: center; color: #10b981; font-size: 16px; padding: 20px;">${successMsg}</p>`;
      }
    }
  }

  /**
   * Render a food group frequency section (Kosilo or Ostalo)
   * Each row shows: name | progress bar | actual / limit | status icon
   */
  function renderFoodGroupSection(title, frequencyData) {
    const section = document.createElement('div');
    section.className = 'guidelines-section';

    const heading = document.createElement('h4');
    heading.className = 'guidelines-section-title';
    heading.textContent = title;
    section.appendChild(heading);

    const table = document.createElement('div');
    table.className = 'fg-table';

    Object.entries(frequencyData).forEach(([, group]) => {
      const row = createFoodGroupRow(group);
      table.appendChild(row);
    });

    section.appendChild(table);
    return section;
  }

  /**
   * Create one food group row with progress bar
   * Handles both count-based (min/max) and percent-based (min_percent) limits
   */
  function createFoodGroupRow(group) {
    const isValid = group.is_valid;
    const isPercent = group.type === 'percent';

    const row = document.createElement('div');
    row.className = `fg-row ${isValid ? 'fg-row--ok' : 'fg-row--violation'}`;

    // Name
    const name = document.createElement('span');
    name.className = 'fg-name';
    name.textContent = group.name;

    // Progress bar + label
    const barWrap = document.createElement('div');
    barWrap.className = 'fg-bar-wrap';

    let fillPct, labelText, limitText;

    if (isPercent) {
      // Percent-based: show actual_percent vs min_percent
      // Pull actual_percent from warnings if available
      const warn = group.warnings && group.warnings[0];
      const actualPct = warn ? (warn.actual_percent || 0) : 0;
      const requiredPct = group.min_percent || 0;

      fillPct = Math.min((actualPct / (requiredPct || 1)) * 100, 100);
      labelText = `${Math.round(actualPct)}%`;
      limitText = `min. ${requiredPct}%`;
    } else {
      // Count-based: actual vs min (or max)
      const actual = group.actual || 0;
      const min = group.min;
      const max = group.max;

      // Determine the reference limit for the bar
      if (min !== null && min !== undefined) {
        fillPct = Math.min((actual / (min || 1)) * 100, 100);
        limitText = max !== null && max !== undefined ? `${min}–${max}` : `min. ${min}`;
      } else if (max !== null && max !== undefined) {
        // Only max limit: bar fills proportionally, red when over
        fillPct = Math.min((actual / (max || 1)) * 100, 120);
        limitText = `max. ${max}`;
      } else {
        fillPct = 0;
        limitText = '—';
      }
      labelText = `${actual}`;
    }

    const bar = document.createElement('div');
    bar.className = 'fg-bar';

    const fill = document.createElement('div');
    fill.className = `fg-bar-fill ${isValid ? 'fg-bar-fill--ok' : 'fg-bar-fill--violation'}`;
    fill.style.width = `${Math.min(fillPct, 100)}%`;
    bar.appendChild(fill);

    const barLabel = document.createElement('span');
    barLabel.className = 'fg-bar-label';
    barLabel.textContent = `${labelText} / ${limitText}`;

    barWrap.appendChild(bar);
    barWrap.appendChild(barLabel);

    // Status icon
    const icon = document.createElement('span');
    icon.className = `fg-icon ${isValid ? 'fg-icon--ok' : 'fg-icon--violation'}`;
    icon.textContent = isValid ? '✓' : '✕';

    row.appendChild(name);
    row.appendChild(barWrap);
    row.appendChild(icon);

    return row;
  }

  /**
   * Create day card with menu breakdown
   */
  function createDayCard(date, dayData) {
    const card = document.createElement('div');
    card.className = 'guidelines-day-card';

    // Day header
    const header = document.createElement('div');
    header.className = 'guidelines-day-header';

    const summary = dayData.day_summary;
    const statusIcon = document.createElement('span');
    statusIcon.className = `guidelines-day-status-icon ${summary.within_limits ? 'valid' : 'invalid'}`;
    statusIcon.textContent = summary.within_limits ? '✓' : '✕';

    const dateLabel = document.createElement('strong');
    dateLabel.className = 'guidelines-day-date-label';
    dateLabel.textContent = formatDate(date);

    const avgEnergy = document.createElement('span');
    avgEnergy.className = 'guidelines-day-avg-energy';
    avgEnergy.textContent = `Vsota: ${summary.total_energy} kcal (${summary.min_limit}-${summary.max_limit})`;

    header.appendChild(statusIcon);
    header.appendChild(dateLabel);
    header.appendChild(avgEnergy);

    // Menus list (expandable)
    const menusContainer = document.createElement('div');
    menusContainer.className = 'guidelines-day-menus-container';

    if (dayData.menus && dayData.menus.length > 0) {
      dayData.menus.forEach(menu => {
        const menuItem = createMenuCard(menu);
        menusContainer.appendChild(menuItem);
      });
    }

    card.appendChild(header);
    card.appendChild(menusContainer);

    return card;
  }

  /**
   * Create individual menu card
   */
  function createMenuCard(menu) {
    const item = document.createElement('div');
    // Determine status class: valid, below-minimum, or above-maximum
    let statusClass = 'valid';
    if (!menu.is_valid) {
      statusClass = menu.warning === 'below_minimum' ? 'below-minimum' : 'above-maximum';
    }
    item.className = `guidelines-menu-item ${statusClass}`;

    const row1 = document.createElement('div');
    row1.className = 'guidelines-menu-item-row1';

    const mealInfo = document.createElement('div');
    mealInfo.className = 'guidelines-menu-meal-info';
    mealInfo.innerHTML = `<strong>${menu.meal_period}</strong> - ${menu.cantina_name}`;

    const energyValue = document.createElement('span');
    energyValue.className = `guidelines-menu-energy-value ${statusClass}`;
    energyValue.textContent = `${Math.round(menu.energy_kcal)} kcal`;

    row1.appendChild(mealInfo);
    row1.appendChild(energyValue);

    const row2 = document.createElement('div');
    row2.className = 'guidelines-menu-item-row2';
    row2.innerHTML = `Smernice: ${menu.min_limit}-${menu.max_limit} kcal`;

    if (!menu.is_valid) {
      const warning = document.createElement('div');
      warning.className = `guidelines-menu-warning ${statusClass}`;
      warning.textContent = menu.warning === 'below_minimum'
        ? '⚠ Pod priporočeno vrednostjo'
        : '⚠ Nad priporočeno vrednostjo';
      row2.appendChild(warning);
    }

    item.appendChild(row1);
    item.appendChild(row2);

    return item;
  }

  /**
   * Format date to human-readable Slovenian format
   */
  function formatDate(dateStr) {
    const date = new Date(dateStr + 'T00:00:00');
    const days = ['Nedelja', 'Ponedeljek', 'Torek', 'Sreda', 'Četrtek', 'Petek', 'Sobota'];
    const dayName = days[date.getDay()];
    const day = date.getDate();
    const month = date.getMonth() + 1;
    return `${dayName}, ${day}.${month}.`;
  }

  /**
   * Render warnings list sorted by severity
   */
  function renderWarningsList(warnings) {
    const listContainer = document.getElementById('guidelinesWarningsList');
    if (!listContainer) return;

    // Clear existing content
    listContainer.innerHTML = '';

    if (!warnings || warnings.length === 0) {
      listContainer.innerHTML = '<p style="text-align: center; color: #6b7280;">Ni opozoril.</p>';
      return;
    }

    // Sort warnings by severity (high → medium → low)
    const sortedWarnings = sortWarningsBySeverity(warnings);

    // Render each warning card
    sortedWarnings.forEach(warning => {
      const card = createWarningCard(warning);
      listContainer.appendChild(card);
    });
  }

  /**
   * Sort warnings by severity
   * Priority: frequency violations > energy violations
   * Within frequency: lower compliance % = higher severity
   */
  function sortWarningsBySeverity(warnings) {
    return warnings.slice().sort((a, b) => {
      const aSeverity = calculateSeverity(a);
      const bSeverity = calculateSeverity(b);
      return bSeverity - aSeverity; // Higher severity first
    });
  }

  /**
   * Calculate severity score (0-100, higher = more severe)
   */
  function calculateSeverity(warning) {
    if (warning.type === 'energy_summary') {
      return 50; // Medium priority
    }

    if (warning.type === 'energy_min' || warning.type === 'energy_max') {
      const deviation = Math.abs(warning.actual - warning.limit);
      const percentDeviation = (deviation / warning.limit) * 100;
      return Math.min(percentDeviation, 100);
    }

    if (warning.type === 'frequency_min' || warning.type === 'frequency_max') {
      const compliance = warning.limit > 0 ? (warning.actual / warning.limit) * 100 : 100;
      return 100 - compliance; // Lower compliance = higher severity
    }

    if (warning.type === 'frequency_percent') {
      const compliance = warning.actual_percent || 0;
      const required = warning.required_percent || 100;
      return 100 - ((compliance / required) * 100);
    }

    return 50; // Default medium severity
  }

  /**
   * Get severity level (high/medium/low)
   */
  function getSeverityLevel(warning) {
    const score = calculateSeverity(warning);

    if (score >= 50) return 'high';
    if (score >= 20) return 'medium';
    return 'low';
  }

  /**
   * Create warning card element
   */
  function createWarningCard(warning) {
    const card = document.createElement('div');
    const severity = getSeverityLevel(warning);
    card.className = `guideline-warning-card severity-${severity}`;

    // Badge with ratio
    const badge = document.createElement('div');
    badge.className = 'guideline-warning-badge';

    if (warning.actual !== undefined && warning.limit !== undefined) {
      badge.textContent = `${warning.actual}/${warning.limit}`;
    } else if (warning.actual_percent !== undefined && warning.required_percent !== undefined) {
      badge.textContent = `${Math.round(warning.actual_percent)}%`;
    } else {
      badge.textContent = '!';
    }

    // Content
    const content = document.createElement('div');
    content.className = 'guideline-warning-content';

    const message = document.createElement('p');
    message.className = 'guideline-warning-message';
    message.textContent = warning.message || 'Opozorilo';

    const typeLabel = document.createElement('span');
    typeLabel.className = 'guideline-warning-type';
    typeLabel.textContent = getWarningTypeLabel(warning.type, severity);

    content.appendChild(message);
    content.appendChild(typeLabel);

    card.appendChild(badge);
    card.appendChild(content);

    return card;
  }

  /**
   * Get human-readable type label
   */
  function getWarningTypeLabel(_type, severity) {
    const labels = {
      'high': 'Kritično',
      'medium': 'Opozorilo',
      'low': 'Priporočilo'
    };
    return labels[severity] || 'Opozorilo';
  }

  /**
   * Display validation results in modal
   */
  function displayResults(data) {
    if (!data.success) {
      showError(data.message || 'Prišlo je do napake pri preverjanju smernic.');
      return;
    }

    if (data.is_incomplete) {
      showIncomplete(data.warnings[0]?.message);
      return;
    }

    if (data.is_valid) {
      showSuccess();
      return;
    }

    showWarnings(data);
  }

  // Event listeners for close actions
  closeButtons.forEach(btn => {
    btn.addEventListener('click', closeModal);
  });

  backdrop.addEventListener('click', closeModal);

  // ESC key to close
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && modal.getAttribute('aria-hidden') === 'false') {
      closeModal();
    }
  });

  // Export functions to global scope
  window.GuidelinesModal = {
    open: openModal,
    close: closeModal,
    showLoading: showLoading,
    displayResults: displayResults,
    showError: showError
  };

})();
