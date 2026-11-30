(() => {
    const appShell = document.querySelector('.app-shell');
    const sidebarCollapseToggle = document.querySelector('.app-brand-toggle');
    const menuToggle = document.querySelector('.app-menu-toggle');
    const menuOverlay = document.querySelector('.app-sidebar-overlay');
    const sidebar = document.querySelector('.app-sidebar');
    const printReceipt = document.getElementById('print-receipt');
    const sidebarLinks = document.querySelectorAll('.app-sidebar a[href]');
    const sidebarScrollStorageKey = 'app-sidebar-scroll-top';
    const notificationLink = document.querySelector('[data-notification-link]');
    const notificationSoundToggle = document.querySelector('[data-notification-sound-toggle]');
    const notificationToastContainer = document.querySelector('[data-notification-toast-container]');
    const profilePhotoForm = document.querySelector('[data-profile-photo-upload]');
    const profilePhotoInput = profilePhotoForm?.querySelector('input[type="file"]');
    profilePhotoInput?.addEventListener('change', () => {
        if (!profilePhotoInput.files?.length) return;

        if (typeof profilePhotoForm.requestSubmit === 'function') {
            profilePhotoForm.requestSubmit();
        } else {
            profilePhotoForm.submit();
        }
    });
    document.querySelectorAll('form[action*="/logout"]').forEach((form) => {
        form.addEventListener('submit', () => sessionStorage.removeItem(sidebarScrollStorageKey));
    });
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (! window.confirm(form.dataset.confirm)) event.preventDefault();
        });
    });
    const loadingOverlay = (() => {
        const overlay = document.createElement('div');
        overlay.className = 'app-page-loading';
        overlay.setAttribute('aria-hidden', 'true');

        const panel = document.createElement('div');
        panel.className = 'app-page-loading-panel';
        panel.setAttribute('role', 'status');
        panel.setAttribute('aria-live', 'polite');
        panel.setAttribute('aria-atomic', 'true');

        const heading = document.createElement('div');
        heading.className = 'app-page-loading-heading';
        const spinner = document.createElement('span');
        spinner.className = 'app-page-loading-spinner';
        spinner.setAttribute('aria-hidden', 'true');
        const message = document.createElement('span');
        message.className = 'app-page-loading-message';
        heading.append(spinner, message);

        const skeleton = document.createElement('div');
        skeleton.className = 'app-page-loading-skeleton';
        skeleton.setAttribute('aria-hidden', 'true');
        ['wide', 'medium', 'short'].forEach((width) => {
            const line = document.createElement('span');
            line.className = `app-page-skeleton-line is-${width}`;
            skeleton.append(line);
        });

        panel.append(heading, skeleton);
        overlay.append(panel);
        document.body.append(overlay);

        return { overlay, message };
    })();
    let loadingTimer = 0;

    const clearPageLoading = () => {
        window.clearTimeout(loadingTimer);
        loadingTimer = 0;
        document.documentElement.classList.remove('app-loading-active');
        loadingOverlay.overlay.setAttribute('aria-hidden', 'true');
        document.querySelectorAll('form.app-is-submitting').forEach((form) => {
            form.classList.remove('app-is-submitting');
            form.removeAttribute('aria-busy');
            delete form.dataset.appSubmitting;
            form.querySelectorAll('.app-button-loading-spinner').forEach((spinner) => spinner.remove());
            form.querySelectorAll('[data-app-submit-busy]').forEach((element) => {
                element.removeAttribute('aria-busy');
                element.removeAttribute('data-app-submit-busy');
            });
        });
    };

    const schedulePageLoading = (message) => {
        window.clearTimeout(loadingTimer);
        loadingTimer = window.setTimeout(() => {
            loadingOverlay.message.textContent = message;
            loadingOverlay.overlay.setAttribute('aria-hidden', 'false');
            document.documentElement.classList.add('app-loading-active');
        }, 140);
    };

    document.addEventListener('click', (event) => {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }

        const target = event.target;
        if (!(target instanceof Element)) return;

        const link = target.closest('a[href]');
        if (
            ! link
            || link.hasAttribute('download')
            || (link.target !== '' && link.target.toLowerCase() !== '_self')
            || link.hasAttribute('data-no-page-loading')
        ) {
            return;
        }

        let destination;
        try {
            destination = new URL(link.href, window.location.href);
        } catch (error) {
            return;
        }
        if (
            destination.origin !== window.location.origin
            || destination.pathname.includes('/backup/unduh/')
            || destination.href === window.location.href
            || (
                destination.pathname === window.location.pathname
                && destination.search === window.location.search
                && destination.hash !== ''
            )
        ) {
            return;
        }

        queueMicrotask(() => {
            if (! event.defaultPrevented) schedulePageLoading('Memuat halaman...');
        });
    });

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (
            ! (form instanceof HTMLFormElement)
            || form.method.toLowerCase() === 'dialog'
            || form.hasAttribute('data-no-page-loading')
            || (form.target !== '' && form.target.toLowerCase() !== '_self')
        ) {
            return;
        }

        if (form.dataset.appSubmitting === 'true') {
            event.preventDefault();
            return;
        }

        let action;
        try {
            action = new URL(form.action || window.location.href, window.location.href);
        } catch (error) {
            return;
        }
        if (action.origin !== window.location.origin) return;

        queueMicrotask(() => {
            if (event.defaultPrevented || form.dataset.appSubmitting === 'true') return;

            form.dataset.appSubmitting = 'true';
            form.classList.add('app-is-submitting');
            form.setAttribute('aria-busy', 'true');
            if (event.submitter instanceof HTMLButtonElement && event.submitter.type === 'submit') {
                event.submitter.setAttribute('aria-busy', 'true');
                event.submitter.setAttribute('data-app-submit-busy', 'true');
                const spinner = document.createElement('span');
                spinner.className = 'app-button-loading-spinner';
                spinner.setAttribute('aria-hidden', 'true');
                event.submitter.append(spinner);
            }
            schedulePageLoading('Memproses permintaan...');
        });
    });

    window.addEventListener('pageshow', clearPageLoading);

    const mobileSidebar = window.matchMedia('(max-width: 900px)');
    const sidebarUserId = document.querySelector('[data-notification-link]')?.dataset.userId ?? 'default';
    const sidebarCollapseStorageKey = `mira-sidebar-collapsed-${sidebarUserId}`;
    let sidebarCollapsedPreference = document.documentElement.classList.contains('sidebar-collapsed-preference');

    const applyDesktopSidebarState = () => {
        const isCollapsed = !mobileSidebar.matches && sidebarCollapsedPreference;
        appShell?.classList.toggle('sidebar-collapsed', isCollapsed);
        const label = isCollapsed ? 'Perluas sidebar' : 'Ciutkan sidebar';
        sidebarCollapseToggle?.setAttribute('aria-expanded', String(!isCollapsed));
        sidebarCollapseToggle?.setAttribute('aria-label', label);
        if (sidebarCollapseToggle) sidebarCollapseToggle.title = label;
    };
    const setMenuOpen = (isOpen) => {
        const showMobileSidebar = mobileSidebar.matches && isOpen;
        document.documentElement.classList.toggle('sidebar-open', showMobileSidebar);
        menuToggle?.setAttribute('aria-expanded', String(isOpen));
        menuToggle?.setAttribute('aria-label', isOpen ? 'Tutup menu' : 'Buka menu');
        sidebar?.setAttribute('aria-hidden', String(mobileSidebar.matches && !isOpen));
        if (sidebar) sidebar.inert = mobileSidebar.matches && !isOpen;
        menuOverlay?.setAttribute('aria-hidden', String(!showMobileSidebar));
    };
    applyDesktopSidebarState();
    document.documentElement.classList.remove('sidebar-collapsed-preference');
    setMenuOpen(false);
    const savedSidebarScrollTop = sessionStorage.getItem(sidebarScrollStorageKey);
    const navigationEntry = performance.getEntriesByType('navigation')[0];
    if (navigationEntry?.type === 'reload') {
        sessionStorage.removeItem(sidebarScrollStorageKey);
        if (sidebar) sidebar.scrollTop = 0;
    } else if (sidebar && savedSidebarScrollTop !== null) {
        sidebar.scrollTop = Number(savedSidebarScrollTop);
    }
    menuToggle?.addEventListener('click', () => {
        setMenuOpen(menuToggle.getAttribute('aria-expanded') !== 'true');
    });
    sidebarCollapseToggle?.addEventListener('click', () => {
        sidebarCollapsedPreference = !(appShell?.classList.contains('sidebar-collapsed') ?? false);
        applyDesktopSidebarState();
        try {
            window.localStorage.setItem(sidebarCollapseStorageKey, String(sidebarCollapsedPreference));
        } catch (error) {
            console.error('Gagal menyimpan preferensi sidebar lokal.', error);
        }
    });
    menuOverlay?.addEventListener('click', () => setMenuOpen(false));
    sidebarLinks.forEach((link) => link.addEventListener('click', () => {
        if (sidebar) sessionStorage.setItem(sidebarScrollStorageKey, String(sidebar.scrollTop));
        setMenuOpen(false);
    }));
    mobileSidebar.addEventListener('change', () => {
        setMenuOpen(false);
        applyDesktopSidebarState();
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') setMenuOpen(false);
    });
    printReceipt?.addEventListener('click', () => window.print());

    if (notificationLink) {
        const soundPreferenceKey = `mira-notification-sound-enabled-${notificationLink.dataset.userId}`;
        const notificationCursorKey = `mira-notification-last-seen-${notificationLink.dataset.userId}`;
        const AudioContextConstructor = window.AudioContext || window.webkitAudioContext;
        let lastNotificationId = Number(notificationLink.dataset.lastNotificationId);
        let soundEnabled = false;
        let audioContext = null;
        let polling = false;
        const notificationQueue = [];
        let visibleNotificationCount = 0;
        const maximumVisibleNotifications = 4;
        try {
            soundEnabled = window.localStorage.getItem(soundPreferenceKey) === 'true';
            const storedCursor = window.localStorage.getItem(notificationCursorKey);
            if (storedCursor === null) {
                window.localStorage.setItem(notificationCursorKey, String(lastNotificationId));
            } else {
                const parsedCursor = Number(storedCursor);
                if (Number.isSafeInteger(parsedCursor) && parsedCursor >= 0) {
                    lastNotificationId = Math.min(parsedCursor, lastNotificationId);
                }
            }
        } catch (error) {
            console.error('Gagal membaca status notifikasi lokal.', error);
        }

        const updateSoundToggle = () => {
            if (!notificationSoundToggle) return;

            const label = soundEnabled ? 'Matikan bunyi' : 'Aktifkan bunyi';
            notificationSoundToggle.textContent = label;
            notificationSoundToggle.setAttribute('aria-pressed', String(soundEnabled));
            notificationSoundToggle.title = soundEnabled
                ? 'Matikan bunyi notifikasi'
                : 'Aktifkan bunyi notifikasi';
        };

        const updateUnreadBadge = (unreadCount) => {
            let badge = notificationLink.querySelector('.app-notification-count');
            if (unreadCount > 0) {
                if (!badge) {
                    badge = document.createElement('span');
                    badge.className = 'app-notification-count';
                    notificationLink.append(badge);
                }
                badge.textContent = unreadCount > 99 ? '99+' : String(unreadCount);
            } else {
                badge?.remove();
            }

            notificationLink.setAttribute(
                'aria-label',
                unreadCount > 0 ? `Notifikasi: ${unreadCount} belum dibaca` : 'Notifikasi'
            );
        };

        const formatNotificationAge = (createdAt) => {
            const createdAtValue = Date.parse(String(createdAt).replace(' ', 'T'));
            if (!Number.isFinite(createdAtValue)) return 'Baru saja';

            const minutes = Math.max(0, Math.floor((Date.now() - createdAtValue) / 60000));
            if (minutes === 0) return 'Baru saja';
            if (minutes < 60) return `${minutes} menit yang lalu`;

            const hours = Math.floor(minutes / 60);
            if (hours < 24) return `${hours} jam yang lalu`;

            return `${Math.floor(hours / 24)} hari yang lalu`;
        };

        const createNotificationToast = (notification) => {
            const toast = document.createElement('article');
            const titleText = notification.title.toLocaleLowerCase();
            const isStockNotification = titleText.includes('stok') || titleText.includes('stock');
            toast.className = `app-notification-toast${isStockNotification ? ' is-stock' : ''}`;

            const heading = document.createElement('div');
            heading.className = 'app-notification-toast-heading';
            const icon = document.createElement('span');
            icon.className = 'app-notification-toast-icon';
            icon.setAttribute('aria-hidden', 'true');
            const iconSvg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
            iconSvg.setAttribute('viewBox', '0 0 24 24');
            iconSvg.setAttribute('focusable', 'false');
            const iconPath = document.createElementNS('http://www.w3.org/2000/svg', 'path');
            iconPath.setAttribute(
                'd',
                isStockNotification
                    ? 'M3 8.5 12 3l9 5.5v9L12 21l-9-3.5v-9ZM3 8.5 12 13l9-4.5M12 13v8'
                    : 'M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4'
            );
            iconSvg.append(iconPath);
            icon.append(iconSvg);

            const meta = document.createElement('div');
            meta.className = 'app-notification-toast-meta';
            const label = document.createElement('span');
            label.className = 'app-notification-toast-label';
            label.textContent = 'Notifikasi Baru';
            const time = document.createElement('time');
            time.className = 'app-notification-toast-time';
            time.dateTime = notification.created_at;
            time.textContent = formatNotificationAge(notification.created_at);
            meta.append(label, time);

            const closeButton = document.createElement('button');
            closeButton.type = 'button';
            closeButton.className = 'app-notification-toast-close';
            closeButton.setAttribute('aria-label', 'Tutup notifikasi');
            closeButton.textContent = '×';
            heading.append(icon, meta, closeButton);
            toast.append(heading);

            const title = document.createElement('h3');
            title.className = 'app-notification-toast-title';
            title.textContent = notification.title;
            toast.append(title);

            const message = document.createElement('p');
            message.textContent = notification.message;
            toast.append(message);

            const actions = document.createElement('div');
            actions.className = 'app-notification-toast-actions';
            if (notification.target_url) {
                try {
                    const target = new URL(notification.target_url, window.location.origin);
                    if (target.origin === window.location.origin) {
                        const link = document.createElement('a');
                        link.href = target.href;
                        link.className = 'app-notification-toast-primary';
                        link.textContent = 'Tinjau Sekarang';
                        actions.append(link);
                    }
                } catch (error) {
                    console.error('Tautan notifikasi tidak valid.', error);
                }
            }

            if (!notification.is_read && notification.mark_read_url) {
                const csrfField = document.querySelector('.app-user-area form[action*="logout"] input[type="hidden"]');
                if (!csrfField) {
                    console.error('Token CSRF untuk menandai notifikasi dibaca tidak ditemukan.');
                } else {
                    try {
                        const markReadTarget = new URL(notification.mark_read_url, window.location.href);
                        if (markReadTarget.origin !== window.location.origin) {
                            throw new Error('Tautan tandai-dibaca harus berasal dari origin yang sama.');
                        }

                        const form = document.createElement('form');
                        form.className = 'app-notification-toast-read-form';
                        form.method = 'post';
                        form.action = markReadTarget.href;
                        const token = csrfField.cloneNode(true);
                        token.removeAttribute('id');
                        form.append(token);

                        const markReadButton = document.createElement('button');
                        markReadButton.type = 'submit';
                        markReadButton.className = 'app-notification-toast-secondary';
                        markReadButton.textContent = 'Tandai Dibaca';
                        form.append(markReadButton);
                        actions.append(form);
                    } catch (error) {
                        console.error('Tautan untuk menandai notifikasi dibaca tidak valid.', error);
                    }
                }
            }

            if (actions.childElementCount > 0) toast.append(actions);

            return { toast, closeButton };
        };

        const displayQueuedNotifications = () => {
            if (!notificationToastContainer) return;

            while (visibleNotificationCount < maximumVisibleNotifications && notificationQueue.length > 0) {
                const notification = notificationQueue.shift();
                const { toast, closeButton } = createNotificationToast(notification);
                notificationToastContainer.append(toast);
                visibleNotificationCount++;

                let timeoutId;
                const dismiss = () => {
                    window.clearTimeout(timeoutId);
                    toast.remove();
                    visibleNotificationCount--;
                    displayQueuedNotifications();
                };
                closeButton.addEventListener('click', dismiss, { once: true });
                timeoutId = window.setTimeout(dismiss, 10000);
            }
        };

        const showNotificationToasts = (notifications) => {
            if (!notificationToastContainer) return;

            notifications.forEach((notification) => {
                notificationQueue.push({
                    notification_id: notification.notification_id,
                    title: notification.title,
                    message: notification.message,
                    target_url: notification.target_url,
                    mark_read_url: notification.mark_read_url,
                    is_read: notification.is_read,
                    created_at: notification.created_at
                });
            });
            displayQueuedNotifications();
        };

        const playNotificationTone = () => {
            if (!soundEnabled || !AudioContextConstructor) return;

            try {
                audioContext = audioContext || new AudioContextConstructor();
                const playTone = () => {
                    const now = audioContext.currentTime;
                    const oscillator = audioContext.createOscillator();
                    const volume = audioContext.createGain();
                    oscillator.type = 'sine';
                    oscillator.frequency.setValueAtTime(880, now);
                    oscillator.frequency.setValueAtTime(1174, now + 0.12);
                    volume.gain.setValueAtTime(0.0001, now);
                    volume.gain.exponentialRampToValueAtTime(0.12, now + 0.02);
                    volume.gain.setValueAtTime(0.12, now + 0.12);
                    volume.gain.exponentialRampToValueAtTime(0.0001, now + 0.3);
                    oscillator.connect(volume);
                    volume.connect(audioContext.destination);
                    oscillator.start(now);
                    oscillator.stop(now + 0.3);
                };

                if (audioContext.state === 'suspended') {
                    audioContext.resume().then(playTone).catch((error) => {
                        console.error('Gagal mengaktifkan audio notifikasi.', error);
                    });
                } else {
                    playTone();
                }
            } catch (error) {
                console.error('Gagal memutar bunyi notifikasi.', error);
            }
        };

        const checkNotifications = async () => {
            if (polling) return;

            polling = true;
            try {
                const url = new URL(notificationLink.dataset.pollUrl, window.location.href);
                url.searchParams.set('after', String(lastNotificationId));
                const response = await fetch(url, {
                    headers: { Accept: 'application/json' },
                    cache: 'no-store'
                });
                if (!response.ok) throw new Error(`Pemeriksaan notifikasi gagal (${response.status}).`);

                const update = await response.json();
                if (!Number.isInteger(update.latest_id)
                    || !Number.isInteger(update.unread_count)
                    || !Array.isArray(update.notifications)) {
                    throw new Error('Respons pemeriksaan notifikasi tidak valid.');
                }
                const hasValidNotifications = update.notifications.every((notification) =>
                    notification
                    && Number.isSafeInteger(notification.notification_id)
                    && notification.notification_id > 0
                    && typeof notification.title === 'string'
                    && typeof notification.message === 'string'
                    && (notification.target_url === null || typeof notification.target_url === 'string')
                    && typeof notification.mark_read_url === 'string'
                    && typeof notification.is_read === 'boolean'
                    && typeof notification.created_at === 'string'
                );
                if (!hasValidNotifications) {
                    throw new Error('Data notifikasi dari server tidak valid.');
                }

                if (update.notifications.length > 0) {
                    playNotificationTone();
                    showNotificationToasts(update.notifications);
                }
                lastNotificationId = Math.max(lastNotificationId, update.latest_id);
                try {
                    window.localStorage.setItem(notificationCursorKey, String(lastNotificationId));
                } catch (error) {
                    console.error('Gagal menyimpan posisi notifikasi terakhir.', error);
                }
                updateUnreadBadge(update.unread_count);
            } catch (error) {
                console.error('Gagal memeriksa notifikasi baru.', error);
            } finally {
                polling = false;
            }
        };

        updateSoundToggle();
        if (notificationSoundToggle && !AudioContextConstructor) {
            notificationSoundToggle.disabled = true;
            notificationSoundToggle.title = 'Browser ini tidak mendukung bunyi notifikasi.';
        }
        notificationSoundToggle?.addEventListener('click', () => {
            if (!AudioContextConstructor) return;

            soundEnabled = !soundEnabled;
            try {
                window.localStorage.setItem(soundPreferenceKey, String(soundEnabled));
            } catch (error) {
                console.error('Gagal menyimpan pengaturan bunyi notifikasi.', error);
            }
            updateSoundToggle();
            if (soundEnabled) playNotificationTone();
        });

        void checkNotifications();
        window.setInterval(() => void checkNotifications(), 15000);
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) void checkNotifications();
        });
    }
})();
