<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Google Docs Clone</title>
    <style>
        :root {
            color-scheme: light;
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            --ink: #1f2937;
            --muted: #6b7280;
            --line: #d8dee7;
            --canvas: #f4f7fb;
            --surface: #ffffff;
            --primary: #2563eb;
            --primary-dark: #1d4ed8;
            --green: #059669;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            background: var(--canvas);
            color: var(--ink);
        }

        .topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding: 18px 28px;
            background: var(--surface);
            border-bottom: 1px solid var(--line);
        }

        .brand {
            display: flex;
            flex-direction: column;
            gap: 2px;
        }

        .brand strong { font-size: 18px; }
        .brand span { color: var(--muted); font-size: 13px; }

        main {
            width: min(1040px, calc(100% - 32px));
            margin: 28px auto;
            display: grid;
            gap: 18px;
        }

        form {
            display: flex;
            gap: 10px;
            background: var(--surface);
            border: 1px solid var(--line);
            border-radius: 8px;
            padding: 14px;
        }

        input {
            flex: 1;
            min-width: 0;
            border: 1px solid var(--line);
            border-radius: 6px;
            padding: 11px 12px;
            font: inherit;
        }

        button, .button {
            border: 0;
            border-radius: 6px;
            background: var(--primary);
            color: white;
            font: inherit;
            font-weight: 700;
            padding: 11px 14px;
            text-decoration: none;
            cursor: pointer;
        }

        button:hover, .button:hover { background: var(--primary-dark); }

        .documents {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 14px;
        }

        .doc {
            display: grid;
            gap: 10px;
            min-height: 140px;
            background: var(--surface);
            border: 1px solid var(--line);
            border-radius: 8px;
            padding: 16px;
            text-decoration: none;
            color: inherit;
        }

        .doc:hover { border-color: #93b4ea; }
        .doc strong { font-size: 17px; }
        .doc p { margin: 0; color: var(--muted); line-height: 1.45; }
        .meta { display: flex; justify-content: space-between; gap: 10px; color: var(--muted); font-size: 13px; }

        @media (max-width: 640px) {
            .topbar, form { flex-direction: column; align-items: stretch; }
        }
    </style>
</head>
<body>
    <header class="topbar">
        <div class="brand">
            <strong>Google Docs Clone</strong>
            <span>Collaborative documents with revisions and active editors</span>
        </div>
    </header>

    <main>
        <form method="post" action="{{ route('documents.store') }}">
            @csrf
            <input name="title" placeholder="New document title" value="{{ old('title') }}" maxlength="255" required>
            <button type="submit">Create</button>
        </form>

        <section class="documents">
            @forelse ($documents as $document)
                <a class="doc" href="{{ route('documents.show', $document) }}">
                    <strong>{{ $document->title }}</strong>
                    <p>{{ Str::limit(preg_replace('/\s+/', ' ', $document->body), 150) ?: 'Blank document' }}</p>
                    <span class="meta">
                        <span>v{{ $document->current_version }}</span>
                        <span>{{ $document->last_edited_by ? 'Edited by '.$document->last_edited_by : 'No edits yet' }}</span>
                    </span>
                </a>
            @empty
                <article class="doc">
                    <strong>No documents yet</strong>
                    <p>Create one to start collaborating.</p>
                </article>
            @endforelse
        </section>
    </main>
</body>
</html>
