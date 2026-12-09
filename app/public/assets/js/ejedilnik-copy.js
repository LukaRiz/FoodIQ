/**
 * eJedilnik Copy Mode Module
 * Handles copying menus across dates in the calendar
 */
(function() {
  'use strict';

  // Session storage key for persisting state across navigation
  const STORAGE_KEY = 'ejedilnik_copy_state';

  // State management
  const state = {
    active: false,
    phase: 'idle', // 'idle' | 'selecting' | 'pasting'
    selectedMenus: [], // Array of { date, mealType, menuData }
    selectionType: null, // 'menu' | 'slot' | 'day'
    pasteTargets: [], // Array of { date, mealType }
    viewType: 'week' // 'week' | 'month'
  };

  // DOM Elements (will be initialized on load)
  let toolbar = null;
  let statusEl = null;
  let pasteBtn = null;
  let countBadge = null;
  let toastEl = null;

  // Meal types in order
  const MEAL_TYPES = ['malica', 'kosilo', 'popoldanska_malica'];

  /**
   * Initialize the copy mode module
   */
  function init() {
    // Detect view type
    state.viewType = document.querySelector('.month-view') ? 'month' : 'week';

    // Create UI elements
    createToolbar();
    createCountBadge();
    createToast();

    // Attach event listeners
    attachEventListeners();

    // Check for persisted state (for navigation support)
    restoreStateFromStorage();
  }

  /**
   * Save state to session storage for navigation persistence
   */
  function saveStateToStorage() {
    const saveData = {
      active: state.active,
      phase: state.phase,
      selectedMenus: state.selectedMenus.map(m => ({
        date: m.date,
        mealType: m.mealType,
        menuData: m.menuData
      })),
      selectionType: state.selectionType
    };
    sessionStorage.setItem(STORAGE_KEY, JSON.stringify(saveData));
  }

  /**
   * Restore state from session storage
   */
  function restoreStateFromStorage() {
    try {
      const saved = sessionStorage.getItem(STORAGE_KEY);
      if (!saved) return;

      const data = JSON.parse(saved);

      if (data.active && data.selectedMenus && data.selectedMenus.length > 0) {
        // Restore state
        state.active = true;
        state.phase = 'pasting'; // Go straight to pasting phase after navigation
        state.selectedMenus = data.selectedMenus;
        state.selectionType = data.selectionType;

        // Activate UI
        toolbar.classList.add('active');
        document.body.classList.add('copy-mode-active', 'copy-mode-pasting');

        // Highlight paste targets
        highlightValidPasteTargets();

        updateStatus();
        updateCountBadge();
        updatePasteButton();

        showToast(`${state.selectedMenus.length} jedilnikov pripravljenih za lepljenje`, 'info');
      }
    } catch (e) {
      console.warn('[CopyMode] Could not restore state:', e);
      sessionStorage.removeItem(STORAGE_KEY);
    }
  }

  /**
   * Clear persisted state
   */
  function clearStoredState() {
    sessionStorage.removeItem(STORAGE_KEY);
  }

  /**
   * Create the copy toolbar
   */
  function createToolbar() {
    toolbar = document.createElement('div');
    toolbar.className = 'copy-toolbar';
    toolbar.id = 'copyToolbar';
    toolbar.innerHTML = `
      <div class="copy-toolbar-left">
        <div class="copy-toolbar-icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
            <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
          </svg>
        </div>
        <span class="copy-toolbar-title">Kopiranje jedilnikov</span>
        <span class="copy-toolbar-status" id="copyStatus">Izberi jedilnike za kopiranje</span>
      </div>
      <div class="copy-toolbar-right">
        <button class="copy-btn-paste" id="copyPasteBtn" disabled>
          <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
            <polyline points="7 10 12 15 17 10"></polyline>
            <line x1="12" y1="15" x2="12" y2="3"></line>
          </svg>
          Prilepi
        </button>
        <button class="copy-btn-cancel" id="copyCancelBtn">Prekliči</button>
      </div>
    `;
    document.body.prepend(toolbar);

    statusEl = document.getElementById('copyStatus');
    pasteBtn = document.getElementById('copyPasteBtn');

    // Attach toolbar button events
    document.getElementById('copyCancelBtn').addEventListener('click', exitCopyMode);
  }

  /**
   * Create the count badge
   */
  function createCountBadge() {
    countBadge = document.createElement('div');
    countBadge.className = 'copy-count-badge';
    countBadge.id = 'copyCountBadge';
    countBadge.innerHTML = `
      <span>Izbrano:</span>
      <span class="count" id="copyCount">0</span>
      <span>jedilnikov</span>
    `;
    document.body.appendChild(countBadge);
  }

  /**
   * Create the toast notification element
   */
  function createToast() {
    toastEl = document.createElement('div');
    toastEl.className = 'copy-toast';
    toastEl.id = 'copyToast';
    document.body.appendChild(toastEl);
  }

  /**
   * Show toast notification
   */
  function showToast(message, type = 'info') {
    const icons = {
      success: '<svg viewBox="0 0 24 24" fill="none"><path d="M20 6L9 17l-5-5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>',
      error: '<svg viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="2"/><path d="M15 9l-6 6M9 9l6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>',
      info: '<svg viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="2"/><path d="M12 16v-4M12 8h.01" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>',
      warning: '<svg viewBox="0 0 24 24" fill="none"><path d="M12 9v4M12 17h.01" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z" stroke="currentColor" stroke-width="2"/></svg>'
    };

    toastEl.className = 'copy-toast ' + type;
    toastEl.innerHTML = (icons[type] || icons.info) + '<span>' + message + '</span>';
    toastEl.classList.add('visible');

    setTimeout(() => {
      toastEl.classList.remove('visible');
    }, 3500);
  }

  /**
   * Attach all event listeners
   */
  function attachEventListeners() {
    // Listen for the copy mode trigger button
    document.addEventListener('click', handleGlobalClick);

    // Keyboard shortcuts
    document.addEventListener('keydown', handleKeydown);

    // Intercept navigation when in copy mode to save state
    interceptNavigation();
  }

  /**
   * Intercept navigation to save state
   */
  function interceptNavigation() {
    // Override navigation buttons
    const prevBtn = document.getElementById('prevPeriod');
    const nextBtn = document.getElementById('nextPeriod');

    if (prevBtn) {
      prevBtn.addEventListener('click', (e) => {
        if (state.active && state.selectedMenus.length > 0) {
          saveStateToStorage();
        }
      }, true);
    }

    if (nextBtn) {
      nextBtn.addEventListener('click', (e) => {
        if (state.active && state.selectedMenus.length > 0) {
          saveStateToStorage();
        }
      }, true);
    }

    // Also intercept view toggle buttons
    document.querySelectorAll('.view-btn').forEach(btn => {
      btn.addEventListener('click', (e) => {
        if (state.active && state.selectedMenus.length > 0) {
          saveStateToStorage();
        }
      }, true);
    });
  }

  /**
   * Handle global clicks
   */
  function handleGlobalClick(e) {
    // Check if clicking the copy mode button
    if (e.target.closest('.btn-copy-mode')) {
      e.preventDefault();
      e.stopPropagation();

      // Exit delete mode if active
      if (document.body.classList.contains('delete-mode-active')) {
        document.querySelector('.btn-delete-mode')?.click();
      }

      if (state.active) {
        exitCopyMode();
      } else {
        enterCopyMode();
      }
      return;
    }

    // If not in copy mode, ignore
    if (!state.active) return;

    // Don't interfere with toolbar clicks
    if (e.target.closest('.copy-toolbar')) return;

    if (state.phase === 'selecting') {
      const isMenuClick = e.target.closest('.menu-bookmark, .month-marker, .meal-slot, .meal-slot-small, .meal-type-label, .day-header, .day-header-small');
      if (isMenuClick) {
        e.preventDefault();
        e.stopImmediatePropagation();
      }
      handleSelectionClick(e);
    } else if (state.phase === 'pasting') {
      const isMenuItemClick = e.target.closest('.menu-bookmark, .month-marker');
      if (isMenuItemClick) {
        e.preventDefault();
        e.stopImmediatePropagation();
      }
      handlePasteClick(e);
    }
  }

  /**
   * Handle keyboard shortcuts
   */
  function handleKeydown(e) {
    if (!state.active) return;

    if (e.key === 'Escape') {
      e.preventDefault();
      if (state.phase === 'pasting') {
        // Go back to selecting phase
        clearPasteTargets();
        state.phase = 'selecting';
        updateBodyClasses();
        updateStatus();
        addCheckboxesToMenus();
        updatePasteButton();
      } else {
        exitCopyMode();
      }
    }

    // Ctrl/Cmd + Enter to confirm paste
    if ((e.ctrlKey || e.metaKey) && e.key === 'Enter' && state.phase === 'pasting') {
      e.preventDefault();
      executePaste();
    }
  }

  /**
   * Enter copy mode
   */
  function enterCopyMode() {
    state.active = true;
    state.phase = 'selecting';
    state.selectedMenus = [];
    state.pasteTargets = [];
    state.selectionType = null;

    toolbar.classList.add('active');
    document.body.classList.add('copy-mode-active', 'copy-mode-selecting');

    // Add checkboxes to all menu items
    addCheckboxesToMenus();

    updateStatus();
    updateCountBadge();
    updatePasteButton();
  }

  /**
   * Exit copy mode
   */
  function exitCopyMode() {
    state.active = false;
    state.phase = 'idle';
    state.selectedMenus = [];
    state.pasteTargets = [];
    state.selectionType = null;

    toolbar.classList.remove('active');
    document.body.classList.remove('copy-mode-active', 'copy-mode-selecting', 'copy-mode-pasting');

    // Remove all selection classes and checkboxes
    clearAllSelections();
    removeCheckboxes();
    clearPasteTargets();
    clearStoredState();

    countBadge.classList.remove('visible');
    pasteBtn.classList.remove('visible');
    pasteBtn.onclick = null;
    pasteBtn.disabled = false;
  }

  /**
   * Add checkboxes to menu items
   */
  function addCheckboxesToMenus() {
    const checkboxSVG = '<svg viewBox="0 0 24 24" fill="none"><polyline points="20 6 9 17 4 12" stroke="currentColor"/></svg>';

    // Add to menu bookmarks (week view)
    document.querySelectorAll('.menu-bookmark').forEach(el => {
      if (!el.querySelector('.copy-checkbox')) {
        const checkbox = document.createElement('div');
        checkbox.className = 'copy-checkbox';
        checkbox.innerHTML = checkboxSVG;
        el.appendChild(checkbox);
      }
    });

    // Add to month markers (month view)
    document.querySelectorAll('.month-marker').forEach(el => {
      if (!el.querySelector('.copy-checkbox')) {
        const checkbox = document.createElement('div');
        checkbox.className = 'copy-checkbox';
        checkbox.innerHTML = checkboxSVG;
        el.appendChild(checkbox);
      }
    });
  }

  /**
   * Remove checkboxes
   */
  function removeCheckboxes() {
    document.querySelectorAll('.copy-checkbox').forEach(el => el.remove());
  }

  /**
   * Handle click during selection phase
   */
  function handleSelectionClick(e) {
    // Check what was clicked (order matters for priority)
    const menuBookmark = e.target.closest('.menu-bookmark');
    const monthMarker = e.target.closest('.month-marker');
    const mealTypeLabel = e.target.closest('.meal-type-label');
    const mealSlot = e.target.closest('.meal-slot, .meal-slot-small');
    const dayHeader = e.target.closest('.day-header, .day-header-small');
    const calendarDay = e.target.closest('.calendar-day');

    // Priority 1: Individual menu item
    if (menuBookmark || monthMarker) {
      e.preventDefault();
      e.stopPropagation();
      toggleMenuSelection(menuBookmark || monthMarker);
      updateCountBadge();
      updatePasteButton();
      return;
    }

    // Priority 2: Meal type label (select entire slot)
    if (mealTypeLabel && mealSlot) {
      e.preventDefault();
      e.stopPropagation();
      selectEntireSlot(mealSlot);
      updateCountBadge();
      updatePasteButton();
      return;
    }

    // Priority 3: Day header (select entire day)
    if (dayHeader && calendarDay) {
      e.preventDefault();
      e.stopPropagation();
      selectEntireDay(calendarDay);
      updateCountBadge();
      updatePasteButton();
      return;
    }

    // Priority 4: Empty slot area with existing menus (select all menus in slot)
    if (mealSlot) {
      const menus = mealSlot.querySelectorAll('.menu-bookmark, .month-marker');
      if (menus.length > 0) {
        e.preventDefault();
        e.stopPropagation();
        selectEntireSlot(mealSlot);
        updateCountBadge();
        updatePasteButton();
        return;
      }
    }
  }

  /**
   * Toggle selection of a single menu item
   */
  function toggleMenuSelection(element) {
    const isSelected = element.classList.contains('copy-selected-menu');

    // Clear other selection types if switching
    if (!isSelected && state.selectionType && state.selectionType !== 'menu') {
      clearAllSelections();
    }

    if (isSelected) {
      // Deselect
      element.classList.remove('copy-selected-menu');
      const menuData = extractMenuData(element);
      if (menuData) {
        state.selectedMenus = state.selectedMenus.filter(m =>
          !(m.date === menuData.date && m.mealType === menuData.mealType &&
            JSON.stringify(m.menuData) === JSON.stringify(menuData.menuData))
        );
      }
    } else {
      // Select
      element.classList.add('copy-selected-menu');
      const menuData = extractMenuData(element);
      if (menuData) {
        state.selectedMenus.push(menuData);
      }
    }

    state.selectionType = 'menu';
  }

  /**
   * Select all menus in a slot
   */
  function selectEntireSlot(slotElement) {
    const menus = slotElement.querySelectorAll('.menu-bookmark, .month-marker');

    if (menus.length === 0) return;

    // Check if slot is already selected
    const isSlotSelected = slotElement.classList.contains('copy-selected-slot');

    // Clear other selection types if switching
    if (!isSlotSelected && state.selectionType && state.selectionType !== 'slot') {
      clearAllSelections();
    }

    if (isSlotSelected) {
      // Deselect slot
      slotElement.classList.remove('copy-selected-slot');
      menus.forEach(menu => {
        menu.classList.remove('copy-selected-menu');
        const menuData = extractMenuData(menu);
        if (menuData) {
          state.selectedMenus = state.selectedMenus.filter(m =>
            !(m.date === menuData.date && m.mealType === menuData.mealType)
          );
        }
      });
    } else {
      // Select slot
      slotElement.classList.add('copy-selected-slot');
      menus.forEach(menu => {
        if (!menu.classList.contains('copy-selected-menu')) {
          menu.classList.add('copy-selected-menu');
          const menuData = extractMenuData(menu);
          if (menuData) {
            state.selectedMenus.push(menuData);
          }
        }
      });
    }

    state.selectionType = 'slot';
  }

  /**
   * Select all menus in a day
   */
  function selectEntireDay(dayElement) {
    const menus = dayElement.querySelectorAll('.menu-bookmark, .month-marker');
    const slots = dayElement.querySelectorAll('.meal-slot, .meal-slot-small');

    if (menus.length === 0) {
      showToast('Ta dan nima jedilnikov za kopiranje', 'warning');
      return;
    }

    // Check if day is already selected
    const isDaySelected = dayElement.classList.contains('copy-selected-day');

    // Clear other selection types if switching
    if (!isDaySelected && state.selectionType && state.selectionType !== 'day') {
      clearAllSelections();
    }

    if (isDaySelected) {
      // Deselect day
      dayElement.classList.remove('copy-selected-day');
      slots.forEach(slot => slot.classList.remove('copy-selected-slot'));
      menus.forEach(menu => {
        menu.classList.remove('copy-selected-menu');
      });

      const date = dayElement.getAttribute('data-date');
      state.selectedMenus = state.selectedMenus.filter(m => m.date !== date);
    } else {
      // Select day
      dayElement.classList.add('copy-selected-day');
      slots.forEach(slot => {
        if (slot.querySelectorAll('.menu-bookmark, .month-marker').length > 0) {
          slot.classList.add('copy-selected-slot');
        }
      });
      menus.forEach(menu => {
        if (!menu.classList.contains('copy-selected-menu')) {
          menu.classList.add('copy-selected-menu');
          const menuData = extractMenuData(menu);
          if (menuData) {
            state.selectedMenus.push(menuData);
          }
        }
      });
    }

    state.selectionType = 'day';
  }

  /**
   * Extract menu data from element
   */
  function extractMenuData(element) {
    const dayElement = element.closest('[data-date]');
    const slotElement = element.closest('[data-meal-type]');

    if (!dayElement || !slotElement) return null;

    const date = dayElement.getAttribute('data-date');
    const mealType = slotElement.getAttribute('data-meal-type');

    // Try to get the full menu data from data-all attribute
    let menuData = null;
    try {
      const dataAll = element.getAttribute('data-all');
      if (dataAll) {
        const parsed = JSON.parse(dataAll);
        if (parsed.list && parsed.list.length > 0) {
          menuData = parsed.list[0];
        } else {
          menuData = parsed;
        }
      }
    } catch (e) {
      console.warn('[CopyMode] Could not parse menu data:', e);
    }

    // Ensure we have the basic data even if parse failed
    if (!menuData) {
      menuData = {};
    }

    // Always include date and meal type
    menuData.date = date;
    menuData.meal = mealType;

    return {
      date: date,
      mealType: mealType,
      menuData: menuData
    };
  }

  /**
   * Update count badge
   */
  function updateCountBadge() {
    const count = state.selectedMenus.length;
    const countEl = document.getElementById('copyCount');
    if (countEl) {
      countEl.textContent = count;
    }
    countBadge.classList.toggle('visible', count > 0);
  }

  /**
   * Update paste button state
   */
  function updatePasteButton() {
    const hasSelection = state.selectedMenus.length > 0;
    pasteBtn.disabled = !hasSelection;

    if (hasSelection && state.phase === 'selecting') {
      pasteBtn.classList.add('visible');

      let typeLabel = '';
      if (state.selectionType === 'menu') {
        typeLabel = state.selectedMenus.length === 1 ? 'jedilnik' : 'jedilnikov';
      } else if (state.selectionType === 'slot') {
        typeLabel = 'kategorija';
      } else if (state.selectionType === 'day') {
        typeLabel = 'dan';
      }

      pasteBtn.innerHTML = `
        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
          <polyline points="7 10 12 15 17 10"></polyline>
          <line x1="12" y1="15" x2="12" y2="3"></line>
        </svg>
        Izberi cilj (${state.selectedMenus.length} ${typeLabel})
      `;
      pasteBtn.onclick = () => enterPastingPhase();
    } else if (state.phase === 'pasting') {
      pasteBtn.classList.add('visible');
      const targetCount = state.pasteTargets.length;
      pasteBtn.innerHTML = `
        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M5 13l4 4L19 7" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        Potrdi kopiranje${targetCount > 0 ? ` (${targetCount})` : ''}
      `;
      pasteBtn.disabled = targetCount === 0;
      if (targetCount > 0) {
        pasteBtn.onclick = executePaste;
      } else {
        pasteBtn.onclick = () => {
          showToast('Izberi vsaj en cilj za lepljenje', 'error');
        };
      }
    } else {
      pasteBtn.classList.remove('visible');
    }
  }

  /**
   * Enter pasting phase
   */
  function enterPastingPhase() {
    state.phase = 'pasting';
    state.pasteTargets = [];

    // Remove checkboxes
    removeCheckboxes();

    updateBodyClasses();
    updateStatus();

    setTimeout(() => {
      highlightValidPasteTargets();
      const targetCount = document.querySelectorAll('.paste-target-slot, .paste-target-day').length;
      updatePasteButton();
    }, 10);
  }

  /**
   * Update body classes based on phase
   */
  function updateBodyClasses() {
    document.body.classList.remove('copy-mode-selecting', 'copy-mode-pasting');
    if (state.phase === 'selecting') {
      document.body.classList.add('copy-mode-selecting');
    } else if (state.phase === 'pasting') {
      document.body.classList.add('copy-mode-pasting');
    }
  }

  /**
   * Update status text
   */
  function updateStatus() {
    if (!statusEl) return;

    if (state.phase === 'selecting') {
      if (state.selectedMenus.length === 0) {
        statusEl.textContent = 'Klikni na jedilnik, kategorijo ali dan za izbiro';
      } else {
        let typeText = '';
        if (state.selectionType === 'menu') typeText = 'jedilnikov';
        else if (state.selectionType === 'slot') typeText = 'jedilnikov v kategoriji';
        else if (state.selectionType === 'day') typeText = 'jedilnikov v dnevu';

        statusEl.textContent = `Izbrano: ${state.selectedMenus.length} ${typeText}`;
      }
    } else if (state.phase === 'pasting') {
      if (state.pasteTargets.length === 0) {
        if (state.selectionType === 'day') {
          statusEl.textContent = 'Klikni na glavo dneva za lepljenje celega dneva';
        } else {
          statusEl.textContent = 'Klikni na prazen prostor za lepljenje';
        }
      } else {
        statusEl.textContent = `Izbrano ${state.pasteTargets.length} ciljev za lepljenje`;
      }
    }
  }

  /**
   * Highlight valid paste targets based on selection
   */
  function highlightValidPasteTargets() {
    // Analyze what was selected
    const selectedMealTypes = new Set(state.selectedMenus.map(m => m.mealType));
    const selectedDates = new Set(state.selectedMenus.map(m => m.date));

    // For day selection, we only allow pasting to entire empty days
    if (state.selectionType === 'day') {
      document.querySelectorAll('.calendar-day, .month-day').forEach(day => {
        const date = day.getAttribute('data-date');
        if (selectedDates.has(date)) {
          day.classList.add('paste-invalid');
          return;
        }

        // Check if all slots for our selected meal types are empty
        let hasConflict = false;
        selectedMealTypes.forEach(mealType => {
          const slot = day.querySelector(`[data-meal-type="${mealType}"]`);
          if (slot && slot.querySelectorAll('.menu-bookmark, .month-marker').length > 0) {
            hasConflict = true;
          }
        });

        if (hasConflict) {
          day.classList.add('paste-occupied');
        } else {
          day.classList.add('paste-target-day');
        }
      });
    } else {
      // For menu or slot selection, highlight matching empty slots
      document.querySelectorAll('.meal-slot, .meal-slot-small').forEach(slot => {
        const dayElement = slot.closest('[data-date]');
        if (!dayElement) return;

        const date = dayElement.getAttribute('data-date');
        const mealType = slot.getAttribute('data-meal-type');

        // Skip source slots
        if (selectedDates.has(date) && selectedMealTypes.has(mealType)) {
          slot.classList.add('paste-invalid');
          return;
        }

        // Only allow same meal type
        if (!selectedMealTypes.has(mealType)) {
          return;
        }

        // Check if slot is empty
        const existingMenus = slot.querySelectorAll('.menu-bookmark, .month-marker');
        if (existingMenus.length > 0) {
          slot.classList.add('paste-occupied');
        } else {
          slot.classList.add('paste-target-slot');
        }
      });
    }
  }

  /**
   * Handle click during pasting phase
   */
  function handlePasteClick(e) {
    const occupiedTarget = e.target.closest('.paste-occupied');
    if (occupiedTarget) {
      e.preventDefault();
      e.stopPropagation();
      showToast('Ta prostor je že zaseden! Najprej ročno izbrišite obstoječe jedilnike.', 'warning');
      return;
    }

    if (state.selectionType === 'day') {
      const dayTarget = e.target.closest('.paste-target-day');
      if (dayTarget) {
        e.preventDefault();
        e.stopPropagation();
        toggleDayPasteTarget(dayTarget);
        updatePasteButton();
        updateStatus();
        return;
      }
    } else {
      const slotTarget = e.target.closest('.paste-target-slot');
      if (slotTarget) {
        e.preventDefault();
        e.stopPropagation();
        toggleSlotPasteTarget(slotTarget);
        updatePasteButton();
        updateStatus();
        return;
      }

      const emptySlot = e.target.closest('.meal-slot.slot-empty, .meal-slot-small.slot-empty');
      if (emptySlot) {
        const dayElement = emptySlot.closest('[data-date]');
        const mealType = emptySlot.getAttribute('data-meal-type');
        if (dayElement && mealType) {
          const date = dayElement.getAttribute('data-date');
          const selectedMealTypes = new Set(state.selectedMenus.map(m => m.mealType));
          const selectedDates = new Set(state.selectedMenus.map(m => m.date));

          if (selectedMealTypes.has(mealType) && !selectedDates.has(date)) {
            emptySlot.classList.add('paste-target-slot');
            e.preventDefault();
            e.stopPropagation();
            toggleSlotPasteTarget(emptySlot);
            updatePasteButton();
            updateStatus();
            return;
          }
        }
      }
    }
  }

  /**
   * Toggle slot as paste target
   */
  function toggleSlotPasteTarget(slotElement) {
    const isSelected = slotElement.classList.contains('paste-selected');
    const dayElement = slotElement.closest('[data-date]');

    if (!dayElement) return;

    const date = dayElement.getAttribute('data-date');
    const mealType = slotElement.getAttribute('data-meal-type');

    if (isSelected) {
      slotElement.classList.remove('paste-selected');
      state.pasteTargets = state.pasteTargets.filter(
        t => !(t.date === date && t.mealType === mealType)
      );
    } else {
      slotElement.classList.add('paste-selected');
      state.pasteTargets.push({
        date: date,
        mealType: mealType
      });
    }
  }

  /**
   * Toggle entire day as paste target
   */
  function toggleDayPasteTarget(dayElement) {
    const isSelected = dayElement.classList.contains('paste-selected');
    const date = dayElement.getAttribute('data-date');
    const selectedMealTypes = new Set(state.selectedMenus.map(m => m.mealType));

    if (isSelected) {
      dayElement.classList.remove('paste-selected');
      state.pasteTargets = state.pasteTargets.filter(t => t.date !== date);
    } else {
      dayElement.classList.add('paste-selected');
      // Add all matching meal type slots as targets
      selectedMealTypes.forEach(mealType => {
        if (!state.pasteTargets.find(t => t.date === date && t.mealType === mealType)) {
          state.pasteTargets.push({
            date: date,
            mealType: mealType
          });
        }
      });
    }
  }

  /**
   * Clear paste targets
   */
  function clearPasteTargets() {
    document.querySelectorAll('.paste-target-slot, .paste-target-day, .paste-selected, .paste-invalid, .paste-occupied').forEach(el => {
      el.classList.remove('paste-target-slot', 'paste-target-day', 'paste-selected', 'paste-invalid', 'paste-occupied');
    });
    state.pasteTargets = [];
  }

  /**
   * Clear all selections
   */
  function clearAllSelections() {
    document.querySelectorAll('.copy-selected-menu, .copy-selected-slot, .copy-selected-day').forEach(el => {
      el.classList.remove('copy-selected-menu', 'copy-selected-slot', 'copy-selected-day');
    });
    state.selectedMenus = [];
    state.selectionType = null;
  }

  /**
   * Execute the paste operation
   */
  async function executePaste() {
    if (state.pasteTargets.length === 0) {
      const validTargets = document.querySelectorAll('.paste-target-slot, .paste-target-day');
      if (validTargets.length > 0) {
        validTargets.forEach(target => {
          if (target.classList.contains('paste-target-day')) {
            if (!target.classList.contains('paste-selected')) {
              toggleDayPasteTarget(target);
            }
          } else if (target.classList.contains('paste-target-slot')) {
            if (!target.classList.contains('paste-selected')) {
              toggleSlotPasteTarget(target);
            }
          }
        });
        updatePasteButton();
        updateStatus();

        if (state.pasteTargets.length > 0) {
        } else {
          showToast('Izberi vsaj en cilj za lepljenje', 'error');
          return;
        }
      } else {
        showToast('Izberi vsaj en cilj za lepljenje', 'error');
        return;
      }
    }

    if (state.selectedMenus.length === 0) {
      showToast('Ni izbranih jedilnikov', 'error');
      return;
    }

    // Prepare the copy data
    const copyData = {
      sources: state.selectedMenus.map(m => ({
        date: m.date,
        mealType: m.mealType,
        menuData: m.menuData
      })),
      targets: state.pasteTargets.map(t => ({
        date: t.date,
        mealType: t.mealType
      })),
      selectionType: state.selectionType
    };

    // Show loading state
    pasteBtn.disabled = true;
    pasteBtn.innerHTML = `
      <svg class="copy-spinner" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2">
        <circle cx="12" cy="12" r="10" stroke-opacity="0.25"></circle>
        <path d="M12 2a10 10 0 0 1 10 10" stroke-opacity="1"></path>
      </svg>
      Kopiranje...
    `;

    try {
      const response = await fetch(window.BASE_URL + 'e-jedilnik', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: new URLSearchParams({
          ajax: 'copy_menus',
          data: JSON.stringify(copyData)
        })
      });

      let result;
      const responseText = await response.text();

      try {
        result = JSON.parse(responseText);
      } catch (parseError) {
        console.error('[CopyMode] Failed to parse response:', responseText);
        throw new Error('Neveljaven odgovor strežnika');
      }

      if (result.success) {
        const copiedCount = result.copied || 0;
        const alreadyExistsCount = result.already_exists || 0;

        let message = '';
        if (copiedCount > 0 && alreadyExistsCount > 0) {
          message = `Uspešno kopirano ${copiedCount} jedilnikov. ${alreadyExistsCount} že obstaja.`;
        } else if (copiedCount > 0) {
          message = `Uspešno kopirano ${copiedCount} jedilnikov!`;
        } else if (alreadyExistsCount > 0) {
          message = `Vsi jedilniki že obstajajo na izbranem mestu.`;
        } else {
          message = `Uspešno obdelano ${state.pasteTargets.length} jedilnikov.`;
        }

        showToast(message, 'success');

        // Clear stored state and exit
        clearStoredState();

        // Reload to show changes
        setTimeout(() => {
          window.location.reload();
        }, 1200);
      } else {
        showToast('Napaka: ' + (result.message || 'Neznana napaka'), 'error');
        pasteBtn.disabled = false;
        updatePasteButton();
      }
    } catch (error) {
      console.error('[CopyMode] Paste error:', error);
      showToast('Napaka pri kopiranju: ' + error.message, 'error');
      pasteBtn.disabled = false;
      updatePasteButton();
    }
  }

  // Initialize when DOM is ready
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }

  // Expose API for external use if needed
  window.EjedilnikCopyMode = {
    enter: enterCopyMode,
    exit: exitCopyMode,
    getState: () => ({ ...state })
  };
})();
