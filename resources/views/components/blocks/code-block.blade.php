@props(['block', 'index', 'selected' => false])

<div class="block {{ $selected ? 'selected' : '' }}" 
     data-id="{{ $block['id'] }}" 
     style="left: {{ $block['x'] }}px; top: {{ $block['y'] }}px; width: {{ $block['width'] ?? 400 }}px; height: {{ $block['height'] ?? 250 }}px;">
    
    <div class="block-content p-3">
        <div class="mb-2 flex justify-between items-center">
            <select class="text-xs border rounded px-2 py-1" 
                    data-block-id="{{ $block['id'] }}" 
                    data-property="language">
                <option value="javascript" {{ ($block['language'] ?? 'javascript') === 'javascript' ? 'selected' : '' }}>JavaScript</option>
                <option value="python" {{ ($block['language'] ?? '') === 'python' ? 'selected' : '' }}>Python</option>
                <option value="html" {{ ($block['language'] ?? '') === 'html' ? 'selected' : '' }}>HTML</option>
                <option value="css" {{ ($block['language'] ?? '') === 'css' ? 'selected' : '' }}>CSS</option>
                <option value="json" {{ ($block['language'] ?? '') === 'json' ? 'selected' : '' }}>JSON</option>
                <option value="markdown" {{ ($block['language'] ?? '') === 'markdown' ? 'selected' : '' }}>Markdown</option>
            </select>
            <button class="text-xs bg-gray-500 text-white px-2 py-1 rounded hover:bg-gray-600" 
                    onclick="copyCode('{{ $block['id'] }}')">
                Copy Code
            </button>
        </div>
        <textarea class="w-full border border-gray-300 rounded p-3 font-mono text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 bg-gray-50 resize-none" 
                  placeholder="Enter code..." 
                  rows="8" 
                  data-block-id="{{ $block['id'] }}" 
                  data-property="content">{{ $block['content'] ?? '' }}</textarea>
    </div>
    
    <div class="resize-handle se"></div>
</div>

@push('scripts')
<script>
function copyCode(blockId) {
    const block = documentData.blocks?.find(b => b.id === blockId);
    if (block && block.content) {
        navigator.clipboard.writeText(block.content).then(() => {
            showStatus('Code copied to clipboard', 'success');
        });
    }
}
</script>
@endpush