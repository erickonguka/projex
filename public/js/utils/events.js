// Event Bus for component communication
class EventBus {
    constructor() {
        this.events = {};
    }

    on(event, callback) {
        if (!this.events[event]) {
            this.events[event] = [];
        }
        this.events[event].push(callback);
    }

    off(event, callback) {
        if (!this.events[event]) return;
        
        const index = this.events[event].indexOf(callback);
        if (index > -1) {
            this.events[event].splice(index, 1);
        }
    }

    emit(event, data) {
        if (!this.events[event]) return;
        
        this.events[event].forEach(callback => {
            try {
                callback(data);
            } catch (error) {
                console.error(`Error in event handler for ${event}:`, error);
            }
        });
    }

    once(event, callback) {
        const onceCallback = (data) => {
            callback(data);
            this.off(event, onceCallback);
        };
        this.on(event, onceCallback);
    }
}

// Global event bus instance
const eventBus = new EventBus();

// Keyboard Manager for handling shortcuts
class KeyboardManager {
    constructor() {
        this.shortcuts = new Map();
        this.init();
    }

    init() {
        document.addEventListener('keydown', this.handleKeyDown.bind(this));
    }

    register(shortcut, callback, description = '') {
        this.shortcuts.set(shortcut.toLowerCase(), {
            callback,
            description
        });
    }

    unregister(shortcut) {
        this.shortcuts.delete(shortcut.toLowerCase());
    }

    handleKeyDown(event) {
        // Don't handle shortcuts when typing in inputs
        if (event.target.tagName === 'INPUT' || 
            event.target.tagName === 'TEXTAREA' || 
            event.target.contentEditable === 'true') {
            return;
        }

        const shortcut = this.getShortcutString(event);
        const handler = this.shortcuts.get(shortcut);
        
        if (handler) {
            event.preventDefault();
            handler.callback(event);
        }
    }

    getShortcutString(event) {
        const parts = [];
        
        if (event.ctrlKey || event.metaKey) parts.push('ctrl');
        if (event.altKey) parts.push('alt');
        if (event.shiftKey) parts.push('shift');
        
        parts.push(event.key.toLowerCase());
        
        return parts.join('+');
    }

    getRegisteredShortcuts() {
        return Array.from(this.shortcuts.entries()).map(([shortcut, handler]) => ({
            shortcut,
            description: handler.description
        }));
    }
}

// Global keyboard manager instance
const keyboardManager = new KeyboardManager();

// Export for global access
window.eventBus = eventBus;
window.keyboardManager = keyboardManager;