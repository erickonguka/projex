<?php

use Illuminate\Support\Facades\Broadcast;
use App\Models\Document;
use App\Models\DocumentCollaborator;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
|
| Here you may register all of the event broadcasting channels that your
| application supports. The given channel authorization callbacks are
| used to check if an authenticated user can listen to the channel.
|
*/

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('document.{documentId}', function ($user, $documentId) {
    $document = Document::find($documentId);
    
    if (!$document) {
        return false;
    }
    
    // Check if user is owner
    if ($document->owner_id === $user->id) {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'role' => 'owner'
        ];
    }
    
    // Check if user is collaborator
    $collaboration = DocumentCollaborator::where('document_id', $documentId)
        ->where('user_id', $user->id)
        ->where('status', 'accepted')
        ->first();
    
    if ($collaboration) {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'role' => $collaboration->permission
        ];
    }
    
    // Check if document is public
    return $document->is_public ? [
        'id' => $user->id,
        'name' => $user->name,
        'role' => 'viewer'
    ] : false;
});