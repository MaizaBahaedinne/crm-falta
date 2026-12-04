<?php

declare(strict_types=1);

namespace App\Modules\Marketing\Mail;

use App\Modules\Marketing\Models\Campaign;
use App\Modules\Marketing\Models\EmailSubscriber;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class CampaignMail extends Mailable
{
    public function __construct(
        public readonly Campaign $campaign,
        public readonly EmailSubscriber $subscriber,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->campaign->subject);
    }

    public function content(): Content
    {
        // Personnalisation simple : {{name}} remplacé par le nom de l'abonné.
        $body = str_replace(
            ['{{name}}', '{{ name }}'],
            e($this->subscriber->name ?? ''),
            $this->campaign->body,
        );

        return new Content(
            view: 'emails.campaign',
            with: [
                'body' => $body,
                'unsubscribeUrl' => route('marketing.unsubscribe', [
                    'subscriber' => $this->subscriber->id,
                    'token' => $this->subscriber->token,
                ]),
            ],
        );
    }
}
