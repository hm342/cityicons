<?php

namespace App\Mail;

use App\Models\Article;
use App\Models\Subscriber;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NewStoryPublishedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Article $article,
        public Subscriber $subscriber
    ) {}

    public function envelope(): Envelope
    {
        $prefix = $this->article->city ? $this->article->city->name . ' · ' : '';

        return new Envelope(
            subject: $prefix . 'New Story: ' . $this->article->title,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.new-story',
            with: [
                'article' => $this->article,
                'subscriber' => $this->subscriber,
                'articleUrl' => url('/article/' . $this->article->id),
                'unsubscribeUrl' => $this->subscriber->unsubscribe_token
                    ? route('newsletter.unsubscribe', ['token' => $this->subscriber->unsubscribe_token])
                    : url('/'),
            ],
        );
    }
}
