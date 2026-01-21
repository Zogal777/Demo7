<?php

namespace App\Http\Controllers\Invoice;

use App\Http\Controllers\Controller;
use App\Mail\InvoiceSent;
use App\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class InvoiceSendController extends Controller
{
    public function create(Request $request)
    {
        $invoices = Invoice::query()
            ->orderByDesc('id')
            ->get(['id', 'invoice_number', 'company_name', 'client_name', 'invoice_date', 'total_sum']);

        return inertia('Invoices/SendInvoice', [
            'invoices' => $invoices,
            'preselect_invoice_id' => $request->integer('invoice_id'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'invoice_id' => ['required', 'exists:invoices,id'],
            'to'         => ['required', 'array', 'min:1'],
            'to.*'       => ['email'],
            'cc'         => ['nullable', 'array'],
            'cc.*'       => ['email'],
            'subject'    => ['nullable', 'string', 'max:255'],
            'message'    => ['nullable', 'string'],
        ]);

        $invoice = Invoice::with('items')->findOrFail($data['invoice_id']);

        $pdfBinary = Pdf::loadView('pdf.invoice', [
            'invoice' => $invoice,
        ])->output();

        $filename = $this->makeFilename($invoice);

        $subject = $data['subject']
            ?: "Invoice {$invoice->invoice_number} | {$invoice->company_name} → {$invoice->client_name}";

        $mailer = Mail::to($data['to']);

        if (!empty($data['cc'])) {
            $mailer->cc($data['cc']);
        }

        $mailer->send(new InvoiceSent(
            invoice: $invoice,
            subjectText: $subject,
            messageText: $data['message'] ?? null,
            pdfBinary: $pdfBinary,
            filename: $filename
        ));

        return back()->with('success', 'Invoice sent successfully!');
    }

    private function makeFilename(Invoice $invoice): string
    {
        $from = $this->cleanName($invoice->company_name);
        $to = $this->cleanName($invoice->client_name);

        return "{$invoice->invoice_number} — {$from} → {$to}.pdf";
    }

    private function cleanName(?string $name): string
    {
        $name = trim((string) $name);
        if ($name === '') return 'Unknown';

        $name = preg_replace('/[\\\\\/\:\*\?\"\<\>\|]+/', '-', $name);
        $name = Str::limit($name, 40, '');

        return trim($name);
    }
}
