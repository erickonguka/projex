/**
 * Slug Change Handler
 * Handles document slug changes from other collaborators
 */

class SlugChangeHandler {
    constructor() {
        this.lastTimestamp = 0;
        this.pollInterval = null;
        this.init();
    }

    init() {
        if (window.documentId && window.documentId !== 'demo') {
            this.startPolling();
        }
    }

    startPolling() {
        this.pollInterval = setInterval(() => {
            this.checkForSlugChanges();
        }, 2000); // Check every 2 seconds
    }

    stopPolling() {
        if (this.pollInterval) {
            clearInterval(this.pollInterval);
            this.pollInterval = null;
        }
    }

    checkForSlugChanges() {
        if (!window.documentId || window.documentId === 'demo') return;

        fetch(`/documents/${window.documentId}/changes?since=${this.lastTimestamp}`)
            .then(response => {
                if (response.status === 404) {
                    // Document not found - likely renamed, stop polling
                    this.stopPolling();
                    return null;
                }
                return response.json();
            })
            .then(data => {
                if (!data) return;
                
                if (data.changes && data.changes.length > 0) {
                    data.changes.forEach(change => {
                        if (change.type === 'slug_changed' && change.user_id !== window.userId) {
                            this.handleSlugChange(change);
                        }
                    });
                }
                this.lastTimestamp = data.timestamp;
            })
            .catch(error => {
                if (error.message.includes('404')) {
                    this.stopPolling();
                }
            });
    }

    handleSlugChange(change) {
        const { old_slug, new_slug, redirect_url } = change.data;
        const userName = change.user_name;
        
        // Stop polling to prevent loops
        this.stopPolling();
        
        // Show notification and redirect immediately
        this.showSlugChangeNotification(userName, redirect_url);
        
        // Redirect after short delay
        setTimeout(() => {
            window.location.href = redirect_url;
        }, 2000);
    }

    showSlugChangeNotification(userName, redirectUrl) {
        // Remove any existing notifications
        const existing = document.querySelector('.slug-change-notification');
        if (existing) existing.remove();

        const notification = document.createElement('div');
        notification.className = 'slug-change-notification fixed top-20 left-1/2 transform -translate-x-1/2 bg-blue-500 text-white px-6 py-4 rounded-lg shadow-xl z-[9999] max-w-md text-center';
        notification.innerHTML = `
            <div class="flex items-center gap-3">
                <i class="fas fa-info-circle text-xl"></i>
                <div>
                    <div class="font-semibold mb-1">Document Renamed</div>
                    <div class="text-sm opacity-90">${userName} renamed this document. Redirecting to new URL...</div>
                    <div class="mt-2 flex gap-2 justify-center">
                        <button onclick="window.location.href='${redirectUrl}'" class="bg-white text-blue-500 px-3 py-1 rounded text-sm font-medium hover:bg-gray-100">
                            Go Now
                        </button>
                        <button onclick="this.closest('.slug-change-notification').remove()" class="bg-blue-600 text-white px-3 py-1 rounded text-sm hover:bg-blue-700">
                            Wait
                        </button>
                    </div>
                </div>
            </div>
        `;
        
        document.body.appendChild(notification);
        
        // Auto-remove after 10 seconds
        setTimeout(() => {
            if (notification.parentNode) {
                notification.remove();
            }
        }, 10000);
    }
}

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', () => {
    window.slugChangeHandler = new SlugChangeHandler();
});

// Clean up on page unload
window.addEventListener('beforeunload', () => {
    if (window.slugChangeHandler) {
        window.slugChangeHandler.stopPolling();
    }
});