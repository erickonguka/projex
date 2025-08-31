@extends('layouts.app')

@section('title', 'My Documents - Projex')

@section('content')
<div class="min-h-screen bg-gray-50 relative">
    <!-- Animated Background Waves -->
    <div class="fixed inset-0 overflow-hidden pointer-events-none" style="z-index: -1;">
        <div class="absolute bottom-0 left-0 w-full h-96 overflow-hidden">
            <div class="absolute w-[300%] h-full" style="background: linear-gradient(90deg, transparent, #dbeafe 25%, #dbeafe 75%, transparent); clip-path: polygon(0 60%, 10% 50%, 20% 55%, 30% 45%, 40% 60%, 50% 40%, 60% 55%, 70% 35%, 80% 50%, 90% 30%, 100% 45%, 100% 100%, 0% 100%); animation: slideWave1 20s linear infinite;"></div>
            <div class="absolute w-[300%] h-full" style="background: linear-gradient(90deg, transparent, #bfdbfe 25%, #bfdbfe 75%, transparent); clip-path: polygon(0 70%, 15% 65%, 25% 75%, 35% 60%, 45% 80%, 55% 55%, 65% 75%, 75% 50%, 85% 70%, 95% 45%, 100% 60%, 100% 100%, 0% 100%); animation: slideWave2 15s linear infinite reverse;"></div>
            <div class="absolute w-[300%] h-full" style="background: linear-gradient(90deg, transparent, #93c5fd 25%, #93c5fd 75%, transparent); clip-path: polygon(0 80%, 12% 75%, 24% 85%, 36% 70%, 48% 90%, 60% 65%, 72% 85%, 84% 60%, 96% 80%, 100% 70%, 100% 100%, 0% 100%); animation: slideWave3 25s linear infinite;"></div>
        </div>
        
        <style>
            @keyframes slideWave1 {
                0% { transform: translateX(-66.67%); }
                100% { transform: translateX(0%); }
            }
            @keyframes slideWave2 {
                0% { transform: translateX(-66.67%); }
                100% { transform: translateX(0%); }
            }
            @keyframes slideWave3 {
                0% { transform: translateX(-66.67%); }
                100% { transform: translateX(0%); }
            }
        </style>
    </div>
    
    <style>
        @keyframes slideRight {
            0% { transform: translateX(-50%); }
            100% { transform: translateX(0%); }
        }
    </style>
    <!-- Header -->
    <div class="bg-white border-b border-gray-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                <div class="flex items-center gap-3">
                    <a href="/" class="flex items-center gap-3">
                        <div class="w-8 h-8">
                            <svg viewBox="0 0 64 64" class="w-full h-full">
                                <path d="M8 4h40l8 8v44a4 4 0 01-4 4H12a4 4 0 01-4-4V8a4 4 0 014-4z" fill="#6366f1"/>
                                <path d="M48 4l8 8h-8V4z" fill="#4f46e5"/>
                                <text x="32" y="40" text-anchor="middle" fill="white" font-family="Arial, sans-serif" font-size="24" font-weight="bold">P</text>
                            </svg>
                        </div>
                        <span class="font-bold text-gray-800">Projex</span>
                    </a>
                    <h1 class="text-xl font-bold text-gray-900">My Documents</h1>
                </div>
                <div class="flex items-center gap-4">
                    <div class="relative">
                        <button id="userMenuButton" class="flex items-center gap-2 px-3 py-2 hover:bg-gray-100 rounded-lg transition-colors">
                            @if(auth()->user()->avatar)
                                <img src="{{ Storage::url(auth()->user()->avatar) }}" alt="Avatar" class="w-8 h-8 rounded-full object-cover">
                            @else
                                <div class="w-8 h-8 bg-gradient-to-br from-blue-500 to-purple-600 text-white rounded-full flex items-center justify-center text-sm font-semibold">
                                    {{ substr(auth()->user()->name, 0, 1) }}
                                </div>
                            @endif
                            <span class="text-sm font-medium text-gray-900">{{ auth()->user()->name }}</span>
                            <i class="fas fa-chevron-down text-gray-400 text-xs"></i>
                        </button>
                        <div id="userMenu" class="absolute right-0 top-full mt-1 w-48 bg-white border border-gray-200 rounded-lg shadow-lg hidden z-50">
                            <button id="openProfile" class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 border-0 bg-transparent">Profile</button>
                            <form action="{{ route('logout') }}" method="POST" class="m-0">
                                @csrf
                                <button type="submit" class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 border-0 bg-transparent">Logout</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Search and Filters -->
        <div class="mb-6">
            <div class="flex items-center gap-4">
                <div class="relative flex-1 max-w-md">
                    <input type="text" id="searchInput" placeholder="Search documents..." class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    <i class="fas fa-search absolute left-3 top-3 text-gray-400"></i>
                </div>
                <div class="flex items-center gap-2">
                    <div class="flex border border-gray-300 rounded-lg overflow-hidden">
                        <button id="gridView" class="px-3 py-2 bg-blue-500 text-white hover:bg-blue-600 transition-colors" title="Grid View">
                            <i class="fas fa-th"></i>
                        </button>
                        <button id="listView" class="px-3 py-2 bg-gray-200 text-gray-700 hover:bg-gray-300 transition-colors" title="List View">
                            <i class="fas fa-list"></i>
                        </button>
                        <button id="tableView" class="px-3 py-2 bg-gray-200 text-gray-700 hover:bg-gray-300 transition-colors" title="Table View">
                            <i class="fas fa-table"></i>
                        </button>
                    </div>
                    <select id="sortBy" class="border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        <option value="updated">Recently Updated</option>
                        <option value="created">Recently Created</option>
                        <option value="name">Name A-Z</option>
                        <option value="size">Size</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Documents Container -->
        @if($documents->count() > 0)
            <!-- Grid View -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6" id="gridView-container">
                @foreach($documents as $document)
                    <div class="bg-white rounded-lg border border-gray-200 hover:shadow-md transition-shadow cursor-pointer document-card" onclick="window.location.href='/d/{{ $document->slug }}'" data-title="{{ $document->title }}" data-updated="{{ $document->updated_at->timestamp }}" data-size="{{ $document->size_bytes ?? 0 }}">
                        <div class="p-4">
                            <div class="flex items-start justify-between mb-3">
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center gap-2 mb-1">
                                        <h3 class="font-medium text-gray-900 truncate">{{ $document->title }}</h3>
                                        @if (isset($document->is_shared) && $document->is_shared)
                                            <span class="text-xs bg-green-100 text-green-800 px-2 py-1 rounded">Shared</span>
                                        @endif
                                    </div>
                                    <p class="text-sm text-gray-500">{{ $document->updated_at->diffForHumans() }}</p>
                                </div>
                                <div class="relative">
                                    <button onclick="event.stopPropagation(); toggleDocumentMenu({{ $document->id }})" class="text-gray-400 hover:text-gray-600 p-1">
                                        <i class="fas fa-ellipsis-v"></i>
                                    </button>
                                    <div id="menu-{{ $document->id }}" class="absolute right-0 top-full mt-1 w-48 bg-white border border-gray-200 rounded-lg shadow-lg hidden z-10">
                                        <button onclick="event.stopPropagation(); openDocument('{{ $document->slug }}')" class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                            <i class="fas fa-eye mr-2"></i>Open
                                        </button>
                                        <button onclick="event.stopPropagation(); duplicateDocument({{ $document->id }})" class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                            <i class="fas fa-copy mr-2"></i>Duplicate
                                        </button>
                                        <hr class="my-1">
                                        @if (!isset($document->is_shared) || !$document->is_shared)
                                            <button onclick="event.stopPropagation(); deleteDocument({{ $document->id }})" class="w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-red-50">
                                                <i class="fas fa-trash mr-2"></i>Delete
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            <div class="flex items-center justify-between text-xs text-gray-500">
                                <span>{{ $document->formatted_size }}</span>
                                <span>{{ count($document->data['blocks'] ?? []) }} blocks</span>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
            
            <!-- List View -->
            <div class="space-y-3 hidden" id="listView-container">
                @foreach($documents as $document)
                    <div class="bg-white rounded-lg border border-gray-200 hover:shadow-md transition-shadow cursor-pointer document-card p-4" onclick="window.location.href='/d/{{ $document->slug }}'" data-title="{{ $document->title }}" data-updated="{{ $document->updated_at->timestamp }}" data-size="{{ $document->size_bytes ?? 0 }}">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-4 flex-1">
                                <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center flex-shrink-0">
                                    <i class="fas fa-file-alt text-blue-600 text-xl"></i>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center gap-2 mb-1">
                                        <h3 class="font-medium text-gray-900 truncate">{{ $document->title }}</h3>
                                        @if (isset($document->is_shared) && $document->is_shared)
                                            <span class="text-xs bg-green-100 text-green-800 px-2 py-1 rounded">Shared</span>
                                        @endif
                                    </div>
                                    <div class="flex items-center gap-4 text-sm text-gray-500">
                                        <span>{{ $document->updated_at->diffForHumans() }}</span>
                                        <span>{{ $document->formatted_size }}</span>
                                        <span>{{ count($document->data['blocks'] ?? []) }} blocks</span>
                                    </div>
                                </div>
                            </div>
                            <div class="relative">
                                <button onclick="event.stopPropagation(); toggleDocumentMenu({{ $document->id }})" class="text-gray-400 hover:text-gray-600 p-2">
                                    <i class="fas fa-ellipsis-v"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
            
            <!-- Table View -->
            <div class="bg-white rounded-lg border border-gray-200 overflow-hidden hidden" id="tableView-container">
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50 border-b border-gray-200">
                            <tr>
                                <th class="text-left py-3 px-4 font-medium text-gray-900">Name</th>
                                <th class="text-left py-3 px-4 font-medium text-gray-900">Last Modified</th>
                                <th class="text-left py-3 px-4 font-medium text-gray-900">Size</th>
                                <th class="text-left py-3 px-4 font-medium text-gray-900">Blocks</th>
                                <th class="text-left py-3 px-4 font-medium text-gray-900">Type</th>
                                <th class="text-right py-3 px-4 font-medium text-gray-900">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @foreach($documents as $document)
                                <tr class="hover:bg-gray-50 cursor-pointer document-card" onclick="window.location.href='/d/{{ $document->slug }}'" data-title="{{ $document->title }}" data-updated="{{ $document->updated_at->timestamp }}" data-size="{{ $document->size_bytes ?? 0 }}">
                                    <td class="py-3 px-4">
                                        <div class="flex items-center gap-3">
                                            <div class="w-8 h-8 bg-blue-100 rounded flex items-center justify-center flex-shrink-0">
                                                <i class="fas fa-file-alt text-blue-600 text-sm"></i>
                                            </div>
                                            <div>
                                                <div class="flex items-center gap-2">
                                                    <span class="font-medium text-gray-900">{{ $document->title }}</span>
                                                    @if (isset($document->is_shared) && $document->is_shared)
                                                        <span class="text-xs bg-green-100 text-green-800 px-2 py-1 rounded">Shared</span>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-3 px-4 text-sm text-gray-500">{{ $document->updated_at->diffForHumans() }}</td>
                                    <td class="py-3 px-4 text-sm text-gray-500">{{ $document->formatted_size }}</td>
                                    <td class="py-3 px-4 text-sm text-gray-500">{{ count($document->data['blocks'] ?? []) }}</td>
                                    <td class="py-3 px-4 text-sm text-gray-500">
                                        @if (isset($document->is_shared) && $document->is_shared)
                                            <span class="text-green-600">Shared</span>
                                        @else
                                            <span class="text-blue-600">Personal</span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-4 text-right">
                                        <button onclick="event.stopPropagation(); toggleDocumentMenu({{ $document->id }})" class="text-gray-400 hover:text-gray-600 p-1">
                                            <i class="fas fa-ellipsis-v"></i>
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @else
            <div class="text-center py-12">
                <div class="w-24 h-24 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-file-alt text-gray-400 text-3xl"></i>
                </div>
                <h3 class="text-lg font-medium text-gray-900 mb-2">No documents yet</h3>
                <p class="text-gray-500 mb-6">Create your first document to get started with Projex.</p>
                <button onclick="createNewDocument()" class="bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition-colors">
                    <i class="fas fa-plus mr-2"></i>Create Document
                </button>
            </div>
        @endif
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div id="deleteModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center">
    <div class="bg-white rounded-lg p-6 w-96 max-w-full">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-lg font-semibold text-red-600">Delete Document</h2>
            <button id="closeDeleteModal" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="mb-6">
            <p class="text-gray-700">Are you sure you want to delete this document? This action cannot be undone.</p>
            <p class="text-sm text-gray-500 mt-2">Document: <span id="deleteDocumentTitle" class="font-medium"></span></p>
        </div>
        <div class="flex gap-3">
            <button id="confirmDelete" class="flex-1 bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 transition-colors">
                <i class="fas fa-trash mr-2"></i>Delete
            </button>
            <button id="cancelDelete" class="flex-1 bg-gray-300 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-400 transition-colors">
                Cancel
            </button>
        </div>
    </div>
</div>

@include('components.profile-modal')

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/intl-tel-input@18.2.1/build/css/intlTelInput.css">
<script src="https://cdn.jsdelivr.net/npm/intl-tel-input@18.2.1/build/js/intlTelInput.min.js"></script>

<style>
#app-body { overflow: auto !important; }
</style>

<script>
let documentToDelete = null;

function createNewDocument() {
    window.location.href = '/documents/create';
}

function openDocument(slug) {
    window.location.href = '/d/' + slug;
}

function toggleDocumentMenu(id) {
    const menu = document.getElementById('menu-' + id);
    document.querySelectorAll('[id^="menu-"]').forEach(m => {
        if (m !== menu) m.classList.add('hidden');
    });
    menu.classList.toggle('hidden');
}

function deleteDocument(id) {
    const documentCard = event.target.closest('.document-card');
    const title = documentCard.querySelector('h3').textContent;
    
    documentToDelete = id;
    document.getElementById('deleteDocumentTitle').textContent = title;
    document.getElementById('deleteModal').classList.remove('hidden');
}

function confirmDeleteDocument() {
    if (!documentToDelete) return;
    
    const deleteBtn = document.getElementById('confirmDelete');
    const originalText = deleteBtn.innerHTML;
    deleteBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Deleting...';
    deleteBtn.disabled = true;
    
    fetch(`/documents/${documentToDelete}`, {
        method: 'DELETE',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Remove the document card from the page
            const documentCard = document.querySelector(`[onclick*="${documentToDelete}"]`);
            if (documentCard) {
                documentCard.style.transition = 'all 0.3s ease';
                documentCard.style.opacity = '0';
                documentCard.style.transform = 'scale(0.95)';
                setTimeout(() => {
                    documentCard.remove();
                    // Check if no documents left
                    const remainingCards = document.querySelectorAll('.document-card');
                    if (remainingCards.length === 0) {
                        location.reload();
                    }
                }, 300);
            }
            
            // Show success message
            showNotification(data.message || 'Document deleted successfully', 'success');
            
            // Close modal
            document.getElementById('deleteModal').classList.add('hidden');
            documentToDelete = null;
        } else {
            showNotification(data.error || 'Failed to delete document', 'error');
        }
    })
    .catch(error => {
        console.error('Delete error:', error);
        showNotification('Failed to delete document', 'error');
    })
    .finally(() => {
        deleteBtn.innerHTML = originalText;
        deleteBtn.disabled = false;
    });
}

function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `fixed top-4 right-4 px-6 py-3 rounded-lg shadow-lg z-50 transition-all duration-300 transform translate-x-full`;
    
    if (type === 'success') {
        notification.classList.add('bg-green-500', 'text-white');
        notification.innerHTML = `<i class="fas fa-check-circle mr-2"></i>${message}`;
    } else if (type === 'error') {
        notification.classList.add('bg-red-500', 'text-white');
        notification.innerHTML = `<i class="fas fa-exclamation-circle mr-2"></i>${message}`;
    } else {
        notification.classList.add('bg-blue-500', 'text-white');
        notification.innerHTML = `<i class="fas fa-info-circle mr-2"></i>${message}`;
    }
    
    document.body.appendChild(notification);
    
    // Animate in
    setTimeout(() => {
        notification.classList.remove('translate-x-full');
    }, 100);
    
    // Animate out and remove
    setTimeout(() => {
        notification.classList.add('translate-x-full');
        setTimeout(() => {
            if (notification.parentNode) {
                notification.remove();
            }
        }, 300);
    }, 3000);
}

// Modal event listeners
document.getElementById('confirmDelete')?.addEventListener('click', confirmDeleteDocument);
document.getElementById('cancelDelete')?.addEventListener('click', () => {
    document.getElementById('deleteModal').classList.add('hidden');
    documentToDelete = null;
});
document.getElementById('closeDeleteModal')?.addEventListener('click', () => {
    document.getElementById('deleteModal').classList.add('hidden');
    documentToDelete = null;
});

// Close modal when clicking outside
document.addEventListener('click', (e) => {
    if (e.target.id === 'deleteModal') {
        document.getElementById('deleteModal').classList.add('hidden');
        documentToDelete = null;
    }
});

function duplicateDocument(id) {
    // TODO: Implement document duplication
    alert('Document duplication coming soon!');
}

// User menu toggle
document.getElementById('userMenuButton')?.addEventListener('click', () => {
    document.getElementById('userMenu').classList.toggle('hidden');
});

// Search functionality
document.getElementById('searchInput')?.addEventListener('input', (e) => {
    const searchTerm = e.target.value.toLowerCase();
    const documentCards = document.querySelectorAll('.document-card');
    
    documentCards.forEach(card => {
        const title = card.querySelector('h3').textContent.toLowerCase();
        if (title.includes(searchTerm)) {
            card.style.display = 'block';
        } else {
            card.style.display = 'none';
        }
    });
});

// View mode switching
let currentView = 'grid';

function switchView(viewType) {
    // Update button states
    document.querySelectorAll('#gridView, #listView, #tableView').forEach(btn => {
        btn.classList.remove('bg-blue-500', 'text-white');
        btn.classList.add('bg-gray-200', 'text-gray-700');
    });
    document.getElementById(viewType + 'View').classList.remove('bg-gray-200', 'text-gray-700');
    document.getElementById(viewType + 'View').classList.add('bg-blue-500', 'text-white');
    
    // Hide all containers
    document.getElementById('gridView-container').classList.add('hidden');
    document.getElementById('listView-container').classList.add('hidden');
    document.getElementById('tableView-container').classList.add('hidden');
    
    // Show selected container
    document.getElementById(viewType + 'View-container').classList.remove('hidden');
    currentView = viewType;
}

document.getElementById('gridView')?.addEventListener('click', () => switchView('grid'));
document.getElementById('listView')?.addEventListener('click', () => switchView('list'));
document.getElementById('tableView')?.addEventListener('click', () => switchView('table'));

// Sort functionality
document.getElementById('sortBy')?.addEventListener('change', (e) => {
    const sortBy = e.target.value;
    const containers = ['gridView-container', 'listView-container', 'tableView-container'];
    
    containers.forEach(containerId => {
        const container = document.getElementById(containerId);
        if (!container) return;
        
        const cards = Array.from(container.querySelectorAll('.document-card'));
        
        cards.sort((a, b) => {
            if (sortBy === 'name') {
                return a.dataset.title.localeCompare(b.dataset.title);
            } else if (sortBy === 'updated') {
                return parseInt(b.dataset.updated) - parseInt(a.dataset.updated);
            } else if (sortBy === 'size') {
                return parseInt(b.dataset.size) - parseInt(a.dataset.size);
            }
            return 0;
        });
        
        if (containerId === 'tableView-container') {
            const tbody = container.querySelector('tbody');
            cards.forEach(card => tbody.appendChild(card));
        } else {
            cards.forEach(card => container.appendChild(card));
        }
    });
});



// Close menus when clicking outside
document.addEventListener('click', (e) => {
    if (!e.target.closest('#userMenuButton')) {
        document.getElementById('userMenu').classList.add('hidden');
    }
    if (!e.target.closest('[onclick*="toggleDocumentMenu"]')) {
        document.querySelectorAll('[id^="menu-"]').forEach(m => m.classList.add('hidden'));
    }

});
</script>
@endsection