<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Image to PDF Converter</title>
    <style>
        :root { --bg:#f5f6fa; --card:#fff; --text:#1f2430; --muted:#6b7280; --accent:#4f46e5; --border:#d9dce5; --danger:#dc2626; }
        * { box-sizing: border-box; }
        body { margin:0; font-family: system-ui, -apple-system, "Segoe UI", sans-serif; background:var(--bg); color:var(--text); }
        .wrap { max-width: 720px; margin: 0 auto; padding: 32px 16px 64px; }
        h1 { margin: 0 0 4px; font-size: 1.7rem; }
        .sub { margin: 0 0 24px; color: var(--muted); }
        .card { background: var(--card); border-radius: 14px; padding: 24px; box-shadow: 0 1px 3px rgba(0,0,0,.08); }
        .drop { border: 2px dashed var(--border); border-radius: 12px; padding: 36px 16px; text-align: center; cursor: pointer; transition: .15s; }
        .drop.over { border-color: var(--accent); background: #eef0ff; }
        .drop strong { color: var(--accent); }
        .drop small { display:block; margin-top:6px; color: var(--muted); }
        input[type=file] { display: none; }
        .thumbs { display: grid; grid-template-columns: repeat(auto-fill, minmax(110px, 1fr)); gap: 12px; margin-top: 18px; }
        .thumb { position: relative; border: 1px solid var(--border); border-radius: 10px; overflow: hidden; background: #fafafa; }
        .thumb img { width: 100%; height: 100px; object-fit: cover; display: block; }
        .thumb .name { font-size: .7rem; padding: 4px 6px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; color: var(--muted); }
        .thumb button { position: absolute; top: 4px; right: 4px; border: 0; width: 22px; height: 22px; border-radius: 50%; background: rgba(0,0,0,.65); color: #fff; cursor: pointer; line-height: 1; }
        .thumb .order { position: absolute; top: 4px; left: 4px; background: var(--accent); color:#fff; font-size:.7rem; padding: 1px 6px; border-radius: 10px; }
        .opts { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 14px; margin-top: 22px; }
        label { font-size: .85rem; font-weight: 600; display: block; margin-bottom: 6px; }
        select { width: 100%; padding: 9px 10px; border: 1px solid var(--border); border-radius: 8px; font-size: .95rem; background:#fff; }
        .btn { margin-top: 24px; width: 100%; padding: 13px; border: 0; border-radius: 10px; background: var(--accent); color: #fff; font-size: 1rem; font-weight: 600; cursor: pointer; }
        .btn:disabled { opacity: .5; cursor: not-allowed; }
        .error { margin-top: 14px; color: var(--danger); font-size: .9rem; }
        .note { margin-top: 18px; font-size: .8rem; color: var(--muted); text-align: center; }
    </style>
</head>
<body>
<div class="wrap">
    <h1>Image to PDF</h1>
    <p class="sub">Upload JPG or PNG images, convert them into one PDF and download it.</p>

    <form class="card" id="form" action="{{ route('convert') }}" method="POST" enctype="multipart/form-data">
        @csrf

        <div class="drop" id="drop">
            <div><strong>Click to choose images</strong> or drag &amp; drop them here</div>
            <small>JPG, JPEG, PNG · up to 20 images · max 10 MB each</small>
        </div>
        <input type="file" id="file" accept="image/png,image/jpeg" multiple>

        <div class="thumbs" id="thumbs"></div>

        <div class="opts">
            <div>
                <label for="page_size">Page size</label>
                <select name="page_size" id="page_size">
                    <option value="a4">A4</option>
                    <option value="letter">Letter</option>
                </select>
            </div>
            <div>
                <label for="orientation">Orientation</label>
                <select name="orientation" id="orientation">
                    <option value="portrait">Portrait</option>
                    <option value="landscape">Landscape</option>
                </select>
            </div>
            <div>
                <label for="fit">Image size</label>
                <select name="fit" id="fit">
                    <option value="fit">Keep original size (fit if larger)</option>
                    <option value="full">Fill the page</option>
                </select>
            </div>
        </div>

        @if ($errors->any())
            <div class="error">{{ $errors->first() }}</div>
        @endif
        <div class="error" id="clientError" hidden></div>

        <button class="btn" id="submit" type="submit" disabled>Convert to PDF</button>
        <p class="note">Files are processed in memory and are not stored on the server.</p>
    </form>
</div>

<script>
(() => {
    const MAX_FILES = 20, MAX_BYTES = 10 * 1024 * 1024;
    const drop = document.getElementById('drop');
    const input = document.getElementById('file');
    const thumbs = document.getElementById('thumbs');
    const form = document.getElementById('form');
    const submit = document.getElementById('submit');
    const clientError = document.getElementById('clientError');
    let files = [];

    drop.addEventListener('click', () => input.click());
    ['dragover', 'dragenter'].forEach(e => drop.addEventListener(e, ev => { ev.preventDefault(); drop.classList.add('over'); }));
    ['dragleave', 'drop'].forEach(e => drop.addEventListener(e, ev => { ev.preventDefault(); drop.classList.remove('over'); }));
    drop.addEventListener('drop', ev => addFiles(ev.dataTransfer.files));
    input.addEventListener('change', () => { addFiles(input.files); input.value = ''; });

    function showError(msg) { clientError.textContent = msg; clientError.hidden = !msg; }

    function addFiles(list) {
        showError('');
        for (const f of list) {
            if (!['image/png', 'image/jpeg'].includes(f.type)) { showError('Only JPG and PNG images are allowed.'); continue; }
            if (f.size > MAX_BYTES) { showError(f.name + ' is larger than 10 MB.'); continue; }
            if (files.length >= MAX_FILES) { showError('Maximum ' + MAX_FILES + ' images allowed.'); break; }
            files.push(f);
        }
        render();
    }

    function render() {
        thumbs.innerHTML = '';
        files.forEach((f, i) => {
            const div = document.createElement('div');
            div.className = 'thumb';
            const img = document.createElement('img');
            img.src = URL.createObjectURL(f);
            const name = document.createElement('div');
            name.className = 'name';
            name.textContent = f.name;
            const order = document.createElement('span');
            order.className = 'order';
            order.textContent = i + 1;
            const rm = document.createElement('button');
            rm.type = 'button';
            rm.textContent = '×';
            rm.title = 'Remove';
            rm.onclick = () => { files.splice(i, 1); render(); };
            div.append(img, order, rm, name);
            thumbs.appendChild(div);
        });
        submit.disabled = files.length === 0;
    }

    // Send via fetch so the chosen/ordered files are included, then trigger the download.
    form.addEventListener('submit', async ev => {
        ev.preventDefault();
        if (!files.length) return;
        showError('');
        submit.disabled = true;
        submit.textContent = 'Converting…';

        const fd = new FormData(form);
        files.forEach(f => fd.append('images[]', f));

        try {
            const res = await fetch(form.action, {
                method: 'POST',
                body: fd,
                headers: { 'Accept': 'application/pdf, application/json' },
            });
            if (!res.ok) {
                let msg = 'Conversion failed. Please try again.';
                try { const j = await res.json(); msg = Object.values(j.errors || {})[0]?.[0] || j.message || msg; } catch (_) {}
                throw new Error(msg);
            }
            const blob = await res.blob();
            const a = document.createElement('a');
            a.href = URL.createObjectURL(blob);
            a.download = 'converted-' + Date.now() + '.pdf';
            document.body.appendChild(a);
            a.click();
            a.remove();
        } catch (e) {
            showError(e.message);
        } finally {
            submit.disabled = files.length === 0;
            submit.textContent = 'Convert to PDF';
        }
    });
})();
</script>
</body>
</html>
