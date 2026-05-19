<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $document->title }} - Google Docs Clone</title>
    <style>
        :root {
            color-scheme: light;
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            --ink: #1f2937;
            --muted: #667085;
            --line: #d8dee7;
            --canvas: #eef3f8;
            --surface: #ffffff;
            --primary: #2563eb;
            --primary-dark: #1d4ed8;
            --warning: #b45309;
            --warning-bg: #fff7ed;
            --danger: #b91c1c;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            background: var(--canvas);
            color: var(--ink);
        }

        .topbar {
            display: grid;
            grid-template-columns: minmax(180px, 1fr) auto minmax(220px, 320px);
            gap: 16px;
            align-items: center;
            padding: 12px 18px;
            background: var(--surface);
            border-bottom: 1px solid var(--line);
            position: sticky;
            top: 0;
            z-index: 5;
        }

        .nav {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 0;
        }

        .back {
            color: var(--primary);
            text-decoration: none;
            font-weight: 700;
            flex: 0 0 auto;
        }

        .title-input {
            width: 100%;
            min-width: 0;
            border: 1px solid transparent;
            border-radius: 6px;
            padding: 8px 10px;
            color: var(--ink);
            font: inherit;
            font-size: 17px;
            font-weight: 700;
        }

        .title-input:focus {
            outline: 0;
            border-color: #9bb8e8;
            background: #f9fbff;
        }

        .status {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 34px;
            color: var(--muted);
            font-size: 13px;
            text-align: center;
        }

        .profile {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .profile input {
            width: 100%;
            min-width: 0;
            border: 1px solid var(--line);
            border-radius: 6px;
            padding: 9px 10px;
            font: inherit;
        }

        .dot {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            flex: 0 0 auto;
            background: var(--editor-color);
        }

        .workspace {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 340px;
            gap: 18px;
            width: min(1320px, calc(100% - 28px));
            margin: 18px auto;
        }

        .editor-shell {
            display: grid;
            gap: 12px;
            min-width: 0;
        }

        .banner {
            display: none;
            border: 1px solid #fed7aa;
            background: var(--warning-bg);
            color: var(--warning);
            border-radius: 8px;
            padding: 12px;
            line-height: 1.45;
        }

        .banner.active { display: block; }
        .banner strong { color: #92400e; }

        .page {
            min-height: calc(100vh - 140px);
            background: var(--surface);
            border: 1px solid var(--line);
            box-shadow: 0 18px 48px rgba(31, 41, 55, 0.08);
            padding: clamp(18px, 4vw, 54px);
        }

        textarea {
            width: 100%;
            min-height: calc(100vh - 250px);
            resize: vertical;
            border: 0;
            outline: 0;
            color: #111827;
            font: 18px/1.7 Georgia, "Times New Roman", serif;
        }

        .side {
            display: grid;
            align-content: start;
            gap: 14px;
        }

        .panel {
            background: var(--surface);
            border: 1px solid var(--line);
            border-radius: 8px;
            overflow: hidden;
        }

        .panel h2 {
            margin: 0;
            padding: 13px 14px;
            border-bottom: 1px solid var(--line);
            font-size: 14px;
        }

        .list {
            display: grid;
            gap: 0;
            max-height: 390px;
            overflow: auto;
        }

        .row {
            display: grid;
            gap: 5px;
            padding: 12px 14px;
            border-bottom: 1px solid #edf1f6;
        }

        .row:last-child { border-bottom: 0; }
        .row strong { font-size: 13px; }
        .row span, .row p { margin: 0; color: var(--muted); font-size: 12px; line-height: 1.4; }

        .cursor-row {
            display: grid;
            grid-template-columns: 10px 1fr auto;
            gap: 9px;
            align-items: center;
        }

        .cursor-color {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: var(--cursor-color);
        }

        .restore {
            justify-self: start;
            width: fit-content;
            border: 1px solid var(--line);
            border-radius: 6px;
            background: #f8fafc;
            color: var(--ink);
            font: inherit;
            font-size: 12px;
            font-weight: 700;
            padding: 6px 8px;
            cursor: pointer;
        }

        .restore:hover { background: #eef4ff; border-color: #b8cff2; }

        @media (max-width: 960px) {
            .topbar, .workspace { grid-template-columns: 1fr; }
            .status { justify-content: flex-start; }
            .page { min-height: 60vh; }
            textarea { min-height: 52vh; }
        }
    </style>
</head>
<body style="--editor-color: {{ $editorColor }}">
    <header class="topbar">
        <div class="nav">
            <a class="back" href="{{ route('documents.index') }}">Docs</a>
            <input id="title" class="title-input" value="{{ $document->title }}" maxlength="255">
        </div>
        <div id="status" class="status">Version {{ $document->current_version }} loaded</div>
        <label class="profile">
            <span class="dot" aria-hidden="true"></span>
            <input id="editorName" value="{{ $editorName }}" maxlength="80" autocomplete="off">
        </label>
    </header>

    <main class="workspace">
        <section class="editor-shell">
            <div id="conflict" class="banner"></div>
            <div class="page">
                <textarea id="body" spellcheck="true">{{ $document->body }}</textarea>
            </div>
        </section>

        <aside class="side">
            <section class="panel">
                <h2>Active editors</h2>
                <div id="cursors" class="list">
                    <div class="row"><span>No other editors online</span></div>
                </div>
            </section>

            <section class="panel">
                <h2>Version history</h2>
                <div id="revisions" class="list"></div>
            </section>
        </aside>
    </main>

    <script>
        const documentId = @json($document->id);
        const routes = {
            state: @json(route('documents.state', $document)),
            update: @json(route('documents.update', $document)),
            cursor: @json(route('documents.cursor', $document)),
        };

        const csrf = document.querySelector('meta[name="csrf-token"]').content;
        const body = document.getElementById('body');
        const title = document.getElementById('title');
        const editorName = document.getElementById('editorName');
        const status = document.getElementById('status');
        const conflict = document.getElementById('conflict');
        const cursors = document.getElementById('cursors');
        const revisions = document.getElementById('revisions');

        let baseVersion = @json($document->current_version);
        let lastSavedBody = body.value;
        let lastSavedTitle = title.value;
        let saveTimer = null;
        let syncingRemote = false;
        let hasConflict = false;

        const request = async (url, options = {}) => {
            const response = await fetch(url, {
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                    ...(options.headers || {}),
                },
                ...options,
            });

            const data = await response.json();

            if (!response.ok) {
                const error = new Error(data.message || 'Request failed');
                error.status = response.status;
                error.data = data;
                throw error;
            }

            return data;
        };

        const setStatus = (text) => {
            status.textContent = text;
        };

        const queueSave = () => {
            if (syncingRemote || hasConflict) {
                return;
            }

            setStatus('Saving...');
            clearTimeout(saveTimer);
            saveTimer = setTimeout(saveDocument, 650);
        };

        const saveDocument = async () => {
            if (body.value === lastSavedBody && title.value === lastSavedTitle) {
                setStatus(`Version ${baseVersion} saved`);
                return;
            }

            try {
                const data = await request(routes.update, {
                    method: 'PATCH',
                    body: JSON.stringify({
                        title: title.value,
                        body: body.value,
                        base_version: baseVersion,
                        editor_name: editorName.value,
                    }),
                });

                applyDocument(data.document, false);
                hasConflict = false;
                conflict.classList.remove('active');
                setStatus(`Version ${baseVersion} saved`);
                refreshState();
            } catch (error) {
                if (error.status === 409) {
                    showConflict(error.data);
                    return;
                }

                setStatus('Save failed');
            }
        };

        const showConflict = (data) => {
            hasConflict = true;
            const editors = (data.conflicting_revisions || [])
                .map((revision) => `${revision.edited_by} saved v${revision.version}`)
                .join(', ');

            conflict.innerHTML = `<strong>Conflict detected.</strong> ${editors || 'A newer version exists.'} Review your text, then reload latest to continue.`;
            conflict.classList.add('active');
            setStatus(`Conflict with version ${data.document.current_version}`);

            const button = document.createElement('button');
            button.className = 'restore';
            button.type = 'button';
            button.textContent = 'Load latest';
            button.addEventListener('click', () => {
                applyDocument(data.document, true);
                hasConflict = false;
                conflict.classList.remove('active');
                setStatus(`Version ${baseVersion} loaded`);
            });
            conflict.appendChild(document.createElement('br'));
            conflict.appendChild(button);
        };

        const applyDocument = (document, overwriteBody) => {
            syncingRemote = true;
            baseVersion = document.current_version;
            lastSavedTitle = document.title;
            lastSavedBody = document.body;

            if (overwriteBody) {
                title.value = document.title;
                body.value = document.body;
            }

            syncingRemote = false;
        };

        const refreshState = async () => {
            if (hasConflict) {
                return;
            }

            try {
                const data = await request(routes.state);

                if (data.document.current_version > baseVersion && body.value === lastSavedBody && title.value === lastSavedTitle) {
                    applyDocument(data.document, true);
                    setStatus(`Version ${baseVersion} loaded`);
                } else if (data.document.current_version > baseVersion) {
                    showConflict({
                        document: data.document,
                        conflicting_revisions: data.revisions.filter((revision) => revision.version > baseVersion),
                    });
                }

                renderCursors(data.cursors);
                renderRevisions(data.revisions);
            } catch (error) {
                setStatus('Connection interrupted');
            }
        };

        const updateCursor = async () => {
            try {
                const start = body.selectionStart ?? 0;
                const end = body.selectionEnd ?? start;
                const data = await request(routes.cursor, {
                    method: 'POST',
                    body: JSON.stringify({
                        position: end,
                        selection_start: start,
                        selection_end: end,
                        editor_name: editorName.value,
                    }),
                });

                renderCursors(data.cursors);
            } catch (error) {
                setStatus('Cursor sync paused');
            }
        };

        const renderCursors = (items) => {
            cursors.innerHTML = '';

            if (!items.length) {
                cursors.innerHTML = '<div class="row"><span>No other editors online</span></div>';
                return;
            }

            items.forEach((item) => {
                const row = document.createElement('div');
                row.className = 'row cursor-row';
                row.innerHTML = `
                    <span class="cursor-color" style="--cursor-color: ${item.color}"></span>
                    <strong>${escapeHtml(item.user_name)}</strong>
                    <span>${item.selection_start === item.selection_end ? `@ ${item.position}` : `${item.selection_start}-${item.selection_end}`}</span>
                `;
                cursors.appendChild(row);
            });
        };

        const renderRevisions = (items) => {
            revisions.innerHTML = '';

            items.forEach((item) => {
                const row = document.createElement('div');
                row.className = 'row';
                row.innerHTML = `
                    <strong>v${item.version} by ${escapeHtml(item.edited_by)}</strong>
                    <span>${escapeHtml(item.created_at)}${item.base_version ? ` from v${item.base_version}` : ''}</span>
                    <p>${escapeHtml(item.summary || 'Edited document')}</p>
                    <p>${escapeHtml(item.preview || 'Blank document')}</p>
                `;

                if (item.version !== baseVersion) {
                    const restore = document.createElement('button');
                    restore.className = 'restore';
                    restore.type = 'button';
                    restore.textContent = 'Restore';
                    restore.addEventListener('click', () => restoreRevision(item.id));
                    row.appendChild(restore);
                }

                revisions.appendChild(row);
            });
        };

        const restoreRevision = async (revisionId) => {
            const url = `/documents/${documentId}/revisions/${revisionId}/restore`;
            setStatus('Restoring...');

            try {
                const data = await request(url, { method: 'POST', body: JSON.stringify({ editor_name: editorName.value }) });
                applyDocument(data.document, true);
                renderRevisions(data.revisions);
                hasConflict = false;
                conflict.classList.remove('active');
                setStatus(`Version ${baseVersion} restored`);
            } catch (error) {
                setStatus('Restore failed');
            }
        };

        const escapeHtml = (value) => String(value ?? '')
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#039;');

        body.addEventListener('input', queueSave);
        title.addEventListener('input', queueSave);
        body.addEventListener('keyup', updateCursor);
        body.addEventListener('click', updateCursor);
        editorName.addEventListener('change', updateCursor);

        refreshState();
        updateCursor();
        setInterval(refreshState, 1600);
        setInterval(updateCursor, 3000);
    </script>
</body>
</html>
