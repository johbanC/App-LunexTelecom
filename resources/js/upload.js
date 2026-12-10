// Customer upload page: preview, compress in the browser, and upload one photo per request
// (small requests survive bad mobile connections and never hit PHP's post_max_size).

const MAX_SIDE = 2048; // longest edge after resizing
const JPEG_QUALITY = 0.85;
const KEEP_PNG_UNDER = 3 * 1024 * 1024; // screenshots stay lossless if small enough

const form = document.getElementById('upload-form');

if (form) {
    const cfg = JSON.parse(document.getElementById('upload-config').textContent);
    const t = cfg.i18n;

    const els = {
        camera: document.getElementById('input-camera'),
        gallery: document.getElementById('input-gallery'),
        grid: document.getElementById('preview-grid'),
        previewBox: document.getElementById('preview-box'),
        submit: document.getElementById('submit-btn'),
        note: document.getElementById('note'),
        error: document.getElementById('upload-error'),
        progress: document.getElementById('progress'),
        bar: document.getElementById('progress-bar'),
        status: document.getElementById('progress-text'),
    };

    /** @type {{key: string, file: File, url: string}[]} */
    let items = [];
    let busy = false;

    const showError = (message) => {
        els.error.textContent = message;
        els.error.classList.toggle('hidden', !message);
    };

    const isPhoto = (file) => file.type.startsWith('image/') || /\.(heic|heif)$/i.test(file.name);

    function addFiles(fileList) {
        showError('');
        for (const file of fileList) {
            if (!isPhoto(file)) {
                showError(t.onlyPhotos);
                continue;
            }
            if (items.length >= cfg.remaining) {
                showError(t.maxReached);
                break;
            }
            const key = `${file.name}|${file.size}|${file.lastModified}`;
            if (items.some((item) => item.key === key)) continue;
            items.push({ key, file, url: URL.createObjectURL(file) });
        }
        render();
    }

    function render() {
        els.grid.replaceChildren();
        for (const item of items) {
            const tile = document.createElement('div');
            tile.className = 'relative aspect-square overflow-hidden rounded-xl bg-slate-100 ring-1 ring-slate-200';

            const img = document.createElement('img');
            img.src = item.url;
            img.alt = '';
            img.className = 'h-full w-full object-cover';
            // HEIC can't be previewed by most desktop browsers: show a neutral placeholder.
            img.onerror = () => {
                img.remove();
                const ph = document.createElement('div');
                ph.className = 'flex h-full w-full items-center justify-center text-xs font-medium text-slate-500';
                ph.textContent = 'HEIC';
                tile.prepend(ph);
            };

            const remove = document.createElement('button');
            remove.type = 'button';
            remove.setAttribute('aria-label', t.remove);
            remove.className =
                'absolute right-1.5 top-1.5 flex h-7 w-7 items-center justify-center rounded-full bg-black/60 text-lg leading-none text-white';
            remove.textContent = '×';
            remove.disabled = busy;
            remove.addEventListener('click', () => {
                URL.revokeObjectURL(item.url);
                items = items.filter((i) => i !== item);
                showError('');
                render();
            });

            tile.append(img, remove);
            els.grid.append(tile);
        }
        els.previewBox.classList.toggle('hidden', items.length === 0);
        els.submit.disabled = busy || items.length === 0;
    }

    async function compress(file) {
        try {
            if (file.type === 'image/gif') return file;
            const bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' });
            const scale = Math.min(1, MAX_SIDE / Math.max(bitmap.width, bitmap.height));
            if (file.type === 'image/png' && scale === 1 && file.size < KEEP_PNG_UNDER) {
                bitmap.close?.();
                return file;
            }
            const canvas = document.createElement('canvas');
            canvas.width = Math.round(bitmap.width * scale);
            canvas.height = Math.round(bitmap.height * scale);
            canvas.getContext('2d').drawImage(bitmap, 0, 0, canvas.width, canvas.height);
            bitmap.close?.();
            const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', JPEG_QUALITY));
            if (!blob) return file;
            if (scale === 1 && file.type === 'image/jpeg' && blob.size >= file.size) return file;
            // Re-encoding through a canvas also drops EXIF data (e.g. GPS location).
            return new File([blob], file.name.replace(/\.[^.]+$/, '') + '.jpg', { type: 'image/jpeg' });
        } catch {
            return file; // e.g. HEIC on a browser that can't decode it: send as-is
        }
    }

    function sendOne(file, note, onProgress) {
        return new Promise((resolve, reject) => {
            const body = new FormData();
            body.append('files[]', file);
            body.append('note', note);
            body.append('lang', cfg.lang);

            const xhr = new XMLHttpRequest();
            xhr.open('POST', cfg.url);
            xhr.setRequestHeader('X-CSRF-TOKEN', cfg.csrf);
            xhr.setRequestHeader('Accept', 'application/json');
            xhr.upload.onprogress = (e) => e.lengthComputable && onProgress(e.loaded / e.total);
            xhr.onload = () => {
                let json = {};
                try {
                    json = JSON.parse(xhr.responseText);
                } catch {
                    /* non-JSON error page */
                }
                if (xhr.status >= 200 && xhr.status < 300) resolve(json);
                else reject(new Error(json.message || t.failed));
            };
            xhr.onerror = () => reject(new Error(t.failed));
            xhr.send(body);
        });
    }

    const setProgress = (fraction, text) => {
        els.progress.classList.remove('hidden');
        els.bar.style.width = `${Math.round(fraction * 100)}%`;
        els.status.textContent = text;
    };

    els.camera.addEventListener('change', (e) => {
        addFiles(e.target.files);
        e.target.value = '';
    });
    els.gallery.addEventListener('change', (e) => {
        addFiles(e.target.files);
        e.target.value = '';
    });

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (busy || items.length === 0) return;

        busy = true;
        showError('');
        render();

        const total = items.length;
        let done = 0;

        try {
            for (const item of [...items]) {
                setProgress(done / total, t.preparing);
                const file = await compress(item.file);
                await sendOne(file, els.note.value, (f) =>
                    setProgress((done + f) / total, t.sending.replace(':percent', Math.round(((done + f) / total) * 100))),
                );
                done++;
                URL.revokeObjectURL(item.url);
                items = items.filter((i) => i !== item); // keep only what still needs sending, so a retry never duplicates
            }
            setProgress(1, t.sending.replace(':percent', 100));
            window.location.href = `${cfg.pageUrl}?lang=${encodeURIComponent(cfg.lang)}&sent=1`;
        } catch (err) {
            showError(err.message || t.failed);
            els.progress.classList.add('hidden');
            busy = false;
            render();
        }
    });
}
