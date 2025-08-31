/**
 * Livewire Manager
 * Handles Livewire lifecycle during document operations to prevent 404 errors
 */

class LivewireManager {
    constructor() {
        this.isManaging = false;
        this.originalComponents = new Map();
        this.init();
    }

    init() {
        // Wait for Livewire to be available
        this.waitForLivewire(() => {
            this.setupLivewireHooks();
        });
    }

    waitForLivewire(callback, attempts = 0) {
        if (window.Livewire) {
            callback();
        } else if (attempts < 50) {
            setTimeout(() => this.waitForLivewire(callback, attempts + 1), 100);
        }
    }

    setupLivewireHooks() {
        // Hook into Livewire's request lifecycle
        if (window.Livewire.hook) {
            window.Livewire.hook('request', ({ fail }) => {
                fail(({ status, response }) => {
                    if (status === 404 && this.isManaging) {
                        console.log('Suppressed Livewire 404 during document operation');
                        return false; // Prevent error handling
                    }
                });
            });
        }
    }

    stopLivewire() {
        if (!window.Livewire || this.isManaging) return;
        
        this.isManaging = true;
        console.log('Stopping Livewire for document operation...');

        try {
            // Stop polling for all components
            if (window.Livewire.components) {
                const components = window.Livewire.components.componentsById || {};
                Object.values(components).forEach(component => {
                    if (component.polling) {
                        component.polling = false;
                    }
                    if (component.pollingInterval) {
                        clearInterval(component.pollingInterval);
                        component.pollingInterval = null;
                    }
                });
            }

            // Stop any global Livewire intervals
            if (window.Livewire.stop) {
                window.Livewire.stop();
            }

        } catch (error) {
            console.log('Livewire stop error (expected):', error.message);
        }
    }

    restartLivewire(delay = 1000) {
        if (!this.isManaging) return;

        setTimeout(() => {
            try {
                console.log('Restarting Livewire after document operation...');
                
                if (window.Livewire.start) {
                    window.Livewire.start();
                } else if (window.Livewire.restart) {
                    window.Livewire.restart();
                }

                this.isManaging = false;
            } catch (error) {
                console.log('Livewire restart error (expected):', error.message);
                this.isManaging = false;
            }
        }, delay);
    }

    suppressErrorsTemporarily(duration = 10000) {
        this.stopLivewire();
        
        setTimeout(() => {
            this.restartLivewire();
        }, duration);
    }
}

// Initialize Livewire manager
const livewireManager = new LivewireManager();
window.livewireManager = livewireManager;

// Auto-suppress during document title changes
document.addEventListener('DOMContentLoaded', () => {
    const confirmBtn = document.getElementById('confirmTitleBtn');
    if (confirmBtn) {
        confirmBtn.addEventListener('click', () => {
            livewireManager.suppressErrorsTemporarily(15000);
        });
    }
});