// Camera barcode scanner (html5-qrcode). Dispatches window event "scanned" with the code.
export function scanner() {
    return {
        open: false, lib: null, cam: null, msg: '',
        async start() {
            this.open = true; this.msg = '';
            await this.$nextTick();
            try {
                const { Html5Qrcode, Html5QrcodeSupportedFormats: F } = await import('html5-qrcode');
                this.cam = new Html5Qrcode('scanner-view', { formatsToSupport: [F.EAN_13, F.EAN_8, F.CODE_128, F.CODE_39, F.UPC_A, F.UPC_E, F.QR_CODE, F.ITF], verbose: false });
                let last = '', lastAt = 0;
                await this.cam.start({ facingMode: 'environment' }, { fps: 12, qrbox: { width: 260, height: 140 } }, (text) => {
                    const now = Date.now();
                    if (text === last && now - lastAt < 1500) return;
                    last = text; lastAt = now;
                    window.dispatchEvent(new CustomEvent('scanned', { detail: text }));
                    this.msg = '✓ ' + text;
                    try { new AudioContext().createOscillator().connect; } catch (e) {}
                });
            } catch (e) { this.msg = (e && e.message) || String(e); }
        },
        async stop() {
            try { if (this.cam) { await this.cam.stop(); this.cam.clear(); } } catch (e) {}
            this.cam = null; this.open = false;
        },
    };
}
