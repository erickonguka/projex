<!-- Zoom Controls -->
<div class="zoom-controls">
    <button class="tool-button" id="zoomOut" title="Zoom Out">
        <i class="fas fa-minus"></i>
    </button>
    <span id="zoomLevel" class="px-3 py-2 text-sm font-medium text-gray-700">50%</span>
    <button class="tool-button" id="zoomIn" title="Zoom In">
        <i class="fas fa-plus"></i>
    </button>
    <button class="tool-button" id="fitToContent" title="Fit to Content">
        <i class="fas fa-expand-arrows-alt"></i>
    </button>
</div>

<!-- Status Indicator -->
<div class="status-indicator">
    <span id="statusText">Ready to create</span>
</div>

<!-- Mini Sidebar -->
<div class="mini-sidebar">
    <button class="tool-button" id="toggleDocuments" title="Documents">
        <i class="fas fa-folder"></i>
    </button>
    <button class="tool-button" id="toggleComments" title="Comments">
        <i class="fas fa-comments"></i>
    </button>
    <button class="tool-button" id="toggleFiles" title="Files">
        <i class="fas fa-paperclip"></i>
    </button>
    <button class="tool-button" id="shareDocument" title="Share">
        <i class="fas fa-share-alt"></i>
    </button>
</div>

@push('scripts')
<script>
// Controls functionality
$(document).ready(function() {
    // Zoom controls
    $('#zoomIn').on('click', () => {
        if (window.canvas) window.canvas.zoomIn();
    });
    
    $('#zoomOut').on('click', () => {
        if (window.canvas) window.canvas.zoomOut();
    });
    
    $('#fitToContent').on('click', () => {
        if (window.canvas) {
            // Reset zoom and pan
            window.canvas.zoom = 0.5;
            window.canvas.panX = 0;
            window.canvas.panY = 0;
            window.canvas.updateTransform();
            window.canvas.updateZoomDisplay();
        }
    });
    
    // Sidebar toggles
    $('#toggleDocuments').on('click', function() {
        closeAllSidebars();
        $('#sidebar').toggleClass('open');
    });
    
    $('#toggleComments').on('click', function() {
        closeAllSidebars();
        $('#commentsSidebar').toggleClass('open');
        loadComments();
    });
    
    $('#toggleFiles').on('click', function() {
        closeAllSidebars();
        $('#filesSidebar').toggleClass('open');
        loadFiles();
    });
    
    $('#shareDocument').on('click', function() {
        const shareUrl = window.location.href;
        navigator.clipboard.writeText(shareUrl).then(() => {
            showStatus('Document link copied to clipboard', 'success');
        });
    });
});

function closeAllSidebars() {
    $('#sidebar').removeClass('open');
    $('#commentsSidebar').removeClass('open');
    $('#filesSidebar').removeClass('open');
}

function showStatus(message, type = 'info') {
    $('#statusText').text(message);
    
    if (type !== 'info') {
        showNotification(message, type);
    }
    
    setTimeout(() => {
        $('#statusText').text('Ready to create');
    }, 3000);
}
</script>
@endpush