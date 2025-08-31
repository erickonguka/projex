@php
    use Illuminate\Support\Facades\Storage;
@endphp
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: Arial, sans-serif; margin: 40px; line-height: 1.6; }
        h1 { color: #333; border-bottom: 2px solid #333; margin-bottom: 20px; }
        h2 { color: #666; margin-top: 30px; border-left: 4px solid #007bff; padding-left: 10px; }
        .meta { background: #f8f9fa; padding: 15px; border: 1px solid #dee2e6; margin-bottom: 30px; }
        .block { margin: 20px 0; padding: 15px; border: 1px solid #ddd; page-break-inside: avoid; }
        table { border-collapse: collapse; width: 100%; margin: 10px 0; }
        td, th { border: 1px solid #ddd; padding: 8px; text-align: left; }
        .comments { background: #fff3cd; padding: 10px; margin-top: 10px; border-left: 4px solid #ffc107; }
        .resolved { color: #28a745; font-weight: bold; }
        .open { color: #dc3545; font-weight: bold; }
        .flow-indicator { color: #6c757d; font-size: 12px; margin-bottom: 5px; }
    </style>
</head>
<body>
    <h1>{{ $document->title }}</h1>
    
    <div class="meta">
        <p><strong>Created:</strong> {{ $document->created_at->format('M j, Y g:i A') }}</p>
        <p><strong>Owner:</strong> {{ $document->owner->name }}</p>
        @if($document->collaborators->count() > 0)
            <p><strong>Collaborators:</strong> {{ $document->collaborators->pluck('name')->join(', ') }}</p>
        @endif
        <p><strong>Total Blocks:</strong> {{ count($sortedBlocks) }}</p>
    </div>
    
    @foreach($sortedBlocks as $index => $block)
        <div class="block">
            <h2>{{ $index + 1 }}. {{ ucfirst($block['type']) }}</h2>
            
            @if(isset($block['content']) && $block['content'])
                <p>{!! nl2br(e($block['content'])) !!}</p>
            @endif
            
            @if($block['type'] === 'image' && isset($block['src']))
                <img src="{{ $block['src'] }}" style="max-width: 100%; height: auto; margin: 10px 0;" alt="{{ $block['alt'] ?? '' }}">
                @if(isset($block['alt']) && $block['alt'])
                    <p><em>{{ $block['alt'] }}</em></p>
                @endif
                @php
                    $mediaUrl = str_starts_with($block['src'], 'http') ? $block['src'] : (str_starts_with($block['src'], '/storage') ? url($block['src']) : Storage::url($block['src']));
                @endphp
                <p><strong>Image Link:</strong> <a href="{{ $mediaUrl }}">{{ $mediaUrl }}</a></p>
            @endif
            
            @if($block['type'] === 'audio' && isset($block['src']))
                <p><strong>Audio File:</strong> {{ $block['title'] ?? 'Audio' }}</p>
                <p><strong>File:</strong> {{ $block['fileName'] ?? 'Audio file' }}</p>
                @php
                    $mediaUrl = str_starts_with($block['src'], 'http') ? $block['src'] : (str_starts_with($block['src'], '/storage') ? url($block['src']) : Storage::url($block['src']));
                @endphp
                <p><strong>Access Link:</strong> <a href="{{ $mediaUrl }}">{{ $mediaUrl }}</a></p>
            @endif
            
            @if($block['type'] === 'video')
                @if(isset($block['src']))
                    <p><strong>Video File:</strong> {{ $block['title'] ?? 'Video' }}</p>
                    <p><strong>File:</strong> {{ $block['fileName'] ?? 'Video file' }}</p>
                    @php
                        $mediaUrl = str_starts_with($block['src'], 'http') ? $block['src'] : (str_starts_with($block['src'], '/storage') ? url($block['src']) : Storage::url($block['src']));
                    @endphp
                    <p><strong>Access Link:</strong> <a href="{{ $mediaUrl }}">{{ $mediaUrl }}</a></p>
                @elseif(isset($block['url']))
                    <p><strong>Video:</strong> {{ $block['title'] ?? 'Video' }}</p>
                    <p><strong>URL:</strong> <a href="{{ $block['url'] }}">{{ $block['url'] }}</a></p>
                @endif
            @endif
            
            @if($block['type'] === 'document' && isset($block['src']))
                <p><strong>Document:</strong> {{ $block['title'] ?? 'Document' }}</p>
                <p><strong>File:</strong> {{ $block['fileName'] ?? 'Document file' }}</p>
                @php
                    $mediaUrl = str_starts_with($block['src'], 'http') ? $block['src'] : (str_starts_with($block['src'], '/storage') ? url($block['src']) : Storage::url($block['src']));
                @endphp
                <p><strong>Access Link:</strong> <a href="{{ $mediaUrl }}">{{ $mediaUrl }}</a></p>
            @endif
            
            @if($block['type'] === 'recording' && isset($block['src']))
                <p><strong>Recording:</strong> {{ $block['title'] ?? 'Recording' }}</p>
                <p><strong>Type:</strong> {{ ucfirst($block['recordingType'] ?? 'audio') }}</p>
                @php
                    $mediaUrl = str_starts_with($block['src'], 'http') ? $block['src'] : (str_starts_with($block['src'], '/storage') ? url($block['src']) : Storage::url($block['src']));
                @endphp
                <p><strong>Access Link:</strong> <a href="{{ $mediaUrl }}">{{ $mediaUrl }}</a></p>
            @endif
            
            @if($block['type'] === 'link' && isset($block['url']))
                <p><strong>Link:</strong> <a href="{{ $block['url'] }}">{{ $block['title'] ?? $block['url'] }}</a></p>
            @endif
            
            @if($block['type'] === 'code' && isset($block['content']))
                <p><strong>Language:</strong> {{ $block['language'] ?? 'javascript' }}</p>
                <pre style="background: #f8f9fa; padding: 10px; border: 1px solid #dee2e6; overflow-x: auto;">{{ $block['content'] }}</pre>
            @endif
            
            @if($block['type'] === 'table' && isset($block['data']))
                <table>
                    @foreach($block['data'] as $row)
                        <tr>
                            @foreach($row as $cell)
                                <td>{{ $cell }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </table>
            @endif
            
            @if($block['type'] === 'list' && isset($block['items']))
                <ul>
                    @foreach($block['items'] as $item)
                        @php
                            $text = is_array($item) ? $item['text'] : $item;
                        @endphp
                        <li>{{ $text }}</li>
                    @endforeach
                </ul>
            @endif
            
            @if(isset($block['comments']) && count($block['comments']) > 0)
                <div class="comments">
                    <strong>Comments:</strong>
                    @foreach($block['comments'] as $comment)
                        <p>
                            <span class="{{ isset($comment['resolved']) && $comment['resolved'] ? 'resolved' : 'open' }}">
                                [{{ isset($comment['resolved']) && $comment['resolved'] ? 'RESOLVED' : 'OPEN' }}]
                            </span>
                            <strong>{{ $comment['author'] }}:</strong> {{ $comment['text'] }}
                        </p>
                    @endforeach
                </div>
            @endif
        </div>
    @endforeach
</body>
</html>