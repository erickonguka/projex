<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\User;
use App\Models\DocumentCollaborator;
use App\Mail\CollaborationInvitation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class CollaborationController extends Controller
{
    public function invite(Request $request, $documentId)
    {
        $document = Document::findOrFail($documentId);
        
        try {
            $request->validate([
                'email' => 'required|email',
                'permission' => 'required|in:view,edit,admin'
            ]);

            if ($document->owner_id !== auth()->id()) {
                return response()->json(['error' => 'Only document owner can invite collaborators'], 403);
            }

            $maxCollaborators = $document->max_collaborators ?? 10;
            $currentCollaborators = DocumentCollaborator::where('document_id', $document->id)->count();
            if ($currentCollaborators >= $maxCollaborators) {
                return response()->json(['error' => "Maximum {$maxCollaborators} collaborators allowed"], 400);
            }

            $existing = DocumentCollaborator::where('document_id', $document->id)
                ->where('email', $request->email)
                ->first();

            if ($existing) {
                return response()->json(['error' => 'User already invited or is a collaborator'], 400);
            }

            if ($request->email === $document->owner->email) {
                return response()->json(['error' => 'Cannot invite document owner'], 400);
            }

            $token = Str::random(32);
            $user = User::where('email', $request->email)->first();

            DocumentCollaborator::create([
                'document_id' => $document->id,
                'user_id' => $user?->id,
                'email' => $request->email,
                'permission' => $request->permission,
                'invitation_token' => $token,
                'status' => 'pending',
                'invited_at' => now()
            ]);

            try {
                Mail::to($request->email)->send(new CollaborationInvitation(
                    $document,
                    auth()->user(),
                    $request->email,
                    $request->permission,
                    $token
                ));
            } catch (\Exception $e) {
                \Log::error('Failed to send collaboration email: ' . $e->getMessage());
            }

            return response()->json([
                'success' => true,
                'message' => 'Invitation sent successfully'
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'error' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            \Log::error('Collaboration invitation error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => 'Failed to send invitation: ' . $e->getMessage()
            ], 500);
        }
    }

    public function accept($token)
    {
        $collaboration = DocumentCollaborator::where('invitation_token', $token)
            ->where('status', 'pending')
            ->first();

        if (!$collaboration) {
            return redirect('/')->with('error', 'Invalid or expired invitation');
        }

        $user = auth()->user();
        
        // If not logged in, redirect to register/login
        if (!$user) {
            session(['collaboration_token' => $token]);
            return redirect('/register')->with('message', 'Please create an account to accept the collaboration invitation');
        }

        // Verify email matches
        if ($user->email !== $collaboration->email) {
            return redirect('/')->with('error', 'Email mismatch. Please login with the invited email address.');
        }

        $collaboration->update([
            'user_id' => $user->id,
            'status' => 'accepted',
            'last_activity_at' => now()
        ]);

        return redirect('/d/' . $collaboration->document->slug)
            ->with('success', 'Collaboration invitation accepted!');
    }

    public function decline($token)
    {
        $collaboration = DocumentCollaborator::where('invitation_token', $token)
            ->where('status', 'pending')
            ->first();

        if ($collaboration) {
            $collaboration->update(['status' => 'declined']);
        }

        return redirect('/')->with('message', 'Collaboration invitation declined');
    }

    public function unsubscribe($documentId, $emailHash)
    {
        $email = base64_decode($emailHash);
        
        DocumentCollaborator::where('document_id', $documentId)
            ->where('email', $email)
            ->update(['email_notifications' => false]);

        return view('collaboration.unsubscribed');
    }

    public function remove(Request $request, Document $document, $collaboratorId)
    {
        if ($document->owner_id !== auth()->id()) {
            return response()->json(['error' => 'Only document owner can remove collaborators'], 403);
        }

        $collaboration = DocumentCollaborator::where('document_id', $document->id)
            ->where('id', $collaboratorId)
            ->first();

        if ($collaboration) {
            $collaboration->delete();
            return response()->json(['success' => true, 'message' => 'Collaborator removed']);
        }

        return response()->json(['error' => 'Collaborator not found'], 404);
    }
}