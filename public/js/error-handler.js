/**
 * Global Error Handler
 * Prevents unwanted error modals and handles errors gracefully
 */

// Suppress default browser error dialogs for 404s during document renaming
window.addEventListener('error', function(event) {
    // Suppress 404 errors that occur during document renaming
    if (event.message && event.message.includes('404')) {
        event.preventDefault();
        return false;
    }
});

// Handle unhandled promise rejections
window.addEventListener('unhandledrejection', function(event) {
    // Suppress 404 promise rejections during document operations and Livewire errors
    if (event.reason && (
        event.reason.message?.includes('404') || 
        event.reason.message?.includes('Failed to fetch') ||
        event.reason.message?.includes('livewire/update') ||
        event.reason.toString().includes('404') ||
        event.reason.toString().includes('livewire')
    )) {
        event.preventDefault();
        console.log('Suppressed error during document operation:', event.reason.message || event.reason.toString());
        return false;
    }
});

// Override fetch to handle 404s gracefully during document operations
const originalFetch = window.fetch;
window.fetch = function(...args) {
    return originalFetch.apply(this, args)
        .then(response => {
            // Suppress Livewire 404 errors specifically
            if (response.status === 404 && args[0] && args[0].includes('/livewire/update')) {
                console.log('Suppressed Livewire 404 error:', args[0]);
            }
            return response;
        })
        .catch(error => {
            // Don't show errors for document-related 404s or Livewire errors
            if (args[0] && (
                (args[0].includes('/documents/') && error.message.includes('404')) ||
                args[0].includes('/livewire/update')
            )) {
                console.log('Suppressed 404 error:', args[0]);
                return Promise.reject(error);
            }
            throw error;
        });
};