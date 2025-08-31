<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MediaController extends Controller
{
    public function upload(Request $request)
    {
        $request->validate([
            'file' => 'required|file|max:10240', // 10MB max
            'type' => 'required|in:image,audio,video'
        ]);

        try {
            $file = $request->file('file');
            $type = $request->input('type');
            
            // Generate unique filename
            $filename = Str::uuid() . '.' . $file->getClientOriginalExtension();
            $path = "media/{$type}s/" . $filename;
            
            // Store file
            Storage::disk('public')->put($path, file_get_contents($file));
            
            return response()->json([
                'success' => true,
                'url' => Storage::disk('public')->url($path),
                'path' => $path,
                'filename' => $file->getClientOriginalName(),
                'size' => $file->getSize(),
                'type' => $file->getMimeType()
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Failed to upload file: ' . $e->getMessage()
            ], 500);
        }
    }

    public function uploadBase64(Request $request)
    {
        $request->validate([
            'data' => 'required|string',
            'type' => 'required|in:image,audio,video',
            'filename' => 'nullable|string'
        ]);

        try {
            $data = $request->input('data');
            $type = $request->input('type');
            $filename = $request->input('filename', 'file');
            
            // Extract base64 data
            if (preg_match('/^data:([^;]+);base64,(.+)$/', $data, $matches)) {
                $mimeType = $matches[1];
                $base64Data = $matches[2];
                
                // Get file extension from mime type
                $extension = $this->getExtensionFromMimeType($mimeType);
                
                // Generate unique filename
                $uniqueFilename = Str::uuid() . '.' . $extension;
                $path = "media/{$type}s/" . $uniqueFilename;
                
                // Decode and store
                $fileData = base64_decode($base64Data);
                Storage::disk('public')->put($path, $fileData);
                
                return response()->json([
                    'success' => true,
                    'url' => Storage::disk('public')->url($path),
                    'path' => $path,
                    'filename' => $filename,
                    'size' => strlen($fileData),
                    'type' => $mimeType
                ]);
            }
            
            throw new \Exception('Invalid base64 data format');
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Failed to process base64 data: ' . $e->getMessage()
            ], 500);
        }
    }

    private function getExtensionFromMimeType($mimeType)
    {
        $extensions = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
            'audio/wav' => 'wav',
            'audio/mp3' => 'mp3',
            'audio/mpeg' => 'mp3',
            'audio/ogg' => 'ogg',
            'video/mp4' => 'mp4',
            'video/webm' => 'webm',
            'video/ogg' => 'ogv'
        ];
        
        return $extensions[$mimeType] ?? 'bin';
    }
}