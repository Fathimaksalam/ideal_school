/* Page list ordering and page editor for About, Academics and Facilities. */
(function () {
    'use strict';

    /** Build an element: el('button', { class: 'x', onclick: fn }, 'Text', child) */
    function el(tag, props) {
        const node = document.createElement(tag);
        Object.entries(props || {}).forEach(function ([key, value]) {
            if (value === null || value === undefined || value === false) return;
            if (key.startsWith('on')) node.addEventListener(key.slice(2), value);
            else if (key === 'value') node.value = value;
            else node.setAttribute(key, value === true ? '' : value);
        });
        for (let i = 2; i < arguments.length; i++) {
            if (arguments[i]) node.append(arguments[i]);
        }
        return node;
    }

    /** POST with the session token; retries once if a new login changed it. */
    async function post(url, buildBody, getToken, setToken) {
        for (let attempt = 0; attempt < 2; attempt++) {
            const body = buildBody();
            body.set('csrf_token', getToken());
            let response;
            try {
                response = await fetch(url, { method: 'POST', body: body, headers: { 'X-Requested-With': 'fetch' } });
            } catch (e) {
                throw new Error('Could not reach the server. Check your connection and try again.');
            }
            if (response.redirected && response.url.includes('/admin/login')) {
                throw new Error('You have been logged out. Log in again in another tab, then come back here and try again.');
            }
            let data;
            try {
                data = await response.json();
            } catch (e) {
                throw new Error('The server gave an unexpected reply. Please try again.');
            }
            if (data.csrf && attempt === 0) {
                setToken(data.csrf);
                continue;
            }
            if (!data.ok) throw new Error(data.error || 'Something went wrong. Please try again.');
            return data;
        }
    }

    /** Reorder children by dragging their handle or using the up/down buttons. */
    function makeSortable(list, onChange) {
        const items = () => Array.from(list.children).filter((n) => n.matches('[data-sort-item]'));
        let dragged = null;
        let startNext = null;

        list.addEventListener('mousedown', function (event) {
            const handle = event.target.closest('[data-sort-handle]');
            if (handle) handle.closest('[data-sort-item]').draggable = true;
        });
        list.addEventListener('mouseup', function () {
            items().forEach((n) => { n.draggable = false; });
        });
        list.addEventListener('dragstart', function (event) {
            if (!event.target.matches || !event.target.matches('[data-sort-item]')) return;
            dragged = event.target;
            startNext = dragged.nextElementSibling;
            event.dataTransfer.effectAllowed = 'move';
            event.dataTransfer.setData('text/plain', '');
            setTimeout(function () { if (dragged) dragged.classList.add('is-dragging'); });
        });
        list.addEventListener('dragover', function (event) {
            if (!dragged) return;
            event.preventDefault();
            const next = items().find(function (n) {
                if (n === dragged) return false;
                const box = n.getBoundingClientRect();
                return event.clientY < box.top + box.height / 2;
            }) || null;
            if (next !== dragged.nextElementSibling) list.insertBefore(dragged, next);
        });
        list.addEventListener('drop', (event) => { if (dragged) event.preventDefault(); });
        list.addEventListener('dragend', function () {
            if (!dragged) return;
            dragged.classList.remove('is-dragging');
            dragged.draggable = false;
            const moved = dragged.nextElementSibling !== startNext;
            dragged = null;
            if (moved) onChange();
        });

        list.addEventListener('click', function (event) {
            const button = event.target.closest('[data-move]');
            if (!button) return;
            const item = button.closest('[data-sort-item]');
            const all = items();
            const index = all.indexOf(item);
            const up = button.dataset.move === 'up';
            const other = all[index + (up ? -1 : 1)];
            if (!other) return;
            list.insertBefore(item, up ? other : other.nextElementSibling);
            item.scrollIntoView({ block: 'nearest' });
            button.focus();
            onChange();
        });
    }

    /* ---------- List of pages ---------- */

    document.querySelectorAll('[data-page-list]').forEach(function (list) {
        const status = list.parentElement.querySelector('[data-list-status]');
        let queue = Promise.resolve();

        makeSortable(list, function () {
            const ids = Array.from(list.children, (n) => Number(n.dataset.id));
            status.className = 'pe-status';
            status.textContent = 'Saving order…';
            // One at a time, so quick clicks cannot be saved out of order.
            queue = queue.then(function () {
                return post(list.dataset.url, function () {
                    const body = new FormData();
                    body.set('action', 'reorder');
                    body.set('ids', JSON.stringify(ids));
                    return body;
                }, () => list.dataset.csrf, (token) => { list.dataset.csrf = token; });
            }).then(function () {
                status.textContent = 'Order saved.';
            }).catch(function (error) {
                status.className = 'pe-status is-error';
                status.textContent = error.message;
            });
        });
    });

    /* ---------- Page editor ---------- */

    const form = document.getElementById('page-editor');
    if (!form) return;

    const data = JSON.parse(document.getElementById('pe-data').textContent);
    const blockList = document.getElementById('pe-blocks');
    const mediaList = document.getElementById('pe-media');
    const status = document.getElementById('pe-status');
    const undoBtn = document.getElementById('pe-undo');
    const saveBtn = document.getElementById('pe-save');
    const typeNames = { heading: 'Heading', subheading: 'Subheading', paragraph: 'Paragraph', table: 'Table', image: 'Photo' };
    const textTypes = data.staffIntro ? ['subheading', 'paragraph'] : ['heading', 'subheading', 'paragraph'];
    const insertTypes = data.staffIntro ? ['paragraph', 'subheading', 'image'] : Object.keys(typeNames);
    const files = new Map(); // element → newly chosen File
    let dirty = false;
    let undo = null;
    let nextKey = 1;

    function setStatus(text, isError) {
        status.textContent = text;
        status.classList.toggle('is-error', !!isError);
        undoBtn.hidden = true;
    }

    function markDirty() {
        dirty = true;
        setStatus('Unsaved changes');
    }

    function removeWithUndo(node, label) {
        const parent = node.parentElement;
        const next = node.nextElementSibling;
        node.remove();
        markDirty();
        setStatus(label + ' removed.');
        undoBtn.hidden = false;
        undo = function () {
            parent.insertBefore(node, next && next.parentElement === parent ? next : null);
            markDirty();
            node.scrollIntoView({ block: 'center' });
        };
    }

    undoBtn.addEventListener('click', function () {
        if (undo) undo();
        undo = null;
    });

    function fits(file, rule) {
        if (file.size <= rule.maxMb * 1024 * 1024) return true;
        setStatus('“' + file.name + '” is too large. The limit is ' + rule.maxMb + ' MB.', true);
        return false;
    }

    function autosize(area) {
        area.style.height = 'auto';
        area.style.height = area.scrollHeight + 2 + 'px';
    }

    function tools(label, onRemove) {
        return el('div', { class: 'pe-tools' },
            el('button', { type: 'button', class: 'pe-tool', 'data-move': 'up', title: 'Move up', 'aria-label': 'Move up' }, '↑'),
            el('button', { type: 'button', class: 'pe-tool', 'data-move': 'down', title: 'Move down', 'aria-label': 'Move down' }, '↓'),
            el('button', { type: 'button', class: 'pe-tool pe-danger', title: 'Remove', 'aria-label': 'Remove ' + label, onclick: onRemove }, '✕')
        );
    }

    /* Tables */

    function tableEditor(headers, rows) {
        const table = el('table', { class: 'pe-table' });
        const width = Math.max(headers.length, ...rows.map((r) => r.length), 1);

        const cell = (value, isHead) => el('td', {}, el('input', {
            type: 'text', value: value || '', placeholder: isHead ? 'Column title' : '', 'aria-label': isHead ? 'Column title' : 'Cell'
        }));
        const columns = () => table.rows[0].cells.length - 1;

        function addRow(values, before, isHead) {
            const row = el('tr', { class: isHead ? 'is-head' : null });
            const count = table.rows.length ? columns() : width;
            for (let i = 0; i < count; i++) row.append(cell(values[i], isHead));
            row.append(el('td', { class: 'pe-table-tools' },
                el('button', { type: 'button', class: 'pe-tool', title: 'Add a row below', 'aria-label': 'Add a row below', onclick: function () {
                    addRow([], row.nextElementSibling).querySelector('input').focus();
                    markDirty();
                } }, '+'),
                !isHead && el('button', { type: 'button', class: 'pe-tool pe-danger', title: 'Remove this row', 'aria-label': 'Remove this row', onclick: function () {
                    removeWithUndo(row, 'Row');
                } }, '✕')
            ));
            table.insertBefore(row, before || null);
            return row;
        }

        function addColumn() {
            Array.from(table.rows).forEach((row, i) => row.insertBefore(cell('', i === 0), row.lastElementChild));
        }

        addRow(headers, null, true);
        (rows.length ? rows : [[]]).forEach((row) => addRow(row));

        // Paste a range copied from Excel or Word straight into the grid.
        table.addEventListener('paste', function (event) {
            const text = event.clipboardData.getData('text/plain').replace(/\r\n?/g, '\n').replace(/\n+$/, '');
            if (!/[\t\n]/.test(text) || !event.target.matches('input')) return;
            event.preventDefault();
            const startCol = event.target.closest('td').cellIndex;
            const startRow = event.target.closest('tr').rowIndex;
            text.split('\n').forEach(function (line, r) {
                const row = table.rows[startRow + r] || addRow([]);
                line.split('\t').forEach(function (value, c) {
                    while (columns() <= startCol + c) addColumn();
                    row.cells[startCol + c].querySelector('input').value = value.trim();
                });
            });
            markDirty();
        });

        const box = el('div', {},
            el('div', { class: 'table-wrap' }, table),
            el('div', { class: 'pe-table-actions' },
                el('button', { type: 'button', class: 'btn btn-outline btn-sm', onclick: function () { addRow([]).querySelector('input').focus(); markDirty(); } }, '+ Row'),
                el('button', { type: 'button', class: 'btn btn-outline btn-sm', onclick: function () { addColumn(); markDirty(); } }, '+ Column'),
                el('button', { type: 'button', class: 'btn btn-outline btn-sm', onclick: function () {
                    const last = columns() - 1;
                    if (last < 1) return;
                    const used = Array.from(table.rows).some((row) => row.cells[last].querySelector('input').value.trim() !== '');
                    if (used && !confirm('Remove the last column and its text?')) return;
                    Array.from(table.rows).forEach((row) => row.cells[last].remove());
                    markDirty();
                } }, 'Remove last column'),
                el('span', { class: 'pe-hint' }, 'You can paste cells from Excel.')
            )
        );
        box.read = function () {
            const values = Array.from(table.rows, (row) => Array.from(row.querySelectorAll('input'), (i) => i.value));
            return { headers: values[0], rows: values.slice(1) };
        };
        return box;
    }

    /* Photos */

    function photoEditor(owner, block) {
        const preview = el('img', { class: 'pe-photo', alt: '', src: block.image || null, hidden: !block.image });
        const label = el('span', {}, block.image ? 'Change photo' : 'Choose photo');
        const input = el('input', { type: 'file', accept: data.imageRule.accept, onchange: function () {
            const file = input.files[0];
            input.value = '';
            if (!file || !fits(file, data.imageRule)) return;
            files.set(owner, file);
            preview.src = URL.createObjectURL(file);
            preview.hidden = false;
            label.textContent = 'Change photo';
            markDirty();
        } });
        const hint = el('p', { class: 'upload-size-hint' }, data.imageRule.hint || 'JPG, PNG or WebP. File size up to 5 MB. Recommended 1200 × 900 px.');
        return el('div', { class: 'pe-photo-box' }, preview, el('label', { class: 'btn btn-outline btn-sm pe-file-btn' }, label, input), hint);
    }

    /* Sections */

    function createBlock(block) {
        const node = el('div', { class: 'pe-block', 'data-sort-item': true });
        if (block.id) node.dataset.id = block.id;
        node.dataset.type = block.type;

        const menu = el('div', { class: 'pe-insert-menu', hidden: true });
        insertTypes.forEach(function (type) {
            menu.append(el('button', { type: 'button', class: 'btn btn-outline btn-sm', onclick: function () {
                toggleMenu(false);
                addBlock(type, node);
            } }, typeNames[type]));
        });
        const insertBtn = el('button', { type: 'button', class: 'pe-insert-btn', 'aria-expanded': 'false', onclick: () => toggleMenu(menu.hidden) }, '+ Add here');
        function toggleMenu(open) {
            menu.hidden = !open;
            insertBtn.setAttribute('aria-expanded', String(open));
        }

        const isText = textTypes.includes(block.type);
        let kind = el('strong', { class: 'pe-kind' }, typeNames[block.type]);
        if (isText) {
            kind = el('select', { class: 'pe-kind', 'aria-label': 'Section type', onchange: function () {
                node.dataset.type = kind.value;
                autosize(area);
            } });
            textTypes.forEach((t) => kind.append(el('option', { value: t }, typeNames[t])));
            kind.value = block.type;
        }

        const body = el('div', { class: 'pe-block-body' });
        let area = null;
        let table = null;
        if (block.type === 'table') {
            table = tableEditor(block.headers || ['', ''], block.rows || []);
            body.append(table);
        } else {
            if (block.type === 'image') body.append(photoEditor(node, block));
            area = el('textarea', {
                rows: 1, class: 'pe-text', value: block.text || '',
                placeholder: isText ? 'Type here…' : 'Caption (optional)',
                'aria-label': isText ? 'Text' : 'Caption',
                oninput: () => autosize(area)
            });
            body.append(area);
        }

        node.append(
            el('div', { class: 'pe-insert' }, insertBtn, menu),
            el('div', { class: 'pe-card' },
                el('div', { class: 'pe-card-head' },
                    el('span', { class: 'pe-handle', 'data-sort-handle': true, title: 'Drag to move', 'aria-hidden': 'true' }, '⋮⋮'),
                    kind,
                    tools('section', () => removeWithUndo(node, 'Section'))
                ),
                body
            )
        );

        node.read = function () {
            const out = { id: Number(node.dataset.id) || null, type: node.dataset.type };
            return Object.assign(out, table ? table.read() : { text: area.value });
        };
        node.fit = function () { if (area) autosize(area); };
        return node;
    }

    function addBlock(type, before) {
        const node = createBlock({ type: type });
        blockList.insertBefore(node, before || null);
        node.fit();
        markDirty();
        node.scrollIntoView({ block: 'center' });
        const first = node.querySelector(type === 'table' ? '.pe-table input' : '.pe-text');
        if (first && type !== 'image') first.focus({ preventScroll: true });
    }

    /* Gallery and downloads */

    function createMedia(entry, file) {
        const isImage = data.mediaKind === 'image';
        const src = file ? URL.createObjectURL(file) : entry.path;
        const name = file ? file.name : entry.path.split('/').pop();
        const input = el('input', {
            type: 'text', maxlength: 180, value: entry.label || '',
            placeholder: isImage ? 'Caption (optional)' : 'Button text, e.g. Calendar 2026-27',
            'aria-label': isImage ? 'Caption' : 'Button text'
        });
        const node = el('div', { class: 'pe-media-row', 'data-sort-item': true },
            el('span', { class: 'pe-handle', 'data-sort-handle': true, title: 'Drag to move', 'aria-hidden': 'true' }, '⋮⋮'),
            isImage
                ? el('img', { class: 'pe-thumb', src: src, alt: '', draggable: 'false' })
                : el('a', { class: 'pe-file-name', href: src, target: '_blank', rel: 'noopener', draggable: 'false' }, name),
            input,
            tools(isImage ? 'photo' : 'file', () => removeWithUndo(node, isImage ? 'Photo' : 'File'))
        );
        if (file) files.set(node, file);
        node.read = () => ({ id: entry.id || null, label: input.value });
        return node;
    }

    document.getElementById('pe-media-input').addEventListener('change', function () {
        const chosen = Array.from(this.files);
        this.value = '';
        const good = chosen.filter((file) => file.size <= data.mediaRule.maxMb * 1024 * 1024);
        good.forEach(function (file) {
            const label = data.mediaKind === 'file' ? file.name.replace(/\.[^.]+$/, '').replace(/[_-]+/g, ' ').slice(0, 180) : '';
            mediaList.append(createMedia({ label: label }, file));
        });
        if (good.length) markDirty();
        chosen.filter((file) => !good.includes(file)).forEach((file) => fits(file, data.mediaRule));
    });

    /* Start */

    if (blockList) {
        data.blocks.forEach((block) => blockList.append(createBlock(block)));
        Array.from(blockList.children).forEach((node) => node.fit());
        makeSortable(blockList, markDirty);
        document.querySelectorAll('[data-add-block]').forEach(function (button) {
            button.addEventListener('click', () => addBlock(button.dataset.addBlock));
        });
        window.addEventListener('resize', () => Array.from(blockList.children).forEach((node) => node.fit()));
    }
    data.media.forEach((entry) => mediaList.append(createMedia(entry)));
    makeSortable(mediaList, markDirty);

    const typeSelect = document.getElementById('item_type');
    if (typeSelect) {
        typeSelect.addEventListener('change', function () {
            document.getElementById('link-field').hidden = typeSelect.value !== 'link';
        });
    }

    const bannerInput = document.getElementById('pe-banner-input');
    const bannerPreview = document.getElementById('pe-banner-preview');
    const bannerLabel = document.getElementById('pe-banner-label');
    const bannerRemove = document.getElementById('pe-banner-remove');
    const bannerRemoveWrap = document.getElementById('pe-banner-remove-wrap');
    if (bannerInput) {
        bannerInput.addEventListener('change', function () {
            const file = bannerInput.files[0];
            if (!file) return;
            if (!fits(file, data.imageRule)) {
                bannerInput.value = '';
                return;
            }
            if (bannerPreview) {
                bannerPreview.src = URL.createObjectURL(file);
                bannerPreview.hidden = false;
            }
            if (bannerLabel) bannerLabel.textContent = 'Change banner';
            if (bannerRemove) bannerRemove.checked = false;
            if (bannerRemoveWrap) bannerRemoveWrap.hidden = false;
            markDirty();
        });
    }
    if (bannerRemove) {
        bannerRemove.addEventListener('change', function () {
            if (!bannerPreview) return;
            if (bannerRemove.checked) {
                bannerPreview.hidden = true;
                if (bannerInput) bannerInput.value = '';
            } else if (data.banner) {
                bannerPreview.src = data.banner;
                bannerPreview.hidden = false;
            }
            markDirty();
        });
    }

    form.addEventListener('input', markDirty);
    window.addEventListener('beforeunload', function (event) {
        if (dirty) event.preventDefault();
    });

    // Come back to the same place after saving.
    const scrollKey = 'pe-scroll';
    const savedScroll = sessionStorage.getItem(scrollKey);
    sessionStorage.removeItem(scrollKey);
    if (savedScroll && /[?&]saved=1/.test(location.search)) window.scrollTo(0, Number(savedScroll));

    function buildBody() {
        const body = new FormData(form);
        const collect = (list, field) => Array.from(list.children, function (node) {
            const entry = node.read();
            if (files.has(node)) {
                entry.key = 'f' + nextKey++;
                body.append(field + '[' + entry.key + ']', files.get(node));
            }
            return entry;
        });
        if (blockList) body.set('blocks', JSON.stringify(collect(blockList, 'block_files')));
        body.set('media', JSON.stringify(collect(mediaList, 'media_files')));
        return body;
    }

    form.addEventListener('submit', async function (event) {
        event.preventDefault();
        if (saveBtn.disabled) return;

        const title = form.elements.title;
        if (!title.value.trim()) {
            setStatus('Please enter a title.', true);
            title.focus();
            return;
        }

        const sending = Array.from(files).filter(([node]) => node.isConnected).map(([, file]) => file);
        const bannerInput = document.getElementById('pe-banner-input');
        if (bannerInput && bannerInput.files[0]) sending.push(bannerInput.files[0]);
        const total = sending.reduce((sum, file) => sum + file.size, 0);
        if (sending.length > data.maxFiles) {
            setStatus('You can add up to ' + data.maxFiles + ' new files per save. Remove some, save, then add the rest.', true);
            return;
        }
        if (data.maxPost && total > data.maxPost * 0.95) {
            setStatus('These files are too large to send together. Remove some, save, then add the rest.', true);
            return;
        }

        saveBtn.disabled = true;
        setStatus('Saving…');
        try {
            const token = form.elements.csrf_token;
            const result = await post(form.getAttribute('action'), buildBody, () => token.value, (value) => { token.value = value; });
            dirty = false;
            sessionStorage.setItem(scrollKey, String(window.scrollY));
            location.href = result.redirect;
        } catch (error) {
            saveBtn.disabled = false;
            setStatus(error.message, true);
        }
    });
})();
