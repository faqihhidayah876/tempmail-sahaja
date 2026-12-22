import Alpine from 'alpinejs';

const STORAGE_KEY = 'sahaja_mailboxes';
const ACTIVE_KEY = 'sahaja_active_token';

window.mailApp = () => ({
    mailboxes: [],
    activeToken: null,
    darkMode: false,
    showGenerateModal: false,
    selectedLifespan: '1d',
    showSwitcher: false,
    showMobileSidebar: false,
    loading: false,
    generating: false,
    currentFolder: 'inbox', // inbox | starred | trash
    searchQuery: '',
    emails: [],
    selectedEmail: null,
    mailboxInfo: null,
    pollInterval: null,
    toastTimeout: null,
    toast: { show: false, message: '', type: 'info' },
    confirmModal: {
        show: false,
        title: '',
        message: '',
        confirmText: 'Ya, Lanjutkan',
        cancelText: 'Batal',
        danger: true,
        onConfirm: null,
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

    init() {
        this.darkMode = localStorage.getItem('sahaja_dark') === '1';
        this.loadMailboxes();
        this.activeToken = localStorage.getItem(ACTIVE_KEY);

        if (!this.mailboxes.length) {
            this.activeToken = null;
            localStorage.removeItem(ACTIVE_KEY);
        } else if (!this.activeToken || !this.mailboxes.find((m) => m.token === this.activeToken)) {
            this.activeToken = this.mailboxes[0].token;
            localStorage.setItem(ACTIVE_KEY, this.activeToken);
        }

        if (this.activeToken) {
            this.loadMailboxInfo();
            this.loadInbox();
            this.startPolling();
        }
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
        localStorage.setItem(STORAGE_KEY, JSON.stringify(this.mailboxes));
    },

    async apiFetch(path, options = {}) {
        const headers = {
            Accept: 'application/json',
            ...(options.headers || {}),
        };
        if (this.activeToken) {
            headers['X-Mailbox-Token'] = this.activeToken;
        }

        const res = await fetch(path, { ...options, headers });
        if (!res.ok) {
            const err = await res.json().catch(() => ({ error: 'network' }));
            throw err;
        }

        return res.status === 204 ? null : res.json();
    },

    async generateMailbox(lifespan = null) {
        const chosen = lifespan || this.selectedLifespan || '1d';
        this.generating = true;
        try {
            const res = await fetch('/api/mailbox/generate', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                },
                body: JSON.stringify({ lifespan: chosen }),
            });

            if (!res.ok) {
                throw await res.json().catch(() => ({ error: 'failed' }));
            }

            const data = await res.json();
            this.mailboxes.unshift({
                token: data.token,
                address: data.address,
                lifespan: data.lifespan,
                expires_at: data.expires_at,
                created_at: data.created_at,
                unread: 0,
            });
            this.saveMailboxes();

            this.activeToken = data.token;
            localStorage.setItem(ACTIVE_KEY, this.activeToken);
            this.showGenerateModal = false;
            this.showMobileSidebar = false;
            this.currentFolder = 'inbox';
            this.searchQuery = '';
            this.emails = [];
            this.selectedEmail = null;

            await this.loadMailboxInfo();
            await this.loadInbox();
            this.startPolling();
            this.showToast('Mailbox dibuat: ' + data.address);
        } catch (e) {
            this.showToast('Gagal membuat mailbox', 'error');
        } finally {
            this.generating = false;
        }
    },

    async switchMailbox(token) {
        this.activeToken = token;
        localStorage.setItem(ACTIVE_KEY, token);
        this.showSwitcher = false;
        this.showMobileSidebar = false;
        this.currentFolder = 'inbox';
        this.searchQuery = '';
        this.emails = [];
        this.selectedEmail = null;

        await this.loadMailboxInfo();
        await this.loadInbox();
        this.startPolling();
    },

    removeMailbox(token) {
        const target = this.mailboxes.find((m) => m.token === token);
        const label = target ? target.address : 'mailbox ini';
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
                    this.emails = [];
                    this.mailboxInfo = null;

                    if (this.activeToken) {
                        localStorage.setItem(ACTIVE_KEY, this.activeToken);
                        this.loadMailboxInfo();
                        this.loadInbox();
                    } else {
                        localStorage.removeItem(ACTIVE_KEY);
                        if (this.pollInterval) {
                            clearInterval(this.pollInterval);
                            this.pollInterval = null;
                        }
                    }
                }
                this.showToast('Mailbox dihapus dari daftar');
            },
        });
    },

    async loadMailboxInfo() {
        if (!this.activeToken) return;
        try {
            this.mailboxInfo = await this.apiFetch('/api/mailbox/info');
            const idx = this.mailboxes.findIndex((m) => m.token === this.activeToken);
            if (idx >= 0) {
                this.mailboxes[idx].unread = this.mailboxInfo.counts.unread;
                this.mailboxes[idx].expires_at = this.mailboxInfo.expires_at;
                this.saveMailboxes();
            }
        } catch (e) {
            if (e.error === 'expired') {
                this.showToast('Mailbox sudah kedaluwarsa', 'error');
            } else if (e.error === 'invalid_token' || e.error === 'missing_token') {
                this.handleInvalidToken();
            }
        }
    },

    async loadInbox() {
        if (!this.activeToken) return;
        this.loading = true;
        try {
            const params = new URLSearchParams({ folder: this.currentFolder });
            if (this.searchQuery.trim()) {
                params.set('search', this.searchQuery.trim());
            }
            const data = await this.apiFetch('/api/mailbox/inbox?' + params.toString());
            this.emails = data.emails || [];
        } catch (e) {
            if (e.error !== 'expired' && e.error !== 'invalid_token') {
                this.showToast('Gagal memuat inbox', 'error');
            }
        } finally {
            this.loading = false;
        }
    },

    async refreshAll() {
        if (!this.activeToken) return;
        await Promise.all([this.loadMailboxInfo(), this.loadInbox()]);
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
            this.showToast('Gagal membuka email', 'error');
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
            this.loadMailboxInfo();
        } catch (e) {
            this.showToast('Gagal memperbarui bintang', 'error');
        }
    },

    async softDelete(id) {
        try {
            await this.apiFetch(`/api/mailbox/email/${id}`, { method: 'DELETE' });
            this.emails = this.emails.filter((e) => e.id !== id);
            if (this.selectedEmail?.id === id) {
                this.selectedEmail = null;
            }
            this.showToast('Email dipindahkan ke Sampah');
            this.loadMailboxInfo();
        } catch (e) {
            this.showToast('Gagal menghapus email', 'error');
        }
    },

    async restore(id) {
        try {
            await this.apiFetch(`/api/mailbox/email/${id}/restore`, { method: 'POST' });
            this.emails = this.emails.filter((e) => e.id !== id);
            if (this.selectedEmail?.id === id) {
                this.selectedEmail = null;
            }
            this.showToast('Email dipulihkan ke Kotak Masuk');
            this.loadMailboxInfo();
        } catch (e) {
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
                    if (this.selectedEmail?.id === id) {
                        this.selectedEmail = null;
                    }
                    this.showToast('Email dihapus permanen');
                    this.loadMailboxInfo();
                } catch (e) {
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
                    this.selectedEmail = null;
                    this.showToast('Sampah dikosongkan');
                    this.loadMailboxInfo();
                } catch (e) {
                    this.showToast('Gagal mengosongkan sampah', 'error');
                }
            },
        });
    },

    setFolder(folder) {
        this.currentFolder = folder;
        this.selectedEmail = null;
        this.showMobileSidebar = false;
        this.loadInbox();
    },

    startPolling() {
        if (this.pollInterval) clearInterval(this.pollInterval);
        this.pollInterval = setInterval(() => {
            if (document.visibilityState === 'visible' && this.activeToken) {
                this.loadInbox();
                this.loadMailboxInfo();
            }
        }, 30000);
    },

    handleInvalidToken() {
        this.showToast('Token mailbox tidak valid atau sudah dihapus', 'error');
        this.mailboxInfo = null;
        this.emails = [];
        this.selectedEmail = null;
    },

    showToast(message, type = 'info') {
        this.toast = { show: true, message, type };
        if (this.toastTimeout) clearTimeout(this.toastTimeout);
        this.toastTimeout = setTimeout(() => {
            this.toast.show = false;
        }, 2800);
    },

    async copyAddress(addr = null) {
        const text = addr || this.mailboxInfo?.address || this.activeMailbox()?.address;
        if (!text) return;
        try {
            await navigator.clipboard.writeText(text);
            this.showToast('Alamat disalin: ' + text);
        } catch {
            this.showToast('Gagal menyalin alamat', 'error');
        }
    },

    toggleDarkMode() {
        this.darkMode = !this.darkMode;
        localStorage.setItem('sahaja_dark', this.darkMode ? '1' : '0');
    },

    activeMailbox() {
        return this.mailboxes.find((m) => m.token === this.activeToken) || null;
    },

    isMailboxExpired(m) {
        if (!m || !m.expires_at) return false;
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
        if (this.currentFolder === 'starred') return 'Berbintang';
        if (this.currentFolder === 'trash') return 'Sampah';
        return 'Kotak Masuk';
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
