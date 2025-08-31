<?php

namespace App\Services;

use Illuminate\Support\Facades\View;

class BlockRenderer
{
    public static function render($block, $index = 0, $selected = false)
    {
        $type = $block['type'] ?? 'text';
        
        // Map block types to component views
        $componentMap = [
            'text' => 'components.blocks.text-block',
            'heading' => 'components.blocks.heading-block',
            'paragraph' => 'components.blocks.paragraph-block',
            'table' => 'components.blocks.table-block',
            'list' => 'components.blocks.list-block',
            'image' => 'components.blocks.image-block',
            'link' => 'components.blocks.link-block',
            'code' => 'components.blocks.code-block',
        ];
        
        $component = $componentMap[$type] ?? $componentMap['text'];
        
        if (View::exists($component)) {
            return View::make($component, [
                'block' => $block,
                'index' => $index,
                'selected' => $selected
            ])->render();
        }
        
        // Fallback for unknown block types
        return self::renderDefaultBlock($block, $index, $selected);
    }
    
    private static function renderDefaultBlock($block, $index, $selected)
    {
        $selectedClass = $selected ? 'selected' : '';
        $x = $block['x'] ?? 0;
        $y = $block['y'] ?? 0;
        $width = $block['width'] ?? 200;
        $height = $block['height'] ?? 100;
        $content = htmlspecialchars($block['content'] ?? '');
        $type = $block['type'] ?? 'unknown';
        
        return "
            <div class=\"block {$selectedClass}\" 
                 data-id=\"{$block['id']}\" 
                 style=\"left: {$x}px; top: {$y}px; width: {$width}px; height: {$height}px;\">
                
                <div class=\"block-content p-4 text-center text-gray-500\">
                    <i class=\"fas fa-question-circle text-2xl mb-2\"></i>
                    <div>Unknown block type: {$type}</div>
                </div>
                
                <div class=\"resize-handle se\"></div>
            </div>
        ";
    }
    
    public static function getBlockTypes()
    {
        return [
            'text' => [
                'name' => 'Text',
                'icon' => 'fas fa-font',
                'defaultWidth' => 200,
                'defaultHeight' => 60
            ],
            'heading' => [
                'name' => 'Heading',
                'icon' => 'fas fa-heading',
                'defaultWidth' => 300,
                'defaultHeight' => 80
            ],
            'paragraph' => [
                'name' => 'Paragraph',
                'icon' => 'fas fa-paragraph',
                'defaultWidth' => 400,
                'defaultHeight' => 150
            ],
            'table' => [
                'name' => 'Table',
                'icon' => 'fas fa-table',
                'defaultWidth' => 400,
                'defaultHeight' => 200
            ],
            'list' => [
                'name' => 'List',
                'icon' => 'fas fa-list',
                'defaultWidth' => 300,
                'defaultHeight' => 200
            ],
            'image' => [
                'name' => 'Image',
                'icon' => 'fas fa-image',
                'defaultWidth' => 300,
                'defaultHeight' => 200
            ],
            'link' => [
                'name' => 'Link',
                'icon' => 'fas fa-link',
                'defaultWidth' => 250,
                'defaultHeight' => 100
            ],
            'code' => [
                'name' => 'Code',
                'icon' => 'fas fa-code',
                'defaultWidth' => 400,
                'defaultHeight' => 250
            ]
        ];
    }
}