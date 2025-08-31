@props(['block', 'index', 'selected' => false])

<div class="block {{ $selected ? 'selected' : '' }}" 
     data-id="{{ $block['id'] }}" 
     style="left: {{ $block['x'] }}px; top: {{ $block['y'] }}px; width: {{ $block['width'] ?? 250 }}px; height: {{ $block['height'] ?? 100 }}px;">
    
    <div class="block-content p-3 space-y-3">
        <input type="text" 
               placeholder="Link title..." 
               value="{{ $block['title'] ?? '' }}" 
               class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm" 
               data-block-id="{{ $block['id'] }}" 
               data-property="title">
        <input type="url" 
               placeholder="https://example.com" 
               value="{{ $block['url'] ?? '' }}" 
               class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm" 
               data-block-id="{{ $block['id'] }}" 
               data-property="url">
        @if(isset($block['url']) && $block['url'])
            <a href="{{ $block['url'] }}" 
               target="_blank" 
               class="inline-flex items-center gap-2 text-blue-500 hover:text-blue-700 hover:underline text-sm">
                <i class="fas fa-external-link-alt text-xs"></i>
                {{ $block['title'] ?? $block['url'] }}
            </a>
        @endif
    </div>
    
    <div class="resize-handle se"></div>
</div>