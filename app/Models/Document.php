<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;
use App\Models\DocumentSlugHistory;

class Document extends Model
{
    protected $fillable = [
        'title',
        'slug',
        'owner_id',
        'data',
        'is_public',
        'size_bytes'
    ];

    protected $casts = [
        'data' => 'array',
        'is_public' => 'boolean'
    ];
    
    public function getFormattedSizeAttribute()
    {
        $bytes = $this->size_bytes ?? 0;
        if ($bytes < 1024) return $bytes . ' B';
        if ($bytes < 1048576) return round($bytes / 1024, 1) . ' KB';
        return round($bytes / 1048576, 1) . ' MB';
    }
    
    public function calculateSize()
    {
        $this->size_bytes = strlen(json_encode($this->data));
        return $this->size_bytes;
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function collaborators(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'document_collaborators')
                    ->withPivot('permission')
                    ->withTimestamps();
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function fileUploads(): HasMany
    {
        return $this->hasMany(FileUpload::class);
    }

    protected static function boot()
    {
        parent::boot();
        
        static::creating(function ($document) {
            if (empty($document->slug)) {
                $document->slug = static::generateUniqueSlug($document->title);
            }
        });
        
        static::updating(function ($document) {
            // Track slug changes
            if ($document->isDirty('slug') && $document->getOriginal('slug')) {
                DocumentSlugHistory::create([
                    'document_id' => $document->id,
                    'old_slug' => $document->getOriginal('slug'),
                    'new_slug' => $document->slug,
                    'changed_at' => now()
                ]);
            }
            
            if ($document->isDirty('title') && empty($document->slug)) {
                $document->slug = static::generateUniqueSlug($document->title);
            }
        });
    }

    public static function generateUniqueSlug($title)
    {
        $slug = Str::slug($title);
        $originalSlug = $slug;
        $counter = 1;
        
        while (static::where('slug', $slug)->exists()) {
            $slug = $originalSlug . '-' . $counter;
            $counter++;
        }
        
        return $slug;
    }

    public function getRouteKeyName()
    {
        return 'slug';
    }
    
    /**
     * Clean up old slug history entries (keep only last 5 per document)
     */
    public static function cleanupSlugHistory()
    {
        $documents = static::all();
        
        foreach ($documents as $document) {
            $oldEntries = DocumentSlugHistory::where('document_id', $document->id)
                ->orderBy('changed_at', 'desc')
                ->skip(5)
                ->pluck('id');
                
            if ($oldEntries->count() > 0) {
                DocumentSlugHistory::whereIn('id', $oldEntries)->delete();
            }
        }
    }
}
