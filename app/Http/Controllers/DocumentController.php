<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\DocumentCursor;
use App\Models\DocumentRevision;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DocumentController extends Controller
{
    public function index(): View
    {
        return view('documents.index', [
            'documents' => Document::latest('updated_at')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
        ]);

        $document = DB::transaction(function () use ($validated) {
            $document = Document::create([
                'title' => $validated['title'],
                'body' => '',
                'current_version' => 1,
                'last_edited_by' => $this->editorName(request()),
            ]);

            $document->revisions()->create([
                'version' => 1,
                'body' => '',
                'edited_by' => $document->last_edited_by,
                'summary' => 'Created document',
                'base_version' => null,
            ]);

            return $document;
        });

        return redirect()->route('documents.show', $document);
    }

    public function show(Request $request, Document $document): View
    {
        $request->session()->put('editor_name', $this->editorName($request));
        $request->session()->put('editor_color', $this->editorColor($request));

        return view('documents.show', [
            'document' => $document,
            'editorName' => $request->session()->get('editor_name'),
            'editorColor' => $request->session()->get('editor_color'),
            'sessionId' => $request->session()->getId(),
        ]);
    }

    public function state(Request $request, Document $document): JsonResponse
    {
        $this->forgetStaleCursors($document);

        return response()->json([
            'document' => $this->documentPayload($document->fresh()),
            'cursors' => $this->cursorPayload($document, $request->session()->getId()),
            'revisions' => $this->revisionPayload($document),
        ]);
    }

    public function update(Request $request, Document $document): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'body' => ['present', 'nullable', 'string'],
            'base_version' => ['required', 'integer', 'min:1'],
            'summary' => ['nullable', 'string', 'max:160'],
            'editor_name' => ['nullable', 'string', 'max:80'],
        ]);

        $editorName = $this->editorName($request);

        $result = DB::transaction(function () use ($document, $validated, $editorName) {
            $lockedDocument = Document::query()->lockForUpdate()->findOrFail($document->id);

            if ($validated['base_version'] !== $lockedDocument->current_version) {
                return [
                    'conflict' => true,
                    'document' => $this->documentPayload($lockedDocument),
                    'conflicting_revisions' => DocumentRevision::query()
                        ->where('document_id', $lockedDocument->id)
                        ->where('version', '>', $validated['base_version'])
                        ->oldest('version')
                        ->get()
                        ->map(fn (DocumentRevision $revision) => $this->revisionItem($revision))
                        ->values(),
                ];
            }

            $body = $validated['body'] ?? '';
            $nextVersion = $lockedDocument->current_version + 1;
            $oldBody = $lockedDocument->body;
            $bodyChanged = $oldBody !== $body;
            $titleChanged = array_key_exists('title', $validated) && $lockedDocument->title !== $validated['title'];

            if (! $bodyChanged && ! $titleChanged) {
                return [
                    'conflict' => false,
                    'unchanged' => true,
                    'document' => $this->documentPayload($lockedDocument),
                ];
            }

            $lockedDocument->fill([
                'title' => $validated['title'] ?? $lockedDocument->title,
                'body' => $body,
                'current_version' => $nextVersion,
                'last_edited_by' => $editorName,
            ])->save();

            $lockedDocument->revisions()->create([
                'version' => $nextVersion,
                'base_version' => $validated['base_version'],
                'body' => $body,
                'edited_by' => $editorName,
                'summary' => ($validated['summary'] ?? null) ?: $this->summarizeChange($oldBody, $body),
            ]);

            return [
                'conflict' => false,
                'unchanged' => false,
                'document' => $this->documentPayload($lockedDocument),
            ];
        });

        if ($result['conflict']) {
            return response()->json([
                'message' => 'Someone else saved a newer version first.',
                ...$result,
            ], 409);
        }

        return response()->json($result);
    }

    public function cursor(Request $request, Document $document): JsonResponse
    {
        $validated = $request->validate([
            'position' => ['required', 'integer', 'min:0'],
            'selection_start' => ['nullable', 'integer', 'min:0'],
            'selection_end' => ['nullable', 'integer', 'min:0'],
            'editor_name' => ['nullable', 'string', 'max:80'],
        ]);

        DocumentCursor::updateOrCreate(
            [
                'document_id' => $document->id,
                'session_id' => $request->session()->getId(),
            ],
            [
                'user_name' => $this->editorName($request),
                'color' => $this->editorColor($request),
                'position' => $validated['position'],
                'selection_start' => $validated['selection_start'] ?? $validated['position'],
                'selection_end' => $validated['selection_end'] ?? $validated['position'],
                'last_seen_at' => now(),
            ],
        );

        return response()->json([
            'cursors' => $this->cursorPayload($document, $request->session()->getId()),
        ]);
    }

    public function restore(Request $request, Document $document, DocumentRevision $revision): JsonResponse
    {
        abort_if($revision->document_id !== $document->id, 404);

        $editorName = $this->editorName($request);

        $document = DB::transaction(function () use ($document, $revision, $editorName) {
            $lockedDocument = Document::query()->lockForUpdate()->findOrFail($document->id);
            $nextVersion = $lockedDocument->current_version + 1;

            $lockedDocument->fill([
                'body' => $revision->body,
                'current_version' => $nextVersion,
                'last_edited_by' => $editorName,
            ])->save();

            $lockedDocument->revisions()->create([
                'version' => $nextVersion,
                'base_version' => $lockedDocument->current_version - 1,
                'body' => $revision->body,
                'edited_by' => $editorName,
                'summary' => "Restored version {$revision->version}",
            ]);

            return $lockedDocument;
        });

        return response()->json([
            'document' => $this->documentPayload($document),
            'revisions' => $this->revisionPayload($document),
        ]);
    }

    private function documentPayload(Document $document): array
    {
        return [
            'id' => $document->id,
            'title' => $document->title,
            'body' => $document->body,
            'current_version' => $document->current_version,
            'last_edited_by' => $document->last_edited_by,
            'updated_at' => $document->updated_at?->diffForHumans(),
        ];
    }

    private function revisionPayload(Document $document): array
    {
        return $document->revisions()
            ->limit(30)
            ->get()
            ->map(fn (DocumentRevision $revision) => $this->revisionItem($revision))
            ->values()
            ->all();
    }

    private function revisionItem(DocumentRevision $revision): array
    {
        return [
            'id' => $revision->id,
            'version' => $revision->version,
            'base_version' => $revision->base_version,
            'edited_by' => $revision->edited_by,
            'summary' => $revision->summary,
            'created_at' => $revision->created_at?->format('M j, Y H:i:s'),
            'preview' => Str::limit(preg_replace('/\s+/', ' ', $revision->body), 120),
        ];
    }

    private function cursorPayload(Document $document, string $sessionId): array
    {
        return $document->cursors()
            ->where('session_id', '!=', $sessionId)
            ->where('last_seen_at', '>=', now()->subSeconds(20))
            ->oldest('user_name')
            ->get()
            ->map(fn (DocumentCursor $cursor) => [
                'user_name' => $cursor->user_name,
                'color' => $cursor->color,
                'position' => $cursor->position,
                'selection_start' => $cursor->selection_start,
                'selection_end' => $cursor->selection_end,
                'last_seen' => $cursor->last_seen_at?->diffForHumans(),
            ])
            ->values()
            ->all();
    }

    private function editorName(Request $request): string
    {
        $name = $request->string('editor_name')->trim()->limit(80)->toString()
            ?: $request->session()->get('editor_name');

        if (! $name) {
            $name = 'Editor '.Str::upper(Str::random(4));
        }

        $request->session()->put('editor_name', $name);

        return $name;
    }

    private function editorColor(Request $request): string
    {
        $color = $request->session()->get('editor_color');

        if (! $color) {
            $palette = ['#2563eb', '#059669', '#dc2626', '#7c3aed', '#0891b2', '#c2410c'];
            $color = $palette[random_int(0, count($palette) - 1)];
            $request->session()->put('editor_color', $color);
        }

        return $color;
    }

    private function forgetStaleCursors(Document $document): void
    {
        $document->cursors()
            ->where('last_seen_at', '<', now()->subMinute())
            ->delete();
    }

    private function summarizeChange(string $oldBody, string $newBody): string
    {
        $oldLength = mb_strlen($oldBody);
        $newLength = mb_strlen($newBody);
        $delta = $newLength - $oldLength;

        return match (true) {
            $delta > 0 => "Added {$delta} characters",
            $delta < 0 => 'Removed '.abs($delta).' characters',
            default => 'Edited document',
        };
    }
}
