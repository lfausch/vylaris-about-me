import Alpine from 'alpinejs';
import Sortable from 'sortablejs';
import Webpass from '@laragear/webpass';

const csrf = () => document.querySelector('meta[name=csrf-token]')?.content;
const uid = () => Math.random().toString(36).slice(2, 12).padEnd(10, '0');
const clone = (v) => JSON.parse(JSON.stringify(v));

Alpine.data('builder', (initial) => ({
    schema: initial.schema,
    media: initial.media,
    components: initial.components,
    design: { layout: 'flow', width: 720, gap: 16, height: 1200, ...(initial.design || {}) },
    selected: initial.components[0]?.uid ?? null,
    tab: 'content',
    device: 'desktop',
    status: 'saved',
    error: '',
    history: [],
    index: 0,
    timer: null,
    applying: false,

    init() {
        this.components.forEach((c) => this.normalise(c));
        this.history = [this.serialise()];
        this.$watch('components', () => this.changed());
        this.$watch('design', () => this.changed());
        new Sortable(this.$refs.list, {
            animation: 180,
            handle: '[data-handle]',
            draggable: '[data-uid]',
            onEnd: () => {
                const order = [...this.$refs.list.querySelectorAll('[data-uid]')].map((el) => el.dataset.uid);
                this.components = order.map((id) => this.components.find((c) => c.uid === id));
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

    async save() {
        this.status = 'saving';
        try {
            const response = await fetch(initial.saveUrl, {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf() },
                body: this.serialise(),
            });
            if (!response.ok) throw new Error((await response.json()).message || response.statusText);
            this.status = 'saved';
            this.error = '';
            this.reload();
        } catch (e) {
            this.status = 'dirty';
            this.error = e.message;
        }
    },

    reload() { this.$refs.preview.contentWindow?.location.reload(); },

    get current() { return this.components.find((c) => c.uid === this.selected); },

    add(type) {
        const component = { uid: uid(), type, config: {}, style: {}, active: true };
        this.normalise(component);
        this.components.push(component);
        this.selected = component.uid;
        this.tab = 'content';
    },

    duplicate(c) {
        const copy = { ...clone(c), uid: uid() };
        this.components.splice(this.components.indexOf(c) + 1, 0, copy);
        this.selected = copy.uid;
    },

    remove(c) {
        this.components = this.components.filter((x) => x !== c);
        this.selected = this.components[0]?.uid ?? null;
    },

    addRow(name, fields) {
        this.current.config[name].push(Object.fromEntries(Object.entries(fields).map(([k, f]) => [
            k, f[0] === 'bool' ? k === 'active' : f[0] === 'select' ? f[2][0] : '',
        ])));
    },

    move(list, i, by) {
        const [row] = list.splice(i, 1);
        list.splice(i + by, 0, row);
    },

    // Free layout: drag blocks on a scaled canvas; x and w are percentages.
    drag(event, component) {
        const canvas = this.$refs.canvas.getBoundingClientRect();
        const scale = canvas.width / this.design.width;
        const start = { x: event.clientX, y: event.clientY, left: component.style.x ?? 0, top: component.style.y ?? 0 };
        this.selected = component.uid;
        const move = (e) => {
            const dx = ((e.clientX - start.x) / canvas.width) * 100;
            component.style.x = Math.round(Math.min(100 - (component.style.w ?? 100), Math.max(0, start.left + dx)));
            component.style.y = Math.round(Math.max(0, start.top + (e.clientY - start.y) / scale) / 8) * 8;
        };
        const stop = () => { window.removeEventListener('pointermove', move); window.removeEventListener('pointerup', stop); };
        window.addEventListener('pointermove', move);
        window.addEventListener('pointerup', stop);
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

// Copies formatted content, e.g. an e-mail signature. The selection based way
// also works where the clipboard API is missing (plain http).
window.copyRich = (element) => {
    const range = document.createRange();
    range.selectNodeContents(element);
    const selection = window.getSelection();
    selection.removeAllRanges();
    selection.addRange(range);
    document.execCommand('copy');
    selection.removeAllRanges();
};
