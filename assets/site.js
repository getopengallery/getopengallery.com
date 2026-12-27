// The docs contents sit beside the article on wide screens and fold into a bar on phones.
const menu = document.querySelector('.docs-menu');

if (menu) {
    const wide = window.matchMedia('(min-width: 1024px)');
    const fit = () => { menu.open = wide.matches; };
    fit();
    wide.addEventListener('change', fit);
}

// The version menu closes on a click outside it or on Escape.
document.addEventListener('click', (event) => {
    document.querySelectorAll('details.versions[open]').forEach((versions) => {
        if (!versions.contains(event.target)) versions.open = false;
    });
});

document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    document.querySelectorAll('details.versions[open]').forEach((versions) => {
        versions.open = false;
        versions.querySelector('summary').focus();
    });
});

// Screenshots open large; a click anywhere or Escape closes them again.
const zoom = document.getElementById('zoom');

document.addEventListener('click', (event) => {
    const trigger = event.target.closest('[data-zoom], .prose img');
    if (!trigger || !zoom || (trigger.matches('.prose img') && trigger.closest('a[href]'))) return;

    const image = zoom.querySelector('img');
    const alt = trigger.dataset.zoom ? trigger.querySelector('img')?.alt : trigger.alt;
    image.src = trigger.dataset.zoom ?? trigger.currentSrc ?? trigger.src;
    image.alt = alt ?? '';
    zoom.querySelector('figcaption').textContent = trigger.dataset.caption ?? alt ?? '';
    zoom.showModal();
});

zoom?.addEventListener('click', () => zoom.close());

// "On this page" marks the section being read.
const outline = [...document.querySelectorAll('.outline a')];

if (outline.length) {
    const anchors = outline.map((link) => document.getElementById(decodeURIComponent(link.hash.slice(1))));
    const track = () => {
        let current = -1;
        anchors.forEach((anchor, index) => {
            if (anchor && anchor.parentElement.getBoundingClientRect().top < 140) current = index;
        });
        outline.forEach((link, index) => {
            index === current ? link.setAttribute('aria-current', 'location') : link.removeAttribute('aria-current');
        });
    };
    window.addEventListener('scroll', track, { passive: true });
    track();
}

// Docs search runs in the browser over the index the build writes for each version.
const search = document.querySelector('.docs-search');

if (search) {
    const input = search.querySelector('input');
    const results = search.querySelector('.search-results');
    const status = search.querySelector('[role="status"]');
    let index = null;

    search.hidden = false;

    const load = () => index ??= fetch(search.dataset.index)
        .then((response) => {
            if (!response.ok) throw new Error(response.statusText);
            return response.json();
        })
        .then((pages) => pages.map((page) => ({
            ...page,
            tl: page.t.toLowerCase(),
            s: page.s.map((section) => ({ ...section, hl: section.h.toLowerCase(), xl: section.x.toLowerCase() })),
        })));

    // Every word has to appear in the page title, the heading or the text below it.
    const find = (pages, terms) => {
        const hits = [];
        pages.forEach((page) => page.s.forEach((section) => {
            let score = 0;
            let own = section.a === '';
            for (const term of terms) {
                const inTitle = page.tl.includes(term);
                const inHeading = section.hl.includes(term);
                const inText = section.xl.includes(term);
                if (!inTitle && !inHeading && !inText) return;
                own ||= inHeading || inText;
                score += (inTitle ? 6 : 0) + (inHeading ? 4 : 0) + (inText ? 1 : 0);
            }
            if (own) hits.push({ page, section, score });
        }));
        hits.sort((a, b) => b.score - a.score);
        const perPage = new Map();
        return hits.filter(({ page }) => {
            perPage.set(page, (perPage.get(page) ?? 0) + 1);
            return perPage.get(page) <= 2;
        }).slice(0, 10);
    };

    const snippet = (text, terms) => {
        const lower = text.toLowerCase();
        const at = Math.min(...terms.map((term) => lower.indexOf(term)).filter((i) => i >= 0), Infinity);
        const start = at === Infinity || at < 60 ? 0 : text.lastIndexOf(' ', at - 50) + 1;
        let end = Math.min(text.length, start + 160);
        if (end < text.length && text.lastIndexOf(' ', end) > start) end = text.lastIndexOf(' ', end);
        return (start > 0 ? '…' : '') + text.slice(start, end) + (end < text.length ? '…' : '');
    };

    const span = (className, text, pattern) => {
        const element = document.createElement('span');
        element.className = className;
        text.split(pattern).forEach((part, i) => {
            if (i % 2 === 0) return element.append(part);
            const mark = document.createElement('mark');
            mark.textContent = part;
            element.append(mark);
        });
        return element;
    };

    const say = (text) => {
        const message = document.createElement('p');
        message.className = 'search-empty';
        message.textContent = text;
        results.replaceChildren(message);
        results.hidden = false;
    };

    const show = (hits, query, terms) => {
        status.textContent = hits.length === 1 ? '1 result' : `${hits.length || 'No'} results`;
        if (!hits.length) return say(`Nothing in these docs mentions “${query}”. Try fewer or other words.`);

        const pattern = new RegExp(`(${terms.map((term) => term.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')).sort((a, b) => b.length - a.length).join('|')})`, 'gi');
        const list = document.createElement('ul');
        hits.forEach(({ page, section }) => {
            const link = document.createElement('a');
            link.href = page.u + (section.a ? `#${encodeURIComponent(section.a)}` : '');
            const context = section.h ? [page.g, page.t].filter(Boolean).join(' › ') : page.g;
            if (context) link.append(span('result-context', context, /$^/));
            link.append(span('result-title', section.h || page.t, pattern));
            if (section.x) link.append(span('result-snippet', snippet(section.x, terms), pattern));
            const item = document.createElement('li');
            item.append(link);
            list.append(item);
        });
        results.replaceChildren(list);
        results.hidden = false;
    };

    const run = async () => {
        const query = input.value.trim();
        const terms = [...new Set(query.toLowerCase().split(/\s+/).filter(Boolean))];
        if (!terms.length) {
            results.hidden = true;
            status.textContent = '';
            return;
        }
        try {
            const pages = await load();
            if (input.value.trim() === query) show(find(pages, terms), query, terms);
        } catch {
            index = null;
            say('The search could not load. Check your connection, then type again.');
        }
    };

    input.addEventListener('input', run);
    input.addEventListener('focus', () => {
        load().catch(() => { index = null; });
        if (input.value.trim() && results.hasChildNodes()) results.hidden = false;
    });

    search.addEventListener('submit', (event) => {
        event.preventDefault();
        if (results.hidden) return run();
        results.querySelector('a')?.click();
    });

    search.addEventListener('keydown', (event) => {
        const links = [...results.querySelectorAll('a')];
        if ((event.key === 'ArrowDown' || event.key === 'ArrowUp') && !results.hidden && links.length) {
            event.preventDefault();
            const next = links.indexOf(document.activeElement) + (event.key === 'ArrowDown' ? 1 : -1);
            next < 0 ? input.focus() : links[Math.min(next, links.length - 1)].focus();
        } else if (event.key === 'Escape' && !results.hidden) {
            event.preventDefault();
            results.hidden = true;
            input.focus();
        }
    });

    results.addEventListener('click', (event) => {
        if (event.target.closest('a')) results.hidden = true;
    });

    document.addEventListener('click', (event) => {
        if (!search.contains(event.target)) results.hidden = true;
    });

    document.addEventListener('focusin', (event) => {
        if (!search.contains(event.target)) results.hidden = true;
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== '/' || event.metaKey || event.ctrlKey || event.altKey || event.target.closest('input, textarea, select, [contenteditable]')) return;
        event.preventDefault();
        input.focus();
    });
}

// Light or dark: the page follows the system until someone presses the switch; this browser then remembers the choice.
const modeToggle = document.querySelector('.mode-toggle');

if (modeToggle) {
    const root = document.documentElement;
    const systemDark = window.matchMedia('(prefers-color-scheme: dark)');
    const isDark = () => root.classList.contains('dark') || (!root.classList.contains('light') && systemDark.matches);

    const paint = () => {
        const dark = isDark();
        const label = dark ? 'Switch to light mode' : 'Switch to dark mode';
        modeToggle.classList.toggle('is-dark', dark);
        modeToggle.setAttribute('aria-label', label);
        modeToggle.title = label;
        document.querySelectorAll('meta[name="theme-color"]').forEach((meta) => { meta.content = dark ? '#1b1b1b' : '#ffffff'; });
    };

    const use = (mode) => {
        root.classList.remove('light', 'dark');
        if (mode === 'light' || mode === 'dark') root.classList.add(mode);
        paint();
    };

    modeToggle.hidden = false;
    modeToggle.addEventListener('click', () => {
        const mode = isDark() ? 'light' : 'dark';
        try {
            localStorage.setItem('appearance', mode);
        } catch {
            // Storage is blocked: switch for this page view only.
        }
        use(mode);
    });

    // Another tab switched.
    window.addEventListener('storage', (event) => {
        if (event.key === 'appearance') use(event.newValue);
    });
    systemDark.addEventListener('change', paint);
    paint();
}
