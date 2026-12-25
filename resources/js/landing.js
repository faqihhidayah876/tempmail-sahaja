import Alpine from 'alpinejs';

window.landingApp = () => ({
    darkMode: false,
    mobileMenuOpen: false,
    openFaq: 0,
    copiedDemoOtp: false,

    init() {
        const savedLanding = localStorage.getItem('sahaja_landing_dark');
        const savedApp = localStorage.getItem('sahaja_dark');
        this.darkMode = savedLanding !== null ? savedLanding === '1' : savedApp === '1';

        // Lightweight IntersectionObserver for scroll reveal
        const els = document.querySelectorAll('.reveal');
        if ('IntersectionObserver' in window) {
            const observer = new IntersectionObserver(
                (entries) => {
                    entries.forEach((entry) => {
                        if (entry.isIntersecting) {
                            entry.target.classList.add('visible');
                            observer.unobserve(entry.target);
                        }
                    });
                },
                { threshold: 0.12 }
            );
            els.forEach((el) => observer.observe(el));
        } else {
            els.forEach((el) => el.classList.add('visible'));
        }
    },

    toggleDark() {
        this.darkMode = !this.darkMode;
        const val = this.darkMode ? '1' : '0';
        localStorage.setItem('sahaja_landing_dark', val);
        localStorage.setItem('sahaja_dark', val);
    },

    toggleFaq(idx) {
        this.openFaq = this.openFaq === idx ? null : idx;
    },

    demoCopyOtp() {
        this.copiedDemoOtp = true;
        setTimeout(() => {
            this.copiedDemoOtp = false;
        }, 1800);
    },
});

Alpine.start();

