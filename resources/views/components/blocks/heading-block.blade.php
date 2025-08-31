@props(['block', 'index', 'selected' => false])

<div class="block {{ $selected ? 'selected' : '' }}" 
     data-id="{{ $block['id'] }}" 
     style="left: {{ $block['x'] }}px; top: {{ $block['y'] }}px; width: {{ $block['width'] ?? 300 }}px; height: {{ $block['height'] ?? 80 }}px;">
    
    <div class="p-4">
        <input type="text" 
               class="w-full border-none focus:outline-none bg-transparent text-xl font-bold" 
               value="{{ $block['content'] ?? '' }}" 
               placeholder="Enter heading..."
               data-block-id="{{ $block['id'] }}"
               data-property="content">
    </div>
    
    <div class="resize-handle se"></div>
</div>