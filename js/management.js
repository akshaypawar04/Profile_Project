(() => {
    'use strict';
    const navigation = document.querySelector('#admin-links');
    const menu = document.querySelector('.admin-menu-toggle');
    const collapse = document.querySelector('.admin-collapse');
    if (collapse) {
        collapse.hidden = false;
        collapse.addEventListener('click', () => {
            const compact = document.querySelector('.admin-layout').classList.toggle('compact');
            collapse.setAttribute('aria-expanded', String(!compact));
            collapse.setAttribute('aria-label', compact ? 'Expand sidebar' : 'Collapse sidebar');
        });
    }
    document.querySelector('[data-print]')?.addEventListener('click', () => window.print());
    if (navigation && menu) {
        const mobile = window.matchMedia('(max-width: 990px)');
        const update = open => {
            menu.hidden = !mobile.matches;
            menu.setAttribute('aria-expanded', String(open));
            navigation.hidden = mobile.matches && !open;
            menu.firstElementChild.className = open ? 'fa fa-times' : 'fa fa-bars';
        };
        update(false);
        mobile.addEventListener('change', () => update(false));
        menu.addEventListener('click', () => update(navigation.hidden));
        document.addEventListener('keydown', e => {
            if (mobile.matches && !navigation.hidden && e.key === 'Escape') {
                update(false);
                menu.focus();
            }
        });
        const closeOutside = e => {
            if (mobile.matches && !e.target.closest('.admin-sidebar')) update(false);
        };
        document.addEventListener('click', closeOutside);
        document.addEventListener('focusin', closeOutside);
    }

    const reveal = document.querySelector('[data-password]');
    if (reveal) {
        reveal.hidden = false;
        const input = document.getElementById(reveal.getAttribute('aria-controls'));
        reveal.addEventListener('click', () => {
            const open = input.type === 'password';
            input.type = open ? 'text' : 'password';
            reveal.setAttribute('aria-label', open ? 'Hide password' : 'Show password');
            reveal.setAttribute('aria-pressed', String(open));
            reveal.firstElementChild.className = open ? 'fa fa-eye-slash' : 'fa fa-eye';
        });
    }

    document.querySelectorAll('.staff-preview, .table img').forEach(image => {
        const useFallback = () => {
            image.src = '../images/monogram.svg';
            image.alt = 'Image unavailable';
            image.style.objectFit = 'contain';
            image.style.background = 'var(--field)';
        };
        if (image.complete && image.naturalWidth === 0) useFallback();
        else image.addEventListener('error', useFallback, {once: true});
    });

    // Preserve table header relationships and native inputs when rows reflow on phones.
    document.querySelectorAll('.ce-admin-table-wrap table').forEach(table => {
        if (!table.tHead || !table.tBodies.length) return;
        const wrap = table.parentElement;
        const updateScroll = () => {
            if (wrap.scrollWidth > wrap.clientWidth + 1) {
                wrap.tabIndex = 0;
                wrap.setAttribute('role','region');
                wrap.setAttribute('aria-label', (table.caption?.textContent || document.querySelector('h1')?.textContent || 'Table') + ' – scroll for more columns');
            } else {
                wrap.removeAttribute('tabindex');
                wrap.removeAttribute('role');
                wrap.removeAttribute('aria-label');
            }
        };
        if (window.ResizeObserver) {
            const observer = new ResizeObserver(updateScroll);
            observer.observe(wrap);
            observer.observe(table);
        } else updateScroll();
        const headings = Array.from(table.tHead.rows[0].cells, th => th.textContent.trim());
        for (const row of table.tBodies[0].rows) {
            if (row.cells.length !== headings.length) continue;
            for (const cell of row.cells) {
                cell.dataset.label = headings[cell.cellIndex];
                const content = document.createElement('div');
                content.append(...cell.childNodes);
                cell.append(content);
            }
        }
        table.classList.add('mobile-ready');
    });

    // Only search the records already visible to this administrator.
    document.querySelectorAll('[data-search],[data-filter]').forEach(section => {
        const rows = Array.from(section.querySelectorAll('tbody tr')).filter(row => row.cells.length > 1);
        if (!rows.length) return;
        const controls = document.createElement('div');
        controls.className = 'staff-search';
        const input = document.createElement('input');
        if (section.dataset.search) {
            input.type = 'search';
            input.placeholder = section.dataset.search;
            const label = document.createElement('label');
            input.setAttribute('aria-label', section.dataset.search);
            label.append(input);
            controls.append(label);
        }
        const select = document.createElement('select');
        if (section.dataset.filter) {
            select.setAttribute('aria-label', 'Filter by ' + section.dataset.filter);
            select.add(new Option(section.dataset.filter + ' · All', ''));
            const values = new Set(rows.map(row => row.dataset.value).filter(Boolean));
            if (section.dataset.selected) values.add(section.dataset.selected);
            [...values].sort().forEach(value => select.add(new Option(value, value)));
            select.value = section.dataset.selected || '';
            controls.append(select);
        }
        const count = document.createElement('p');
        count.setAttribute('role', 'status');
        controls.append(count);
        section.before(controls);
        const index = rows.map(row => {
            const copy = row.cloneNode(true);
            copy.querySelectorAll('form,details').forEach(field => field.remove());
            return copy.textContent.toLowerCase();
        });
        const filter = () => {
            const query = input.value.trim().toLowerCase();
            let matched = 0;
            rows.forEach((row, i) => {
                row.hidden = (select.value && row.dataset.value !== select.value) || !index[i].includes(query);
                if (!row.hidden) matched++;
            });
            count.textContent = matched ? matched + ' of ' + rows.length + ' shown' : 'No matches. Try a different filter.';
            section.hidden = !matched;
        };
        input.addEventListener('input', filter);
        select.addEventListener('change', filter);
        filter();
    });
})();
