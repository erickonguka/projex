@props(['document', 'documents', 'collaboratedDocuments'])

<!-- Documents Sidebar -->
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
        
        <a href="{{ route('documents.create') }}" class="w-full mt-4 px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600 transition-colors block text-center">
            <i class="fas fa-plus mr-2"></i>
            New Document
        </a>
    </div>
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