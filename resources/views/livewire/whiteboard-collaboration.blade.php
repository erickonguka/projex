<div wire:poll.300ms="loadDocument">
    <script>
        document.addEventListener('livewire:init', () => {
            Livewire.on('refreshDocument', () => {
                if (window.app && @this.documentData && typeof @this.documentData === 'object' && !window.isTyping && !window.isCanvasActive && !window.isResizing) {
                    // Preserve all current input values, block dimensions, and list items during update
                    const inputValues = {};
                    const blockDimensions = {};
                    const activeBlocks = new Set();
                    
                    document.querySelectorAll('[data-property]').forEach(input => {
                        if (input.dataset.blockId && input.dataset.property) {
                            const key = `${input.dataset.blockId}_${input.dataset.property}`;
                            inputValues[key] = input.value || input.textContent;
                            if (input === document.activeElement || input.dataset.isActivelyEditing === 'true') {
                                activeBlocks.add(input.dataset.blockId);
                            }
                        }
                    });
                    
                    // Preserve current block dimensions
                    document.querySelectorAll('.block-floating').forEach(blockEl => {
                        if (blockEl.dataset.blockId) {
                            blockDimensions[blockEl.dataset.blockId] = {
                                width: parseInt(blockEl.style.width) || blockEl.offsetWidth,
                                height: parseInt(blockEl.style.minHeight) || blockEl.offsetHeight,
                                x: parseInt(blockEl.style.left),
                                y: parseInt(blockEl.style.top)
                            };
                        }
                    });
                    
                    // Merge incoming data with local changes for active blocks
                    const mergedData = JSON.parse(JSON.stringify(@this.documentData));
                    if (window.app.currentDocument && window.app.currentDocument.blocks) {
                        mergedData.blocks.forEach(incomingBlock => {
                            if (activeBlocks.has(incomingBlock.id)) {
                                const localBlock = window.app.currentDocument.blocks.find(b => b.id === incomingBlock.id);
                                if (localBlock) {
                                    // Preserve local changes for actively edited blocks
                                    incomingBlock.content = localBlock.content || incomingBlock.content;
                                    incomingBlock.items = localBlock.items || incomingBlock.items;
                                    incomingBlock.width = localBlock.width || incomingBlock.width;
                                    incomingBlock.height = localBlock.height || incomingBlock.height;
                                }
                            }
                        });
                    }
                    
                    window.app.currentDocument = mergedData;
                    
                    // Smooth render with focus on new blocks
                    requestAnimationFrame(() => {
                        try {
                            window.app.renderBlocks();
                            // Ensure connections render after blocks
                            setTimeout(() => {
                                window.app.renderConnections();
                            }, 10);
                            window.app.renderGroups();
                        } catch (error) {
                            console.error('Render error:', error);
                        }
                        
                        // Restore input values and block dimensions after render
                        Object.keys(inputValues).forEach(key => {
                            const [blockId, property] = key.split('_');
                            const input = document.querySelector(`[data-block-id="${blockId}"] [data-property="${property}"]`);
                            if (input) {
                                const savedValue = inputValues[key];
                                if (savedValue && (input === document.activeElement || input.dataset.isActivelyEditing === 'true')) {
                                    // Always preserve active editor's content
                                    if (input.tagName === 'INPUT' || input.tagName === 'TEXTAREA') {
                                        input.value = savedValue;
                                    } else {
                                        input.textContent = savedValue;
                                    }
                                }
                            }
                        });
                        
                        // Restore block dimensions to prevent resize overrides
                        Object.keys(blockDimensions).forEach(blockId => {
                            const blockEl = document.querySelector(`[data-block-id="${blockId}"]`);
                            const savedDims = blockDimensions[blockId];
                            if (blockEl && savedDims) {
                                const currentWidth = parseInt(blockEl.style.width) || blockEl.offsetWidth;
                                const currentHeight = parseInt(blockEl.style.minHeight) || blockEl.offsetHeight;
                                
                                // Only restore if current dimensions are different (preserve user changes)
                                if (savedDims.width !== currentWidth || savedDims.height !== currentHeight) {
                                    blockEl.style.width = savedDims.width + 'px';
                                    blockEl.style.minHeight = savedDims.height + 'px';
                                    blockEl.style.left = savedDims.x + 'px';
                                    blockEl.style.top = savedDims.y + 'px';
                                    
                                    // Update block data to match DOM
                                    const block = window.app.getBlock(blockId);
                                    if (block) {
                                        block.width = savedDims.width;
                                        block.height = savedDims.height;
                                        block.x = savedDims.x;
                                        block.y = savedDims.y;
                                    }
                                }
                            }
                        });
                        
                        // Focus on newly added block if not actively using canvas
                        if (@this.lastBlockId && !window.isCanvasActive) {
                            setTimeout(() => {
                                window.app.scrollToBlock(@this.lastBlockId);
                            }, 100);
                        }
                    });
                }
            });
            
            Livewire.on('collaboratorActivity', (event) => {
                if (event && event.message && window.app && window.app.showStatus) {
                    // Only show meaningful activity messages, not generic ones
                    const meaningfulMessages = ['added', 'uploaded', 'deleted', 'moved', 'resized', 'connected', 'commented'];
                    if (event.message && meaningfulMessages.some(msg => event.message.includes(msg))) {
                        window.app.showStatus(event.message, 'info');
                    }
                }
            });
        });
        

        
        // Update Livewire when document changes
        window.updateLivewireDocument = function(data, lastBlockId = null, activityMessage = null) {
            if (data && @this) {
                @this.call('updateDocument', data, lastBlockId, activityMessage);
            }
        };
        
        window.broadcastDocumentUpdate = function(action, blockId = null) {
            if (window.app && window.app.currentDocument) {
                const userName = window.userName || 'Someone';
                let activityMessage = null;
                
                // Create specific activity messages
                if (action.includes('added')) {
                    const blockType = action.replace('added ', '').replace(' block', '');
                    activityMessage = `${userName} added a ${blockType} block`;
                } else if (action.includes('deleted')) {
                    activityMessage = `${userName} deleted blocks`;
                } else if (action.includes('resized')) {
                    activityMessage = `${userName} resized a block`;
                } else if (action.includes('moved')) {
                    activityMessage = `${userName} moved blocks`;
                } else if (action.includes('uploaded')) {
                    const mediaType = action.replace('uploaded ', '');
                    activityMessage = `${userName} uploaded ${mediaType}`;
                } else if (action.includes('updated text')) {
                    activityMessage = `${userName} is editing text`;
                } else if (action.includes('connection')) {
                    activityMessage = `${userName} ${action.includes('created') ? 'connected' : 'disconnected'} blocks`;
                }
                
                window.updateLivewireDocument(window.app.currentDocument, blockId, activityMessage);
            }
        };
        
        // Track typing, canvas activity, and resizing state
        window.isTyping = false;
        window.isCanvasActive = false;
        window.isResizing = false;
        let typingTimeout, canvasTimeout, resizeTimeout;
        
        document.addEventListener('input', (e) => {
            if (e.target.dataset && e.target.dataset.property) {
                window.isTyping = true;
                e.target.dataset.isActivelyEditing = 'true';
                clearTimeout(typingTimeout);
                typingTimeout = setTimeout(() => {
                    window.isTyping = false;
                    if (e.target) e.target.dataset.isActivelyEditing = 'false';
                }, 3000);
            }
        });
        
        document.addEventListener('focus', (e) => {
            if (e.target.dataset && e.target.dataset.property) {
                e.target.dataset.isActivelyEditing = 'true';
            }
        });
        
        document.addEventListener('blur', (e) => {
            if (e.target.dataset && e.target.dataset.property) {
                setTimeout(() => {
                    e.target.dataset.isActivelyEditing = 'false';
                }, 300);
            }
        });
        
        // Track canvas interactions
        ['mousedown', 'wheel', 'touchstart'].forEach(event => {
            document.getElementById('canvasContainer')?.addEventListener(event, () => {
                window.isCanvasActive = true;
                clearTimeout(canvasTimeout);
                canvasTimeout = setTimeout(() => {
                    window.isCanvasActive = false;
                }, 3000);
            });
        });
        
        // Track resize operations globally
        document.addEventListener('mousedown', (e) => {
            if (e.target.classList.contains('resize-handle')) {
                window.isResizing = true;
                clearTimeout(resizeTimeout);
            }
        });
        
        document.addEventListener('mouseup', () => {
            if (window.isResizing) {
                clearTimeout(resizeTimeout);
                resizeTimeout = setTimeout(() => {
                    window.isResizing = false;
                }, 1000);
            }
        });
    </script>
</div>