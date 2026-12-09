(function () {
    'use strict';

    const dropdowns = document.querySelectorAll('.page-users .dropdown, .page-cantinas .dropdown');
    if (!dropdowns.length) return;

    function closeDropdowns(except = null) {
        dropdowns.forEach(dropdown => {
            if (dropdown === except) return;
            dropdown.classList.remove('is-open');
            const button = dropdown.querySelector('.btn-action-dropdown');
            if (button) button.setAttribute('aria-expanded', 'false');
        });
    }

    function positionDropdown(dropdown) {
        const button = dropdown.querySelector('.btn-action-dropdown');
        const menu = dropdown.querySelector('.dropdown-content');
        if (!button || !menu) return;

        const rect = button.getBoundingClientRect();
        const viewportPadding = 12;
        const menuWidth = Math.max(menu.offsetWidth || 150, rect.width);
        const menuHeight = menu.offsetHeight || 0;
        const left = Math.min(
            window.innerWidth - menuWidth - viewportPadding,
            Math.max(viewportPadding, rect.right - menuWidth)
        );
        const opensDown = rect.bottom + 6 + menuHeight <= window.innerHeight - viewportPadding;
        const top = opensDown ? rect.bottom + 6 : Math.max(viewportPadding, rect.top - menuHeight - 6);

        menu.style.setProperty('--dropdown-top', `${top}px`);
        menu.style.setProperty('--dropdown-left', `${left}px`);
        menu.style.minWidth = `${menuWidth}px`;
    }

    dropdowns.forEach(dropdown => {
        const button = dropdown.querySelector('.btn-action-dropdown');
        if (!button) return;

        button.setAttribute('aria-haspopup', 'true');
        button.setAttribute('aria-expanded', 'false');

        button.addEventListener('click', event => {
            event.preventDefault();
            event.stopPropagation();

            const willOpen = !dropdown.classList.contains('is-open');
            closeDropdowns(dropdown);

            dropdown.classList.toggle('is-open', willOpen);
            button.setAttribute('aria-expanded', willOpen ? 'true' : 'false');

            if (willOpen) {
                positionDropdown(dropdown);
            }
        });
    });

    document.addEventListener('click', event => {
        if (!event.target.closest('.dropdown')) {
            closeDropdowns();
        }
    });

    window.addEventListener('resize', closeDropdowns);
    window.addEventListener('scroll', closeDropdowns, true);
})();
