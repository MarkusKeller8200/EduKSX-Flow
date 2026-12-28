<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Hinweis an ein Funktionspostfach: nur Anzahl und Link, denn Mitteilungen nennen Personen (Datenminimierung). */
final class NewNotices extends Mailable
{
    public function __construct(public readonly string $function, public readonly int $count) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'EduKSX-Flow: '.$this->amount());
    }

    public function content(): Content
    {
        return new Content(text: 'mail.new-notices', with: ['amount' => $this->amount(), 'function' => $this->function, 'link' => route('tasks')]);
    }

    private function amount(): string
    {
        return $this->count === 1 ? '1 neue Mitteilung' : "{$this->count} neue Mitteilungen";
    }
}
