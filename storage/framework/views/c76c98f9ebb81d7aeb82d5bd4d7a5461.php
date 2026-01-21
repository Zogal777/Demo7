<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Invoice <?php echo e($invoice->invoice_number); ?></title>

    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 13px;
            padding: 20px 35px;
            color: #000;
        }

        table { width: 100%; border-collapse: collapse; }

        .header-title {
            text-align: center;
            font-size: 20px;
            font-weight: bold;
            margin-bottom: 15px;
        }

        .top-info { width: 100%; margin-bottom: 20px; }
        .top-info td { padding: 4px 0; }

        .box-table td, .box-table th {
            border: 1px solid #bbb;
            padding: 6px;
            font-size: 12px;
        }

        .title-row { background: #f2f2f2; font-weight: bold; }

        .items-table th, .items-table td {
            border: 1px solid #bbb;
            padding: 6px;
            font-size: 11.5px;
        }

        .items-table th { background: #f7f7f7; }

        .summary-table td { padding: 6px; font-size: 13px; }

        .right { text-align: right; }
        .bold { font-weight: bold; }
        .border-top { border-top: 1px solid #000; }
    </style>
</head>
<body>

<div class="header-title">
    Invoice Nr. <?php echo e($invoice->invoice_number); ?>

</div>

<table class="top-info">
    <tr>
        <td><strong>Invoice Date:</strong> <?php echo e($invoice->invoice_date); ?></td>
        <td class="right"><strong>Payment Due:</strong> <?php echo e($invoice->payment_date); ?></td>
    </tr>
</table>

<table class="box-table">
    <tr class="title-row">
        <th>Seller</th>
        <th>Buyer</th>
    </tr>

    <tr>
        <td><strong><?php echo e($invoice->company_name); ?></strong></td>
        <td><strong><?php echo e($invoice->client_name); ?></strong></td>
    </tr>

    <tr>
        <td><?php echo e($invoice->company_address); ?></td>
        <td><?php echo e($invoice->client_address); ?></td>
    </tr>

    <tr>
        <td><strong>Bank:</strong> <?php echo e($invoice->company_bank); ?></td>
        <td><strong>Bank:</strong> <?php echo e($invoice->client_bank); ?></td>
    </tr>
</table>

<table class="items-table" style="margin-top: 20px;">
    <thead>
    <tr>
        <th style="width: 4%">#</th>
        <th style="width: 12%">Category</th>
        <th style="width: 16%">Item</th>
        <th style="width: 20%">Description</th>
        <th style="width: 8%">Qty</th>
        <th style="width: 10%">€/kg</th>
        <th style="width: 10%">g/piece</th>
        <th style="width: 10%">€/piece</th>
        <th style="width: 5%">VAT</th>
        <th style="width: 10%">Total</th>
    </tr>
    </thead>

    <tbody>
    <?php $__currentLoopData = $invoice->items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <?php
            $sum = (float)$item->price * (float)$item->quantity; // without VAT
            $total = $sum + ($sum * ((float)$item->pvn / 100));
        ?>
        <tr>
            <td class="right"><?php echo e($index + 1); ?></td>
            <td><?php echo e($item->group->name ?? '-'); ?></td>
            <td><?php echo e($item->item); ?></td>
            <td><?php echo e($item->description); ?></td>
            <td class="right"><?php echo e($item->quantity); ?></td>
            <td class="right"><?php echo e(number_format((float)$item->price_per_kg, 2)); ?></td>
            <td class="right"><?php echo e((int)$item->weight_g); ?></td>
            <td class="right"><?php echo e(number_format((float)$item->price, 2)); ?></td>
            <td class="right"><?php echo e(number_format((float)$item->pvn, 0)); ?>%</td>
            <td class="right"><?php echo e(number_format($total, 2)); ?> €</td>
        </tr>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </tbody>
</table>

<table class="summary-table" style="margin-top: 20px;">
    <tr>
        <td class="right bold">Total without VAT (€):</td>
        <td class="right"><?php echo e(number_format((float)$invoice->total_without_pvn, 2)); ?> €</td>
    </tr>

    <tr>
        <td class="right bold">VAT (€):</td>
        <td class="right"><?php echo e(number_format((float)$invoice->total_pvn, 2)); ?> €</td>
    </tr>

    <tr class="border-top bold" style="font-size: 15px;">
        <td class="right">Total (€):</td>
        <td class="right bold"><?php echo e(number_format((float)$invoice->total_sum, 2)); ?> €</td>
    </tr>
</table>

</body>
</html>
<?php /**PATH C:\Users\Artur\Demo4\resources\views/pdf/invoice.blade.php ENDPATH**/ ?>