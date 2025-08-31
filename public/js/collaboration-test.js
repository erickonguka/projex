// Simple collaboration test
console.log('Testing collaboration system...');

// Test if collaboration manager exists
setTimeout(() => {
    if (window.collaboration) {
        console.log('✅ Collaboration manager found');
        console.log('Document ID:', window.collaboration.documentId);
        console.log('User ID:', window.collaboration.currentUser.id);
        
        // Test broadcast
        window.collaboration.broadcastDocumentChange('test', { message: 'Hello from collaboration test' });
        console.log('✅ Test broadcast sent');
        
        // Test polling
        window.collaboration.checkForDocumentUpdates();
        console.log('✅ Test polling executed');
    } else {
        console.log('❌ Collaboration manager not found');
    }
}, 2000);

// Test if app exists
setTimeout(() => {
    if (window.app) {
        console.log('✅ App found');
        console.log('Current document blocks:', window.app.currentDocument?.blocks?.length || 0);
    } else {
        console.log('❌ App not found');
    }
}, 1000);