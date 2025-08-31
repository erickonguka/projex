@props(['document', 'canEdit' => true])

<div id="canvasContainer" class="w-full h-full relative overflow-hidden">
    <div id="canvasBoard" class="canvas-board absolute" style="width: var(--canvas-width); height: var(--canvas-height);">
        <!-- Blocks container -->
        <div id="canvasBlocks" class="absolute inset-0"></div>
        
        <!-- Groups layer -->
        <div id="groupsLayer" class="absolute inset-0 pointer-events-none"></div>
        
        <!-- Comments layer -->
        <div id="commentsLayer" class="absolute inset-0 pointer-events-none"></div>
    </div>
    
    <!-- SVG for connections - moved outside and on top -->
    <svg id="connectionSvg" class="absolute inset-0" style="width: 100%; height: 100%; pointer-events: auto; z-index: 99999;">
        <defs>
            <marker id="arrowhead" markerWidth="10" markerHeight="7" refX="9" refY="3.5" orient="auto">
                <polygon points="0 0, 10 3.5, 0 7" fill="var(--primary-color)" />
            </marker>
        </defs>
    </svg>
</div>

<!-- Context Menu -->
<div id="contextMenu" class="context-menu" style="display: none;">
    <div class="context-menu-item" data-action="add-text">
        <i class="fas fa-font"></i>
        Add Text
    </div>
    <div class="context-menu-item" data-action="add-heading">
        <i class="fas fa-heading"></i>
        Add Heading
    </div>
    <div class="context-menu-item" data-action="add-paragraph">
        <i class="fas fa-paragraph"></i>
        Add Paragraph
    </div>
    <div class="context-menu-item" data-action="add-list">
        <i class="fas fa-list"></i>
        Add List
    </div>
    <div class="context-menu-item" data-action="add-table">
        <i class="fas fa-table"></i>
        Add Table
    </div>
    <div class="context-menu-item" data-action="add-image">
        <i class="fas fa-image"></i>
        Add Image
    </div>
    <div class="context-menu-item" data-action="add-link">
        <i class="fas fa-link"></i>
        Add Link
    </div>
    <div class="context-menu-item" data-action="add-code">
        <i class="fas fa-code"></i>
        Add Code Block
    </div>
</div>

@push('scripts')
<script>
// Canvas functionality
class WhiteboardCanvas {
    constructor() {
        this.zoom = 0.5;
        this.panX = 0;
        this.panY = 0;
        this.isDragging = false;
        this.isResizing = false;
        this.dragElement = null;
        this.init();
    }

    init() {
        this.setupEventListeners();
        this.updateTransform();
    }

    setupEventListeners() {
        const container = $('#canvasContainer');
        const board = $('#canvasBoard');
        
        // Canvas panning
        container.on('mousedown', (e) => {
            if (e.target === container[0] || e.target === board[0]) {
                this.startPanning(e);
            }
        });
        
        $(document).on('mousemove', (e) => {
            if (this.isDragging) {
                this.handlePanning(e);
            }
        });
        
        $(document).on('mouseup', () => {
            this.stopPanning();
        });
        
        // Context menu
        board.on('contextmenu', (e) => {
            if (currentMode === 'design') {
                e.preventDefault();
                this.showContextMenu(e.clientX, e.clientY);
            }
        });
        
        // Hide context menu
        $(document).on('click', () => {
            $('#contextMenu').hide();
        });
    }

    startPanning(e) {
        this.isDragging = true;
        this.dragStartX = e.clientX - this.panX;
        this.dragStartY = e.clientY - this.panY;
        $('#canvasContainer').css('cursor', 'grabbing');
    }

    handlePanning(e) {
        this.panX = e.clientX - this.dragStartX;
        this.panY = e.clientY - this.dragStartY;
        this.updateTransform();
    }

    stopPanning() {
        this.isDragging = false;
        $('#canvasContainer').css('cursor', 'default');
    }

    updateTransform() {
        $('#canvasBoard').css('transform', `translate(${this.panX}px, ${this.panY}px) scale(${this.zoom})`);
    }

    zoomIn() {
        this.zoom = Math.min(this.zoom * 1.2, 3);
        this.updateTransform();
        this.updateZoomDisplay();
    }

    zoomOut() {
        this.zoom = Math.max(this.zoom / 1.2, 0.1);
        this.updateTransform();
        this.updateZoomDisplay();
    }

    updateZoomDisplay() {
        $('#zoomLevel').text(Math.round(this.zoom * 100) + '%');
    }

    showContextMenu(x, y) {
        const menu = $('#contextMenu');
        menu.css({
            left: x + 'px',
            top: y + 'px',
            display: 'block'
        });
    }

    screenToCanvas(screenX, screenY) {
        const rect = $('#canvasContainer')[0].getBoundingClientRect();
        return {
            x: (screenX - rect.left - this.panX) / this.zoom,
            y: (screenY - rect.top - this.panY) / this.zoom
        };
    }

    getViewportCenter() {
        const rect = $('#canvasContainer')[0].getBoundingClientRect();
        return this.screenToCanvas(
            rect.left + rect.width / 2,
            rect.top + rect.height / 2
        );
    }
}

// Initialize canvas
window.canvas = new WhiteboardCanvas();
</script>
@endpush