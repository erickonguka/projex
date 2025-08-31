<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentCollaborator extends Model
{
    protected $fillable = [
        'document_id',
        'user_id',
        'email',
        'permission',
        'invitation_token',
        'status',
        'invited_at',
        'last_activity_at',
        'email_notifications',
        'last_notification_sent'
    ];

    protected $casts = [
        'invited_at' => 'datetime',
        'last_activity_at' => 'datetime',
        'last_notification_sent' => 'datetime',
        'email_notifications' => 'boolean'
    ];

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'accepted' && 
               $this->last_activity_at && 
               $this->last_activity_at->gt(now()->subMinutes(30));
    }
}