@props(['block', 'index', 'selected' => false])

<div class="block {{ $selected ? 'selected' : '' }}" 
     data-id="{{ $block['id'] }}" 
     style="left: {{ $block['x'] }}px; top: {{ $block['y'] }}px; width: {{ $block['width'] ?? 400 }}px; height: {{ $block['height'] ?? 150 }}px;">
    
    <textarea class="block-content resize-none" 
              placeholder="Enter paragraph..."
              data-block-id="{{ $block['id'] }}"
              data-property="content">{{ $block['content'] ?? '' }}</textarea>
    
    <div class="resize-handle se"></div>
</div>