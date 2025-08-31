<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Comment;
use App\Models\Document;
use App\Models\DocumentCollaborator;

class CommentController extends Controller
{


    public function index(Document $document)
    {
        if (!$this->userCanAccess($document)) {
            abort(403, 'You do not have access to this document.');
        }

        $comments = $document->comments()
            ->whereNull('parent_id')
            ->with(['user', 'replies.user', 'resolvedBy'])
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($comments);
    }

    public function store(Request $request)
    {
        $request->validate([
            'document_id' => 'required|exists:documents,id',
            'content' => 'required|string|max:1000',
            'block_id' => 'nullable|string',
            'parent_id' => 'nullable|exists:comments,id',
            'x' => 'nullable|integer',
            'y' => 'nullable|integer'
        ]);

        $document = Document::findOrFail($request->document_id);
        
        if (!$this->userCanComment($document)) {
            abort(403, 'Only collaborators can comment on this document.');
        }

        $comment = Comment::create([
            'document_id' => $request->document_id,
            'user_id' => Auth::id(),
            'block_id' => $request->block_id,
            'parent_id' => $request->parent_id,
            'content' => $request->content,
            'x' => $request->x,
            'y' => $request->y
        ]);

        $comment->load(['user', 'replies.user']);

        return response()->json($comment, 201);
    }

    public function resolve(Comment $comment)
    {
        $document = $comment->document;
        
        if ($document->owner_id !== Auth::id()) {
            abort(403, 'Only document owner can resolve comments.');
        }

        $comment->update([
            'resolved' => true,
            'resolved_by' => Auth::id(),
            'resolved_at' => now()
        ]);

        return response()->json(['message' => 'Comment resolved']);
    }

    public function unresolve(Comment $comment)
    {
        $document = $comment->document;
        
        if ($document->owner_id !== Auth::id()) {
            abort(403, 'Only document owner can unresolve comments.');
        }

        $comment->update([
            'resolved' => false,
            'resolved_by' => null,
            'resolved_at' => null
        ]);

        return response()->json(['message' => 'Comment unresolved']);
    }

    public function update(Request $request, Comment $comment)
    {
        if ($comment->user_id !== Auth::id()) {
            abort(403, 'You can only edit your own comments.');
        }

        $request->validate([
            'content' => 'required|string|max:1000'
        ]);

        $comment->update([
            'content' => $request->content
        ]);

        if ($request->expectsJson()) {
            return response()->json($comment);
        }

        return back()->with('success', 'Comment updated successfully.');
    }

    public function destroy(Comment $comment)
    {
        $document = $comment->document;
        
        // Only comment author or document owner can delete comments
        if ($comment->user_id !== Auth::id() && $document->owner_id !== Auth::id()) {
            abort(403, 'You do not have permission to delete this comment.');
        }

        $comment->delete();

        if (request()->expectsJson()) {
            return response()->json(['message' => 'Comment deleted successfully.']);
        }

        return back()->with('success', 'Comment deleted successfully.');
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
}
