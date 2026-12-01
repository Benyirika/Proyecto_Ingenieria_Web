document.querySelectorAll('[data-booking-form]').forEach((form) => {
    const container = form.querySelector('[data-companions]');
    const template = form.querySelector('[data-companion-template]');
    const addButton = form.querySelector('[data-add-companion]');

    if (!container || !template || !addButton) {
        return;
    }

    const existingIndexes = [...container.querySelectorAll('[data-companion-row]')]
        .map((row) => Number.parseInt(row.dataset.index, 10))
        .filter(Number.isInteger);
    let nextIndex = existingIndexes.length > 0 ? Math.max(...existingIndexes) + 1 : 0;

    const updateAddButton = () => {
        addButton.disabled = container.querySelectorAll('[data-companion-row]').length >= 39;
    };

    addButton.addEventListener('click', () => {
        if (container.querySelectorAll('[data-companion-row]').length >= 39) {
            return;
        }

        const row = template.content.firstElementChild.cloneNode(true);
        row.dataset.index = String(nextIndex);
        row.dataset.companionRow = '';

        row.querySelectorAll('[data-field]').forEach((field) => {
            field.name = `companions[${nextIndex}][${field.dataset.field}]`;
        });

        row.querySelector('[data-remove-companion]').addEventListener('click', () => {
            row.remove();
            updateAddButton();
        });

        container.append(row);
        nextIndex += 1;
        updateAddButton();
    });

    container.querySelectorAll('[data-remove-companion]').forEach((button) => {
        button.addEventListener('click', () => {
            button.closest('[data-companion-row]').remove();
            updateAddButton();
        });
    });

    updateAddButton();
});

// Drawer móvil colapsable (< lg)
(() => {
    const drawer = document.querySelector('[data-sidebar-drawer]');
    const backdrop = document.querySelector('[data-sidebar-backdrop]');
    const openButtons = document.querySelectorAll('[data-sidebar-open]');
    const closeButtons = document.querySelectorAll('[data-sidebar-close]');

    if (!drawer || !backdrop) {
        return;
    }

    const setDrawerOpen = (isOpen) => {
        drawer.classList.toggle('-translate-x-full', !isOpen);
        drawer.classList.toggle('translate-x-0', isOpen);
        backdrop.classList.toggle('hidden', !isOpen);
        document.body.classList.toggle('overflow-hidden', isOpen);
        openButtons.forEach((button) => {
            button.setAttribute('aria-expanded', String(isOpen));
        });
    };

    openButtons.forEach((button) => {
        button.addEventListener('click', () => setDrawerOpen(true));
    });

    closeButtons.forEach((button) => {
        button.addEventListener('click', () => setDrawerOpen(false));
    });

    backdrop.addEventListener('click', () => setDrawerOpen(false));

    drawer.querySelectorAll('[data-sidebar-link]').forEach((link) => {
        link.addEventListener('click', () => setDrawerOpen(false));
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !backdrop.classList.contains('hidden')) {
            setDrawerOpen(false);
        }
    });

    window.matchMedia('(min-width: 1024px)').addEventListener('change', (event) => {
        if (event.matches) {
            setDrawerOpen(false);
        }
    });
})();

// Instalación PWA (beforeinstallprompt en Android/Chrome + guía iOS/fallback)
(() => {
    const installTriggers = [...document.querySelectorAll('[data-pwa-install-trigger]')];
    const modal = document.querySelector('[data-pwa-install-modal]');
    const modalCloseButtons = document.querySelectorAll('[data-pwa-modal-close]');
    const iosGuide = document.querySelector('[data-pwa-ios-guide]');
    const genericGuide = document.querySelector('[data-pwa-generic-guide]');

    let deferredPrompt = null;

    const isStandalone = () => window.matchMedia('(display-mode: standalone)').matches
        || window.navigator.standalone === true;

    const isIosDevice = () => {
        const ua = window.navigator.userAgent || '';
        const isAppleMobile = /iPhone|iPad|iPod/i.test(ua);
        const isIpadOs = navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1;
        return isAppleMobile || isIpadOs;
    };

    const setInstallTriggersVisible = (visible) => {
        installTriggers.forEach((button) => {
            button.classList.toggle('hidden', !visible);
        });
    };

    const setModalOpen = (isOpen) => {
        if (!modal) {
            return;
        }
        modal.classList.toggle('hidden', !isOpen);
        modal.classList.toggle('flex', isOpen);

        if (isOpen && iosGuide && genericGuide) {
            if (isIosDevice()) {
                iosGuide.classList.add('ring-2', 'ring-blue-400');
                genericGuide.classList.add('hidden');
            } else {
                iosGuide.classList.remove('ring-2', 'ring-blue-400');
                genericGuide.classList.remove('hidden');
            }
        }
    };

    if (isStandalone()) {
        setInstallTriggersVisible(false);
    }

    window.addEventListener('beforeinstallprompt', (event) => {
        event.preventDefault();
        deferredPrompt = event;
        setInstallTriggersVisible(true);
    });

    window.addEventListener('appinstalled', () => {
        deferredPrompt = null;
        setModalOpen(false);
        setInstallTriggersVisible(false);
    });

    installTriggers.forEach((button) => {
        button.addEventListener('click', async () => {
            if (deferredPrompt) {
                deferredPrompt.prompt();
                try {
                    const choice = await deferredPrompt.userChoice;
                    if (choice?.outcome === 'accepted') {
                        setInstallTriggersVisible(false);
                    }
                } finally {
                    deferredPrompt = null;
                }
                return;
            }

            setModalOpen(true);
        });
    });

    modalCloseButtons.forEach((button) => {
        button.addEventListener('click', () => setModalOpen(false));
    });

    if (modal) {
        modal.addEventListener('click', (event) => {
            if (event.target === modal) {
                setModalOpen(false);
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !modal.classList.contains('hidden')) {
                setModalOpen(false);
            }
        });
    }
})();

if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        const swUrl = document.body?.dataset?.swUrl || '/sw.js';
        const swScope = document.body?.dataset?.swScope || '/';
        navigator.serviceWorker.register(swUrl, { scope: swScope }).catch((error) => {
            console.error('LuxStay service worker registration failed.', error);
        });
    });
}
