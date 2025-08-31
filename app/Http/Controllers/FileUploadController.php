<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use App\Models\FileUpload;
use App\Models\Document;

class FileUploadController extends Controller
{


    public function uploadImage(Request $request)
    {
        $request->validate([
            'image' => 'required|image|mimes:jpeg,png,jpg,gif,svg|max:3072', // 3MB max
            'document_id' => 'required|exists:documents,id'
        ]);

        return $this->handleFileUpload($request, 'image', 'image');
    }

    public function uploadVideo(Request $request)
    {
        $request->validate([
            'video' => 'required|mimes:mp4,avi,mov,wmv,flv|max:102400', // 100MB max
            'document_id' => 'required|exists:documents,id'
        ]);

        return $this->handleFileUpload($request, 'video', 'video');
    }

    public function uploadPdf(Request $request)
    {
        $request->validate([
            'pdf' => 'required|mimes:pdf|max:102400', // 100MB max
            'document_id' => 'required|exists:documents,id'
        ]);

        return $this->handleFileUpload($request, 'pdf', 'pdf');
    }

    private function handleFileUpload(Request $request, $fileKey, $fileType)
    {
        $document = Document::findOrFail($request->document_id);
        
        if (!$this->userCanEdit($document)) {
            abort(403, 'You do not have permission to upload files to this document.');
        }

        $file = $request->file($fileKey);
        $originalName = $file->getClientOriginalName();
        $filename = time() . '_' . $originalName;
        
        $path = $file->storeAs('uploads', $filename, 'public');
        
        // Generate thumbnail for images
        $thumbnailPath = null;
        if ($fileType === 'image') {
            $thumbnailPath = $this->generateThumbnail($path);
        }
        
        $fileUpload = FileUpload::create([
            'document_id' => $document->id,
            'user_id' => Auth::id(),
            'filename' => $filename,
            'original_name' => $originalName,
            'file_type' => $fileType,
            'file_size' => $file->getSize(),
            'file_path' => $path,
            'thumbnail_path' => $thumbnailPath
        ]);

        return response()->json([
            'success' => true,
            'file' => $fileUpload,
            'url' => Storage::url($path),
            'thumbnail' => $thumbnailPath ? Storage::url($thumbnailPath) : null,
            'preview' => $this->getFilePreview($fileUpload)
        ]);
    }

    private function generateThumbnail($imagePath)
    {
        try {
            $fullPath = storage_path('app/public/' . $imagePath);
            $thumbnailPath = 'thumbnails/' . basename($imagePath);
            $thumbnailFullPath = storage_path('app/public/' . $thumbnailPath);
            
            if (!file_exists(dirname($thumbnailFullPath))) {
                mkdir(dirname($thumbnailFullPath), 0755, true);
            }
            
            $imageInfo = getimagesize($fullPath);
            if (!$imageInfo) return null;
            
            $image = imagecreatefromstring(file_get_contents($fullPath));
            $width = imagesx($image);
            $height = imagesy($image);
            
            $thumbWidth = 200;
            $thumbHeight = ($height / $width) * $thumbWidth;
            
            $thumbnail = imagecreatetruecolor($thumbWidth, $thumbHeight);
            imagecopyresampled($thumbnail, $image, 0, 0, 0, 0, $thumbWidth, $thumbHeight, $width, $height);
            
            imagejpeg($thumbnail, $thumbnailFullPath, 80);
            imagedestroy($image);
            imagedestroy($thumbnail);
            
            return $thumbnailPath;
        } catch (\Exception $e) {
            return null;
        }
    }

    private function getFilePreview($fileUpload)
    {
        return [
            'type' => $fileUpload->file_type,
            'size' => $this->formatFileSize($fileUpload->file_size),
            'icon' => $this->getFileIcon($fileUpload->file_type),
            'canPreview' => in_array($fileUpload->file_type, ['image', 'pdf'])
        ];
    }

    private function formatFileSize($bytes)
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= pow(1024, $pow);
        return round($bytes, 2) . ' ' . $units[$pow];
    }

    private function getFileIcon($fileType)
    {
        return match($fileType) {
            'image' => 'fas fa-image',
            'video' => 'fas fa-video',
            'pdf' => 'fas fa-file-pdf',
            default => 'fas fa-file'
        };
    }

    public function destroy(FileUpload $fileUpload)
    {
        $document = $fileUpload->document;
        
        // Only file uploader or document owner can delete files
        if ($fileUpload->user_id !== Auth::id() && $document->owner_id !== Auth::id()) {
            abort(403, 'You do not have permission to delete this file.');
        }

        // Delete file from storage
        Storage::disk('public')->delete($fileUpload->file_path);
        
        // Delete record
        $fileUpload->delete();

        if (request()->expectsJson()) {
            return response()->json(['message' => 'File deleted successfully.']);
        }

        return back()->with('success', 'File deleted successfully.');
    }

    public function getDocumentFiles(Document $document)
    {
        if (!$this->userCanAccess($document)) {
            abort(403, 'You do not have access to this document.');
        }

        $files = $document->fileUploads()
            ->with('user')
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($file) {
                return [
                    'id' => $file->id,
                    'filename' => $file->filename,
                    'original_name' => $file->original_name,
                    'file_type' => $file->file_type,
                    'file_size' => $file->file_size,
                    'url' => Storage::url($file->file_path),
                    'uploaded_by' => $file->user->name,
                    'uploaded_at' => $file->created_at->diffForHumans()
                ];
            });

        return response()->json($files);
    }

    private function userCanAccess(Document $document)
    {
        if ($document->is_public) {
            return true;
        }

        $user = Auth::user();
        return $document->owner_id === $user->id || 
               $document->collaborators()->where('user_id', $user->id)->exists();
    }

    private function userCanEdit(Document $document)
    {
        $user = Auth::user();
        
        if ($document->owner_id === $user->id) {
            return true;
        }

        $collaboration = $document->collaborators()
            ->where('user_id', $user->id)
            ->first();

        return $collaboration && in_array($collaboration->pivot->permission, ['edit', 'admin']);
    }
}
