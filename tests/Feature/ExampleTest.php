<?php

namespace Tests\Feature;

use App\Models\Document;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_stale_document_edits_return_conflict_details(): void
    {
        $document = Document::create([
            'title' => 'Shared draft',
            'body' => 'First version',
            'current_version' => 1,
            'last_edited_by' => 'Ari',
        ]);

        $document->revisions()->create([
            'version' => 1,
            'body' => 'First version',
            'edited_by' => 'Ari',
            'summary' => 'Initial document',
        ]);

        $this->patchJson(route('documents.update', $document), [
            'body' => 'Second version',
            'base_version' => 1,
            'editor_name' => 'Bima',
        ])->assertOk();

        $this->patchJson(route('documents.update', $document), [
            'body' => 'Competing version',
            'base_version' => 1,
            'editor_name' => 'Citra',
        ])
            ->assertConflict()
            ->assertJsonPath('document.current_version', 2)
            ->assertJsonPath('conflicting_revisions.0.edited_by', 'Bima');
    }
}
