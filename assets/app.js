'use strict';

const selection = document.querySelector('[data-selection]');
if (selection) {
    const master = selection.querySelector('[data-all]');
    const rows = [...selection.querySelectorAll('input[name="ids[]"]')];
    const count = selection.querySelector('[data-count]');
    const buttons = selection.querySelectorAll('[data-selected]');
    const otherPages = selection.querySelector('[data-other-pages]');
    const limitMessage = selection.querySelector('[data-selection-limit]');
    const csrf = selection.querySelector('input[name="csrf"]').value;
    const storageKey = 'woopanel:selected-orders';
    const maxSelected = 100;
    const pageIds = new Set(rows.map(row => row.value));
    const selected = new Set();
    try {
        const saved = JSON.parse(sessionStorage.getItem(storageKey));
        if (saved?.csrf === csrf && Array.isArray(saved.ids)) {
            for (const id of saved.ids.slice(0, maxSelected)) {
                if (typeof id === 'string' && /^[1-9]\d*$/.test(id)) {
                    selected.add(id);
                }
            }
        }
    } catch {
        // Selection remains available for the current page if browser storage is disabled.
    }
    const update = () => {
        count.textContent = selected.size;
        let visibleCount = 0;
        for (const row of rows) {
            row.checked = selected.has(row.value);
            visibleCount += Number(row.checked);
        }
        master.checked = rows.length > 0 && visibleCount === rows.length;
        master.indeterminate = visibleCount > 0 && visibleCount < rows.length;
        for (const button of buttons) {
            button.disabled = selected.size === 0;
        }
        otherPages.replaceChildren();
        for (const id of selected) {
            if (!pageIds.has(id)) {
                const field = document.createElement('input');
                field.type = 'hidden';
                field.name = 'ids[]';
                field.value = id;
                otherPages.append(field);
            }
        }
        try {
            sessionStorage.setItem(storageKey, JSON.stringify({ csrf, ids: [...selected] }));
        } catch {
            // Browser storage is optional.
        }
    };
    const setChecked = (row, checked) => {
        if (!checked) {
            selected.delete(row.value);
        } else if (selected.has(row.value) || selected.size < maxSelected) {
            selected.add(row.value);
        } else {
            limitMessage.hidden = false;
        }
    };
    selection.addEventListener('change', event => {
        limitMessage.hidden = true;
        if (event.target === master) {
            for (const row of rows) {
                setChecked(row, master.checked);
            }
        } else if (rows.includes(event.target)) {
            setChecked(event.target, event.target.checked);
        }
        update();
    });
    selection.querySelector('[data-clear]').addEventListener('click', () => {
        selected.clear();
        limitMessage.hidden = true;
        update();
    });
    update();
}

const picker = document.querySelector('[data-choice-picker]');
if (picker) {
    const summary = picker.querySelector('summary');
    const search = picker.querySelector('[data-filter-options]');
    const items = [...picker.querySelectorAll('.choice-item')];
    const choices = items.map(item => item.querySelector('input'));
    const close = () => {
        picker.open = false;
        summary.focus();
    };
    const update = () => {
        const count = choices.filter(choice => choice.checked).length;
        picker.querySelector('[data-choice-value]').textContent = count ? count + ' انتخاب‌شده' : 'همهٔ گزینه‌ها';
    };
    search.addEventListener('input', () => {
        const query = search.value.trim().toLocaleLowerCase();
        for (const item of items) {
            item.hidden = !item.textContent.toLocaleLowerCase().includes(query);
        }
        picker.querySelector('[data-choice-empty]').hidden = items.some(item => !item.hidden);
    });
    picker.addEventListener('change', update);
    picker.querySelector('[data-choice-close]').addEventListener('click', close);
    picker.querySelector('[data-choice-clear]').addEventListener('click', () => {
        choices.forEach(choice => { choice.checked = false; });
        update();
    });
    picker.addEventListener('keydown', event => {
        if (event.key === 'Escape' && picker.open) {
            event.preventDefault();
            close();
        }
    });
    search.addEventListener('keydown', event => {
        if (event.key === 'Enter') {
            event.preventDefault();
        }
    });
    document.addEventListener('pointerdown', event => {
        if (picker.open && !picker.contains(event.target)) {
            picker.open = false;
        }
    });
}

if (document.querySelector('[data-auto-print]')) {
    window.addEventListener('load', () => window.print(), { once: true });
}
