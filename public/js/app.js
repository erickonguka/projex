// Main Whiteboard Application
class WhiteboardApp {
    constructor() {
        this.currentDocument = null;
        this.currentMode = CONSTANTS.MODES.DESIGN;
        this.currentTool = CONSTANTS.TOOLS.SELECT;
        this.selectedBlocks = new Set();
        this.clipboard = null;
        this.undoStack = [];
        this.redoStack = [];
        this.connectingFrom = null;
        this.lastClickedBlock = null; // Track last clicked block for auto-connection
        this.autoSaveEnabled = true;
        this.textTypingTimeout = null;
        this.listEditingTimeout = null;
        
        // Components
        this.canvas = null;
        this.blocks = null;
        
        // Interaction state
        this.isDragging = false;
        this.isResizing = false;
        this.isDraggingGroup = false;
        this.dragTarget = null;
        this.resizeTarget = null;
        this.draggedGroup = null;
        this.resizeDirection = null;
        this.lastMousePos = { x: 0, y: 0 };
        
        // Selection rectangle
        this.isSelecting = false;
        this.selectionStart = { x: 0, y: 0 };
        this.selectionRect = null;
        
        this.init();
    }

    init() {
        this.initializeComponents();
        this.setupEventListeners();
        this.setupZoomControls();
        this.registerShortcuts();
        this.loadDocument();
        this.showStatus('Whiteboard loaded successfully');
    }

    initializeComponents() {
        // Ensure DOM is ready
        setTimeout(() => {
            const canvasContainer = document.getElementById('canvasContainer');
            if (canvasContainer) {
                this.canvas = new Canvas(canvasContainer, this);
            } else {
                console.error('Canvas container not found');
            }
            
            this.blocks = new Blocks(this);
            window.blocks = this.blocks; // Global reference for inline handlers
        }, 50);
    }

    setupEventListeners() {
        // Mode switching
        document.querySelectorAll('.mode-button').forEach(button => {
            button.addEventListener('click', () => {
                this.setMode(button.dataset.mode);
            });
        });

        // Tool switching
        document.querySelectorAll('.tool-button').forEach(button => {
            button.addEventListener('click', () => {
                if (button.dataset.tool) {
                    this.setTool(button.dataset.tool);
                }
            });
        });
        
        // Drawing canvas events
        const drawingCanvas = document.getElementById('drawingCanvas');
        if (drawingCanvas) {
            this.setupDrawingEvents(drawingCanvas);
        }

        // Context menu actions
        document.querySelectorAll('.context-menu-item').forEach(item => {
            item.addEventListener('click', (e) => {
                const action = item.dataset.action;
                const type = action.replace('add-', '');
                const menu = document.getElementById('contextMenu');
                const x = parseFloat(menu.dataset.canvasX) || 0;
                const y = parseFloat(menu.dataset.canvasY) || 0;
                this.addBlock(type, x, y);
                menu.style.display = 'none';
            });
        });

        // Global mouse events
        document.addEventListener('mousemove', this.handleGlobalMouseMove.bind(this));
        document.addEventListener('mouseup', this.handleGlobalMouseUp.bind(this));
        
        // Canvas selection events
        const canvasBlocks = document.getElementById('canvasBlocks');
        if (canvasBlocks) {
            canvasBlocks.addEventListener('mousedown', this.handleCanvasMouseDown.bind(this));
        }
        
        // Hide sidebars when clicking canvas or tools
        document.addEventListener('click', (e) => {
            if (e.target.closest('#canvasContainer') || e.target.closest('.tool-button')) {
                this.hideSidebars();
            }
        });

        // Block interaction events
        this.setupBlockEvents();

        // Hide context menu on click outside
        document.addEventListener('click', (e) => {
            if (!e.target.closest('#contextMenu')) {
                document.getElementById('contextMenu').style.display = 'none';
            }
        });
    }

    setupBlockEvents() {
        const blocksContainer = document.getElementById('canvasBlocks');
        if (!blocksContainer) return;

        blocksContainer.addEventListener('mousedown', (e) => {
            // Handle resize FIRST - before any other logic
            if (e.target.classList.contains('resize-handle')) {
                e.stopPropagation();
                e.preventDefault();
                const blockElement = e.target.closest('.block-floating');
                if (blockElement) {
                    this.startResize(blockElement.dataset.blockId, e.target.dataset.resize, e);
                    return;
                }
            }
            
            const blockElement = e.target.closest('.block-floating');
            if (!blockElement) return;

            const blockId = blockElement.dataset.blockId;
            
            // In view mode, don't interfere with any interactions
            if (this.currentMode === CONSTANTS.MODES.VIEW) {
                return;
            }
            
            // Handle comment mode - only allow clicking on comment bubble
            if (this.currentMode === CONSTANTS.MODES.COMMENT) {
                // Only handle comment bubble clicks, not general block clicks
                if (e.target.closest('.comment-bubble')) {
                    e.stopPropagation();
                    this.showCommentModal(blockId);
                    return;
                }
                return;
            }
            
            // Handle connector points
            if (e.target.classList.contains('connector-point')) {
                e.stopPropagation();
                e.preventDefault();
                this.handleConnectorClick(blockId, e.target.dataset.connector, e);
                return;
            }
            
            // Handle block actions
            if (e.target.dataset.action) {
                this.handleBlockAction(blockId, e.target.dataset.action, e);
                return;
            }
            
            // Don't interfere with input/textarea/select interactions
            if (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA' || e.target.tagName === 'SELECT' || e.target.tagName === 'BUTTON') {
                e.stopPropagation();
                return;
            }
            
            // Handle block selection and dragging
            if (this.currentMode === CONSTANTS.MODES.DESIGN) {
                this.selectBlock(blockId, e.ctrlKey || e.shiftKey);
                this.bringToFront(blockId);
                this.lastClickedBlock = blockId; // Track for auto-connection
                this.startDragging(blockId, e);
            }
        });

        // Content editing with auto-resize for text blocks
        blocksContainer.addEventListener('input', (e) => {
            if (e.target.dataset.blockId) {
                const blockId = e.target.dataset.blockId;
                const block = this.getBlock(blockId);
                
                if (e.target.dataset.property) {
                    this.updateBlockProperty(blockId, e.target.dataset.property, e.target.value);
                    
                    // Auto-resize text blocks to fit content with proper text wrapping
                    if (e.target.dataset.property === 'content' && block && ['text', 'paragraph'].includes(block.type)) {
                        const blockElement = e.target.closest('.block-floating');
                        if (blockElement) {
                            // Create temporary element to measure wrapped text dimensions
                            const temp = document.createElement('div');
                            temp.style.cssText = `
                                position: absolute;
                                visibility: hidden;
                                white-space: pre-wrap;
                                word-wrap: break-word;
                                font-family: ${getComputedStyle(e.target).fontFamily};
                                font-size: ${getComputedStyle(e.target).fontSize};
                                line-height: ${getComputedStyle(e.target).lineHeight};
                                padding: ${getComputedStyle(e.target).padding};
                                width: ${block.width - 20}px;
                            `;
                            temp.textContent = e.target.value || 'A';
                            document.body.appendChild(temp);
                            
                            const newHeight = Math.max(60, temp.offsetHeight + 40);
                            document.body.removeChild(temp);
                            
                            // Update block dimensions
                            block.height = newHeight;
                            blockElement.style.minHeight = newHeight + 'px';
                            e.target.style.height = (newHeight - 40) + 'px';
                            
                            // Save changes immediately for text wrapping
                            this.saveDocument().then(() => {
                                if (window.broadcastDocumentUpdate) {
                                    window.broadcastDocumentUpdate(`resized ${block.type} block`, blockId);
                                }
                            });
                        }
                    }
                    
                    // Broadcast text typing for content property (debounced)
                    if (e.target.dataset.property === 'content' && window.broadcastDocumentUpdate) {
                        clearTimeout(this.textTypingTimeout);
                        this.textTypingTimeout = setTimeout(() => {
                            this.saveDocument().then(() => {
                                window.broadcastDocumentUpdate(`updated ${block.type} content`, blockId);
                            });
                        }, 500);
                    }
                } else if (e.target.dataset.itemIndex !== undefined) {
                    // Handle list item updates
                    const itemIndex = parseInt(e.target.dataset.itemIndex);
                    if (block && block.items) {
                        // Mark as actively editing
                        e.target.dataset.isActivelyEditing = 'true';
                        
                        if (e.target.dataset.property === 'text') {
                            if (typeof block.items[itemIndex] === 'object') {
                                block.items[itemIndex].text = e.target.value;
                            } else {
                                block.items[itemIndex] = { text: e.target.value, checked: false };
                            }
                        } else {
                            if (typeof block.items[itemIndex] === 'object') {
                                block.items[itemIndex].text = e.target.value;
                            } else {
                                block.items[itemIndex] = e.target.value;
                            }
                        }
                        
                        // Clear editing flag after save
                        clearTimeout(this.listEditingTimeout);
                        this.listEditingTimeout = setTimeout(() => {
                            e.target.dataset.isActivelyEditing = 'false';
                        }, 2000);
                        
                        this.debouncedSave();
                    }
                }
            }
        });
        
        // Handle checkbox and select changes
        blocksContainer.addEventListener('change', (e) => {
            if (e.target.type === 'checkbox' && e.target.dataset.blockId && e.target.dataset.itemIndex !== undefined) {
                const blockId = e.target.dataset.blockId;
                const itemIndex = parseInt(e.target.dataset.itemIndex);
                const block = this.getBlock(blockId);
                
                if (block && block.items && block.items[itemIndex]) {
                    if (typeof block.items[itemIndex] === 'object') {
                        block.items[itemIndex].checked = e.target.checked;
                    } else {
                        block.items[itemIndex] = { text: block.items[itemIndex], checked: e.target.checked };
                    }
                    this.renderBlocks();
                    this.debouncedSave();
                }
            } else if (e.target.tagName === 'SELECT' && e.target.dataset.blockId && e.target.dataset.property) {
                const value = e.target.dataset.property === 'level' ? parseInt(e.target.value) : e.target.value;
                this.updateBlockProperty(e.target.dataset.blockId, e.target.dataset.property, value);
                this.renderBlocks();
            }
        });

        // Table cell editing
        blocksContainer.addEventListener('input', (e) => {
            if (e.target.dataset.blockId && e.target.dataset.row !== undefined) {
                this.updateTableCell(
                    e.target.dataset.blockId,
                    parseInt(e.target.dataset.row),
                    parseInt(e.target.dataset.col),
                    e.target.value
                );
            }
        });
        
        // Handle focus events for list items
        blocksContainer.addEventListener('focus', (e) => {
            if (e.target.dataset.itemIndex !== undefined) {
                e.target.dataset.isActivelyEditing = 'true';
            }
        }, true);
        
        blocksContainer.addEventListener('blur', (e) => {
            if (e.target.dataset.itemIndex !== undefined) {
                setTimeout(() => {
                    e.target.dataset.isActivelyEditing = 'false';
                }, 1000);
            }
        }, true);
        
        // Handle clicks on buttons and interactive elements with better event capture
        blocksContainer.addEventListener('mousedown', (e) => {
            // Check for comment bubble clicks first
            if (e.target.closest('.comment-bubble')) {
                console.log('Comment bubble clicked!');
                e.stopPropagation();
                e.preventDefault();
                const blockElement = e.target.closest('.block-floating');
                console.log('Block element:', blockElement);
                console.log('Current mode:', this.currentMode);
                if (blockElement && this.currentMode === CONSTANTS.MODES.COMMENT) {
                    console.log('Calling showCommentModal for block:', blockElement.dataset.blockId);
                    this.showCommentModal(blockElement.dataset.blockId);
                }
                return;
            }
            
            // Check for action buttons (including icons inside buttons)
            const actionButton = e.target.closest('[data-action]');
            if (actionButton) {
                e.stopPropagation();
                e.preventDefault();
                const blockElement = actionButton.closest('.block-floating');
                if (blockElement) {
                    // Use setTimeout to ensure the action happens after mousedown
                    setTimeout(() => {
                        this.handleBlockAction(blockElement.dataset.blockId, actionButton.dataset.action, e);
                    }, 0);
                }
                return;
            }
        }, true); // Use capture phase
        
        blocksContainer.addEventListener('click', (e) => {
            const actionButton = e.target.closest('[data-action]');
            if (actionButton) {
                e.stopPropagation();
                e.preventDefault();
                return;
            }
            
            // Handle table actions
            if (e.target.dataset.tableAction) {
                e.stopPropagation();
                const blockElement = e.target.closest('.block-floating');
                if (blockElement) {
                    this.handleTableAction(blockElement.dataset.blockId, e.target.dataset.tableAction, e);
                }
                return;
            }
            
            // Handle file uploads
            if (e.target.type === 'file' && e.target.files && e.target.files[0]) {
                e.stopPropagation();
                const blockElement = e.target.closest('.block-floating');
                if (blockElement) {
                    const blockId = blockElement.dataset.blockId;
                    const block = this.getBlock(blockId);
                    if (block) {
                        this.handleFileUpload(blockId, e.target.files[0], block.type);
                    }
                }
                return;
            }
            
            // Handle recording actions
            if (e.target.dataset.recordAction) {
                e.stopPropagation();
                const blockElement = e.target.closest('.block-floating');
                if (blockElement) {
                    const blockId = blockElement.dataset.blockId;
                    this.handleRecordingAction(blockId, e.target.dataset.recordAction);
                }
                return;
            }
        });
        
        // Handle connection clicks
        const svg = document.getElementById('connectionSvg');
        if (svg) {
            svg.addEventListener('click', (e) => {
                if (this.currentMode === CONSTANTS.MODES.DESIGN) {
                    const connectionId = e.target.dataset.connectionId;
                    if (connectionId) {
                        e.stopPropagation();
                        this.handleConnectionClick(connectionId, e);
                    }
                }
            });
        }
    }

    handleCanvasMouseDown(e) {
        // Only handle if clicking on empty canvas area in design mode
        if (this.currentMode !== CONSTANTS.MODES.DESIGN || e.target.closest('.block-floating') || e.target.closest('.group-outline')) {
            return;
        }
        
        const canvasRect = e.currentTarget.getBoundingClientRect();
        const canvasPos = this.canvas ? this.canvas.screenToCanvas(e.clientX, e.clientY) : {
            x: e.clientX - canvasRect.left,
            y: e.clientY - canvasRect.top
        };
        
        // Clear selection if not holding shift/ctrl
        if (!e.shiftKey && !e.ctrlKey) {
            this.selectedBlocks.clear();
            this.renderBlocks();
        }
        
        // Start selection rectangle
        this.isSelecting = true;
        this.selectionStart = canvasPos;
        this.createSelectionRect(canvasPos.x, canvasPos.y);
        
        e.preventDefault();
    }
    
    createSelectionRect(x, y) {
        this.removeSelectionRect();
        
        this.selectionRect = document.createElement('div');
        this.selectionRect.className = 'selection-rect';
        this.selectionRect.style.cssText = `
            position: absolute;
            left: ${x}px;
            top: ${y}px;
            width: 0px;
            height: 0px;
            border: 2px dashed #6366f1;
            background: rgba(99, 102, 241, 0.1);
            pointer-events: none;
            z-index: 9999;
        `;
        
        document.getElementById('canvasBlocks').appendChild(this.selectionRect);
    }
    
    removeSelectionRect() {
        if (this.selectionRect) {
            this.selectionRect.remove();
            this.selectionRect = null;
        }
    }
    
    updateSelectionRect(currentPos) {
        if (!this.selectionRect) return;
        
        const left = Math.min(this.selectionStart.x, currentPos.x);
        const top = Math.min(this.selectionStart.y, currentPos.y);
        const width = Math.abs(currentPos.x - this.selectionStart.x);
        const height = Math.abs(currentPos.y - this.selectionStart.y);
        
        this.selectionRect.style.left = left + 'px';
        this.selectionRect.style.top = top + 'px';
        this.selectionRect.style.width = width + 'px';
        this.selectionRect.style.height = height + 'px';
        
        // Select blocks within rectangle
        this.selectBlocksInRect(left, top, width, height);
    }
    
    selectBlocksInRect(rectX, rectY, rectWidth, rectHeight) {
        if (!this.currentDocument.blocks) return;
        
        this.currentDocument.blocks.forEach(block => {
            const blockRight = block.x + block.width;
            const blockBottom = block.y + block.height;
            const rectRight = rectX + rectWidth;
            const rectBottom = rectY + rectHeight;
            
            // Check if block intersects with selection rectangle
            const intersects = !(block.x > rectRight || 
                                blockRight < rectX || 
                                block.y > rectBottom || 
                                blockBottom < rectY);
            
            if (intersects) {
                this.selectedBlocks.add(block.id);
            }
        });
        
        this.renderBlocks();
    }
    
    handleGlobalMouseMove(e) {
        if (this.isSelecting) {
            const canvasRect = document.getElementById('canvasBlocks').getBoundingClientRect();
            const canvasPos = this.canvas ? this.canvas.screenToCanvas(e.clientX, e.clientY) : {
                x: e.clientX - canvasRect.left,
                y: e.clientY - canvasRect.top
            };
            this.updateSelectionRect(canvasPos);
        } else if (this.isDragging && this.dragTarget) {
            this.handleDragMove(e);
        } else if (this.isResizing && this.resizeTarget) {
            this.handleResizeMove(e);
        } else if (this.isDraggingGroup && this.draggedGroup) {
            this.handleGroupDragMove(e);
        } else if (this.connectingFrom) {
            this.updateConnectionPreview(e);
        }
        
        this.lastMousePos = { x: e.clientX, y: e.clientY };
    }
    
    handleGroupDragMove(e) {
        const deltaX = e.clientX - this.lastMousePos.x;
        const deltaY = e.clientY - this.lastMousePos.y;
        
        const scaledDeltaX = deltaX / (this.canvas?.zoom || 1);
        const scaledDeltaY = deltaY / (this.canvas?.zoom || 1);
        
        const group = this.currentDocument.groups?.find(g => g.id === this.draggedGroup);
        if (!group) return;
        
        // Move all blocks in the group
        group.blockIds.forEach(blockId => {
            const block = this.getBlock(blockId);
            if (block) {
                block.x += scaledDeltaX;
                block.y += scaledDeltaY;
                
                const blockElement = document.querySelector(`[data-block-id="${blockId}"]`);
                if (blockElement) {
                    blockElement.style.left = block.x + 'px';
                    blockElement.style.top = block.y + 'px';
                }
            }
        });
        
        this.renderGroups();
        this.renderConnections();
        if (this.currentMode === CONSTANTS.MODES.COMMENT) {
            this.renderCommentConnections();
        }
        this.lastMousePos = { x: e.clientX, y: e.clientY };
    }

    handleGlobalMouseUp(e) {
        if (this.isSelecting) {
            this.isSelecting = false;
            this.removeSelectionRect();
        }
        if (this.isDragging) {
            this.stopDragging();
        }
        if (this.isResizing) {
            this.stopResizing();
        }
        if (this.isDraggingGroup) {
            this.stopGroupDrag();
        }
    }
    
    stopGroupDrag() {
        this.isDraggingGroup = false;
        this.draggedGroup = null;
        document.body.style.cursor = 'default';
        this.saveDocument();
    }
    
    updateBlockGroupMembership(blockId, x, y) {
        if (!this.currentDocument.groups) return;
        
        let addedToGroup = false;
        
        // Check if block should be added to any group
        this.currentDocument.groups.forEach(group => {
            if (group.blockIds.includes(blockId)) return;
            
            const bounds = this.getGroupBounds(group);
            if (bounds && this.isBlockInGroupArea(x, y, bounds)) {
                group.blockIds.push(blockId);
                addedToGroup = true;
            }
        });
        
        // Remove from groups if dragged outside
        if (!addedToGroup) {
            this.currentDocument.groups.forEach(group => {
                const bounds = this.getGroupBounds(group);
                if (bounds && !this.isBlockInGroupArea(x, y, bounds)) {
                    const index = group.blockIds.indexOf(blockId);
                    if (index > -1) {
                        group.blockIds.splice(index, 1);
                    }
                }
            });
        }
        
        this.renderBlocks();
        this.renderGroups();
    }
    
    isBlockInGroupArea(x, y, bounds) {
        const padding = 40;
        return x >= bounds.x - padding && x <= bounds.x + bounds.width + padding &&
               y >= bounds.y - padding && y <= bounds.y + bounds.height + padding;
    }

    startDragging(blockId, e) {
        this.isDragging = true;
        this.dragTarget = blockId;
        this.lastMousePos = { x: e.clientX, y: e.clientY };
        document.body.style.cursor = 'grabbing';
        e.preventDefault();
    }

    handleDragMove(e) {
        const deltaX = e.clientX - this.lastMousePos.x;
        const deltaY = e.clientY - this.lastMousePos.y;
        
        // Apply canvas zoom and pan
        const scaledDeltaX = deltaX / (this.canvas?.zoom || 1);
        const scaledDeltaY = deltaY / (this.canvas?.zoom || 1);
        
        const isDesignMode = this.currentMode === CONSTANTS.MODES.DESIGN;
        
        // Move blocks (update data only in design mode, but always update DOM for visual feedback)
        const blocksToMove = isDesignMode ? this.selectedBlocks : new Set([this.dragTarget]);
        
        blocksToMove.forEach(blockId => {
            const block = this.getBlock(blockId);
            const blockElement = document.querySelector(`[data-block-id="${blockId}"]`);
            
            if (block && blockElement) {
                // Only update block data in design mode
                if (isDesignMode) {
                    block.x = Math.round(block.x + scaledDeltaX);
                    block.y = Math.round(block.y + scaledDeltaY);
                    
                    // Broadcast real-time movement (throttled)
                    if (window.collaboration && !this.movementThrottle) {
                        this.movementThrottle = setTimeout(() => {
                            window.collaboration.broadcastDocumentChange('block_moving', {
                                blockId: blockId,
                                x: block.x,
                                y: block.y
                            });
                            this.movementThrottle = null;
                        }, 100);
                    }
                }
                
                // Always update DOM for visual feedback
                const newX = isDesignMode ? block.x : (parseInt(blockElement.style.left) + scaledDeltaX);
                const newY = isDesignMode ? block.y : (parseInt(blockElement.style.top) + scaledDeltaY);
                
                blockElement.style.left = newX + 'px';
                blockElement.style.top = newY + 'px';
                blockElement.classList.add('dragging');
            }
        });
        
        this.lastMousePos = { x: e.clientX, y: e.clientY };
        this.renderConnections();
        if (this.currentMode === CONSTANTS.MODES.COMMENT) {
            this.renderCommentConnections();
        }
        
        // Update group areas in real-time during any block drag
        this.renderGroups();
    }

    stopDragging() {
        const wasDesignMode = this.currentMode === CONSTANTS.MODES.DESIGN;
        
        // If not in design mode, revert positions
        if (!wasDesignMode && this.dragTarget) {
            const block = this.getBlock(this.dragTarget);
            const blockElement = document.querySelector(`[data-block-id="${this.dragTarget}"]`);
            if (block && blockElement) {
                blockElement.style.left = block.x + 'px';
                blockElement.style.top = block.y + 'px';
            }
        }
        
        this.isDragging = false;
        
        // Only save changes and update group membership in design mode
        if (wasDesignMode && this.dragTarget) {
            const draggedBlock = this.getBlock(this.dragTarget);
            if (draggedBlock) {
                this.updateBlockGroupMembership(this.dragTarget, draggedBlock.x, draggedBlock.y);
                
                // Broadcast block move to collaborators
                if (window.collaboration) {
                    window.collaboration.broadcastBlockMoved(this.dragTarget, draggedBlock.x, draggedBlock.y);
                }
            }
            this.saveDocument();
        }
        
        this.dragTarget = null;
        document.body.style.cursor = 'default';
        
        // Remove dragging class from all blocks
        document.querySelectorAll('.block-floating.dragging').forEach(el => {
            el.classList.remove('dragging');
        });
    }

    startResize(blockId, direction, e) {
        this.isResizing = true;
        this.resizeTarget = blockId;
        this.resizeDirection = direction;
        this.lastMousePos = { x: e.clientX, y: e.clientY };
        
        // Set global resize flag
        window.isResizing = true;
        
        const cursors = {
            'se': 'se-resize',
            'e': 'e-resize', 
            's': 's-resize',
            'sw': 'sw-resize',
            'w': 'w-resize',
            'nw': 'nw-resize',
            'n': 'n-resize',
            'ne': 'ne-resize'
        };
        
        document.body.style.cursor = cursors[direction] || 'se-resize';
        
        document.querySelectorAll('.block-floating').forEach(block => {
            if (block.dataset.blockId !== blockId) {
                block.style.opacity = '0.3';
            } else {
                block.dataset.isResizing = 'true';
            }
        });
        
        e.stopPropagation();
        e.preventDefault();
    }

    handleResizeMove(e) {
        if (!this.isResizing || !this.resizeTarget) return;
        
        const deltaX = e.clientX - this.lastMousePos.x;
        const deltaY = e.clientY - this.lastMousePos.y;
        
        const block = this.getBlock(this.resizeTarget);
        const blockElement = document.querySelector(`[data-block-id="${this.resizeTarget}"]`);
        if (!block || !blockElement) return;
        
        const MIN_SIZE = 60;
        const MAX_SIZE = 1200;
        
        // Apply zoom scaling to deltas
        const scaledDeltaX = deltaX / (this.canvas?.zoom || 1);
        const scaledDeltaY = deltaY / (this.canvas?.zoom || 1);
        
        const oldWidth = block.width;
        const oldHeight = block.height;
        const oldX = block.x;
        const oldY = block.y;
        
        switch (this.resizeDirection) {
            case 'se': // Southeast
                block.width = Math.max(MIN_SIZE, Math.min(MAX_SIZE, oldWidth + scaledDeltaX));
                block.height = Math.max(MIN_SIZE, Math.min(MAX_SIZE, oldHeight + scaledDeltaY));
                break;
            case 'e': // East
                block.width = Math.max(MIN_SIZE, Math.min(MAX_SIZE, oldWidth + scaledDeltaX));
                break;
            case 's': // South
                block.height = Math.max(MIN_SIZE, Math.min(MAX_SIZE, oldHeight + scaledDeltaY));
                break;
            case 'w': // West
                const newWidth = Math.max(MIN_SIZE, Math.min(MAX_SIZE, oldWidth - scaledDeltaX));
                block.width = newWidth;
                block.x = oldX + (oldWidth - newWidth);
                break;
            case 'n': // North
                const newHeight = Math.max(MIN_SIZE, Math.min(MAX_SIZE, oldHeight - scaledDeltaY));
                block.height = newHeight;
                block.y = oldY + (oldHeight - newHeight);
                break;
            case 'nw': // Northwest
                const nwWidth = Math.max(MIN_SIZE, Math.min(MAX_SIZE, oldWidth - scaledDeltaX));
                const nwHeight = Math.max(MIN_SIZE, Math.min(MAX_SIZE, oldHeight - scaledDeltaY));
                block.width = nwWidth;
                block.height = nwHeight;
                block.x = oldX + (oldWidth - nwWidth);
                block.y = oldY + (oldHeight - nwHeight);
                break;
            case 'ne': // Northeast
                const neWidth = Math.max(MIN_SIZE, Math.min(MAX_SIZE, oldWidth + scaledDeltaX));
                const neHeight = Math.max(MIN_SIZE, Math.min(MAX_SIZE, oldHeight - scaledDeltaY));
                block.width = neWidth;
                block.height = neHeight;
                block.y = oldY + (oldHeight - neHeight);
                break;
            case 'sw': // Southwest
                const swWidth = Math.max(MIN_SIZE, Math.min(MAX_SIZE, oldWidth - scaledDeltaX));
                const swHeight = Math.max(MIN_SIZE, Math.min(MAX_SIZE, oldHeight + scaledDeltaY));
                block.width = swWidth;
                block.height = swHeight;
                block.x = oldX + (oldWidth - swWidth);
                break;
        }
        
        // Update DOM immediately for visual feedback
        blockElement.style.width = block.width + 'px';
        blockElement.style.minHeight = block.height + 'px';
        blockElement.style.left = block.x + 'px';
        blockElement.style.top = block.y + 'px';
        
        // Mark as actively resizing to prevent overrides
        blockElement.dataset.isResizing = 'true';
        
        this.lastMousePos = { x: e.clientX, y: e.clientY };
        this.renderConnections();
        if (this.currentMode === CONSTANTS.MODES.COMMENT) {
            this.renderCommentConnections();
        }
    }

    stopResizing() {
        if (this.resizeTarget) {
            const block = this.getBlock(this.resizeTarget);
            if (block) {
                // Immediately save to prevent overrides
                this.saveDocument().then(() => {
                    if (window.broadcastDocumentUpdate) {
                        window.broadcastDocumentUpdate(`resized ${block.type} block`, this.resizeTarget);
                    }
                }).catch(() => {
                    // Fallback save
                    this.saveDocument();
                });
            }
        }
        
        this.isResizing = false;
        this.resizeTarget = null;
        this.resizeDirection = null;
        
        document.body.style.cursor = 'default';
        
        document.querySelectorAll('.block-floating').forEach(block => {
            block.style.opacity = '1';
        });
    }

    registerShortcuts() {
        document.addEventListener('keydown', (e) => {
            if (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA') {
                return; // Don't interfere with text input
            }
            
            if (e.ctrlKey || e.metaKey) {
                switch(e.key) {
                    case 's':
                        e.preventDefault();
                        this.saveDocument();
                        break;
                    case 'z':
                        e.preventDefault();
                        if (e.shiftKey) {
                            this.redo();
                        } else {
                            this.undo();
                        }
                        break;
                    case 'a':
                        e.preventDefault();
                        this.selectAllBlocks();
                        break;
                    case 'c':
                        e.preventDefault();
                        this.copySelectedBlocks();
                        break;
                    case 'v':
                        e.preventDefault();
                        this.pasteBlocks();
                        break;
                    case 'g':
                        e.preventDefault();
                        this.groupSelectedBlocks();
                        break;
                    case 'c':
                        if (!e.shiftKey) break; // Only Ctrl+Shift+C for connector
                        e.preventDefault();
                        this.setTool(CONSTANTS.TOOLS.CONNECTOR);
                        break;
                    case 'Escape':
                        if (this.connectingFrom) {
                            this.cancelConnection();
                        }
                        break;
                }
            } else if (e.key === 'Delete') {
                this.deleteSelectedBlocks();
            } else if (e.key === 'Escape') {
                if (this.connectingFrom) {
                    this.cancelConnection();
                }
            }
        });
    }

    // Mode and Tool Management
    setMode(mode) {
        if (mode === this.currentMode) return;
        
        // Check permissions based on mode
        if (window.isDemoMode) {
            // In demo mode, allow design and view modes, but restrict comment mode
            if (mode === CONSTANTS.MODES.COMMENT) {
                this.showDemoAlert('Comments and collaboration features are not available in demo mode. Sign up to collaborate with your team!');
                return;
            }
        } else {
            // Check permissions for non-demo mode only
            if (mode === CONSTANTS.MODES.DESIGN && !window.canEdit) {
                this.showStatus('You do not have permission to edit this document', 'error');
                return;
            }
            
            if (mode === CONSTANTS.MODES.COMMENT && !window.canComment) {
                this.showStatus('You do not have permission to comment on this document', 'error');
                return;
            }
        }
        
        this.currentMode = mode;
        
        // Save mode to localStorage
        localStorage.setItem(`document_${window.documentId}_mode`, mode);
        
        // Update UI
        document.querySelectorAll('.mode-button').forEach(btn => {
            btn.classList.toggle('active', btn.dataset.mode === mode);
        });
        
        // Update tool visibility
        document.querySelectorAll('[id$="Tools"]').forEach(tools => {
            tools.classList.add('hidden');
            tools.classList.remove('flex');
        });
        
        const modeTools = document.getElementById(`${mode}Tools`);
        if (modeTools) {
            modeTools.classList.remove('hidden');
            modeTools.classList.add('flex', 'flex-col', 'gap-1');
        }
        
        // Update canvas mode
        if (this.canvas) {
            this.canvas.setMode(mode);
        }
        
        // Handle comment mode
        if (mode === CONSTANTS.MODES.COMMENT) {
            this.enableCommentMode();
        } else {
            this.disableCommentMode();
        }
        
        // Re-render blocks to update interaction states
        this.renderBlocks();
        
        // Ensure comment connections render when switching to comment mode
        if (mode === CONSTANTS.MODES.COMMENT) {
            setTimeout(() => {
                this.renderCommentBoxes();
                this.renderCommentConnections();
            }, 100);
        }
        
        this.showStatus(`Mode: ${mode.charAt(0).toUpperCase() + mode.slice(1)}`);
        eventBus.emit(CONSTANTS.EVENTS.MODE_CHANGED, mode);
    }

    setTool(tool) {
        if (tool === this.currentTool) {
            // If connector tool is clicked again and we have 2+ selected blocks, toggle connections
            if (tool === CONSTANTS.TOOLS.CONNECTOR && this.selectedBlocks.size >= 2) {
                this.toggleSelectedBlocksConnections();
            }
            return;
        }
        
        // Cancel any ongoing connection when switching tools
        if (this.connectingFrom && tool !== CONSTANTS.TOOLS.CONNECTOR) {
            this.cancelConnection();
        }
        
        this.currentTool = tool;
        
        // Update UI
        document.querySelectorAll('.tool-button').forEach(btn => {
            btn.classList.toggle('active', btn.dataset.tool === tool);
        });
        
        // Update canvas tool
        if (this.canvas) {
            this.canvas.setTool(tool);
        }
        
        // Show/hide connector points based on tool
        this.updateConnectorPointsVisibility();
        
        // Show helpful status message for connector tool
        if (tool === CONSTANTS.TOOLS.CONNECTOR) {
            if (this.selectedBlocks.size >= 2) {
                this.showStatus('Connector Tool: Click again to toggle connections between selected blocks, or click connector points to connect manually.', 'info');
            } else {
                this.showStatus('Connector Tool: Select 2+ blocks and click again to toggle connections, or click connector points manually.', 'info');
            }
        } else {
            this.showStatus(`Tool: ${tool.charAt(0).toUpperCase() + tool.slice(1)}`);
        }
        
        eventBus.emit(CONSTANTS.EVENTS.TOOL_CHANGED, tool);
    }

    // Document Management
    loadDocument() {
        if (window.documentData) {
            this.currentDocument = window.documentData;
            
            // In demo mode, try to load from localStorage first
            if (window.isDemoMode) {
                const savedDemo = localStorage.getItem('demo_document');
                if (savedDemo) {
                    try {
                        const demoData = JSON.parse(savedDemo);
                        this.currentDocument = demoData;
                        console.log('Loaded demo document from localStorage');
                    } catch (error) {
                        console.error('Failed to parse demo document from localStorage:', error);
                    }
                }
            }
            
            // Ensure document has proper structure with connections
            if (!this.currentDocument.blocks) {
                this.currentDocument.blocks = [];
            }
            if (!this.currentDocument.groups) {
                this.currentDocument.groups = [];
            }
            if (!this.currentDocument.connections) {
                this.currentDocument.connections = [];
            }
            
            // Always render connections after blocks
            setTimeout(() => {
                this.renderConnections();
            }, 50);
            
            // Set default mode based on permissions and saved preference
            let defaultMode = CONSTANTS.MODES.VIEW;
            const savedMode = localStorage.getItem(`document_${window.documentId}_mode`);
            
            if (window.canEdit || window.isDemoMode) {
                if (savedMode && ['design', 'view', 'comment'].includes(savedMode)) {
                    // For demo mode, restrict comment mode but allow design/view
                    if (window.isDemoMode && savedMode === 'comment') {
                        defaultMode = CONSTANTS.MODES.DESIGN;
                    } else {
                        defaultMode = savedMode;
                    }
                } else {
                    defaultMode = CONSTANTS.MODES.DESIGN;
                }
            } else {
                if (savedMode && ['view', 'comment'].includes(savedMode)) {
                    defaultMode = savedMode;
                } else {
                    defaultMode = CONSTANTS.MODES.VIEW;
                }
            }
            
            this.setMode(defaultMode);
            
            // Validate and fix block positions - use canvas center for invalid positions
            const canvasCenter = this.canvas?.canvasCenter || 500000;
            this.currentDocument.blocks.forEach(block => {
                if (typeof block.x !== 'number' || isNaN(block.x)) block.x = canvasCenter;
                if (typeof block.y !== 'number' || isNaN(block.y)) block.y = canvasCenter;
                if (typeof block.width !== 'number') block.width = 200;
                if (typeof block.height !== 'number') block.height = 100;
                if (typeof block.zIndex !== 'number') block.zIndex = 10;
            });
            
            this.showStatus('Document loaded');
        } else {
            this.currentDocument = {
                blocks: [],
                groups: [],
                connections: []
            };
            
            this.showStatus('New document created');
        }
        
        // Initialize canvas after document is loaded
        setTimeout(() => {
            this.renderBlocks();
            if (this.canvas) {
                setTimeout(() => {
                    this.canvas.fitToContent();
                }, 200);
            }
        }, 100);
    }

    saveDocument() {
        if (!window.canEdit && !window.isDemoMode) {
            this.showStatus('You do not have permission to edit this document', 'error');
            return Promise.reject('No edit permission');
        }
        
        if (!this.currentDocument) return Promise.resolve();
        
        // Collect current data from DOM
        this.syncBlockDataFromDOM();
        
        console.log('Saving document:', this.currentDocument);
        
        // Handle demo mode with localStorage
        if (window.isDemoMode) {
            try {
                // Save to localStorage
                localStorage.setItem('demo_document', JSON.stringify(this.currentDocument));
                localStorage.setItem('demo_document_timestamp', new Date().toISOString());
                
                // Also send to server for validation
                return fetch('/demo/update', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    },
                    body: JSON.stringify({
                        data: this.currentDocument
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        this.showStatus('Demo changes saved locally', 'success');
                        return data;
                    } else {
                        this.showStatus('Demo save failed', 'error');
                        throw new Error('Demo save failed');
                    }
                })
                .catch(error => {
                    console.error('Demo save error:', error);
                    // Still show success since localStorage worked
                    this.showStatus('Demo changes saved locally', 'success');
                    return { success: true, demo: true };
                });
            } catch (error) {
                console.error('localStorage error:', error);
                this.showStatus('Failed to save demo changes', 'error');
                return Promise.reject(error);
            }
        }
        
        return fetch(`/documents/${window.documentId}/update`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: JSON.stringify({
                data: this.currentDocument
            })
        })
        .then(response => {
            console.log('Save response status:', response.status);
            return response.json();
        })
        .then(data => {
            console.log('Save response data:', data);
            if (data.success) {
                this.showStatus('Document saved successfully', 'success');
                if (data.size) {
                    const sizeElement = document.getElementById('documentSize');
                    if (sizeElement) {
                        sizeElement.textContent = data.size;
                    }
                }
                return data;
            } else {
                this.showStatus('Failed to save document', 'error');
                console.error('Save failed:', data);
                throw new Error('Save failed');
            }
        })
        .catch(error => {
            console.error('Save error:', error);
            this.showStatus('Failed to save document', 'error');
            throw error;
        });
    }

    syncBlockDataFromDOM() {
        if (!this.currentDocument.blocks) return;
        
        this.currentDocument.blocks.forEach(block => {
            const blockElement = document.querySelector(`[data-block-id="${block.id}"]`);
            if (blockElement && !blockElement.dataset.isActivelyEditing && !blockElement.dataset.isTableEditing) {
                // Update all properties from inputs/textareas (only if not empty)
                blockElement.querySelectorAll('[data-property]').forEach(input => {
                    const property = input.dataset.property;
                    const value = input.value || input.textContent;
                    if (value && property) {
                        block[property] = value;
                    }
                });
                
                // Update list items (preserve existing data if DOM is empty)
                if (block.type === 'list' && block.items) {
                    const listInputs = blockElement.querySelectorAll('[data-item-index]');
                    if (listInputs.length > 0) {
                        listInputs.forEach(input => {
                            const itemIndex = parseInt(input.dataset.itemIndex);
                            const value = input.value || input.textContent;
                            
                            // Only update if there's actual content or if actively editing
                            if (value || input.dataset.isActivelyEditing) {
                                if (block.listType === 'checklist') {
                                    if (input.dataset.property === 'text') {
                                        if (typeof block.items[itemIndex] === 'object') {
                                            block.items[itemIndex].text = value;
                                        } else {
                                            block.items[itemIndex] = { text: value, checked: false };
                                        }
                                    }
                                } else {
                                    if (typeof block.items[itemIndex] === 'object') {
                                        block.items[itemIndex].text = value;
                                    } else {
                                        block.items[itemIndex] = value;
                                    }
                                }
                            }
                        });
                    }
                }
                
                // Update table data
                if (block.type === 'table') {
                    const tableInputs = blockElement.querySelectorAll('[data-row]');
                    if (tableInputs.length > 0) {
                        if (!block.data) block.data = [];
                        tableInputs.forEach(input => {
                            const row = parseInt(input.dataset.row);
                            const col = parseInt(input.dataset.col);
                            if (!block.data[row]) block.data[row] = [];
                            block.data[row][col] = input.value;
                        });
                    }
                }
            }
        });
        
        // Ensure connections are preserved
        if (!this.currentDocument.connections) {
            this.currentDocument.connections = [];
        }
    }

    // Block Management
    addBlock(type, x, y) {
        // Show demo alert for first block creation
        if (window.isDemoMode && (!this.currentDocument.blocks || this.currentDocument.blocks.length === 0)) {
            this.showDemoAlert('Welcome to demo mode! You can create and edit 1 document with unlimited blocks, but changes are saved locally only. Sign up to save permanently and create unlimited documents!');
        }
        
        const blockDefaults = {
            text: { width: 200, height: 60, content: 'Enter text...' },
            heading: { width: 300, height: 80, content: 'Heading', level: 1 },
            paragraph: { width: 400, height: 150, content: 'Enter paragraph text...' },
            table: { width: 400, height: 200, data: [['Header 1', 'Header 2'], ['Cell 1', 'Cell 2']] },
            image: { width: 300, height: 200 },
            link: { width: 300, height: 100, title: 'Link Title', url: '' },
            code: { width: 400, height: 200, content: '// Enter code here', language: 'javascript' },
            list: { width: 300, height: 150, items: ['Item 1', 'Item 2'], listType: 'ul' },
            audio: { width: 300, height: 120, title: 'Audio File', src: null },
            video: { width: 400, height: 250, title: 'Video File', src: null },
            document: { width: 350, height: 200, title: 'Document', src: null, fileType: 'pdf' },
            recording: { width: 300, height: 150, title: 'Recording', type: 'audio', src: null, isRecording: false }
        };
        
        const defaults = blockDefaults[type] || blockDefaults.text;
        
        // Smart positioning with collision detection
        let blockX, blockY;
        if (x !== undefined && y !== undefined && !isNaN(x) && !isNaN(y)) {
            blockX = Math.round(x);
            blockY = Math.round(y);
        } else {
            // Use current viewport center for new blocks to ensure they're visible
            const centerPos = this.canvas ? this.canvas.getViewportCenter() : { x: this.canvas?.canvasCenter || 500000, y: this.canvas?.canvasCenter || 500000 };
            const position = this.findAvailablePosition(defaults.width, defaults.height, centerPos.x, centerPos.y);
            blockX = position.x;
            blockY = position.y;
            console.log('Creating block at viewport center:', centerPos, 'final position:', position);
        }
        
        const block = {
            id: Utils.generateId('block'),
            type: type,
            x: blockX,
            y: blockY,
            width: defaults.width,
            height: defaults.height,
            zIndex: this.getNextZIndex(),
            ...defaults
        };
        
        if (!this.currentDocument.blocks) {
            this.currentDocument.blocks = [];
        }
        
        this.currentDocument.blocks.push(block);
        
        // Auto-connect to last selected block, or if none exists, to last created block
        let connectionSource = null;
        
        if (this.selectedBlocks.size > 0) {
            // First priority: last selected block
            const selectedArray = Array.from(this.selectedBlocks);
            connectionSource = selectedArray[selectedArray.length - 1];
        } else if (this.lastClickedBlock && this.lastClickedBlock !== block.id) {
            // Second priority: last clicked block
            connectionSource = this.lastClickedBlock;
        } else if (this.currentDocument.blocks.length > 1) {
            // Third priority: last created block
            const otherBlocks = this.currentDocument.blocks.filter(b => b.id !== block.id);
            if (otherBlocks.length > 0) {
                connectionSource = otherBlocks[otherBlocks.length - 1].id;
            }
        }
        
        if (connectionSource && connectionSource !== block.id) {
            const sourceBlock = this.getBlock(connectionSource);
            if (sourceBlock) {
                const existingConnection = this.findConnectionBetweenBlocks(connectionSource, block.id);
                if (!existingConnection) {
                    setTimeout(() => {
                        this.createConnection(connectionSource, block.id);
                        this.showSubtleNotification('Auto-connected to previous block', 'success');
                    }, 100);
                }
            }
        }
        
        // Set this new block as the last clicked for future auto-connections
        this.lastClickedBlock = block.id;
        
        // Force immediate render
        this.renderBlocks();
        this.selectBlock(block.id, false);
        
        // Render connections after a short delay to ensure blocks are rendered
        setTimeout(() => {
            this.renderConnections();
        }, 50);
        
        // Save and broadcast immediately with block ID for viewport sync
        this.saveDocument().then(() => {
            if (window.broadcastDocumentUpdate && !window.isDemoMode) {
                window.broadcastDocumentUpdate(`added ${type} block`, block.id);
            }
        });
        
        // Smart zoom adjustment for new content
        setTimeout(() => {
            this.smartZoomAdjust();
        }, 100);
        
        this.showStatus(`Added ${type} block`);
        this.pushToUndoStack();
        eventBus.emit(CONSTANTS.EVENTS.BLOCK_CREATED, block);
        
        return block;
    }

    getNextZIndex() {
        if (!this.currentDocument.blocks || this.currentDocument.blocks.length === 0) {
            return 10;
        }
        
        const maxZ = Math.max(...this.currentDocument.blocks.map(b => b.zIndex || 10));
        return maxZ + 1;
    }

    deleteSelectedBlocks() {
        if (this.selectedBlocks.size === 0) return;
        
        const count = this.selectedBlocks.size;
        this.showConfirmModal(
            'Delete Blocks',
            `Delete ${count} selected block(s)? This cannot be undone.`,
            () => {
                // Remove connections involving deleted blocks
                const deletedIds = Array.from(this.selectedBlocks);
                this.currentDocument.connections = this.currentDocument.connections.filter(
                    conn => !deletedIds.includes(conn.fromBlockId) && !deletedIds.includes(conn.toBlockId)
                );
                
                // Remove blocks
                this.currentDocument.blocks = this.currentDocument.blocks.filter(
                    block => !this.selectedBlocks.has(block.id)
                );
                
                this.selectedBlocks.clear();
                this.renderBlocks();
                
                // Save and broadcast deletion
                this.saveDocument().then(() => {
                    if (window.broadcastDocumentUpdate) {
                        window.broadcastDocumentUpdate(`deleted ${count} block(s)`);
                    }
                });
                
                // Smart zoom adjustment after deletion
                setTimeout(() => {
                    this.smartZoomAdjust();
                }, 100);
                
                this.showSubtleNotification(`Deleted ${count} block(s)`, 'success');
                this.pushToUndoStack();
            }
        );
    }

    selectBlock(blockId, addToSelection = false) {
        if (!addToSelection) {
            this.selectedBlocks.clear();
        } else {
            // If shift/ctrl is held and block is already selected, deselect it
            if (this.selectedBlocks.has(blockId)) {
                this.selectedBlocks.delete(blockId);
            } else {
                this.selectedBlocks.add(blockId);
            }
        }
        
        if (!addToSelection || !this.selectedBlocks.has(blockId)) {
            this.selectedBlocks.add(blockId);
        }
        
        this.renderBlocks();
        eventBus.emit(CONSTANTS.EVENTS.BLOCK_SELECTED, { blockId, selected: this.selectedBlocks.has(blockId) });
    }
    
    scrollToBlock(blockId) {
        const block = this.getBlock(blockId);
        if (!block || !this.canvas || window.isCanvasActive) return;
        
        const container = document.getElementById('canvasContainer');
        if (!container) return;
        
        const rect = container.getBoundingClientRect();
        const centerX = block.x + (block.width || 200) / 2;
        const centerY = block.y + (block.height || 100) / 2;
        
        // Smooth pan to center the block
        const targetPanX = rect.width / 2 - centerX * this.canvas.zoom;
        const targetPanY = rect.height / 2 - centerY * this.canvas.zoom;
        
        // Animate to new position
        const startPanX = this.canvas.panX;
        const startPanY = this.canvas.panY;
        const duration = 500;
        const startTime = performance.now();
        
        const animate = (currentTime) => {
            const elapsed = currentTime - startTime;
            const progress = Math.min(elapsed / duration, 1);
            const easeProgress = 1 - Math.pow(1 - progress, 3); // Ease out cubic
            
            this.canvas.panX = startPanX + (targetPanX - startPanX) * easeProgress;
            this.canvas.panY = startPanY + (targetPanY - startPanY) * easeProgress;
            this.canvas.updateTransform();
            
            if (progress < 1 && !window.isCanvasActive) {
                requestAnimationFrame(animate);
            }
        };
        
        requestAnimationFrame(animate);
    }

    selectAllBlocks() {
        this.selectedBlocks.clear();
        if (this.currentDocument.blocks) {
            this.currentDocument.blocks.forEach(block => {
                this.selectedBlocks.add(block.id);
            });
        }
        this.renderBlocks();
        this.showStatus(`Selected ${this.selectedBlocks.size} blocks`);
    }

    copySelectedBlocks() {
        if (this.selectedBlocks.size === 0) return;
        
        const blocks = this.currentDocument.blocks.filter(block => 
            this.selectedBlocks.has(block.id)
        );
        
        this.clipboard = blocks.map(block => ({ ...block }));
        this.showStatus(`Copied ${blocks.length} block(s)`);
    }

    pasteBlocks() {
        if (!this.clipboard || this.clipboard.length === 0) return;
        
        const center = this.canvas ? this.canvas.getViewportCenter() : { x: 400, y: 300 };
        const newBlocks = [];
        
        this.clipboard.forEach((blockData, index) => {
            const block = {
                ...blockData,
                id: Utils.generateId('block'),
                x: center.x + (index * 20),
                y: center.y + (index * 20),
                zIndex: this.getNextZIndex()
            };
            
            this.currentDocument.blocks.push(block);
            newBlocks.push(block);
        });
        
        this.renderBlocks();
        this.saveDocument();
        this.showStatus(`Pasted ${newBlocks.length} block(s)`);
    }

    // Block Utilities
    getBlock(blockId) {
        return this.currentDocument.blocks?.find(block => block.id === blockId);
    }

    updateBlockProperty(blockId, property, value) {
        const block = this.getBlock(blockId);
        if (block) {
            const changes = {};
            
            if (property === 'listType' && block.items) {
                // Convert items when changing list type
                block.items = block.items.map(item => {
                    if (value === 'checklist') {
                        return typeof item === 'object' ? item : { text: item, checked: false };
                    } else {
                        return typeof item === 'object' ? (item.text || item) : item;
                    }
                });
                changes.items = block.items;
            }
            
            // Strip comments when block changes significantly
            if (['type', 'listType', 'level'].includes(property)) {
                delete block.comments;
            }
            
            if (property === 'level') {
                block[property] = parseInt(value);
                changes[property] = parseInt(value);
            } else {
                block[property] = value;
                changes[property] = value;
            }
            
            // Broadcast property change to collaborators
            if (window.collaboration && !window.isDemoMode) {
                const block = this.getBlock(blockId);
                if (block) {
                    window.collaboration.broadcastBlockUpdated(block);
                }
            }
            
            this.debouncedSave();
        }
    }

    updateBlockPosition(blockId, x, y) {
        const block = this.getBlock(blockId);
        if (block && typeof x === 'number' && typeof y === 'number' && !isNaN(x) && !isNaN(y)) {
            block.x = Math.round(x);
            block.y = Math.round(y);
            
            // Update DOM element position immediately
            const blockElement = document.querySelector(`[data-block-id="${blockId}"]`);
            if (blockElement) {
                blockElement.style.left = block.x + 'px';
                blockElement.style.top = block.y + 'px';
            }
        }
    }

    updateTableCell(blockId, row, col, value) {
        const block = this.getBlock(blockId);
        if (block && block.data) {
            if (!block.data[row]) block.data[row] = [];
            block.data[row][col] = value;
            this.debouncedSave();
        }
    }

    handleBlockAction(blockId, action, e) {
        e.stopPropagation();
        
        switch (action) {
            case 'delete':
                this.showConfirmModal(
                    'Delete Block',
                    'Delete this block? This cannot be undone.',
                    () => {
                        // Remove connections involving this block
                        this.currentDocument.connections = this.currentDocument.connections.filter(
                            conn => conn.fromBlockId !== blockId && conn.toBlockId !== blockId
                        );
                        
                        // Broadcast block deletion to collaborators
                        if (window.collaboration) {
                            window.collaboration.broadcastBlockDeleted(blockId);
                        }
                        
                        // Remove connections involving this block first
                        if (this.currentDocument.connections) {
                            this.currentDocument.connections = this.currentDocument.connections.filter(
                                conn => conn.fromBlockId !== blockId && conn.toBlockId !== blockId
                            );
                        }
                        
                        // Get block type before deletion
                        const blockToDelete = this.getBlock(blockId);
                        const blockType = blockToDelete ? blockToDelete.type : 'block';
                        
                        // Remove block
                        this.currentDocument.blocks = this.currentDocument.blocks.filter(
                            block => block.id !== blockId
                        );
                        
                        this.selectedBlocks.delete(blockId);
                        
                        // Immediate save and render
                        this.saveDocument().then(() => {
                            this.renderBlocks();
                            this.renderConnections();
                            
                            // Broadcast deletion
                            if (window.broadcastDocumentUpdate) {
                                window.broadcastDocumentUpdate(`deleted ${blockType} block`);
                            }
                        });
                        
                        this.showSubtleNotification('Block deleted', 'success');
                    }
                );
                break;

        }
    }
    
    handleTableAction(blockId, action, e) {
        e.stopPropagation();
        const block = this.getBlock(blockId);
        if (!block || block.type !== 'table') return;
        
        if (!block.data) block.data = [];
        
        switch (action) {
            case 'add-row':
                const colCount = block.data[0]?.length || 2;
                block.data.push(new Array(colCount).fill(''));
                this.showSubtleNotification('Row added', 'success');
                break;
            case 'add-col':
                block.data.forEach(row => row.push(''));
                this.showSubtleNotification('Column added', 'success');
                break;
            case 'remove-row':
                if (block.data.length > 1) {
                    block.data.pop();
                    this.showSubtleNotification('Row removed', 'success');
                } else {
                    this.showStatus('Cannot remove the last row', 'warning');
                    return;
                }
                break;
            case 'remove-col':
                if (block.data[0]?.length > 1) {
                    block.data.forEach(row => row.pop());
                    this.showSubtleNotification('Column removed', 'success');
                } else {
                    this.showStatus('Cannot remove the last column', 'warning');
                    return;
                }
                break;
        }
        
        this.renderBlocks();
        this.saveDocument();
    }
    
    handleFileUpload(input, e) {
        const file = input.files[0];
        if (!file) return;
        
        const blockElement = input.closest('.block-floating');
        if (!blockElement) return;
        
        const blockId = blockElement.dataset.blockId;
        const block = this.getBlock(blockId);
        if (!block) return;
        
        // Show upload progress
        this.showStatus('Uploading file...', 'info');
        
        // Simulate file upload (replace with actual upload logic)
        const reader = new FileReader();
        reader.onload = (e) => {
            if (file.type.startsWith('image/')) {
                block.src = e.target.result;
                block.title = file.name;
            } else if (file.type.startsWith('audio/')) {
                block.src = e.target.result;
                block.title = file.name;
            } else if (file.type.startsWith('video/')) {
                block.src = e.target.result;
                block.title = file.name;
            }
            
            this.renderBlocks();
            this.saveDocument();
            this.showStatus('File uploaded successfully', 'success');
        };
        
        reader.onerror = () => {
            this.showStatus('Failed to upload file', 'error');
        };
        
        reader.readAsDataURL(file);
    }
    
    handleConnectorClick(blockId, connector, e) {
        e.stopPropagation();
        e.preventDefault();
        
        if (this.currentTool !== CONSTANTS.TOOLS.CONNECTOR || this.currentMode !== CONSTANTS.MODES.DESIGN) {
            this.showStatus('Select the connector tool first', 'warning');
            return;
        }
        
        if (this.connectingFrom) {
            // Complete connection
            if (this.connectingFrom.blockId !== blockId) {
                // Check if connection already exists
                const existingConnection = this.findConnectionBetweenBlocks(this.connectingFrom.blockId, blockId);
                if (existingConnection) {
                    this.showStatus('Connection already exists between these blocks', 'warning');
                } else {
                    const connection = this.createConnection(this.connectingFrom.blockId, blockId);
                    if (connection) {
                        this.showSubtleNotification('Connection created!', 'success');
                    }
                }
            } else {
                this.showStatus('Cannot connect block to itself', 'warning');
            }
            this.cancelConnection();
        } else {
            // Start connection
            this.startConnection(blockId, connector, e);
        }
    }
    
    findConnectionByBlock(blockId) {
        if (!this.currentDocument.connections) return null;
        return this.currentDocument.connections.find(conn => 
            conn.fromBlockId === blockId || conn.toBlockId === blockId
        );
    }
    
    findConnectionBetweenBlocks(fromBlockId, toBlockId) {
        if (!this.currentDocument.connections) return null;
        return this.currentDocument.connections.find(conn => 
            (conn.fromBlockId === fromBlockId && conn.toBlockId === toBlockId) ||
            (conn.fromBlockId === toBlockId && conn.toBlockId === fromBlockId)
        );
    }
    
    startConnection(blockId, connector, e) {
        this.connectingFrom = { blockId, connector };
        document.body.style.cursor = 'crosshair';
        this.showStatus('Click on a + button on another block to connect', 'info');
        
        // Highlight source block
        const sourceBlock = document.querySelector(`[data-block-id="${blockId}"]`);
        if (sourceBlock) {
            sourceBlock.classList.add('connecting-source');
        }
        
        // Highlight all connector points with pulsing effect
        document.querySelectorAll('.connector-point').forEach(point => {
            point.style.opacity = '1';
            point.style.animation = 'pulse 1.5s infinite';
        });
        
        // Add hover effects to other blocks
        document.querySelectorAll('.block-floating').forEach(block => {
            if (block.dataset.blockId !== blockId) {
                block.classList.add('connecting-target');
            }
        });
    }
    
    cancelConnection() {
        // Reset source block highlighting
        if (this.connectingFrom) {
            const sourceBlock = document.querySelector(`[data-block-id="${this.connectingFrom.blockId}"]`);
            if (sourceBlock) {
                sourceBlock.classList.remove('connecting-source');
            }
        }
        
        // Remove connection preview
        this.removeConnectionPreview();
        
        // Remove target highlighting from all blocks
        document.querySelectorAll('.block-floating').forEach(block => {
            block.classList.remove('connecting-target');
        });
        
        this.connectingFrom = null;
        document.body.style.cursor = 'default';
        
        // Reset connector points
        document.querySelectorAll('.connector-point').forEach(point => {
            point.style.animation = '';
        });
        this.updateConnectorPointsVisibility();
        
        this.showStatus('Connection cancelled');
    }
    
    updateConnectionPreview(e) {
        if (!this.connectingFrom) return;
        
        const svg = document.getElementById('connectionSvg');
        if (!svg) return;
        
        // Remove existing preview
        const existingPreview = svg.querySelector('.connection-preview');
        if (existingPreview) {
            existingPreview.remove();
        }
        
        // Get source block position
        const sourceBlock = this.getBlock(this.connectingFrom.blockId);
        if (!sourceBlock) return;
        
        const sourceElement = document.querySelector(`[data-block-id="${this.connectingFrom.blockId}"]`);
        if (!sourceElement) return;
        
        // Calculate source point
        const sourceRect = {
            x: parseInt(sourceElement.style.left),
            y: parseInt(sourceElement.style.top),
            width: parseInt(sourceElement.style.width || sourceElement.offsetWidth),
            height: parseInt(sourceElement.style.minHeight || sourceElement.offsetHeight)
        };
        
        let sourceX, sourceY;
        switch (this.connectingFrom.connector) {
            case 'right':
                sourceX = sourceRect.x + sourceRect.width;
                sourceY = sourceRect.y + sourceRect.height / 2;
                break;
            case 'left':
                sourceX = sourceRect.x;
                sourceY = sourceRect.y + sourceRect.height / 2;
                break;
            case 'top':
                sourceX = sourceRect.x + sourceRect.width / 2;
                sourceY = sourceRect.y;
                break;
            case 'bottom':
                sourceX = sourceRect.x + sourceRect.width / 2;
                sourceY = sourceRect.y + sourceRect.height;
                break;
            default:
                sourceX = sourceRect.x + sourceRect.width;
                sourceY = sourceRect.y + sourceRect.height / 2;
        }
        
        // Get mouse position in canvas coordinates
        const canvasPos = this.canvas ? this.canvas.screenToCanvas(e.clientX, e.clientY) : {
            x: e.clientX,
            y: e.clientY
        };
        
        // Create preview line
        const previewLine = document.createElementNS('http://www.w3.org/2000/svg', 'line');
        previewLine.setAttribute('class', 'connection-preview');
        previewLine.setAttribute('x1', sourceX);
        previewLine.setAttribute('y1', sourceY);
        previewLine.setAttribute('x2', canvasPos.x);
        previewLine.setAttribute('y2', canvasPos.y);
        
        svg.appendChild(previewLine);
    }
    
    removeConnectionPreview() {
        const svg = document.getElementById('connectionSvg');
        if (svg) {
            const preview = svg.querySelector('.connection-preview');
            if (preview) {
                preview.remove();
            }
        }
    }
    
    updateConnectorPointsVisibility() {
        const isConnectorTool = this.currentTool === CONSTANTS.TOOLS.CONNECTOR;
        const isDesignMode = this.currentMode === CONSTANTS.MODES.DESIGN;
        
        document.querySelectorAll('.connector-point').forEach(point => {
            if (isConnectorTool && isDesignMode) {
                point.style.opacity = '1';
                point.style.pointerEvents = 'auto';
                point.style.display = 'flex';
                // Apply correct transform based on position
                if (point.classList.contains('connector-top') || point.classList.contains('connector-bottom')) {
                    point.style.transform = 'translateX(-50%) scale(1)';
                } else {
                    point.style.transform = 'translateY(-50%) scale(1)';
                }
            } else {
                point.style.opacity = '0';
                point.style.pointerEvents = 'none';
                // Apply correct transform based on position
                if (point.classList.contains('connector-top') || point.classList.contains('connector-bottom')) {
                    point.style.transform = 'translateX(-50%) scale(0.8)';
                } else {
                    point.style.transform = 'translateY(-50%) scale(0.8)';
                }
            }
        });
    }
    
    createConnection(fromBlockId, toBlockId) {
        if (!this.currentDocument.connections) {
            this.currentDocument.connections = [];
        }
        
        // Check if connection already exists
        const existingConnection = this.findConnectionBetweenBlocks(fromBlockId, toBlockId);
        if (existingConnection) {
            console.log('Connection already exists between blocks');
            return existingConnection;
        }
        
        const connection = {
            id: Utils.generateId('conn'),
            fromBlockId,
            toBlockId,
            type: 'arrow'
        };
        
        this.currentDocument.connections.push(connection);
        
        // Render connections immediately
        setTimeout(() => {
            this.renderConnections();
        }, 50);
        
        this.saveDocument();
        return connection;
    }
    
    handleConnectionClick(connectionId, e) {
        e.stopPropagation();
        
        if (this.currentMode !== CONSTANTS.MODES.DESIGN) return;
        
        const connection = this.currentDocument.connections?.find(conn => conn.id === connectionId);
        if (!connection) return;
        
        const fromBlock = this.getBlock(connection.fromBlockId);
        const toBlock = this.getBlock(connection.toBlockId);
        
        this.showConfirmModal(
            'Delete Connection',
            `Delete connection between "${this.getBlockTitle(fromBlock)}" and "${this.getBlockTitle(toBlock)}"?`,
            () => {
                this.removeConnection(connectionId);
                this.showSubtleNotification('Connection deleted', 'success');
            },
            'Delete'
        );
    }
    
    getBlockTitle(block) {
        if (!block) return 'Unknown Block';
        
        switch (block.type) {
            case 'heading':
                return block.content || 'Heading';
            case 'text':
            case 'paragraph':
                return (block.content || 'Text').substring(0, 30) + (block.content?.length > 30 ? '...' : '');
            case 'table':
                return 'Table';
            case 'list':
                return 'List';
            case 'image':
                return block.alt || 'Image';
            case 'link':
                return block.title || block.url || 'Link';
            case 'code':
                return 'Code Block';
            case 'audio':
                return block.title || 'Audio';
            case 'video':
                return block.title || 'Video';
            default:
                return block.type.charAt(0).toUpperCase() + block.type.slice(1);
        }
    }

    addComment(blockId) {
        this.showCommentModal(blockId);
    }

    // Rendering
    renderBlocks() {
        const container = document.getElementById('canvasBlocks');
        if (!container) return;
        
        // Use requestAnimationFrame for smooth rendering
        requestAnimationFrame(() => {
            // Preserve focused elements
            const activeElement = document.activeElement;
            const activeId = activeElement?.dataset?.blockId;
            const activeProperty = activeElement?.dataset?.property;
            const cursorPos = activeElement?.selectionStart;
            
            container.innerHTML = '';
            
            if (!this.currentDocument?.blocks?.length) {
                container.innerHTML = '<div class="absolute inset-0 flex items-center justify-center text-gray-500 pointer-events-none text-lg">Right-click to add blocks</div>';
                return;
            }
            
            // Batch DOM operations
            const fragment = document.createDocumentFragment();
            const sortedBlocks = [...this.currentDocument.blocks].sort((a, b) => (a.zIndex || 0) - (b.zIndex || 0));
            
            sortedBlocks.forEach((block, index) => {
                if (typeof block.x !== 'number' || isNaN(block.x)) block.x = this.canvas?.canvasCenter || 500000;
                if (typeof block.y !== 'number' || isNaN(block.y)) block.y = this.canvas?.canvasCenter || 500000;
                
                const isSelected = this.selectedBlocks.has(block.id);
                const blockElement = this.createBlockElement(block, index, isSelected);
                if (blockElement) fragment.appendChild(blockElement);
            });
            
            container.appendChild(fragment);
            
            // Restore focus
            if (activeId && activeProperty) {
                const newActiveElement = document.querySelector(`[data-block-id="${activeId}"] [data-property="${activeProperty}"]`);
                if (newActiveElement) {
                    newActiveElement.focus();
                    if (cursorPos !== undefined && newActiveElement.setSelectionRange) {
                        newActiveElement.setSelectionRange(cursorPos, cursorPos);
                    }
                }
            }
            
            // Defer heavy operations
            setTimeout(() => {
                this.renderConnections();
                this.renderGroups();
                this.updateConnectorPointsVisibility();
                if (this.currentMode === CONSTANTS.MODES.COMMENT) {
                    this.renderCommentBoxes();
                    this.renderCommentConnections();
                }
            }, 16);
        });
    }
    
    createBlockElement(block, index, isSelected) {
        if (!block || !block.id) {
            console.warn('Invalid block data:', block);
            return null;
        }
        
        const wrapper = document.createElement('div');
        const isViewMode = this.currentMode === CONSTANTS.MODES.VIEW;
        const isCommentMode = this.currentMode === CONSTANTS.MODES.COMMENT;
        const isReadOnly = isViewMode || isCommentMode;
        
        // Check if block is in a group
        const blockGroup = this.getBlockGroup(block.id);
        const isInGroup = blockGroup !== null;
        
        // Ensure block has valid coordinates
        const blockX = typeof block.x === 'number' ? block.x : this.canvas?.canvasCenter || 500000;
        const blockY = typeof block.y === 'number' ? block.y : this.canvas?.canvasCenter || 500000;
        
        wrapper.className = `block-floating ${isSelected ? 'selected' : ''} ${isInGroup ? 'grouped' : ''} ${block.style || ''}`;
        wrapper.style.cssText = `
            position: absolute;
            left: ${blockX}px;
            top: ${blockY}px;
            width: ${block.width || 200}px;
            min-height: ${block.height || 100}px;
            z-index: ${block.zIndex || index + 100};
            cursor: move;
            user-select: none;
            pointer-events: auto;
            display: block;
            visibility: visible;
            transform: translateZ(0);
            padding: 12px;
            box-sizing: border-box;
        `;
        wrapper.dataset.blockId = block.id;
        if (isInGroup) {
            wrapper.dataset.groupId = blockGroup.id;
        }
        
        // Store original position for view/comment modes
        wrapper.dataset.originalX = blockX;
        wrapper.dataset.originalY = blockY;
        
        const hasComments = block.comments && block.comments.length > 0;
        
        try {
            const blockContent = this.blocks ? this.blocks.renderBlock(block, index) : `<div>Block type: ${block.type}</div>`;
            
            // Add resize handles and content (only in design mode)
            wrapper.innerHTML = `
                ${!isViewMode && !isCommentMode && isSelected && this.currentTool !== CONSTANTS.TOOLS.CONNECTOR ? `
                    <!-- Corner handles -->
                    <div class="resize-handle resize-nw" data-resize="nw" style="position: absolute; top: -6px; left: -6px; width: 12px; height: 12px; background: #6366f1; cursor: nw-resize; border-radius: 50%; border: 2px solid white; box-shadow: 0 2px 4px rgba(0,0,0,0.2); z-index: 1001;"></div>
                    <div class="resize-handle resize-ne" data-resize="ne" style="position: absolute; top: -6px; right: -6px; width: 12px; height: 12px; background: #6366f1; cursor: ne-resize; border-radius: 50%; border: 2px solid white; box-shadow: 0 2px 4px rgba(0,0,0,0.2); z-index: 1001;"></div>
                    <div class="resize-handle resize-sw" data-resize="sw" style="position: absolute; bottom: -6px; left: -6px; width: 12px; height: 12px; background: #6366f1; cursor: sw-resize; border-radius: 50%; border: 2px solid white; box-shadow: 0 2px 4px rgba(0,0,0,0.2); z-index: 1001;"></div>
                    <div class="resize-handle resize-se" data-resize="se" style="position: absolute; bottom: -6px; right: -6px; width: 16px; height: 16px; background: #6366f1; cursor: se-resize; border-radius: 50%; border: 2px solid white; box-shadow: 0 2px 4px rgba(0,0,0,0.2); z-index: 1001;"></div>
                    <!-- Edge handles -->
                    <div class="resize-handle resize-n" data-resize="n" style="position: absolute; top: -6px; left: 50%; width: 24px; height: 12px; background: #6366f1; cursor: n-resize; transform: translateX(-50%); border-radius: 6px; border: 2px solid white; box-shadow: 0 2px 4px rgba(0,0,0,0.2); z-index: 1001;"></div>
                    <div class="resize-handle resize-s" data-resize="s" style="position: absolute; bottom: -6px; left: 50%; width: 24px; height: 12px; background: #6366f1; cursor: s-resize; transform: translateX(-50%); border-radius: 6px; border: 2px solid white; box-shadow: 0 2px 4px rgba(0,0,0,0.2); z-index: 1001;"></div>
                    <div class="resize-handle resize-w" data-resize="w" style="position: absolute; top: 50%; left: -6px; width: 12px; height: 24px; background: #6366f1; cursor: w-resize; transform: translateY(-50%); border-radius: 6px; border: 2px solid white; box-shadow: 0 2px 4px rgba(0,0,0,0.2); z-index: 1001;"></div>
                    <div class="resize-handle resize-e" data-resize="e" style="position: absolute; top: 50%; right: -6px; width: 12px; height: 24px; background: #6366f1; cursor: e-resize; transform: translateY(-50%); border-radius: 6px; border: 2px solid white; box-shadow: 0 2px 4px rgba(0,0,0,0.2); z-index: 1001;"></div>
                ` : ''}
                
                ${!isViewMode && !isCommentMode ? `
                    <div class="connector-point connector-right" data-connector="right" style="position: absolute; top: 50%; right: -8px; width: 16px; height: 16px; background: #6366f1; border-radius: 50%; transform: translateY(-50%); opacity: ${this.currentTool === CONSTANTS.TOOLS.CONNECTOR ? '1' : '0'}; cursor: crosshair; display: flex; align-items: center; justify-content: center; color: white; font-size: 12px; font-weight: bold; transition: opacity 0.2s;">+</div>
                    <div class="connector-point connector-left" data-connector="left" style="position: absolute; top: 50%; left: -8px; width: 16px; height: 16px; background: #6366f1; border-radius: 50%; transform: translateY(-50%); opacity: ${this.currentTool === CONSTANTS.TOOLS.CONNECTOR ? '1' : '0'}; cursor: crosshair; display: flex; align-items: center; justify-content: center; color: white; font-size: 12px; font-weight: bold; transition: opacity 0.2s;">+</div>
                    <div class="connector-point connector-top" data-connector="top" style="position: absolute; top: -8px; left: 50%; width: 16px; height: 16px; background: #6366f1; border-radius: 50%; transform: translateX(-50%); opacity: ${this.currentTool === CONSTANTS.TOOLS.CONNECTOR ? '1' : '0'}; cursor: crosshair; display: flex; align-items: center; justify-content: center; color: white; font-size: 12px; font-weight: bold; transition: opacity 0.2s;">+</div>
                    <div class="connector-point connector-bottom" data-connector="bottom" style="position: absolute; bottom: -8px; left: 50%; width: 16px; height: 16px; background: #6366f1; border-radius: 50%; transform: translateX(-50%); opacity: ${this.currentTool === CONSTANTS.TOOLS.CONNECTOR ? '1' : '0'}; cursor: crosshair; display: flex; align-items: center; justify-content: center; color: white; font-size: 12px; font-weight: bold; transition: opacity 0.2s;">+</div>
                ` : ''}
                
                <!-- Header -->
                <div class="flex items-center justify-between mb-2">
                    <!-- Type Badge -->
                    <div class="block-type-badge" onclick="window.app.selectBlock('${block.id}', event.ctrlKey || event.shiftKey); event.stopPropagation();" style="cursor: pointer;">
                        ${block.type}
                    </div>
                    
                    <!-- Actions -->
                    <div class="flex items-center gap-1">
                        ${isCommentMode ? `
                            <button class="w-6 h-6 bg-orange-500 text-white rounded-full flex items-center justify-center text-xs hover:bg-orange-600 comment-bubble" title="Comment">
                                <i class="fas fa-comment"></i>
                            </button>
                        ` : ''}
                        ${!isViewMode && !isCommentMode ? `
                            <button class="w-6 h-6 bg-red-500 text-white rounded-full flex items-center justify-center text-xs hover:bg-red-600" data-action="delete" title="Delete">
                                <i class="fas fa-trash"></i>
                            </button>
                        ` : ''}
                    </div>
                </div>
                
                ${hasComments ? `<div class="floating-comment-label absolute -top-3 -right-3 w-5 h-5 bg-orange-500 text-white rounded-full flex items-center justify-center text-xs font-bold shadow-lg animate-pulse z-10">${block.comments.length}</div>` : ''}
                
                ${blockContent}
                

            `;
            

            
        } catch (error) {
            console.error('Error rendering block:', error, block);
            wrapper.innerHTML = `<div class="p-4 text-red-500">Error rendering ${block.type} block</div>`;
        }
        
        // Add dragging functionality for all modes
        this.makeBlockDraggable(wrapper);
        
        return wrapper;
    }

    renderConnections() {
        const svg = document.getElementById('connectionSvg');
        if (!svg) return;
        
        // Clear existing connections
        svg.innerHTML = '';
        
        if (!this.currentDocument?.connections || this.currentDocument.connections.length === 0) {
            return;
        }
        
        // Render connections immediately and with delay
        this.currentDocument.connections.forEach(connection => {
            const fromBlock = this.getBlock(connection.fromBlockId);
            const toBlock = this.getBlock(connection.toBlockId);
            
            if (fromBlock && toBlock) {
                const line = this.createConnectionLine(fromBlock, toBlock, connection.id);
                if (line) {
                    svg.appendChild(line);
                }
            }
        });
        
        // Also render after delay to ensure positioning
        setTimeout(() => {
            svg.innerHTML = '';
            this.currentDocument.connections.forEach(connection => {
                const fromBlock = this.getBlock(connection.fromBlockId);
                const toBlock = this.getBlock(connection.toBlockId);
                
                if (fromBlock && toBlock) {
                    const line = this.createConnectionLine(fromBlock, toBlock, connection.id);
                    if (line) {
                        svg.appendChild(line);
                    }
                }
            });
        }, 100);
    }
    
    getShortestConnection(fromElement, toElement, fromBlock, toBlock) {
        // Get block dimensions and positions
        const fromRect = {
            x: fromElement ? parseInt(fromElement.style.left) : fromBlock.x,
            y: fromElement ? parseInt(fromElement.style.top) : fromBlock.y,
            width: fromElement ? parseInt(fromElement.style.width || fromElement.offsetWidth) : fromBlock.width,
            height: fromElement ? parseInt(fromElement.style.minHeight || fromElement.offsetHeight) : fromBlock.height
        };
        
        const toRect = {
            x: toElement ? parseInt(toElement.style.left) : toBlock.x,
            y: toElement ? parseInt(toElement.style.top) : toBlock.y,
            width: toElement ? parseInt(toElement.style.width || toElement.offsetWidth) : toBlock.width,
            height: toElement ? parseInt(toElement.style.minHeight || toElement.offsetHeight) : toBlock.height
        };
        
        // Calculate all possible connection points
        const fromPoints = {
            right: { x: fromRect.x + fromRect.width, y: fromRect.y + fromRect.height / 2 },
            left: { x: fromRect.x, y: fromRect.y + fromRect.height / 2 },
            top: { x: fromRect.x + fromRect.width / 2, y: fromRect.y },
            bottom: { x: fromRect.x + fromRect.width / 2, y: fromRect.y + fromRect.height }
        };
        
        const toPoints = {
            right: { x: toRect.x + toRect.width, y: toRect.y + toRect.height / 2 },
            left: { x: toRect.x, y: toRect.y + toRect.height / 2 },
            top: { x: toRect.x + toRect.width / 2, y: toRect.y },
            bottom: { x: toRect.x + toRect.width / 2, y: toRect.y + toRect.height }
        };
        
        // Find shortest distance
        let shortestDistance = Infinity;
        let bestConnection = null;
        
        Object.keys(fromPoints).forEach(fromSide => {
            Object.keys(toPoints).forEach(toSide => {
                const fromPoint = fromPoints[fromSide];
                const toPoint = toPoints[toSide];
                const distance = Math.sqrt(Math.pow(toPoint.x - fromPoint.x, 2) + Math.pow(toPoint.y - fromPoint.y, 2));
                
                if (distance < shortestDistance) {
                    shortestDistance = distance;
                    bestConnection = { from: fromPoint, to: toPoint };
                }
            });
        });
        
        return bestConnection;
    }
    
    createConnectionLine(fromBlock, toBlock, connectionId) {
        const g = document.createElementNS('http://www.w3.org/2000/svg', 'g');
        g.setAttribute('class', 'connector-line');
        g.setAttribute('data-connection-id', connectionId);
        
        // Get current DOM positions for real-time updates
        const fromElement = document.querySelector(`[data-block-id="${fromBlock.id}"]`);
        const toElement = document.querySelector(`[data-block-id="${toBlock.id}"]`);
        
        // Calculate shortest connection path
        const connection = this.getShortestConnection(fromElement, toElement, fromBlock, toBlock);
        const fromX = connection.from.x;
        const fromY = connection.from.y;
        const toX = connection.to.x;
        const toY = connection.to.y;
        
        // Create invisible clickable line with wider hit area
        const clickableLine = document.createElementNS('http://www.w3.org/2000/svg', 'line');
        clickableLine.setAttribute('x1', fromX);
        clickableLine.setAttribute('y1', fromY);
        clickableLine.setAttribute('x2', toX);
        clickableLine.setAttribute('y2', toY);
        clickableLine.setAttribute('stroke', 'transparent');
        clickableLine.setAttribute('stroke-width', '20');
        clickableLine.setAttribute('cursor', 'pointer');
        clickableLine.setAttribute('data-connection-id', connectionId);
        
        // Create visible line
        const visibleLine = document.createElementNS('http://www.w3.org/2000/svg', 'line');
        visibleLine.setAttribute('x1', fromX);
        visibleLine.setAttribute('y1', fromY);
        visibleLine.setAttribute('x2', toX);
        visibleLine.setAttribute('y2', toY);
        visibleLine.setAttribute('stroke', '#6366f1');
        visibleLine.setAttribute('stroke-width', '2');
        visibleLine.setAttribute('pointer-events', 'none');
        
        // Create circles at both ends
        const fromCircle = document.createElementNS('http://www.w3.org/2000/svg', 'circle');
        fromCircle.setAttribute('cx', fromX);
        fromCircle.setAttribute('cy', fromY);
        fromCircle.setAttribute('r', '6');
        fromCircle.setAttribute('fill', '#6366f1');
        fromCircle.setAttribute('pointer-events', 'none');
        
        const toCircle = document.createElementNS('http://www.w3.org/2000/svg', 'circle');
        toCircle.setAttribute('cx', toX);
        toCircle.setAttribute('cy', toY);
        toCircle.setAttribute('r', '6');
        toCircle.setAttribute('fill', '#6366f1');
        toCircle.setAttribute('pointer-events', 'none');
        
        g.appendChild(clickableLine);
        g.appendChild(visibleLine);
        g.appendChild(fromCircle);
        g.appendChild(toCircle);
        return g;
    }
    
    renderGroups() {
        const container = document.getElementById('groupsLayer');
        if (!container || !this.currentDocument.groups) return;
        
        container.innerHTML = this.currentDocument.groups.map(group => {
            const bounds = this.getGroupBounds(group);
            if (!bounds) return '';
            
            const isDesignMode = this.currentMode === CONSTANTS.MODES.DESIGN;
            const isCommentMode = this.currentMode === CONSTANTS.MODES.COMMENT;
            const hasComments = group.comments && group.comments.length > 0;
            
            return `
                <div class="group-outline" 
                     data-group-id="${group.id}"
                     style="left: ${bounds.x - 50}px; top: ${bounds.y - 60}px; 
                            width: ${bounds.width + 100}px; height: ${bounds.height + 120}px;
                            background: ${group.color}08;
                            border: 2px solid ${group.color};
                            border-radius: 8px;
                            position: absolute;
                            z-index: 1;
                            pointer-events: none;">
                    ${hasComments ? `<div class="absolute -top-2 -right-2 w-6 h-6 bg-orange-500 text-white rounded-full flex items-center justify-center text-xs font-bold">${group.comments.length}</div>` : ''}
                    <div class="absolute -top-8 left-2 text-xs font-medium px-2 py-1 rounded flex items-center gap-1 group-header" 
                         style="background: ${group.color}20; color: ${group.color}; pointer-events: auto; cursor: move;"
                         data-group-id="${group.id}" data-draggable="${isDesignMode}">
                        <span class="group-name-span" data-group-id="${group.id}" style="cursor: pointer;">${group.name}</span>
                        ${isDesignMode ? `
                            <button class="hover:text-blue-600 text-xs p-1 ml-1 group-edit-btn" data-group-id="${group.id}" title="Edit Name"><i class="fas fa-edit"></i></button>
                            <button class="hover:text-red-600 text-xs p-1 ml-1 group-delete-btn" data-group-id="${group.id}" title="Delete"><i class="fas fa-trash"></i></button>
                        ` : ''}
                        ${isCommentMode ? `
                            <button class="group-comment-bubble text-orange-500 hover:text-orange-700 text-xs p-1 ml-1" data-group-id="${group.id}" title="Add comment" style="cursor: pointer; pointer-events: auto;">
                                <i class="fas fa-comment"></i>
                            </button>
                        ` : ''}
                    </div>
                </div>
            `;
        }).join('');
        
        // Add event listeners for group interactions
        this.setupGroupEventListeners();
    }
    
    setupGroupEventListeners() {
        const container = document.getElementById('groupsLayer');
        if (!container) return;
        
        // Group header drag
        container.querySelectorAll('.group-header[data-draggable="true"]').forEach(header => {
            header.addEventListener('mousedown', (e) => {
                if (e.target.closest('.group-delete-btn') || e.target.closest('.group-edit-btn') || e.target.closest('.group-comment-bubble')) return;
                this.startGroupDrag(header.dataset.groupId, e);
            });
        });
        
        // Group name click to select
        container.querySelectorAll('.group-name-span').forEach(span => {
            span.addEventListener('click', (e) => {
                e.stopPropagation();
                this.selectGroup(span.dataset.groupId);
            });
        });
        
        // Group edit button
        container.querySelectorAll('.group-edit-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                this.editGroupName(btn.dataset.groupId);
            });
        });
        
        // Group delete
        container.querySelectorAll('.group-delete-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                this.deleteGroup(btn.dataset.groupId);
            });
        });
        
        // Group comment button
        container.querySelectorAll('.group-comment-bubble').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                this.showGroupCommentModal(btn.dataset.groupId);
            });
        });
    }
    
    getGroupBounds(group) {
        const blocks = group.blockIds.map(id => this.getBlock(id)).filter(Boolean);
        if (blocks.length === 0) return null;
        
        // Get current DOM positions for accurate bounds during dragging
        const blockElements = blocks.map(block => {
            const element = document.querySelector(`[data-block-id="${block.id}"]`);
            if (element) {
                const rect = element.getBoundingClientRect();
                const canvasRect = document.getElementById('canvasBlocks').getBoundingClientRect();
                return {
                    x: parseInt(element.style.left) || block.x,
                    y: parseInt(element.style.top) || block.y,
                    width: element.offsetWidth || block.width || 200,
                    height: element.offsetHeight || block.height || 100
                };
            }
            return {
                x: block.x,
                y: block.y,
                width: block.width || 200,
                height: block.height || 100
            };
        });
        
        // Calculate bounds that fully contain all blocks
        let minX = Infinity, minY = Infinity, maxX = -Infinity, maxY = -Infinity;
        
        blockElements.forEach(block => {
            minX = Math.min(minX, block.x);
            minY = Math.min(minY, block.y);
            maxX = Math.max(maxX, block.x + block.width);
            maxY = Math.max(maxY, block.y + block.height);
        });
        
        return {
            x: minX,
            y: minY,
            width: maxX - minX,
            height: maxY - minY
        };
    }
    
    editGroupName(groupId) {
        const group = this.currentDocument.groups?.find(g => g.id === groupId);
        if (!group) return;
        
        const modal = document.createElement('div');
        modal.className = 'fixed inset-0 bg-black bg-opacity-50 z-[9999] flex items-center justify-center';
        modal.innerHTML = `
            <div class="bg-white rounded-lg p-6 w-96 max-w-full shadow-xl">
                <h3 class="text-lg font-semibold mb-4">Rename Group</h3>
                <input type="text" id="groupRenameInput" class="w-full border rounded p-3" value="${group.name}">
                <div class="flex gap-3 justify-end mt-4">
                    <button class="cancel-btn px-4 py-2 bg-gray-200 rounded hover:bg-gray-300">Cancel</button>
                    <button class="update-btn px-4 py-2 bg-blue-500 text-white rounded hover:bg-blue-600">Update</button>
                </div>
            </div>
        `;
        document.body.appendChild(modal);
        
        // Add event listeners
        modal.querySelector('.cancel-btn').addEventListener('click', () => {
            modal.remove();
        });
        
        modal.querySelector('.update-btn').addEventListener('click', () => {
            const newName = modal.querySelector('#groupRenameInput').value.trim();
            if (newName) {
                const group = this.currentDocument.groups?.find(g => g.id === groupId);
                if (group) {
                    // Strip comments when group changes
                    delete group.comments;
                    group.name = newName;
                    this.renderBlocks(); // Re-render all blocks to update group names on member blocks
                    this.saveDocument();
                }
            }
            modal.remove();
        });
        
        setTimeout(() => {
            const input = modal.querySelector('#groupRenameInput');
            input.focus();
            input.select();
        }, 100);
    }
    

    
    selectGroup(groupId) {
        const group = this.currentDocument.groups?.find(g => g.id === groupId);
        if (!group) return;
        
        // Clear current selection
        this.selectedBlocks.clear();
        
        // Select all blocks in the group
        group.blockIds.forEach(blockId => {
            this.selectedBlocks.add(blockId);
        });
        
        this.renderBlocks();
        this.showStatus(`Selected group "${group.name}" (${group.blockIds.length} blocks)`);
    }
    
    startGroupDrag(groupId, event) {
        if (this.currentMode !== CONSTANTS.MODES.DESIGN) return;
        
        event.stopPropagation();
        event.preventDefault();
        this.isDraggingGroup = true;
        this.draggedGroup = groupId;
        this.lastMousePos = { x: event.clientX, y: event.clientY };
        document.body.style.cursor = 'grabbing';
    }
    

    


    // Undo/Redo
    pushToUndoStack() {
        if (!this.currentDocument) return;
        
        this.undoStack.push(JSON.parse(JSON.stringify(this.currentDocument)));
        this.redoStack = [];
        
        if (this.undoStack.length > 50) {
            this.undoStack.shift();
        }
    }

    undo() {
        if (this.undoStack.length === 0) return;
        
        this.redoStack.push(JSON.parse(JSON.stringify(this.currentDocument)));
        const previousState = this.undoStack.pop();
        
        this.currentDocument = previousState;
        this.renderBlocks();
        this.saveDocument();
        this.showStatus('Undo');
    }

    redo() {
        if (this.redoStack.length === 0) return;
        
        this.undoStack.push(JSON.parse(JSON.stringify(this.currentDocument)));
        const nextState = this.redoStack.pop();
        
        this.currentDocument = nextState;
        this.renderBlocks();
        this.saveDocument();
        this.showStatus('Redo');
    }

    // Utility Methods
    showStatus(message, type = 'info') {
        const statusElement = document.getElementById('statusText');
        if (!statusElement || !message) return;
        
        // Prevent duplicate or meaningless messages
        if (message === statusElement.textContent || 
            message.includes('undefined') || 
            message === 'Document updated by collaborator') {
            return;
        }
        
        statusElement.textContent = message;
        
        const statusContainer = statusElement.closest('.fixed');
        if (statusContainer) {
            statusContainer.className = statusContainer.className.replace(/bg-\w+-\d+\/\d+/g, '');
            const colorClass = {
                'success': 'bg-green-500/95',
                'error': 'bg-red-500/95', 
                'warning': 'bg-orange-500/95',
                'info': 'bg-blue-500/95'
            }[type] || 'bg-white/95';
            statusContainer.classList.add(colorClass);
        }
        
        clearTimeout(this.statusTimeout);
        this.statusTimeout = setTimeout(() => {
            if (statusElement) {
                statusElement.textContent = window.isDemoMode ? 'Demo Mode - 1/1 Documents Used' : 'Ready to create';
                const statusContainer = statusElement.closest('.fixed');
                if (statusContainer) {
                    statusContainer.className = statusContainer.className.replace(/bg-\w+-\d+\/\d+/g, 'bg-white/95');
                }
            }
        }, 2000);
    }
    
    showSubtleNotification(message, type = 'info') {
        const notification = document.createElement('div');
        notification.className = `fixed top-20 right-4 px-4 py-2 rounded-lg text-sm text-white z-50 transition-all duration-300 transform translate-x-full ${
            type === 'success' ? 'bg-green-500' : 
            type === 'error' ? 'bg-red-500' : 
            type === 'warning' ? 'bg-yellow-500' : 'bg-blue-500'
        }`;
        notification.textContent = message;
        
        document.body.appendChild(notification);
        
        setTimeout(() => notification.classList.remove('translate-x-full'), 100);
        setTimeout(() => {
            notification.classList.add('translate-x-full');
            setTimeout(() => notification.remove(), 300);
        }, 2000);
    }
    
    showDemoAlert(message) {
        const alert = document.createElement('div');
        alert.className = 'fixed top-1/2 left-1/2 transform -translate-x-1/2 -translate-y-1/2 bg-orange-500 text-white px-6 py-4 rounded-lg shadow-xl z-[9999] max-w-md text-center';
        alert.innerHTML = `
            <div class="flex items-center gap-3">
                <i class="fas fa-exclamation-triangle text-xl"></i>
                <div>
                    <div class="font-semibold mb-1">Demo Limitation</div>
                    <div class="text-sm">${message}</div>
                    <div class="mt-3 flex gap-2 justify-center">
                        <a href="/register" class="bg-white text-orange-500 px-3 py-1 rounded text-sm font-medium hover:bg-gray-100">Sign Up Free</a>
                        <button onclick="this.closest('.fixed').remove()" class="bg-orange-600 text-white px-3 py-1 rounded text-sm hover:bg-orange-700">Continue Demo</button>
                    </div>
                </div>
            </div>
        `;
        document.body.appendChild(alert);
        
        setTimeout(() => {
            if (alert.parentNode) {
                alert.remove();
            }
        }, 8000);
    }

    // Comment Mode
    enableCommentMode() {
        document.body.style.cursor = 'crosshair';
        this.showStatus('Click on any block to add a comment');
    }
    
    disableCommentMode() {
        document.body.style.cursor = 'default';
    }
    
    showCommentModal(blockId) {
        const modal = document.createElement('div');
        modal.className = 'fixed inset-0 bg-black bg-opacity-50 z-[9999] flex items-center justify-center';
        modal.innerHTML = `
            <div class="bg-white rounded-lg p-6 w-96 max-w-full shadow-xl">
                <h3 class="text-lg font-semibold mb-4">Add Comment</h3>
                <textarea id="commentText" class="w-full border rounded p-3 resize-none" rows="3" placeholder="Enter your comment..."></textarea>
                <div class="flex gap-3 justify-end mt-4">
                    <button class="cancel-btn px-4 py-2 bg-gray-200 rounded hover:bg-gray-300">Cancel</button>
                    <button class="submit-btn px-4 py-2 bg-orange-500 text-white rounded hover:bg-orange-600">Add Comment</button>
                </div>
            </div>
        `;
        document.body.appendChild(modal);
        
        // Add event listeners
        modal.querySelector('.cancel-btn').addEventListener('click', () => {
            modal.remove();
        });
        
        modal.querySelector('.submit-btn').addEventListener('click', () => {
            this.submitComment(blockId);
        });
        
        setTimeout(() => modal.querySelector('#commentText').focus(), 100);
    }
    
    showGroupCommentModal(groupId) {
        const modal = document.createElement('div');
        modal.className = 'fixed inset-0 bg-black bg-opacity-50 z-[9999] flex items-center justify-center';
        modal.innerHTML = `
            <div class="bg-white rounded-lg p-6 w-96 max-w-full shadow-xl">
                <h3 class="text-lg font-semibold mb-4">Add Group Comment</h3>
                <textarea id="groupCommentText" class="w-full border rounded p-3 resize-none" rows="3" placeholder="Enter your comment about this group..."></textarea>
                <div class="flex gap-3 justify-end mt-4">
                    <button class="cancel-btn px-4 py-2 bg-gray-200 rounded hover:bg-gray-300">Cancel</button>
                    <button class="submit-btn px-4 py-2 bg-orange-500 text-white rounded hover:bg-orange-600">Add Comment</button>
                </div>
            </div>
        `;
        document.body.appendChild(modal);
        
        // Add event listeners
        modal.querySelector('.cancel-btn').addEventListener('click', () => {
            modal.remove();
        });
        
        modal.querySelector('.submit-btn').addEventListener('click', () => {
            this.submitGroupComment(groupId);
        });
        
        setTimeout(() => modal.querySelector('#groupCommentText').focus(), 100);
    }
    
    submitComment(blockId) {
        const textarea = document.getElementById('commentText');
        if (textarea) {
            const text = textarea.value.trim();
            if (text) {
                this.addCommentToBlock(blockId, text);
                textarea.closest('.fixed').remove();
            }
        }
    }
    
    addCommentToBlock(blockId, commentText) {
        const block = this.getBlock(blockId);
        if (block) {
            if (!block.comments) block.comments = [];
            const userName = window.userName || 'Anonymous';
            
            // Smart positioning to avoid overlaps
            const baseX = block.x + block.width + 50;
            const baseY = block.y + (block.comments.length * 120);
            const optimalPos = this.findOptimalCommentPosition(baseX, baseY);
            
            block.comments.push({
                id: Utils.generateId('comment'),
                text: commentText,
                author: userName,
                timestamp: new Date().toISOString(),
                replies: [],
                x: optimalPos.x,
                y: optimalPos.y
            });
            
            this.renderBlocks();
            this.renderCommentConnections();
            
            this.saveDocument().then(() => {
                if (window.broadcastDocumentUpdate) {
                    window.broadcastDocumentUpdate('added comment', blockId);
                }
                this.showStatus('Comment added', 'success');
            });
        }
    }
    
    findOptimalCommentPosition(x, y) {
        const commentWidth = 280;
        const commentHeight = 120;
        const padding = 20;
        
        // Try positions in order of preference: right, left, bottom, top
        const positions = [
            { x: x, y: y },
            { x: x - commentWidth - padding, y: y },
            { x: x, y: y + padding },
            { x: x, y: y - commentHeight - padding }
        ];
        
        for (const pos of positions) {
            if (!this.hasCommentOverlap(pos.x, pos.y, commentWidth, commentHeight)) {
                return pos;
            }
        }
        
        // If all positions overlap, offset slightly
        return { x: x + Math.random() * 100 - 50, y: y + Math.random() * 100 - 50 };
    }
    
    hasCommentOverlap(x, y, width, height) {
        // Check against existing blocks
        if (this.currentDocument.blocks) {
            for (const block of this.currentDocument.blocks) {
                if (x < block.x + block.width && x + width > block.x &&
                    y < block.y + block.height && y + height > block.y) {
                    return true;
                }
            }
        }
        
        // Check against existing comments
        if (this.currentDocument.blocks) {
            for (const block of this.currentDocument.blocks) {
                if (block.comments) {
                    for (const comment of block.comments) {
                        if (x < comment.x + width && x + width > comment.x &&
                            y < comment.y + height && y + height > comment.y) {
                            return true;
                        }
                    }
                }
            }
        }
        
        return false;
    }
    
    submitGroupComment(groupId) {
        const textarea = document.getElementById('groupCommentText');
        if (textarea) {
            const text = textarea.value.trim();
            if (text) {
                this.addCommentToGroup(groupId, text);
                textarea.closest('.fixed').remove();
            }
        }
    }
    
    addCommentToGroup(groupId, commentText) {
        const group = this.currentDocument.groups?.find(g => g.id === groupId);
        if (group) {
            if (!group.comments) group.comments = [];
            const userName = window.userName || 'Anonymous';
            
            // Position comment box to the right of the group
            const bounds = this.getGroupBounds(group);
            const commentX = bounds ? bounds.x + bounds.width + 100 : 500;
            const commentY = bounds ? bounds.y + (group.comments.length * 120) : 300;
            
            group.comments.push({
                id: Utils.generateId('comment'),
                text: commentText,
                author: userName,
                timestamp: new Date().toISOString(),
                replies: [],
                x: commentX,
                y: commentY
            });
            
            this.renderBlocks();
            this.renderCommentConnections();
            this.saveDocument();
            this.showStatus('Group comment added', 'success');
        }
    }
    
    replyToComment(blockId, commentId) {
        const modal = document.createElement('div');
        modal.className = 'fixed inset-0 bg-black bg-opacity-50 z-[9999] flex items-center justify-center';
        modal.innerHTML = `
            <div class="bg-white rounded-lg p-6 w-96 max-w-full shadow-xl">
                <h3 class="text-lg font-semibold mb-4">Reply to Comment</h3>
                <textarea id="replyText" class="w-full border rounded p-3 resize-none" rows="3" placeholder="Enter your reply..."></textarea>
                <div class="flex gap-3 justify-end mt-4">
                    <button class="cancel-btn px-4 py-2 bg-gray-200 rounded hover:bg-gray-300">Cancel</button>
                    <button class="reply-btn px-4 py-2 bg-green-500 text-white rounded hover:bg-green-600">Add Reply</button>
                </div>
            </div>
        `;
        document.body.appendChild(modal);
        
        // Add event listeners
        modal.querySelector('.cancel-btn').addEventListener('click', () => {
            modal.remove();
        });
        
        modal.querySelector('.reply-btn').addEventListener('click', () => {
            this.submitReply(blockId, commentId);
        });
        
        setTimeout(() => modal.querySelector('#replyText').focus(), 100);
    }
    
    replyToGroupComment(groupId, commentId) {
        const modal = document.createElement('div');
        modal.className = 'fixed inset-0 bg-black bg-opacity-50 z-[9999] flex items-center justify-center';
        modal.innerHTML = `
            <div class="bg-white rounded-lg p-6 w-96 max-w-full shadow-xl">
                <h3 class="text-lg font-semibold mb-4">Reply to Group Comment</h3>
                <textarea id="groupReplyText" class="w-full border rounded p-3 resize-none" rows="3" placeholder="Enter your reply..."></textarea>
                <div class="flex gap-3 justify-end mt-4">
                    <button class="cancel-btn px-4 py-2 bg-gray-200 rounded hover:bg-gray-300">Cancel</button>
                    <button class="reply-btn px-4 py-2 bg-green-500 text-white rounded hover:bg-green-600">Add Reply</button>
                </div>
            </div>
        `;
        document.body.appendChild(modal);
        
        // Add event listeners
        modal.querySelector('.cancel-btn').addEventListener('click', () => {
            modal.remove();
        });
        
        modal.querySelector('.reply-btn').addEventListener('click', () => {
            this.submitGroupReply(groupId, commentId);
        });
        
        setTimeout(() => modal.querySelector('#groupReplyText').focus(), 100);
    }
    
    submitReply(blockId, commentId) {
        const textarea = document.getElementById('replyText');
        if (textarea) {
            const text = textarea.value.trim();
            if (text) {
                this.addReplyToComment(blockId, commentId, text);
                textarea.closest('.fixed').remove();
            }
        }
    }
    
    addReplyToComment(blockId, commentId, replyText) {
        const block = this.getBlock(blockId);
        if (block && block.comments) {
            const comment = block.comments.find(c => c.id === commentId);
            if (comment) {
                if (!comment.replies) comment.replies = [];
                const userName = window.userName || 'Anonymous';
                comment.replies.push({
                    id: Utils.generateId('reply'),
                    text: replyText,
                    author: userName,
                    timestamp: new Date().toISOString()
                });
                
                this.renderBlocks();
                
                this.saveDocument().then(() => {
                    if (window.broadcastDocumentUpdate) {
                        window.broadcastDocumentUpdate('replied to comment', blockId);
                    }
                    this.showStatus('Reply added', 'success');
                });
            }
        }
    }
    
    submitGroupReply(groupId, commentId) {
        const textarea = document.getElementById('groupReplyText');
        if (textarea) {
            const text = textarea.value.trim();
            if (text) {
                this.addReplyToGroupComment(groupId, commentId, text);
                textarea.closest('.fixed').remove();
            }
        }
    }
    
    addReplyToGroupComment(groupId, commentId, replyText) {
        const group = this.currentDocument.groups?.find(g => g.id === groupId);
        if (group && group.comments) {
            const comment = group.comments.find(c => c.id === commentId);
            if (comment) {
                if (!comment.replies) comment.replies = [];
                const userName = window.userName || 'Anonymous';
                comment.replies.push({
                    id: Utils.generateId('reply'),
                    text: replyText,
                    author: userName,
                    timestamp: new Date().toISOString()
                });
                
                this.renderBlocks();
                this.saveDocument();
                this.showStatus('Reply added', 'success');
            }
        }
    }
    
    // Block Management
    clearBoard() {
        if (!this.currentDocument.blocks || this.currentDocument.blocks.length === 0) {
            this.showSubtleNotification('Board is already empty', 'info');
            return;
        }
        
        this.showConfirmModal(
            'Clear Board',
            'Are you sure you want to clear all blocks? This cannot be undone.',
            () => {
                this.currentDocument.blocks = [];
                this.currentDocument.groups = [];
                this.currentDocument.connections = [];
                this.selectedBlocks.clear();
                
                this.renderBlocks();
                this.saveDocument();
                this.showSubtleNotification('Board cleared', 'success');
            }
        );
    }
    
    bringToFront(blockId) {
        const block = this.getBlock(blockId);
        if (block) {
            block.zIndex = this.getNextZIndex();
        }
    }
    
    sendToBack(blockId) {
        const block = this.getBlock(blockId);
        if (block) {
            block.zIndex = 1;
        }
    }
    
    autoConnectBlocks(fromBlockId, toBlockId) {
        if (!this.currentDocument.connections) {
            this.currentDocument.connections = [];
        }
        
        // Check if connection already exists
        const existingConnection = this.findConnectionBetweenBlocks(fromBlockId, toBlockId);
        
        if (!existingConnection) {
            const connection = {
                id: Utils.generateId('conn'),
                fromBlockId: fromBlockId,
                toBlockId: toBlockId,
                type: 'arrow'
            };
            
            this.currentDocument.connections.push(connection);
            
            // Render connections immediately
            setTimeout(() => {
                this.renderConnections();
            }, 100);
        }
    }
    
    removeConnection(connectionId) {
        if (!this.currentDocument.connections) return;
        
        // Broadcast connection deletion to collaborators
        if (window.collaboration) {
            window.collaboration.broadcastConnectionDeleted(connectionId);
        }
        
        this.currentDocument.connections = this.currentDocument.connections.filter(
            conn => conn.id !== connectionId
        );
        this.renderConnections();
        this.saveDocument();
    }
    
    toggleSelectedBlocksConnections() {
        if (this.selectedBlocks.size < 2) return;
        
        const selectedIds = Array.from(this.selectedBlocks);
        let connectionsToggled = 0;
        
        // Check all pairs of selected blocks
        for (let i = 0; i < selectedIds.length; i++) {
            for (let j = i + 1; j < selectedIds.length; j++) {
                const fromId = selectedIds[i];
                const toId = selectedIds[j];
                
                const existingConnection = this.findConnectionBetweenBlocks(fromId, toId);
                
                if (existingConnection) {
                    // Remove existing connection
                    this.removeConnection(existingConnection.id);
                    connectionsToggled++;
                } else {
                    // Create new connection
                    this.createConnection(fromId, toId);
                    connectionsToggled++;
                }
            }
        }
        
        this.renderConnections();
        this.saveDocument();
        
        const action = connectionsToggled > 0 ? 'toggled' : 'processed';
        this.showSubtleNotification(`${action} ${connectionsToggled} connection(s) between selected blocks`, 'success');
    }
    
    // Block Grouping
    groupSelectedBlocks() {
        if (this.currentMode !== CONSTANTS.MODES.DESIGN) {
            return;
        }
        
        if (!this.selectedBlocks || this.selectedBlocks.size < 2) {
            return;
        }
        
        if (!this.currentDocument) {
            return;
        }
        
        this.showGroupModal();
    }
    
    showGroupModal() {
        const modal = document.createElement('div');
        modal.className = 'fixed inset-0 bg-black bg-opacity-50 z-[9999] flex items-center justify-center';
        modal.innerHTML = `
            <div class="bg-white rounded-lg p-6 w-96 max-w-full shadow-xl">
                <h3 class="text-lg font-semibold mb-4">Create Group</h3>
                <input type="text" id="groupNameInput" class="w-full border rounded p-3" placeholder="Enter group name..." value="Group ${Date.now()}">
                <div class="flex gap-3 justify-end mt-4">
                    <button class="cancel-btn px-4 py-2 bg-gray-200 rounded hover:bg-gray-300">Cancel</button>
                    <button class="create-btn px-4 py-2 bg-blue-500 text-white rounded hover:bg-blue-600">Create Group</button>
                </div>
            </div>
        `;
        document.body.appendChild(modal);
        
        // Add event listeners
        modal.querySelector('.cancel-btn').addEventListener('click', () => {
            modal.remove();
        });
        
        modal.querySelector('.create-btn').addEventListener('click', () => {
            this.createGroup();
            modal.remove();
        });
        
        setTimeout(() => modal.querySelector('#groupNameInput').focus(), 100);
    }
    
    createGroup() {
        const input = document.getElementById('groupNameInput');
        const groupName = input ? input.value.trim() : '';
        if (!groupName) return;
        
        const colors = ['#10b981', '#3b82f6', '#8b5cf6', '#f59e0b', '#ef4444', '#06b6d4', '#84cc16', '#f97316'];
        const group = {
            id: Utils.generateId('group'),
            name: groupName,
            blockIds: Array.from(this.selectedBlocks),
            color: colors[this.currentDocument.groups?.length % colors.length || 0]
        };
        
        if (!this.currentDocument.groups) {
            this.currentDocument.groups = [];
        }
        
        this.currentDocument.groups.push(group);
        
        // Broadcast group creation to collaborators
        if (window.collaboration) {
            window.collaboration.broadcastDocumentChange('group_create', {
                group: group
            });
        }
        
        this.renderBlocks();
        this.renderGroups();
        this.saveDocument();
    }
    
    // Export functionality
    async exportDocument(format = 'json') {
        if (!this.currentDocument) return;
        
        // Restrict exports in demo mode
        if (window.isDemoMode) {
            this.showDemoAlert('Export features are not available in demo mode. Sign up to export your documents as PDF, PNG, or JSON!');
            return;
        }
        
        this.showStatus('Preparing export...', 'info');
        
        switch (format) {
            case 'json':
                this.exportJSON();
                break;
            case 'png':
                await this.exportPNG();
                break;
            case 'pdf':
                await this.exportPDF();
                break;
            default:
                this.showStatus('Unsupported export format', 'error');
        }
    }
    
    exportJSON() {
        const data = {
            title: document.getElementById('documentTitle')?.value || 'Untitled Document',
            exported_at: new Date().toISOString(),
            version: '1.0',
            ...this.currentDocument
        };
        
        const blob = new Blob([JSON.stringify(data, null, 2)], { type: 'application/json' });
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = `${data.title.replace(/[^a-z0-9]/gi, '_')}_${Date.now()}.json`;
        link.click();
        URL.revokeObjectURL(url);
        
        this.showStatus('JSON exported successfully', 'success');
    }
    
    async exportPNG() {
        try {
            const container = document.getElementById('canvasContainer');
            const canvas = await html2canvas(container, {
                backgroundColor: '#ffffff',
                scale: 1,
                useCORS: true,
                allowTaint: true,
                ignoreElements: (element) => {
                    return element.classList.contains('resize-handle') || 
                           element.classList.contains('connector-point');
                }
            });
            
            const link = document.createElement('a');
            const title = document.getElementById('documentTitle')?.value || 'whiteboard';
            link.download = `${title.replace(/[^a-z0-9]/gi, '_')}_${Date.now()}.png`;
            link.href = canvas.toDataURL('image/png');
            link.click();
            
            this.showStatus('PNG exported successfully', 'success');
        } catch (error) {
            console.error('PNG export error:', error);
            this.showStatus('Failed to export PNG', 'error');
        }
    }
    
    async exportPDF() {
        window.location.href = `/documents/${window.documentId}/export/pdf`;
    }
    
    getContentBounds() {
        if (!this.currentDocument?.blocks || this.currentDocument.blocks.length === 0) {
            return null;
        }
        
        let minX = Infinity, minY = Infinity, maxX = -Infinity, maxY = -Infinity;
        
        this.currentDocument.blocks.forEach(block => {
            const x = block.x || 0;
            const y = block.y || 0;
            const width = block.width || 200;
            const height = block.height || 100;
            
            minX = Math.min(minX, x);
            minY = Math.min(minY, y);
            maxX = Math.max(maxX, x + width);
            maxY = Math.max(maxY, y + height);
        });
        
        return {
            x: minX,
            y: minY,
            width: maxX - minX,
            height: maxY - minY
        };
    }
    
    // Enhanced Collaboration
    
    refreshCollaborators() {
        if (!window.documentId || window.isDemoMode) {
            return Promise.resolve();
        }
        
        return fetch(`/documents/${window.documentId}/collaborators`)
            .then(response => {
                if (!response.ok) {
                    throw new Error('Failed to load collaborators');
                }
                return response.json();
            })
            .then(data => {
                if (window.collaboration) {
                    window.collaboration.updateCollaboratorsUI(data);
                } else {
                    this.updateCollaboratorsUI(data);
                }
                return data;
            })
            .catch(error => {
                console.error('Failed to refresh collaborators:', error);
                throw error;
            });
    }
    
    updateCollaboratorsUI(data) {
        const container = document.getElementById('collaboratorsList');
        if (!container) return;
        
        const { owner, collaborators, max_collaborators, current_count } = data;
        
        container.innerHTML = `
            <div class="mb-4">
                <div class="flex justify-between items-center mb-2">
                    <h4 class="font-medium text-gray-900">Collaborators</h4>
                    <span class="text-xs text-gray-500">${current_count}/${max_collaborators}</span>
                </div>
                
                <!-- Owner -->
                <div class="flex items-center gap-3 p-2 bg-blue-50 rounded-lg mb-2">
                    <div class="w-8 h-8 bg-blue-500 text-white rounded-full flex items-center justify-center text-sm font-medium">
                        ${owner.name.charAt(0).toUpperCase()}
                    </div>
                    <div class="flex-1">
                        <div class="font-medium text-sm">${owner.name}</div>
                        <div class="text-xs text-gray-500">${owner.email}</div>
                    </div>
                    <span class="text-xs bg-blue-100 text-blue-800 px-2 py-1 rounded">Owner</span>
                </div>
                
                <!-- Collaborators -->
                ${collaborators.map(collab => `
                    <div class="flex items-center gap-3 p-2 hover:bg-gray-50 rounded-lg">
                        <div class="w-8 h-8 ${collab.status === 'accepted' ? 'bg-green-500' : collab.status === 'pending' ? 'bg-yellow-500' : 'bg-gray-400'} text-white rounded-full flex items-center justify-center text-sm font-medium">
                            ${collab.name.charAt(0).toUpperCase()}
                        </div>
                        <div class="flex-1">
                            <div class="font-medium text-sm">${collab.name}</div>
                            <div class="text-xs text-gray-500">${collab.email}</div>
                            ${collab.last_activity_at ? `<div class="text-xs text-gray-400">Active ${new Date(collab.last_activity_at).toLocaleDateString()}</div>` : ''}
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="text-xs px-2 py-1 rounded ${
                                collab.status === 'accepted' ? 'bg-green-100 text-green-800' :
                                collab.status === 'pending' ? 'bg-yellow-100 text-yellow-800' :
                                'bg-gray-100 text-gray-800'
                            }">${collab.status}</span>
                            <span class="text-xs px-2 py-1 rounded bg-gray-100 text-gray-800">${collab.permission}</span>
                            ${collab.can_remove ? `
                                <button onclick="window.app.removeCollaborator(${collab.id})" 
                                        class="text-red-500 hover:text-red-700 text-xs p-1">
                                    <i class="fas fa-times"></i>
                                </button>
                            ` : ''}
                        </div>
                    </div>
                `).join('')}
                
                ${current_count < max_collaborators ? `
                    <button onclick="window.app.showInviteModal()" 
                            class="w-full mt-3 p-2 border-2 border-dashed border-gray-300 rounded-lg text-gray-500 hover:border-blue-400 hover:text-blue-600 transition-colors">
                        <i class="fas fa-plus mr-2"></i>Invite Collaborator
                    </button>
                ` : `
                    <div class="mt-3 p-2 bg-orange-50 border border-orange-200 rounded-lg text-center">
                        <div class="text-orange-800 text-sm">Maximum collaborators reached (${max_collaborators})</div>
                    </div>
                `}
            </div>
        `;
    }
    
    showInviteModal() {
        if (window.isDemoMode) {
            this.showDemoAlert('Collaboration features are not available in demo mode. Sign up to invite collaborators!');
            return;
        }
        
        const modal = document.createElement('div');
        modal.className = 'fixed inset-0 bg-black bg-opacity-50 z-[9999] flex items-center justify-center';
        modal.innerHTML = `
            <div class="bg-white rounded-lg p-6 w-96 max-w-full shadow-xl">
                <h3 class="text-lg font-semibold mb-4">Invite Collaborator</h3>
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Email Address</label>
                        <input type="email" id="inviteEmail" 
                               class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500" 
                               placeholder="colleague@example.com">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Permission Level</label>
                        <select id="invitePermission" class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="view">View Only - Can view and comment</option>
                            <option value="edit" selected>Edit - Can view, edit, and comment</option>
                            <option value="admin">Admin - Full access except ownership</option>
                        </select>
                    </div>
                </div>
                <div class="flex gap-3 justify-end mt-6">
                    <button class="cancel-btn px-4 py-2 bg-gray-200 rounded hover:bg-gray-300">Cancel</button>
                    <button class="invite-btn px-4 py-2 bg-blue-500 text-white rounded hover:bg-blue-600">Send Invitation</button>
                </div>
            </div>
        `;
        document.body.appendChild(modal);
        
        modal.querySelector('.cancel-btn').addEventListener('click', () => modal.remove());
        modal.querySelector('.invite-btn').addEventListener('click', () => {
            const email = modal.querySelector('#inviteEmail').value;
            const permission = modal.querySelector('#invitePermission').value;
            this.inviteCollaborator(email, permission);
            modal.remove();
        });
        
        setTimeout(() => modal.querySelector('#inviteEmail').focus(), 100);
    }
    
    removeCollaborator(collaboratorId) {
        this.showConfirmModal(
            'Remove Collaborator',
            'Remove this collaborator from the document?',
            () => {
                fetch(`/documents/${window.documentId}/collaborators/${collaboratorId}`, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        this.showStatus('Collaborator removed', 'success');
                        if (window.collaboration) {
                            window.collaboration.loadCollaborators();
                        } else {
                            this.refreshCollaborators();
                        }
                    } else {
                        this.showStatus(data.error || 'Failed to remove collaborator', 'error');
                    }
                })
                .catch(error => {
                    console.error('Remove collaborator error:', error);
                    this.showStatus('Failed to remove collaborator', 'error');
                });
            }
        );
    }
    inviteCollaborator(email, permission = 'edit') {
        if (!email || !Utils.isValidEmail(email)) {
            this.showStatus('Please enter a valid email address', 'error');
            return;
        }
        
        if (window.isDemoMode) {
            this.showDemoAlert('Collaboration features are not available in demo mode. Sign up to invite collaborators!');
            return;
        }
        
        fetch(`/documents/${window.documentId}/invite`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: JSON.stringify({ email, permission })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                this.showStatus('Invitation sent to ' + email, 'success');
                if (window.collaboration) {
                    window.collaboration.loadCollaborators();
                } else {
                    this.refreshCollaborators();
                }
            } else {
                this.showStatus(data.error || 'Failed to send invitation', 'error');
            }
        })
        .catch(error => {
            console.error('Invitation error:', error);
            this.showStatus('Failed to send invitation', 'error');
        });
    }
    

    
    resolveComment(blockId, commentId) {
        if (!window.canEdit) {
            this.showStatus('Only document owners can resolve comments', 'error');
            return;
        }
        
        const block = this.getBlock(blockId);
        if (block && block.comments) {
            const comment = block.comments.find(c => c.id === commentId);
            if (comment) {
                comment.resolved = true;
                comment.resolvedBy = window.userName;
                comment.resolvedAt = new Date().toISOString();
                this.renderBlocks();
                
                this.saveDocument().then(() => {
                    if (window.broadcastDocumentUpdate) {
                        window.broadcastDocumentUpdate('resolved comment', blockId);
                    }
                    this.showStatus('Comment resolved', 'success');
                });
            }
        }
    }
    
    unresolveComment(blockId, commentId) {
        if (!window.canEdit) {
            this.showStatus('Only document owners can unresolve comments', 'error');
            return;
        }
        
        const block = this.getBlock(blockId);
        if (block && block.comments) {
            const comment = block.comments.find(c => c.id === commentId);
            if (comment) {
                comment.resolved = false;
                delete comment.resolvedBy;
                delete comment.resolvedAt;
                this.renderBlocks();
                this.saveDocument();
                this.showStatus('Comment unresolved', 'success');
            }
        }
    }
    
    resolveGroupComment(groupId, commentId) {
        if (!window.canEdit) {
            this.showStatus('Only document owners can resolve comments', 'error');
            return;
        }
        
        const group = this.currentDocument.groups?.find(g => g.id === groupId);
        if (group && group.comments) {
            const comment = group.comments.find(c => c.id === commentId);
            if (comment) {
                comment.resolved = true;
                comment.resolvedBy = window.userName;
                comment.resolvedAt = new Date().toISOString();
                this.renderBlocks();
                this.saveDocument();
                this.showStatus('Group comment resolved', 'success');
            }
        }
    }
    
    unresolveGroupComment(groupId, commentId) {
        if (!window.canEdit) {
            this.showStatus('Only document owners can unresolve comments', 'error');
            return;
        }
        
        const group = this.currentDocument.groups?.find(g => g.id === groupId);
        if (group && group.comments) {
            const comment = group.comments.find(c => c.id === commentId);
            if (comment) {
                comment.resolved = false;
                delete comment.resolvedBy;
                delete comment.resolvedAt;
                this.renderBlocks();
                this.saveDocument();
                this.showStatus('Group comment unresolved', 'success');
            }
        }
    }
    
    resolveAllComments() {
        if (!window.canEdit) {
            this.showStatus('Only document owners can resolve comments', 'error');
            return;
        }
        
        let commentCount = 0;
        
        // Resolve block comments
        if (this.currentDocument.blocks) {
            this.currentDocument.blocks.forEach(block => {
                if (block.comments) {
                    block.comments.forEach(comment => {
                        if (!comment.resolved) {
                            comment.resolved = true;
                            comment.resolvedBy = window.userName;
                            comment.resolvedAt = new Date().toISOString();
                            commentCount++;
                        }
                    });
                }
            });
        }
        
        // Resolve group comments
        if (this.currentDocument.groups) {
            this.currentDocument.groups.forEach(group => {
                if (group.comments) {
                    group.comments.forEach(comment => {
                        if (!comment.resolved) {
                            comment.resolved = true;
                            comment.resolvedBy = window.userName;
                            comment.resolvedAt = new Date().toISOString();
                            commentCount++;
                        }
                    });
                }
            });
        }
        
        if (commentCount > 0) {
            this.renderBlocks();
            this.saveDocument();
            this.showStatus(`Resolved ${commentCount} comments`, 'success');
        } else {
            this.showStatus('No comments to resolve', 'info');
        }
    }

    debouncedSave = Utils.debounce(() => {
        this.saveDocument();
    }, 1000);

    showConfirmModal(title, message, onConfirm, confirmText = 'Confirm', onSecondary = null, secondaryText = 'Cancel') {
        const modal = document.createElement('div');
        modal.className = 'fixed inset-0 bg-black bg-opacity-50 z-[9999] flex items-center justify-center backdrop-blur-sm';
        
        const confirmBtn = document.createElement('button');
        confirmBtn.className = 'px-4 py-2 bg-red-500 text-white rounded-lg hover:bg-red-600 transition-colors';
        confirmBtn.textContent = confirmText;
        confirmBtn.addEventListener('click', () => {
            modal.remove();
            onConfirm();
        });
        
        const cancelBtn = document.createElement('button');
        cancelBtn.className = 'px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-colors';
        cancelBtn.textContent = secondaryText;
        cancelBtn.addEventListener('click', () => {
            modal.remove();
            if (onSecondary) onSecondary();
        });
        
        modal.innerHTML = `
            <div class="bg-white rounded-xl p-6 w-96 max-w-full shadow-2xl">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-gray-900">${title}</h3>
                    <button class="text-gray-400 hover:text-gray-600 transition-colors close-confirm-modal-btn">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <p class="text-gray-700 mb-6">${message}</p>
                <div class="flex gap-3 justify-end" id="modalButtons">
                </div>
            </div>
        `;
        
        // Add close button event listener
        modal.querySelector('.close-confirm-modal-btn').addEventListener('click', () => {
            modal.remove();
            if (onSecondary) onSecondary();
        });
        
        const buttonsContainer = modal.querySelector('#modalButtons');
        buttonsContainer.appendChild(cancelBtn);
        buttonsContainer.appendChild(confirmBtn);
        
        document.body.appendChild(modal);
    }
    
    showInputModal(title, label, defaultValue, onConfirm) {
        const modal = document.createElement('div');
        modal.className = 'fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center backdrop-blur-sm';
        modal.innerHTML = `
            <div class="bg-white/90 backdrop-blur-md rounded-xl p-6 w-96 max-w-full shadow-2xl border border-white/20">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-gray-900">${title}</h3>
                    <button class="text-gray-400 hover:text-gray-600 transition-colors close-input-modal-btn">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="relative mb-6">
                    <input type="text" id="modalInput" 
                           class="peer w-full border border-gray-300 rounded-lg px-3 pt-6 pb-2 focus:ring-2 focus:ring-blue-500 focus:border-transparent placeholder-transparent" 
                           placeholder="${label}" value="${defaultValue}">
                    <label for="modalInput" class="absolute left-3 top-2 text-xs text-gray-500 transition-all peer-placeholder-shown:text-base peer-placeholder-shown:text-gray-400 peer-placeholder-shown:top-4 peer-focus:top-2 peer-focus:text-xs peer-focus:text-blue-500">${label}</label>
                </div>
                <div class="flex gap-3 justify-end">
                    <button class="px-4 py-2 bg-gray-200/80 text-gray-700 rounded-lg hover:bg-gray-300/80 transition-colors cancel-input-btn">
                        Cancel
                    </button>
                    <button class="px-4 py-2 bg-blue-500/90 text-white rounded-lg hover:bg-blue-600/90 transition-colors confirm-input-btn">
                        Confirm
                    </button>
                </div>
            </div>
        `;
        document.body.appendChild(modal);
        
        // Add event listeners
        modal.querySelector('.close-input-modal-btn').addEventListener('click', () => {
            modal.remove();
        });
        
        modal.querySelector('.cancel-input-btn').addEventListener('click', () => {
            modal.remove();
        });
        
        modal.querySelector('.confirm-input-btn').addEventListener('click', () => {
            const value = document.getElementById('modalInput').value.trim();
            modal.remove();
            if (value) onConfirm(value);
        });
        
        // Focus input and select text
        setTimeout(() => {
            const input = modal.querySelector('#modalInput');
            input.focus();
            input.select();
            
            // Handle Enter key
            input.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') {
                    const value = input.value.trim();
                    modal.remove();
                    if (value) onConfirm(value);
                }
            });
        }, 100);
    }
    
    setupDrawingEvents(canvas) {
        let isDrawing = false;
        let lastX = 0;
        let lastY = 0;
        const ctx = canvas.getContext('2d');
        
        ctx.strokeStyle = '#000';
        ctx.lineWidth = 2;
        ctx.lineCap = 'round';
        ctx.lineJoin = 'round';
        
        canvas.addEventListener('mousedown', (e) => {
            if (this.currentTool !== CONSTANTS.TOOLS.PEN && this.currentTool !== CONSTANTS.TOOLS.DRAW) return;
            
            isDrawing = true;
            const canvasPos = this.canvas.screenToCanvas(e.clientX, e.clientY);
            lastX = canvasPos.x;
            lastY = canvasPos.y;
            e.stopPropagation();
        });
        
        canvas.addEventListener('mousemove', (e) => {
            if (!isDrawing || (this.currentTool !== CONSTANTS.TOOLS.PEN && this.currentTool !== CONSTANTS.TOOLS.DRAW)) return;
            
            const canvasPos = this.canvas.screenToCanvas(e.clientX, e.clientY);
            const currentX = canvasPos.x;
            const currentY = canvasPos.y;
            
            ctx.beginPath();
            ctx.moveTo(lastX, lastY);
            ctx.lineTo(currentX, currentY);
            ctx.stroke();
            
            lastX = currentX;
            lastY = currentY;
            e.stopPropagation();
        });
        
        canvas.addEventListener('mouseup', (e) => {
            if (isDrawing) {
                isDrawing = false;
                this.saveDocument(); // Save drawing to document
                e.stopPropagation();
            }
        });
        
        canvas.addEventListener('mouseout', () => {
            isDrawing = false;
        });
    }

    setupZoomControls() {
        // Zoom in button
        const zoomInBtn = document.getElementById('zoomIn');
        if (zoomInBtn) {
            zoomInBtn.addEventListener('click', () => {
                if (this.canvas) {
                    this.canvas.zoomIn();
                }
            });
        }
        
        // Zoom out button
        const zoomOutBtn = document.getElementById('zoomOut');
        if (zoomOutBtn) {
            zoomOutBtn.addEventListener('click', () => {
                if (this.canvas) {
                    this.canvas.zoomOut();
                }
            });
        }
        
        // Fit to content button
        const fitToContentBtn = document.getElementById('fitToContent');
        if (fitToContentBtn) {
            fitToContentBtn.addEventListener('click', () => {
                if (this.canvas) {
                    this.canvas.fitToContent();
                }
            });
        }
    }

    hideSidebars() {
        // Hide documents panel
        const documentsPanel = document.getElementById('documentsPanel');
        if (documentsPanel) {
            documentsPanel.classList.remove('open');
        }
        
        // Hide settings panel
        const settingsPanel = document.getElementById('settingsPanel');
        if (settingsPanel) {
            settingsPanel.classList.add('translate-x-full');
        }
    }

    getCurrentDocument() {
        return this.currentDocument;
    }

    smartZoomAdjust() {
        if (!this.canvas || !this.currentDocument?.blocks) return;
        
        const blockCount = this.currentDocument.blocks.length;
        
        if (blockCount === 0) {
            this.canvas.zoom = 0.8;
            this.canvas.centerCanvas();
            this.canvas.updateTransform();
            this.canvas.updateZoomDisplay();
            return;
        }
        
        const bounds = Utils.getBoundingBox(this.currentDocument.blocks);
        if (!bounds) return;
        
        const containerRect = this.canvas.container.getBoundingClientRect();
        const padding = 150;
        
        const scaleX = (containerRect.width - padding * 2) / bounds.width;
        const scaleY = (containerRect.height - padding * 2) / bounds.height;
        
        const targetZoom = Utils.clamp(Math.min(scaleX, scaleY), 0.3, 2);
        
        this.canvas.zoom = targetZoom;
        
        const centerX = bounds.x + bounds.width / 2;
        const centerY = bounds.y + bounds.height / 2;
        
        this.canvas.panX = containerRect.width / 2 - centerX * this.canvas.zoom;
        this.canvas.panY = containerRect.height / 2 - centerY * this.canvas.zoom;
        
        this.canvas.updateTransform();
        this.canvas.updateZoomDisplay();
    }

    getSelectedBlocks() {
        return this.currentDocument.blocks?.filter(block => 
            this.selectedBlocks.has(block.id)
        ) || [];
    }
    
    findAvailablePosition(width, height, centerX = null, centerY = null) {
        const padding = 20;
        const canvasCenter = this.canvas?.canvasCenter || 500000;
        const startX = centerX !== null ? centerX : canvasCenter;
        const startY = centerY !== null ? centerY : canvasCenter;
        
        // Try positions in a spiral pattern from center
        const maxRadius = 1000;
        for (let radius = 0; radius < maxRadius; radius += height + padding) {
            for (let angle = 0; angle < 360; angle += 45) {
                const x = startX + Math.cos(angle * Math.PI / 180) * radius;
                const y = startY + Math.sin(angle * Math.PI / 180) * radius;
                
                if (!this.isPositionOccupied(x, y, width, height)) {
                    return { x: Math.round(x), y: Math.round(y) };
                }
            }
        }
        
        // Fallback to center with small random offset
        return {
            x: Math.round(startX + (Math.random() - 0.5) * 200),
            y: Math.round(startY + (Math.random() - 0.5) * 200)
        };
    }
    
    isPositionOccupied(x, y, width, height) {
        if (!this.currentDocument.blocks) return false;
        
        const padding = 20;
        return this.currentDocument.blocks.some(block => {
            const blockWidth = block.width || 200;
            const blockHeight = block.height || 100;
            return !(x + width + padding < block.x || 
                    x > block.x + blockWidth + padding || 
                    y + height + padding < block.y || 
                    y > block.y + blockHeight + padding);
        });
    }
    
    updateGroupMembership(blockId, x, y) {
        if (!this.currentDocument.groups) return;
        
        let addedToGroup = false;
        
        // Check if block should be added to any group
        this.currentDocument.groups.forEach(group => {
            if (group.blockIds.includes(blockId)) return; // Skip if already in group
            
            const bounds = this.getGroupBounds(group);
            if (bounds && this.isPointInGroupBounds(x, y, bounds)) {
                group.blockIds.push(blockId);
                addedToGroup = true;
            }
        });
        
        // Remove from groups if dragged outside
        if (!addedToGroup) {
            this.currentDocument.groups.forEach(group => {
                const bounds = this.getGroupBounds(group);
                if (bounds && !this.isPointInGroupBounds(x, y, bounds)) {
                    const index = group.blockIds.indexOf(blockId);
                    if (index > -1) {
                        group.blockIds.splice(index, 1);
                    }
                }
            });
        }
        
        this.renderBlocks();
        this.renderGroups();
    }
    
    isPointInGroupBounds(x, y, bounds) {
        return x >= bounds.x - 40 && x <= bounds.x + bounds.width + 40 &&
               y >= bounds.y - 60 && y <= bounds.y + bounds.height + 60;
    }
    
    getBlockGroup(blockId) {
        if (!this.currentDocument || !this.currentDocument.groups) return null;
        return this.currentDocument.groups.find(group => 
            group.blockIds && group.blockIds.includes(blockId)
        ) || null;
    }
    
    handleGroupDragMove(e) {
        const deltaX = e.clientX - this.lastMousePos.x;
        const deltaY = e.clientY - this.lastMousePos.y;
        
        const scaledDeltaX = deltaX / (this.canvas?.zoom || 1);
        const scaledDeltaY = deltaY / (this.canvas?.zoom || 1);
        
        const group = this.currentDocument.groups?.find(g => g.id === this.draggedGroup);
        if (!group) return;
        
        // Move all blocks in the group
        group.blockIds.forEach(blockId => {
            const block = this.getBlock(blockId);
            if (block) {
                block.x += scaledDeltaX;
                block.y += scaledDeltaY;
                
                const blockElement = document.querySelector(`[data-block-id="${blockId}"]`);
                if (blockElement) {
                    blockElement.style.left = block.x + 'px';
                    blockElement.style.top = block.y + 'px';
                }
            }
        });
        
        this.renderGroups();
        this.lastMousePos = { x: e.clientX, y: e.clientY };
    }
    
    stopGroupDrag() {
        this.isDraggingGroup = false;
        this.draggedGroup = null;
        document.body.style.cursor = 'default';
        this.renderConnections();
        if (this.currentMode === CONSTANTS.MODES.COMMENT) {
            this.renderCommentConnections();
        }
        this.saveDocument();
    }
    
    handleFileUpload(blockId, file, blockType) {
        const block = this.getBlock(blockId);
        if (!block) return;
        
        this.showStatus('Uploading file...', 'info');
        
        const reader = new FileReader();
        reader.onload = (e) => {
            block.src = e.target.result;
            block.title = file.name;
            block.fileSize = file.size;
            block.fileType = file.type;
            
            this.renderBlocks();
            this.saveDocument();
            this.showStatus('File uploaded successfully', 'success');
        };
        
        reader.onerror = () => {
            this.showStatus('Failed to upload file', 'error');
        };
        
        reader.readAsDataURL(file);
    }
    
    handleRecordingAction(blockId, action) {
        const block = this.getBlock(blockId);
        if (!block || block.type !== 'recording') return;
        
        if (action === 'start') {
            this.startRecording(blockId);
        } else if (action === 'stop') {
            this.stopRecording(blockId);
        } else if (action === 'toggle-type') {
            block.type = block.type === 'audio' ? 'video' : 'audio';
            this.renderBlocks();
        }
    }
    
    startRecording(blockId) {
        const block = this.getBlock(blockId);
        if (!block) return;
        
        const constraints = block.recordingType === 'video' 
            ? { video: true, audio: true }
            : { audio: true };
            
        navigator.mediaDevices.getUserMedia(constraints)
            .then(stream => {
                block.isRecording = true;
                block.mediaRecorder = new MediaRecorder(stream);
                block.recordedChunks = [];
                
                block.mediaRecorder.ondataavailable = (event) => {
                    if (event.data.size > 0) {
                        block.recordedChunks.push(event.data);
                    }
                };
                
                block.mediaRecorder.onstop = () => {
                    const blob = new Blob(block.recordedChunks, {
                        type: block.recordingType === 'video' ? 'video/webm' : 'audio/webm'
                    });
                    block.src = URL.createObjectURL(blob);
                    block.isRecording = false;
                    stream.getTracks().forEach(track => track.stop());
                    this.renderBlocks();
                    this.saveDocument();
                };
                
                block.mediaRecorder.start();
                this.renderBlocks();
                this.showStatus('Recording started', 'success');
            })
            .catch(error => {
                this.showStatus('Failed to start recording', 'error');
                console.error('Recording error:', error);
            });
    }
    
    stopRecording(blockId) {
        const block = this.getBlock(blockId);
        if (!block || !block.mediaRecorder) return;
        
        block.mediaRecorder.stop();
        this.showStatus('Recording stopped', 'success');
    }
    
    editGroupName(groupId) {
        const group = this.currentDocument.groups?.find(g => g.id === groupId);
        if (!group) return;
        
        this.showInputModal(
            'Edit Group Name',
            'Enter new group name:',
            group.name,
            (newName) => {
                group.name = newName;
                this.renderBlocks(); // Re-render all blocks to update group names on member blocks
                this.saveDocument();
                this.showStatus('Group name updated', 'success');
            }
        );
    }
    
    deleteGroup(groupId) {
        const group = this.currentDocument.groups?.find(g => g.id === groupId);
        if (!group) return;
        
        this.showConfirmModal(
            'Delete Group',
            `Delete group "${group.name}"? Blocks will remain but grouping will be removed.`,
            () => {
                const groupIndex = this.currentDocument.groups.findIndex(g => g.id === groupId);
                if (groupIndex > -1) {
                    this.currentDocument.groups.splice(groupIndex, 1);
                    this.renderBlocks();
                    this.renderGroups();
                    this.saveDocument();
                    this.showStatus('Group deleted', 'success');
                }
            }
        );
    }
    
    breakGroup(groupId) {
        if (!this.currentDocument.groups) return;
        
        const groupIndex = this.currentDocument.groups.findIndex(g => g.id === groupId);
        if (groupIndex > -1) {
            const groupName = this.currentDocument.groups[groupIndex].name;
            this.currentDocument.groups.splice(groupIndex, 1);
            this.renderGroups();
            this.saveDocument();
            this.showStatus(`Group "${groupName}" broken`, 'success');
        }
    }
    
    startGroupDrag(groupId, event) {
        if (this.currentMode !== CONSTANTS.MODES.DESIGN) return;
        
        event.stopPropagation();
        event.preventDefault();
        this.isDraggingGroup = true;
        this.draggedGroup = groupId;
        this.lastMousePos = { x: event.clientX, y: event.clientY };
        document.body.style.cursor = 'grabbing';
    }
    
    formatDateTime(timestamp) {
        const date = new Date(timestamp);
        const now = new Date();
        const diffMs = now - date;
        const diffMins = Math.floor(diffMs / 60000);
        const diffHours = Math.floor(diffMs / 3600000);
        const diffDays = Math.floor(diffMs / 86400000);
        
        if (diffMins < 1) return 'just now';
        if (diffMins < 60) return `${diffMins}m ago`;
        if (diffHours < 24) return `${diffHours}h ago`;
        if (diffDays < 7) return `${diffDays}d ago`;
        
        return date.toLocaleDateString('en-US', {
            month: 'short',
            day: 'numeric',
            year: date.getFullYear() !== now.getFullYear() ? 'numeric' : undefined
        });
    }
    
    renderCommentBoxes() {
        const container = document.getElementById('canvasBlocks');
        if (!container) return;
        
        // Remove existing comment boxes first
        container.querySelectorAll('.comment-box').forEach(box => box.remove());
        
        let totalComments = 0;
        
        // Render block comments
        if (this.currentDocument.blocks) {
            this.currentDocument.blocks.forEach(block => {
                if (block.comments && block.comments.length > 0) {
                    totalComments += block.comments.length;
                    block.comments.forEach(comment => {
                        const commentBox = this.createCommentBox(block.id, comment, 'block');
                        container.appendChild(commentBox);
                    });
                }
            });
        }
        
        // Render group comments
        if (this.currentDocument.groups) {
            this.currentDocument.groups.forEach(group => {
                if (group.comments && group.comments.length > 0) {
                    totalComments += group.comments.length;
                    group.comments.forEach(comment => {
                        const commentBox = this.createCommentBox(group.id, comment, 'group');
                        container.appendChild(commentBox);
                    });
                }
            });
        }
        
        console.log('Total comments rendered:', totalComments);
        
        // Render comment connections immediately after all comment boxes are added
        setTimeout(() => {
            console.log('About to render comment connections...');
            this.renderCommentConnections();
        }, 100);
        

    }
    
    createCommentBox(parentId, comment, type = 'block') {
        const box = document.createElement('div');
        const isResolved = comment.resolved || false;
        const canResolve = window.canEdit;
        
        box.className = `comment-box absolute ${isResolved ? 'bg-gray-100 border-gray-300 opacity-60' : 'bg-orange-50 border-orange-300'} border-2 rounded-lg p-3 shadow-lg cursor-move`;
        box.style.cssText = `
            left: ${comment.x || 0}px;
            top: ${comment.y || 0}px;
            width: 280px;
            z-index: 1000;
            pointer-events: auto;
        `;
        box.dataset.parentId = parentId;
        box.dataset.commentId = comment.id;
        box.dataset.commentType = type;
        
        const typeLabel = type === 'group' ? 'Group' : 'Block';
        const typeIcon = type === 'group' ? 'fas fa-layer-group' : 'fas fa-cube';
        
        box.innerHTML = `
            <div class="flex items-center gap-2 mb-2 pb-2 border-b ${isResolved ? 'border-gray-200' : 'border-orange-200'}">
                <div class="w-6 h-6 ${isResolved ? 'bg-gray-500' : 'bg-orange-500'} text-white rounded-full flex items-center justify-center text-xs font-medium">
                    ${comment.author.charAt(0).toUpperCase()}
                </div>
                <span class="text-sm font-medium ${isResolved ? 'text-gray-600' : 'text-gray-900'}">${comment.author}</span>
                <span class="text-xs ${isResolved ? 'text-gray-500' : 'text-orange-600'} flex items-center gap-1">
                    <i class="${typeIcon}"></i>${typeLabel}
                </span>
                <span class="text-xs text-gray-500 ml-auto">${this.formatDateTime(comment.timestamp)}</span>
                ${isResolved ? '<span class="text-xs bg-gray-500 text-white px-2 py-1 rounded">Resolved</span>' : ''}
            </div>
            <div class="text-sm ${isResolved ? 'text-gray-600' : 'text-gray-700'} whitespace-pre-wrap break-words">${comment.text}</div>
            ${comment.replies && comment.replies.length > 0 ? `
                <div class="mt-2 space-y-1">
                    ${comment.replies.map(reply => `
                        <div class="${isResolved ? 'bg-gray-200/60' : 'bg-white/60'} rounded p-2 border-l-2 ${isResolved ? 'border-gray-300' : 'border-orange-300'}">
                            <div class="flex items-center gap-1 mb-1">
                                <div class="w-4 h-4 ${isResolved ? 'bg-gray-500' : 'bg-green-500'} text-white rounded-full flex items-center justify-center text-xs">
                                    ${reply.author.charAt(0).toUpperCase()}
                                </div>
                                <span class="text-xs font-medium ${isResolved ? 'text-gray-600' : 'text-gray-900'}">${reply.author}</span>
                                <span class="text-xs text-gray-400 ml-auto">${this.formatDateTime(reply.timestamp)}</span>
                            </div>
                            <div class="text-xs ${isResolved ? 'text-gray-500' : 'text-gray-600'}">${reply.text}</div>
                        </div>
                    `).join('')}
                </div>
            ` : ''}
            <div class="flex gap-2 mt-2">
                ${!isResolved ? `
                    <button class="reply-comment-btn text-xs text-orange-600 hover:text-orange-800 font-medium" data-parent-id="${parentId}" data-comment-id="${comment.id}" data-comment-type="${type}">
                        <i class="fas fa-reply mr-1"></i>Reply
                    </button>
                ` : ''}
                ${canResolve && !isResolved ? `
                    <button class="resolve-comment-btn text-xs text-green-600 hover:text-green-800 font-medium" data-parent-id="${parentId}" data-comment-id="${comment.id}" data-comment-type="${type}">
                        <i class="fas fa-check mr-1"></i>Resolve
                    </button>
                ` : ''}
                ${canResolve && isResolved ? `
                    <button class="unresolve-comment-btn text-xs text-blue-600 hover:text-blue-800 font-medium" data-parent-id="${parentId}" data-comment-id="${comment.id}" data-comment-type="${type}">
                        <i class="fas fa-undo mr-1"></i>Unresolve
                    </button>
                ` : ''}
            </div>
        `;
        
        // Make draggable
        this.makeCommentBoxDraggable(box);
        
        return box;
    }
    
    makeCommentBoxDraggable(box) {
        let isDragging = false;
        let startX, startY, startLeft, startTop;
        
        // Handle button clicks
        box.addEventListener('click', (e) => {
            if (e.target.closest('.reply-comment-btn')) {
                const btn = e.target.closest('.reply-comment-btn');
                const type = btn.dataset.commentType;
                if (type === 'group') {
                    this.replyToGroupComment(btn.dataset.parentId, btn.dataset.commentId);
                } else {
                    this.replyToComment(btn.dataset.parentId, btn.dataset.commentId);
                }
                e.stopPropagation();
                return;
            }
            if (e.target.closest('.resolve-comment-btn')) {
                const btn = e.target.closest('.resolve-comment-btn');
                const type = btn.dataset.commentType;
                if (type === 'group') {
                    this.resolveGroupComment(btn.dataset.parentId, btn.dataset.commentId);
                } else {
                    this.resolveComment(btn.dataset.parentId, btn.dataset.commentId);
                }
                e.stopPropagation();
                return;
            }
            if (e.target.closest('.unresolve-comment-btn')) {
                const btn = e.target.closest('.unresolve-comment-btn');
                const type = btn.dataset.commentType;
                if (type === 'group') {
                    this.unresolveGroupComment(btn.dataset.parentId, btn.dataset.commentId);
                } else {
                    this.unresolveComment(btn.dataset.parentId, btn.dataset.commentId);
                }
                e.stopPropagation();
                return;
            }
        });
        
        box.addEventListener('mousedown', (e) => {
            if (e.target.tagName === 'BUTTON' || e.target.closest('button')) return;
            
            isDragging = true;
            startX = e.clientX;
            startY = e.clientY;
            startLeft = parseInt(box.style.left);
            startTop = parseInt(box.style.top);
            
            e.preventDefault();
            e.stopPropagation();
        });
        
        document.addEventListener('mousemove', (e) => {
            if (!isDragging) return;
            
            const deltaX = e.clientX - startX;
            const deltaY = e.clientY - startY;
            
            box.style.left = (startLeft + deltaX) + 'px';
            box.style.top = (startTop + deltaY) + 'px';
            
            this.renderCommentConnections();
        });
        
        document.addEventListener('mouseup', () => {
            if (isDragging) {
                isDragging = false;
                
                // Update comment position in data
                const parentId = box.dataset.parentId;
                const commentId = box.dataset.commentId;
                const type = box.dataset.commentType;
                
                if (type === 'group') {
                    const group = this.currentDocument.groups?.find(g => g.id === parentId);
                    if (group && group.comments) {
                        const comment = group.comments.find(c => c.id === commentId);
                        if (comment) {
                            comment.x = parseInt(box.style.left);
                            comment.y = parseInt(box.style.top);
                            this.saveDocument();
                        }
                    }
                } else {
                    const block = this.getBlock(parentId);
                    if (block && block.comments) {
                        const comment = block.comments.find(c => c.id === commentId);
                        if (comment) {
                            comment.x = parseInt(box.style.left);
                            comment.y = parseInt(box.style.top);
                            this.saveDocument();
                        }
                    }
                }
            }
        });
    }
    
    makeBlockDraggable(blockElement) {
        let isDragging = false;
        let startX, startY, startLeft, startTop;
        
        blockElement.addEventListener('mousedown', (e) => {
            // Don't drag if clicking on resize handles
            if (e.target.classList.contains('resize-handle')) {
                return;
            }
            
            // Don't drag if clicking on buttons, inputs, or content areas
            if (e.target.tagName === 'BUTTON' || e.target.tagName === 'INPUT' || 
                e.target.tagName === 'TEXTAREA' || e.target.closest('button') ||
                e.target.closest('.comment-bubble') || e.target.closest('[data-action]')) {
                return;
            }
            
            // Only drag from header or non-content areas
            if (!e.target.closest('.block-header') && e.target.closest('.block-content')) {
                return;
            }
            
            isDragging = true;
            startX = e.clientX;
            startY = e.clientY;
            startLeft = parseInt(blockElement.style.left);
            startTop = parseInt(blockElement.style.top);
            
            e.preventDefault();
            e.stopPropagation();
        });
        
        document.addEventListener('mousemove', (e) => {
            if (!isDragging) return;
            
            const deltaX = e.clientX - startX;
            const deltaY = e.clientY - startY;
            
            blockElement.style.left = (startLeft + deltaX) + 'px';
            blockElement.style.top = (startTop + deltaY) + 'px';
            
            // Update connections during drag
            this.renderConnections();
            this.renderGroups();
            if (this.currentMode === CONSTANTS.MODES.COMMENT) {
                this.renderCommentConnections();
            }
        });
        
        document.addEventListener('mouseup', () => {
            if (isDragging) {
                isDragging = false;
                
                // Only save position in design mode
                if (this.currentMode === CONSTANTS.MODES.DESIGN) {
                    const blockId = blockElement.dataset.blockId;
                    const block = this.getBlock(blockId);
                    if (block) {
                        block.x = parseInt(blockElement.style.left);
                        block.y = parseInt(blockElement.style.top);
                        this.saveDocument();
                    }
                } else {
                    // Reset to original position on page refresh for view/comment modes
                    // Position will be reset when blocks are re-rendered
                }
            }
        });
    }
    
    renderCommentConnections() {
        const svg = document.getElementById('connectionSvg');
        if (!svg) return;
        
        // Remove existing comment connections
        svg.querySelectorAll('.comment-connection').forEach(el => el.remove());
        
        const commentBoxes = document.querySelectorAll('.comment-box');
        console.log('Rendering connectors for', commentBoxes.length, 'comment boxes');
        
        // Add comment connections
        commentBoxes.forEach(commentBox => {
            const parentId = commentBox.dataset.parentId;
            const type = commentBox.dataset.commentType;
            
            let parentElement = null;
            let parentRect = null;
            
            if (type === 'group') {
                const group = this.currentDocument.groups?.find(g => g.id === parentId);
                if (group) {
                    const bounds = this.getGroupBounds(group);
                    if (bounds) {
                        parentRect = {
                            x: bounds.x - 50,
                            y: bounds.y - 60,
                            width: bounds.width + 100,
                            height: bounds.height + 120
                        };
                        parentElement = true; // Set to truthy value to continue processing
                    }
                }
            } else {
                parentElement = document.querySelector(`[data-block-id="${parentId}"]`);
                if (parentElement) {
                    parentRect = {
                        x: parseInt(parentElement.style.left),
                        y: parseInt(parentElement.style.top),
                        width: parseInt(parentElement.style.width || parentElement.offsetWidth),
                        height: parseInt(parentElement.style.minHeight || parentElement.offsetHeight)
                    };
                }
            }
            
            if (parentElement && parentRect) {
                const commentRect = {
                    x: parseInt(commentBox.style.left),
                    y: parseInt(commentBox.style.top),
                    width: 280,
                    height: parseInt(commentBox.offsetHeight) || 100
                };
                
                // Calculate shortest connection between parent and comment
                const parentPoints = {
                    right: { x: parentRect.x + parentRect.width, y: parentRect.y + parentRect.height / 2 },
                    left: { x: parentRect.x, y: parentRect.y + parentRect.height / 2 },
                    top: { x: parentRect.x + parentRect.width / 2, y: parentRect.y },
                    bottom: { x: parentRect.x + parentRect.width / 2, y: parentRect.y + parentRect.height }
                };
                
                const commentPoints = {
                    right: { x: commentRect.x + commentRect.width, y: commentRect.y + commentRect.height / 2 },
                    left: { x: commentRect.x, y: commentRect.y + commentRect.height / 2 },
                    top: { x: commentRect.x + commentRect.width / 2, y: commentRect.y },
                    bottom: { x: commentRect.x + commentRect.width / 2, y: commentRect.y + commentRect.height }
                };
                
                let shortestDistance = Infinity;
                let bestConnection = null;
                
                Object.keys(parentPoints).forEach(parentSide => {
                    Object.keys(commentPoints).forEach(commentSide => {
                        const parentPoint = parentPoints[parentSide];
                        const commentPoint = commentPoints[commentSide];
                        const distance = Math.sqrt(Math.pow(commentPoint.x - parentPoint.x, 2) + Math.pow(commentPoint.y - parentPoint.y, 2));
                        
                        if (distance < shortestDistance) {
                            shortestDistance = distance;
                            bestConnection = { parent: parentPoint, comment: commentPoint };
                        }
                    });
                });
                
                if (bestConnection) {
                    const line = document.createElementNS('http://www.w3.org/2000/svg', 'line');
                    line.setAttribute('class', 'comment-connection');
                    line.setAttribute('x1', bestConnection.parent.x);
                    line.setAttribute('y1', bestConnection.parent.y);
                    line.setAttribute('x2', bestConnection.comment.x);
                    line.setAttribute('y2', bestConnection.comment.y);
                    line.setAttribute('stroke', '#f97316');
                    line.setAttribute('stroke-width', '2');
                    line.setAttribute('stroke-dasharray', '5,5');
                    line.setAttribute('pointer-events', 'none');
                    
                    svg.appendChild(line);
                }
            }
        });
    }
    

}

// Initialize application when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    window.app = new WhiteboardApp();
});