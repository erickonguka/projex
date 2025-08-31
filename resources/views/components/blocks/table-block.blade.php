@props(['block', 'index', 'selected' => false])

@php
    $rows = $block['rows'] ?? 3;
    $cols = $block['cols'] ?? 3;
@endphp

<div class="block {{ $selected ? 'selected' : '' }}" 
     data-id="{{ $block['id'] }}" 
     style="left: {{ $block['x'] }}px; top: {{ $block['y'] }}px; width: {{ $block['width'] ?? 400 }}px; height: {{ $block['height'] ?? 200 }}px;">
    
    <div class="block-content p-2">
        <table class="w-full h-full border-collapse">
            @for($i = 0; $i < $rows; $i++)
                <tr>
                    @for($j = 0; $j < $cols; $j++)
                        <td class="border border-gray-300 p-1">
                            <input type="text" 
                                   class="w-full border-none outline-none bg-transparent text-sm" 
                                   placeholder="Cell {{ $i+1 }},{{ $j+1 }}"
                                   data-block-id="{{ $block['id'] }}"
                                   data-row="{{ $i }}"
                                   data-col="{{ $j }}">
                        </td>
                    @endfor
                </tr>
            @endfor
        </table>
    </div>
    
    <div class="resize-handle se"></div>
</div>