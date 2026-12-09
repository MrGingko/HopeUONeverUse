(() => {
    'use strict';

    const doc = document;
    const root = doc.documentElement;
    const body = doc.body;
    const reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    /* ------------------------------------------------------------------
     * Header & scroll chrome
     * ---------------------------------------------------------------- */
    const header = doc.querySelector('[data-site-header]');
    const backToTopButtons = doc.querySelectorAll('[data-back-to-top]');
    let scrollTicking = false;

    const updateScrollChrome = () => {
        const y = window.scrollY || window.pageYOffset;
        if (header) {
            header.classList.toggle('is-scrolled', y > 22);
        }
        backToTopButtons.forEach((button) => {
            if (button.classList.contains('back-to-top')) {
                button.classList.toggle('is-visible', y > 560);
            }
        });
        const progress = doc.querySelector('[data-reading-progress] span');
        if (progress) {
            const max = doc.documentElement.scrollHeight - window.innerHeight;
            const ratio = max > 0 ? Math.min(1, Math.max(0, y / max)) : 0;
            progress.style.width = (ratio * 100).toFixed(2) + '%';
        }
        scrollTicking = false;
    };

    const requestScrollUpdate = () => {
        if (!scrollTicking) {
            scrollTicking = true;
            window.requestAnimationFrame(updateScrollChrome);
        }
    };

    window.addEventListener('scroll', requestScrollUpdate, { passive: true });
    updateScrollChrome();

    backToTopButtons.forEach((button) => {
        button.addEventListener('click', (event) => {
            event.preventDefault();
            window.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' });
        });
    });

    /* ------------------------------------------------------------------
     * Mobile navigation
     * ---------------------------------------------------------------- */
    const menuToggle = doc.querySelector('[data-menu-toggle]');
    const mobileMenu = doc.querySelector('[data-mobile-menu]');

    const closeMenu = () => {
        if (!mobileMenu || !menuToggle) return;
        mobileMenu.classList.remove('is-open');
        mobileMenu.setAttribute('aria-hidden', 'true');
        menuToggle.classList.remove('is-active');
        menuToggle.setAttribute('aria-expanded', 'false');
        body.classList.remove('menu-open');
    };

    const openMenu = () => {
        if (!mobileMenu || !menuToggle) return;
        closeSearch();
        mobileMenu.classList.add('is-open');
        mobileMenu.setAttribute('aria-hidden', 'false');
        menuToggle.classList.add('is-active');
        menuToggle.setAttribute('aria-expanded', 'true');
        body.classList.add('menu-open');
    };

    if (menuToggle && mobileMenu) {
        menuToggle.addEventListener('click', () => {
            if (mobileMenu.classList.contains('is-open')) {
                closeMenu();
            } else {
                openMenu();
            }
        });
        mobileMenu.querySelectorAll('a').forEach((link) => link.addEventListener('click', closeMenu));
        mobileMenu.addEventListener('click', (event) => {
            if (event.target === mobileMenu) closeMenu();
        });
    }

    /* ------------------------------------------------------------------
     * Search overlay
     * ---------------------------------------------------------------- */
    const searchOverlay = doc.querySelector('[data-search-overlay]');
    const searchOpeners = doc.querySelectorAll('[data-search-open]');
    const searchClosers = doc.querySelectorAll('[data-search-close]');
    const searchInput = doc.querySelector('[data-search-input]');
    let lastFocused = null;

    function openSearch() {
        if (!searchOverlay) return;
        closeMenu();
        lastFocused = doc.activeElement;
        searchOverlay.classList.add('is-open');
        searchOverlay.setAttribute('aria-hidden', 'false');
        body.classList.add('search-open');
        window.setTimeout(() => {
            if (searchInput) searchInput.focus();
        }, 220);
    }

    function closeSearch() {
        if (!searchOverlay || !searchOverlay.classList.contains('is-open')) return;
        searchOverlay.classList.remove('is-open');
        searchOverlay.setAttribute('aria-hidden', 'true');
        body.classList.remove('search-open');
        if (lastFocused && typeof lastFocused.focus === 'function') {
            lastFocused.focus();
        }
    }

    searchOpeners.forEach((button) => button.addEventListener('click', openSearch));
    searchClosers.forEach((button) => button.addEventListener('click', closeSearch));
    if (searchOverlay) {
        searchOverlay.addEventListener('click', (event) => {
            if (event.target === searchOverlay) closeSearch();
        });
    }

    doc.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeSearch();
            closeMenu();
        }
        if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') {
            event.preventDefault();
            openSearch();
        }
    });

    window.addEventListener('resize', () => {
        if (window.innerWidth > 1080) closeMenu();
    });

    /* ------------------------------------------------------------------
     * Reveal on scroll
     * ---------------------------------------------------------------- */
    const revealItems = Array.from(doc.querySelectorAll('.reveal'));

    if (revealItems.length) {
        if (reduceMotion || !('IntersectionObserver' in window)) {
            revealItems.forEach((item) => item.classList.add('is-visible'));
        } else {
            if (doc.querySelector('.hero')) {
                doc.querySelectorAll('.hero .reveal').forEach((item, index) => {
                    item.style.transitionDelay = Math.min(index * 90, 420) + 'ms';
                });
            }

            const revealObserver = new IntersectionObserver((entries, observer) => {
                entries.forEach((entry) => {
                    if (!entry.isIntersecting) return;
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                });
            }, {
                threshold: 0.07,
                rootMargin: '0px 0px -40px 0px'
            });

            revealItems.forEach((item) => {
                if (item.getBoundingClientRect().top < window.innerHeight * 0.95) {
                    item.classList.add('is-visible');
                } else {
                    revealObserver.observe(item);
                }
            });
        }
    }

    /* ------------------------------------------------------------------
     * Reading progress + table of contents
     * ---------------------------------------------------------------- */
    const tocLinks = Array.from(doc.querySelectorAll('[data-toc-link]'));
    if (tocLinks.length && 'IntersectionObserver' in window) {
        const linkMap = new Map();
        tocLinks.forEach((link) => {
            const id = link.getAttribute('href').slice(1);
            const heading = doc.getElementById(id);
            if (heading) linkMap.set(heading, link);
        });

        const tocObserver = new IntersectionObserver((entries) => {
            const visible = entries
                .filter((entry) => entry.isIntersecting)
                .sort((a, b) => a.boundingClientRect.top - b.boundingClientRect.top);
            if (visible.length) {
                tocLinks.forEach((link) => link.classList.remove('is-active'));
                const activeLink = linkMap.get(visible[0].target);
                if (activeLink) activeLink.classList.add('is-active');
            }
        }, {
            rootMargin: '-18% 0px -66% 0px',
            threshold: 0
        });

        linkMap.forEach((link, heading) => tocObserver.observe(heading));
    }

    /* ------------------------------------------------------------------
     * Copy link & native share
     * ---------------------------------------------------------------- */
    const toast = doc.querySelector('[data-copy-toast]');
    let toastTimer = null;

    const showToast = (message) => {
        if (!toast) return;
        const textNode = Array.from(toast.childNodes).find((node) => node.nodeType === Node.TEXT_NODE);
        if (textNode && message) {
            textNode.nodeValue = message;
        }
        toast.classList.add('is-visible');
        window.clearTimeout(toastTimer);
        toastTimer = window.setTimeout(() => toast.classList.remove('is-visible'), 2400);
    };

    const copyText = async (text) => {
        if (navigator.clipboard && window.isSecureContext) {
            try {
                await navigator.clipboard.writeText(text);
                return true;
            } catch (error) {
                // Fall through to the legacy fallback.
            }
        }
        try {
            const textarea = doc.createElement('textarea');
            textarea.value = text;
            textarea.setAttribute('readonly', '');
            textarea.style.position = 'fixed';
            textarea.style.opacity = '0';
            textarea.style.pointerEvents = 'none';
            body.appendChild(textarea);
            textarea.select();
            const copied = doc.execCommand('copy');
            body.removeChild(textarea);
            return copied;
        } catch (error) {
            return false;
        }
    };

    doc.querySelectorAll('[data-copy-link]').forEach((button) => {
        button.addEventListener('click', async () => {
            const copied = await copyText(window.location.href);
            showToast(copied ? '链接已复制到剪贴板' : '复制失败，请手动复制地址栏链接');
        });
    });

    doc.querySelectorAll('[data-native-share]').forEach((button) => {
        button.addEventListener('click', async () => {
            if (navigator.share) {
                try {
                    await navigator.share({
                        title: doc.title,
                        text: doc.querySelector('meta[name="description"]')?.getAttribute('content') || '',
                        url: window.location.href
                    });
                    return;
                } catch (error) {
                    if (error && error.name === 'AbortError') return;
                }
            }
            const copied = await copyText(window.location.href);
            showToast(copied ? '链接已复制，去分享给朋友吧' : '复制失败，请手动复制地址栏链接');
        });
    });

    /* ------------------------------------------------------------------
     * Gentle parallax for the hero collage (pointer devices only)
     * ---------------------------------------------------------------- */
    const heroVisual = doc.querySelector('.hero__visual');
    if (heroVisual && !reduceMotion && window.matchMedia('(pointer: fine)').matches) {
        const cover = heroVisual.querySelector('.hero-cover');
        const frame = heroVisual.querySelector('.hero__art-frame');
        let raf = null;
        let targetX = 0;
        let targetY = 0;

        const renderParallax = () => {
            if (cover) {
                cover.style.setProperty('--parallax-x', targetX.toFixed(2) + 'px');
                cover.style.setProperty('--parallax-y', targetY.toFixed(2) + 'px');
                cover.style.transform = `rotate(-2.2deg) translate(${targetX}px, ${targetY}px)`;
            }
            if (frame) {
                frame.style.transform = `rotate(4.2deg) translate(${-targetX * 0.4}px, ${-targetY * 0.4}px)`;
            }
            raf = null;
        };

        heroVisual.addEventListener('pointermove', (event) => {
            const rect = heroVisual.getBoundingClientRect();
            const x = (event.clientX - rect.left) / rect.width - 0.5;
            const y = (event.clientY - rect.top) / rect.height - 0.5;
            targetX = x * 10;
            targetY = y * 8;
            if (!raf) raf = window.requestAnimationFrame(renderParallax);
        });

        heroVisual.addEventListener('pointerleave', () => {
            targetX = 0;
            targetY = 0;
            if (!raf) raf = window.requestAnimationFrame(renderParallax);
        });
    }
})();
