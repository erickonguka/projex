@extends('layouts.app')

@section('title', $document->title . ' - Projex')

@section('content')
<script>
    // Initialize all variables first
    window.currentUser = null;
    window.userName = 'Anonymous';
    window.isDocumentOwner = false;
    window.canEdit = false;
    window.canComment = false;
    
    @auth
    window.currentUser = {
        name: '{{ auth()->user()->name }}',
        id: {{ auth()->user()->id }}
    };
    window.userName = '{{ auth()->user()->name }}';
    window.isDocumentOwner = {{ auth()->user()->id === $document->user_id ? 'true' : 'false' }};
    window.canEdit = {{ $document->user_id === auth()->user()->id || $document->collaborators->contains(auth()->user()) ? 'true' : 'false' }};
    window.canComment = {{ $document->user_id === auth()->user()->id || $document->collaborators->contains(auth()->user()) ? 'true' : 'false' }};
    @endauth
    
    window.documentId = {{ $document->id }};
    window.isPublic = {{ $document->is_public ? 'true' : 'false' }};
    
    // Debug permissions
    console.log('Permission Debug:', {
        isDocumentOwner: window.isDocumentOwner,
        canEdit: window.canEdit,
        canComment: window.canComment,
        currentUser: window.currentUser
    });
</script>
<div id="app">
    <!-- Header with Mode Switcher -->
    <div class="fixed top-0 left-0 right-0 bg-white border-b border-gray-200 z-50 flex items-center justify-between px-4 py-2">
        <div class="flex items-center gap-4">
            <h1 class="text-xl font-bold text-gray-800">{{ $document->title }}</h1>
            <div class="mode-switcher">
                @auth
                    @if($document->user_id === auth()->user()->id || $document->collaborators->contains(auth()->user()))
                        <button class="mode-button active" data-mode="design">Design</button>
                    @endif
                @endauth
                <button class="mode-button {{ !auth()->check() || ($document->user_id !== auth()->user()->id && !$document->collaborators->contains(auth()->user())) ? 'active' : '' }}" data-mode="view">View</button>
                @auth
                    @if($document->user_id === auth()->user()->id || $document->collaborators->contains(auth()->user()))
                        <button class="mode-button" data-mode="comment">Comment</button>
                    @endif
                @endauth
            </div>
        </div>
        <div class="flex items-center gap-3">
            @auth
            <div class="collaboration-avatars flex -space-x-2">
                <div class="avatar w-8 h-8 bg-blue-500 text-white rounded-full flex items-center justify-center text-sm font-medium">
                    {{ substr(auth()->user()->name, 0, 1) }}
                </div>
                @foreach($document->collaborators as $collaborator)
                <div class="avatar w-8 h-8 bg-green-500 text-white rounded-full flex items-center justify-center text-sm font-medium" title="{{ $collaborator->name }}">
                    {{ substr($collaborator->name, 0, 1) }}
                </div>
                @endforeach
                @if($document->user_id === auth()->user()->id)
                <button class="avatar w-8 h-8 bg-gray-300 text-gray-600 rounded-full flex items-center justify-center text-sm hover:bg-gray-400 transition-colors" id="inviteCollaborator" title="Invite Collaborator">
                    <i class="fas fa-plus"></i>
                </button>
                @endif
            </div>
            <div class="text-sm text-gray-600">
                <i class="fas fa-user mr-1"></i>
                <span>{{ auth()->user()->name }}</span>
            </div>
            <form method="POST" action="{{ route('logout') }}" class="inline">
                @csrf
                <button type="submit" class="text-sm text-gray-600 hover:text-gray-800">
                    <i class="fas fa-sign-out-alt"></i>
                </button>
            </form>
            @else
            <div class="text-sm text-gray-600">
                <i class="fas fa-eye mr-1"></i>
                <span>Viewing as Guest</span>
            </div>
            <a href="{{ route('login') }}" class="text-sm text-blue-600 hover:text-blue-800">
                <i class="fas fa-sign-in-alt mr-1"></i>Login
            </a>
            @endauth
        </div>
    </div>

    <!-- Toolbars Container -->
    <div id="toolbars" class="fixed top-16 left-0 right-0 z-40">
        <div class="toolbar" id="designToolbar">
            <div class="flex items-center gap-2">
                <button class="tool-button active" data-tool="select">
                    <i class="fas fa-mouse-pointer"></i>
                    Select
                </button>
                <button class="tool-button" data-tool="text">
                    <i class="fas fa-font"></i>
                    Text
                </button>
                <button class="tool-button" data-tool="heading">
                    <i class="fas fa-heading"></i>
                    Heading
                </button>
                <button class="tool-button" data-tool="paragraph">
                    <i class="fas fa-paragraph"></i>
                    Paragraph
                </button>
                <button class="tool-button" data-tool="list">
                    <i class="fas fa-list"></i>
                    List
                </button>
                <button class="tool-button" data-tool="table">
                    <i class="fas fa-table"></i>
                    Table
                </button>
                <button class="tool-button" data-tool="image">
                    <i class="fas fa-image"></i>
                    Image
                </button>
                <button class="tool-button" data-tool="link">
                    <i class="fas fa-link"></i>
                    Link
                </button>
                <button class="tool-button" data-tool="code">
                    <i class="fas fa-code"></i>
                    Code
                </button>
            </div>
            <div class="flex items-center gap-2 ml-auto">
                <button class="tool-button" id="undoBtn">
                    <i class="fas fa-undo"></i>
                </button>
                <button class="tool-button" id="redoBtn">
                    <i class="fas fa-redo"></i>
                </button>
                <button class="tool-button" id="groupBtn" title="Group Selected (Ctrl+G)">
                    <i class="fas fa-object-group"></i>
                    Group
                </button>
                <button class="tool-button" id="saveBtn">
                    <i class="fas fa-save"></i>
                    Save
                </button>
            </div>
        </div>
    </div>

    <!-- Canvas Container -->
    <div id="canvasContainer" class="w-full h-full relative overflow-hidden" style="margin-top: 120px;">
        <div id="canvasBoard" class="canvas-board absolute" style="width: var(--canvas-width); height: var(--canvas-height);">
            <svg id="connectionSvg" class="absolute inset-0 pointer-events-none" style="width: 100%; height: 100%;">
                <defs>
                    <marker id="arrowhead" markerWidth="10" markerHeight="7" refX="9" refY="3.5" orient="auto">
                        <polygon points="0 0, 10 3.5, 0 7" fill="var(--primary-color)" />
                    </marker>
                </defs>
            </svg>
            <div id="groupsLayer" class="absolute inset-0 pointer-events-none"></div>
            <div id="canvasBlocks" class="absolute inset-0"></div>
            <div id="commentsLayer" class="absolute inset-0 pointer-events-none"></div>
        </div>
    </div>

    <!-- Sidebar Container -->
    <div id="sidebar" class="sidebar">
        <div class="p-4">
            <h3 class="font-semibold text-gray-800 mb-4">Documents</h3>
            <div class="space-y-2">
                @foreach($documents as $doc)
                <div class="p-3 border rounded-lg {{ $doc->id === $document->id ? 'bg-blue-50 border-blue-200' : 'hover:bg-gray-50' }}">
                    <a href="{{ route('documents.show', $doc) }}" class="block">
                        <div class="font-medium text-sm">{{ $doc->title }}</div>
                        <div class="text-xs text-gray-500">{{ $doc->updated_at->diffForHumans() }}</div>
                    </a>
                </div>
                @endforeach
                
                @if($collaboratedDocuments->count() > 0)
                <h4 class="font-medium text-gray-700 mt-6 mb-2">Shared with me</h4>
                @foreach($collaboratedDocuments as $doc)
                <div class="p-3 border rounded-lg {{ $doc->id === $document->id ? 'bg-blue-50 border-blue-200' : 'hover:bg-gray-50' }}">
                    <a href="{{ route('documents.show', $doc) }}" class="block">
                        <div class="font-medium text-sm">{{ $doc->title }}</div>
                        <div class="text-xs text-gray-500">by {{ $doc->owner->name }}</div>
                    </a>
                </div>
                @endforeach
                @endif
            </div>
            
            <button id="newDocumentBtn" class="w-full mt-4 px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600 transition-colors">
                <i class="fas fa-plus mr-2"></i>
                New Document
            </button>
        </div>
    </div>

    <!-- Zoom Controls -->
    <div class="zoom-controls">
        <button class="tool-button" id="zoomOut" title="Zoom Out">
            <i class="fas fa-minus"></i>
        </button>
        <span id="zoomLevel" class="px-3 py-2 text-sm font-medium text-gray-700">100%</span>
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

    <!-- Comments Sidebar -->
    <div id="commentsSidebar" class="sidebar" style="right: -300px;">
        <div class="p-4">
            <h3 class="font-semibold text-gray-800 mb-4">Comments</h3>
            <div id="commentsList" class="space-y-3 mb-4">
                <!-- Comments will be loaded here -->
            </div>
            <form id="addCommentForm" class="space-y-2">
                <textarea id="commentContent" class="w-full px-3 py-2 border border-gray-300 rounded-lg resize-none" rows="3" placeholder="Add a comment..."></textarea>
                <button type="submit" class="w-full px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600 transition-colors">
                    <i class="fas fa-comment mr-2"></i>
                    Add Comment
                </button>
            </form>
        </div>
    </div>

    <!-- Files Sidebar -->
    <div id="filesSidebar" class="sidebar" style="right: -300px;">
        <div class="p-4">
            <h3 class="font-semibold text-gray-800 mb-4">Files</h3>
            
            <!-- File Upload Section -->
            <div class="mb-6">
                <div class="space-y-2">
                    <label class="block">
                        <input type="file" id="imageUpload" accept="image/*" class="hidden">
                        <div class="cursor-pointer p-3 border-2 border-dashed border-gray-300 rounded-lg hover:border-blue-400 transition-colors text-center">
                            <i class="fas fa-image text-gray-400 mb-2"></i>
                            <div class="text-sm text-gray-600">Upload Image (max 3MB)</div>
                        </div>
                    </label>
                    
                    <label class="block">
                        <input type="file" id="videoUpload" accept="video/*" class="hidden">
                        <div class="cursor-pointer p-3 border-2 border-dashed border-gray-300 rounded-lg hover:border-blue-400 transition-colors text-center">
                            <i class="fas fa-video text-gray-400 mb-2"></i>
                            <div class="text-sm text-gray-600">Upload Video (max 100MB)</div>
                        </div>
                    </label>
                    
                    <label class="block">
                        <input type="file" id="pdfUpload" accept=".pdf" class="hidden">
                        <div class="cursor-pointer p-3 border-2 border-dashed border-gray-300 rounded-lg hover:border-blue-400 transition-colors text-center">
                            <i class="fas fa-file-pdf text-gray-400 mb-2"></i>
                            <div class="text-sm text-gray-600">Upload PDF (max 100MB)</div>
                        </div>
                    </label>
                </div>
            </div>
            
            <!-- Files List -->
            <div id="filesList" class="space-y-2">
                <!-- Files will be loaded here -->
            </div>
        </div>
    </div>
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

<!-- Modals -->
<div id="inviteModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden">
    <div class="flex items-center justify-center h-full">
        <div class="bg-white rounded-lg p-6 w-96">
            <h3 class="text-lg font-semibold mb-4">Invite Collaborator</h3>
            <form id="inviteForm" action="{{ route('documents.collaborators.add', $document) }}" method="POST">
                @csrf
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Email</label>
                    <input type="email" name="email" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Permission</label>
                    <select name="permission" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="view">View Only</option>
                        <option value="edit">Can Edit</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" id="cancelInvite" class="px-4 py-2 text-gray-600 hover:text-gray-800">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600">Send Invite</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Document data from Laravel
const documentData = @json($document->data);
const documentId = {{ $document->id }};
const canEdit = @json(auth()->user()->id === $document->owner_id || $document->collaborators->where('id', auth()->user()->id)->where('pivot.permission', '!=', 'view')->count() > 0);

// Application state
let currentMode = 'design';
let currentTool = 'select';
let selectedBlocks = new Set();
let clipboard = null;
let undoStack = [];
let redoStack = [];
let zoom = 1;
let panX = 0;
let panY = 0;
let isDragging = false;
let isResizing = false;
let dragStartX = 0;
let dragStartY = 0;
let dragElement = null;

// Initialize application
$(document).ready(function() {
    initializeCanvas();
    setupEventListeners();
    loadDocument();
    showStatus('Document loaded successfully');
});

function initializeCanvas() {
    const container = $('#canvasContainer');
    const board = $('#canvasBoard');
    
    // Make canvas draggable for panning
    container.on('mousedown', function(e) {
        if (e.target === this || e.target === board[0]) {
            isDragging = true;
            dragStartX = e.clientX - panX;
            dragStartY = e.clientY - panY;
            container.css('cursor', 'grabbing');
        }
    });
    
    $(document).on('mousemove', function(e) {
        if (isDragging) {
            panX = e.clientX - dragStartX;
            panY = e.clientY - dragStartY;
            updateCanvasTransform();
        }
    });
    
    $(document).on('mouseup', function() {
        if (isDragging) {
            isDragging = false;
            $('#canvasContainer').css('cursor', 'default');
        }
    });
}

function setupEventListeners() {
    // Mode switcher
    $('.mode-button').on('click', function() {
        const mode = $(this).data('mode');
        setMode(mode);
    });
    
    // Tool buttons
    $('.tool-button[data-tool]').on('click', function() {
        const tool = $(this).data('tool');
        setTool(tool);
    });
    
    // Context menu
    $('#canvasBoard').on('contextmenu', function(e) {
        e.preventDefault();
        if (currentMode === 'design') {
            showContextMenu(e.clientX, e.clientY);
        }
    });
    
    // Hide context menu on click
    $(document).on('click', function() {
        $('#contextMenu').hide();
    });
    
    // Context menu actions
    $('.context-menu-item').on('click', function() {
        const action = $(this).data('action');
        handleContextMenuAction(action);
    });
    
    // Zoom controls
    $('#zoomIn').on('click', () => setZoom(zoom * 1.2));
    $('#zoomOut').on('click', () => setZoom(zoom / 1.2));
    $('#fitToContent').on('click', fitToContent);
    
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
    
    // Save button
    $('#saveBtn').on('click', saveDocument);
    
    // Undo/Redo
    $('#undoBtn').on('click', undo);
    $('#redoBtn').on('click', redo);
    
    // Group button
    $('#groupBtn').on('click', function() {
        if (window.app && window.app.groupSelectedBlocks) {
            window.app.groupSelectedBlocks();
        }
    });
    
    // Invite modal
    $('#inviteCollaborator').on('click', function() {
        $('#inviteModal').removeClass('hidden');
    });
    
    $('#cancelInvite').on('click', function() {
        $('#inviteModal').addClass('hidden');
    });
    
    // New document
    $('#newDocumentBtn').on('click', function() {
        window.location.href = '{{ route("documents.create") }}';
    });
    
    // Keyboard shortcuts
    $(document).on('keydown', function(e) {
        if (e.ctrlKey || e.metaKey) {
            switch(e.key) {
                case 's':
                    e.preventDefault();
                    saveDocument();
                    break;
                case 'z':
                    e.preventDefault();
                    if (e.shiftKey) {
                        redo();
                    } else {
                        undo();
                    }
                    break;
                case 'a':
                    e.preventDefault();
                    selectAllBlocks();
                    break;
                case 'c':
                    e.preventDefault();
                    copySelectedBlocks();
                    break;
                case 'v':
                    e.preventDefault();
                    pasteBlocks();
                    break;
            }
        } else if (e.key === 'Delete') {
            deleteSelectedBlocks();
        }
    });
}

function loadDocument() {
    const blocks = documentData.blocks || [];
    renderBlocks(blocks);
}

function renderBlocks(blocks) {
    const container = $('#canvasBlocks');
    container.empty();
    
    blocks.forEach(block => {
        const blockElement = createBlockElement(block);
        container.append(blockElement);
    });
}

function createBlockElement(block) {
    const element = $(`
        <div class="block" data-id="${block.id}" style="left: ${block.x}px; top: ${block.y}px; width: ${block.width || 200}px; height: ${block.height || 100}px;">
            ${getBlockContent(block)}
            <div class="resize-handle se"></div>
        </div>
    `);
    
    // Make block draggable
    element.on('mousedown', function(e) {
        if (e.target.classList.contains('resize-handle')) {
            startResize(e, element);
        } else {
            startDrag(e, element);
        }
    });
    
    // Block selection
    element.on('click', function(e) {
        e.stopPropagation();
        selectBlock(block.id, !e.ctrlKey);
    });
    
    return element;
}

function getBlockContent(block) {
    switch(block.type) {
        case 'text':
            return `<input type="text" class="block-content" value="${block.content || ''}" placeholder="Enter text...">`;
        case 'heading':
            return `<input type="text" class="block-content text-xl font-bold" value="${block.content || ''}" placeholder="Enter heading...">`;
        case 'paragraph':
            return `<textarea class="block-content" placeholder="Enter paragraph...">${block.content || ''}</textarea>`;
        case 'list':
            return `<textarea class="block-content" placeholder="• Item 1\n• Item 2\n• Item 3">${block.content || ''}</textarea>`;
        case 'table':
            return createTableContent(block);
        case 'image':
            return `<div class="block-content flex items-center justify-center bg-gray-100">
                        <i class="fas fa-image text-gray-400 text-2xl"></i>
                        <span class="ml-2 text-gray-500">Image</span>
                    </div>`;
        case 'link':
            return `<div class="block-content">
                        <input type="url" class="w-full mb-2 p-1 border rounded" placeholder="URL" value="${block.url || ''}">
                        <input type="text" class="w-full p-1 border rounded" placeholder="Link text" value="${block.content || ''}">
                    </div>`;
        case 'code':
            return `<textarea class="block-content font-mono text-sm bg-gray-100" placeholder="Enter code...">${block.content || ''}</textarea>`;
        default:
            return `<input type="text" class="block-content" value="${block.content || ''}" placeholder="Enter content...">`;
    }
}

function createTableContent(block) {
    const rows = block.rows || 3;
    const cols = block.cols || 3;
    let html = '<table class="w-full h-full border-collapse">';
    
    for (let i = 0; i < rows; i++) {
        html += '<tr>';
        for (let j = 0; j < cols; j++) {
            html += `<td class="border border-gray-300 p-1">
                        <input type="text" class="w-full border-none outline-none" placeholder="Cell ${i+1},${j+1}">
                     </td>`;
        }
        html += '</tr>';
    }
    html += '</table>';
    return html;
}

function setMode(mode) {
    currentMode = mode;
    $('.mode-button').removeClass('active');
    $(`.mode-button[data-mode="${mode}"]`).addClass('active');
    
    // Update toolbar visibility
    if (mode === 'design') {
        $('#designToolbar').show();
    } else {
        $('#designToolbar').hide();
    }
    
    showStatus(`Mode: ${mode.charAt(0).toUpperCase() + mode.slice(1)}`);
}

function setTool(tool) {
    currentTool = tool;
    $('.tool-button[data-tool]').removeClass('active');
    $(`.tool-button[data-tool="${tool}"]`).addClass('active');
    
    showStatus(`Tool: ${tool.charAt(0).toUpperCase() + tool.slice(1)}`);
}

function showContextMenu(x, y) {
    const menu = $('#contextMenu');
    menu.css({
        left: x + 'px',
        top: y + 'px',
        display: 'block'
    });
}

function handleContextMenuAction(action) {
    const rect = $('#canvasBoard')[0].getBoundingClientRect();
    const x = (event.clientX - rect.left - panX) / zoom;
    const y = (event.clientY - rect.top - panY) / zoom;
    
    const type = action.replace('add-', '');
    addBlock(type, x, y);
    $('#contextMenu').hide();
}

function addBlock(type, x, y) {
    const block = {
        id: 'block-' + Date.now(),
        type: type,
        x: x,
        y: y,
        width: 200,
        height: type === 'paragraph' || type === 'list' || type === 'code' ? 150 : 100,
        content: ''
    };
    
    if (type === 'table') {
        block.rows = 3;
        block.cols = 3;
        block.width = 300;
        block.height = 200;
    }
    
    // Add to document data
    if (!documentData.blocks) documentData.blocks = [];
    documentData.blocks.push(block);
    
    // Render the new block
    const blockElement = createBlockElement(block);
    $('#canvasBlocks').append(blockElement);
    
    // Select the new block
    selectBlock(block.id, true);
    
    showStatus(`Added ${type} block`);
    pushToUndoStack();
}

function selectBlock(blockId, clearOthers = true) {
    if (clearOthers) {
        selectedBlocks.clear();
        $('.block').removeClass('selected');
    }
    
    selectedBlocks.add(blockId);
    $(`.block[data-id="${blockId}"]`).addClass('selected');
}

function selectAllBlocks() {
    selectedBlocks.clear();
    $('.block').removeClass('selected');
    
    documentData.blocks?.forEach(block => {
        selectedBlocks.add(block.id);
        $(`.block[data-id="${block.id}"]`).addClass('selected');
    });
    
    showStatus(`Selected ${selectedBlocks.size} blocks`);
}

function deleteSelectedBlocks() {
    if (selectedBlocks.size === 0) return;
    
    selectedBlocks.forEach(blockId => {
        // Remove from DOM
        $(`.block[data-id="${blockId}"]`).remove();
        
        // Remove from data
        if (documentData.blocks) {
            documentData.blocks = documentData.blocks.filter(block => block.id !== blockId);
        }
    });
    
    const count = selectedBlocks.size;
    selectedBlocks.clear();
    
    showStatus(`Deleted ${count} block(s)`);
    pushToUndoStack();
}

function copySelectedBlocks() {
    if (selectedBlocks.size === 0) return;
    
    clipboard = [];
    selectedBlocks.forEach(blockId => {
        const block = documentData.blocks?.find(b => b.id === blockId);
        if (block) {
            clipboard.push({...block});
        }
    });
    
    showStatus(`Copied ${clipboard.length} block(s)`);
}

function pasteBlocks() {
    if (!clipboard || clipboard.length === 0) return;
    
    clipboard.forEach((block, index) => {
        const newBlock = {
            ...block,
            id: 'block-' + Date.now() + '-' + index,
            x: block.x + 20,
            y: block.y + 20
        };
        
        if (!documentData.blocks) documentData.blocks = [];
        documentData.blocks.push(newBlock);
        
        const blockElement = createBlockElement(newBlock);
        $('#canvasBlocks').append(blockElement);
    });
    
    showStatus(`Pasted ${clipboard.length} block(s)`);
    pushToUndoStack();
}

function startDrag(e, element) {
    if (!canEdit) return;
    
    dragElement = element;
    const offset = element.offset();
    dragStartX = e.clientX - offset.left;
    dragStartY = e.clientY - offset.top;
    
    $(document).on('mousemove.drag', function(e) {
        if (dragElement) {
            const x = (e.clientX - dragStartX - panX) / zoom;
            const y = (e.clientY - dragStartY - panY) / zoom;
            
            dragElement.css({
                left: x + 'px',
                top: y + 'px'
            });
            
            // Update data
            const blockId = dragElement.data('id');
            const block = documentData.blocks?.find(b => b.id === blockId);
            if (block) {
                block.x = x;
                block.y = y;
            }
        }
    });
    
    $(document).on('mouseup.drag', function() {
        $(document).off('.drag');
        dragElement = null;
    });
}

function startResize(e, element) {
    if (!canEdit) return;
    
    e.stopPropagation();
    isResizing = true;
    
    const startWidth = element.width();
    const startHeight = element.height();
    const startX = e.clientX;
    const startY = e.clientY;
    
    $(document).on('mousemove.resize', function(e) {
        const deltaX = e.clientX - startX;
        const deltaY = e.clientY - startY;
        
        const newWidth = Math.max(100, startWidth + deltaX);
        const newHeight = Math.max(50, startHeight + deltaY);
        
        element.css({
            width: newWidth + 'px',
            height: newHeight + 'px'
        });
        
        // Update data
        const blockId = element.data('id');
        const block = documentData.blocks?.find(b => b.id === blockId);
        if (block) {
            block.width = newWidth;
            block.height = newHeight;
        }
    });
    
    $(document).on('mouseup.resize', function() {
        $(document).off('.resize');
        isResizing = false;
    });
}

function setZoom(newZoom) {
    zoom = Math.max(0.1, Math.min(3, newZoom));
    updateCanvasTransform();
    $('#zoomLevel').text(Math.round(zoom * 100) + '%');
}

function updateCanvasTransform() {
    $('#canvasBoard').css('transform', `translate(${panX}px, ${panY}px) scale(${zoom})`);
}

function fitToContent() {
    // Implementation for fitting canvas to content
    setZoom(1);
    panX = 0;
    panY = 0;
    updateCanvasTransform();
}

function saveDocument() {
    if (!canEdit) {
        showStatus('You do not have permission to edit this document', 'error');
        return;
    }
    
    // Collect current block data from DOM
    $('.block').each(function() {
        const element = $(this);
        const blockId = element.data('id');
        const block = documentData.blocks?.find(b => b.id === blockId);
        
        if (block) {
            // Update content from inputs
            const content = element.find('.block-content').val() || element.find('.block-content').text();
            if (content !== undefined) {
                block.content = content;
            }
        }
    });
    
    $.ajax({
        url: `/documents/${documentId}/update`,
        method: 'POST',
        data: {
            data: documentData,
            _token: $('meta[name="csrf-token"]').attr('content')
        },
        success: function() {
            showStatus('Document saved successfully', 'success');
        },
        error: function() {
            showStatus('Failed to save document', 'error');
        }
    });
}

function pushToUndoStack() {
    undoStack.push(JSON.parse(JSON.stringify(documentData)));
    redoStack = [];
    
    if (undoStack.length > 50) {
        undoStack.shift();
    }
}

function undo() {
    if (undoStack.length === 0) return;
    
    redoStack.push(JSON.parse(JSON.stringify(documentData)));
    const previousState = undoStack.pop();
    
    documentData.blocks = previousState.blocks;
    renderBlocks(documentData.blocks || []);
    
    showStatus('Undo');
}

function redo() {
    if (redoStack.length === 0) return;
    
    undoStack.push(JSON.parse(JSON.stringify(documentData)));
    const nextState = redoStack.pop();
    
    documentData.blocks = nextState.blocks;
    renderBlocks(documentData.blocks || []);
    
    showStatus('Redo');
}

function createNewDocument(title) {
    const form = $('<form>', {
        method: 'POST',
        action: '{{ route("documents.store") }}'
    });
    
    form.append($('<input>', {
        type: 'hidden',
        name: '_token',
        value: $('meta[name="csrf-token"]').attr('content')
    }));
    
    form.append($('<input>', {
        type: 'hidden',
        name: 'title',
        value: title
    }));
    
    $('body').append(form);
    form.submit();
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

// Comments functionality
function loadComments() {
    $.get(`/documents/${documentId}/comments`)
        .done(function(comments) {
            renderComments(comments);
        })
        .fail(function() {
            showStatus('Failed to load comments', 'error');
        });
}

function renderComments(comments) {
    const container = $('#commentsList');
    container.empty();
    
    if (comments.length === 0) {
        container.html('<p class="text-gray-500 text-sm">No comments yet</p>');
        return;
    }
    
    comments.forEach(comment => {
        const commentHtml = `
            <div class="comment p-3 bg-gray-50 rounded-lg" data-id="${comment.id}">
                <div class="flex items-start justify-between mb-2">
                    <div class="font-medium text-sm">${comment.user.name}</div>
                    <div class="text-xs text-gray-500">${new Date(comment.created_at).toLocaleDateString()}</div>
                </div>
                <div class="text-sm text-gray-700">${comment.content}</div>
                ${comment.user.id === {{ auth()->user()->id }} ? `
                    <div class="mt-2 flex gap-2">
                        <button class="edit-comment text-xs text-blue-600 hover:text-blue-800" data-id="${comment.id}">Edit</button>
                        <button class="delete-comment text-xs text-red-600 hover:text-red-800" data-id="${comment.id}">Delete</button>
                    </div>
                ` : ''}
            </div>
        `;
        container.append(commentHtml);
    });
}

$('#addCommentForm').on('submit', function(e) {
    e.preventDefault();
    const content = $('#commentContent').val().trim();
    
    if (!content) return;
    
    $.post('/comments', {
        document_id: documentId,
        content: content,
        _token: $('meta[name="csrf-token"]').attr('content')
    })
    .done(function() {
        $('#commentContent').val('');
        loadComments();
        showStatus('Comment added', 'success');
    })
    .fail(function() {
        showStatus('Failed to add comment', 'error');
    });
});

// File upload functionality
function loadFiles() {
    $.get(`/documents/${documentId}/files`)
        .done(function(files) {
            renderFiles(files);
        })
        .fail(function() {
            showStatus('Failed to load files', 'error');
        });
}

function renderFiles(files) {
    const container = $('#filesList');
    container.empty();
    
    if (files.length === 0) {
        container.html('<p class="text-gray-500 text-sm">No files uploaded</p>');
        return;
    }
    
    files.forEach(file => {
        const fileHtml = `
            <div class="file-item p-3 bg-gray-50 rounded-lg" data-id="${file.id}">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <i class="fas fa-${getFileIcon(file.file_type)} text-gray-600"></i>
                        <div>
                            <div class="text-sm font-medium">${file.original_name}</div>
                            <div class="text-xs text-gray-500">${formatFileSize(file.file_size)} • ${file.uploaded_at}</div>
                        </div>
                    </div>
                    <div class="flex gap-1">
                        <a href="${file.url}" target="_blank" class="text-blue-600 hover:text-blue-800 text-sm">
                            <i class="fas fa-external-link-alt"></i>
                        </a>
                        <button class="delete-file text-red-600 hover:text-red-800 text-sm" data-id="${file.id}">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>
            </div>
        `;
        container.append(fileHtml);
    });
}

function getFileIcon(fileType) {
    switch(fileType) {
        case 'image': return 'image';
        case 'video': return 'video';
        case 'pdf': return 'file-pdf';
        default: return 'file';
    }
}

function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}

// File upload handlers
$('#imageUpload').on('change', function() {
    uploadFile(this.files[0], 'image', '/upload/image');
});

$('#videoUpload').on('change', function() {
    uploadFile(this.files[0], 'video', '/upload/video');
});

$('#pdfUpload').on('change', function() {
    uploadFile(this.files[0], 'pdf', '/upload/pdf');
});

function uploadFile(file, type, endpoint) {
    if (!file) return;
    
    // Validate file size
    const maxSizes = {
        image: 3 * 1024 * 1024, // 3MB
        video: 100 * 1024 * 1024, // 100MB
        pdf: 100 * 1024 * 1024 // 100MB
    };
    
    if (file.size > maxSizes[type]) {
        showStatus(`File too large. Maximum size for ${type} is ${maxSizes[type] / (1024 * 1024)}MB`, 'error');
        return;
    }
    
    const formData = new FormData();
    formData.append(type, file);
    formData.append('document_id', documentId);
    formData.append('_token', $('meta[name="csrf-token"]').attr('content'));
    
    showStatus('Uploading file...', 'info');
    
    $.ajax({
        url: endpoint,
        method: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        success: function() {
            showStatus('File uploaded successfully', 'success');
            loadFiles();
            // Reset file input
            $(`#${type}Upload`).val('');
        },
        error: function() {
            showStatus('Failed to upload file', 'error');
        }
    });
}

// Delete comment handler
$(document).on('click', '.delete-comment', function() {
    const commentId = $(this).data('id');
    
    if (confirm('Are you sure you want to delete this comment?')) {
        $.ajax({
            url: `/comments/${commentId}`,
            method: 'DELETE',
            data: {
                _token: $('meta[name="csrf-token"]').attr('content')
            },
            success: function() {
                loadComments();
                showStatus('Comment deleted', 'success');
            },
            error: function() {
                showStatus('Failed to delete comment', 'error');
            }
        });
    }
});

// Delete file handler
$(document).on('click', '.delete-file', function() {
    const fileId = $(this).data('id');
    
    if (confirm('Are you sure you want to delete this file?')) {
        $.ajax({
            url: `/files/${fileId}`,
            method: 'DELETE',
            data: {
                _token: $('meta[name="csrf-token"]').attr('content')
            },
            success: function() {
                loadFiles();
                showStatus('File deleted', 'success');
            },
            error: function() {
                showStatus('Failed to delete file', 'error');
            }
        });
    }
});

function closeAllSidebars() {
    $('#sidebar').removeClass('open');
    $('#commentsSidebar').removeClass('open');
    $('#filesSidebar').removeClass('open');
}

// Auto-save every 30 seconds
setInterval(() => {
    if (canEdit && documentData.blocks && documentData.blocks.length > 0) {
        saveDocument();
    }
}, 30000);
</script>
@endsection