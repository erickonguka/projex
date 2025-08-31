// Blocks Component - Handles block-specific rendering and interactions
class Blocks {
    constructor(app) {
        this.app = app;
        this.renderers = new Map();
        this.init();
    }

    init() {
        this.registerBlockRenderers();
    }

    registerBlockRenderers() {
        // Text block renderer
        this.renderers.set(CONSTANTS.BLOCK_TYPES.TEXT, (block, index) => {
            const isDesignMode = this.app.currentMode === CONSTANTS.MODES.DESIGN;

            if (isDesignMode) {
                return `
                    <textarea class="w-full border-none focus:outline-none bg-transparent font-semibold text-lg resize-none overflow-hidden text-left" 
                              placeholder="Enter text..." 
                              rows="1"
                              style="min-height: 28px; word-wrap: break-word; white-space: pre-wrap; text-align: left;"
                              data-block-id="${block.id}" 
                              data-property="content"
                              oninput="this.style.height = 'auto'; this.style.height = this.scrollHeight + 'px';">${Utils.sanitizeHtml(block.content || '')}</textarea>
                `;
            } else {
                return `
                    <div class="w-full font-semibold text-lg text-gray-800 whitespace-pre-wrap break-words text-left">
                        ${Utils.sanitizeHtml(block.content || 'No text')}
                    </div>
                `;
            }
        });

        // Paragraph block renderer
        this.renderers.set(CONSTANTS.BLOCK_TYPES.PARAGRAPH, (block, index) => {
            const isDesignMode = this.app.currentMode === CONSTANTS.MODES.DESIGN;

            if (isDesignMode) {
                return `
                    <textarea class="w-full border-none resize-none focus:outline-none bg-transparent overflow-hidden text-left" 
                              placeholder="Enter paragraph..." 
                              rows="3" 
                              style="min-height: 60px; word-wrap: break-word; white-space: pre-wrap; text-align: left;"
                              data-block-id="${block.id}" 
                              data-property="content"
                              oninput="this.style.height = 'auto'; this.style.height = this.scrollHeight + 'px';">${Utils.sanitizeHtml(block.content || '')}</textarea>
                `;
            } else {
                return `
                    <div class="w-full text-gray-800 break-words text-left">
                        ${Utils.sanitizeHtml(block.content || 'No content')}
                    </div>
                `;
            }
        });

        // Heading block renderer
        this.renderers.set(CONSTANTS.BLOCK_TYPES.HEADING, (block, index) => {
            const isDesignMode = this.app.currentMode === CONSTANTS.MODES.DESIGN;
            const level = parseInt(block.level) || 1;
            const fontSize = {
                1: 'text-3xl',
                2: 'text-2xl',
                3: 'text-xl',
                4: 'text-lg',
                5: 'text-base',
                6: 'text-sm'
            }[level] || 'text-3xl';

            if (isDesignMode) {
                return `
                    <div class="flex items-center gap-2 mb-2">
                        <select class="text-xs border rounded px-2 py-1 pointer-events-auto z-50" 
                                data-block-id="${block.id}" 
                                data-property="level"
                                style="pointer-events: auto; position: relative; z-index: 1000;"
                                onclick="event.stopPropagation();"
                                onmousedown="event.stopPropagation();">
                            ${[1, 2, 3, 4, 5, 6].map(l =>
                    `<option value="${l}" ${l === level ? 'selected' : ''}>H${l}</option>`
                ).join('')}
                        </select>
                    </div>
                    <input type="text" 
                           class="w-full border-none focus:outline-none bg-transparent font-bold ${fontSize} text-left" 
                           placeholder="Enter heading..." 
                           value="${Utils.sanitizeHtml(block.content || '')}" 
                           data-block-id="${block.id}" 
                           data-property="content">
                `;
            } else {
                return `
                    <div class="w-full font-bold ${fontSize} text-gray-800 text-left">
                        ${Utils.sanitizeHtml(block.content || 'No heading')}
                    </div>
                `;
            }
        });

        // Table block renderer
        this.renderers.set(CONSTANTS.BLOCK_TYPES.TABLE, (block, index) => {
            const isDesignMode = this.app.currentMode === CONSTANTS.MODES.DESIGN;

            if (!block.data || !Array.isArray(block.data) || block.data.length === 0) {
                return '<div class="text-gray-500">No table data</div>';
            }

            if (isDesignMode) {
                return `
                    <div class="overflow-x-auto">
                        <table class="w-full border-collapse">
                            ${block.data.map((row, rowIndex) => `
                                <tr>
                                    ${row.map((cell, colIndex) => `
                                        <td class="border border-gray-300 p-2">
                                            <input type="text" 
                                                   value="${Utils.sanitizeHtml(cell)}" 
                                                   class="w-full border-none focus:outline-none bg-transparent"
                                                   data-block-id="${block.id}" 
                                                   data-row="${rowIndex}" 
                                                   data-col="${colIndex}">
                                        </td>
                                    `).join('')}
                                </tr>
                            `).join('')}
                        </table>
                    </div>
                    <div class="mt-2 flex gap-2 flex-wrap">
                        <button class="text-xs bg-blue-500 text-white px-2 py-1 rounded hover:bg-blue-600 pointer-events-auto" 
                                data-table-action="add-row"
                                style="pointer-events: auto; z-index: 1000;"
                                onclick="event.stopPropagation(); window.app.blocks.addTableRow('${block.id}');">
                            <i class="fas fa-plus mr-1"></i>Add Row
                        </button>
                        <button class="text-xs bg-green-500 text-white px-2 py-1 rounded hover:bg-green-600 pointer-events-auto" 
                                data-table-action="add-col"
                                style="pointer-events: auto; z-index: 1000;"
                                onclick="event.stopPropagation(); window.app.blocks.addTableCol('${block.id}');">
                            <i class="fas fa-plus mr-1"></i>Add Column
                        </button>
                        <button class="text-xs bg-red-500 text-white px-2 py-1 rounded hover:bg-red-600 pointer-events-auto" 
                                data-table-action="remove-row"
                                style="pointer-events: auto; z-index: 1000;"
                                onclick="event.stopPropagation(); window.app.blocks.removeTableRow('${block.id}');">
                            <i class="fas fa-minus mr-1"></i>Remove Row
                        </button>
                        <button class="text-xs bg-red-500 text-white px-2 py-1 rounded hover:bg-red-600 pointer-events-auto" 
                                data-table-action="remove-col"
                                style="pointer-events: auto; z-index: 1000;"
                                onclick="event.stopPropagation(); window.app.blocks.removeTableCol('${block.id}');">
                            <i class="fas fa-minus mr-1"></i>Remove Column
                        </button>
                    </div>
                `;
            } else {
                return `
                    <div class="overflow-x-auto">
                        <table class="w-full border-collapse">
                            ${block.data.map((row, rowIndex) => `
                                <tr>
                                    ${row.map((cell, colIndex) => `
                                        <td class="border border-gray-300 p-2 text-gray-800">
                                            ${Utils.sanitizeHtml(cell) || '&nbsp;'}
                                        </td>
                                    `).join('')}
                                </tr>
                            `).join('')}
                        </table>
                    </div>
                `;
            }
        });

        // List block renderer
        this.renderers.set(CONSTANTS.BLOCK_TYPES.LIST, (block, index) => {
            const isDesignMode = this.app.currentMode === CONSTANTS.MODES.DESIGN;

            if (!block.items || !Array.isArray(block.items) || block.items.length === 0) {
                block.items = [''];
            }
            const listType = block.listType || 'ul';

            if (isDesignMode) {
                return `
                    <div class="mb-2">
                        <select class="text-xs border rounded px-2 py-1 pointer-events-auto z-50" 
                                data-block-id="${block.id}" 
                                data-property="listType"
                                style="pointer-events: auto; position: relative; z-index: 1000;"
                                onclick="event.stopPropagation();"
                                onmousedown="event.stopPropagation();">
                            <option value="ul" ${listType === 'ul' ? 'selected' : ''}>Bullet List</option>
                            <option value="ol" ${listType === 'ol' ? 'selected' : ''}>Numbered List</option>
                            <option value="checklist" ${listType === 'checklist' ? 'selected' : ''}>Checklist</option>
                        </select>
                    </div>
                    <div class="space-y-2">
                        ${block.items.map((item, itemIndex) => {
                    if (listType === 'checklist') {
                        const isChecked = (typeof item === 'object' && item.checked) || false;
                        const text = typeof item === 'object' ? (item.text || '') : (item || '');
                        return `
                                    <div class="flex items-center gap-2">
                                        <input type="checkbox" 
                                               ${isChecked ? 'checked' : ''} 
                                               data-block-id="${block.id}" 
                                               data-item-index="${itemIndex}" 
                                               data-property="checked">
                                        <input type="text" 
                                               value="${Utils.sanitizeHtml(text)}" 
                                               class="flex-1 border-none focus:outline-none bg-transparent ${isChecked ? 'line-through text-gray-500' : ''}"
                                               data-block-id="${block.id}" 
                                               data-item-index="${itemIndex}" 
                                               data-property="text">
                                        ${block.items.length > 1 ? `
                                            <button class="text-red-500 hover:text-red-700 hover:bg-red-50 text-xs w-6 h-6 border border-red-300 rounded flex items-center justify-center cursor-pointer" 
                                                    style="pointer-events: auto; z-index: 1000;" 
                                                    onmousedown="event.stopPropagation(); event.preventDefault(); window.app.blocks.removeListItem('${block.id}', ${itemIndex}); return false;">
                                                <i class="fas fa-times pointer-events-none"></i>
                                            </button>
                                        ` : ''}
                                    </div>
                                `;
                    } else {
                        const text = typeof item === 'object' ? (item.text || item || '') : (item || '');
                        return `
                                    <div class="flex items-center gap-2">
                                        <span class="text-gray-400 w-4">${listType === 'ol' ? `${itemIndex + 1}.` : '•'}</span>
                                        <input type="text" 
                                               value="${Utils.sanitizeHtml(text)}" 
                                               class="flex-1 border-none focus:outline-none bg-transparent"
                                               data-block-id="${block.id}" 
                                               data-item-index="${itemIndex}">
                                        ${block.items.length > 1 ? `
                                            <button class="text-red-500 hover:text-red-700 hover:bg-red-50 text-xs w-6 h-6 border border-red-300 rounded flex items-center justify-center cursor-pointer" 
                                                    style="pointer-events: auto; z-index: 1000;" 
                                                    onmousedown="event.stopPropagation(); event.preventDefault(); window.app.blocks.removeListItem('${block.id}', ${itemIndex}); return false;">
                                                <i class="fas fa-times pointer-events-none"></i>
                                            </button>
                                        ` : ''}
                                    </div>
                                `;
                    }
                }).join('')}
                    </div>
                    <button class="mt-2 text-xs bg-blue-500 text-white px-2 py-1 rounded hover:bg-blue-600" 
                            onclick="window.app.blocks.addListItem('${block.id}')">
                        Add Item
                    </button>
                `;
            } else {
                return `
                    <div class="space-y-2">
                        ${block.items.map((item, itemIndex) => {
                    if (listType === 'checklist') {
                        const isChecked = (typeof item === 'object' && item.checked) || false;
                        const text = typeof item === 'object' ? (item.text || '') : (item || '');
                        return `
                                    <div class="flex items-center gap-2">
                                        <input type="checkbox" 
                                               ${isChecked ? 'checked' : ''} 
                                               disabled>
                                        <span class="flex-1 ${isChecked ? 'line-through text-gray-500' : 'text-gray-800'}">
                                            ${Utils.sanitizeHtml(text) || 'Empty item'}
                                        </span>
                                    </div>
                                `;
                    } else {
                        const text = typeof item === 'object' ? (item.text || item || '') : (item || '');
                        return `
                                    <div class="flex items-center gap-2">
                                        <span class="text-gray-400 w-4">${listType === 'ol' ? `${itemIndex + 1}.` : '•'}</span>
                                        <span class="flex-1 text-gray-800">
                                            ${Utils.sanitizeHtml(text) || 'Empty item'}
                                        </span>
                                    </div>
                                `;
                    }
                }).join('')}
                    </div>
                `;
            }
        });

        // Image block renderer
        this.renderers.set(CONSTANTS.BLOCK_TYPES.IMAGE, (block, index) => {
            const isDesignMode = this.app.currentMode === CONSTANTS.MODES.DESIGN;

            if (block.uploading) {
                return `
                    <div class="border-2 border-dashed border-blue-300 rounded-lg p-8 text-center bg-blue-50">
                        <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-500 mx-auto mb-3"></div>
                        <div class="text-blue-600">Uploading image...</div>
                    </div>
                `;
            } else if (block.src) {
                return `
                    <div class="relative">
                        <img src="${block.src}" 
                             class="w-full rounded" 
                             alt="${Utils.sanitizeHtml(block.alt || '')}"
                             style="max-height: 300px; object-fit: contain;">
                        ${isDesignMode ? `
                            <div class="absolute top-3 right-3 flex gap-1">
                                <button class="w-6 h-6 bg-blue-500 text-white rounded-full flex items-center justify-center text-xs hover:bg-blue-600" 
                                        style="pointer-events: auto; z-index: 1000;" 
                                        onmousedown="event.stopPropagation(); event.preventDefault(); window.app.blocks.changeImage('${block.id}'); return false;">
                                    <i class="fas fa-edit pointer-events-none"></i>
                                </button>
                                <button class="w-6 h-6 bg-red-500 text-white rounded-full flex items-center justify-center text-xs hover:bg-red-600" 
                                        style="pointer-events: auto; z-index: 1000;" 
                                        onmousedown="event.stopPropagation(); event.preventDefault(); window.app.blocks.removeImage('${block.id}'); return false;">
                                    <i class="fas fa-trash pointer-events-none"></i>
                                </button>
                            </div>
                        ` : ''}
                    </div>
                    ${isDesignMode ? `
                        <input type="text" 
                               placeholder="Alt text..." 
                               value="${Utils.sanitizeHtml(block.alt || '')}" 
                               class="w-full mt-2 text-xs border-none focus:outline-none bg-transparent text-gray-600"
                               data-block-id="${block.id}" 
                               data-property="alt">
                    ` : block.alt ? `
                        <div class="w-full mt-2 text-xs text-gray-600">${Utils.sanitizeHtml(block.alt)}</div>
                    ` : ''}
                `;
            } else {
                if (!isDesignMode) {
                    return `
                        <div class="border-2 border-gray-300 rounded-lg p-8 text-center bg-gray-50">
                            <i class="fas fa-image text-3xl text-gray-400 mb-3"></i>
                            <div class="text-gray-600">No image</div>
                        </div>
                    `;
                } else {
                    return `
                        <div class="border-2 border-dashed border-gray-300 rounded-lg p-8 text-center hover:border-gray-400 transition-colors">
                            <i class="fas fa-image text-3xl text-gray-400 mb-3"></i>
                            <div class="text-gray-600 mb-3">Click to add an image</div>
                            <input type="file" 
                                   accept="image/*" 
                                   class="hidden" 
                                   id="imageInput_${block.id}"
                                   onchange="window.app.blocks.handleImageUpload('${block.id}', event)">
                            <button class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600" 
                                    onclick="document.getElementById('imageInput_${block.id}').click()">
                                <i class="fas fa-upload mr-2"></i>Choose Image
                            </button>
                        </div>
                    `;
                }
            }
        });

        // Link block renderer
        this.renderers.set(CONSTANTS.BLOCK_TYPES.LINK, (block, index) => {
            const isDesignMode = this.app.currentMode === CONSTANTS.MODES.DESIGN;

            if (isDesignMode) {
                return `
                    <div class="space-y-3">
                        <input type="text" 
                               placeholder="Link title..." 
                               value="${Utils.sanitizeHtml(block.title || '')}" 
                               class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500" 
                               data-block-id="${block.id}" 
                               data-property="title">
                        <input type="url" 
                               placeholder="https://example.com" 
                               value="${Utils.sanitizeHtml(block.url || '')}" 
                               class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500" 
                               data-block-id="${block.id}" 
                               data-property="url">
                        ${block.url ? `
                            <a href="${block.url}" 
                               onclick="return window.app.blocks.confirmExternalLink('${block.url}')" 
                               target="_blank" 
                               class="inline-flex items-center gap-2 text-blue-500 hover:text-blue-700 hover:underline">
                                <i class="fas fa-external-link-alt text-xs"></i>
                                ${block.title || block.url}
                            </a>
                        ` : ''}
                    </div>
                `;
            } else {
                if (block.url) {
                    return `
                        <a href="${block.url}" 
                           onclick="return window.app.blocks.confirmExternalLink('${block.url}')" 
                           target="_blank" 
                           class="inline-flex items-center gap-2 text-blue-500 hover:text-blue-700 hover:underline">
                            <i class="fas fa-external-link-alt text-xs"></i>
                            ${block.title || block.url}
                        </a>
                    `;
                } else {
                    return `
                        <div class="text-gray-500">No link</div>
                    `;
                }
            }
        });

        // Code block renderer
        this.renderers.set(CONSTANTS.BLOCK_TYPES.CODE, (block, index) => {
            const isDesignMode = this.app.currentMode === CONSTANTS.MODES.DESIGN;

            if (isDesignMode) {
                return `
                    <div class="mb-2">
                        <select class="text-xs border rounded px-2 py-1" 
                                data-block-id="${block.id}" 
                                data-property="language">
                            <option value="javascript" ${block.language === 'javascript' ? 'selected' : ''}>JavaScript</option>
                            <option value="python" ${block.language === 'python' ? 'selected' : ''}>Python</option>
                            <option value="html" ${block.language === 'html' ? 'selected' : ''}>HTML</option>
                            <option value="css" ${block.language === 'css' ? 'selected' : ''}>CSS</option>
                            <option value="json" ${block.language === 'json' ? 'selected' : ''}>JSON</option>
                            <option value="markdown" ${block.language === 'markdown' ? 'selected' : ''}>Markdown</option>
                        </select>
                    </div>
                    <textarea class="w-full border border-gray-300 rounded p-3 font-mono text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 bg-gray-50" 
                              placeholder="Enter code..." 
                              rows="8" 
                              data-block-id="${block.id}" 
                              data-property="content">${Utils.sanitizeHtml(block.content || '')}</textarea>
                    <div class="mt-2 flex justify-between items-center">
                        <span class="text-xs text-gray-500">Language: ${block.language || 'javascript'}</span>
                        <button class="text-xs bg-gray-500 text-white px-2 py-1 rounded hover:bg-gray-600" 
                                onclick="blocks.copyCode('${block.id}')">
                            Copy Code
                        </button>
                    </div>
                `;
            } else {
                return `
                    <div class="border border-gray-300 rounded bg-gray-50">
                        <div class="px-3 py-2 border-b border-gray-300 bg-gray-100 text-xs text-gray-600 flex justify-between items-center">
                            <span>Language: ${block.language || 'javascript'}</span>
                            <button class="text-xs bg-gray-500 text-white px-2 py-1 rounded hover:bg-gray-600" 
                                    onclick="blocks.copyCode('${block.id}')">
                                Copy Code
                            </button>
                        </div>
                        <pre class="p-3 font-mono text-sm text-gray-800 whitespace-pre-wrap overflow-x-auto">${Utils.sanitizeHtml(block.content || 'No code')}</pre>
                    </div>
                `;
            }
        });

        // Audio block renderer
        this.renderers.set(CONSTANTS.BLOCK_TYPES.AUDIO, (block, index) => {
            const isDesignMode = this.app.currentMode === CONSTANTS.MODES.DESIGN;

            if (block.uploading) {
                return `
                    <div class="border-2 border-dashed border-green-300 rounded-lg p-8 text-center bg-green-50">
                        <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-green-500 mx-auto mb-3"></div>
                        <div class="text-green-600">Uploading audio...</div>
                    </div>
                `;
            } else if (block.src) {
                return `
                    <div class="space-y-3">
                        ${isDesignMode ? `
                            <input type="text" 
                                   placeholder="Audio title..." 
                                   value="${Utils.sanitizeHtml(block.title || '')}" 
                                   class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500" 
                                   data-block-id="${block.id}" 
                                   data-property="title">
                        ` : block.title ? `
                            <div class="font-medium text-gray-800">${Utils.sanitizeHtml(block.title)}</div>
                        ` : ''}
                        <audio controls class="w-full">
                            <source src="${block.src}" type="${block.mimeType || 'audio/mpeg'}">
                            Your browser does not support the audio element.
                        </audio>
                        <div class="flex justify-between items-center text-xs text-gray-500">
                            <span>${block.fileName || 'Audio file'} (${this.formatFileSize(block.fileSize)})</span>
                            <div class="flex gap-2">
                                <button class="w-6 h-6 bg-green-500 text-white rounded-full flex items-center justify-center text-xs hover:bg-green-600" 
                                        onclick="window.open('${block.src}', '_blank')">
                                    <i class="fas fa-download"></i>
                                </button>
                                ${isDesignMode ? `
                                    <button class="w-6 h-6 bg-blue-500 text-white rounded-full flex items-center justify-center text-xs hover:bg-blue-600" 
                                            style="pointer-events: auto; z-index: 1000;" 
                                            onmousedown="event.stopPropagation(); event.preventDefault(); window.app.blocks.changeAudio('${block.id}'); return false;">
                                        <i class="fas fa-edit pointer-events-none"></i>
                                    </button>
                                    <button class="w-6 h-6 bg-red-500 text-white rounded-full flex items-center justify-center text-xs hover:bg-red-600" 
                                            style="pointer-events: auto; z-index: 1000;" 
                                            onmousedown="event.stopPropagation(); event.preventDefault(); window.app.blocks.removeAudio('${block.id}'); return false;">
                                        <i class="fas fa-trash pointer-events-none"></i>
                                    </button>
                                ` : ''}
                            </div>
                        </div>
                    </div>
                `;
            } else {
                if (!isDesignMode) {
                    return `
                        <div class="border-2 border-gray-300 rounded-lg p-8 text-center bg-gray-50">
                            <i class="fas fa-music text-3xl text-gray-400 mb-3"></i>
                            <div class="text-gray-600">No audio file</div>
                        </div>
                    `;
                } else {
                    return `
                        <div class="border-2 border-dashed border-gray-300 rounded-lg p-8 text-center hover:border-gray-400 transition-colors">
                            <i class="fas fa-music text-3xl text-gray-400 mb-3"></i>
                            <div class="text-gray-600 mb-3">Click to add an audio file</div>
                            <input type="file" 
                                   accept="audio/*" 
                                   class="hidden" 
                                   id="audioInput_${block.id}"
                                   onchange="window.app.blocks.handleAudioUpload('${block.id}', event)">
                            <button class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600" 
                                    onclick="document.getElementById('audioInput_${block.id}').click()">
                                <i class="fas fa-upload mr-2"></i>Choose Audio
                            </button>
                        </div>
                    `;
                }
            }
        });

        // Video block renderer
        this.renderers.set(CONSTANTS.BLOCK_TYPES.VIDEO, (block, index) => {
            const isDesignMode = this.app.currentMode === CONSTANTS.MODES.DESIGN;

            if (block.src) {
                return `
                    <div class="space-y-3">
                        ${isDesignMode ? `
                            <input type="text" 
                                   placeholder="Video title..." 
                                   value="${Utils.sanitizeHtml(block.title || '')}" 
                                   class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500" 
                                   data-block-id="${block.id}" 
                                   data-property="title">
                        ` : block.title ? `
                            <div class="font-medium text-gray-800">${Utils.sanitizeHtml(block.title)}</div>
                        ` : ''}
                        <video controls class="w-full rounded" style="max-height: 300px;">
                            <source src="${block.src}" type="${block.mimeType || 'video/mp4'}">
                            Your browser does not support the video element.
                        </video>
                        <div class="flex justify-between items-center text-xs text-gray-500">
                            <span>${block.fileName || 'Video file'} (${this.formatFileSize(block.fileSize)})</span>
                            <div class="flex gap-2">
                                <button class="w-6 h-6 bg-green-500 text-white rounded-full flex items-center justify-center text-xs hover:bg-green-600" 
                                        onclick="window.open('${block.src}', '_blank')">
                                    <i class="fas fa-download"></i>
                                </button>
                                ${isDesignMode ? `
                                    <button class="w-6 h-6 bg-blue-500 text-white rounded-full flex items-center justify-center text-xs hover:bg-blue-600" 
                                            style="pointer-events: auto; z-index: 1000;" 
                                            onmousedown="event.stopPropagation(); event.preventDefault(); window.app.blocks.changeVideo('${block.id}'); return false;">
                                        <i class="fas fa-edit pointer-events-none"></i>
                                    </button>
                                    <button class="w-6 h-6 bg-red-500 text-white rounded-full flex items-center justify-center text-xs hover:bg-red-600" 
                                            style="pointer-events: auto; z-index: 1000;" 
                                            onmousedown="event.stopPropagation(); event.preventDefault(); window.app.blocks.removeVideo('${block.id}'); return false;">
                                        <i class="fas fa-trash pointer-events-none"></i>
                                    </button>
                                ` : ''}
                            </div>
                        </div>
                    </div>
                `;
            } else if (block.url) {
                return `
                    <div class="space-y-3">
                        ${isDesignMode ? `
                            <input type="text" 
                                   placeholder="Video title..." 
                                   value="${Utils.sanitizeHtml(block.title || '')}" 
                                   class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500" 
                                   data-block-id="${block.id}" 
                                   data-property="title">
                            <input type="url" 
                                   placeholder="YouTube/Vimeo URL..." 
                                   value="${Utils.sanitizeHtml(block.url || '')}" 
                                   class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500" 
                                   data-block-id="${block.id}" 
                                   data-property="url">
                        ` : block.title ? `
                            <div class="font-medium text-gray-800">${Utils.sanitizeHtml(block.title)}</div>
                        ` : ''}
                        <div class="aspect-video bg-gray-100 rounded flex items-center justify-center">
                            ${this.getVideoEmbed(block.url)}
                        </div>
                    </div>
                `;
            } else {
                if (!isDesignMode) {
                    return `
                        <div class="border-2 border-gray-300 rounded-lg p-8 text-center bg-gray-50">
                            <i class="fas fa-video text-3xl text-gray-400 mb-3"></i>
                            <div class="text-gray-600">No video file</div>
                        </div>
                    `;
                } else {
                    return `
                        <div class="border-2 border-dashed border-gray-300 rounded-lg p-8 text-center hover:border-gray-400 transition-colors">
                            <i class="fas fa-video text-3xl text-gray-400 mb-3"></i>
                            <div class="text-gray-600 mb-3">Add video file or URL</div>
                            <div class="space-y-2">
                                <input type="file" 
                                       accept="video/*" 
                                       class="hidden" 
                                       id="videoInput_${block.id}"
                                       onchange="window.app.blocks.handleVideoUpload('${block.id}', event)">
                                <button class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600 mr-2" 
                                        onclick="document.getElementById('videoInput_${block.id}').click()">
                                    <i class="fas fa-upload mr-2"></i>Upload Video
                                </button>
                                <button class="bg-green-500 text-white px-4 py-2 rounded hover:bg-green-600" 
                                        onclick="window.app.showInputModal('Add Video URL', 'Enter video URL (YouTube, Vimeo, etc.):', '', (url) => { const block = window.app.getBlock('${block.id}'); if (block) { block.url = url; block.title = block.title || 'Video'; window.app.renderBlocks(); window.app.saveDocument(); window.app.showStatus('Video URL added', 'success'); } })">
                                    <i class="fas fa-link mr-2"></i>Add URL
                                </button>
                            </div>
                        </div>
                    `;
                }
            }
        });

        // Document block renderer
        this.renderers.set('document', (block, index) => {
            const isDesignMode = this.app.currentMode === CONSTANTS.MODES.DESIGN;

            if (block.uploading) {
                return `
                    <div class="border-2 border-dashed border-purple-300 rounded-lg p-8 text-center bg-purple-50">
                        <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-purple-500 mx-auto mb-3"></div>
                        <div class="text-purple-600">Uploading document...</div>
                    </div>
                `;
            } else if (block.src) {
                return `
                    <div class="space-y-3">
                        ${isDesignMode ? `
                            <input type="text" 
                                   placeholder="Document title..." 
                                   value="${Utils.sanitizeHtml(block.title || '')}" 
                                   class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500" 
                                   data-block-id="${block.id}" 
                                   data-property="title">
                        ` : block.title ? `
                            <div class="font-medium text-gray-800">${Utils.sanitizeHtml(block.title)}</div>
                        ` : ''}
                        <div class="border rounded-lg p-4 bg-gray-50">
                            <div class="flex items-center gap-3">
                                <i class="fas fa-file-${this.getFileIcon(block.fileType)} text-2xl text-gray-600"></i>
                                <div class="flex-1">
                                    <div class="font-medium">${block.title || 'Document'}</div>
                                    <div class="text-sm text-gray-500">${this.formatFileSize(block.fileSize)} • ${block.fileType}</div>
                                </div>
                            </div>
                            <div class="flex gap-2 mt-3 flex-wrap">
                                <button class="w-6 h-6 bg-purple-500 text-white rounded-full flex items-center justify-center text-xs hover:bg-purple-600" 
                                        onclick="window.open('${block.src}', '_blank')">
                                    <i class="fas fa-external-link-alt"></i>
                                </button>
                                <button class="w-6 h-6 bg-green-500 text-white rounded-full flex items-center justify-center text-xs hover:bg-green-600" 
                                        onclick="window.open('${block.src}', '_blank')">
                                    <i class="fas fa-download"></i>
                                </button>
                                ${isDesignMode ? `
                                    <button class="w-6 h-6 bg-blue-500 text-white rounded-full flex items-center justify-center text-xs hover:bg-blue-600" 
                                            style="pointer-events: auto; z-index: 1000;" 
                                            onmousedown="event.stopPropagation(); event.preventDefault(); window.app.blocks.changeDocument('${block.id}'); return false;">
                                        <i class="fas fa-edit pointer-events-none"></i>
                                    </button>
                                    <button class="w-6 h-6 bg-red-500 text-white rounded-full flex items-center justify-center text-xs hover:bg-red-600" 
                                            style="pointer-events: auto; z-index: 1000;" 
                                            onmousedown="event.stopPropagation(); event.preventDefault(); window.app.blocks.removeDocument('${block.id}'); return false;">
                                        <i class="fas fa-trash pointer-events-none"></i>
                                    </button>
                                ` : ''}
                            </div>
                        </div>
                    </div>
                `;
            } else {
                if (!isDesignMode) {
                    return `
                        <div class="border-2 border-gray-300 rounded-lg p-8 text-center bg-gray-50">
                            <i class="fas fa-file-alt text-3xl text-gray-400 mb-3"></i>
                            <div class="text-gray-600">No document</div>
                        </div>
                    `;
                } else {
                    return `
                        <div class="border-2 border-dashed border-gray-300 rounded-lg p-8 text-center hover:border-gray-400 transition-colors">
                            <i class="fas fa-file-alt text-3xl text-gray-400 mb-3"></i>
                            <div class="text-gray-600 mb-3">Upload a document</div>
                            <input type="file" 
                                   accept=".pdf,.doc,.docx,.txt,.rtf" 
                                   class="hidden" 
                                   id="docInput_${block.id}"
                                   onchange="window.app.blocks.handleDocumentUpload('${block.id}', event)">
                            <button class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600" 
                                    onclick="document.getElementById('docInput_${block.id}').click()">
                                <i class="fas fa-upload mr-2"></i>Choose Document
                            </button>
                        </div>
                    `;
                }
            }
        });

        // Recording block renderer
        this.renderers.set('recording', (block, index) => {
            const isDesignMode = this.app.currentMode === CONSTANTS.MODES.DESIGN;
            const recordingType = block.recordingType || 'audio';

            if (block.src) {
                return `
                    <div class="space-y-3">
                        ${isDesignMode ? `
                            <input type="text" 
                                   placeholder="Recording title..." 
                                   value="${Utils.sanitizeHtml(block.title || '')}" 
                                   class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500" 
                                   data-block-id="${block.id}" 
                                   data-property="title">
                        ` : block.title ? `
                            <div class="font-medium text-gray-800">${Utils.sanitizeHtml(block.title)}</div>
                        ` : ''}
                        ${recordingType === 'video' ? `
                            <video controls class="w-full rounded" style="max-height: 300px;">
                                <source src="${block.src}" type="video/webm">
                                Your browser does not support video recording playback.
                            </video>
                        ` : `
                            <audio controls class="w-full">
                                <source src="${block.src}" type="audio/webm">
                                Your browser does not support audio recording playback.
                            </audio>
                        `}
                        ${isDesignMode ? `
                            <div class="flex justify-between items-center text-xs text-gray-500">
                                <span>Recorded ${recordingType}</span>
                                <button class="text-red-500 hover:text-red-700 px-2 py-1 flex items-center gap-1" 
                                        style="pointer-events: auto; z-index: 1000;" 
                                        onmousedown="event.stopPropagation(); event.preventDefault(); window.app.blocks.removeRecording('${block.id}'); return false;">
                                    <i class="fas fa-trash pointer-events-none"></i> Remove
                                </button>
                            </div>
                        ` : `
                            <div class="text-xs text-gray-500">Recorded ${recordingType}</div>
                        `}
                    </div>
                `;
            } else {
                if (!isDesignMode) {
                    return `
                        <div class="border-2 border-gray-300 rounded-lg p-8 text-center bg-gray-50">
                            <i class="fas fa-${recordingType === 'video' ? 'video' : 'microphone'} text-3xl text-gray-400 mb-3"></i>
                            <div class="text-gray-600">No recording</div>
                        </div>
                    `;
                } else {
                    return `
                        <div class="border-2 border-dashed border-gray-300 rounded-lg p-8 text-center hover:border-gray-400 transition-colors">
                            <i class="fas fa-${recordingType === 'video' ? 'video' : 'microphone'} text-3xl text-gray-400 mb-3"></i>
                            <div class="text-gray-600 mb-3">Record ${recordingType}</div>
                            <div class="space-y-2">
                                <div class="flex justify-center gap-2 mb-3">
                                    <button class="px-3 py-1 text-xs rounded ${recordingType === 'audio' ? 'bg-blue-500 text-white' : 'bg-gray-200'}" 
                                            data-record-action="toggle-type" 
                                            onclick="window.app.getBlock('${block.id}').recordingType = 'audio'; window.app.renderBlocks();">
                                        Audio
                                    </button>
                                    <button class="px-3 py-1 text-xs rounded ${recordingType === 'video' ? 'bg-blue-500 text-white' : 'bg-gray-200'}" 
                                            data-record-action="toggle-type" 
                                            onclick="window.app.getBlock('${block.id}').recordingType = 'video'; window.app.renderBlocks();">
                                        Video
                                    </button>
                                </div>
                                ${block.isRecording ? `
                                    <button class="bg-red-500 text-white px-4 py-2 rounded hover:bg-red-600" 
                                            data-record-action="stop">
                                        <i class="fas fa-stop mr-2"></i>Stop Recording
                                    </button>
                                    <div class="text-sm text-red-600 animate-pulse">Recording in progress...</div>
                                ` : `
                                    <button class="bg-green-500 text-white px-4 py-2 rounded hover:bg-green-600" 
                                            data-record-action="start">
                                        <i class="fas fa-${recordingType === 'video' ? 'video' : 'microphone'} mr-2"></i>Start Recording
                                    </button>
                                `}
                            </div>
                        </div>
                    `;
                }
            }
        });

        // Default renderer for unknown types
        this.renderers.set('default', (block, index) => {
            return `
                <div class="text-center text-gray-500 py-8">
                    <i class="fas fa-question-circle text-2xl mb-2"></i>
                    <div>Unknown block type: ${block.type}</div>
                </div>
            `;
        });
    }

    renderBlock(block, index) {
        const renderer = this.renderers.get(block.type) || this.renderers.get('default');
        const isViewMode = this.app.currentMode === CONSTANTS.MODES.VIEW;
        const isCommentMode = this.app.currentMode === CONSTANTS.MODES.COMMENT;
        const isDesignMode = this.app.currentMode === CONSTANTS.MODES.DESIGN;

        // Get block type icon
        const typeIcons = {
            text: 'font',
            heading: 'heading',
            paragraph: 'paragraph',
            list: 'list',
            table: 'table',
            image: 'image',
            video: 'video',
            audio: 'music',
            link: 'link',
            code: 'code',
            document: 'file-alt',
            recording: 'microphone'
        };

        const blockIcon = typeIcons[block.type] || 'square';
        const blockTypeLabel = block.type.charAt(0).toUpperCase() + block.type.slice(1);

        let content = renderer(block, index);

        // Only apply restrictions in comment mode, not in view mode
        // View mode should show content as-is but without editing capabilities
        // Design mode should show full editing capabilities
        if (isCommentMode) {
            content = content
                // Remove all upload/choose buttons and file inputs
                .replace(/<button[^>]*(?:Choose|Upload|Add URL|Add Item|Remove|Change|Edit|Start Recording|Stop Recording)[^>]*>.*?<\/button>/gs, '')
                .replace(/<input[^>]*type="file"[^>]*>/gs, '')
                // Remove table action buttons
                .replace(/<button[^>]*data-table-action[^>]*>.*?<\/button>/gs, '')
                // Remove list management buttons
                .replace(/<button[^>]*(?:addListItem|removeListItem)[^>]*>.*?<\/button>/gs, '')
                // Remove property selectors
                .replace(/<select[^>]*data-property[^>]*>.*?<\/select>/gs, '')
                // Remove onclick handlers for media controls
                .replace(/onclick="[^"]*(?:click|addListItem|removeListItem|changeImage|changeAudio|changeVideo|changeDocument|handleImageUpload|handleAudioUpload|handleVideoUpload|handleDocumentUpload)[^"]*"/g, '')
                // Remove onchange handlers for file inputs
                .replace(/onchange="[^"]*(?:handleImageUpload|handleAudioUpload|handleVideoUpload|handleDocumentUpload)[^"]*"/g, '')
                // Remove placeholders and make inputs readonly
                .replace(/placeholder="[^"]*"/g, 'readonly')
                // Remove recording controls
                .replace(/<button[^>]*data-record-action[^>]*>.*?<\/button>/gs, '')
                // Remove media control divs
                .replace(/<div[^>]*space-y-2[^>]*>\s*<button[^>]*(?:Choose|Upload)[^>]*>.*?<\/div>/gs, '')
                // Clean up empty containers
                .replace(/<div[^>]*>\s*<\/div>/g, '');
        }

        return content;
    }

    // Table methods
    addTableRow(blockId) {
        const block = this.app.getBlock(blockId);
        if (block && block.data && Array.isArray(block.data)) {
            const colCount = block.data[0]?.length || 2;
            block.data.push(new Array(colCount).fill(''));
            this.app.renderBlocks();
            this.app.saveDocument();
            this.app.showSubtleNotification('Row added', 'success');
        }
    }

    addTableCol(blockId) {
        const block = this.app.getBlock(blockId);
        if (block && block.data && Array.isArray(block.data)) {
            block.data.forEach(row => {
                if (Array.isArray(row)) {
                    row.push('');
                }
            });
            this.app.renderBlocks();
            this.app.saveDocument();
            this.app.showSubtleNotification('Column added', 'success');
        }
    }

    removeTableRow(blockId) {
        const block = this.app.getBlock(blockId);
        if (!block || !block.data || !Array.isArray(block.data) || block.data.length <= 1) {
            this.app.showStatus('Cannot remove the last row', 'warning');
            return;
        }
        
        // Mark table as being edited to prevent sync conflicts
        const blockElement = document.querySelector(`[data-block-id="${blockId}"]`);
        if (blockElement) blockElement.dataset.isTableEditing = 'true';
        
        block.data.pop();
        this.app.renderBlocks();
        this.app.saveDocument();
        this.app.showSubtleNotification('Row removed');
        
        // Clear editing flag after save
        setTimeout(() => {
            if (blockElement) blockElement.dataset.isTableEditing = 'false';
        }, 1000);
    }

    removeTableCol(blockId) {
        const block = this.app.getBlock(blockId);
        if (!block || !block.data || !Array.isArray(block.data) || block.data.length === 0 || 
            !Array.isArray(block.data[0]) || block.data[0].length <= 1) {
            this.app.showStatus('Cannot remove the last column', 'warning');
            return;
        }
        
        // Mark table as being edited to prevent sync conflicts
        const blockElement = document.querySelector(`[data-block-id="${blockId}"]`);
        if (blockElement) blockElement.dataset.isTableEditing = 'true';
        
        block.data.forEach(row => {
            if (Array.isArray(row)) {
                row.pop();
            }
        });
        this.app.renderBlocks();
        this.app.saveDocument();
        this.app.showSubtleNotification('Column removed');
        
        // Clear editing flag after save
        setTimeout(() => {
            if (blockElement) blockElement.dataset.isTableEditing = 'false';
        }, 1000);
    }

    // List methods
    addListItem(blockId) {
        const block = this.app.getBlock(blockId);
        if (block) {
            if (!block.items || !Array.isArray(block.items)) block.items = [];

            const newItem = block.listType === 'checklist'
                ? { text: '', checked: false }
                : '';

            block.items.push(newItem);

            // Mark block as actively being edited
            const blockElement = document.querySelector(`[data-block-id="${blockId}"]`);
            if (blockElement) blockElement.dataset.isActivelyEditing = 'true';

            this.app.renderBlocks();

            // Immediate save for list changes
            this.app.saveDocument().then(() => {
                if (window.broadcastDocumentUpdate) {
                    window.broadcastDocumentUpdate('added list item', blockId);
                }
            });

            // Focus new item after render
            setTimeout(() => {
                const newInput = document.querySelector(`[data-block-id="${blockId}"] [data-item-index="${block.items.length - 1}"]`);
                if (newInput) {
                    newInput.focus();
                    newInput.dataset.isActivelyEditing = 'true';
                }
            }, 50);
        }
    }

    removeListItem(blockId, itemIndex) {
        const block = this.app.getBlock(blockId);
        if (block && block.items && Array.isArray(block.items) && itemIndex >= 0 && itemIndex < block.items.length && block.items.length > 1) {
            block.items.splice(itemIndex, 1);

            this.app.renderBlocks();

            // Immediate save for list changes
            this.app.saveDocument().then(() => {
                if (window.broadcastDocumentUpdate) {
                    window.broadcastDocumentUpdate('removed list item', blockId);
                }
            });
        }
    }

    // Image methods
    handleImageUpload(blockId, event) {
        const file = event.target.files[0];
        if (!file) return;

        const block = this.app.getBlock(blockId);
        if (!block) return;

        block.uploading = true;
        this.app.renderBlocks();
        this.app.showStatus('Uploading image...', 'info');

        const formData = new FormData();
        formData.append('file', file);
        formData.append('type', 'image');

        fetch('/media/upload', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: formData
        })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    block.src = data.url;
                    block.fileName = data.filename;
                    block.fileSize = data.size;
                    block.fileType = data.type;
                    block.alt = data.filename.replace(/\.[^/.]+$/, '');
                    block.uploading = false;

                    this.app.renderBlocks();

                    this.app.saveDocument().then(() => {
                        if (window.broadcastDocumentUpdate) {
                            window.broadcastDocumentUpdate('uploaded image', blockId);
                        }
                        this.app.showStatus(`Image uploaded: ${data.filename}`, 'success');
                    }).catch(() => {
                        this.app.showStatus('Failed to save image', 'error');
                    });
                } else {
                    throw new Error(data.message || 'Upload failed');
                }
            })
            .catch(error => {
                block.uploading = false;
                this.app.renderBlocks();
                this.app.showStatus('Failed to upload image: ' + error.message, 'error');
            });
    }

    changeImage(blockId) {
        const input = document.createElement('input');
        input.type = 'file';
        input.accept = 'image/*';
        input.onchange = (event) => this.handleImageUpload(blockId, event);
        input.click();
    }

    removeImage(blockId) {
        const block = this.app.getBlock(blockId);
        if (block) {
            this.app.showConfirmModal(
                'Remove Image',
                'Remove this image?',
                () => {
                    block.src = '';
                    block.alt = '';
                    this.app.renderBlocks();
                    this.app.saveDocument();
                    this.app.showSubtleNotification('Image removed');
                }
            );
        }
    }

    // Code methods
    copyCode(blockId) {
        const block = this.app.getBlock(blockId);
        if (block && block.content) {
            Utils.copyToClipboard(block.content).then(() => {
                this.app.showStatus('Code copied to clipboard');
            });
        }
    }

    // Audio methods
    handleAudioUpload(blockId, event) {
        const file = event.target.files[0];
        if (!file) return;

        const block = this.app.getBlock(blockId);
        if (!block) return;

        block.uploading = true;
        this.app.renderBlocks();
        this.app.showStatus('Uploading audio...', 'info');

        const formData = new FormData();
        formData.append('file', file);
        formData.append('type', 'audio');

        fetch('/media/upload', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: formData
        })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Clear any previous media data
                    delete block.url;
                    delete block.oldSrc;

                    block.src = data.url;
                    block.fileName = data.filename;
                    block.fileSize = data.size;
                    block.fileType = data.type;
                    block.mimeType = data.type;
                    block.title = block.title || data.filename.replace(/\.[^/.]+$/, '');
                    block.uploading = false;

                    this.app.renderBlocks();

                    this.app.saveDocument().then(() => {
                        if (window.broadcastDocumentUpdate) {
                            window.broadcastDocumentUpdate('uploaded audio', blockId);
                        }
                        this.app.showStatus(`Audio uploaded: ${data.filename}`, 'success');
                    }).catch(() => {
                        this.app.showStatus('Failed to save audio', 'error');
                    });
                } else {
                    throw new Error(data.message || 'Upload failed');
                }
            })
            .catch(error => {
                block.uploading = false;
                this.app.renderBlocks();
                this.app.showStatus('Failed to upload audio: ' + error.message, 'error');
            });
    }

    changeAudio(blockId) {
        const input = document.createElement('input');
        input.type = 'file';
        input.accept = 'audio/*';
        input.onchange = (event) => this.handleAudioUpload(blockId, event);
        input.click();
    }

    removeAudio(blockId) {
        const block = this.app.getBlock(blockId);
        if (block) {
            this.app.showConfirmModal(
                'Remove Audio',
                'Remove this audio file?',
                () => {
                    block.src = '';
                    block.fileName = '';
                    block.title = '';
                    this.app.renderBlocks();
                    this.app.saveDocument();
                    this.app.showSubtleNotification('Audio removed');
                }
            );
        }
    }

    // Video methods
    handleVideoUpload(blockId, event) {
        const file = event.target.files[0];
        if (!file) return;

        const block = this.app.getBlock(blockId);
        if (!block) return;

        block.uploading = true;
        this.app.renderBlocks();
        this.app.showStatus('Uploading video...', 'info');

        const formData = new FormData();
        formData.append('file', file);
        formData.append('type', 'video');

        fetch('/media/upload', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: formData
        })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Clear any previous media data
                    delete block.url;
                    delete block.oldSrc;

                    block.src = data.url;
                    block.fileName = data.filename;
                    block.fileSize = data.size;
                    block.fileType = data.type;
                    block.mimeType = data.type;
                    block.title = block.title || data.filename.replace(/\.[^/.]+$/, '');
                    block.uploading = false;

                    this.app.renderBlocks();

                    this.app.saveDocument().then(() => {
                        if (window.broadcastDocumentUpdate) {
                            window.broadcastDocumentUpdate('uploaded video', blockId);
                        }
                        this.app.showStatus(`Video uploaded: ${data.filename}`, 'success');
                    }).catch(() => {
                        this.app.showStatus('Failed to save video', 'error');
                    });
                } else {
                    throw new Error(data.message || 'Upload failed');
                }
            })
            .catch(error => {
                block.uploading = false;
                this.app.renderBlocks();
                this.app.showStatus('Failed to upload video: ' + error.message, 'error');
            });
    }

    addVideoUrl(blockId) {
        this.app.showInputModal(
            'Add Video URL',
            'Enter video URL (YouTube, Vimeo, etc.):',
            '',
            (url) => {
                const block = this.app.getBlock(blockId);
                if (block) {
                    block.url = url;
                    block.title = block.title || 'Video';
                    this.app.renderBlocks();
                    this.app.saveDocument();
                    this.app.showStatus('Video URL added', 'success');
                }
            }
        );
    }

    changeVideo(blockId) {
        const input = document.createElement('input');
        input.type = 'file';
        input.accept = 'video/*';
        input.onchange = (event) => this.handleVideoUpload(blockId, event);
        input.click();
    }

    removeVideo(blockId) {
        const block = this.app.getBlock(blockId);
        if (block) {
            this.app.showConfirmModal(
                'Remove Video',
                'Remove this video?',
                () => {
                    block.src = '';
                    block.url = '';
                    block.fileName = '';
                    block.title = '';
                    this.app.renderBlocks();
                    this.app.saveDocument();
                    this.app.showSubtleNotification('Video removed');
                }
            );
        }
    }

    getVideoEmbed(url) {
        if (!url) return '<div class="text-gray-500">No video URL</div>';

        // YouTube
        const youtubeMatch = url.match(/(?:youtube\.com\/watch\?v=|youtu\.be\/)([\w-]+)/);
        if (youtubeMatch) {
            return `<iframe width="100%" height="100%" src="https://www.youtube.com/embed/${youtubeMatch[1]}" frameborder="0" allowfullscreen></iframe>`;
        }

        // Vimeo
        const vimeoMatch = url.match(/vimeo\.com\/(\d+)/);
        if (vimeoMatch) {
            return `<iframe width="100%" height="100%" src="https://player.vimeo.com/video/${vimeoMatch[1]}" frameborder="0" allowfullscreen></iframe>`;
        }

        // Direct video URL
        if (url.match(/\.(mp4|webm|ogg)$/)) {
            return `<video controls width="100%" height="100%"><source src="${url}" type="video/mp4"></video>`;
        }

        return `<a href="${url}" target="_blank" class="text-blue-500 hover:underline">Open Video</a>`;
    }

    getFileIcon(fileType) {
        if (fileType?.includes('pdf')) return 'pdf';
        if (fileType?.includes('word') || fileType?.includes('doc')) return 'word';
        if (fileType?.includes('text')) return 'alt';
        return 'alt';
    }

    formatFileSize(bytes) {
        if (!bytes) return '0 B';
        const k = 1024;
        const sizes = ['B', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    }

    removeDocument(blockId) {
        const block = this.app.getBlock(blockId);
        if (block) {
            this.app.showConfirmModal(
                'Remove Document',
                'Remove this document?',
                () => {
                    block.src = '';
                    block.title = '';
                    this.app.renderBlocks();
                    this.app.saveDocument();
                    this.app.showSubtleNotification('Document removed');
                }
            );
        }
    }

    confirmExternalLink(url) {
        return confirm(`You are about to leave the whiteboard and visit:\n\n${url}\n\nDo you want to continue?`);
    }

    changeDocument(blockId) {
        const input = document.createElement('input');
        input.type = 'file';
        input.accept = '.pdf,.doc,.docx,.txt,.rtf';
        input.onchange = (event) => this.handleDocumentUpload(blockId, event);
        input.click();
    }

    handleDocumentUpload(blockId, event) {
        const file = event.target.files[0];
        if (!file) return;

        const block = this.app.getBlock(blockId);
        if (!block) return;

        block.uploading = true;
        this.app.renderBlocks();
        this.app.showStatus('Uploading document...', 'info');

        const formData = new FormData();
        formData.append('file', file);
        formData.append('type', 'document');

        fetch('/media/upload', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: formData
        })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Clear any previous media data
                    delete block.url;
                    delete block.oldSrc;

                    block.src = data.url;
                    block.title = data.filename;
                    block.fileName = data.filename;
                    block.fileSize = data.size;
                    block.fileType = data.type;
                    block.uploading = false;

                    this.app.renderBlocks();

                    this.app.saveDocument().then(() => {
                        if (window.broadcastDocumentUpdate) {
                            window.broadcastDocumentUpdate('uploaded document', blockId);
                        }
                        this.app.showStatus(`Document uploaded: ${data.filename}`, 'success');
                    }).catch(() => {
                        this.app.showStatus('Failed to save document', 'error');
                    });
                } else {
                    throw new Error(data.message || 'Upload failed');
                }
            })
            .catch(error => {
                block.uploading = false;
                this.app.renderBlocks();
                this.app.showStatus('Failed to upload document: ' + error.message, 'error');
            });
    }

    removeRecording(blockId) {
        const block = this.app.getBlock(blockId);
        if (block) {
            this.app.showConfirmModal(
                'Remove Recording',
                'Remove this recording?',
                () => {
                    block.src = '';
                    block.title = '';
                    this.app.renderBlocks();
                    this.app.saveDocument();
                    this.app.showSubtleNotification('Recording removed');
                }
            );
        }
    }
}

// Make blocks globally accessible for inline event handlers
let blocks;

// Add missing block types to constants if not already defined
if (typeof CONSTANTS !== 'undefined' && CONSTANTS.BLOCK_TYPES) {
    if (!CONSTANTS.BLOCK_TYPES.AUDIO) CONSTANTS.BLOCK_TYPES.AUDIO = 'audio';
    if (!CONSTANTS.BLOCK_TYPES.VIDEO) CONSTANTS.BLOCK_TYPES.VIDEO = 'video';
}