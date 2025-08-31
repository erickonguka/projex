<!-- WebSocket Real-time Collaboration Scripts -->
<script src="https://js.pusher.com/8.2.0/pusher.min.js"></script>
<script>
// Initialize Laravel Echo with Pusher
window.Pusher = Pusher;

// Configure Pusher for local development
window.Echo = new Echo({
    broadcaster: 'pusher',
    key: 'local-key',
    cluster: 'mt1',
    wsHost: window.location.hostname,
    wsPort: 6001,
    wssPort: 6001,
    forceTLS: false,
    encrypted: false,
    disableStats: true,
    enabledTransports: ['ws', 'wss'],
    auth: {
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        }
    }
});

// Test connection
window.Echo.connector.pusher.connection.bind('connected', function() {
    console.log('WebSocket connected successfully');
});

window.Echo.connector.pusher.connection.bind('error', function(error) {
    console.error('WebSocket connection error:', error);
});
</script>

<!-- Include WebSocket Collaboration Manager -->
<script src="{{ asset('js/websocket-collaboration.js') }}"></script>

<style>
@keyframes typing-pulse {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.5; }
}

.typing-indicator {
    animation: typing-pulse 1s infinite;
}

.collaborator-cursor {
    transition: all 0.1s ease-out;
}
</style>