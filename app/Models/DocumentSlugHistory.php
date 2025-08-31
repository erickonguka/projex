<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentSlugHistory extends Model
{
    protected $table = 'document_slug_history';
    
    protected $fillable = [
        'document_id',
        'old_slug',
        'new_slug',
        'changed_at'
    ];

    protected $casts = [
        'changed_at' => 'datetime'
    ];

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }
}