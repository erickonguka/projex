// Database-based real-time collaboration (no WebSocket server needed)
class DatabaseCollaboration {
    constructor(documentId) {
        this.documentId = documentId;
        this.lastEventId = 0;
        this.pollInterval = 1000; // 1 second
        this.startPolling();
    }

    startPolling() {
        setInterval(() => {
            this.fetchEvents();
        }, this.pollInterval);
    }

    fetchEvents() {
        fetch(`/documents/${this.documentId}/events?after=${this.lastEventId}`)
            .then(response => response.json())
            .then(events => {
                events.forEach(event => {
                    this.handleEvent(event);
                    this.lastEventId = Math.max(this.lastEventId, event.id);
                });
            });
    }

    handleEvent(event) {
        const data = JSON.parse(event.data);
        
        switch(event.event) {
            case 'document.updated':
                this.applyDocumentChange(data);
                break;
            case 'cursor.moved':
                this.updateCursor(data);
                break;
        }
    }

    broadcast(eventName, data) {
        fetch(`/documents/${this.documentId}/broadcast`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify({
                event: eventName,
                data: data
            })
        });
    }

    applyDocumentChange(data) {
        if (data.type === 'block_added') {
            addBlockToCanvas(data.block);
        } else if (data.type === 'block_updated') {
            updateBlockOnCanvas(data.block);
        }
    }

    updateCursor(data) {
        showCollaboratorCursor(data.user_id, data.x, data.y);
    }
}

// Initialize for cPanel compatibility
if (typeof window !== 'undefined') {
    window.DatabaseCollaboration = DatabaseCollaboration;
}