/**
 * Document Title Handler
 * Handles document title changes and URL updates when slug changes
 */

class DocumentTitleHandler {
    constructor() {
        this.originalTitle = '';
        this.titleInput = null;
        this.confirmBtn = null;
        this.init();
    }

    init() {
        this.titleInput = document.getElementById('documentTitle');
        this.confirmBtn = document.getElementById('confirmTitleBtn');
        
        if (!this.titleInput || !this.confirmBtn) return;
        
        this.originalTitle = this.titleInput.value || '';
        this.setupEventListeners();
    }

    setupEventListeners() {
        // Show confirm button when title changes
        this.titleInput.addEventListener('input', () => {
            const newTitle = this.titleInput.value.trim();
            if (newTitle !== this.originalTitle && newTitle) {
                this.confirmBtn.classList.remove('hidden');
            } else {
                this.confirmBtn.classList.add('hidden');
            }
        });

        // Save title on confirm button click
        this.confirmBtn.addEventListener('click', () => this.saveTitle());

        // Handle keyboard shortcuts
        this.titleInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                this.saveTitle();
            }
            if (e.key === 'Escape') {
                this.cancelEdit();
            }
        });
    }

    saveTitle() {
        const newTitle = this.titleInput.value.trim();
        if (!newTitle || newTitle === this.originalTitle) return;

        this.setLoading(true);

        // Handle demo mode
        if (window.isDemoMode) {
            this.saveDemoTitle(newTitle);
            return;
        }

        // Save to server
        this.saveServerTitle(newTitle);
    }

    saveDemoTitle(newTitle) {
        // Update localStorage for demo
        localStorage.setItem('demo_document_title', newTitle);
        const demoData = JSON.parse(localStorage.getItem('demo_document') || '{}');
        demoData.title = newTitle;
        localStorage.setItem('demo_document', JSON.stringify(demoData));

        // Update UI
        this.updateUI(newTitle);
        this.showStatus('Demo title updated locally', 'success');
    }

    saveServerTitle(newTitle) {
        const currentSlug = window.documentSlug || document.location.pathname.split('/').pop();
        
        // Stop any ongoing polling to prevent 404 errors
        if (window.slugChangeHandler) {
            window.slugChangeHandler.stopPolling();
        }
        
        // Stop Livewire to prevent 404 errors during slug change
        if (window.livewireManager) {
            window.livewireManager.stopLivewire();
        }
        
        fetch(`/documents/${currentSlug}`, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: JSON.stringify({ title: newTitle })
        })
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                this.handleSuccessfulSave(data, newTitle);
            } else {
                this.handleSaveError('Failed to update title');
            }
        })
        .catch(error => {
            console.error('Title save error:', error);
            this.handleSaveError('Error updating title');
        });
    }

    handleSuccessfulSave(data, newTitle) {
        // Check if slug changed
        const currentSlug = window.documentSlug || document.location.pathname.split('/').pop();
        const newSlug = data.slug;
        
        if (newSlug && newSlug !== currentSlug) {
            // Slug changed - need to redirect
            this.handleSlugChange(data, newTitle);
        } else {
            // Just update UI
            this.updateUI(newTitle);
            this.showStatus('Title updated successfully', 'success');
        }
    }

    handleSlugChange(data, newTitle) {
        // Save current document state before redirect
        if (window.app && window.app.currentDocument) {
            window.app.saveDocument().then(() => {
                this.redirectToNewSlug(data.redirect_url || `/d/${data.slug}`, newTitle);
            }).catch(() => {
                // Even if save fails, redirect anyway
                this.redirectToNewSlug(data.redirect_url || `/d/${data.slug}`, newTitle);
            });
        } else {
            this.redirectToNewSlug(data.redirect_url || `/d/${data.slug}`, newTitle);
        }
    }

    redirectToNewSlug(newUrl, newTitle) {
        this.showStatus('Title updated! URL changed, redirecting...', 'success');
        
        // Update browser history to avoid back button issues
        if (window.history && window.history.replaceState) {
            window.history.replaceState(null, newTitle + ' - Projex', newUrl);
        }
        
        // Show notification about URL change
        const notification = document.createElement('div');
        notification.className = 'fixed top-20 left-1/2 transform -translate-x-1/2 bg-blue-500 text-white px-6 py-3 rounded-lg shadow-lg z-[9999] max-w-md text-center';
        notification.innerHTML = `
            <div class="flex items-center gap-3">
                <i class="fas fa-info-circle"></i>
                <div>
                    <div class="font-semibold">Document URL Updated</div>
                    <div class="text-sm opacity-90">The document URL changed because you renamed it. Old links will redirect here automatically.</div>
                </div>
            </div>
        `;
        document.body.appendChild(notification);
        
        // Restart Livewire before redirect
        if (window.livewireManager) {
            window.livewireManager.restartLivewire(500);
        }
        
        // Redirect after showing notification
        setTimeout(() => {
            window.location.href = newUrl;
        }, 2000);
        
        // Remove notification after redirect
        setTimeout(() => {
            if (notification.parentNode) {
                notification.remove();
            }
        }, 3000);
    }

    handleSaveError(message) {
        this.titleInput.value = this.originalTitle;
        this.setLoading(false);
        this.confirmBtn.classList.add('hidden');
        this.showStatus(message, 'error');
    }

    updateUI(newTitle) {
        this.originalTitle = newTitle;
        this.setLoading(false);
        this.confirmBtn.classList.add('hidden');
        
        // Update page title
        document.title = newTitle + ' - Projex';
        
        // Update sidebar title if exists
        const sidebarTitle = document.querySelector('.demo-title');
        if (sidebarTitle) {
            sidebarTitle.textContent = newTitle;
        }
        
        // Update any other title references
        const docItems = document.querySelectorAll(`[data-doc-id="${window.documentId}"] .doc-title`);
        docItems.forEach(item => item.textContent = newTitle);
        
        // Reload collaborators to update document title there too
        if (window.loadCollaborators && typeof window.loadCollaborators === 'function') {
            window.loadCollaborators();
        }
    }

    cancelEdit() {
        this.titleInput.value = this.originalTitle;
        this.confirmBtn.classList.add('hidden');
        this.titleInput.blur();
    }

    setLoading(loading) {
        if (loading) {
            this.confirmBtn.textContent = '...';
            this.confirmBtn.disabled = true;
        } else {
            this.confirmBtn.textContent = '✓';
            this.confirmBtn.disabled = false;
        }
    }

    showStatus(message, type = 'info') {
        if (window.app && window.app.showStatus) {
            window.app.showStatus(message, type);
        } else {
            console.log(`[${type.toUpperCase()}] ${message}`);
        }
    }
    

}

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', () => {
    new DocumentTitleHandler();
});

// Export for use in other scripts
window.DocumentTitleHandler = DocumentTitleHandler;