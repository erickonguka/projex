@props(['block', 'index', 'selected' => false])

<div class="block {{ $selected ? 'selected' : '' }}" 
     data-id="{{ $block['id'] }}" 
     style="left: {{ $block['x'] }}px; top: {{ $block['y'] }}px; width: {{ $block['width'] ?? 300 }}px; height: {{ $block['height'] ?? 200 }}px;">
    
    <div class="block-content p-2">
        @if(isset($block['src']) && $block['src'])
            <div class="relative">
                <img src="{{ $block['src'] }}" 
                     class="w-full h-full object-contain rounded" 
                     alt="{{ $block['alt'] ?? '' }}">
                <div class="absolute top-2 right-2 flex gap-1">
                    <button class="bg-black bg-opacity-50 text-white p-1 rounded text-xs hover:bg-opacity-70" 
                            onclick="changeImage('{{ $block['id'] }}')">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="bg-black bg-opacity-50 text-white p-1 rounded text-xs hover:bg-opacity-70" 
                            onclick="removeImage('{{ $block['id'] }}')">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </div>
            <input type="text" 
                   placeholder="Alt text..." 
                   value="{{ $block['alt'] ?? '' }}" 
                   class="w-full mt-2 text-xs border-none focus:outline-none bg-transparent text-gray-600"
                   data-block-id="{{ $block['id'] }}" 
                   data-property="alt">
        @else
            <div class="border-2 border-dashed border-gray-300 rounded-lg p-8 text-center hover:border-gray-400 transition-colors h-full flex flex-col items-center justify-center">
                <i class="fas fa-image text-3xl text-gray-400 mb-3"></i>
                <div class="text-gray-600 mb-3">Click to add an image</div>
                <input type="file" 
                       accept="image/*" 
                       class="hidden" 
                       id="imageInput_{{ $block['id'] }}"
                       onchange="handleImageUpload('{{ $block['id'] }}', event)">
                <button class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600" 
                        onclick="document.getElementById('imageInput_{{ $block['id'] }}').click()">
                    Choose Image
                </button>
            </div>
        @endif
    </div>
    
    <div class="resize-handle se"></div>
</div>

@push('scripts')
<script>
function handleImageUpload(blockId, event) {
    const file = event.target.files[0];
    if (!file) return;
    
    // Validate file size (3MB for images)
    if (file.size > 3 * 1024 * 1024) {
        showStatus('Image size must be less than 3MB', 'error');
        return;
    }
    
    const reader = new FileReader();
    reader.onload = function(e) {
        const block = documentData.blocks?.find(b => b.id === blockId);
        if (block) {
            block.src = e.target.result;
            block.fileName = file.name;
            renderBlocks(documentData.blocks);
            saveDocument();
            showStatus(`Image uploaded: ${file.name}`, 'success');
        }
    };
    reader.readAsDataURL(file);
}

function changeImage(blockId) {
    const input = document.createElement('input');
    input.type = 'file';
    input.accept = 'image/*';
    input.onchange = (event) => handleImageUpload(blockId, event);
    input.click();
}

function removeImage(blockId) {
    const block = documentData.blocks?.find(b => b.id === blockId);
    if (block) {
        delete block.src;
        delete block.alt;
        renderBlocks(documentData.blocks);
        saveDocument();
    }
}
</script>
@endpush