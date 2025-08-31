<?php

namespace App\Mail;

use App\Models\Document;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class CollaborationInvitation extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Document $document,
        public User $inviter,
        public string $email,
        public string $permission,
        public string $token
    ) {}

    public function build()
    {
        return $this->subject("You've been invited to collaborate on \"{$this->document->title}\"")
                    ->view('emails.collaboration-invitation');
    }
}