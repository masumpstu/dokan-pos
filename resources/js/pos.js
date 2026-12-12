// POS for Sell and Buy. Totals mirror app/Services/InvoiceCalculator.php — the server recalculates everything on save.
const r2 = (v) => Math.round((Number(v) + Number.EPSILON) * 100) / 100;
const num = (v) => Number(window.toEnDigits(v)) || 0;
const uuid = () => (crypto.randomUUID ? crypto.randomUUID() : 'x' + Date.now() + Math.random().toString(16).slice(2));

export function pos(cfg) {
    return {
        mode: cfg.mode, products: cfg.products, categories: cfg.categories, edit: cfg.edit,
        shopId: cfg.shopId, allowNegative: cfg.allowNegative, csrf: cfg.csrf, urls: cfg.urls,
        q: '', cat: '', tier: 'retail', cart: [], variantPick: null,
        discount_type: 'amount', discount_value: 0, vat_percent: cfg.vat || 0, shipping: 0,
        payOpen: false, payment_type: 'cash', paid: '', payment_ref: '', note: '', invoice_date: '',
        contact: null, contactQ: '', contactResults: [], addContact: false, newContact: { name: '', phone: '' },
        saving: false, error: '', result: null, queue: [], online: navigator.onLine, cartOpen: false,

        init() {
            if (this.edit) this.loadEdit();
            this.queueKey = 'pos_queue_' + this.shopId;
            try { this.queue = JSON.parse(localStorage.getItem(this.queueKey) || '[]'); } catch (e) { this.queue = []; }
            window.addEventListener('online', () => { this.online = true; this.sync(); });
            window.addEventListener('offline', () => (this.online = false));
            window.addEventListener('scanned', (e) => this.byCode(e.detail));
            window.addEventListener('keydown', (e) => {
                if (e.key === 'F2') { e.preventDefault(); this.$refs.search?.focus(); }
                if (e.key === 'F9' && this.cart.length) { e.preventDefault(); this.openPay(); }
            });
            if (this.online) this.sync();
            this.$watch('payment_type', () => { if (this.payment_type === 'due') this.paid = 0; });
        },
        loadEdit() {
            const e = this.edit;
            this.cart = e.items.map((i) => ({ ...i, key: i.product_id + ':' + (i.variant_id || 0) }));
            Object.assign(this, { discount_type: e.discount_type, discount_value: e.discount_value, vat_percent: e.vat_percent, shipping: e.shipping,
                payment_type: e.payment_type, paid: e.paid, payment_ref: e.payment_ref || '', note: e.note || '', invoice_date: e.invoice_date, contact: e.contact });
        },
        get filtered() {
            const q = window.toEnDigits(this.q).trim().toLowerCase();
            return this.products.filter((p) => (!this.cat || p.category_id == this.cat) &&
                (!q || p.name.toLowerCase().includes(q) || (p.barcode || '') === q || p.variants.some((v) => (v.barcode || '') === q))).slice(0, 120);
        },
        priceOf(p, v) {
            if (this.mode === 'purchase') return v ? v.purchase_price : p.purchase_price;
            if (v) return v.sale_price;
            return this.tier === 'wholesale' ? p.wholesale_price : p.sale_price;
        },
        pick(p) {
            if (p.variants.length) { this.variantPick = p; return; }
            this.add(p, null);
        },
        add(p, v, qty = 1) {
            const key = p.id + ':' + (v ? v.id : 0);
            const ex = this.cart.find((i) => i.key === key);
            if (ex) { ex.qty = r2(num(ex.qty) + qty); this.flash(ex); }
            else this.cart.unshift({ key, product_id: p.id, variant_id: v ? v.id : null, name: p.name + (v ? ' - ' + v.name : ''), unit: p.unit,
                qty, unit_price: this.priceOf(p, v), discount: 0, vat: this.mode === 'sale' ? p.vat : 0, stock: v ? v.stock : p.stock,
                track_stock: p.track_stock, new_sale_price: null, sale_price: v ? v.sale_price : p.sale_price });
            this.variantPick = null;
            this.error = '';
            if (navigator.vibrate) navigator.vibrate(30);
        },
        flash(item) { item._f = true; setTimeout(() => (item._f = false), 300); },
        byCode(code) {
            code = window.toEnDigits(code).trim();
            if (!code) return;
            for (const p of this.products) {
                if (p.barcode === code) return this.pick(p);
                const v = p.variants.find((x) => x.barcode === code);
                if (v) return this.add(p, v);
            }
            this.error = window.bn(code) + ' — ' + cfg.t.notFound;
        },
        searchEnter() {
            const list = this.filtered;
            const code = window.toEnDigits(this.q).trim();
            if (list.length === 1) { this.pick(list[0]); this.q = ''; return; }
            const hit = this.products.some((p) => p.barcode === code || p.variants.some((v) => v.barcode === code));
            if (hit) { this.byCode(code); this.q = ''; }
        },
        inc(i, d) { i.qty = Math.max(0, r2(num(i.qty) + d)); if (i.qty <= 0) this.remove(i); },
        remove(i) { this.cart = this.cart.filter((x) => x !== i); },
        clear() { if (!this.cart.length || confirm(cfg.t.clear)) { this.cart = []; this.discount_value = 0; this.shipping = 0; this.contact = null; } },
        setTier(t) { this.tier = t; this.cart.forEach((i) => { const p = this.products.find((x) => x.id === i.product_id); if (p && !i.variant_id) i.unit_price = this.priceOf(p, null); }); },
        lineTotal(i) { return Math.max(0, r2(r2(num(i.qty) * num(i.unit_price)) - Math.min(num(i.discount), r2(num(i.qty) * num(i.unit_price))))); },
        overStock(i) { return this.mode === 'sale' && i.track_stock && num(i.qty) > i.stock; },
        get count() { return this.cart.reduce((s, i) => s + num(i.qty), 0); },
        get subtotal() { return r2(this.cart.reduce((s, i) => s + this.lineTotal(i), 0)); },
        get discount() { const d = this.discount_type === 'percent' ? r2(this.subtotal * Math.min(100, num(this.discount_value)) / 100) : r2(num(this.discount_value)); return Math.min(d, this.subtotal); },
        get vat() { const itemVat = this.cart.reduce((s, i) => s + r2(this.lineTotal(i) * num(i.vat) / 100), 0); return r2(itemVat + (this.subtotal - this.discount) * num(this.vat_percent) / 100); },
        get total() { return r2(this.subtotal - this.discount + this.vat + num(this.shipping)); },
        get paidAmount() { return this.payment_type === 'due' ? 0 : this.payment_type === 'partial' ? Math.min(num(this.paid), this.total) : this.total; },
        get dueAmount() { return r2(this.total - this.paidAmount); },
        get change() { return ['cash'].includes(this.payment_type) && num(this.paid) > this.total ? r2(num(this.paid) - this.total) : 0; },

        openPay() {
            if (!this.cart.length) return;
            if (!this.allowNegative && this.cart.some((i) => this.overStock(i))) { this.error = cfg.t.stock; return; }
            this.payOpen = true; this.error = '';
            if (this.paid === '' || this.paid === null) this.paid = '';
            this.$nextTick(() => this.$refs.paid?.focus());
        },
        async findContact() {
            if (this.contactQ.length < 1) { this.contactResults = []; return; }
            try {
                const res = await fetch(this.urls.contacts + '?type=' + (this.mode === 'purchase' ? 'supplier' : 'customer') + '&q=' + encodeURIComponent(this.contactQ), { headers: { Accept: 'application/json' } });
                this.contactResults = await res.json();
            } catch (e) { this.contactResults = []; }
        },
        chooseContact(c) { this.contact = c; this.contactQ = ''; this.contactResults = []; this.addContact = false; },
        payload() {
            return {
                type: this.mode, client_uuid: this.edit ? null : uuid(), price_tier: this.tier,
                items: this.cart.map((i) => ({ product_id: i.product_id, variant_id: i.variant_id, qty: num(i.qty), unit_price: num(i.unit_price), discount: num(i.discount), new_sale_price: i.new_sale_price })),
                contact_id: this.contact?.id || null, customer_name: this.addContact ? this.newContact.name : null, customer_phone: this.addContact ? this.newContact.phone : null,
                save_contact: this.addContact && this.newContact.name ? 1 : 0,
                discount_type: this.discount_type, discount_value: num(this.discount_value), vat_percent: num(this.vat_percent), shipping: num(this.shipping),
                payment_type: this.payment_type, paid: this.payment_type === 'partial' ? num(this.paid) : (this.payment_type === 'cash' ? (num(this.paid) || this.total) : this.total),
                payment_ref: this.payment_ref, note: this.note, invoice_date: this.invoice_date || null,
            };
        },
        async submit() {
            if (this.dueAmount > 0 && !this.contact && !(this.addContact && this.newContact.name)) { this.error = this.mode === 'purchase' ? cfg.t.needSupplier : cfg.t.needCustomer; return; }
            this.saving = true; this.error = '';
            const body = this.payload();
            const change = this.change;
            try {
                const res = await this.send(body, this.edit ? 'PUT' : 'POST', this.edit ? this.urls.update : this.urls.store);
                if (res.status === 422) { const j = await res.json(); this.error = Object.values(j.errors || {}).flat()[0] || j.message; return; }
                if (!res.ok) throw new Error('HTTP ' + res.status);
                const j = await res.json();
                this.result = { ...j, change };
                this.afterSave(body);
            } catch (e) {
                if (!navigator.onLine || e instanceof TypeError) { // offline: keep the sale and sync later
                    if (this.edit) { this.error = cfg.t.offlineEdit; return; }
                    this.queue.push(body); localStorage.setItem(this.queueKey, JSON.stringify(this.queue));
                    this.result = { offline: true, total: body.items.length ? this.total : 0, change };
                    this.afterSave(body);
                } else this.error = cfg.t.failed + ' (' + e.message + ')';
            } finally { this.saving = false; }
        },
        afterSave(body) {
            // keep local stock in step so the next sale sees it
            body.items.forEach((it) => {
                const p = this.products.find((x) => x.id === it.product_id); if (!p) return;
                const d = this.mode === 'purchase' ? it.qty : -it.qty;
                if (it.variant_id) { const v = p.variants.find((x) => x.id === it.variant_id); if (v) v.stock = r2(v.stock + d); }
                p.stock = r2(p.stock + d);
            });
            this.payOpen = false; this.cart = []; this.discount_value = 0; this.shipping = 0; this.paid = ''; this.payment_ref = ''; this.note = '';
            this.contact = null; this.addContact = false; this.newContact = { name: '', phone: '' }; this.payment_type = 'cash';
            if (this.edit && this.result?.url) location.href = this.result.url;
        },
        send(body, method, url) {
            return fetch(url, { method, headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': this.csrf, 'X-Requested-With': 'XMLHttpRequest' }, body: JSON.stringify(body) });
        },
        async sync() {
            if (!this.queue.length) return;
            const left = [];
            for (const b of this.queue) {
                try { const res = await this.send({ ...b, offline: 1 }, 'POST', this.urls.store); if (!res.ok && res.status !== 422) left.push(b); } catch (e) { left.push(b); }
            }
            this.queue = left; localStorage.setItem(this.queueKey, JSON.stringify(left));
        },
    };
}
