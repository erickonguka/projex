// Canvas Component
class Canvas {
    constructor(container, app) {
        this.container = container;
        this.app = app;
        this.canvasBoard = container.querySelector('#canvasBoard');
        this.blocksContainer = container.querySelector('#canvasBlocks');
        this.connectionsContainer = container.querySelector('#connectionSvg');
        this.autoSaveEnabled = true;
        
        // Canvas dimensions and center
        this.canvasSize = 999999;
        this.canvasCenter = this.canvasSize / 2;
        
        // Canvas state - start centered
        this.zoom = 0.5;
        this.panX = 0;
        this.panY = 0;
        this.currentTool = CONSTANTS.TOOLS.SELECT;
        this.currentMode = CONSTANTS.MODES.DESIGN;
        
        // Interaction state
        this.isDragging = false;
        this.isPanning = false;
        this.dragTarget = null;
        this.lastMousePos = { x: 0, y: 0 };
        
        this.init();
    }

    init() {
        this.setupEventListeners();
        this.centerCanvas();
        this.updateTransform();
        this.updateZoomDisplay();
    }
    
    centerCanvas() {
        const rect = this.container.getBoundingClientRect();
        this.panX = -this.canvasCenter * this.zoom + rect.width / 2;
        this.panY = -this.canvasCenter * this.zoom + rect.height / 2;
        console.log('Canvas centered at:', this.panX, this.panY, 'zoom:', this.zoom);
    }

    setupEventListeners() {
        this.container.addEventListener('mousedown', this.handleMouseDown.bind(this));
        this.container.addEventListener('wheel', this.handleWheel.bind(this));
        this.canvasBoard.addEventListener('contextmenu', this.handleContextMenu.bind(this));
        
        // Global mouse events for dragging and panning
        document.addEventListener('mousemove', this.handleMouseMove.bind(this));
        document.addEventListener('mouseup', this.handleMouseUp.bind(this));
    }

    handleMouseDown(event) {
        this.lastMousePos = { x: event.clientX, y: event.clientY };
        
        // Check if clicking on canvas background or empty space
        if (event.target === this.canvasBoard || event.target === this.blocksContainer || 
            event.target.id === 'canvasContainer' || event.target.closest('#canvasContainer')) {
            // Allow panning in view and comment modes with left click, or with modifiers in design mode
            if (this.currentMode === CONSTANTS.MODES.VIEW || 
                this.currentMode === CONSTANTS.MODES.COMMENT ||
                event.shiftKey || event.button === 1 ||
                (this.currentMode === CONSTANTS.MODES.DESIGN && this.currentTool === CONSTANTS.TOOLS.SELECT)) {
                this.startPanning(event);
                event.preventDefault();
                return;
            }
        }
    }

    handleMouseMove(event) {
        if (this.isPanning) {
            const deltaX = event.clientX - this.lastMousePos.x;
            const deltaY = event.clientY - this.lastMousePos.y;
            this.panX += deltaX;
            this.panY += deltaY;
            this.updateTransform();
        }
        
        // Emit global mouse move event for app to handle
        eventBus.emit('mouse:move', { x: event.clientX, y: event.clientY });
        
        this.lastMousePos = { x: event.clientX, y: event.clientY };
    }

    handleMouseUp(event) {
        this.isPanning = false;
        this.container.style.cursor = 'default';
        
        // Emit global mouse up event
        eventBus.emit('mouse:up', { x: event.clientX, y: event.clientY });
    }

    handleWheel(event) {
        event.preventDefault();
        
        if (event.ctrlKey) {
            // Zoom with Ctrl+wheel towards mouse position
            const rect = this.container.getBoundingClientRect();
            const mouseX = event.clientX - rect.left;
            const mouseY = event.clientY - rect.top;
            const oldZoom = this.zoom;
            
            if (event.deltaY < 0) {
                this.zoom = Utils.clamp(this.zoom * 1.2, CONSTANTS.MIN_ZOOM, CONSTANTS.MAX_ZOOM);
            } else {
                this.zoom = Utils.clamp(this.zoom / 1.2, CONSTANTS.MIN_ZOOM, CONSTANTS.MAX_ZOOM);
            }
            
            const zoomFactor = this.zoom / oldZoom;
            this.panX = mouseX - (mouseX - this.panX) * zoomFactor;
            this.panY = mouseY - (mouseY - this.panY) * zoomFactor;
            this.updateTransform();
            this.updateZoomDisplay();
        } else {
            // Pan with mouse wheel
            this.panX -= event.deltaX;
            this.panY -= event.deltaY;
            this.updateTransform();
        }
    }

    handleContextMenu(event) {
        if (event.target === this.canvasBoard || event.target === this.blocksContainer) {
            event.preventDefault();
            if (this.app.currentMode === CONSTANTS.MODES.DESIGN) {
                const canvasPos = this.screenToCanvas(event.clientX, event.clientY);
                this.showBlockCreationMenu(event.clientX, event.clientY, canvasPos.x, canvasPos.y);
            }
        }
    }

    startPanning(event) {
        this.isPanning = true;
        this.container.style.cursor = 'grabbing';
    }

    zoomIn() {
        const rect = this.container.getBoundingClientRect();
        const centerX = rect.width / 2;
        const centerY = rect.height / 2;
        const oldZoom = this.zoom;
        
        this.zoom = Utils.clamp(this.zoom * 1.2, CONSTANTS.MIN_ZOOM, CONSTANTS.MAX_ZOOM);
        
        const zoomFactor = this.zoom / oldZoom;
        this.panX = centerX - (centerX - this.panX) * zoomFactor;
        this.panY = centerY - (centerY - this.panY) * zoomFactor;
        
        this.updateTransform();
        this.updateZoomDisplay();
    }

    zoomOut() {
        const rect = this.container.getBoundingClientRect();
        const centerX = rect.width / 2;
        const centerY = rect.height / 2;
        const oldZoom = this.zoom;
        
        this.zoom = Utils.clamp(this.zoom / 1.2, CONSTANTS.MIN_ZOOM, CONSTANTS.MAX_ZOOM);
        
        const zoomFactor = this.zoom / oldZoom;
        this.panX = centerX - (centerX - this.panX) * zoomFactor;
        this.panY = centerY - (centerY - this.panY) * zoomFactor;
        
        this.updateTransform();
        this.updateZoomDisplay();
    }

    updateZoomDisplay() {
        const zoomElement = document.getElementById('zoomLevel');
        if (zoomElement) {
            zoomElement.textContent = Math.round(this.zoom * 100) + '%';
        }
    }

    updateTransform() {
        if (this.canvasBoard) {
            this.expandCanvasIfNeeded();
            this.canvasBoard.style.transform = `translate(${this.panX}px, ${this.panY}px) scale(${this.zoom})`;
            this.canvasBoard.style.transformOrigin = '0 0';
        }
    }
    
    expandCanvasIfNeeded() {
        const rect = this.container.getBoundingClientRect();
        const buffer = Math.max(rect.width, rect.height) * 2;
        
        // Calculate current viewport bounds in canvas coordinates
        const viewLeft = -this.panX / this.zoom;
        const viewTop = -this.panY / this.zoom;
        const viewRight = viewLeft + rect.width / this.zoom;
        const viewBottom = viewTop + rect.height / this.zoom;
        
        // Calculate required canvas bounds with buffer
        const requiredLeft = Math.min(0, viewLeft - buffer);
        const requiredTop = Math.min(0, viewTop - buffer);
        const requiredRight = Math.max(this.canvasSize, viewRight + buffer);
        const requiredBottom = Math.max(this.canvasSize, viewBottom + buffer);
        
        // Update canvas size and position
        const newWidth = requiredRight - requiredLeft;
        const newHeight = requiredBottom - requiredTop;
        
        this.canvasBoard.style.width = newWidth + 'px';
        this.canvasBoard.style.height = newHeight + 'px';
        this.canvasBoard.style.left = requiredLeft + 'px';
        this.canvasBoard.style.top = requiredTop + 'px';
        
        // Update background position to maintain grid alignment
        const bgOffsetX = -requiredLeft % 20;
        const bgOffsetY = -requiredTop % 20;
        this.canvasBoard.style.backgroundPosition = `${bgOffsetX}px ${bgOffsetY}px`;
    }
    
    getCanvasCenter() {
        return { x: this.canvasCenter, y: this.canvasCenter };
    }
    
    getDefaultBlockPosition() {
        const rect = this.container.getBoundingClientRect();
        // Calculate the center of the current viewport in canvas coordinates
        const centerX = (-this.panX + rect.width / 2) / this.zoom;
        const centerY = (-this.panY + rect.height / 2) / this.zoom;
        
        // Ensure coordinates are within reasonable bounds and rounded
        return { 
            x: Math.round(Math.max(0, Math.min(this.canvasSize, centerX))), 
            y: Math.round(Math.max(0, Math.min(this.canvasSize, centerY)))
        };
    }
    


    screenToCanvas(screenX, screenY) {
        const rect = this.container.getBoundingClientRect();
        const canvasX = (screenX - rect.left - this.panX) / this.zoom;
        const canvasY = (screenY - rect.top - this.panY) / this.zoom;
        
        return {
            x: Math.round(canvasX),
            y: Math.round(canvasY)
        };
    }

    getViewportCenter() {
        const rect = this.container.getBoundingClientRect();
        const centerX = (-this.panX + rect.width / 2) / this.zoom;
        const centerY = (-this.panY + rect.height / 2) / this.zoom;
        
        return {
            x: Math.round(centerX),
            y: Math.round(centerY)
        };
    }

    showBlockCreationMenu(screenX, screenY, canvasX, canvasY) {
        const menu = document.getElementById('contextMenu');
        if (menu) {
            menu.style.left = screenX + 'px';
            menu.style.top = screenY + 'px';
            menu.style.display = 'block';
            
            // Store canvas position for block creation - ensure valid coordinates
            menu.dataset.canvasX = Math.round(canvasX);
            menu.dataset.canvasY = Math.round(canvasY);
        }
    }
    
    fitToContent() {
        const doc = this.app.getCurrentDocument();
        if (!doc || !doc.blocks || doc.blocks.length === 0) {
            this.zoom = 0.8;
            this.centerCanvas();
            this.updateTransform();
            this.updateZoomDisplay();
            return;
        }

        const bounds = Utils.getBoundingBox(doc.blocks);
        if (!bounds) {
            this.zoom = 0.8;
            this.centerCanvas();
            this.updateTransform();
            this.updateZoomDisplay();
            return;
        }

        const containerRect = this.container.getBoundingClientRect();
        const padding = 100;
        
        const scaleX = (containerRect.width - padding * 2) / bounds.width;
        const scaleY = (containerRect.height - padding * 2) / bounds.height;
        
        this.zoom = Math.min(scaleX, scaleY, 2);
        
        const centerX = bounds.x + bounds.width / 2;
        const centerY = bounds.y + bounds.height / 2;
        
        this.panX = containerRect.width / 2 - centerX * this.zoom;
        this.panY = containerRect.height / 2 - centerY * this.zoom;
        
        this.updateTransform();
        this.updateZoomDisplay();
    }
    
    setTool(tool) {
        this.currentTool = tool;
        
        // Update cursor based on tool
        switch (tool) {
            case CONSTANTS.TOOLS.SELECT:
                this.container.style.cursor = 'grab';
                break;
            case CONSTANTS.TOOLS.CONNECTOR:
                this.container.style.cursor = 'crosshair';
                // Show helpful message
                if (this.app) {
                    this.app.showStatus('Click on blocks to connect them', 'info');
                }
                break;
            default:
                this.container.style.cursor = 'default';
                break;
        }
    }
    


    setMode(mode) {
        this.currentMode = mode;
        
        // Update interaction based on mode
        if (mode === CONSTANTS.MODES.VIEW) {
            this.container.style.pointerEvents = 'auto';
            this.blocksContainer.style.pointerEvents = 'auto';
        } else {
            this.container.style.pointerEvents = 'auto';
            this.blocksContainer.style.pointerEvents = 'auto';
        }
    }
    
    changeTheme(theme) {
        const board = document.getElementById('canvasBoard');
        if (!board) return;
        
        // Reset background styles
        board.style.backgroundImage = '';
        board.style.backgroundColor = '';
        
        switch(theme) {
            case 'grid':
                board.style.backgroundImage = 'radial-gradient(circle, #e5e7eb 1px, transparent 1px)';
                board.style.backgroundSize = '20px 20px';
                board.style.backgroundColor = '#ffffff';
                break;
            case 'dots':
                board.style.backgroundImage = 'radial-gradient(circle, #d1d5db 2px, transparent 2px)';
                board.style.backgroundSize = '30px 30px';
                board.style.backgroundColor = '#ffffff';
                break;
            default: // white
                board.style.backgroundColor = '#ffffff';
                break;
        }
    }
    
    toggleGrid(show) {
        const board = document.getElementById('canvasBoard');
        if (!board) return;
        
        if (show) {
            board.style.backgroundImage = 'radial-gradient(circle, #e5e7eb 1px, transparent 1px)';
            board.style.backgroundSize = '20px 20px';
        } else {
            board.style.backgroundImage = '';
        }
    }
}