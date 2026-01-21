<?php

namespace App\Http\Controllers\Invoice;

use App\Http\Controllers\Controller;
use App\Http\Requests\InvoiceRequests\StoreInvoiceRequest;
use App\Http\Requests\InvoiceRequests\UpdateInvoiceRequest;
use App\Mail\InvoiceSent;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Client;
use App\Models\Service;
use App\Models\ServiceGroup;
use App\Models\Activity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        $query = Invoice::with('items')->latest();

        if ($request->filled('company')) {
            $query->where('company_name', 'like', "%{$request->company}%");
        }

        if ($request->filled('client')) {
            $query->where('client_name', 'like', "%{$request->client}%");
        }

        if ($request->filled('invoice_date')) {
            $query->whereDate('invoice_date', $request->invoice_date);
        }

        return inertia('Invoices', [
            'invoices' => $query->get(),
            'filters' => $request->only(['company', 'client', 'invoice_date']),
        ]);
    }

    public function create()
    {
        return inertia('Invoices/CreateInvoice', [
            'groups' => ServiceGroup::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(StoreInvoiceRequest $request)
    {
        DB::transaction(function () use ($request) {

            $year = Carbon::now()->year;

            $lastInvoice = Invoice::whereYear('created_at', $year)
                ->orderBy('id', 'desc')
                ->first();

            $nextNumber = $lastInvoice
                ? intval(substr($lastInvoice->invoice_number, -4)) + 1
                : 1;

            $invoiceNumber = sprintf('%d-%04d', $year, $nextNumber);

            $invoice = Invoice::create([
                ...$request->safe()->except('items'),
                'invoice_number' => $invoiceNumber,
            ]);

            $totalWithout = 0;
            $totalPvn = 0;

            foreach ($request->items as $item) {
                $sum = $item['price'] * $item['quantity'];
                $pvn = $sum * ($item['pvn'] / 100);

                InvoiceItem::create([
                    'invoice_id' => $invoice->id,

                    'service_group_id' => $item['group_id'] ?? null,
                    'item' => $item['name'],
                    'description' => $item['description'] ?? '',
                    'quantity' => $item['quantity'],

                    'price' => $item['price'], // per piece
                    'price_per_kg' => $item['price_per_kg'] ?? 0,
                    'weight_g' => $item['weight_g'] ?? 0,

                    'pvn' => $item['pvn'],
                    'item_sum' => $sum,

                    'bundle_id' => $item['bundle_id'] ?? null,
                    'bundle_name' => $item['bundle_name'] ?? null,
                    'bundle_instance' => $item['bundle_instance'] ?? null,
                    'is_from_bundle' => (bool)($item['is_from_bundle'] ?? false),
                ]);

                $totalWithout += $sum;
                $totalPvn += $pvn;
            }

            $invoice->update([
                'total_without_pvn' => $totalWithout,
                'total_pvn' => $totalPvn,
                'total_sum' => $totalWithout + $totalPvn,
            ]);
        });

        return redirect()->route('invoices.index');
    }

    public function edit(Invoice $invoice)
    {
        return inertia('Invoices/EditInvoice', [
            'invoice' => $invoice->load('items'),
            'groups' => ServiceGroup::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(UpdateInvoiceRequest $request, Invoice $invoice)
    {
        $validated = $request->safe()->except('items');

        $beforeInvoice = $invoice->getOriginal();

        $beforeItems = $invoice->items()
            ->get()
            ->map(fn ($i) => $i->only([
                'item',
                'description',
                'quantity',
                'price',
                'price_per_kg',
                'weight_g',
                'service_group_id',
                'pvn',
                'item_sum'
            ]))
            ->values()
            ->toArray();

        DB::transaction(function () use ($request, $invoice, $validated) {

            $invoice->withoutEvents(function () use ($invoice, $validated) {
                $invoice->update($validated);
            });

            $invoice->items()->delete();

            $totalWithout = 0;
            $totalPvn = 0;

            foreach ($request->items as $item) {
                $sum = $item['price'] * $item['quantity'];
                $pvn = $sum * ($item['pvn'] / 100);

                InvoiceItem::create([
                    'invoice_id' => $invoice->id,

                    'service_group_id' => $item['group_id'] ?? null,
                    'item' => $item['name'],
                    'description' => $item['description'] ?? '',
                    'quantity' => $item['quantity'],

                    'price' => $item['price'], // per piece
                    'price_per_kg' => $item['price_per_kg'] ?? 0,
                    'weight_g' => $item['weight_g'] ?? 0,

                    'pvn' => $item['pvn'],
                    'item_sum' => $sum,
                ]);

                $totalWithout += $sum;
                $totalPvn += $pvn;
            }

            $invoice->withoutEvents(function () use ($invoice, $totalWithout, $totalPvn) {
                $invoice->update([
                    'total_without_pvn' => $totalWithout,
                    'total_pvn' => $totalPvn,
                    'total_sum' => $totalWithout + $totalPvn,
                ]);
            });
        });

        $invoice->refresh();
        $afterInvoice = $invoice->getAttributes();

        $afterItems = $invoice->items()
            ->get()
            ->map(fn ($i) => $i->only([
                'item',
                'description',
                'quantity',
                'price',
                'price_per_kg',
                'weight_g',
                'service_group_id',
                'pvn',
                'item_sum'
            ]))
            ->values()
            ->toArray();

        $changedInvoiceFields = [];
        foreach ($validated as $k => $v) {
            $old = $beforeInvoice[$k] ?? null;
            if ($old != $v) {
                $changedInvoiceFields[$k] = ['before' => $old, 'after' => $v];
            }
        }

        Activity::create([
            'user_id'      => auth()->id(),
            'action'       => 'updated',
            'subject_type' => get_class($invoice),
            'subject_id'   => $invoice->getKey(),
            'before'       => [
                'invoice_fields'    => $changedInvoiceFields,
                'items'             => $beforeItems,
                'total_without_pvn' => $beforeInvoice['total_without_pvn'] ?? null,
                'total_pvn'         => $beforeInvoice['total_pvn'] ?? null,
                'total_sum'         => $beforeInvoice['total_sum'] ?? null,
            ],
            'after'        => [
                'invoice_fields'    => $changedInvoiceFields,
                'items'             => $afterItems,
                'total_without_pvn' => $afterInvoice['total_without_pvn'] ?? null,
                'total_pvn'         => $afterInvoice['total_pvn'] ?? null,
                'total_sum'         => $afterInvoice['total_sum'] ?? null,
            ],
            'can_restore'  => true,
        ]);

        return redirect()->route('invoices.index');
    }

    public function destroy(Invoice $invoice)
    {
        $invoice->items()->delete();
        $invoice->delete();

        return redirect()->route('invoices.index');
    }

    public function searchClients(Request $request)
    {
        return Client::where('business_name', 'like', "%{$request->q}%")
            ->limit(20)
            ->get();
    }

    public function searchServices(Request $request)
    {
        $q = $request->q;
        $groupId = $request->integer('group_id');

        $query = Service::query()
            ->where('item_name', 'like', "%{$q}%");

        if ($groupId) {
            $query->where('service_group_id', $groupId);
        }

        return $query->limit(20)->get([
            'id',
            'item_name',
            'description',
            'price',
            'price_per_kg',
            'weight_g',
            'service_group_id',
        ]);
    }

    public function pdf(Invoice $invoice)
    {
        $invoice->load('items.group');

        return Pdf::loadView('pdf.invoice', [
            'invoice' => $invoice,
        ])->stream("invoice_{$invoice->invoice_number}.pdf");
    }

    // =========================
    // ✅ SEND PAGE
    // =========================
    public function send(Request $request)
    {
        $invoices = Invoice::query()
            ->latest()
            ->get([
                'id',
                'invoice_number',
                'company_name',
                'client_name',
                'invoice_date',
                'total_sum',
            ]);

        return inertia('Invoices/SendInvoice', [
            'invoices' => $invoices,
            'preselect_invoice_id' => $request->integer('invoice_id'),
        ]);
    }

    // =========================
    // ✅ SEND ACTION (EMAIL + PDF)
    // =========================
    public function sendStore(Request $request)
    {
        $data = $request->validate([
            'invoice_id' => ['required', 'integer', 'exists:invoices,id'],
            'to'         => ['required', 'array', 'min:1'],
            'to.*'       => ['required', 'email'],
            'cc'         => ['nullable', 'array'],
            'cc.*'       => ['email'],
            'subject'    => ['nullable', 'string', 'max:255'],
            'message'    => ['nullable', 'string'],
        ]);

        $invoice = Invoice::with('items')->findOrFail($data['invoice_id']);

        $pdfBinary = Pdf::loadView('pdf.invoice', [
            'invoice' => $invoice,
        ])->output();

        $filename = $this->invoiceFilename($invoice);

        $mail = Mail::to($data['to']);
        if (!empty($data['cc'])) $mail->cc($data['cc']);

        $mail->send(new InvoiceSent(
            invoice: $invoice,
            messageText: $data['message'] ?? null,
            subjectText: $data['subject'] ?? null,
            pdfBinary: $pdfBinary,
            filename: $filename
        ));

        return redirect()->route('invoices.index')->with('success', 'Invoice sent.');
    }

    // =========================
    // ✅ Helpers for nice filename
    // =========================
    private function cleanName(?string $text, string $fallback): string
    {
        $text = trim((string)$text);
        if ($text === '') return $fallback;

        $text = preg_replace('/\s+/', ' ', $text);
        $text = preg_replace('/[^\pL\pN\s\-_]/u', '', $text);
        $text = trim($text);

        return $text !== '' ? $text : $fallback;
    }

    private function invoiceFilename(Invoice $invoice): string
    {
        $number = $invoice->invoice_number;
        $from = $this->cleanName($invoice->company_name, 'Company');
        $to   = $this->cleanName($invoice->client_name, 'Client');

        return "{$number}--{$from} to {$to}.pdf";
    }
}
