import Alpine from 'alpinejs';
import QRCode from 'qrcode';

const STORAGE_KEY = 'sahaja_mailboxes';
const ACTIVE_KEY = 'sahaja_active_token';

window.mailApp = () => ({
    mailboxes: [],
    activeToken: null,
    darkMode: false,
    showGenerateModal: false,
    showLookupModal: false,
    showSettingsModal: false,
    showShareModal: false,
    showComposeModal: false,
    composeMinimized: false,
    showRenameModal: false,
    showMobileFabMenu: false,
    showSwitcher: false,
    showAccountMenu: false,
    showMobileSidebar: false,
    sidebarCollapsed: false,

    // Auth / SSO SAHAJA ID state
    authUser: null,
    isLoggedIn: false,
    authReady: false,
    guestLifespans: ['1h', '1d'],
    userLifespans: ['1h', '1d', '7d', '30d', 'forever'],

    // Generate form
    selectedLifespan: '1d',
    newVisibility: 'public',
    newPin: '',
    newBurnAfterRead: false,
    generating: false,
    generateError: '',

    // Lookup form
    lookupAddress: '',
    lookupPin: '',
    lookupNeedsPin: false,
    lookupLoading: false,
    lookupError: '',

    // Settings form
    settingsVisibility: 'public',
    settingsPin: '',
    settingsBurnAfterRead: false,
    extendLifespan: '1d',
    settingsSaving: false,

    // Share modal
    shareUrl: '',
    shareExpiresAt: '',
    shareLoading: false,

    // Compose (Internal + External)
    composeTo: '',
    composeSubject: '',
    composeBody: '',
    composeSending: false,
    composeError: '',

    // Rename local_part
    renameLocalPart: '',
    renameSaving: false,
    renameError: '',

    // Inbox & Reading state
    loading: false,
    isFetchingInbox: false,
    inboxAbortController: null,
    currentFolder: 'inbox', // inbox | otp | promo | important | social | starred | trash
    groupThreads: false,
    searchQuery: '',
    emails: [],
    selectedIds: [],
    selectedEmail: null,
    mailboxInfo: null,
    lastKnownEmailId: null,
    pollInterval: null,
    invalidTokenNotified: false,

    // Cloud state
    cloudSaving: false,

    // Notifications
    notificationsEnabled: false,

    // Toast
    toastTimeout: null,
    toast: { show: false, message: '', type: 'info', url: '', urlLabel: '' },

    // Custom Confirm Modal
    confirmModal: {
        show: false,
        title: '',
        message: '',
        confirmText: 'Ya, Lanjutkan',
        cancelText: 'Batal',
        danger: true,
        onConfirm: null,
    },

    // Manual Copy Fallback Modal (no browser alert/prompt)
    manualCopyModal: {
        show: false,
        title: 'Salin Manual (Ctrl+C)',
        text: '',
    },

    csrfToken() {
        return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    },

    isLifespanLocked(lifespan) {
        return !this.isLoggedIn && !this.guestLifespans.includes(lifespan);
    },

    async init() {
        this.darkMode = localStorage.getItem('sahaja_dark') === '1';
        this.sidebarCollapsed = localStorage.getItem('sahaja_sidebar_collapsed') === '1';
        this.notificationsEnabled =
            typeof Notification !== 'undefined' &&
            Notification.permission === 'granted' &&
            localStorage.getItem('sahaja_notify') === '1';

        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('/sw.js').catch(() => {});
        }

        // Check ?login=success / ?login=failed feedback from OAuth2 callback
        const urlParams = new URLSearchParams(window.location.search);
        const loginStatus = urlParams.get('login');
        if (loginStatus === 'success') {
            this.showToast('Berhasil masuk dengan SAHAJA ID');
            window.history.replaceState({}, '', '/app');
        } else if (loginStatus === 'failed') {
            this.showToast('Gagal masuk dengan SAHAJA ID. Silakan coba lagi.', 'error');
            window.history.replaceState({}, '', '/app');
        }

        try {
            await this.checkAuth();

            if (this.isLoggedIn) {
                // Claim any guest mailboxes stored in localStorage
                this.loadMailboxes();
                if (this.mailboxes.length > 0) {
                    const guestTokens = this.mailboxes.map((m) => m.token).filter(Boolean);
                    if (guestTokens.length > 0) {
                        await this.claimGuestMailboxes(guestTokens);
                    }
                    localStorage.removeItem(STORAGE_KEY);
                }

                this.activeToken = localStorage.getItem(ACTIVE_KEY);
                await this.syncUserMailboxes({ selectIfEmpty: true });
            } else {
                this.loadMailboxes();
                this.activeToken = localStorage.getItem(ACTIVE_KEY);

                if (!this.mailboxes.length) {
                    this.activeToken = null;
                    localStorage.removeItem(ACTIVE_KEY);
                } else if (!this.activeToken || !this.mailboxes.find((m) => m.token === this.activeToken)) {
                    this.activeToken = this.mailboxes[0].token;
                    localStorage.setItem(ACTIVE_KEY, this.activeToken);
                }
            }
        } finally {
            this.authReady = true;
        }

        if (!this.activeToken) {
            return;
        }

        const ok = await this.loadMailboxInfo({ silent: false });
        if (ok && this.activeToken) {
            await this.loadInbox({ silent: true });
            this.startPolling();
        }
    },

    async checkAuth() {
        try {
            const res = await fetch('/api/auth/me', {
                credentials: 'same-origin',
                headers: { Accept: 'application/json' },
            });
            if (res.ok) {
                const data = await res.json();
                this.isLoggedIn = Boolean(data.authenticated);
                this.authUser = data.user || null;
                if (data.limits?.guest_lifespans) this.guestLifespans = data.limits.guest_lifespans;
                if (data.limits?.user_lifespans) this.userLifespans = data.limits.user_lifespans;
            }
        } catch {
            this.isLoggedIn = false;
            this.authUser = null;
        }
    },

    async claimGuestMailboxes(tokens) {
        try {
            await fetch('/api/mailbox/claim', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': this.csrfToken(),
                },
                body: JSON.stringify({ tokens }),
            });
        } catch {
            // ignore non-critical claim error
        }
    },

    async syncUserMailboxes({ selectIfEmpty = false } = {}) {
        if (!this.isLoggedIn) return;
        try {
            const res = await fetch('/api/user/mailboxes', {
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': this.csrfToken(),
                },
            });
            if (res.ok) {
                const data = await res.json();
                const rawList = data.mailboxes || data.data || [];
                const mapped = rawList
                    .filter((m) => m && m.token)
                    .map((m) => ({
                        id: m.id,
                        token: m.token,
                        address: m.address,
                        local_part: m.local_part,
                        lifespan: m.lifespan,
                        visibility: m.visibility || 'public',
                        expires_at: m.expires_at,
                        created_at: m.created_at,
                        is_permanent: Boolean(m.is_permanent),
                        is_expired: Boolean(m.is_expired),
                        expired: Boolean(m.is_expired),
                        unread: Number(m.unread ?? 0),
                        total: Number(m.total ?? 0),
                    }));

                this.mailboxes = mapped;

                if (selectIfEmpty) {
                    if (!mapped.length) {
                        this.activeToken = null;
                        localStorage.removeItem(ACTIVE_KEY);
                    } else if (!this.activeToken || !mapped.find((m) => m.token === this.activeToken)) {
                        const preferred =
                            mapped.find((m) => m.is_permanent) ||
                            mapped.find((m) => !m.is_expired && !this.isMailboxExpired(m)) ||
                            mapped[0];
                        this.activeToken = preferred.token;
                        localStorage.setItem(ACTIVE_KEY, this.activeToken);
                    }
                }
            }
        } catch {
            // ignore
        }
    },

    confirmLogout() {
        this.showAccountMenu = false;
        this.askConfirm({
            title: 'Keluar dari akun SAHAJA ID?',
            message: 'Anda akan keluar dari sesi ini. Daftar mailbox yang tersimpan di browser akan dibersihkan; mailbox milik akun SAHAJA ID tetap aman di server.',
            confirmText: 'Keluar',
            cancelText: 'Batal',
            danger: true,
            onConfirm: () => this.logoutAccount(),
        });
    },

    async logoutAccount() {
        try {
            await fetch('/logout', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': this.csrfToken(),
                },
            });
        } catch {
            // ignore
        } finally {
            localStorage.removeItem(STORAGE_KEY);
            localStorage.removeItem(ACTIVE_KEY);
            window.location.href = '/app';
        }
    },

    askConfirm({ title, message, confirmText = 'Ya, Lanjutkan', cancelText = 'Batal', danger = true, onConfirm }) {
        this.confirmModal = {
            show: true,
            title,
            message,
            confirmText,
            cancelText,
            danger,
            onConfirm,
        };
    },

    closeConfirm() {
        this.confirmModal.show = false;
        this.confirmModal.onConfirm = null;
    },

    runConfirm() {
        const cb = this.confirmModal.onConfirm;
        this.closeConfirm();
        if (typeof cb === 'function') cb();
    },

    closeManualCopy() {
        this.manualCopyModal.show = false;
        this.manualCopyModal.text = '';
    },

    loadMailboxes() {
        try {
            const parsed = JSON.parse(localStorage.getItem(STORAGE_KEY) || '[]');
            this.mailboxes = Array.isArray(parsed) ? parsed : [];
        } catch {
            this.mailboxes = [];
        }
    },

    saveMailboxes() {
        if (this.isLoggedIn) return;
        localStorage.setItem(STORAGE_KEY, JSON.stringify(this.mailboxes));
    },

    async copyTextToClipboard(text, successMsg = 'Disalin ke clipboard') {
        if (!text) return false;

        // 1. Modern Clipboard API in secure context
        if (window.isSecureContext && navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
            try {
                await navigator.clipboard.writeText(text);
                this.showToast(successMsg);
                return true;
            } catch {
                // fall through to textarea fallback
            }
        }

        // 2. Fallback textarea + execCommand('copy') for HTTP LAN / restricted browsers
        try {
            const ta = document.createElement('textarea');
            ta.value = text;
            ta.setAttribute('readonly', '');
            ta.style.position = 'fixed';
            ta.style.top = '-9999px';
            ta.style.left = '-9999px';
            ta.style.opacity = '0';
            document.body.appendChild(ta);
            ta.focus();
            ta.select();
            ta.setSelectionRange(0, 999999);
            const copied = document.execCommand('copy');
            document.body.removeChild(ta);
            if (copied) {
                this.showToast(successMsg);
                return true;
            }
        } catch {
            // fall through to custom modal
        }

        // 3. Final fallback: custom readonly modal
        this.manualCopyModal = {
            show: true,
            title: 'Salin Manual (Ctrl+C)',
            text,
        };
        return false;
    },

    async copyAddress(addr = null) {
        const text = addr || this.mailboxInfo?.address || this.activeMailbox()?.address;
        if (!text) return;
        await this.copyTextToClipboard(text, 'Alamat disalin: ' + text);
    },

    async copyOtp(code) {
        if (!code) return;
        await this.copyTextToClipboard(code, 'OTP disalin: ' + code);
    },

    async copyToken() {
        if (!this.activeToken) return;
        await this.copyTextToClipboard(this.activeToken, 'Token mailbox disalin');
    },

    async copyShareLink() {
        if (!this.shareUrl) return;
        await this.copyTextToClipboard(this.shareUrl, 'Link share disalin');
    },

    async apiFetch(path, options = {}) {
        const method = (options.method || 'GET').toUpperCase();
        const headers = {
            Accept: 'application/json',
            ...(options.headers || {}),
        };
        if (method !== 'GET' && method !== 'HEAD') {
            headers['X-CSRF-TOKEN'] = this.csrfToken();
        }
        if (this.activeToken) {
            headers['X-Mailbox-Token'] = this.activeToken;
        }

        const res = await fetch(path, {
            credentials: 'same-origin',
            ...options,
            headers,
        });
        if (!res.ok) {
            let errBody = {};
            try {
                errBody = await res.json();
            } catch {
                errBody = { error: 'network', message: 'Koneksi bermasalah' };
            }
            const err = {
                status: res.status,
                error: errBody.error || 'request_failed',
                message: errBody.message || 'Permintaan gagal',
                has_pin: errBody.has_pin || false,
            };
            throw err;
        }

        return res.status === 204 ? null : res.json();
    },

    async generateMailbox(lifespan = null) {
        const chosen = lifespan || this.selectedLifespan || '1d';
        this.generateError = '';
        if (this.isLifespanLocked(chosen)) {
            this.generateError = 'Masuk dengan SAHAJA ID untuk masa aktif 7 hari, 30 hari, atau selamanya.';
            this.showToast(this.generateError, 'error');
            return;
        }

        this.generating = true;
        try {
            const payload = {
                lifespan: chosen,
                visibility: this.newVisibility || 'public',
                burn_after_read: Boolean(this.newBurnAfterRead),
            };
            if (this.newVisibility === 'private' && this.newPin.trim().length >= 4) {
                payload.pin = this.newPin.trim();
            }

            const res = await fetch('/api/mailbox/generate', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': this.csrfToken(),
                },
                body: JSON.stringify(payload),
            });

            if (!res.ok) {
                const err = await res.json().catch(() => ({ message: 'Gagal membuat mailbox' }));
                this.generateError = err.message || 'Gagal membuat mailbox';
                throw err;
            }

            const data = await res.json();
            if (this.isLoggedIn) {
                await this.syncUserMailboxes();
                this.activeToken = data.token;
                localStorage.setItem(ACTIVE_KEY, this.activeToken);
            } else {
                this.adoptMailboxRecord(data);
            }

            this.showGenerateModal = false;
            this.showMobileSidebar = false;
            this.newPin = '';
            this.newVisibility = 'public';
            this.newBurnAfterRead = false;
            this.invalidTokenNotified = false;
            this.currentFolder = 'inbox';
            this.searchQuery = '';
            this.emails = [];
            this.selectedIds = [];
            this.selectedEmail = null;
            this.lastKnownEmailId = null;

            await this.loadMailboxInfo({ silent: true });
            await this.loadInbox({ silent: true });
            this.startPolling();
            this.showToast('Mailbox dibuat: ' + data.address);
        } catch (e) {
            this.showToast(e?.message || 'Gagal membuat mailbox', 'error');
        } finally {
            this.generating = false;
        }
    },

    adoptMailboxRecord(data) {
        const existingIdx = this.mailboxes.findIndex((m) => m.token === data.token);
        const entry = {
            token: data.token,
            address: data.address,
            lifespan: data.lifespan,
            visibility: data.visibility || 'public',
            expires_at: data.expires_at,
            created_at: data.created_at,
            expired: false,
            unread: 0,
        };
        if (existingIdx >= 0) {
            this.mailboxes[existingIdx] = { ...this.mailboxes[existingIdx], ...entry };
        } else {
            this.mailboxes.unshift(entry);
        }
        this.saveMailboxes();
        this.activeToken = data.token;
        localStorage.setItem(ACTIVE_KEY, this.activeToken);
    },

    async submitLookup() {
        const addr = this.lookupAddress.trim();
        if (!addr) {
            this.lookupError = 'Masukkan alamat email terlebih dahulu.';
            return;
        }

        this.lookupLoading = true;
        this.lookupError = '';
        try {
            const endpoint = this.lookupNeedsPin ? '/api/mailbox/lookup/verify-pin' : '/api/mailbox/lookup';
            const body = this.lookupNeedsPin
                ? { address: addr, pin: this.lookupPin.trim() }
                : { address: addr, pin: this.lookupPin.trim() || undefined };

            const res = await fetch(endpoint, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': this.csrfToken(),
                },
                body: JSON.stringify(body),
            });

            const data = await res.json().catch(() => ({}));
            if (!res.ok) {
                if (res.status === 403 && data.error === 'private_mailbox_requires_token_or_pin') {
                    this.lookupNeedsPin = true;
                    this.lookupError = data.has_pin
                        ? 'Mailbox ini private. Masukkan PIN untuk membukanya.'
                        : 'Mailbox ini bersifat private dan tidak memiliki PIN publik.';
                    return;
                }
                this.lookupError = data.message || 'Mailbox tidak ditemukan atau sudah kedaluwarsa.';
                return;
            }

            this.adoptMailboxRecord(data);
            this.showLookupModal = false;
            this.showMobileSidebar = false;
            this.lookupAddress = '';
            this.lookupPin = '';
            this.lookupNeedsPin = false;
            this.lookupError = '';
            this.invalidTokenNotified = false;
            this.currentFolder = 'inbox';
            this.selectedEmail = null;
            this.selectedIds = [];
            this.emails = data.emails || [];

            await this.loadMailboxInfo({ silent: true });
            this.startPolling();
            this.showToast('Inbox dibuka: ' + data.address);
        } catch {
            this.lookupError = 'Gagal menghubungi server.';
        } finally {
            this.lookupLoading = false;
        }
    },

    async switchMailbox(token) {
        this.activeToken = token;
        localStorage.setItem(ACTIVE_KEY, token);
        this.showSwitcher = false;
        this.showMobileSidebar = false;
        this.invalidTokenNotified = false;
        this.currentFolder = 'inbox';
        this.searchQuery = '';
        this.emails = [];
        this.selectedIds = [];
        this.selectedEmail = null;
        this.lastKnownEmailId = null;

        const ok = await this.loadMailboxInfo({ silent: false });
        if (ok) {
            await this.loadInbox({ silent: true });
            this.startPolling();
        }
    },

    removeMailbox(token) {
        const target = this.mailboxes.find((m) => m.token === token);
        if (target?.is_permanent) {
            this.showToast('Mailbox permanen akun SAHAJA ID tidak dapat dihapus.', 'error');
            return;
        }
        const label = target ? target.address : 'mailbox ini';

        if (this.isLoggedIn && target?.id) {
            this.askConfirm({
                title: 'Hapus Mailbox Permanen?',
                message: `Hapus ${label} beserta seluruh emailnya dari akun SAHAJA ID Anda?`,
                confirmText: 'Ya, Hapus',
                cancelText: 'Batal',
                danger: true,
                onConfirm: async () => {
                    try {
                        const res = await fetch(`/api/user/mailboxes/${target.id}`, {
                            method: 'DELETE',
                            credentials: 'same-origin',
                            headers: {
                                Accept: 'application/json',
                                'X-CSRF-TOKEN': this.csrfToken(),
                            },
                        });
                        if (!res.ok && res.status !== 204) throw new Error('delete_failed');

                        this.showSwitcher = false;
                        this.showMobileSidebar = false;
                        await this.syncUserMailboxes();

                        if (this.activeToken === token) {
                            this.activeToken = this.mailboxes[0]?.token || null;
                            this.selectedEmail = null;
                            this.selectedIds = [];
                            this.emails = [];
                            this.mailboxInfo = null;

                            if (this.activeToken) {
                                localStorage.setItem(ACTIVE_KEY, this.activeToken);
                                const ok = await this.loadMailboxInfo({ silent: true });
                                if (ok) await this.loadInbox({ silent: true });
                            } else {
                                localStorage.removeItem(ACTIVE_KEY);
                                this.stopPolling();
                            }
                        }
                        this.showToast('Mailbox dihapus dari akun');
                    } catch {
                        this.showToast('Gagal menghapus mailbox', 'error');
                    }
                },
            });
            return;
        }

        this.askConfirm({
            title: 'Hapus Mailbox dari Daftar?',
            message: `Hapus ${label} dari daftar browser Anda? Mailbox di server tetap aktif sampai kedaluwarsa.`,
            confirmText: 'Ya, Hapus',
            cancelText: 'Batal',
            danger: true,
            onConfirm: () => {
                this.mailboxes = this.mailboxes.filter((m) => m.token !== token);
                this.saveMailboxes();
                this.showSwitcher = false;
                this.showMobileSidebar = false;

                if (this.activeToken === token) {
                    this.activeToken = this.mailboxes[0]?.token || null;
                    this.selectedEmail = null;
                    this.selectedIds = [];
                    this.emails = [];
                    this.mailboxInfo = null;

                    if (this.activeToken) {
                        localStorage.setItem(ACTIVE_KEY, this.activeToken);
                        this.loadMailboxInfo({ silent: true }).then((ok) => {
                            if (ok) this.loadInbox({ silent: true });
                        });
                    } else {
                        localStorage.removeItem(ACTIVE_KEY);
                        this.stopPolling();
                    }
                }
                this.showToast('Mailbox dihapus dari daftar');
            },
        });
    },

    async loadMailboxInfo({ silent = false } = {}) {
        if (!this.activeToken) return false;
        try {
            this.mailboxInfo = await this.apiFetch('/api/mailbox/info');
            this.invalidTokenNotified = false;

            const idx = this.mailboxes.findIndex((m) => m.token === this.activeToken);
            if (idx >= 0) {
                this.mailboxes[idx].unread = this.mailboxInfo.counts.unread;
                this.mailboxes[idx].expires_at = this.mailboxInfo.expires_at;
                this.mailboxes[idx].address = this.mailboxInfo.address;
                this.mailboxes[idx].visibility = this.mailboxInfo.visibility;
                this.mailboxes[idx].expired = false;
                this.saveMailboxes();
            }

            this.settingsVisibility = this.mailboxInfo.visibility || 'public';
            this.settingsBurnAfterRead = Boolean(this.mailboxInfo.burn_after_read);
            return true;
        } catch (e) {
            if (e?.status === 401 || e?.status === 410 || e?.error === 'expired' || e?.error === 'invalid_token') {
                this.handleInvalidToken(e.error || (e.status === 410 ? 'expired' : 'invalid_token'), silent);
                return false;
            }
            return false;
        }
    },

    async loadInbox({ silent = false, fromPoll = false } = {}) {
        if (!this.activeToken) return;
        if (this.isFetchingInbox && fromPoll) return;

        if (this.inboxAbortController) {
            this.inboxAbortController.abort();
        }
        this.inboxAbortController = new AbortController();
        this.isFetchingInbox = true;
        if (!fromPoll) this.loading = true;

        try {
            const params = new URLSearchParams({ folder: this.currentFolder });
            if (this.searchQuery.trim()) {
                params.set('search', this.searchQuery.trim());
            }
            if (this.groupThreads) {
                params.set('group_threads', '1');
            }

            const data = await this.apiFetch('/api/mailbox/inbox?' + params.toString(), {
                signal: this.inboxAbortController.signal,
            });
            const list = data.emails || [];

            // Desktop/PWA notification on new incoming email during polling
            if (fromPoll && this.currentFolder === 'inbox' && list.length > 0) {
                const newest = list[0];
                if (this.lastKnownEmailId !== null && newest.id !== this.lastKnownEmailId) {
                    this.notifyNewEmail(newest);
                }
            }
            if (this.currentFolder === 'inbox' && list.length > 0) {
                this.lastKnownEmailId = list[0].id;
            }

            this.emails = list;
            this.selectedIds = this.selectedIds.filter((id) => list.some((e) => e.id === id));
        } catch (e) {
            if (e?.name === 'AbortError') return;
            if (e?.status === 401 || e?.status === 410 || e?.error === 'expired' || e?.error === 'invalid_token') {
                this.handleInvalidToken(e.error || (e.status === 410 ? 'expired' : 'invalid_token'), fromPoll);
            } else if (!silent && !fromPoll) {
                this.showToast('Koneksi bermasalah saat memuat inbox', 'error');
            }
        } finally {
            this.isFetchingInbox = false;
            this.loading = false;
        }
    },

    async refreshAll() {
        if (!this.activeToken) return;
        const ok = await this.loadMailboxInfo({ silent: false });
        if (ok) {
            await this.loadInbox({ silent: false });
        }
    },

    async openEmail(id) {
        try {
            const existing = this.emails.find((e) => e.id === id);
            const wasRead = existing ? existing.is_read : true;
            const data = await this.apiFetch('/api/mailbox/email/' + id);
            this.selectedEmail = data;

            if (existing) {
                existing.is_read = true;
            }
            if (!wasRead && this.mailboxInfo?.counts?.unread > 0) {
                this.mailboxInfo.counts.unread--;
                const idx = this.mailboxes.findIndex((m) => m.token === this.activeToken);
                if (idx >= 0) {
                    this.mailboxes[idx].unread = this.mailboxInfo.counts.unread;
                    this.saveMailboxes();
                }
            }
        } catch (e) {
            if (e?.status === 401 || e?.status === 410) {
                this.handleInvalidToken(e.error);
            } else {
                this.showToast('Gagal membuka email', 'error');
            }
        }
    },

    async closeSelectedEmail() {
        const current = this.selectedEmail;
        this.selectedEmail = null;

        if (current && current.burn_after_read) {
            try {
                await this.apiFetch(`/api/mailbox/email/${current.id}/burn`, { method: 'POST' });
                this.emails = this.emails.filter((e) => e.id !== current.id);
                this.showToast('Email dihancurkan (Burn-After-Read)');
                this.loadMailboxInfo({ silent: true });
            } catch {
                // ignore
            }
        }
    },

    async toggleStar(id) {
        try {
            const res = await this.apiFetch(`/api/mailbox/email/${id}/star`, { method: 'POST' });
            const idx = this.emails.findIndex((e) => e.id === id);
            if (idx >= 0) {
                this.emails[idx].is_starred = res.is_starred;
                if (this.currentFolder === 'starred' && !res.is_starred) {
                    this.emails.splice(idx, 1);
                }
            }
            if (this.selectedEmail?.id === id) {
                this.selectedEmail.is_starred = res.is_starred;
            }
            this.loadMailboxInfo({ silent: true });
        } catch {
            this.showToast('Gagal memperbarui bintang', 'error');
        }
    },

    async softDelete(id) {
        try {
            await this.apiFetch(`/api/mailbox/email/${id}`, { method: 'DELETE' });
            this.emails = this.emails.filter((e) => e.id !== id);
            this.selectedIds = this.selectedIds.filter((x) => x !== id);
            if (this.selectedEmail?.id === id) {
                this.selectedEmail = null;
            }
            this.showToast('Email dipindahkan ke Sampah');
            this.loadMailboxInfo({ silent: true });
        } catch {
            this.showToast('Gagal menghapus email', 'error');
        }
    },

    async restore(id) {
        try {
            await this.apiFetch(`/api/mailbox/email/${id}/restore`, { method: 'POST' });
            this.emails = this.emails.filter((e) => e.id !== id);
            this.selectedIds = this.selectedIds.filter((x) => x !== id);
            if (this.selectedEmail?.id === id) {
                this.selectedEmail = null;
            }
            this.showToast('Email dipulihkan ke Kotak Masuk');
            this.loadMailboxInfo({ silent: true });
        } catch {
            this.showToast('Gagal memulihkan email', 'error');
        }
    },

    forceDelete(id) {
        this.askConfirm({
            title: 'Hapus Permanen?',
            message: 'Email ini akan dihapus secara permanen dan tidak bisa dipulihkan kembali.',
            confirmText: 'Hapus Permanen',
            cancelText: 'Batal',
            danger: true,
            onConfirm: async () => {
                try {
                    await this.apiFetch(`/api/mailbox/email/${id}/force`, { method: 'DELETE' });
                    this.emails = this.emails.filter((e) => e.id !== id);
                    this.selectedIds = this.selectedIds.filter((x) => x !== id);
                    if (this.selectedEmail?.id === id) {
                        this.selectedEmail = null;
                    }
                    this.showToast('Email dihapus permanen');
                    this.loadMailboxInfo({ silent: true });
                } catch {
                    this.showToast('Gagal menghapus permanen', 'error');
                }
            },
        });
    },

    emptyTrash() {
        this.askConfirm({
            title: 'Kosongkan Sampah?',
            message: 'Semua email di folder Sampah akan terhapus permanen dan tidak bisa dikembalikan.',
            confirmText: 'Kosongkan Sampah',
            cancelText: 'Batal',
            danger: true,
            onConfirm: async () => {
                try {
                    await this.apiFetch('/api/mailbox/trash/empty', { method: 'DELETE' });
                    this.emails = [];
                    this.selectedIds = [];
                    this.selectedEmail = null;
                    this.showToast('Sampah dikosongkan');
                    this.loadMailboxInfo({ silent: true });
                } catch {
                    this.showToast('Gagal mengosongkan sampah', 'error');
                }
            },
        });
    },

    toggleSelectAll() {
        if (this.selectedIds.length === this.emails.length && this.emails.length > 0) {
            this.selectedIds = [];
        } else {
            this.selectedIds = this.emails.map((e) => e.id);
        }
    },

    toggleSelectId(id) {
        if (this.selectedIds.includes(id)) {
            this.selectedIds = this.selectedIds.filter((x) => x !== id);
        } else {
            this.selectedIds.push(id);
        }
    },

    runBulk(action) {
        if (!this.selectedIds.length) return;
        const execute = async () => {
            try {
                await this.apiFetch('/api/mailbox/bulk', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action, ids: this.selectedIds }),
                });
                this.selectedIds = [];
                this.showToast('Aksi massal selesai');
                await this.loadMailboxInfo({ silent: true });
                await this.loadInbox({ silent: true });
            } catch {
                this.showToast('Gagal menjalankan aksi massal', 'error');
            }
        };

        if (action === 'force_delete') {
            this.askConfirm({
                title: 'Hapus Permanen Email Terpilih?',
                message: `${this.selectedIds.length} email terpilih akan dihapus permanen.`,
                confirmText: 'Hapus Permanen',
                cancelText: 'Batal',
                danger: true,
                onConfirm: execute,
            });
        } else {
            execute();
        }
    },

    async saveSettings() {
        this.settingsSaving = true;
        try {
            const payload = {
                visibility: this.settingsVisibility,
                burn_after_read: Boolean(this.settingsBurnAfterRead),
            };
            if (this.settingsPin.trim().length >= 4) {
                payload.pin = this.settingsPin.trim();
            }
            await this.apiFetch('/api/mailbox/settings', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload),
            });
            this.settingsPin = '';
            await this.loadMailboxInfo({ silent: true });
            this.showToast('Pengaturan mailbox disimpan');
        } catch (e) {
            this.showToast(e?.message || 'Gagal menyimpan pengaturan', 'error');
        } finally {
            this.settingsSaving = false;
        }
    },

    async extendMailbox() {
        try {
            const res = await this.apiFetch('/api/mailbox/extend', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ lifespan: this.extendLifespan }),
            });
            await this.loadMailboxInfo({ silent: true });
            this.showToast(`Masa aktif diperpanjang (${res.extended_count}/${res.max_extend_count})`);
        } catch (e) {
            this.showToast(e?.message || 'Gagal memperpanjang masa aktif', 'error');
        }
    },

    rotateMailboxAddress() {
        this.askConfirm({
            title: 'Rotasi Alamat Email?',
            message: 'Alamat email akan diganti ke alamat acak baru. Email lama tetap tersimpan, namun alamat lama tidak lagi menerima pesan baru.',
            confirmText: 'Ya, Rotasi',
            cancelText: 'Batal',
            danger: false,
            onConfirm: async () => {
                try {
                    const res = await this.apiFetch('/api/mailbox/rotate', { method: 'POST' });
                    await this.loadMailboxInfo({ silent: true });
                    this.showToast('Alamat baru: ' + res.address);
                } catch {
                    this.showToast('Gagal merotasi alamat', 'error');
                }
            },
        });
    },

    async openShareModal() {
        this.showShareModal = true;
        this.shareLoading = true;
        try {
            const res = await this.apiFetch('/api/mailbox/share', { method: 'POST' });
            this.shareUrl = res.share_url || (window.location.origin + '/s/' + res.share_token);
            this.shareExpiresAt = res.share_expires_at;
            this.$nextTick(() => {
                const canvas = document.getElementById('shareQrCanvas');
                if (canvas && this.shareUrl) {
                    QRCode.toCanvas(canvas, this.shareUrl, { width: 180, margin: 1 }).catch(() => {});
                }
            });
        } catch {
            this.showToast('Gagal membuat link share', 'error');
        } finally {
            this.shareLoading = false;
        }
    },

    openRenameModal() {
        this.renameLocalPart = this.mailboxInfo?.local_part || (this.activeMailbox()?.address || '').split('@')[0] || '';
        this.renameError = '';
        this.showRenameModal = true;
    },

    async submitRename() {
        const candidate = this.renameLocalPart.trim().toLowerCase();
        if (!candidate) {
            this.renameError = 'Masukkan nama email baru.';
            return;
        }
        this.renameSaving = true;
        this.renameError = '';
        try {
            const res = await this.apiFetch('/api/mailbox/rename', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ local_part: candidate }),
            });
            const idx = this.mailboxes.findIndex((m) => m.token === this.activeToken);
            if (idx >= 0) {
                this.mailboxes[idx].address = res.address;
                this.saveMailboxes();
            }
            await this.loadMailboxInfo({ silent: true });
            this.showRenameModal = false;
            this.showToast('Alamat email diperbarui: ' + res.address);
        } catch (e) {
            this.renameError = e?.message || 'Gagal mengubah nama email.';
        } finally {
            this.renameSaving = false;
        }
    },

    async openCompose(prefillTo = '') {
        if (!this.activeToken) {
            const preferred = this.mailboxes.find((m) => m.is_permanent) || this.mailboxes[0];
            if (preferred?.token) {
                await this.switchMailbox(preferred.token);
            } else {
                this.showMobileSidebar = false;
                this.showMobileFabMenu = false;
                this.askConfirm({
                    title: 'Buat Mailbox Terlebih Dahulu',
                    message: 'Anda perlu memiliki minimal satu mailbox aktif sebelum dapat menulis dan mengirim email.',
                    confirmText: 'Buat Mailbox Baru',
                    cancelText: 'Batal',
                    danger: false,
                    onConfirm: () => {
                        this.showGenerateModal = true;
                    },
                });
                return;
            }
        }
        if (prefillTo) this.composeTo = prefillTo;
        this.composeError = '';
        this.composeMinimized = false;
        this.showComposeModal = true;
        this.showMobileSidebar = false;
        this.showMobileFabMenu = false;
    },

    async sendComposeEmail() {
        if (!this.composeTo.trim() || !this.composeSubject.trim() || !this.composeBody.trim()) {
            this.composeError = 'Lengkapi penerima, subjek, dan isi pesan.';
            return;
        }
        this.composeSending = true;
        this.composeError = '';
        try {
            const res = await this.apiFetch('/api/mailbox/send', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    to: this.composeTo.trim(),
                    subject: this.composeSubject.trim(),
                    body: this.composeBody.trim(),
                }),
            });

            if (res.success) {
                this.showComposeModal = false;
                this.composeTo = '';
                this.composeSubject = '';
                this.composeBody = '';
                this.showToast(res.message || 'Email terkirim');
                await this.loadMailboxInfo({ silent: true });
                if (this.currentFolder === 'sent' || this.currentFolder === 'inbox') {
                    await this.loadInbox({ silent: true });
                }
            } else {
                this.composeError = res.message || 'Pengiriman email gagal.';
                this.showToast(this.composeError, 'error');
                await this.loadMailboxInfo({ silent: true });
            }
        } catch (e) {
            this.composeError = e?.message || 'Gagal mengirim email.';
            this.showToast(this.composeError, 'error');
        } finally {
            this.composeSending = false;
        }
    },

    async downloadAttachment(emailId, index, filename) {
        try {
            const res = await fetch(`/api/mailbox/email/${emailId}/attachment/${index}`, {
                headers: { 'X-Mailbox-Token': this.activeToken },
            });
            if (!res.ok) throw new Error('Download failed');
            const blob = await res.blob();
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = filename || 'attachment';
            document.body.appendChild(a);
            a.click();
            a.remove();
            URL.revokeObjectURL(url);
        } catch {
            this.showToast('Gagal mengunduh lampiran', 'error');
        }
    },

    async saveEmailToCloud() {
        if (!this.selectedEmail) return;

        if (!this.isLoggedIn) {
            this.askConfirm({
                title: 'Masuk untuk Simpan ke Cloud Sahaja',
                message: 'Simpan email dan lampiran langsung ke akun Cloud Sahaja Anda dengan masuk menggunakan SAHAJA ID.',
                confirmText: 'Masuk dengan SAHAJA ID',
                cancelText: 'Batal',
                danger: false,
                onConfirm: () => {
                    window.location.href = '/auth/sahaja-id/redirect';
                },
            });
            return;
        }

        this.cloudSaving = true;
        try {
            const res = await this.apiFetch(`/api/mailbox/email/${this.selectedEmail.id}/save-to-cloud`, {
                method: 'POST',
            });
            if (res?.ok) {
                this.showToast(
                    res.message || 'Email disimpan ke Cloud Sahaja',
                    'success',
                    res.cloud_url || 'https://cloud.sahaja-ai.my.id',
                    'Buka Cloud Sahaja'
                );
            } else {
                this.showToast(res?.message || 'Gagal menyimpan ke Cloud Sahaja', 'error');
            }
        } catch (e) {
            if (e?.status === 401 || e?.error === 'cloud_auth_failed') {
                this.showToast('Sesi berakhir, silakan masuk kembali.', 'error');
            } else if (e?.status === 404 || e?.error === 'cloud_user_not_linked') {
                this.showToast('Masuk ke Cloud Sahaja dengan SAHAJA ID dulu, lalu coba lagi.', 'error');
            } else {
                this.showToast(e?.message || 'Cloud Sahaja sedang tidak dapat dihubungi.', 'error');
            }
        } finally {
            this.cloudSaving = false;
        }
    },

    async sendInternalEmail() {
        if (!this.internalTo.trim() || !this.internalSubject.trim() || !this.internalBody.trim()) {
            this.showToast('Lengkapi semua kolom pesan internal', 'error');
            return;
        }
        this.internalSending = true;
        try {
            await this.apiFetch('/api/mailbox/send-internal', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    to_address: this.internalTo.trim(),
                    subject: this.internalSubject.trim(),
                    body: this.internalBody.trim(),
                }),
            });
            this.showInternalComposeModal = false;
            this.internalTo = '';
            this.internalSubject = '';
            this.internalBody = '';
            this.showToast('Pesan internal terkirim');
        } catch (e) {
            this.showToast(e?.message || 'Gagal mengirim pesan internal', 'error');
        } finally {
            this.internalSending = false;
        }
    },

    async toggleNotifications() {
        if (typeof Notification === 'undefined') {
            this.showToast('Browser ini tidak mendukung notifikasi', 'error');
            return;
        }
        if (this.notificationsEnabled) {
            this.notificationsEnabled = false;
            localStorage.setItem('sahaja_notify', '0');
            this.showToast('Notifikasi dimatikan');
            return;
        }
        const perm = await Notification.requestPermission();
        if (perm === 'granted') {
            this.notificationsEnabled = true;
            localStorage.setItem('sahaja_notify', '1');
            this.showToast('Notifikasi browser diaktifkan');
        } else {
            this.showToast('Izin notifikasi ditolak browser', 'error');
        }
    },

    notifyNewEmail(email) {
        if (!this.notificationsEnabled || document.visibilityState === 'visible') return;
        try {
            new Notification('Email baru di SAHAJA Mail', {
                body: `${email.sender_name || email.sender_email} — ${email.subject}`,
                icon: 'https://cdn.dbimg.app/M4mw49WL.png',
            });
        } catch {
            // ignore
        }
    },

    setFolder(folder) {
        this.currentFolder = folder;
        this.selectedEmail = null;
        this.selectedIds = [];
        this.showMobileSidebar = false;
        this.loadInbox({ silent: false });
    },

    toggleThreads() {
        this.groupThreads = !this.groupThreads;
        this.loadInbox({ silent: true });
    },

    startPolling() {
        this.stopPolling();
        this.pollInterval = setInterval(() => {
            if (document.visibilityState === 'visible' && this.activeToken) {
                this.loadInbox({ silent: true, fromPoll: true });
                this.loadMailboxInfo({ silent: true });
            }
        }, 30000);
    },

    stopPolling() {
        if (this.pollInterval) {
            clearInterval(this.pollInterval);
            this.pollInterval = null;
        }
    },

    handleInvalidToken(reason = 'expired', silent = false) {
        this.stopPolling();
        const failedToken = this.activeToken;

        if (reason === 'expired') {
            const idx = this.mailboxes.findIndex((m) => m.token === failedToken);
            if (idx >= 0) {
                this.mailboxes[idx].expired = true;
                this.saveMailboxes();
            }
        } else {
            this.mailboxes = this.mailboxes.filter((m) => m.token !== failedToken);
            this.saveMailboxes();
        }

        // Try fallback to another non-expired mailbox in localStorage
        const fallback = this.mailboxes.find((m) => m.token !== failedToken && !m.expired && !this.isMailboxExpired(m));

        this.mailboxInfo = null;
        this.emails = [];
        this.selectedIds = [];
        this.selectedEmail = null;

        if (!this.invalidTokenNotified && !silent) {
            this.invalidTokenNotified = true;
            this.showToast('Sesi mailbox kedaluwarsa. Silakan pilih/buat mailbox baru.', 'error');
        }

        if (fallback) {
            this.activeToken = fallback.token;
            localStorage.setItem(ACTIVE_KEY, this.activeToken);
            this.loadMailboxInfo({ silent: true }).then((ok) => {
                if (ok) {
                    this.loadInbox({ silent: true });
                    this.startPolling();
                }
            });
        } else {
            this.activeToken = null;
            localStorage.removeItem(ACTIVE_KEY);
        }
    },

    showToast(message, type = 'info', url = '', urlLabel = '') {
        this.toast = { show: true, message, type, url, urlLabel };
        if (this.toastTimeout) clearTimeout(this.toastTimeout);
        this.toastTimeout = setTimeout(() => {
            this.toast.show = false;
        }, url ? 5000 : 2800);
    },

    toggleDarkMode() {
        this.darkMode = !this.darkMode;
        localStorage.setItem('sahaja_dark', this.darkMode ? '1' : '0');
    },

    toggleSidebar() {
        if (window.innerWidth >= 768) {
            this.sidebarCollapsed = !this.sidebarCollapsed;
            localStorage.setItem('sahaja_sidebar_collapsed', this.sidebarCollapsed ? '1' : '0');
        } else {
            this.showMobileSidebar = !this.showMobileSidebar;
        }
    },

    activeMailbox() {
        return this.mailboxes.find((m) => m.token === this.activeToken) || null;
    },

    isMailboxExpired(m) {
        if (!m) return false;
        if (m.expired) return true;
        if (!m.expires_at) return false;
        return new Date(m.expires_at).getTime() < Date.now();
    },

    formatExpiry(iso) {
        if (!iso) return 'Selamanya';
        const d = new Date(iso);
        if (d.getTime() < Date.now()) return 'Kedaluwarsa';
        return 'Exp ' + d.toLocaleString('id-ID', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' });
    },

    formatTime(iso) {
        if (!iso) return '';
        const d = new Date(iso);
        const now = new Date();
        const diffMs = now - d;
        const diffMin = Math.floor(diffMs / 60000);
        if (diffMin < 1) return 'baru saja';
        if (diffMin < 60) return diffMin + 'm lalu';
        if (diffMin < 1440) return Math.floor(diffMin / 60) + 'j lalu';
        return d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short' });
    },

    formatFullDate(iso) {
        if (!iso) return '';
        return new Date(iso).toLocaleString('id-ID', {
            dateStyle: 'medium',
            timeStyle: 'short',
        });
    },

    initials(name, email) {
        const s = (name || email || '?').trim();
        const parts = s.split(/[\s@.]+/).filter(Boolean);
        return ((parts[0]?.[0] || '?') + (parts[1]?.[0] || '')).toUpperCase();
    },

    folderTitle() {
        const map = {
            inbox: 'Kotak Masuk',
            sent: 'Terkirim',
            otp: 'OTP',
            promo: 'Promo',
            important: 'Penting',
            social: 'Sosial',
            starred: 'Berbintang',
            trash: 'Sampah',
        };
        return map[this.currentFolder] || 'Kotak Masuk';
    },

    buildSrcdoc(email) {
        if (!email) return '';
        if (email.body_html) {
            return email.body_html;
        }
        if (email.body_text) {
            const escaped = email.body_text
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;');
            return `<!doctype html><html><body style="font-family:system-ui,-apple-system,sans-serif;font-size:14px;line-height:1.6;color:#1e293b;margin:16px;white-space:pre-wrap;word-wrap:break-word;">${escaped}</body></html>`;
        }
        return '<!doctype html><html><body style="font-family:system-ui,sans-serif;padding:16px;color:#94a3b8;">(kosong)</body></html>';
    },
});

Alpine.start();
