@props(['mode' => 'design'])

<div id="toolbars">
    <!-- Design Toolbar -->
    <div class="floating-toolbar" id="designToolbar" style="{{ $mode !== 'design' ? 'display: none;' : '' }}">
        <button class="tool-button active" data-tool="select" title="Select">
            <i class="fas fa-mouse-pointer"></i>
        </button>
        <div class="w-px h-6 bg-gray-300 mx-1"></div>
        <button class="tool-button" data-tool="text" title="Text">
            <i class="fas fa-font"></i>
        </button>
        <button class="tool-button" data-tool="heading" title="Heading">
            <i class="fas fa-heading"></i>
        </button>
        <button class="tool-button" data-tool="paragraph" title="Paragraph">
            <i class="fas fa-paragraph"></i>
        </button>
        <button class="tool-button" data-tool="list" title="List">
            <i class="fas fa-list"></i>
        </button>
        <button class="tool-button" data-tool="table" title="Table">
            <i class="fas fa-table"></i>
        </button>
        <div class="w-px h-6 bg-gray-300 mx-1"></div>
        <button class="tool-button" data-tool="image" title="Image">
            <i class="fas fa-image"></i>
        </button>
        <button class="tool-button" data-tool="link" title="Link">
            <i class="fas fa-link"></i>
        </button>
        <button class="tool-button" data-tool="code" title="Code">
            <i class="fas fa-code"></i>
        </button>
    </div>

    <!-- View Toolbar -->
    <div class="floating-toolbar" id="viewToolbar" style="{{ $mode !== 'view' ? 'display: none;' : '' }}">
        <button class="tool-button" id="fitToContentBtn" title="Fit to Content">
            <i class="fas fa-expand-arrows-alt"></i>
        </button>
        <button class="tool-button" id="fullscreenBtn" title="Fullscreen">
            <i class="fas fa-expand"></i>
        </button>
        <button class="tool-button" id="exportBtn" title="Export">
            <i class="fas fa-download"></i>
        </button>
    </div>

    <!-- Comment Toolbar -->
    <div class="floating-toolbar" id="commentToolbar" style="{{ $mode !== 'comment' ? 'display: none;' : '' }}">
        <button class="tool-button active" data-comment-tool="add" title="Add Comment">
            <i class="fas fa-comment-plus"></i>
        </button>
        <button class="tool-button" data-comment-tool="resolve" title="Resolve">
            <i class="fas fa-check-circle"></i>
        </button>
        <button class="tool-button" id="showAllCommentsBtn" title="Show All">
            <i class="fas fa-comments"></i>
        </button>
    </div>
</div>

@push('scripts')
<script>
// Toolbar functionality
class WhiteboardToolbar {
    constructor() {
        this.currentTool = 'select';
        this.currentCommentTool = 'add';
        this.init();
    }

    init() {
        this.setupEventListeners();
    }

    setupEventListeners() {
        // Tool selection
        $('.tool-button[data-tool]').on('click', (e) => {
            const tool = $(e.currentTarget).data('tool');
            this.selectTool(tool);
        });

        // Comment tool selection
        $('.tool-button[data-comment-tool]').on('click', (e) => {
            const tool = $(e.currentTarget).data('comment-tool');
            this.selectCommentTool(tool);
        });

        // Action buttons
        $('#undoBtn').on('click', () => this.undo());
        $('#redoBtn').on('click', () => this.redo());
        $('#saveBtn').on('click', () => this.save());
        $('#fitToContentBtn').on('click', () => this.fitToContent());
        $('#fullscreenBtn').on('click', () => this.toggleFullscreen());
        $('#exportBtn').on('click', () => this.exportDocument());
        $('#showAllCommentsBtn').on('click', () => this.showAllComments());
    }

    selectTool(tool) {
        this.currentTool = tool;
        $('.tool-button[data-tool]').removeClass('active');
        $(`.tool-button[data-tool="${tool}"]`).addClass('active');
        
        // Update cursor and mode
        this.updateCanvasCursor(tool);
        showStatus(`Tool: ${tool.charAt(0).toUpperCase() + tool.slice(1)}`);
    }

    selectCommentTool(tool) {
        this.currentCommentTool = tool;
        $('.tool-button[data-comment-tool]').removeClass('active');
        $(`.tool-button[data-comment-tool="${tool}"]`).addClass('active');
        
        showStatus(`Comment tool: ${tool.charAt(0).toUpperCase() + tool.slice(1)}`);
    }

    updateCanvasCursor(tool) {
        const container = $('#canvasContainer');
        switch(tool) {
            case 'select':
                container.css('cursor', 'default');
                break;
            case 'text':
            case 'heading':
            case 'paragraph':
                container.css('cursor', 'text');
                break;
            default:
                container.css('cursor', 'crosshair');
        }
    }

    setMode(mode) {
        // Hide all toolbars
        $('.toolbar').hide();
        
        // Show current mode toolbar
        $(`#${mode}Toolbar`).show();
        
        showStatus(`Mode: ${mode.charAt(0).toUpperCase() + mode.slice(1)}`);
    }

    undo() {
        if (typeof window.undo === 'function') {
            window.undo();
        }
    }

    redo() {
        if (typeof window.redo === 'function') {
            window.redo();
        }
    }

    save() {
        if (typeof saveDocument === 'function') {
            saveDocument();
        }
    }

    fitToContent() {
        if (window.canvas) {
            // Implementation for fit to content
            showStatus('Fit to content');
        }
    }

    toggleFullscreen() {
        if (!document.fullscreenElement) {
            document.documentElement.requestFullscreen();
        } else {
            document.exitFullscreen();
        }
    }

    exportDocument() {
        showStatus('Export functionality coming soon');
    }

    showAllComments() {
        if (typeof loadComments === 'function') {
            loadComments();
        }
        $('#commentsSidebar').addClass('open');
    }
}

// Initialize toolbar
window.toolbar = new WhiteboardToolbar();
</script>
@endpush