<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Document extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'body',
        'current_version',
        'last_edited_by',
    ];

    protected $casts = [
        'current_version' => 'integer',
    ];

    public function revisions(): HasMany
    {
        return $this->hasMany(DocumentRevision::class)->latest('version');
    }

    public function cursors(): HasMany
    {
        return $this->hasMany(DocumentCursor::class);
    }
}
