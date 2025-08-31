<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Document;
use App\Models\User;
use App\Models\DocumentCollaborator;
use App\Services\CollaborationNotificationService;
use Illuminate\Support\Facades\Storage;

class DocumentController extends Controller
{


    public function dashboard()
    {
        $user = Auth::user();
        if (!$user) return redirect()->route('demo');
        
        $stats = [
            'total_documents' => $user->documents()->count(),
            'collaborated_documents' => $user->collaboratedDocuments()->count(),
            'total_blocks' => $user->documents()->get()->sum(function($doc) {
                return count($doc->data['blocks'] ?? []);
            }),
            'recent_documents' => $user->documents()->latest()->limit(5)->get(),
            'storage_used' => $user->documents()->sum('size_bytes'),
            'comments_count' => \App\Models\Comment::whereHas('document', function($q) use ($user) {
                $q->where('owner_id', $user->id);
            })->count()
        ];
        
        return view('dashboard', compact('stats'));
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        
        if (!$user) {
            return redirect()->route('demo');
        }

        $search = $request->get('search');
        $ownDocuments = $user->documents();
        $collaboratedDocuments = $user->collaboratedDocuments();
        
        if ($search) {
            $ownDocuments->where(function($query) use ($search) {
                $query->where('title', 'like', "%{$search}%")
                      ->orWhere('data', 'like', "%{$search}%");
            });
            $collaboratedDocuments->where(function($query) use ($search) {
                $query->where('title', 'like', "%{$search}%")
                      ->orWhere('data', 'like', "%{$search}%");
            });
        }
        
        $ownDocuments = $ownDocuments->latest()->get()->map(function($doc) {
            $doc->is_shared = false;
            return $doc;
        });
        $collaboratedDocuments = $collaboratedDocuments->latest()->get()->map(function($doc) {
            $doc->is_shared = true;
            return $doc;
        });
        
        if ($request->expectsJson()) {
            return response()->json([
                'own' => $ownDocuments,
                'collaborated' => $collaboratedDocuments
            ]);
        }
        
        $documents = $ownDocuments->merge($collaboratedDocuments)->sortByDesc('updated_at');
        return view('documents.index', compact('documents'));
    }

    public function search(Request $request)
    {
        $query = $request->get('q');
        if (!$query) {
            return response()->json([]);
        }
        
        $user = Auth::user();
        $documents = Document::where(function($q) use ($user) {
            $q->where('owner_id', $user->id)
              ->orWhereHas('collaborators', function($q) use ($user) {
                  $q->where('user_id', $user->id);
              });
        })
        ->where(function($q) use ($query) {
            $q->where('title', 'like', "%{$query}%")
              ->orWhere('data', 'like', "%{$query}%");
        })
        ->select('id', 'title', 'slug', 'updated_at')
        ->limit(10)
        ->get();
        
        return response()->json($documents);
    }
    
    public function profile()
    {
        $user = Auth::user();
        $documents = $user->documents()->latest()->get();
        $collaboratedDocuments = $user->collaboratedDocuments()->latest()->get();
        
        return view('profile.index', compact('user', 'documents', 'collaboratedDocuments'));
    }
    
    public function updateProfile(Request $request)
    {
        $rules = [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . Auth::id(),
            'phone' => 'nullable|string|max:20',
            'avatar' => 'nullable|image|max:2048'
        ];
        
        if ($request->filled('current_password')) {
            $rules['current_password'] = 'required|string';
            $rules['password'] = 'required|string|min:8|confirmed';
        }
        
        $request->validate($rules);
        
        $user = Auth::user();
        
        // Verify current password if changing password
        if ($request->filled('current_password')) {
            if (!\Hash::check($request->current_password, $user->password)) {
                return response()->json(['success' => false, 'message' => 'Current password is incorrect']);
            }
            $user->password = \Hash::make($request->password);
        }
        
        $user->name = $request->name;
        $user->email = $request->email;
        $user->phone = $request->phone;
        
        if ($request->hasFile('avatar')) {
            $path = $request->file('avatar')->store('avatars', 'public');
            $user->avatar = $path;
        }
        
        $user->save();
        
        return response()->json(['success' => true, 'message' => 'Profile updated successfully']);
    }

    public function create()
    {
        return view('documents.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'is_public' => 'boolean'
        ]);

        $data = [
            'blocks' => [],
            'groups' => [],
            'connections' => [],
            'settings' => [
                'theme' => 'white',
                'showGrid' => false,
                'autoSave' => true
            ]
        ];
        
        $document = Document::create([
            'title' => $request->title,
            'owner_id' => Auth::id(),
            'data' => $data,
            'is_public' => $request->boolean('is_public'),
            'size_bytes' => strlen(json_encode($data))
        ]);
        
        // Log activity
        $activity = \App\Models\Activity::create([
            'user_id' => Auth::id(),
            'document_id' => $document->id,
            'action' => 'document_created',
            'description' => 'Created new document: ' . $document->title,
            'metadata' => ['title' => $document->title],
            'is_important' => CollaborationNotificationService::markAsImportant('document_created')
        ]);
        
        CollaborationNotificationService::notifyCollaborators($document, $activity);

        return redirect()->route('documents.show', $document->slug);
    }

    public function show(Document $document)
    {
        // Check if document exists and user has access
        if (!$document->exists || !$this->userCanAccess($document)) {
            // Try to find document by old slug
            $oldSlugRecord = \App\Models\DocumentSlugHistory::where('old_slug', request()->route('document'))
                ->with('document')
                ->latest('changed_at')
                ->first();
                
            if ($oldSlugRecord && $this->userCanAccess($oldSlugRecord->document)) {
                return redirect()->route('documents.show', $oldSlugRecord->document->slug)
                    ->with('info', 'Document was renamed. You have been redirected to the current version.');
            }
            
            if (!Auth::check()) {
                return redirect()->route('login');
            }
            return redirect()->route('documents.index')->with('error', 'Document not found or access denied.');
        }

        $user = Auth::user();
        $documents = $user ? $user->documents()->latest()->get()->map(function($doc) {
            $doc->is_shared = false;
            return $doc;
        }) : collect();
        $collaboratedDocuments = $user ? $user->collaboratedDocuments()->latest()->get()->map(function($doc) {
            $doc->is_shared = true;
            return $doc;
        }) : collect();
        
        // Ensure document has proper structure
        if (!$document->data) {
            $document->data = ['blocks' => [], 'groups' => [], 'connections' => []];
            $document->save();
        }
        
        // Add max_collaborators if not set
        if (!isset($document->max_collaborators)) {
            $document->max_collaborators = 10;
        }
        
        $canEdit = $this->userCanEdit($document);
        $canComment = $this->userCanComment($document);
        return view('whiteboard.app', compact('document', 'documents', 'collaboratedDocuments', 'canEdit', 'canComment'));
    }

    public function edit(Document $document)
    {
        if (!$this->userCanEdit($document)) {
            abort(403, 'You do not have permission to edit this document.');
        }

        return view('documents.edit', compact('document'));
    }

    public function update(Request $request, Document $document)
    {
        if (!$this->userCanEdit($document)) {
            return response()->json(['success' => false, 'error' => 'Unauthorized'], 403);
        }

        $request->validate([
            'title' => 'sometimes|string|max:255',
            'data' => 'sometimes|array',
            'is_public' => 'sometimes|boolean'
        ]);

        if ($request->has('title')) {
            $document->title = $request->title;
            
            // Generate unique slug
            $baseSlug = \Str::slug($request->title);
            $slug = $baseSlug;
            $counter = 1;
            
            while (Document::where('slug', $slug)->where('id', '!=', $document->id)->exists()) {
                $slug = $baseSlug . '-' . $counter;
                $counter++;
            }
            
            $document->slug = $slug;
        }

        if ($request->has('data')) {
            $document->data = $request->data;
        }
        
        if ($request->has('is_public')) {
            $document->is_public = $request->boolean('is_public');
        }

        // Broadcast slug change before saving if slug will change
        $oldSlug = null;
        if ($request->has('title') && $document->slug !== $document->getOriginal('slug')) {
            $oldSlug = $document->getOriginal('slug');
        }
        
        $document->save();

        // Broadcast after save only if slug actually changed
        if ($oldSlug && $document->slug !== $oldSlug) {
            $this->broadcastSlugChange($document->id, $oldSlug, $document->slug);
        }
        
        return response()->json([
            'success' => true,
            'slug' => $document->slug,
            'message' => 'Document updated successfully',
            'redirect_url' => route('documents.show', $document->slug)
        ]);
    }

    public function destroy($documentId)
    {
        try {
            $document = Document::findOrFail($documentId);
            
            if ($document->owner_id !== Auth::id()) {
                return response()->json(['success' => false, 'error' => 'You can only delete your own documents.'], 403);
            }

            $title = $document->title;
            
            // Log activity before deletion
            $activity = \App\Models\Activity::create([
                'user_id' => Auth::id(),
                'document_id' => $document->id,
                'action' => 'document_deleted',
                'description' => 'Deleted document: ' . $title,
                'metadata' => ['title' => $title, 'blocks_count' => count($document->data['blocks'] ?? [])],
                'is_important' => CollaborationNotificationService::markAsImportant('document_deleted')
            ]);
            
            CollaborationNotificationService::notifyCollaborators($document, $activity);
            
            $document->delete();
            
            return response()->json([
                'success' => true, 
                'message' => "Document '{$title}' deleted successfully.",
                'redirect' => route('documents.index')
            ]);
        } catch (\Exception $e) {
            \Log::error('Document deletion error: ' . $e->getMessage());
            return response()->json(['success' => false, 'error' => 'Failed to delete document.'], 500);
        }
    }

    public function updateData(Request $request, $documentId)
    {
        $document = Document::findOrFail($documentId);
        
        if (!$this->userCanEdit($document)) {
            return response()->json([
                'success' => false,
                'error' => 'You do not have permission to edit this document'
            ], 403);
        }

        try {
            $request->validate([
                'data' => 'required|array'
            ]);

            $data = $request->data;
            
            // Process blocks and handle large media files
            if (isset($data['blocks'])) {
                foreach ($data['blocks'] as $index => $block) {
                    // Ensure blocks have proper positioning data
                    if (!isset($block['x'])) $data['blocks'][$index]['x'] = 0;
                    if (!isset($block['y'])) $data['blocks'][$index]['y'] = 0;
                    if (!isset($block['width'])) $data['blocks'][$index]['width'] = 200;
                    if (!isset($block['height'])) $data['blocks'][$index]['height'] = 100;
                    if (!isset($block['zIndex'])) $data['blocks'][$index]['zIndex'] = 10;
                    
                    // Handle large base64 media data
                    if (in_array($block['type'], ['image', 'audio', 'video']) && isset($block['src'])) {
                        $src = $block['src'];
                        
                        // Check if it's base64 data and larger than 100KB
                        if (strpos($src, 'data:') === 0 && strlen($src) > 100000) {
                            try {
                                $mediaController = new \App\Http\Controllers\MediaController();
                                $uploadRequest = new \Illuminate\Http\Request();
                                $uploadRequest->merge([
                                    'data' => $src,
                                    'type' => $block['type'],
                                    'filename' => $block['fileName'] ?? 'media_file'
                                ]);
                                
                                $response = $mediaController->uploadBase64($uploadRequest);
                                $responseData = json_decode($response->getContent(), true);
                                
                                if ($responseData['success']) {
                                    $data['blocks'][$index]['src'] = $responseData['url'];
                                    $data['blocks'][$index]['fileName'] = $responseData['filename'];
                                    $data['blocks'][$index]['fileSize'] = $responseData['size'];
                                    $data['blocks'][$index]['mimeType'] = $responseData['type'];
                                }
                            } catch (\Exception $e) {
                                \Log::warning('Failed to convert base64 media to file: ' . $e->getMessage());
                                // Keep original data if conversion fails
                            }
                        }
                    }
                }
            }

            $oldData = $document->data;
            $document->data = $data;
            $document->calculateSize();
            $document->save();
            
            // Determine if this is a major change
            $oldBlockCount = count($oldData['blocks'] ?? []);
            $newBlockCount = count($data['blocks'] ?? []);
            $isMajorChange = abs($newBlockCount - $oldBlockCount) > max(1, $oldBlockCount * 0.5);
            
            // Log activity
            $activity = \App\Models\Activity::create([
                'user_id' => auth()->id(),
                'document_id' => $document->id,
                'action' => $isMajorChange ? 'major_content_change' : 'document_updated',
                'description' => $isMajorChange ? 'Made major changes to document content' : 'Updated document content',
                'metadata' => ['blocks_count' => $newBlockCount, 'blocks_added' => $newBlockCount - $oldBlockCount],
                'is_important' => $isMajorChange || CollaborationNotificationService::markAsImportant('document_updated')
            ]);
            
            if ($isMajorChange) {
                CollaborationNotificationService::notifyCollaborators($document, $activity);
            }
            
            return response()->json([
                'success' => true,
                'message' => 'Document saved successfully',
                'timestamp' => now()->toISOString(),
                'size' => $document->formatted_size
            ]);
        } catch (\Exception $e) {
            \Log::error('Document save error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => 'Failed to save document: ' . $e->getMessage()
            ], 500);
        }
    }

    public function getData($documentId)
    {
        $document = Document::findOrFail($documentId);
        
        if (!$this->userCanAccess($document)) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        return response()->json([
            'data' => $document->data,
            'meta' => [
                'title' => $document->title,
                'slug' => $document->slug,
                'owner' => $document->owner->name,
                'updated_at' => $document->updated_at,
                'collaborators_count' => $document->collaborators()->count(),
                'is_public' => $document->is_public
            ]
        ]);
    }
    
    public function getTimeline(Document $document)
    {
        if (!$this->userCanAccess($document)) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }
        
        return $this->generateTimeline($document);
    }
    
    public function getTimelineById($documentId)
    {
        $document = Document::findOrFail($documentId);
        
        if (!$this->userCanAccess($document)) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }
        
        return $this->generateTimeline($document);
    }
    
    private function generateTimeline(Document $document)
    {
        $blocks = $document->data['blocks'] ?? [];
        $timeline = [];
        
        foreach ($blocks as $block) {
            $timeline[] = [
                'id' => $block['id'],
                'type' => $block['type'],
                'title' => $this->getBlockTitle($block),
                'x' => $block['x'] ?? 0,
                'y' => $block['y'] ?? 0,
                'thumbnail' => $this->generateBlockThumbnail($block)
            ];
        }
        
        usort($timeline, function($a, $b) {
            if ($a['y'] === $b['y']) {
                return $a['x'] <=> $b['x'];
            }
            return $a['y'] <=> $b['y'];
        });
        
        $page = request('page', 1);
        $perPage = 10;
        $total = count($timeline);
        $offset = ($page - 1) * $perPage;
        $items = array_slice($timeline, $offset, $perPage);
        
        return response()->json([
            'data' => $items,
            'current_page' => $page,
            'per_page' => $perPage,
            'total' => $total,
            'last_page' => ceil($total / $perPage)
        ]);
    }
    
    private function getBlockTitle($block)
    {
        switch ($block['type']) {
            case 'heading':
                return $block['content'] ?? 'Heading';
            case 'text':
            case 'paragraph':
                return substr($block['content'] ?? 'Text', 0, 50) . (strlen($block['content'] ?? '') > 50 ? '...' : '');
            case 'table':
                return 'Table (' . count($block['data'] ?? []) . ' rows)';
            case 'list':
                return 'List (' . count($block['items'] ?? []) . ' items)';
            case 'image':
                return $block['alt'] ?? 'Image';
            case 'link':
                return $block['title'] ?? $block['url'] ?? 'Link';
            case 'code':
                return 'Code (' . ($block['language'] ?? 'text') . ')';
            case 'audio':
                return $block['title'] ?? 'Audio';
            case 'video':
                return $block['title'] ?? 'Video';
            default:
                return ucfirst($block['type']);
        }
    }
    
    private function generateBlockThumbnail($block)
    {
        // Generate simple text-based thumbnail
        switch ($block['type']) {
            case 'heading':
                return '# ' . substr($block['content'] ?? '', 0, 20);
            case 'text':
            case 'paragraph':
                return substr($block['content'] ?? '', 0, 30);
            case 'table':
                return '📊 Table';
            case 'list':
                return '• List';
            case 'image':
                return '🖼️ Image';
            case 'link':
                return '🔗 Link';
            case 'code':
                return '</> Code';
            case 'audio':
                return '🎵 Audio';
            case 'video':
                return '🎬 Video';
            default:
                return '📄 Block';
        }
    }

    public function addCollaborator(Request $request, $documentId)
    {
        $document = Document::findOrFail($documentId);
        
        if ($document->owner_id !== Auth::id()) {
            return response()->json(['error' => 'Only the document owner can add collaborators.'], 403);
        }

        $maxCollaborators = $document->max_collaborators ?? 10;
        $currentCount = DocumentCollaborator::where('document_id', $document->id)
            ->where('status', 'accepted')
            ->count();
            
        if ($currentCount >= $maxCollaborators) {
            return response()->json(['error' => "Maximum {$maxCollaborators} collaborators allowed per document."], 400);
        }

        $request->validate([
            'email' => 'required|email',
            'permission' => 'required|in:view,edit,admin'
        ]);

        $existing = DocumentCollaborator::where('document_id', $document->id)
            ->where('email', $request->email)
            ->first();
            
        if ($existing) {
            return response()->json(['error' => 'User already invited or is a collaborator.'], 400);
        }

        if ($request->email === $document->owner->email) {
            return response()->json(['error' => 'Cannot add document owner as collaborator.'], 400);
        }

        return app(\App\Http\Controllers\CollaborationController::class)->invite($request, $document);
    }

    public function removeCollaborator($documentId, $collaboratorId)
    {
        $document = Document::findOrFail($documentId);
        
        if ($document->owner_id !== Auth::id()) {
            return response()->json(['error' => 'Only the document owner can remove collaborators.'], 403);
        }

        $collaboration = DocumentCollaborator::where('document_id', $document->id)
            ->where('id', $collaboratorId)
            ->first();
            
        if ($collaboration) {
            $collaboration->delete();
            return response()->json(['success' => true, 'message' => 'Collaborator removed successfully.']);
        }
        
        return response()->json(['error' => 'Collaborator not found.'], 404);
    }
    
    public function getCollaboratorsBySlug(Document $document)
    {
        if (!$this->userCanAccess($document)) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }
        
        $collaborations = DocumentCollaborator::where('document_id', $document->id)
            ->with('user')
            ->get()
            ->map(function($collaboration) use ($document) {
                $isOnline = $collaboration->last_activity_at && 
                           $collaboration->last_activity_at->gt(now()->subMinutes(5));
                           
                return [
                    'id' => $collaboration->id,
                    'user_id' => $collaboration->user_id,
                    'name' => $collaboration->user ? $collaboration->user->name : 'Pending User',
                    'email' => $collaboration->email,
                    'permission' => $collaboration->permission,
                    'status' => $collaboration->status,
                    'invited_at' => $collaboration->invited_at,
                    'last_activity_at' => $collaboration->last_activity_at,
                    'is_online' => $isOnline,
                    'can_remove' => auth()->id() === $document->owner_id
                ];
            });
        
        $ownerOnline = auth()->id() === $document->owner_id;
        
        return response()->json([
            'owner' => [
                'id' => $document->owner->id,
                'name' => $document->owner->name,
                'email' => $document->owner->email,
                'permission' => 'owner',
                'is_online' => $ownerOnline
            ],
            'collaborators' => $collaborations,
            'max_collaborators' => $document->max_collaborators ?? 10,
            'current_count' => $collaborations->where('status', 'accepted')->count()
        ]);
    }
    
    public function updateActivity(Request $request, $documentId)
    {
        $document = Document::findOrFail($documentId);
        
        if (!$this->userCanAccess($document)) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }
        
        $user = Auth::user();
        
        if ($document->owner_id !== $user->id) {
            DocumentCollaborator::where('document_id', $document->id)
                ->where('user_id', $user->id)
                ->update(['last_activity_at' => now()]);
        }
        
        // Broadcast cursor movement via WebSocket
        if ($request->has('cursor_x') && $request->has('cursor_y')) {
            broadcast(new \App\Events\CursorMoved(
                $documentId,
                $user->id,
                $user->name,
                $request->input('cursor_x'),
                $request->input('cursor_y')
            ));
        }
        
        return response()->json(['success' => true]);
    }
    
    public function getActivity($documentId)
    {
        $document = Document::findOrFail($documentId);
        
        if (!$this->userCanAccess($document)) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }
        
        $currentUserId = Auth::id();
        $activities = [];
        
        $collaborators = DocumentCollaborator::where('document_id', $document->id)
            ->where('status', 'accepted')
            ->with('user')
            ->get();
            
        if ($document->owner_id !== $currentUserId) {
            $ownerActivity = \Cache::get("document_{$documentId}_activity_{$document->owner_id}");
            if ($ownerActivity) {
                $activities[] = $ownerActivity;
            }
        }
        
        foreach ($collaborators as $collab) {
            if ($collab->user_id !== $currentUserId) {
                $activity = \Cache::get("document_{$documentId}_activity_{$collab->user_id}");
                if ($activity) {
                    $activities[] = $activity;
                }
            }
        }
        
        return response()->json($activities);
    }
    
    public function broadcastChange(Request $request, $documentId)
    {
        try {
            $document = Document::findOrFail($documentId);
            
            // Check if user has edit access
            if (!$this->userCanEdit($document)) {
                return response()->json(['error' => 'Edit access denied'], 403);
            }
            
            $changeData = $request->validate([
                'type' => 'required|string',
                'data' => 'required|array',
                'timestamp' => 'required|integer',
                'user_id' => 'required|integer',
                'user_name' => 'required|string'
            ]);
            
            // Store change in cache for polling
            $cacheKey = "document_changes_{$documentId}";
            $changes = \Cache::get($cacheKey, []);
            
            $changes[] = $changeData;
            
            // Keep only last 100 changes
            if (count($changes) > 100) {
                $changes = array_slice($changes, -100);
            }
            
            \Cache::put($cacheKey, $changes, 300); // 5 minutes
            
            \Log::info('Change broadcasted', [
                'document_id' => $documentId,
                'change_type' => $changeData['type'],
                'user_id' => $changeData['user_id'],
                'total_changes' => count($changes)
            ]);
            
            return response()->json([
                'success' => true,
                'debug' => [
                    'changes_stored' => count($changes),
                    'change_type' => $changeData['type']
                ]
            ]);
            
        } catch (\Exception $e) {
            \Log::error('Broadcast change error: ' . $e->getMessage());
            return response()->json(['error' => 'Failed to broadcast change'], 500);
        }
    }
    
    public function getChanges(Request $request, $documentId)
    {
        try {
            $document = Document::findOrFail($documentId);
            
            // Check if user has access to this document
            if (!$this->userCanAccess($document)) {
                return response()->json(['error' => 'Access denied'], 403);
            }
            
            $cacheKey = "document_changes_{$documentId}";
            $allChanges = \Cache::get($cacheKey, []);
            
            // Get timestamp of last received change from client
            $lastTimestamp = $request->query('since', 0);
            
            // Filter changes newer than last timestamp and not from current user
            $currentUserId = auth()->id();
            $newChanges = array_filter($allChanges, function($change) use ($lastTimestamp, $currentUserId) {
                return $change['timestamp'] > $lastTimestamp && 
                       $change['user_id'] != $currentUserId;
            });
            
            // Remove slug_changed events after they're consumed to prevent loops
            $filteredChanges = array_filter($allChanges, function($change) {
                return $change['type'] !== 'slug_changed';
            });
            
            if (count($filteredChanges) !== count($allChanges)) {
                \Cache::put($cacheKey, $filteredChanges, 300);
            }
            
            $result = [
                'changes' => array_values($newChanges),
                'timestamp' => time() * 1000, // Current timestamp in milliseconds
                'debug' => [
                    'total_changes' => count($allChanges),
                    'filtered_changes' => count($newChanges),
                    'last_timestamp' => $lastTimestamp,
                    'current_user_id' => $currentUserId
                ]
            ];
            
            return response()->json($result);
            
        } catch (\Exception $e) {
            \Log::error('Get changes error: ' . $e->getMessage());
            return response()->json(['error' => 'Failed to get changes'], 500);
        }
    }
    
    public function getCollaborators($documentId)
    {
        $document = Document::findOrFail($documentId);
        
        if (!$this->userCanAccess($document)) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }
        
        $collaborations = DocumentCollaborator::where('document_id', $document->id)
            ->with('user')
            ->get()
            ->map(function($collaboration) use ($document) {
                $isOnline = $collaboration->last_activity_at && 
                           $collaboration->last_activity_at->gt(now()->subMinutes(5));
                           
                return [
                    'id' => $collaboration->id,
                    'user_id' => $collaboration->user_id,
                    'name' => $collaboration->user ? $collaboration->user->name : 'Pending User',
                    'email' => $collaboration->email,
                    'permission' => $collaboration->permission,
                    'status' => $collaboration->status,
                    'invited_at' => $collaboration->invited_at,
                    'last_activity_at' => $collaboration->last_activity_at,
                    'is_online' => $isOnline,
                    'can_remove' => auth()->id() === $document->owner_id
                ];
            });
        
        $ownerOnline = auth()->id() === $document->owner_id;
        
        return response()->json([
            'owner' => [
                'id' => $document->owner->id,
                'name' => $document->owner->name,
                'email' => $document->owner->email,
                'permission' => 'owner',
                'is_online' => $ownerOnline
            ],
            'collaborators' => $collaborations,
            'max_collaborators' => $document->max_collaborators ?? 10,
            'current_count' => $collaborations->where('status', 'accepted')->count()
        ]);
    }

    private function userCanAccess(Document $document)
    {
        if ($document->is_public) {
            return true;
        }

        if (!Auth::check()) {
            return false;
        }

        $user = Auth::user();
        
        if ($document->owner_id === $user->id) {
            return true;
        }

        // Check accepted collaborations only
        $collaboration = DocumentCollaborator::where('document_id', $document->id)
            ->where('user_id', $user->id)
            ->where('status', 'accepted')
            ->first();

        if ($collaboration) {
            $collaboration->update(['last_activity_at' => now()]);
            return true;
        }

        return false;
    }

    private function userCanComment(Document $document)
    {
        if (!Auth::check()) {
            return false;
        }

        $user = Auth::user();
        
        if ($document->owner_id === $user->id) {
            return true;
        }

        // Only accepted collaborators can comment
        return DocumentCollaborator::where('document_id', $document->id)
            ->where('user_id', $user->id)
            ->where('status', 'accepted')
            ->exists();
    }

    private function userCanEdit(Document $document)
    {
        if (!Auth::check()) {
            return false;
        }

        $user = Auth::user();
        
        if ($document->owner_id === $user->id) {
            return true;
        }

        // Check through DocumentCollaborator model for proper state management
        $collaboration = DocumentCollaborator::where('document_id', $document->id)
            ->where('user_id', $user->id)
            ->where('status', 'accepted')
            ->first();

        if (!$collaboration) {
            return false;
        }

        // Update last activity
        $collaboration->update(['last_activity_at' => now()]);

        return in_array($collaboration->permission, ['edit', 'admin']);
    }

    public function demo()
    {
        // Redirect logged-in users to their documents
        if (Auth::check()) {
            return redirect()->route('documents.index');
        }
        
        $demoDocument = (object) [
            'id' => 'demo',
            'title' => 'Demo Whiteboard',
            'slug' => 'demo',
            'owner_id' => null,
            'is_public' => true,
            'data' => ['blocks' => [], 'groups' => [], 'connections' => []],
            'collaborators' => collect(),
            'owner' => (object) ['name' => 'Demo User'],
            'formatted_size' => '0 B'
        ];
        
        // Create a single demo document for the sidebar
        $demoDocuments = collect([$demoDocument]);
        
        return view('whiteboard.app', [
            'document' => $demoDocument,
            'documents' => $demoDocuments,
            'collaboratedDocuments' => collect([]),
            'canEdit' => true,
            'isDemoMode' => true,
            'canComment' => false,
            'canInvite' => false,
            'canExport' => false,
            'demoDocumentCount' => 1,
            'maxDemoDocuments' => 1
        ]);
    }
    
    public function demoUpdate(Request $request)
    {
        // Validate the data structure
        $request->validate([
            'data' => 'required|array'
        ]);
        
        // Return success to allow localStorage persistence on frontend
        return response()->json([
            'success' => true,
            'message' => 'Demo changes saved locally',
            'timestamp' => now()->toISOString(),
            'demo' => true
        ]);
    }
    
    public function demoData()
    {
        // Return empty demo data
        return response()->json([
            'data' => ['blocks' => [], 'groups' => [], 'connections' => []],
            'meta' => [
                'title' => 'Demo Whiteboard',
                'slug' => 'demo',
                'owner' => 'Demo',
                'updated_at' => now(),
                'collaborators_count' => 0
            ]
        ]);
    }
    
    public function transferDemo(Request $request)
    {
        $request->validate([
            'data' => 'required|array'
        ]);
        
        $user = Auth::user();
        
        // Create a new document from demo data
        $document = Document::create([
            'title' => 'My Whiteboard (from Demo)',
            'owner_id' => $user->id,
            'data' => $request->data,
            'is_public' => false
        ]);
        
        return response()->json([
            'success' => true,
            'message' => 'Demo document saved successfully!',
            'document_url' => route('documents.show', $document->slug)
        ]);
    }
    
    public function togglePublic(Request $request, $documentId)
    {
        $document = Document::findOrFail($documentId);
        
        if ($document->owner_id !== Auth::id()) {
            return response()->json(['error' => 'Only the document owner can change public access.'], 403);
        }
        
        $request->validate([
            'public' => 'required|boolean'
        ]);
        
        $document->is_public = $request->boolean('public');
        $document->save();
        
        return response()->json([
            'success' => true,
            'message' => $document->is_public ? 'Document is now public' : 'Document is now private',
            'is_public' => $document->is_public
        ]);
    }
    
    private function createSampleDocument($user)
    {
        return Document::create([
            'title' => 'Welcome to Projex Whiteboard',
            'owner_id' => $user->id,
            'data' => [
                'blocks' => [
                    [
                        'id' => 'block-welcome-1',
                        'type' => 'heading',
                        'content' => '🎨 Welcome to Projex',
                        'level' => 1,
                        'x' => 300,
                        'y' => 150,
                        'width' => 400,
                        'height' => 80,
                        'zIndex' => 10
                    ],
                    [
                        'id' => 'block-welcome-2',
                        'type' => 'text',
                        'content' => 'Your modern collaborative whiteboard for teams',
                        'x' => 300,
                        'y' => 250,
                        'width' => 400,
                        'height' => 60,
                        'zIndex' => 11
                    ],
                    [
                        'id' => 'block-paragraph',
                        'type' => 'paragraph',
                        'content' => 'Create beautiful whiteboards with drag-and-drop blocks. Add text, images, tables, code snippets, and more. Connect blocks to show workflows and processes.',
                        'x' => 300,
                        'y' => 330,
                        'width' => 400,
                        'height' => 120,
                        'zIndex' => 12
                    ],
                    [
                        'id' => 'block-features',
                        'type' => 'list',
                        'items' => ['✨ Real-time collaboration', '🎯 Drag & drop blocks', '📊 Charts & tables', '🖼️ Images & drawings', '🔗 Links & embeds', '🎵 Audio & video'],
                        'listType' => 'ul',
                        'x' => 800,
                        'y' => 150,
                        'width' => 300,
                        'height' => 240,
                        'zIndex' => 13
                    ],
                    [
                        'id' => 'block-table',
                        'type' => 'table',
                        'data' => [
                            ['Feature', 'Status', 'Priority'],
                            ['Collaboration', '✅ Ready', 'High'],
                            ['Mobile Support', '🚧 In Progress', 'Medium'],
                            ['AI Integration', '📋 Planned', 'Low']
                        ],
                        'x' => 300,
                        'y' => 500,
                        'width' => 450,
                        'height' => 180,
                        'zIndex' => 14
                    ],
                    [
                        'id' => 'block-link',
                        'type' => 'link',
                        'title' => 'Visit Laravel Documentation',
                        'url' => 'https://laravel.com/docs',
                        'x' => 800,
                        'y' => 420,
                        'width' => 300,
                        'height' => 100,
                        'zIndex' => 15
                    ],
                    [
                        'id' => 'block-code',
                        'type' => 'code',
                        'content' => 'function createBlock(type, x, y) {\n    return {\n        id: generateId(),\n        type: type,\n        x: x,\n        y: y,\n        content: ""\n    };\n}',
                        'language' => 'javascript',
                        'x' => 1200,
                        'y' => 150,
                        'width' => 400,
                        'height' => 200,
                        'zIndex' => 16
                    ],
                    [
                        'id' => 'block-sticky',
                        'type' => 'text',
                        'content' => '💡 Pro tip: Right-click anywhere to add new blocks!',
                        'x' => 800,
                        'y' => 550,
                        'width' => 280,
                        'height' => 100,
                        'zIndex' => 17,
                        'style' => 'sticky-note'
                    ],
                    [
                        'id' => 'block-audio',
                        'type' => 'audio',
                        'title' => 'Sample Audio Note',
                        'x' => 1200,
                        'y' => 380,
                        'width' => 300,
                        'height' => 120,
                        'zIndex' => 18
                    ],
                    [
                        'id' => 'block-video',
                        'type' => 'video',
                        'title' => 'Demo Video',
                        'x' => 1200,
                        'y' => 520,
                        'width' => 300,
                        'height' => 200,
                        'zIndex' => 19
                    ]
                ],
                'groups' => [
                    [
                        'id' => 'group-welcome',
                        'name' => 'Welcome Section',
                        'blockIds' => ['block-welcome-1', 'block-welcome-2', 'block-paragraph'],
                        'color' => '#6366f1'
                    ],
                    [
                        'id' => 'group-media',
                        'name' => 'Media Blocks',
                        'blockIds' => ['block-audio', 'block-video'],
                        'color' => '#10b981'
                    ]
                ],
                'connections' => [
                    [
                        'id' => 'conn-1',
                        'fromBlockId' => 'block-welcome-2',
                        'toBlockId' => 'block-features',
                        'type' => 'arrow'
                    ],
                    [
                        'id' => 'conn-2',
                        'fromBlockId' => 'block-paragraph',
                        'toBlockId' => 'block-table',
                        'type' => 'arrow'
                    ],
                    [
                        'id' => 'conn-3',
                        'fromBlockId' => 'block-features',
                        'toBlockId' => 'block-code',
                        'type' => 'arrow'
                    ]
                ]
            ],
            'is_public' => false
        ]);
    }
    
    public function exportPNG($documentId)
    {
        $document = Document::findOrFail($documentId);
        $data = is_array($document->data) ? $document->data : json_decode($document->data, true) ?? [];
        
        $html = '<div style="background: white; padding: 50px; font-family: Arial;">';
        
        if (isset($data['blocks'])) {
            foreach ($data['blocks'] as $block) {
                $html .= '<div style="margin: 20px 0; padding: 15px; border: 1px solid #ddd; border-radius: 8px;">';
                $html .= '<h4>' . ucfirst($block['type']) . '</h4>';
                if (isset($block['content'])) {
                    $html .= '<p>' . htmlspecialchars($block['content']) . '</p>';
                }
                $html .= '</div>';
            }
        }
        
        $html .= '</div>';
        
        $filename = str_replace(' ', '_', $document->title) . '_' . time() . '.html';
        return response($html)->header('Content-Type', 'text/html')->header('Content-Disposition', 'attachment; filename="' . $filename . '"');
    }
    
    public function exportPDF($documentId)
    {
        $document = Document::with(['owner', 'collaborators'])->findOrFail($documentId);
        $data = is_array($document->data) ? $document->data : json_decode($document->data, true) ?? [];
        
        // Sort blocks by connections flow
        $blocks = $data['blocks'] ?? [];
        $connections = $data['connections'] ?? [];
        $sortedBlocks = $this->sortBlocksByFlow($blocks, $connections);
        
        $content = "# " . $document->title . "\n\n";
        $content .= "**Created:** " . $document->created_at->format('M j, Y g:i A') . "\n";
        $content .= "**Owner:** " . $document->owner->name . "\n";
        
        if ($document->collaborators->count() > 0) {
            $content .= "**Collaborators:** " . $document->collaborators->pluck('name')->join(', ') . "\n";
        }
        
        $content .= "\n---\n\n";
        
        foreach ($sortedBlocks as $index => $block) {
            $content .= "## " . ($index + 1) . ". " . ucfirst($block['type']) . "\n\n";
            
            if (isset($block['content']) && $block['content']) {
                $content .= $block['content'] . "\n\n";
            }
            
            if ($block['type'] === 'table' && isset($block['data'])) {
                foreach ($block['data'] as $row) {
                    $content .= "| " . implode(" | ", array_map('trim', $row)) . " |\n";
                }
                $content .= "\n";
            }
            
            if ($block['type'] === 'list' && isset($block['items'])) {
                foreach ($block['items'] as $item) {
                    $text = is_array($item) ? $item['text'] : $item;
                    $content .= "- " . $text . "\n";
                }
                $content .= "\n";
            }
            
            // Add comments
            if (isset($block['comments']) && count($block['comments']) > 0) {
                $content .= "**Comments:**\n";
                foreach ($block['comments'] as $comment) {
                    $status = isset($comment['resolved']) && $comment['resolved'] ? '[RESOLVED]' : '[OPEN]';
                    $content .= "- $status {$comment['author']}: {$comment['text']}\n";
                }
                $content .= "\n";
            }
            
            $content .= "---\n\n";
        }
        
        $pdf = \PDF::loadView('exports.pdf', compact('document', 'data', 'sortedBlocks'));
        $filename = str_replace(' ', '_', $document->title) . '_' . time() . '.pdf';
        return $pdf->download($filename);
    }
    
    private function sortBlocksByFlow($blocks, $connections)
    {
        if (empty($connections)) {
            return array_values($blocks);
        }
        
        $blockMap = [];
        foreach ($blocks as $block) {
            $blockMap[$block['id']] = $block;
        }
        
        $graph = [];
        foreach ($connections as $conn) {
            $graph[$conn['fromBlockId']][] = $conn['toBlockId'];
        }
        
        $visited = [];
        $result = [];
        
        foreach ($blocks as $block) {
            if (!isset($visited[$block['id']])) {
                $this->dfsSort($block['id'], $graph, $visited, $result, $blockMap);
            }
        }
        
        return array_reverse($result);
    }
    
    private function dfsSort($blockId, $graph, &$visited, &$result, $blockMap)
    {
        $visited[$blockId] = true;
        
        if (isset($graph[$blockId])) {
            foreach ($graph[$blockId] as $nextBlockId) {
                if (!isset($visited[$nextBlockId]) && isset($blockMap[$nextBlockId])) {
                    $this->dfsSort($nextBlockId, $graph, $visited, $result, $blockMap);
                }
            }
        }
        
        if (isset($blockMap[$blockId])) {
            $result[] = $blockMap[$blockId];
        }
    }
    
    public function timeline()
    {
        $activities = \App\Models\Activity::with(['user', 'document'])
            ->whereHas('document', function($query) {
                $query->where('owner_id', auth()->id())
                      ->orWhereHas('collaborators', function($q) {
                          $q->where('user_id', auth()->id());
                      });
            })
            ->latest()
            ->paginate(50);
            
        return view('timeline.index', compact('activities'));
    }
    
    public function getEvents(Request $request, $documentId)
    {
        $afterId = $request->get('after', 0);
        
        $events = \DB::table('broadcast_events')
            ->where('channel', "document.{$documentId}")
            ->where('id', '>', $afterId)
            ->orderBy('id')
            ->get();
            
        return response()->json($events);
    }
    
    public function broadcastEvent(Request $request, $documentId)
    {
        \DB::table('broadcast_events')->insert([
            'channel' => "document.{$documentId}",
            'event' => $request->event,
            'data' => json_encode($request->data),
            'created_at' => now()
        ]);
        
        // Clean old events (keep last 100)
        $keepIds = \DB::table('broadcast_events')
            ->where('channel', "document.{$documentId}")
            ->orderBy('id', 'desc')
            ->limit(100)
            ->pluck('id');
            
        if ($keepIds->count() === 100) {
            \DB::table('broadcast_events')
                ->where('channel', "document.{$documentId}")
                ->whereNotIn('id', $keepIds)
                ->delete();
        }
        
        return response()->json(['success' => true]);
    }
    
    private function broadcastSlugChange($documentId, $oldSlug, $newSlug)
    {
        $cacheKey = "document_changes_{$documentId}";
        $changes = \Cache::get($cacheKey, []);
        
        $changes[] = [
            'type' => 'slug_changed',
            'data' => [
                'old_slug' => $oldSlug,
                'new_slug' => $newSlug,
                'redirect_url' => route('documents.show', $newSlug)
            ],
            'timestamp' => time() * 1000,
            'user_id' => auth()->id(),
            'user_name' => auth()->user()->name
        ];
        
        \Cache::put($cacheKey, $changes, 300);
    }
}
