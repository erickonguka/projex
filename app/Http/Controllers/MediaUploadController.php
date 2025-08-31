<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MediaUploadController extends Controller
{
    public function upload(Request $request)
    {
        $request->validate([
            'file' => 'required|file|max:51200', // 50MB max
            'type' => 'required|in:image,audio,video,document'
        ]);

        $file = $request->file('file');
        $type = $request->input('type');
        
        // Validate file type based on category
        $this->validateFileType($file, $type);
        
        // Generate unique filename
        $filename = time() . '_' . Str::random(10) . '.' . $file->getClientOriginalExtension();
        
        // Store file in public disk under media/{type} folder
        $path = $file->storeAs("media/{$type}", $filename, 'public');
        
        return response()->json([
            'success' => true,
            'path' => $path,
            'url' => Storage::url($path),
            'filename' => $file->getClientOriginalName(),
            'size' => $file->getSize(),
            'type' => $file->getMimeType()
        ]);
    }
    
    private function validateFileType($file, $type)
    {
        $mimeType = $file->getMimeType();
        
        $allowedTypes = [
            'image' => ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'],
            'audio' => ['audio/mpeg', 'audio/wav', 'audio/wave', 'audio/x-wav', 'audio/ogg', 'audio/mp3', 'audio/m4a'],
            'video' => ['video/mp4', 'video/webm', 'video/ogg', 'video/avi', 'video/mov'],
            'document' => ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'text/plain', 'application/rtf']
        ];
        
        if (!in_array($mimeType, $allowedTypes[$type])) {
            abort(422, "Invalid file type for {$type}");
        }
        
        // Size limits
        $sizeLimits = [
            'image' => 3 * 1024 * 1024,    // 3MB
            'audio' => 10 * 1024 * 1024,   // 10MB
            'video' => 50 * 1024 * 1024,   // 50MB
            'document' => 10 * 1024 * 1024 // 10MB
        ];
        
        if ($file->getSize() > $sizeLimits[$type]) {
            abort(422, "File size exceeds limit for {$type}");
        }
    }
}