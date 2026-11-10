const sidebar = document.querySelector('[data-sidebar]');
const sidebarOverlay = document.querySelector('[data-sidebar-overlay]');
const sidebarOpenButtons = document.querySelectorAll('[data-sidebar-open]');
const sidebarBackground = document.querySelectorAll('[data-sidebar-content], [data-flash]');
const desktopViewport = window.matchMedia('(min-width: 64rem)');
const body = document.body;
let sidebarIsOpen = false;
let sidebarOpener = null;

function sidebarFocusableElements() {
    return Array.from(sidebar?.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])') ?? [])
        .filter((element) => element.getClientRects().length > 0 && !element.closest('[inert]'));
}

function updateSidebarState() {
    if (!sidebar) {
        return;
    }

    const isMobileOpen = sidebarIsOpen && !desktopViewport.matches;
    sidebar.classList.toggle('-translate-x-full', !isMobileOpen);
    sidebarOverlay?.classList.toggle('hidden', !isMobileOpen);
    body.classList.toggle('overflow-hidden', isMobileOpen);
    body.classList.toggle('lg:overflow-auto', isMobileOpen);
    sidebar.inert = !desktopViewport.matches && !isMobileOpen;
    sidebarBackground.forEach((element) => {
        element.inert = isMobileOpen;
    });
    sidebarOpenButtons.forEach((button) => {
        button.setAttribute('aria-expanded', String(desktopViewport.matches || isMobileOpen));
    });

    if (isMobileOpen) {
        sidebar.setAttribute('role', 'dialog');
        sidebar.setAttribute('aria-modal', 'true');
    } else {
        sidebar.removeAttribute('role');
        sidebar.removeAttribute('aria-modal');
    }

    if (sidebar.inert) {
        sidebar.setAttribute('aria-hidden', 'true');
    } else {
        sidebar.removeAttribute('aria-hidden');
    }
}

function openSidebar(event) {
    if (!sidebar || desktopViewport.matches) {
        return;
    }

    sidebarOpener = event.currentTarget;
    sidebarIsOpen = true;
    updateSidebarState();
    (sidebarFocusableElements()[0] ?? sidebar).focus({ preventScroll: true });
}

function closeSidebar() {
    const shouldRestoreFocus = sidebarIsOpen && !desktopViewport.matches;
    sidebarIsOpen = false;
    updateSidebarState();

    if (shouldRestoreFocus) {
        sidebarOpener?.focus({ preventScroll: true });
    }

    sidebarOpener = null;
}

sidebarOpenButtons.forEach((button) => {
    button.addEventListener('click', openSidebar);
});

document.querySelectorAll('[data-sidebar-close]').forEach((button) => {
    button.addEventListener('click', closeSidebar);
});

sidebarOverlay?.addEventListener('click', closeSidebar);

document.addEventListener('keydown', (event) => {
    if (!sidebarIsOpen || desktopViewport.matches) {
        return;
    }

    if (event.key === 'Escape') {
        event.preventDefault();
        closeSidebar();

        return;
    }

    if (event.key === 'Tab') {
        const elements = sidebarFocusableElements();
        const firstElement = elements[0] ?? sidebar;
        const lastElement = elements.at(-1) ?? sidebar;
        const focusIsOutside = !sidebar.contains(document.activeElement);

        if (event.shiftKey && (document.activeElement === firstElement || focusIsOutside)) {
            event.preventDefault();
            lastElement.focus({ preventScroll: true });
        } else if (!event.shiftKey && (document.activeElement === lastElement || focusIsOutside)) {
            event.preventDefault();
            firstElement.focus({ preventScroll: true });
        }
    }
});

function resetSidebarForViewport() {
    const activeElement = document.activeElement;
    const focusWasInside = sidebar?.contains(activeElement);
    const focusWasOnOpener = Array.from(sidebarOpenButtons).includes(activeElement);
    sidebarIsOpen = false;
    sidebarOpener = null;
    updateSidebarState();

    if (!desktopViewport.matches && focusWasInside) {
        sidebarOpenButtons[0]?.focus({ preventScroll: true });
    } else if (desktopViewport.matches && (focusWasOnOpener || (focusWasInside && activeElement.getClientRects().length === 0))) {
        sidebarFocusableElements()[0]?.focus({ preventScroll: true });
    }
}

desktopViewport.addEventListener('change', resetSidebarForViewport);
window.addEventListener('pageshow', resetSidebarForViewport);
updateSidebarState();

document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!window.confirm(form.dataset.confirm)) {
            event.preventDefault();
        }
    });
});

document.querySelectorAll('[data-auto-submit]').forEach((field) => {
    field.addEventListener('change', () => {
        field.form?.requestSubmit();
    });
});

document.querySelectorAll('[data-password-toggle]').forEach((button) => {
    const input = document.getElementById(button.dataset.passwordToggle);

    button.addEventListener('click', () => {
        if (!input) {
            return;
        }

        const isPassword = input.type === 'password';
        input.type = isPassword ? 'text' : 'password';
        button.textContent = isPassword ? 'Hide' : 'Show';
        button.setAttribute('aria-label', isPassword ? 'Hide password' : 'Show password');
    });
});

document.querySelectorAll('[data-flash-close]').forEach((button) => {
    button.addEventListener('click', () => {
        button.closest('[data-flash]')?.remove();
    });
});

document.querySelector('[aria-invalid="true"]')?.focus();

const assignedDate = document.getElementById('assigned_date');
const dueDate = document.getElementById('due_date');

if (assignedDate && dueDate) {
    assignedDate.addEventListener('input', () => {
        dueDate.min = assignedDate.value;
    });
}

document.querySelectorAll('form').forEach((form) => {
    if (form.method.toLowerCase() === 'get') {
        return;
    }

    form.addEventListener('submit', (event) => {
        if (event.defaultPrevented) {
            return;
        }

        if (form.dataset.submitting === 'true') {
            event.preventDefault();

            return;
        }

        form.dataset.submitting = 'true';
        form.setAttribute('aria-busy', 'true');
    });
});

window.addEventListener('pageshow', () => {
    document.querySelectorAll('form[data-submitting]').forEach((form) => {
        delete form.dataset.submitting;
        form.removeAttribute('aria-busy');
    });
});
