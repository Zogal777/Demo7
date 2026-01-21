<?php

namespace App\Mail;

use App\Models\Invoice;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class InvoiceSent extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Invoice $invoice,
        public ?string $subjectText,
        public ?string $messageText,
        public string $pdfBinary,
        public string $filename
    ) {}

    public function build()
    {
        return $this->subject($this->subjectText ?: 'Invoice')
            ->view('emails.invoice_sent')
            ->with([
                'invoice' => $this->invoice,
                'messageText' => $this->messageText,
            ])
            ->attachData($this->pdfBinary, $this->filename, [
                'mime' => 'application/pdf',
            ]);
    }
}
