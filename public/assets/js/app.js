(function () {
    const STORAGE_KEY = 'edt_theme';

    function applyTheme(theme) {
        document.documentElement.setAttribute('data-bs-theme', theme);
        localStorage.setItem(STORAGE_KEY, theme);
        const iconName = theme === 'dark' ? 'sun' : 'moon';
        document.querySelectorAll('[data-theme-toggle], [data-toggle-theme]').forEach((btn) => {
            btn.innerHTML = '<i data-lucide="' + iconName + '" width="17" height="17"></i>';
        });
        if (window.lucide && typeof window.lucide.createIcons === 'function') {
            window.lucide.createIcons();
        }
    }

    function initIcons() {
        if (window.lucide && typeof window.lucide.createIcons === 'function') {
            window.lucide.createIcons();
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        const saved = localStorage.getItem(STORAGE_KEY) || localStorage.getItem('tf_theme') || 'light';
        applyTheme(saved);
        initIcons();

        document.querySelectorAll('[data-theme-toggle], [data-toggle-theme]').forEach((btn) => {
            btn.addEventListener('click', function () {
                const current = document.documentElement.getAttribute('data-bs-theme') || 'light';
                applyTheme(current === 'dark' ? 'light' : 'dark');
            });
        });

        const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (window.anime && !reducedMotion) {
            const heroItems = document.querySelectorAll('.tf-hero-animate');
            if (heroItems.length) {
                window.anime({
                    targets: heroItems,
                    translateY: [16, 0],
                    opacity: [0, 1],
                    easing: 'easeOutQuad',
                    duration: 460,
                    delay: window.anime.stagger(65),
                });
            }

            // Smooth scroll-reveal animations across all pages (keeps elements visible & accessible)
            const revealTargets = Array.from(document.querySelectorAll(
                'main .tn-card, main .tn-stat-card, main .tn-promo-banner, main .tn-promo-soft, main article, main .accordion-item'
            ));
            if (revealTargets.length && 'IntersectionObserver' in window) {
                const observer = new IntersectionObserver((entries) => {
                    const batch = [];
                    entries.forEach((entry) => {
                        if (entry.isIntersecting && !entry.target.dataset.tnAnimated) {
                            entry.target.dataset.tnAnimated = '1';
                            batch.push(entry.target);
                            observer.unobserve(entry.target);
                        }
                    });
                    if (batch.length) {
                        window.anime({
                            targets: batch,
                            translateY: [12, 0],
                            scale: [0.985, 1],
                            easing: 'easeOutCubic',
                            duration: 420,
                            delay: window.anime.stagger(40, { start: 20 }),
                        });
                    }
                }, { threshold: 0.06, rootMargin: '0px 0px -20px 0px' });

                revealTargets.forEach((el) => observer.observe(el));
            } else if (revealTargets.length) {
                window.anime({
                    targets: revealTargets,
                    translateY: [10, 0],
                    easing: 'easeOutCubic',
                    duration: 380,
                    delay: window.anime.stagger(35),
                });
            }
        }

        document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
            btn.addEventListener('click', function () {
                const targetId = btn.getAttribute('data-toggle-password');
                const input = targetId ? document.getElementById(targetId) : null;
                if (!input) return;
                const isPassword = input.getAttribute('type') === 'password';
                input.setAttribute('type', isPassword ? 'text' : 'password');
                btn.setAttribute('aria-label', isPassword ? 'Hide password' : 'Show password');
                btn.innerHTML = '<i data-lucide="' + (isPassword ? 'eye-off' : 'eye') + '" width="16" height="16"></i>';
                initIcons();
            });
        });

        document.querySelectorAll('.tf-ad-body').forEach((adBox) => {
            adBox.addEventListener('click', function () {
                const trackUrl = adBox.getAttribute('data-ad-track-url');
                const toolId = adBox.getAttribute('data-tool-id');
                const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
                if (!trackUrl) return;
                fetch(trackUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                    body: JSON.stringify({ tool_id: toolId || null }),
                    keepalive: true
                }).catch(() => {});
            }, { passive: true });
        });
    });

    let livewireHooked = false;
    function registerLivewireHooks() {
        if (livewireHooked || !window.Livewire || typeof window.Livewire.hook !== 'function') {
            return;
        }
        livewireHooked = true;
        window.Livewire.hook('morph.added', () => queueMicrotask(initIcons));
        window.Livewire.hook('morph.updated', () => queueMicrotask(initIcons));
        window.Livewire.hook('commit', ({ succeed }) => {
            succeed(() => queueMicrotask(initIcons));
        });
    }

    document.addEventListener('livewire:navigated', initIcons);
    document.addEventListener('livewire:init', registerLivewireHooks);
    registerLivewireHooks();

    window.EveryDaysToolUI = {
        copyText: async function (text, buttonEl) {
            try {
                if (navigator.clipboard && window.isSecureContext) {
                    await navigator.clipboard.writeText(text);
                } else {
                    const ta = document.createElement('textarea');
                    ta.value = text;
                    ta.style.position = 'fixed';
                    ta.style.opacity = '0';
                    document.body.appendChild(ta);
                    ta.focus();
                    ta.select();
                    document.execCommand('copy');
                    document.body.removeChild(ta);
                }
                if (buttonEl) {
                    const original = buttonEl.innerHTML;
                    buttonEl.innerText = 'Copied!';
                    setTimeout(() => { buttonEl.innerHTML = original; }, 1600);
                }
            } catch (e) {
                console.error('Copy failed', e);
            }
        },
        sharePage: async function (title, url, buttonEl) {
            if (navigator.share) {
                try {
                    await navigator.share({ title: title, url: url });
                    return;
                } catch (e) {}
            }
            await this.copyText(url, buttonEl);
        }
    };
    window.ToolForgeUI = window.EveryDaysToolUI;
})();
