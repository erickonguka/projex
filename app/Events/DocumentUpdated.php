<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class DocumentUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $documentId;
    public $changeType;
    public $changeData;
    public $userId;
    public $userName;

    public function __construct($documentId, $changeType, $changeData, $userId, $userName)
    {
        $this->documentId = $documentId;
        $this->changeType = $changeType;
        $this->changeData = $changeData;
        $this->userId = $userId;
        $this->userName = $userName;
    }

    public function broadcastOn()
    {
        return new PresenceChannel('document.' . $this->documentId);
    }

    public function broadcastWith()
    {
        return [
            'type' => $this->changeType,
            'data' => $this->changeData,
            'user_id' => $this->userId,
            'user_name' => $this->userName,
            'timestamp' => now()->timestamp * 1000
        ];
    }

    public function broadcastAs()
    {
        return 'document.updated';
    }
}