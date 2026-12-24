// Shared interface behaviour: toasts, confirmation dialog, submit guard, route indicator,
// offline notice, command palette, shortcut help and small helpers. No framework needed.

const ui = (() => {
    try { return JSON.parse(document.body.dataset.ui || '{}'); } catch { return {}; }
})();
const t = (key, fallback = '') => ui[key] ?? fallback;
const reduced = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const isMac = /Mac|iPhone|iPad/.test(navigator.platform || '');
const modKey = isMac ? '\u2318' : t('key_ctrl', 'Strg');

const el = (tag, attrs = {}, ...children) => {
    const node = document.createElement(tag);
    for (const [key, value] of Object.entries(attrs)) {
        if (value === false || value === null || value === undefined) continue;
        if (key === 'class') node.className = value;
        else if (key === 'text') node.textContent = value;
        else node.setAttribute(key, value === true ? '' : value);
    }
    children.flat().forEach((child) => child && node.append(child));
    return node;
};
const icon = (name) => el('i', { class: `bx ${name}`, 'aria-hidden': 'true' });

/* ---------- Toasts ---------- */

const TOAST_ICONS = { success: 'bx-check-circle', error: 'bx-error-circle', warning: 'bx-error', info: 'bx-info-circle' };
const MAX_TOASTS = 4;

export function toast(message, { type = 'info', timeout, action } = {}) {
    const host = document.getElementById('toasts');
    if (!host || !message) return null;
    while (host.children.length >= MAX_TOASTS) host.firstElementChild.remove();

    // Errors stay until they are closed, everything else leaves after a while.
    let remaining = timeout ?? { success: 5000, info: 6000, warning: 9000, error: 0 }[type] ?? 6000;
    const item = el('div', { class: 'toast-item', 'data-type': type, role: type === 'error' ? 'alert' : 'status' });
    const body = el('div', { class: 'min-w-0 flex-1' }, el('div', { class: 'break-words', text: message }));
    item.append(icon(TOAST_ICONS[type] ?? TOAST_ICONS.info), body);

    let timer;
    const close = () => {
        clearTimeout(timer);
        item.classList.add('leaving');
        setTimeout(() => item.remove(), reduced() ? 0 : 220);
    };
    if (action) {
        const run = el('button', { type: 'button', class: 'btn btn-sm mt-2', text: action.label });
        run.addEventListener('click', () => { action.run(); close(); });
        body.append(run);
    }
    const dismiss = el('button', { type: 'button', class: 'cursor-pointer text-muted hover:text-ink', 'aria-label': t('close', 'Schliessen') }, icon('bx-x'));
    dismiss.classList.add('text-lg');
    dismiss.addEventListener('click', close);
    item.append(dismiss);

    if (remaining > 0) {
        item.append(el('span', { class: 'toast-timer', style: `--ms:${remaining}ms`, 'aria-hidden': 'true' }));
        let started = Date.now();
        const start = () => { started = Date.now(); timer = setTimeout(close, remaining); };
        const pause = () => { clearTimeout(timer); remaining -= Date.now() - started; };
        item.addEventListener('mouseenter', pause);
        item.addEventListener('mouseleave', start);
        item.addEventListener('focusin', pause);
        item.addEventListener('focusout', start);
        start();
    }
    host.append(item);
    return item;
}
window.toast = toast;

// Flash messages from the server arrive as hidden elements and become toasts.
document.querySelectorAll('[data-toast]').forEach((node) => {
    toast(node.textContent.trim(), { type: node.dataset.toast });
    node.remove();
});

/* ---------- Dialogs ---------- */

let confirmBox;
function confirmDialog({ title, message, label, danger }) {
    if (!confirmBox) {
        const heading = el('h2', { id: 'confirm-title', class: 'text-base font-semibold' });
        const text = el('p', { id: 'confirm-text', class: 'mt-1 text-sm text-muted' });
        const mark = el('span', { class: 'state-icon !mb-0 !size-11 shrink-0 !text-2xl' }, icon('bx-help-circle'));
        const cancel = el('button', { type: 'submit', value: 'cancel', class: 'btn' });
        const ok = el('button', { type: 'submit', value: 'ok', class: 'btn' });
        const form = el('form', { method: 'dialog', class: 'p-6' },
            el('div', { class: 'flex gap-4' }, mark, el('div', { class: 'min-w-0' }, heading, text)),
            el('div', { class: 'mt-6 flex justify-end gap-2' }, cancel, ok));
        const dialog = el('dialog', { class: 'ui-dialog', 'aria-labelledby': 'confirm-title', 'aria-describedby': 'confirm-text' }, form);
        dialog.addEventListener('click', (event) => { if (event.target === dialog) dialog.close('cancel'); });
        document.body.append(dialog);
        confirmBox = { dialog, heading, text, mark, cancel, ok };
    }
    const box = confirmBox;
    box.heading.textContent = title;
    box.text.textContent = message;
    box.cancel.textContent = t('cancel', 'Abbrechen');
    box.ok.textContent = label;
    box.ok.className = `btn ${danger ? 'btn-danger' : 'btn-primary'}`;
    box.mark.dataset.tone = danger ? 'error' : '';
    box.mark.style.color = danger ? 'var(--bad)' : '';
    box.mark.firstElementChild.className = `bx ${danger ? 'bx-error' : 'bx-help-circle'}`;
    box.dialog.returnValue = 'cancel';
    box.dialog.showModal();
    // Destructive actions start on "cancel", so Enter cannot delete by accident.
    (danger ? box.cancel : box.ok).focus();
    return new Promise((resolve) => box.dialog.addEventListener('close', () => resolve(box.dialog.returnValue === 'ok'), { once: true }));
}
window.confirmDialog = confirmDialog;

/* ---------- Submit guard, confirmation, route indicator ---------- */

const routeBar = document.getElementById('route-bar');
let routeTimer;
let routeReset;
const routeStart = () => {
    clearTimeout(routeTimer);
    // Quick navigations never flash the bar.
    routeTimer = setTimeout(() => routeBar?.classList.add('on'), 250);
    clearTimeout(routeReset);
    routeReset = setTimeout(routeStop, 15000);
};
const routeStop = () => { clearTimeout(routeTimer); routeBar?.classList.remove('on'); };
window.addEventListener('pageshow', routeStop);

document.addEventListener('click', (event) => {
    const link = event.target.closest?.('a[href]');
    if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    if (link.target && link.target !== '_self') return;
    if (link.hasAttribute('download') || link.dataset.noRoute !== undefined) return;
    const url = new URL(link.href, location.href);
    if (url.origin !== location.origin || (url.pathname === location.pathname && url.search === location.search)) return;
    routeStart();
});

const SUBMIT_RESET_MS = 12000;
let dirty = new Set();

const resetForm = (form, buttons, submitter) => {
    delete form.dataset.submitting;
    buttons.forEach((button) => { button.disabled = false; });
    if (!submitter) return;
    submitter.removeAttribute('aria-busy');
    submitter.querySelector(':scope > .spinner')?.remove();
    if (submitter.dataset.originalLabel) {
        const label = [...submitter.childNodes].reverse().find((node) => node.nodeType === 3 && node.textContent.trim());
        if (label) label.textContent = submitter.dataset.originalLabel;
        delete submitter.dataset.originalLabel;
    }
};

document.addEventListener('submit', async (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement)) return;

    if (form.dataset.confirmed) {
        delete form.dataset.confirmed;
    } else if (form.dataset.confirm && !event.defaultPrevented) {
        event.preventDefault();
        const submitter = event.submitter;
        const danger = form.dataset.confirmDanger !== undefined
            || form.querySelector('input[name=_method][value=DELETE]') !== null
            || submitter?.classList.contains('btn-danger');
        const accepted = await confirmDialog({
            title: form.dataset.confirmTitle || (danger ? t('confirm_danger_title', 'Wirklich löschen?') : t('confirm_title', 'Bitte bestätigen')),
            message: form.dataset.confirm,
            label: form.dataset.confirmLabel || (danger ? t('delete', 'Löschen') : t('confirm', 'Bestätigen')),
            danger,
        });
        if (accepted) {
            form.dataset.confirmed = '1';
            form.requestSubmit(submitter ?? undefined);
        }
        return;
    }

    if (event.defaultPrevented) return;
    dirty.delete(form);
    if (form.dataset.submitting) {
        event.preventDefault();
        return;
    }
    if (form.target && form.target !== '_self') return;

    form.dataset.submitting = '1';
    if ((form.method || 'get').toLowerCase() !== 'get') routeStart();
    const submitter = event.submitter ?? null;
    const buttons = [...form.querySelectorAll('button:not([type=button]), input[type=submit]')];
    // Disabled one tick later: a disabled submitter would drop its name and value from the request.
    setTimeout(() => {
        buttons.forEach((button) => { button.disabled = true; });
        if (submitter && submitter.dataset.noSpinner === undefined) {
            submitter.setAttribute('aria-busy', 'true');
            submitter.insertAdjacentHTML('afterbegin', '<span class="spinner" aria-hidden="true"></span>');
            if (submitter.dataset.loadingLabel) {
                const label = [...submitter.childNodes].reverse().find((node) => node.nodeType === 3 && node.textContent.trim());
                if (label) { submitter.dataset.originalLabel = label.textContent; label.textContent = ` ${submitter.dataset.loadingLabel}`; }
            }
        }
    }, 0);
    // Downloads never leave the page, so the form must come back by itself.
    setTimeout(() => {
        resetForm(form, buttons, submitter);
        routeStop();
    }, SUBMIT_RESET_MS);
    window.addEventListener('pageshow', (e) => { if (e.persisted) resetForm(form, buttons, submitter); }, { once: true });
});

/* ---------- Unsaved changes ---------- */

document.addEventListener('input', (event) => {
    const form = event.target.form;
    if (form?.hasAttribute('data-guard')) {
        dirty.add(form);
        if (!document.title.startsWith('\u2022 ')) document.title = `\u2022 ${document.title}`;
    }
    const field = event.target;
    if (field.matches?.('textarea.input:not([data-fixed])')) autosize(field);
    if (field.dataset?.counter) updateCounter(field);
});
window.addEventListener('beforeunload', (event) => {
    if (dirty.size) { event.preventDefault(); event.returnValue = ''; }
});

/* ---------- Fields: grow textareas, count characters, focus the first error ---------- */

function autosize(field) {
    field.style.height = 'auto';
    field.style.height = `${Math.min(field.scrollHeight + 2, window.innerHeight * 0.6)}px`;
}
function updateCounter(field) {
    const output = document.getElementById(field.dataset.counter);
    if (!output) return;
    const max = Number(field.getAttribute('maxlength'));
    output.textContent = `${field.value.length} / ${max}`;
    output.dataset.near = field.value.length >= max * 0.9 ? '1' : '';
    output.classList.toggle('text-red-400', field.value.length >= max * 0.9);
}
document.querySelectorAll('textarea.input:not([data-fixed])').forEach(autosize);
document.querySelectorAll('.input[maxlength]').forEach((field, index) => {
    if (field.type === 'password' || Number(field.getAttribute('maxlength')) < 20) return;
    const output = el('div', { id: `counter-${index}`, class: 'mt-1 text-right text-xs text-muted', 'aria-hidden': 'true' });
    field.dataset.counter = output.id;
    field.insertAdjacentElement('afterend', output);
    updateCounter(field);
});
const firstInvalid = document.querySelector('[aria-invalid=true]');
if (firstInvalid) {
    firstInvalid.scrollIntoView({ block: 'center', behavior: reduced() ? 'auto' : 'smooth' });
    firstInvalid.focus({ preventScroll: true });
}

/* ---------- Connection ---------- */

const offline = document.getElementById('offline');
const syncOnline = (announce) => {
    if (!offline) return;
    const wasOffline = !offline.hidden;
    offline.hidden = navigator.onLine;
    if (announce && navigator.onLine && wasOffline) toast(t('online_again', 'Die Verbindung ist wieder da.'), { type: 'success' });
};
window.addEventListener('offline', () => syncOnline(false));
window.addEventListener('online', () => syncOnline(true));
syncOnline(false);

/* ---------- Back to top ---------- */

if (document.querySelector('main')) {
    const top = el('button', { type: 'button', id: 'to-top', class: 'btn btn-sm !rounded-full !p-2.5', hidden: true, 'aria-label': t('to_top', 'Nach oben') }, icon('bx-chevron-up'));
    top.firstElementChild.classList.add('text-xl');
    top.addEventListener('click', () => window.scrollTo({ top: 0 }));
    document.body.append(top);
    let ticking = false;
    window.addEventListener('scroll', () => {
        if (ticking) return;
        ticking = true;
        requestAnimationFrame(() => { top.hidden = window.scrollY < 800; ticking = false; });
    }, { passive: true });
}

/* ---------- Command palette and shortcut help ---------- */

const sidebar = document.querySelector('aside');
const RECENT_KEY = 'ui.recent';
const readRecent = () => { try { return JSON.parse(localStorage.getItem(RECENT_KEY) || '[]'); } catch { return []; } };

if (sidebar) {
    try {
        const title = document.title.split(' \u00b7 ')[0];
        const list = readRecent().filter((item) => item.href !== location.pathname);
        list.unshift({ href: location.pathname, title });
        localStorage.setItem(RECENT_KEY, JSON.stringify(list.slice(0, 6)));
    } catch { /* storage may be unavailable */ }
}

const collectEntries = () => {
    const entries = [];
    let group = '';
    sidebar?.querySelectorAll('.label, a.nav-link[href]').forEach((node) => {
        if (node.classList.contains('label')) { group = node.textContent.trim(); return; }
        const label = node.textContent.replace(/\s+/g, ' ').trim();
        if (!label) return;
        entries.push({ label, group, href: node.href, icon: node.querySelector('i')?.className.match(/bx-[\w-]+/)?.[0] ?? 'bx-chevron-right' });
    });
    const logout = document.querySelector('form[action="/logout"]');
    const extras = [
        { label: t('theme', 'Hell oder dunkel'), icon: 'bx-adjust', run: () => document.querySelector('[data-mode-toggle]')?.click() },
        { label: t('shortcuts_title', 'Tastenkürzel'), icon: 'bx-command', run: () => openHelp() },
    ];
    if (logout) extras.push({ label: t('logout', 'Abmelden'), icon: 'bx-log-out', run: () => logout.requestSubmit() });
    return [...entries, ...extras.map((item) => ({ ...item, group: t('palette_actions', 'Aktionen') }))];
};

let palette;
function buildPalette() {
    const input = el('input', {
        type: 'text', class: 'input !rounded-b-none !border-0 !border-b !border-line !bg-transparent !py-4 !text-base', autocomplete: 'off', spellcheck: 'false',
        role: 'combobox', 'aria-expanded': 'true', 'aria-controls': 'palette-list', 'aria-label': t('palette_label', 'Befehle und Seiten'), placeholder: t('palette_placeholder', 'Seite oder Aktion suchen'),
    });
    const list = el('ul', { id: 'palette-list', role: 'listbox', class: 'max-h-[50vh] overflow-y-auto p-2', 'aria-label': t('palette_label', 'Befehle und Seiten') });
    const hint = el('div', { class: 'flex flex-wrap items-center gap-3 border-t border-line px-4 py-2 text-xs text-muted' },
        el('span', {}, el('span', { class: 'kbd', text: '\u2191' }), ' ', el('span', { class: 'kbd', text: '\u2193' }), ` ${t('sc_move', 'wählen')}`),
        el('span', {}, el('span', { class: 'kbd', text: '\u21b5' }), ` ${t('sc_open', 'öffnen')}`),
        el('span', {}, el('span', { class: 'kbd', text: 'Esc' }), ` ${t('sc_close', 'schliessen')}`));
    const dialog = el('dialog', { class: 'ui-dialog ui-palette', 'aria-label': t('palette_label', 'Befehle und Seiten') }, input, list, hint);
    dialog.addEventListener('click', (event) => { if (event.target === dialog) dialog.close(); });
    document.body.append(dialog);

    let entries = [];
    let shown = [];
    let active = 0;
    const select = (index) => {
        active = (index + shown.length) % Math.max(shown.length, 1);
        list.querySelectorAll('[role=option]').forEach((node, i) => {
            node.setAttribute('aria-selected', i === active ? 'true' : 'false');
            if (i === active) { input.setAttribute('aria-activedescendant', node.id); node.scrollIntoView({ block: 'nearest' }); }
        });
    };
    const go = (entry) => {
        dialog.close();
        if (entry.run) entry.run();
        else if (entry.href) { routeStart(); location.href = entry.href; }
    };
    const render = () => {
        const query = input.value.trim().toLowerCase();
        const words = query.split(/\s+/).filter(Boolean);
        shown = [];
        if (!words.length) {
            const recent = readRecent().filter((item) => item.href !== location.pathname).map((item) => ({ label: item.title, href: item.href, icon: 'bx-history', group: t('palette_recent', 'Zuletzt besucht') }));
            shown = [...recent, ...entries];
        } else {
            shown = entries
                .map((entry) => ({ entry, text: `${entry.label} ${entry.group}`.toLowerCase() }))
                .filter(({ text }) => words.every((word) => text.includes(word)))
                .sort((a, b) => Number(b.entry.label.toLowerCase().startsWith(words[0])) - Number(a.entry.label.toLowerCase().startsWith(words[0])))
                .map(({ entry }) => entry);
        }
        list.replaceChildren();
        if (!shown.length) {
            list.append(el('li', { class: 'px-3 py-6 text-center text-sm text-muted', text: t('palette_empty', 'Nichts gefunden.') }));
            return;
        }
        let lastGroup = null;
        shown.forEach((entry, index) => {
            if (entry.group !== lastGroup) {
                lastGroup = entry.group;
                if (entry.group) list.append(el('li', { role: 'presentation', class: 'label !mb-0 px-3 pt-3 pb-1', text: entry.group }));
            }
            const row = el('li', { id: `palette-${index}`, role: 'option', 'aria-selected': 'false', class: 'palette-item flex cursor-pointer items-center gap-3 rounded-xl px-3 py-2 text-sm' }, icon(entry.icon), el('span', { class: 'truncate', text: entry.label }));
            row.addEventListener('click', () => go(entry));
            row.addEventListener('mousemove', () => { if (active !== index) select(index); });
            list.append(row);
        });
        select(0);
    };
    input.addEventListener('input', render);
    input.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowDown') { event.preventDefault(); select(active + 1); }
        else if (event.key === 'ArrowUp') { event.preventDefault(); select(active - 1); }
        else if (event.key === 'Enter' && shown[active]) { event.preventDefault(); go(shown[active]); }
    });
    return {
        open() {
            entries = collectEntries();
            input.value = '';
            render();
            dialog.showModal();
            input.focus();
        },
        dialog,
    };
}

function openPalette() {
    if (!sidebar) return;
    palette ??= buildPalette();
    if (!palette.dialog.open) palette.open();
}

let helpBox;
function openHelp() {
    if (!helpBox) {
        const row = (keys, text) => el('div', { class: 'flex items-center justify-between gap-4 py-2' }, el('span', { class: 'text-sm', text }), el('span', { class: 'flex shrink-0 gap-1' }, keys.map((key) => el('span', { class: 'kbd', text: key }))));
        const close = el('button', { type: 'button', class: 'btn', text: t('close', 'Schliessen') });
        const body = el('div', { class: 'p-6' },
            el('h2', { class: 'mb-2 text-base font-semibold', text: t('shortcuts_title', 'Tastenkürzel') }),
            el('div', { class: 'divide-y divide-[var(--line)]' },
                sidebar ? row([modKey, 'K'], t('palette_label', 'Befehle und Seiten')) : null,
                sidebar ? row(['/'], t('sc_search', 'Suche öffnen')) : null,
                row(['?'], t('shortcuts_title', 'Tastenkürzel')),
                row(['Esc'], t('sc_close_any', 'Dialog oder Menü schliessen'))),
            el('div', { class: 'mt-4 flex justify-end' }, close));
        helpBox = el('dialog', { class: 'ui-dialog', 'aria-label': t('shortcuts_title', 'Tastenkürzel') }, body);
        helpBox.addEventListener('click', (event) => { if (event.target === helpBox) helpBox.close(); });
        close.addEventListener('click', () => helpBox.close());
        document.body.append(helpBox);
    }
    if (!helpBox.open) helpBox.showModal();
}
window.openPalette = openPalette;

document.addEventListener('keydown', (event) => {
    const target = event.target;
    const typing = target instanceof HTMLElement && (target.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test(target.tagName));
    if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
        event.preventDefault();
        openPalette();
    } else if (!typing && !event.ctrlKey && !event.metaKey && !event.altKey) {
        if (event.key === '/' && sidebar) { event.preventDefault(); openPalette(); }
        else if (event.key === '?') { event.preventDefault(); openHelp(); }
    }
});
document.querySelectorAll('[data-open-palette]').forEach((button) => button.addEventListener('click', openPalette));
document.querySelectorAll('[data-open-shortcuts]').forEach((button) => button.addEventListener('click', openHelp));
