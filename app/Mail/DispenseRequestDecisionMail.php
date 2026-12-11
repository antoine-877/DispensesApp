<?php

namespace App\Mail;

use App\Models\DispenseRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DispenseRequestDecisionMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public DispenseRequest $dispenseRequest) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Décision rendue concernant une demande de dispense',
        );
    }

    public function content(): Content
    {
        $decision = $this->dispenseRequest->status === DispenseRequest::STATUS_ACCEPTED
            ? 'Acceptée'
            : 'Refusée';

        return new Content(
            htmlString: sprintf(
                '<h1>Décision concernant votre demande de dispense</h1><p>La décision finale concernant la demande de dispense pour le cours <strong>%s</strong> a été rendue.</p><p>Décision : <strong>%s</strong></p><p>Motif : %s</p>',
                e($this->dispenseRequest->course->name),
                e($decision),
                e($this->dispenseRequest->decision_reason),
            ),
        );
    }
}
