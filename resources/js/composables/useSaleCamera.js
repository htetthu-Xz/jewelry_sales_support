import { nextTick, onMounted, onScopeDispose, ref } from 'vue';

const stopTracks = stream => stream?.getTracks().forEach(track => track.stop());

export function useSaleCamera(onScan) {
    const video = ref(null);
    const state = ref('');
    let active;
    let timer;

    function stop(status = '') {
        const session = active;
        active = undefined;
        session?.controller.abort();
        clearTimeout(timer);
        stopTracks(session?.stream);
        if (video.value) video.value.srcObject = null;
        state.value = status;
    }

    async function start() {
        if (active) return;
        if (!window.isSecureContext || !navigator.mediaDevices?.getUserMedia) {
            stop('sale.cameraHttps');
            return;
        }

        const session = { controller: new AbortController() };
        active = session;
        state.value = 'sale.cameraStarting';
        try {
            const { default: decode } = await import('jsqr');
            await nextTick();
            if (active !== session) return;
            const preview = video.value;
            const canvas = document.createElement('canvas');
            const context = canvas.getContext('2d', { willReadFrequently: true });
            if (!context || !preview) throw new Error('Camera preview unavailable');
            const stream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: { ideal: 'environment' }, width: { ideal: 1280 }, height: { ideal: 720 } },
                audio: false,
            });
            if (active !== session) {
                stopTracks(stream);
                return;
            }

            session.stream = stream;
            stream.getVideoTracks().forEach(track => track.addEventListener('ended', () => {
                if (active === session) stop('sale.cameraFailed');
            }, { once: true }));
            preview.srcObject = stream;
            await preview.play();
            if (active !== session) return;
            state.value = 'sale.cameraReady';
            let lastRead = '';
            let lastSeen = 0;

            async function scan() {
                if (active !== session) return;
                try {
                    if (preview.readyState >= 2 && preview.videoWidth && preview.videoHeight) {
                        const scale = Math.min(1, 960 / Math.max(preview.videoWidth, preview.videoHeight));
                        const width = Math.round(preview.videoWidth * scale);
                        const height = Math.round(preview.videoHeight * scale);
                        if (canvas.width !== width) canvas.width = width;
                        if (canvas.height !== height) canvas.height = height;
                        context.drawImage(preview, 0, 0, width, height);
                        const frame = context.getImageData(0, 0, width, height);
                        const raw = decode(frame.data, width, height, { inversionAttempts: 'attemptBoth' })?.data;
                        const now = performance.now();
                        if (raw) {
                            const repeated = raw === lastRead && now - lastSeen < 900;
                            lastRead = raw;
                            lastSeen = now;
                            if (!repeated && await onScan(raw, session.controller.signal)) {
                                if (active === session) stop();
                                return;
                            }
                        }
                    }
                    if (active === session) timer = setTimeout(scan, 160);
                } catch {
                    if (active === session) stop('sale.cameraFailed');
                }
            }

            void scan();
        } catch (error) {
            if (active !== session) return;
            const status = ['NotAllowedError', 'SecurityError'].includes(error.name) ? 'sale.cameraDenied'
                : ['NotFoundError', 'OverconstrainedError'].includes(error.name) ? 'sale.cameraMissing'
                    : 'sale.cameraFailed';
            stop(status);
        }
    }

    const pageHide = () => stop();
    const visibilityChange = () => { if (document.hidden) stop(); };
    onMounted(() => {
        window.addEventListener('pagehide', pageHide);
        document.addEventListener('visibilitychange', visibilityChange);
    });
    onScopeDispose(() => {
        window.removeEventListener('pagehide', pageHide);
        document.removeEventListener('visibilitychange', visibilityChange);
        stop();
    });
    return { video, state, start, stop };
}
