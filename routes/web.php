<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\FileUploadController;
use App\Http\Controllers\AuthController;

// Authentication routes
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register']);
Route::post('/demo/transfer', [DocumentController::class, 'transferDemo'])->middleware('auth');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Main route - dashboard for authenticated users, demo for guests
Route::get('/', function() {
    return auth()->check() ? app(DocumentController::class)->dashboard() : redirect()->route('demo');
})->name('home');

// Documents route
Route::get('/documents', [DocumentController::class, 'index'])->middleware('auth')->name('documents.index');

// Demo route for non-logged-in users
Route::get('/demo', [DocumentController::class, 'demo'])->middleware('guest')->name('demo');

// Collaboration routes (some public for invitations)
Route::get('/collaboration/accept/{token}', [\App\Http\Controllers\CollaborationController::class, 'accept'])->name('collaboration.accept');
Route::get('/collaboration/decline/{token}', [\App\Http\Controllers\CollaborationController::class, 'decline'])->name('collaboration.decline');
Route::get('/collaboration/unsubscribe/{document}/{email}', [\App\Http\Controllers\CollaborationController::class, 'unsubscribe'])->name('collaboration.unsubscribe');

// Protected routes
Route::middleware('auth')->group(function () {
    // Collaboration management
    Route::post('/documents/{document}/invite', [\App\Http\Controllers\CollaborationController::class, 'invite'])->name('documents.invite');
    // Search route first to avoid conflicts
    Route::get('/documents/search', [DocumentController::class, 'search'])->name('documents.search');
    
    // ID-based document routes (must come before slug-based routes)
    Route::get('/documents/{documentId}/timeline', [DocumentController::class, 'getTimelineById'])->where('documentId', '[0-9]+')->name('documents.timeline.id');
    Route::post('/documents/{documentId}/update', [DocumentController::class, 'updateData'])->where('documentId', '[0-9]+')->name('documents.update.data');
    Route::get('/documents/{documentId}/data', [DocumentController::class, 'getData'])->where('documentId', '[0-9]+')->name('documents.get.data.id');
    Route::post('/documents/{documentId}/public', [DocumentController::class, 'togglePublic'])->where('documentId', '[0-9]+')->name('documents.toggle.public.id');
    Route::delete('/documents/{documentId}', [DocumentController::class, 'destroy'])->where('documentId', '[0-9]+')->name('documents.destroy.id');
    
    // Document routes (excluding index which is now separate)
    Route::resource('documents', DocumentController::class)->except(['index', 'show', 'destroy']);
    Route::get('/documents/create', [DocumentController::class, 'create'])->name('documents.create');
    Route::post('/documents', [DocumentController::class, 'store'])->name('documents.store');
    // Collaborator routes with ID-based routing
    Route::post('/documents/{documentId}/collaborators', [DocumentController::class, 'addCollaborator'])->where('documentId', '[0-9]+')->name('documents.collaborators.add.id');
    Route::get('/documents/{documentId}/collaborators', [DocumentController::class, 'getCollaborators'])->where('documentId', '[0-9]+')->name('documents.collaborators.get.id');
    Route::delete('/documents/{documentId}/collaborators/{collaboratorId}', [DocumentController::class, 'removeCollaborator'])->where('documentId', '[0-9]+')->name('documents.collaborators.remove.id');
    Route::post('/documents/{documentId}/activity', [DocumentController::class, 'updateActivity'])->where('documentId', '[0-9]+')->name('documents.activity.update');
    Route::get('/documents/{documentId}/activity', [DocumentController::class, 'getActivity'])->where('documentId', '[0-9]+')->name('documents.activity.get');
    
    // Real-time collaboration routes
    Route::post('/documents/{documentId}/broadcast', [DocumentController::class, 'broadcastChange'])->where('documentId', '[0-9]+')->name('documents.broadcast');
    Route::get('/documents/{documentId}/changes', [DocumentController::class, 'getChanges'])->where('documentId', '[0-9]+')->name('documents.changes');
    
    // Database broadcasting routes (cPanel compatible)
    Route::get('/documents/{documentId}/events', [DocumentController::class, 'getEvents'])->where('documentId', '[0-9]+')->name('documents.events');
    Route::post('/documents/{documentId}/broadcast-event', [DocumentController::class, 'broadcastEvent'])->where('documentId', '[0-9]+')->name('documents.broadcast.event');
    Route::get('/documents/{document}/timeline', [DocumentController::class, 'getTimeline'])->name('documents.timeline');
    
    // Profile routes
    Route::get('/profile', [DocumentController::class, 'profile'])->name('profile');
    Route::post('/profile/update', [DocumentController::class, 'updateProfile'])->name('profile.update');
    
    // Comment routes
    Route::resource('comments', CommentController::class)->except(['index', 'show']);
    Route::post('/comments/{comment}/resolve', [CommentController::class, 'resolve'])->name('comments.resolve');
    Route::post('/comments/{comment}/unresolve', [CommentController::class, 'unresolve'])->name('comments.unresolve');
    
    // File upload routes
    Route::post('/upload/image', [FileUploadController::class, 'uploadImage'])->name('upload.image');
    Route::post('/upload/video', [FileUploadController::class, 'uploadVideo'])->name('upload.video');
    Route::post('/upload/pdf', [FileUploadController::class, 'uploadPdf'])->name('upload.pdf');
    Route::delete('/files/{fileUpload}', [FileUploadController::class, 'destroy'])->name('files.destroy');
    
    // Media upload routes
    Route::post('/media/upload', [\App\Http\Controllers\MediaUploadController::class, 'upload'])->name('media.upload');
    Route::post('/media/upload-base64', [\App\Http\Controllers\MediaController::class, 'uploadBase64'])->name('media.upload.base64');
    

});

// Public document view (can be accessed without auth if document is public)
Route::get('/d/{document:slug}', [DocumentController::class, 'show'])->name('documents.show');

// Demo document routes
Route::post('/demo/update', [DocumentController::class, 'demoUpdate'])->name('demo.update');
Route::get('/demo/data', [DocumentController::class, 'demoData'])->name('demo.data');
Route::post('/demo/transfer', [DocumentController::class, 'transferDemo'])->name('demo.transfer');
Route::get('/documents/{document}/data', [DocumentController::class, 'getData'])->name('documents.get.data');
Route::get('/documents/{document}/comments', [CommentController::class, 'index'])->name('documents.comments');
Route::get('/documents/{document}/files', [FileUploadController::class, 'getDocumentFiles'])->name('documents.files');
Route::get('/documents/{document}/collaborators', [DocumentController::class, 'getCollaboratorsBySlug'])->name('documents.collaborators.get.public');
Route::get('/documents/{document}/timeline', [DocumentController::class, 'getTimeline'])->name('documents.timeline.public');
Route::get('/documents/{document}/export/png', [DocumentController::class, 'exportPNG'])->name('documents.export.png');
Route::get('/documents/{document}/export/pdf', [DocumentController::class, 'exportPDF'])->name('documents.export.pdf');
Route::get('/timeline', [DocumentController::class, 'timeline'])->name('timeline');

// 404 fallback - must be last
Route::fallback(function () {
    if (auth()->check()) {
        return redirect('/documents');
    }
    return redirect('/');
});