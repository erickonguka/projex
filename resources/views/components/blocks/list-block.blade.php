@props(['block', 'index', 'selected' => false])

@php
    $items = $block['items'] ?? ['Item 1', 'Item 2'];
    $listType = $block['listType'] ?? 'ul';
@endphp

<div class="block {{ $selected ? 'selected' : '' }}" 
     data-id="{{ $block['id'] }}" 
     style="left: {{ $block['x'] }}px; top: {{ $block['y'] }}px; width: {{ $block['width'] ?? 300 }}px; height: {{ $block['height'] ?? 200 }}px;">
    
    <div class="block-content p-3">
        <div class="mb-2">
            <select class="text-xs border rounded px-2 py-1" data-block-id="{{ $block['id'] }}" data-property="listType">
                <option value="ul" {{ $listType === 'ul' ? 'selected' : '' }}>Bullet List</option>
                <option value="ol" {{ $listType === 'ol' ? 'selected' : '' }}>Numbered List</option>
                <option value="checklist" {{ $listType === 'checklist' ? 'selected' : '' }}>Checklist</option>
            </select>
        </div>
        <div class="space-y-2">
            @foreach($items as $itemIndex => $item)
                <div class="flex items-center gap-2">
                    @if($listType === 'checklist')
                        <input type="checkbox" {{ is_array($item) && ($item['checked'] ?? false) ? 'checked' : '' }}>
                        <input type="text" value="{{ is_array($item) ? ($item['text'] ?? '') : $item }}" 
                               class="flex-1 border-none focus:outline-none bg-transparent text-sm"
                               data-block-id="{{ $block['id'] }}" data-item-index="{{ $itemIndex }}">
                    @else
                        <span class="text-gray-400 text-sm">{{ $listType === 'ol' ? ($itemIndex + 1) . '.' : '•' }}</span>
                        <input type="text" value="{{ is_array($item) ? ($item['text'] ?? $item) : $item }}" 
                               class="flex-1 border-none focus:outline-none bg-transparent text-sm"
                               data-block-id="{{ $block['id'] }}" data-item-index="{{ $itemIndex }}">
                    @endif
                </div>
            @endforeach
        </div>
    </div>
    
    <div class="resize-handle se"></div>
</div>