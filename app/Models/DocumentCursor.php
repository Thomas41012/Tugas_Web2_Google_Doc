<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentCursor extends Model
{
    use HasFactory;

    protected $fillable = [
        'document_id',
        'session_id',
        'user_name',
        'color',
        'position',
        'selection_start',
        'selection_end',
        'last_seen_at',
    ];

    protected $casts = [
        'position' => 'integer',
        'selection_start' => 'integer',
        'selection_end' => 'integer',
        'last_seen_at' => 'datetime',
    ];

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }
}
