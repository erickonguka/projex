<?php

namespace App\Mail;

use App\Models\Document;
use App\Models\Activity;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class CollaborationActivity extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Document $document,
        public Activity $activity,
        public string $collaboratorEmail
    ) {}

    public function build()
    {
        return $this->subject("Important update on \"{$this->document->title}\"")
                    ->view('emails.collaboration-activity');
    }
}