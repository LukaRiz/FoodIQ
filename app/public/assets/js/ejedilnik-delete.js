/**
 * eJedilnik Delete Mode Module
 * Handles bulk deletion of menus from the calendar.
 */
(function() {
  'use strict';

  const state = {
    active: false,
    selectedMenus: [],
    selectionType: null
  };

  let toolbar = null;
  let statusEl = null;
  let confirmBtn = null;
  let countBadge = null;
  let toastEl = null;

  function init() {
    createToolbar();
    createCountBadge();
    createToast();

    document.addEventListener('click', handleGlobalClick);
    document.addEventListener('keydown', handleKeydown);
  }

  function createToolbar() {
    toolbar = document.createElement('div');
    toolbar.className = 'copy-toolbar delete-toolbar';
    toolbar.id = 'deleteToolbar';
    toolbar.innerHTML = `
      <div class="copy-toolbar-left">
        <div class="copy-toolbar-icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M3 6h18"></path>
            <path d="M8 6V4h8v2"></path>
            <path d="M19 6l-1 14H6L5 6"></path>
            <path d="M10 11v6M14 11v6"></path>
          </svg>
        </div>
        <span class="copy-toolbar-title">Brisanje jedilnikov</span>
        <span class="copy-toolbar-status" id="deleteStatus">Izberi jedilnike za brisanje</span>
      </div>
      <div class="copy-toolbar-right">
        <button class="copy-btn-paste delete-btn-confirm" id="deleteConfirmBtn" disabled>
          <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M5 13l4 4L19 7" stroke-linecap="round" stroke-linejoin="round"></path>
          </svg>
          Potrdi brisanje
        </button>
        <button class="copy-btn-cancel" id="deleteCancelBtn">Prekliči</button>
      </div>
    `;
    document.body.prepend(toolbar);

    statusEl = document.getElementById('deleteStatus');
    confirmBtn = document.getElementById('deleteConfirmBtn');
    document.getElementById('deleteCancelBtn')?.addEventListener('click', exitDeleteMode);
  }

  function createCountBadge() {
    countBadge = document.createElement('div');
    countBadge.className = 'copy-count-badge delete-count-badge';
    countBadge.id = 'deleteCountBadge';
    countBadge.innerHTML = `
      <span>Za brisanje:</span>
      <span class="count" id="deleteCount">0</span>
      <span>jedilnikov</span>
    `;
    document.body.appendChild(countBadge);
  }

  function createToast() {
    toastEl = document.createElement('div');
    toastEl.className = 'copy-toast';
    toastEl.id = 'deleteToast';
    document.body.appendChild(toastEl);
  }

  function handleGlobalClick(e) {
    if (e.target.closest('.btn-delete-mode')) {
      e.preventDefault();
      e.stopPropagation();

      if (state.active) {
        exitDeleteMode();
      } else {
        if (window.EjedilnikCopyMode?.getState?.().active) {
          window.EjedilnikCopyMode.exit();
        }
        enterDeleteMode();
      }
      document.querySelectorAll('.slot-dropdown.open').forEach(el => el.classList.remove('open'));
      return;
    }

    if (!state.active) return;
    if (e.target.closest('.delete-toolbar')) return;

    const isSelectableClick = e.target.closest('.menu-bookmark, .month-marker, .meal-slot, .meal-slot-small, .meal-type-label, .day-header, .day-header-small');
    if (!isSelectableClick) return;

    e.preventDefault();
    e.stopImmediatePropagation();
    handleSelectionClick(e);
  }

  function handleKeydown(e) {
    if (!state.active) return;

    if (e.key === 'Escape') {
      e.preventDefault();
      exitDeleteMode();
      return;
    }

    if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
      e.preventDefault();
      confirmDeleteSelection();
    }
  }

  function enterDeleteMode() {
    state.active = true;
    state.selectedMenus = [];
    state.selectionType = null;

    toolbar.classList.add('active');
    document.body.classList.add('copy-mode-active', 'copy-mode-selecting', 'delete-mode-active');

    addCheckboxesToMenus();
    updateStatus();
    updateCountBadge();
    updateConfirmButton();
  }

  function exitDeleteMode() {
    state.active = false;
    state.selectedMenus = [];
    state.selectionType = null;

    toolbar.classList.remove('active');
    document.body.classList.remove('copy-mode-active', 'copy-mode-selecting', 'delete-mode-active');

    clearAllSelections();
    removeCheckboxes();
    countBadge.classList.remove('visible');
    confirmBtn.classList.remove('visible');
    confirmBtn.disabled = true;
  }

  function addCheckboxesToMenus() {
    const checkboxSVG = '<svg viewBox="0 0 24 24" fill="none"><polyline points="20 6 9 17 4 12" stroke="currentColor"/></svg>';

    document.querySelectorAll('.menu-bookmark, .month-marker').forEach(el => {
      if (!el.querySelector('.copy-checkbox')) {
        const checkbox = document.createElement('div');
        checkbox.className = 'copy-checkbox';
        checkbox.innerHTML = checkboxSVG;
        el.appendChild(checkbox);
      }
    });
  }

  function removeCheckboxes() {
    document.querySelectorAll('.copy-checkbox').forEach(el => el.remove());
  }

  function handleSelectionClick(e) {
    const menuBookmark = e.target.closest('.menu-bookmark');
    const monthMarker = e.target.closest('.month-marker');
    const mealTypeLabel = e.target.closest('.meal-type-label');
    const mealSlot = e.target.closest('.meal-slot, .meal-slot-small');
    const dayHeader = e.target.closest('.day-header, .day-header-small');
    const calendarDay = e.target.closest('.calendar-day');

    if (menuBookmark || monthMarker) {
      toggleMenuSelection(menuBookmark || monthMarker);
    } else if (mealTypeLabel && mealSlot) {
      selectEntireSlot(mealSlot);
    } else if (dayHeader && calendarDay) {
      selectEntireDay(calendarDay);
    } else if (mealSlot && mealSlot.querySelectorAll('.menu-bookmark, .month-marker').length > 0) {
      selectEntireSlot(mealSlot);
    }

    updateStatus();
    updateCountBadge();
    updateConfirmButton();
  }

  function toggleMenuSelection(element) {
    const isSelected = element.classList.contains('copy-selected-menu');
    const menuData = extractMenuData(element);

    if (!menuData) return;

    if (!isSelected && state.selectionType && state.selectionType !== 'menu') {
      clearAllSelections();
    }

    if (isSelected) {
      element.classList.remove('copy-selected-menu');
      removeSelectedMenu(menuData);
    } else {
      element.classList.add('copy-selected-menu');
      addSelectedMenu(menuData);
    }

    state.selectionType = 'menu';
  }

  function selectEntireSlot(slotElement) {
    const menus = slotElement.querySelectorAll('.menu-bookmark, .month-marker');
    if (menus.length === 0) return;

    const isSelected = slotElement.classList.contains('copy-selected-slot');
    if (!isSelected && state.selectionType && state.selectionType !== 'slot') {
      clearAllSelections();
    }

    if (isSelected) {
      slotElement.classList.remove('copy-selected-slot');
      menus.forEach(menu => {
        menu.classList.remove('copy-selected-menu');
        const menuData = extractMenuData(menu);
        if (menuData) removeSelectedMenu(menuData);
      });
    } else {
      slotElement.classList.add('copy-selected-slot');
      menus.forEach(menu => {
        menu.classList.add('copy-selected-menu');
        const menuData = extractMenuData(menu);
        if (menuData) addSelectedMenu(menuData);
      });
    }

    state.selectionType = 'slot';
  }

  function selectEntireDay(dayElement) {
    const menus = dayElement.querySelectorAll('.menu-bookmark, .month-marker');
    const slots = dayElement.querySelectorAll('.meal-slot, .meal-slot-small');

    if (menus.length === 0) {
      showToast('Ta dan nima jedilnikov za brisanje', 'warning');
      return;
    }

    const isSelected = dayElement.classList.contains('copy-selected-day');
    if (!isSelected && state.selectionType && state.selectionType !== 'day') {
      clearAllSelections();
    }

    if (isSelected) {
      dayElement.classList.remove('copy-selected-day');
      slots.forEach(slot => slot.classList.remove('copy-selected-slot'));
      menus.forEach(menu => {
        menu.classList.remove('copy-selected-menu');
        const menuData = extractMenuData(menu);
        if (menuData) removeSelectedMenu(menuData);
      });
    } else {
      dayElement.classList.add('copy-selected-day');
      slots.forEach(slot => {
        if (slot.querySelectorAll('.menu-bookmark, .month-marker').length > 0) {
          slot.classList.add('copy-selected-slot');
        }
      });
      menus.forEach(menu => {
        menu.classList.add('copy-selected-menu');
        const menuData = extractMenuData(menu);
        if (menuData) addSelectedMenu(menuData);
      });
    }

    state.selectionType = 'day';
  }

  function extractMenuData(element) {
    const dayElement = element.closest('[data-date]');
    const slotElement = element.closest('[data-meal-type]');

    if (!dayElement || !slotElement) return null;

    const date = dayElement.getAttribute('data-date');
    const mealType = slotElement.getAttribute('data-meal-type');
    let menuData = {};

    try {
      const dataAll = element.getAttribute('data-all');
      if (dataAll) {
        const parsed = JSON.parse(dataAll);
        menuData = parsed.list && parsed.list.length > 0 ? parsed.list[0] : parsed;
      }
    } catch (error) {
      console.warn('[DeleteMode] Could not parse menu data:', error);
    }

    menuData.date = menuData.date || date;
    menuData.meal = menuData.meal || mealType;

    return {
      date,
      mealType,
      menuData
    };
  }

  function addSelectedMenu(menuData) {
    const menuId = getMenuId(menuData);
    if (!menuId) return;

    if (!state.selectedMenus.some(menu => String(getMenuId(menu)) === String(menuId))) {
      state.selectedMenus.push(menuData);
    }
  }

  function removeSelectedMenu(menuData) {
    const menuId = getMenuId(menuData);
    state.selectedMenus = state.selectedMenus.filter(menu => String(getMenuId(menu)) !== String(menuId));
  }

  function getMenuId(item) {
    const menuData = item?.menuData || {};
    return menuData.id || menuData.menu_id || '';
  }

  function clearAllSelections() {
    document.querySelectorAll('.copy-selected-menu, .copy-selected-slot, .copy-selected-day').forEach(el => {
      el.classList.remove('copy-selected-menu', 'copy-selected-slot', 'copy-selected-day');
    });
    state.selectedMenus = [];
    state.selectionType = null;
  }

  function updateStatus() {
    if (!statusEl) return;

    if (state.selectedMenus.length === 0) {
      statusEl.textContent = 'Klikni na jedilnik, kategorijo ali dan za brisanje';
      return;
    }

    const typeText = state.selectionType === 'slot'
      ? 'jedilnikov v kategoriji'
      : state.selectionType === 'day'
        ? 'jedilnikov v dnevu'
        : 'jedilnikov';

    statusEl.textContent = `Izbrano: ${state.selectedMenus.length} ${typeText}`;
  }

  function updateCountBadge() {
    const countEl = document.getElementById('deleteCount');
    if (countEl) countEl.textContent = state.selectedMenus.length;
    countBadge.classList.toggle('visible', state.selectedMenus.length > 0);
  }

  function updateConfirmButton() {
    const hasSelection = state.selectedMenus.length > 0;
    confirmBtn.disabled = !hasSelection;
    confirmBtn.classList.toggle('visible', hasSelection);
    confirmBtn.innerHTML = `
      <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2">
        <path d="M5 13l4 4L19 7" stroke-linecap="round" stroke-linejoin="round"></path>
      </svg>
      Potrdi brisanje${hasSelection ? ` (${state.selectedMenus.length})` : ''}
    `;
    confirmBtn.onclick = hasSelection ? confirmDeleteSelection : null;
  }

  function confirmDeleteSelection() {
    if (state.selectedMenus.length === 0) {
      showToast('Ni izbranih jedilnikov za brisanje', 'error');
      return;
    }

    const count = state.selectedMenus.length;
    const message = count === 1
      ? 'Ali ste prepričani, da želite izbrisati izbrani meni?'
      : `Ali ste prepričani, da želite izbrisati ${count} izbranih menijev?`;

    if (typeof showWarningModal === 'function') {
      showWarningModal({
        type: 'danger',
        title: 'Potrditev brisanja',
        message,
        confirmText: 'Izbriši',
        cancelText: 'Prekliči',
        onConfirm: executeDelete
      });
      return;
    }

    if (window.confirm(message)) {
      executeDelete();
    }
  }

  async function executeDelete() {
    confirmBtn.disabled = true;
    confirmBtn.innerHTML = `
      <svg class="copy-spinner" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2">
        <circle cx="12" cy="12" r="10" stroke-opacity="0.25"></circle>
        <path d="M12 2a10 10 0 0 1 10 10" stroke-opacity="1"></path>
      </svg>
      Brisanje...
    `;

    let deletedCount = 0;
    let failedCount = 0;

    for (const item of state.selectedMenus) {
      const menuData = item.menuData || {};
      const menuId = menuData.id || menuData.menu_id || '';
      const cantinaId = menuData.cantina || menuData.cantina_id || '';

      if (!menuId || !cantinaId) {
        failedCount++;
        continue;
      }

      try {
        const response = await fetch(window.BASE_URL + 'e-jedilnik', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
          },
          body: new URLSearchParams({
            ajax: 'delete_menu',
            menu_id: menuId,
            date: menuData.date || item.date || '',
            meal_type: menuData.meal || menuData.meal_type || item.mealType || '',
            cantina_id: cantinaId
          })
        });

        const result = await response.json();
        if (result.success) {
          deletedCount++;
        } else {
          failedCount++;
        }
      } catch (error) {
        console.error('[DeleteMode] Delete error:', error);
        failedCount++;
      }
    }

    if (deletedCount > 0) {
      const message = failedCount === 0
        ? `Uspešno izbrisanih ${deletedCount} jedilnikov!`
        : `Izbrisanih ${deletedCount} jedilnikov, ${failedCount} ni uspelo.`;
      showToast(message, failedCount === 0 ? 'success' : 'warning');
      setTimeout(() => window.location.reload(), failedCount === 0 ? 1200 : 1600);
      return;
    }

    showToast('Brisanje ni uspelo. Poskusite znova.', 'error');
    confirmBtn.disabled = false;
    updateConfirmButton();
  }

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

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }

  window.EjedilnikDeleteMode = {
    enter: enterDeleteMode,
    exit: exitDeleteMode,
    getState: () => ({ ...state })
  };
})();
