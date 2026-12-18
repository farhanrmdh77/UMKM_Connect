<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class CustomerAccountDeletedMail extends Mailable
{
    use Queueable;

    public function __construct(
        public string $storeName,
        public ?string $storeAddress,
        public string $customerName,
        public int $remainingPoints,
        public string $deletedAt,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Pemberitahuan Penghapusan Akun Member - ' . $this->storeName,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.customer-deleted',
            with: [
                'storeName' => $this->storeName,
                'storeAddress' => $this->storeAddress,
                'customerName' => $this->customerName,
                'remainingPoints' => $this->remainingPoints,
                'deletedAt' => $this->deletedAt,
            ],
        );
    }
}

