<!doctype html>
<html>
<body>
  @if(!empty($messageText))
    <p>{!! nl2br(e($messageText)) !!}</p>
  @else
    <p>Please find the invoice attached.</p>
  @endif

  <hr>

  <p>
    <strong>Invoice:</strong> {{ $invoice->invoice_number }}<br>
    <strong>Company:</strong> {{ $invoice->company_name }}<br>
    <strong>Client:</strong> {{ $invoice->client_name }}<br>
    <strong>Date:</strong> {{ $invoice->invoice_date }}<br>
    <strong>Total:</strong> {{ number_format($invoice->total_sum, 2) }} €
  </p>
</body>
</html>
