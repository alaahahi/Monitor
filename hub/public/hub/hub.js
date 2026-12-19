(() => {
    const root = document.documentElement;
    const still = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const $ = (selector) => document.querySelector(selector);

    $('[data-theme-toggle]')?.addEventListener('click', () => {
        const next = root.dataset.theme === 'light' ? 'dark' : 'light';
        root.dataset.theme = next;
        localStorage.setItem('hub-theme', next);
    });

    $('[data-menu]')?.addEventListener('click', (event) => {
        event.stopPropagation();
        $('.sidebar').classList.toggle('open');
    });
    document.addEventListener('click', (event) => {
        if (!event.target.closest('.sidebar')) $('.sidebar')?.classList.remove('open');
    });

    // Do not replay the entrance after an automatic refresh.
    const quiet = sessionStorage.getItem('hub-quiet') === '1';
    sessionStorage.removeItem('hub-quiet');

    // Staggered entrance. The class is removed afterwards so hover transforms work again.
    document.querySelectorAll('.stat, .main > .panel, .card').forEach((el, i) => {
        if (quiet) return;
        el.style.setProperty('--i', Math.min(i, 12));
        el.classList.add('reveal');
        el.addEventListener('animationend', (e) => {
            if (e.target === el) el.classList.remove('reveal');
        });
    });

    document.querySelectorAll('.card').forEach((card) => {
        card.addEventListener('pointermove', (event) => {
            const box = card.getBoundingClientRect();
            card.style.setProperty('--mx', `${event.clientX - box.left}px`);
            card.style.setProperty('--my', `${event.clientY - box.top}px`);
        });
    });

    // Count up plain integers only.
    if (!still && !quiet) {
        document.querySelectorAll('.stat .value').forEach((el) => {
            const text = el.textContent.trim();
            if (!/^\d+$/.test(text) || el.children.length) return;
            const target = Number(text);
            const start = performance.now();
            const step = (now) => {
                const t = Math.min(1, (now - start) / 700);
                el.textContent = String(Math.round(target * (1 - Math.pow(1 - t, 3))));
                if (t < 1) requestAnimationFrame(step);
            };
            requestAnimationFrame(step);
        });
    }

    document.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-copy]');
        if (!button) return;
        const source = document.getElementById(button.dataset.copy);
        if (!source) return;
        await navigator.clipboard.writeText(source.value ?? source.textContent);
        button.textContent = 'تم النسخ ✓';
    });

    // Ctrl/Cmd + K palette
    const palette = $('dialog.palette');
    if (palette) {
        const input = palette.querySelector('input');
        const links = [...palette.querySelectorAll('a')];
        let cursor = 0;
        const visible = () => links.filter((a) => !a.hidden);
        const mark = () => {
            links.forEach((a) => a.classList.remove('on'));
            visible()[cursor]?.classList.add('on');
        };
        const open = () => {
            input.value = '';
            links.forEach((a) => (a.hidden = false));
            cursor = 0;
            palette.showModal();
            mark();
        };
        $('[data-palette]')?.addEventListener('click', open);
        document.addEventListener('keydown', (event) => {
            if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
                event.preventDefault();
                palette.open ? palette.close() : open();
            }
        });
        input.addEventListener('input', () => {
            const term = input.value.trim().toLowerCase();
            links.forEach((a) => (a.hidden = !a.textContent.toLowerCase().includes(term)));
            cursor = 0;
            mark();
        });
        input.addEventListener('keydown', (event) => {
            const list = visible();
            if (event.key === 'ArrowDown') cursor = Math.min(cursor + 1, list.length - 1);
            else if (event.key === 'ArrowUp') cursor = Math.max(cursor - 1, 0);
            else if (event.key === 'Enter') { list[cursor]?.click(); return; }
            else return;
            event.preventDefault();
            mark();
        });
        palette.addEventListener('click', (event) => {
            if (event.target === palette) palette.close();
        });
    }

    // Auto refresh pages that ask for it, only while visible and idle.
    const every = Number(document.body.dataset.refresh || 0);
    if (every > 0) {
        setInterval(() => {
            if (!document.hidden && !palette?.open) {
                sessionStorage.setItem('hub-quiet', '1');
                window.location.reload();
            }
        }, every * 1000);
    }
})();
