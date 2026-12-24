(() => {
    'use strict';

    const root = document.documentElement;
    const themeToggle = document.querySelector('[data-theme-toggle]');
    const themeMeta = document.querySelector('meta[name="theme-color"]');
    const themeKey = 'bydesign-theme';
    const systemTheme = window.matchMedia('(prefers-color-scheme: light)');

    const currentTheme = () => (root.dataset.theme === 'light' ? 'light' : 'dark');

    const saveTheme = (theme) => {
        try {
            localStorage.setItem(themeKey, theme);
        } catch (error) {
            // Private mode / storage disabled: the theme still works for this page.
        }
    };

    const storedTheme = () => {
        try {
            const value = localStorage.getItem(themeKey);
            return value === 'light' || value === 'dark' ? value : null;
        } catch (error) {
            return null;
        }
    };

    const syncThemeControls = () => {
        const isDark = currentTheme() === 'dark';

        if (themeToggle) {
            themeToggle.setAttribute('aria-pressed', String(isDark));
            themeToggle.setAttribute(
                'aria-label',
                isDark ? 'Включить светлую тему' : 'Включить тёмную тему'
            );
        }

        if (themeMeta) {
            themeMeta.setAttribute('content', isDark ? '#151311' : '#F4EFE6');
        }
    };

    const applyTheme = (theme, persist) => {
        root.dataset.theme = theme;
        root.style.colorScheme = theme;

        if (persist) {
            saveTheme(theme);
        }

        syncThemeControls();
    };

    syncThemeControls();

    themeToggle?.addEventListener('click', () => {
        applyTheme(currentTheme() === 'dark' ? 'light' : 'dark', true);
    });

    const onSystemThemeChange = (event) => {
        if (!storedTheme()) {
            applyTheme(event.matches ? 'light' : 'dark', false);
        }
    };

    if (typeof systemTheme.addEventListener === 'function') {
        systemTheme.addEventListener('change', onSystemThemeChange);
    } else if (typeof systemTheme.addListener === 'function') {
        systemTheme.addListener(onSystemThemeChange);
    }

    const nav = document.getElementById('site-nav');
    const navToggle = document.querySelector('[data-nav-toggle]');
    const mobileQuery = window.matchMedia('(max-width: 900px)');

    if (nav && navToggle) {
        const setNavState = (open, returnFocus = false) => {
            nav.classList.toggle('is-open', open);
            navToggle.setAttribute('aria-expanded', String(open));
            navToggle.setAttribute('aria-label', open ? 'Закрыть меню' : 'Открыть меню');

            if (open) {
                nav.querySelector('a')?.focus();
            } else if (returnFocus) {
                navToggle.focus();
            }
        };

        navToggle.addEventListener('click', () => {
            setNavState(!nav.classList.contains('is-open'), false);
        });

        nav.addEventListener('click', (event) => {
            if (event.target instanceof Element && event.target.closest('a')) {
                setNavState(false, false);
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && nav.classList.contains('is-open')) {
                setNavState(false, true);
            }
        });

        document.addEventListener('click', (event) => {
            if (!nav.classList.contains('is-open')) {
                return;
            }

            if (event.target instanceof Node && !nav.contains(event.target) && !navToggle.contains(event.target)) {
                setNavState(false, false);
            }
        });

        const onBreakpointChange = (event) => {
            if (!event.matches) {
                setNavState(false, false);
            }
        };

        if (typeof mobileQuery.addEventListener === 'function') {
            mobileQuery.addEventListener('change', onBreakpointChange);
        } else if (typeof mobileQuery.addListener === 'function') {
            mobileQuery.addListener(onBreakpointChange);
        }
    }
})();

/**
 * Stage 2: instant category filtering.
 *
 * Server-side links remain fully functional (no-JS fallback). With JS we
 * toggle the pre-rendered cards and keep the URL in sync via History API.
 */
(() => {
    'use strict';

    const grid = document.querySelector('[data-works-grid]');
    const cards = Array.from(document.querySelectorAll('[data-work]'));
    const filters = Array.from(document.querySelectorAll('[data-filter]'));
    const emptyState = document.querySelector('[data-empty-state]');
    const status = document.querySelector('[data-filter-status]');
    const reset = document.querySelector('[data-filter-reset]');

    if (!grid || filters.length === 0) {
        return;
    }

    const validFilters = new Set(filters.map((filter) => filter.dataset.filter || 'all'));
    const cardCategories = new Map(
        cards.map((card) => [
            card,
            (card.dataset.categories || '').split(/\s+/).filter(Boolean),
        ])
    );

    const categoryFromUrl = () => {
        const category = new URL(window.location.href).searchParams.get('category');
        return category && validFilters.has(category) ? category : 'all';
    };

    const setFilterState = (category) => {
        filters.forEach((filter) => {
            const isActive = (filter.dataset.filter || 'all') === category;
            filter.classList.toggle('is-active', isActive);

            if (isActive) {
                filter.setAttribute('aria-current', 'page');
            } else {
                filter.removeAttribute('aria-current');
            }
        });
    };

    const setStatus = (visible) => {
        if (!status) {
            return;
        }

        status.textContent = `Показано ${visible} из ${cards.length}`;
    };

    const applyFilter = (category, { push = false } = {}) => {
        let visible = 0;

        cards.forEach((card) => {
            const categories = cardCategories.get(card) || [];
            const isVisible = category === 'all' || categories.includes(category);
            card.hidden = !isVisible;

            if (isVisible) {
                visible += 1;
            }
        });

        setFilterState(category);

        if (emptyState) {
            emptyState.hidden = visible > 0;
        }

        setStatus(visible);

        if (!push) {
            return;
        }

        const url = new URL(window.location.href);

        if (category === 'all') {
            url.searchParams.delete('category');
        } else {
            url.searchParams.set('category', category);
        }

        url.hash = 'works';
        window.history.pushState({ category }, '', url);
    };

    filters.forEach((filter) => {
        filter.addEventListener('click', (event) => {
            if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0) {
                return;
            }

            event.preventDefault();
            const category = filter.dataset.filter || 'all';

            if (category === categoryFromUrl()) {
                applyFilter(category);
                return;
            }

            applyFilter(category, { push: true });
        });
    });

    reset?.addEventListener('click', (event) => {
        event.preventDefault();

        if (categoryFromUrl() === 'all') {
            applyFilter('all');
            return;
        }

        applyFilter('all', { push: true });
    });

    window.addEventListener('popstate', () => {
        applyFilter(categoryFromUrl());
    });

    // The server already rendered the correct state. Sync once so the
    // accessible status and aria-current always match the URL.
    applyFilter(categoryFromUrl());
})();

/**
 * Stage 3: accessible work modal with carousel, deep links and MP4.
 */
(() => {
    'use strict';

    const dialog = document.querySelector('[data-work-modal]');

    if (!dialog || typeof dialog.showModal !== 'function') {
        return;
    }

    const closeButton = dialog.querySelector('[data-modal-close]');
    const track = dialog.querySelector('[data-carousel-track]');
    const viewport = dialog.querySelector('[data-carousel-viewport]');
    const prevButton = dialog.querySelector('[data-carousel-prev]');
    const nextButton = dialog.querySelector('[data-carousel-next]');
    const counter = dialog.querySelector('[data-carousel-counter]');
    const thumbs = dialog.querySelector('[data-carousel-thumbs]');
    const info = dialog.querySelector('[data-modal-info]');

    if (!closeButton || !track || !viewport || !prevButton || !nextButton || !counter || !thumbs || !info) {
        return;
    }

    const contactEmail = dialog.dataset.contactEmail || 'hello@bydesign.local';
    const svgNamespace = 'http://www.w3.org/2000/svg';
    const starPath = 'm12 2 3.1 6.3 6.9 1-5 4.9 1.2 6.8L12 17.8 5.8 21l1.2-6.8-5-4.9 6.9-1L12 2z';

    let slides = [];
    let activeIndex = 0;
    let activeSlug = null;
    let fetchController = null;
    let lastFocus = null;
    let pointerStartX = null;

    const el = (tag, className, text) => {
        const node = document.createElement(tag);

        if (className) {
            node.className = className;
        }

        if (text !== undefined && text !== null) {
            node.textContent = String(text);
        }

        return node;
    };

    const starIcon = () => {
        const svg = document.createElementNS(svgNamespace, 'svg');
        svg.setAttribute('viewBox', '0 0 24 24');
        svg.setAttribute('fill', 'currentColor');
        svg.setAttribute('aria-hidden', 'true');

        const path = document.createElementNS(svgNamespace, 'path');
        path.setAttribute('d', starPath);
        svg.append(path);

        return svg;
    };

    const pad = (value) => String(value).padStart(2, '0');

    const safeTheme = (theme) => String(theme || 'default')
        .toLowerCase()
        .replace(/[^a-z0-9-]+/g, '-');

    const clear = (node) => node.replaceChildren();

    const showLoading = () => {
        dialog.classList.add('is-loading');
        dialog.setAttribute('aria-busy', 'true');
    };

    const hideLoading = () => {
        dialog.classList.remove('is-loading');
        dialog.removeAttribute('aria-busy');
    };

    const makeVideoSlide = (work) => {
        const slide = el('div', 'work-slide work-slide--video');
        const video = el('video');
        video.controls = true;
        video.playsInline = true;
        video.preload = 'metadata';
        video.setAttribute('playsinline', '');
        video.setAttribute('aria-label', `Видео: ${work.title}`);

        if (work.video.poster) {
            video.poster = work.video.poster;
        }

        const source = document.createElement('source');
        source.src = work.video.url;
        source.type = 'video/mp4';
        video.append(source);
        video.append(document.createTextNode('Ваш браузер не поддерживает видео.'));
        slide.append(video);

        return slide;
    };

    const makeImageSlide = (work, image) => {
        const slide = el('div', 'work-slide work-slide--image');
        const img = el('img', 'work-slide__image');
        img.src = image.url;
        img.alt = image.alt || work.title;
        img.loading = 'lazy';
        img.draggable = false;
        slide.append(img);

        return slide;
    };

    const makeArtSlide = (work, variant) => {
        const slide = el('div', 'work-slide work-slide--art');
        const art = el('div', `cover-placeholder cover-placeholder--${safeTheme(work.cover_theme)}`);
        const monogram = el('span', 'cover-placeholder__monogram', (work.title || ' ').slice(0, 1));
        monogram.setAttribute('aria-hidden', 'true');
        const ornament = el('span', 'cover-placeholder__ornament');
        ornament.setAttribute('aria-hidden', 'true');
        const label = el(
            'span',
            'cover-placeholder__title',
            `${work.client || work.categories?.[0]?.name || 'Проект'} / ${work.year || ''}`
        );

        art.append(monogram, ornament, label);
        slide.append(art);

        if (variant === 1) {
            const overlay = el('div', 'work-slide__overlay');
            overlay.append(
                el('span', 'work-slide__kicker', 'Process'),
                el('b', 'work-slide__big', work.role || 'Design'),
                el('span', 'work-slide__caption', Array.isArray(work.tools) && work.tools.length
                    ? work.tools.slice(0, 3).join(' · ')
                    : 'UX/UI · AI · Motion')
            );

            const bars = el('div', 'work-slide__bars');
            bars.append(el('i'), el('i'), el('i'));
            overlay.append(bars);
            slide.append(overlay);
        }

        if (variant === 2) {
            const quote = (work.paragraphs && (work.paragraphs[1] || work.paragraphs[0])) || work.short_description || '';

            if (quote) {
                const overlay = el('div', 'work-slide__overlay work-slide__overlay--quote');
                overlay.append(
                    el('span', 'work-slide__kicker', 'Detail'),
                    el('blockquote', null, quote)
                );
                slide.append(overlay);
            }
        }

        return slide;
    };

    const makeThumb = (work, item, index) => {
        const thumb = el('button', 'work-thumb');
        thumb.type = 'button';
        thumb.setAttribute('aria-label', `Слайд ${index + 1}`);

        if (item.type === 'video') {
            thumb.classList.add('work-thumb--video');
            const play = document.createElementNS(svgNamespace, 'svg');
            play.setAttribute('viewBox', '0 0 10 10');
            play.setAttribute('fill', 'currentColor');
            play.setAttribute('aria-hidden', 'true');
            const path = document.createElementNS(svgNamespace, 'path');
            path.setAttribute('d', 'M1 .5 9 5 1 9.5Z');
            play.append(path);
            thumb.replaceChildren(play);
        } else if (item.type === 'image') {
            const img = el('img');
            img.src = item.image.url;
            img.alt = '';
            thumb.append(img);
        } else {
            thumb.classList.add('work-thumb--art');
            thumb.append(el('span', null, pad(index + 1)));
        }

        thumb.addEventListener('click', () => goTo(index));

        return thumb;
    };

    const goTo = (next) => {
        if (!slides.length) {
            return;
        }

        const total = slides.length;
        activeIndex = ((next % total) + total) % total;
        track.style.transform = `translate3d(-${activeIndex * 100}%, 0, 0)`;
        counter.textContent = `${pad(activeIndex + 1)} / ${pad(total)}`;

        slides.forEach((slide, index) => {
            const isActive = index === activeIndex;
            slide.setAttribute('aria-hidden', String(!isActive));

            if (isActive) {
                slide.removeAttribute('inert');
            } else {
                slide.setAttribute('inert', '');
                slide.querySelectorAll('video').forEach((video) => video.pause());
            }
        });

        thumbs.querySelectorAll('.work-thumb').forEach((thumb, index) => {
            thumb.classList.toggle('is-active', index === activeIndex);

            if (index === activeIndex) {
                thumb.setAttribute('aria-current', 'true');
            } else {
                thumb.removeAttribute('aria-current');
            }
        });
    };

    const buildMedia = (work) => {
        clear(track);
        clear(thumbs);
        slides = [];
        activeIndex = 0;

        const items = [];
        const images = Array.isArray(work.images) ? work.images : [];

        if (work.video && work.video.url) {
            items.push({ type: 'video' });
        }

        if (images.length > 0) {
            images.forEach((image) => items.push({ type: 'image', image }));
        } else if (work.cover) {
            items.push({ type: 'image', image: { url: work.cover, alt: work.title } });
        } else {
            items.push({ type: 'art', variant: 0 }, { type: 'art', variant: 1 }, { type: 'art', variant: 2 });
        }

        items.forEach((item, index) => {
            let slide;

            if (item.type === 'video') {
                slide = makeVideoSlide(work);
            } else if (item.type === 'image') {
                slide = makeImageSlide(work, item.image);
            } else {
                slide = makeArtSlide(work, item.variant);
            }

            slide.setAttribute('role', 'group');
            slide.setAttribute('aria-roledescription', 'slide');
            slide.setAttribute('aria-label', `Слайд ${index + 1} из ${items.length}`);
            track.append(slide);
            slides.push(slide);
            thumbs.append(makeThumb(work, item, index));
        });

        const multiple = slides.length > 1;
        prevButton.hidden = !multiple;
        nextButton.hidden = !multiple;
        thumbs.hidden = !multiple;
        goTo(0);
    };

    const buildInfo = (work) => {
        clear(info);

        const chips = el('div', 'modal-chips');
        (Array.isArray(work.categories) ? work.categories : []).forEach((category) => {
            chips.append(el('span', 'modal-chip', category.name));
        });
        chips.append(el('span', 'modal-year', work.year || ''));

        const title = el('h2', 'work-modal__title', work.title);
        title.id = 'work-modal-title';

        const lead = el('p', 'modal-lead', work.short_description);
        lead.id = 'work-modal-lead';
        dialog.setAttribute('aria-describedby', 'work-modal-lead');

        const rating = el('div', 'modal-rating');
        const stars = el('div', 'modal-stars');
        stars.setAttribute('role', 'img');
        stars.setAttribute('aria-label', `${work.rating_formatted} из 5`);

        for (let index = 0; index < 5; index += 1) {
            stars.append(starIcon());
        }

        const score = el('span', 'modal-score', work.rating_formatted);
        score.append(el('small', null, ' / 5'));
        rating.append(stars, score);

        const description = el('div', 'modal-description');
        (Array.isArray(work.paragraphs) ? work.paragraphs : []).forEach((paragraph) => {
            description.append(el('p', null, paragraph));
        });

        const meta = el('dl', 'modal-meta');
        const addMeta = (label, value) => {
            if (value === undefined || value === null || String(value).trim() === '') {
                return;
            }

            const row = el('div');
            row.append(el('dt', null, label), el('dd', null, value));
            meta.append(row);
        };

        addMeta('Роль', work.role);
        addMeta('Клиент', work.client);
        addMeta('Год', work.year);
        addMeta('Инструменты', Array.isArray(work.tools) ? work.tools.join(', ') : '');

        const tags = el('div', 'modal-tags');
        (Array.isArray(work.tools) ? work.tools : []).forEach((tool) => {
            tags.append(el('span', null, tool));
        });

        const actions = el('div', 'modal-actions');
        const subject = encodeURIComponent(`Проект в стиле «${work.title}»`);
        const cta = el('a', 'btn btn--primary', 'Обсудить похожий проект');
        cta.href = `mailto:${contactEmail}?subject=${subject}`;

        const pageLink = el('a', 'modal-page-link', 'Открыть страницу кейса ↗');
        pageLink.href = work.url;
        actions.append(cta, pageLink);

        info.append(chips, title, lead, rating);

        if (description.children.length > 0) {
            info.append(description);
        }

        if (meta.children.length > 0) {
            info.append(meta);
        }

        if (tags.children.length > 0) {
            info.append(tags);
        }

        info.append(actions);
        info.scrollTop = 0;
    };

    const openWork = async (slug, { push = false, trigger = null } = {}) => {
        if (!slug) {
            return;
        }

        if (fetchController) {
            fetchController.abort();
        }

        const controller = new AbortController();
        fetchController = controller;

        if (!dialog.open) {
            lastFocus = trigger || document.activeElement;
            showLoading();
            dialog.showModal();
            document.body.classList.add('modal-open');
        } else {
            showLoading();
        }

        activeSlug = slug;
        closeButton.focus();

        try {
            const response = await fetch(`/api/works/${encodeURIComponent(slug)}`, {
                headers: { Accept: 'application/json' },
                signal: controller.signal,
            });

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            const work = await response.json();

            if (controller.signal.aborted) {
                return;
            }

            buildMedia(work);
            buildInfo(work);
            hideLoading();

            if (push) {
                const url = new URL(window.location.href);
                url.searchParams.set('work', work.slug);
                window.history.pushState({ work: work.slug }, '', url);
            }
        } catch (error) {
            if (error.name === 'AbortError') {
                return;
            }

            dialog.close();

            if (trigger) {
                window.location.href = trigger.href;
                return;
            }

            const url = new URL(window.location.href);
            url.searchParams.delete('work');
            window.history.replaceState({}, '', url);
        } finally {
            if (fetchController === controller) {
                fetchController = null;
            }
        }
    };

    const closeModal = () => {
        dialog.close();
    };

    closeButton.addEventListener('click', closeModal);

    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) {
            closeModal();
        }
    });

    prevButton.addEventListener('click', () => goTo(activeIndex - 1));
    nextButton.addEventListener('click', () => goTo(activeIndex + 1));

    viewport.addEventListener('pointerdown', (event) => {
        if (event.pointerType === 'mouse' && event.button !== 0) {
            return;
        }

        if (event.target.closest('video, button, a')) {
            return;
        }

        pointerStartX = event.clientX;
    });

    viewport.addEventListener('pointerup', (event) => {
        if (pointerStartX === null) {
            return;
        }

        const distance = event.clientX - pointerStartX;
        pointerStartX = null;

        if (Math.abs(distance) > 45) {
            goTo(activeIndex + (distance < 0 ? 1 : -1));
        }
    });

    viewport.addEventListener('pointercancel', () => {
        pointerStartX = null;
    });

    dialog.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
            if (event.target.closest('video, input, textarea, select')) {
                return;
            }

            event.preventDefault();
            goTo(activeIndex + (event.key === 'ArrowRight' ? 1 : -1));
            return;
        }

        if (event.key !== 'Tab') {
            return;
        }

        const focusable = Array.from(dialog.querySelectorAll(
            'a[href], button:not([disabled]), video[controls], [tabindex]:not([tabindex="-1"])'
        )).filter((element) => element.getClientRects().length > 0 && !element.closest('[inert]'));

        if (focusable.length === 0) {
            return;
        }

        const first = focusable[0];
        const last = focusable[focusable.length - 1];

        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    });

    dialog.addEventListener('close', () => {
        document.body.classList.remove('modal-open');
        hideLoading();

        if (fetchController) {
            fetchController.abort();
            fetchController = null;
        }

        activeSlug = null;

        const url = new URL(window.location.href);

        if (url.searchParams.has('work')) {
            url.searchParams.delete('work');
            window.history.replaceState({}, '', url);
        }

        if (lastFocus && typeof lastFocus.focus === 'function' && document.contains(lastFocus) && !lastFocus.hidden) {
            lastFocus.focus();
        }

        lastFocus = null;
        clear(track);
        clear(thumbs);
        clear(info);
        slides = [];
        activeIndex = 0;
        counter.textContent = '01 / 01';
    });

    document.addEventListener('click', (event) => {
        const link = event.target.closest('.work-card__link');

        if (!link) {
            return;
        }

        if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0) {
            return;
        }

        const href = link.getAttribute('href') || '';
        const match = href.match(/^\/work\/([^/?#]+)/);

        if (!match) {
            return;
        }

        event.preventDefault();
        openWork(decodeURIComponent(match[1]), { push: true, trigger: link });
    });

    window.addEventListener('popstate', () => {
        const slug = new URL(window.location.href).searchParams.get('work');

        if (!slug) {
            if (dialog.open) {
                dialog.close();
            }

            return;
        }

        if (dialog.open && activeSlug === slug) {
            return;
        }

        openWork(slug);
    });

    const initialWork = new URL(window.location.href).searchParams.get('work');

    if (initialWork) {
        openWork(initialWork);
    }
})();
