<?php

namespace App\Services;

use App\Models\Document;
use App\Models\Activity;
use App\Models\DocumentCollaborator;
use App\Mail\CollaborationActivity;
use Illuminate\Support\Facades\Mail;

class CollaborationNotificationService
{
    public static function notifyCollaborators(Document $document, Activity $activity)
    {
        // Only notify for important activities
        if (!$activity->is_important) {
            return;
        }

        // Get collaborators who want notifications
        $collaborators = DocumentCollaborator::where('document_id', $document->id)
            ->where('status', 'accepted')
            ->where('email_notifications', true)
            ->where('user_id', '!=', $activity->user_id) // Don't notify the person who made the change
            ->whereNull('last_notification_sent')
            ->orWhere('last_notification_sent', '<', now()->subHours(2)) // Rate limit: max 1 email per 2 hours
            ->get();

        foreach ($collaborators as $collaborator) {
            try {
                Mail::to($collaborator->email)->send(new CollaborationActivity(
                    $document,
                    $activity,
                    $collaborator->email
                ));

                $collaborator->update(['last_notification_sent' => now()]);
            } catch (\Exception $e) {
                \Log::error('Failed to send collaboration notification: ' . $e->getMessage());
            }
        }

        $activity->update(['notification_sent' => true]);
    }

    public static function markAsImportant(string $action): bool
    {
        $importantActions = [
            'document_created',
            'document_deleted',
            'collaborator_added',
            'collaborator_removed',
            'major_content_change', // When >50% of blocks are modified
            'document_shared',
            'document_privacy_changed'
        ];

        return in_array($action, $importantActions);
    }
}