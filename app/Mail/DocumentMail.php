<?php

namespace App\Mail;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Sends an invoice or quotation to the customer with the PDF attached. */
class DocumentMail extends Mailable
{
    public function __construct(
        public string $type,
        public Model $document,
        protected string $pdf,
        public ?string $note = null,
    ) {
    }

    private function label(): string
    {
        return $this->type === 'invoice' ? 'Invoice' : 'Quotation';
    }

    public function filename(): string
    {
        return strtolower($this->label()).'_'.str_replace('/', '-', $this->document->display_number).'.pdf';
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->label().' '.$this->document->display_number.' from '.config('company.name'));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.document', with: [
            'label' => $this->label(),
            'type' => $this->type,
            'doc' => $this->document,
            'customer' => $this->document->customer,
            'note' => $this->note,
        ]);
    }

    public function attachments(): array
    {
        return [
            Attachment::fromData(fn () => $this->pdf, $this->filename())->withMime('application/pdf'),
        ];
    }
}
