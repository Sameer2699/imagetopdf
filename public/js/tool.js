/*
 * Shared behaviour for every tool page:
 * choose / drag files, reorder them, show or hide options, send everything to the server
 * with fetch(), and download the result automatically.
 */
(() => {
    'use strict';

    const IMAGE_TYPES = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'];
    const UNITS = ['B', 'KB', 'MB', 'GB'];

    const extOf = (name) => (name.split('.').pop() || '').toLowerCase();

    function formatSize(bytes) {
        let value = bytes;
        let unit = 0;
        while (value >= 1024 && unit < UNITS.length - 1) {
            value /= 1024;
            unit++;
        }
        return (unit === 0 ? value : value.toFixed(value < 10 ? 2 : 1)) + ' ' + UNITS[unit];
    }

    document.querySelectorAll('form[data-tool-form]').forEach(init);

    function init(form) {
        const cfg = {
            field: form.dataset.field,
            multiple: form.dataset.multiple === '1',
            accept: (form.dataset.accept || '').split(',').map((s) => s.trim().toLowerCase()).filter(Boolean),
            max: parseInt(form.dataset.max, 10) || 20,
            maxBytes: (parseFloat(form.dataset.maxmb) || 20) * 1024 * 1024,
            min: parseInt(form.dataset.min, 10) || 1,
        };

        const drop = form.querySelector('.drop');
        const input = form.querySelector('input[type=file]'); // has no name, so it is never submitted itself
        const list = form.querySelector('.files');
        const button = form.querySelector('.btn');
        const errorBox = form.querySelector('.error');
        const resultBox = form.querySelector('.result');
        const buttonLabel = button.textContent;

        let files = [];
        const previews = new Map();

        input.multiple = cfg.multiple;
        input.accept = cfg.accept.map((e) => '.' + e).join(',');

        /* ---------- choosing files ---------- */
        drop.addEventListener('click', () => input.click());
        drop.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                input.click();
            }
        });
        ['dragenter', 'dragover'].forEach((type) => drop.addEventListener(type, (e) => {
            e.preventDefault();
            drop.classList.add('over');
        }));
        ['dragleave', 'drop'].forEach((type) => drop.addEventListener(type, (e) => {
            e.preventDefault();
            drop.classList.remove('over');
        }));
        drop.addEventListener('drop', (e) => addFiles(e.dataTransfer.files));
        input.addEventListener('change', () => {
            addFiles(input.files);
            input.value = '';
        });

        function addFiles(incoming) {
            showError('');
            for (const file of incoming) {
                if (!cfg.accept.includes(extOf(file.name))) {
                    showError('"' + file.name + '" is not an allowed file type (allowed: ' + cfg.accept.join(', ').toUpperCase() + ').');
                    continue;
                }
                if (file.size > cfg.maxBytes) {
                    showError('"' + file.name + '" is larger than ' + formatSize(cfg.maxBytes) + '.');
                    continue;
                }
                if (!cfg.multiple) {
                    files.forEach(releasePreview);
                    files = [];
                } else if (files.length >= cfg.max) {
                    showError('You can add up to ' + cfg.max + ' files at a time.');
                    break;
                }
                files.push(file);
            }
            render();
        }

        /* ---------- the file list ---------- */
        function render() {
            list.replaceChildren();

            files.forEach((file, index) => {
                const item = document.createElement('li');

                const thumb = document.createElement('div');
                thumb.className = 'thumb';
                if (IMAGE_TYPES.includes(extOf(file.name))) {
                    if (!previews.has(file)) previews.set(file, URL.createObjectURL(file));
                    const img = document.createElement('img');
                    img.src = previews.get(file);
                    img.alt = '';
                    thumb.append(img);
                } else {
                    thumb.textContent = extOf(file.name).toUpperCase();
                }

                const meta = document.createElement('div');
                meta.className = 'meta';
                const name = document.createElement('span');
                name.className = 'name';
                name.textContent = file.name;
                const size = document.createElement('span');
                size.className = 'size';
                size.textContent = (cfg.multiple ? (index + 1) + '.  ' : '') + formatSize(file.size);
                meta.append(name, size);

                const actions = document.createElement('div');
                actions.className = 'actions';
                if (cfg.multiple && files.length > 1) {
                    actions.append(
                        smallButton('↑', 'Move up', () => move(index, -1), index === 0),
                        smallButton('↓', 'Move down', () => move(index, 1), index === files.length - 1),
                    );
                }
                actions.append(smallButton('✕', 'Remove', () => remove(index), false));

                item.append(thumb, meta, actions);
                list.append(item);
            });

            button.disabled = files.length < cfg.min;
        }

        function smallButton(text, title, onClick, disabled) {
            const b = document.createElement('button');
            b.type = 'button';
            b.textContent = text;
            b.title = title;
            b.setAttribute('aria-label', title);
            b.disabled = disabled;
            b.addEventListener('click', onClick);
            return b;
        }

        function move(index, step) {
            const other = index + step;
            [files[index], files[other]] = [files[other], files[index]];
            render();
        }

        function remove(index) {
            const [removed] = files.splice(index, 1);
            releasePreview(removed);
            render();
        }

        function releasePreview(file) {
            if (previews.has(file)) {
                URL.revokeObjectURL(previews.get(file));
                previews.delete(file);
            }
        }

        /* ---------- options that depend on other options ---------- */
        // data-show-when="fieldName=value1,value2" shows the element only for those values.
        function applyConditions() {
            form.querySelectorAll('[data-show-when]').forEach((el) => {
                const [fieldName, values] = el.dataset.showWhen.split('=');
                const field = form.elements[fieldName];
                el.hidden = !field || !values.split(',').includes(field.value);
            });
        }
        form.addEventListener('change', applyConditions);
        form.addEventListener('input', applyConditions);
        applyConditions();

        /* ---------- sending ---------- */
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            if (files.length < cfg.min) return;

            showError('');
            resultBox.hidden = true;
            resultBox.replaceChildren();
            button.disabled = true;
            button.textContent = 'Working… please wait';
            form.classList.add('busy');

            try {
                const data = new FormData(form);
                const fieldName = cfg.multiple ? cfg.field + '[]' : cfg.field;
                files.forEach((file) => data.append(fieldName, file, file.name));

                const response = await fetch(form.action, {
                    method: 'POST',
                    body: data,
                    headers: { 'Accept': 'application/json, */*;q=0.8', 'X-Requested-With': 'XMLHttpRequest' },
                });

                if (!response.ok) throw new Error(await errorMessage(response));

                const blob = await response.blob();
                const filename = filenameFrom(response) || 'result';
                const url = URL.createObjectURL(blob);

                const link = document.createElement('a');
                link.href = url;
                link.download = filename;
                document.body.append(link);
                link.click();
                link.remove();

                showResult(response, url, filename);
            } catch (err) {
                showError(err.message || 'Something went wrong. Please try again.');
            } finally {
                button.textContent = buttonLabel;
                button.disabled = files.length < cfg.min;
                form.classList.remove('busy');
            }
        });

        async function errorMessage(response) {
            if (response.status === 413) return 'The files are too large for the server limits (see upload_max_filesize and post_max_size in php.ini).';
            if (response.status === 419) return 'This page has expired. Reload the page and try again.';
            if (response.status === 429) return 'Too many requests. Please wait a minute and try again.';
            try {
                const body = await response.json();
                const firstGroup = body.errors ? Object.values(body.errors)[0] : null;
                return (firstGroup && firstGroup[0]) || body.message || 'Something went wrong (' + response.status + ').';
            } catch (_) {
                return 'Something went wrong (' + response.status + ').';
            }
        }

        function filenameFrom(response) {
            const header = response.headers.get('Content-Disposition') || '';
            const encoded = header.match(/filename\*=(?:UTF-8|utf-8)''([^;]+)/);
            if (encoded) {
                try { return decodeURIComponent(encoded[1]); } catch (_) { /* fall through */ }
            }
            const plain = header.match(/filename="?([^";]+)"?/);
            return plain ? plain[1] : '';
        }

        function showResult(response, url, filename) {
            const original = parseInt(response.headers.get('X-Original-Size'), 10);
            const size = parseInt(response.headers.get('X-Result-Size'), 10);
            const notice = response.headers.get('X-Notice');

            const done = document.createElement('div');
            done.className = 'ok';
            done.append('Done. Your download should start automatically. ');
            const again = document.createElement('a');
            again.href = url;
            again.download = filename;
            again.textContent = 'Download again';
            done.append(again);
            resultBox.append(done);

            if (!Number.isNaN(size)) {
                let text = 'File size: ' + formatSize(size);
                if (!Number.isNaN(original) && original > 0) {
                    const change = Math.round((1 - size / original) * 100);
                    text = 'File size: ' + formatSize(original) + ' → ' + formatSize(size)
                        + (change > 0 ? ' (' + change + '% smaller)' : change < 0 ? ' (' + (-change) + '% larger)' : '');
                }
                resultBox.append(noteLine(text));
            }
            if (notice) resultBox.append(noteLine(notice));

            resultBox.hidden = false;
        }

        function noteLine(text) {
            const line = document.createElement('div');
            line.className = 'note-line';
            line.textContent = text;
            return line;
        }

        function showError(message) {
            errorBox.textContent = message;
            errorBox.hidden = !message;
        }

        render();
    }
})();
