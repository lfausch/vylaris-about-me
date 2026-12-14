import Alpine from 'alpinejs';
import Sortable from 'sortablejs';
import Webpass from '@laragear/webpass';

const csrf = () => document.querySelector('meta[name=csrf-token]')?.content;
const uid = () => Math.random().toString(36).slice(2, 12).padEnd(10, '0');
const clone = (v) => JSON.parse(JSON.stringify(v));

// Which fields of a block are shown right away; the rest sits behind "more".
const MAIN_FIELDS = {
    header: ['avatar', 'name', 'description'],
    links: ['items'],
    social: ['items'],
    media: ['items', 'embed', 'layout'],
    text: ['heading', 'body', 'align'],
    contact: ['title', 'email', 'phone', 'form'],
    business: ['company', 'about', 'hours', 'services'],
    commerce: ['products', 'donation_url'],
    widget: ['mode', 'title'],
};
const WIDGET_FIELD = { countdown: 'target', calendar: 'events', poll: 'options', faq: 'faq' };
const MAIN_ROW_FIELDS = { links: ['title', 'url'], social: ['url'] };
const ICONS = ['bx-globe', 'bx-link', 'bx-envelope', 'bx-phone', 'bx-map', 'bx-calendar', 'bx-shopping-bag', 'bx-store', 'bx-heart', 'bx-star',
    'bx-camera', 'bx-music', 'bx-video', 'bx-microphone', 'bx-book', 'bx-briefcase', 'bx-code-alt', 'bx-file', 'bx-download', 'bx-coffee', 'bx-gift',
    'bxl-instagram', 'bxl-youtube', 'bxl-tiktok', 'bxl-linkedin', 'bxl-github', 'bxl-facebook', 'bxl-spotify', 'bxl-whatsapp', 'bxl-twitch', 'bxl-discord-alt'];

const NAMES = { github: 'GitHub', youtube: 'YouTube', linkedin: 'LinkedIn', tiktok: 'TikTok', whatsapp: 'WhatsApp', 'discord-alt': 'Discord' };
const host = (url) => { try { return new URL(url.includes('://') ? url : `https://${url}`).hostname.replace(/^www\./, ''); } catch { return ''; } };

Alpine.data('builder', (initial) => ({
    schema: initial.schema,
    media: initial.media,
    components: initial.components,
    design: { layout: 'flow', width: 720, gap: 16, height: 1200, ...(initial.design || {}) },
    icons: ICONS,
    open: initial.components.length === 1 ? initial.components[0].uid : null,
    tab: location.hash === '#settings' ? 'settings' : 'content',
    adding: false,
    removed: null,
    unpublished: initial.unpublished,
    status: 'saved',
    error: '',
    history: [],
    index: 0,
    timer: null,
    applying: false,
    queue: Promise.resolve(),

    init() {
        this.components.forEach((c) => this.normalise(c));
        this.history = [this.serialise()];
        this.$watch('components', () => this.changed());
        this.$watch('design', () => this.changed());
        new Sortable(this.$refs.list, {
            animation: 180,
            handle: '[data-handle]',
            draggable: '[data-uid]',
            onEnd: ({ item, oldIndex, oldDraggableIndex, newDraggableIndex }) => {
                // Put the element back and let Alpine move it, so both agree on the order.
                item.remove();
                this.$refs.list.insertBefore(item, this.$refs.list.children[oldIndex] ?? null);
                const list = [...this.components];
                list.splice(newDraggableIndex, 0, ...list.splice(oldDraggableIndex, 1));
                this.components = list;
            },
        });
        window.addEventListener('beforeunload', (e) => { if (this.status !== 'saved') e.preventDefault(); });
    },

    // PHP encodes empty maps as [], which would swallow new keys.
    normalise(c) {
        if (!c.config || Array.isArray(c.config)) c.config = {};
        if (!c.style || Array.isArray(c.style)) c.style = {};
        for (const [name, field] of Object.entries(this.schema[c.type]?.fields ?? {})) {
            if (c.config[name] === undefined || c.config[name] === null) {
                c.config[name] = field[0] === 'list' ? [] : field[0] === 'bool' ? false : field[0] === 'select' ? field[2][0] : '';
            }
        }
    },

    serialise() { return JSON.stringify({ components: this.components, design: this.design }); },

    changed() {
        if (this.applying) return;
        const state = this.serialise();
        if (state === this.history[this.index]) return;
        this.status = 'dirty';
        clearTimeout(this.timer);
        this.timer = setTimeout(() => {
            this.history = [...this.history.slice(0, this.index + 1), this.serialise()].slice(-60);
            this.index = this.history.length - 1;
            this.save();
        }, 600);
    },

    step(direction) {
        const next = this.index + direction;
        if (next < 0 || next >= this.history.length) return;
        this.index = next;
        this.applying = true;
        const state = JSON.parse(this.history[next]);
        this.components = state.components;
        this.design = state.design;
        this.$nextTick(() => { this.applying = false; this.save(); });
    },

    // One request after the other, so an older state never overwrites a newer one.
    save() {
        this.status = 'saving';
        const body = this.serialise();
        this.queue = this.queue.then(async () => {
            try {
                const response = await fetch(initial.saveUrl, {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf() },
                    body,
                });
                if (!response.ok) throw new Error((await response.json()).message || response.statusText);
                this.status = body === this.serialise() ? 'saved' : 'dirty';
                this.unpublished = true;
                this.error = '';
                window.dispatchEvent(new CustomEvent('preview-reload'));
            } catch (e) {
                this.status = 'dirty';
                this.error = e.message;
            }
        });
    },

    async upload(event, target, key) {
        const file = event.target.files[0];
        if (!file) return;
        const data = new FormData();
        data.append('file', file);
        this.status = 'saving';
        try {
            const response = await fetch(initial.uploadUrl, { method: 'POST', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf() }, body: data });
            const result = await response.json();
            if (!response.ok) throw new Error(result.message);
            this.media.unshift(result);
            target[key] = result.uuid;
            this.error = '';
        } catch (e) {
            this.status = 'saved';
            this.error = e.message;
        }
        event.target.value = '';
    },

    isImage(uuid) { return !!this.media.find((m) => m.uuid === uuid && m.mime.startsWith('image/')); },
    mediaName(uuid) { return this.media.find((m) => m.uuid === uuid)?.name ?? ''; },
    optionLabel(value) { return initial.options[value] ?? value; },
    platformName(value) { return value === 'custom' ? this.schema.social.label : NAMES[value] ?? value.replace(/^./, (c) => c.toUpperCase()); },

    title(c) { return c.config.title || c.config.heading || c.config.display_name || c.config.name || this.schema[c.type]?.label || c.type; },
    summary(c) {
        const items = c.config.items ?? c.config.products;
        const label = this.schema[c.type]?.label ?? '';
        if (c.type === 'links' || c.type === 'social') return `${label} · ${items.length}`;
        return this.title(c) === label ? (c.config.description || c.config.body || c.config.email || '') : label;
    },

    mainFields(c) {
        const all = Object.keys(this.schema[c.type]?.fields ?? {});
        const main = [...(MAIN_FIELDS[c.type] ?? all)];
        if (c.type === 'widget' && WIDGET_FIELD[c.config.mode]) main.push(WIDGET_FIELD[c.config.mode]);
        return main.filter((name) => all.includes(name));
    },
    extraFields(c) {
        // Fields of the other widget kinds would only confuse.
        if (c.type === 'widget') return [];
        const main = this.mainFields(c);
        return Object.keys(this.schema[c.type]?.fields ?? {}).filter((name) => !main.includes(name));
    },
    rowFields(c, name, main) {
        const keys = Object.keys(this.schema[c.type].fields[name][2]).filter((k) => k !== 'active' && !(c.type === 'social' && k === 'platform'));
        const first = MAIN_ROW_FIELDS[c.type] ?? keys;
        return keys.filter((k) => first.includes(k) === main);
    },
    rowTitle(c, row, i) {
        if (c.type === 'social') return row.label || this.platformName(row.platform);
        return row.title || row.name || row.label || row.q || row.day || host(row.url ?? '') || `${i + 1}.`;
    },

    show(tab) {
        this.tab = tab;
        history.replaceState(null, '', tab === 'settings' ? '#settings' : location.pathname);
    },

    toggle(uid) { this.open = this.open === uid ? null : uid; },

    // The first steps of a new page, ticked off as the content appears.
    filled(key) {
        if (key === 'links') return this.components.some((c) => (c.type === 'links' || c.type === 'social') && c.config.items.some((i) => i.url));
        return this.components.some((c) => c.type === 'header' && c.config[key]);
    },
    guide(key) {
        const type = key === 'links' ? 'links' : 'header';
        this.show('content');
        const found = this.components.find((c) => c.type === type);
        if (found) this.open = found.uid;
        else this.add(type);
        // The block renders its fields one tick after it opens.
        setTimeout(() => {
            const block = document.getElementById(`block-${this.open}`);
            block?.scrollIntoView({ behavior: 'smooth', block: 'center' });
            if (key === 'links') block?.querySelector('input[inputmode=url]')?.focus({ preventScroll: true });
        }, 80);
    },

    // A click into the preview opens the block that was clicked.
    picked(event) {
        const uid = event.origin === location.origin ? event.data?.block : null;
        if (!uid || !this.components.some((c) => c.uid === uid)) return;
        this.show('content');
        this.open = uid;
        this.$nextTick(() => document.getElementById(`block-${uid}`)?.scrollIntoView({ behavior: 'smooth', block: 'nearest' }));
    },

    add(type) {
        const component = { uid: uid(), type, config: {}, style: {}, active: true };
        this.normalise(component);
        this.components.push(component);
        this.adding = false;
        this.open = component.uid;
        this.$nextTick(() => document.getElementById(`block-${component.uid}`)?.scrollIntoView({ behavior: 'smooth', block: 'nearest' }));
    },

    duplicate(c) {
        const copy = { ...clone(c), uid: uid() };
        this.components.splice(this.components.indexOf(c) + 1, 0, copy);
        this.open = copy.uid;
    },

    remove(c) {
        const index = this.components.indexOf(c);
        this.removed = { block: clone(c), index };
        this.components.splice(index, 1);
        clearTimeout(this.removedTimer);
        this.removedTimer = setTimeout(() => { this.removed = null; }, 8000);
    },

    restore() {
        this.components.splice(this.removed.index, 0, this.removed.block);
        this.removed = null;
    },

    emptyRow(c, name) {
        return Object.fromEntries(Object.entries(this.schema[c.type].fields[name][2]).map(([k, f]) => [
            k, f[0] === 'bool' ? k === 'active' || k === 'new_tab' : f[0] === 'select' ? f[2][0] : '',
        ]));
    },

    addRow(c, name) { c.config[name].push(this.emptyRow(c, name)); },

    addLink(c, input) {
        const url = input.value.trim();
        if (!url) return;
        const domain = host(url);
        const brand = ICONS.find((icon) => icon.startsWith('bxl-') && domain.startsWith(icon.slice(4).replace('-alt', '') + '.'));
        const name = domain.split('.').slice(-2, -1)[0] ?? '';
        c.config.items.push({ ...this.emptyRow(c, 'items'), url, title: NAMES[name] ?? name.replace(/^./, (l) => l.toUpperCase()), icon: brand ?? '' });
        input.value = '';
    },

    addChannel(c, platform) { c.config.items.push({ ...this.emptyRow(c, 'items'), platform }); },

    move(list, i, by) {
        const [row] = list.splice(i, 1);
        list.splice(i + by, 0, row);
    },
}));

// Saves a whole form in the background whenever something in it changes.
Alpine.data('autosave', () => ({
    status: 'idle',
    error: '',
    queue: Promise.resolve(),
    save() {
        const form = this.$root;
        this.status = 'saving';
        this.queue = this.queue.then(async () => {
            try {
                const upload = !!this.$refs.upload?.files.length;
                const response = await fetch(form.action, { method: 'POST', headers: { Accept: 'application/json' }, body: new FormData(form) });
                if (!response.ok) throw new Error((await response.json()).message || response.statusText);
                if (upload) return window.location.reload();
                this.status = 'saved';
                window.dispatchEvent(new CustomEvent('preview-reload'));
            } catch (e) {
                this.status = 'error';
                this.error = e.message;
            }
        });
    },
}));

// A frame in the size of a real device, scaled down to the column it sits in.
Alpine.data('preview', () => ({
    device: 'mobile',
    scale: 0.7,
    get width() { return this.device === 'mobile' ? 390 : 1200; },
    get height() { return this.device === 'mobile' ? 780 : 1600; },
    init() {
        new ResizeObserver(() => this.fit()).observe(this.$refs.stage);
    },
    set(device) {
        this.device = device;
        this.fit();
    },
    fit() {
        const space = this.$refs.stage.clientWidth - 16;
        const tall = this.device === 'mobile' ? (window.innerHeight - 140) / 780 : 1;
        if (space > 0) this.scale = Math.min(space / this.width, Math.max(0.45, tall), 1);
    },
    reload() {
        const frame = this.$refs.frame;
        const top = frame.contentWindow?.scrollY ?? 0;
        frame.addEventListener('load', () => frame.contentWindow?.scrollTo(0, top), { once: true });
        frame.contentWindow?.location.reload();
    },
}));

// Turns the few things a provider shows into the address its sign-in needs.
Alpine.data('sso', (initial) => ({
    provider: initial.provider,
    issuer: initial.issuer,
    parts: { tenant: '', server: '', realm: '', domain: '', slug: '' },
    label: initial.label,
    trust: initial.trust,
    copied: false,
    testing: false,
    result: null,

    choose(provider, label) {
        this.provider = provider;
        if (!this.label || Object.values(initial.names).includes(this.label)) this.label = label;
        this.trust = provider === 'entra';
        this.result = null;
        this.build();
    },

    build() {
        const { tenant, server, realm, domain, slug } = this.parts;
        const base = (url) => (url.includes('://') ? url : `https://${url}`).replace(/\/+$/, '');
        const made = {
            entra: () => tenant && `https://login.microsoftonline.com/${tenant.trim()}/v2.0`,
            google: () => 'https://accounts.google.com',
            keycloak: () => server && realm && `${base(server.trim())}/realms/${realm.trim()}`,
            authentik: () => server && slug && `${base(server.trim())}/application/o/${slug.trim()}/`,
            okta: () => domain && base(domain.trim()),
        }[this.provider];
        if (made) this.issuer = made() || (this.provider === initial.provider ? initial.issuer : '');
    },

    async test() {
        this.testing = true;
        this.result = null;
        try {
            const response = await fetch('/admin/sso/test', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf() },
                body: JSON.stringify({ issuer: this.issuer }),
            });
            const data = await response.json();
            this.result = { ok: response.ok && data.ok, message: data.message };
        } catch (e) {
            this.result = { ok: false, message: e.message };
        }
        this.testing = false;
    },
}));

Alpine.data('workflow', (steps) => ({
    steps: steps ?? [],
    types: ['condition', 'delay', 'email', 'webhook', 'chat', 'notify'],
    blank(type) {
        return {
            condition: { type, field: 'email', op: 'contains', value: '', then: [], else: [] },
            delay: { type, minutes: 10 },
            email: { type, to: '', subject: '', body: '' },
            webhook: { type, url: '' },
            chat: { type, url: '', text: '' },
            notify: { type, title: '' },
        }[type];
    },
}));

Alpine.data('passkey', (mode) => ({
    supported: Webpass.isSupported(),
    busy: false,
    error: '',
    async run() {
        this.busy = true;
        this.error = '';
        const config = { headers: { 'X-CSRF-TOKEN': csrf() } };
        const result = mode === 'register'
            ? await Webpass.attest({ path: '/webauthn/register/options', ...config }, { path: '/webauthn/register', ...config })
            : await Webpass.assert({ path: '/webauthn/login/options', ...config }, { path: '/webauthn/login', ...config });
        this.busy = false;
        if (result.success) {
            window.location = mode === 'register' ? window.location.pathname : '/dashboard';
        } else {
            this.error = document.body.dataset.passkeyError;
        }
    },
}));

Alpine.data('notices', (initialCount) => ({
    count: initialCount,
    last: null,
    permission: 'Notification' in window ? Notification.permission : 'unsupported',
    init() { this.poll(); setInterval(() => this.poll(), 60000); },
    async ask() { this.permission = await Notification.requestPermission(); },
    async poll() {
        if (document.hidden && this.permission !== 'granted') return;
        const response = await fetch('/notifications/unread', { headers: { Accept: 'application/json' } });
        if (!response.ok) return;
        const { count, latest } = await response.json();
        this.count = count;
        if (latest && this.last !== null && latest.id > this.last && this.permission === 'granted') {
            new Notification(latest.title, { body: latest.body ?? '' });
        }
        this.last = latest?.id ?? this.last ?? 0;
    },
}));

// Near real time by polling, no websocket server required.
Alpine.data('live', () => ({
    visitors: null,
    events: [],
    init() { this.load(); setInterval(() => this.load(), 10000); },
    async load() {
        if (document.hidden) return;
        const response = await fetch('/analytics/live', { headers: { Accept: 'application/json' } });
        if (response.ok) Object.assign(this, await response.json());
    },
}));

document.addEventListener('submit', (event) => {
    const message = event.target.dataset.confirm;
    if (message && !window.confirm(message)) {
        event.preventDefault();
        return;
    }
    const button = event.submitter;
    if (button && !event.defaultPrevented) {
        button.insertAdjacentHTML('afterbegin', '<span class="spinner" aria-hidden="true"></span>');
        setTimeout(() => button.querySelector('.spinner')?.remove(), 8000);
    }
});

window.Alpine = Alpine;
Alpine.start();

// What the signature preview currently shows, without the parts switched off.
const visibleCopy = (element) => {
    const copy = element.cloneNode(true);
    copy.querySelectorAll('[style*="display: none"]').forEach((el) => el.remove());
    copy.querySelectorAll('template').forEach((el) => el.remove());
    [copy, ...copy.querySelectorAll('*')].forEach((el) => [...el.attributes].forEach((a) => { if (/^(x-|:|@)/.test(a.name)) el.removeAttribute(a.name); }));
    return copy;
};

// Copies formatted content, e.g. an e-mail signature. The selection based way
// also works where the clipboard API is missing (plain http).
window.copyRich = (element) => {
    const holder = document.createElement('div');
    holder.style.cssText = 'position:fixed;left:-9999px;top:0;background:#fff';
    holder.append(visibleCopy(element));
    document.body.append(holder);
    const range = document.createRange();
    range.selectNodeContents(holder);
    const selection = window.getSelection();
    selection.removeAllRanges();
    selection.addRange(range);
    document.execCommand('copy');
    selection.removeAllRanges();
    holder.remove();
};

// The source, for programs that take HTML (Thunderbird, many webmailers).
window.copyHtml = (element) => {
    const area = document.createElement('textarea');
    area.value = visibleCopy(element).innerHTML.replace(/\n\s*\n/g, '\n').trim();
    document.body.append(area);
    area.select();
    document.execCommand('copy');
    area.remove();
};
