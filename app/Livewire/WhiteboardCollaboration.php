<?php

namespace App\Livewire;

use Livewire\Component;
use App\Models\Document;

class WhiteboardCollaboration extends Component
{
    public $documentId;
    public $documentData;
    public $lastBlockId;
    
    protected $listeners = ['refreshDocument' => '$refresh'];
    
    public function mount($documentId)
    {
        $this->documentId = $documentId;
        $this->loadDocument();
    }
    
    public function loadDocument()
    {
        $document = Document::find($this->documentId);
        if ($document && $document->data !== $this->documentData) {
            // Ensure document has proper structure
            $data = $document->data;
            if (!isset($data['connections'])) $data['connections'] = [];
            if (!isset($data['groups'])) $data['groups'] = [];
            if (!isset($data['blocks'])) $data['blocks'] = [];
            
            $this->documentData = $data;
            $this->checkForActivity($document);
            $this->dispatch('refreshDocument');
        }
    }
    
    private function checkForActivity($document)
    {
        $lastActivity = cache()->get("document_{$this->documentId}_last_activity");
        $currentActivity = $document->updated_at->timestamp;
        
        if ($lastActivity && $currentActivity > $lastActivity) {
            // Get specific activity from cache if available
            $activityMessage = cache()->get("document_{$this->documentId}_activity_message", null);
            if ($activityMessage) {
                $this->dispatch('collaboratorActivity', [
                    'message' => $activityMessage,
                    'timestamp' => now()->toISOString()
                ]);
                cache()->forget("document_{$this->documentId}_activity_message");
            }
        }
        
        cache()->put("document_{$this->documentId}_last_activity", $currentActivity, 300);
    }
    
    public function updateDocument($data, $lastBlockId = null, $activityMessage = null)
    {
        $document = Document::find($this->documentId);
        if ($document) {
            $document->data = $data;
            $document->save();
            $this->lastBlockId = $lastBlockId;
            
            // Store specific activity message for other collaborators
            if ($activityMessage) {
                cache()->put("document_{$this->documentId}_activity_message", $activityMessage, 60);
            }
        }
    }
    

    
    public function render()
    {
        return view('livewire.whiteboard-collaboration');
    }
}