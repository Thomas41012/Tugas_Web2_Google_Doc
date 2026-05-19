<?php

namespace Database\Seeders;

use App\Models\Document;
use App\Models\DocumentRevision;
use Illuminate\Database\Seeder;

class DocumentSeeder extends Seeder
{
    public function run(): void
    {
        $document = Document::firstOrCreate(
            ['title' => 'Product planning notes'],
            [
                'body' => "Welcome to the collaborative editor.\n\nOpen this document in two browser windows, choose different names, and type in both to see live saves, cursors, conflict notices, and version history.",
                'current_version' => 1,
                'last_edited_by' => 'System',
            ],
        );

        DocumentRevision::firstOrCreate(
            ['document_id' => $document->id, 'version' => 1],
            [
                'body' => $document->body,
                'edited_by' => 'System',
                'summary' => 'Initial document',
                'base_version' => null,
            ],
        );
    }
}
