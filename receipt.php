<?php
/** @var array $r @var string $backUrl @var bool $justPaid @var \App\Services\SettingsService $settings */
use App\Helpers\DateFormatter;
use App\Helpers\Ui;

$logo = $settings->get('business_logo');
$rejected = $r['status'] !== 'verified';
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Receipt <?= e($r['receipt_no']) ?></title>
<link rel="icon" type="image/png" href="<?= e(url('public/assets/img/qh-emblem.png')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500;12..96,700&family=Figtree:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(url('public/assets/css/washhub.css')) ?>">
</head>
<body class="receipt-page">
<div class="bubbles" aria-hidden="true"><i></i><i></i><i></i></div>
<div class="receipt-actions no-print">
    <a class="btn btn-ghost" href="<?= e($backUrl) ?>">&larr; Back</a>
    <button class="btn btn-primary" type="button" data-print onclick="window.print()">Print receipt</button>
</div>
<?php if ($justPaid && !$rejected): ?><div class="notice notice-success no-print receipt-notice">Payment confirmed. Hand the customer this receipt.</div><?php endif; ?>
<article class="receipt">
    <header>
        <?php if ($logo !== ''): ?><img src="<?= e(url($logo)) ?>" alt="" class="receipt-logo"><?php endif; ?>
        <h1><?= e($settings->get('business_name', 'WashHub')) ?></h1>
        <?php foreach (['business_address', 'business_phone', 'business_email'] as $k): if ($settings->get($k) !== ''): ?><p><?= e($settings->get($k)) ?></p><?php endif; endforeach; ?>
        <h2>OFFICIAL RECEIPT</h2>
        <?php if ($rejected): ?><p class="receipt-void">REJECTED PAYMENT — NOT VALID AS RECEIPT</p><?php endif; ?>
    </header>
    <dl class="receipt-meta">
        <dt>Receipt no.</dt><dd><?= e($r['receipt_no']) ?></dd>
        <dt>Transaction number</dt><dd><?= e($r['txn_no']) ?></dd>
        <dt>Transaction date</dt><dd><?= e(DateFormatter::dateTime((string) ($r['submitted_at'] ?? $r['paid_at']))) ?></dd>
        <dt>Payment date</dt><dd><?= e(DateFormatter::dateTime((string) $r['paid_at'])) ?></dd>
        <dt>Customer</dt><dd><?= e((string) $r['customer_name']) ?></dd>
        <dt>Cashier</dt><dd><?= e((string) $r['cashier_name']) ?></dd>
        <dt>Assigned staff</dt><dd><?= e((string) ($r['assigned_staff_name'] ?? 'Not assigned')) ?></dd>
        <?php foreach ($r['vehicles'] as $v): ?><dt>Vehicle</dt><dd><?= e(ucfirst(trim($v['vehicle_type'] . ' ' . $v['vehicle_size']))) ?> · <?= e($v['plate_number']) ?></dd><?php endforeach; ?>
    </dl>
    <table class="receipt-lines">
        <thead><tr><th>Service</th><th class="num">Price</th></tr></thead>
        <tbody><?php foreach ($r['lines'] as $l): ?><tr><td><?= e($l['service_name']) ?></td><td class="num"><?= Ui::money($l['unit_price']) ?></td></tr><?php endforeach; ?></tbody>
        <tfoot>
            <tr><td>Total amount</td><td class="num"><?= Ui::money($r['total']) ?></td></tr>
            <tr><td><strong>Amount paid (this receipt)</strong></td><td class="num"><strong><?= Ui::money($r['amount']) ?></strong></td></tr>
            <tr><td>Total paid to date</td><td class="num"><?= Ui::money($r['paid_to_date']) ?></td></tr>
            <tr><td>Remaining balance</td><td class="num"><?= Ui::money($r['balance_after']) ?></td></tr>
        </tfoot>
    </table>
    <dl class="receipt-meta">
        <dt>Payment method</dt><dd><?= $r['method'] === 'cash' ? 'Cash' : 'E-Wallet' ?></dd>
        <?php if ($r['method'] === 'cash'): ?>
            <dt>Cash received</dt><dd><?= Ui::money($r['tendered']) ?></dd>
            <dt>Change</dt><dd><?= Ui::money($r['change_amount']) ?></dd>
        <?php elseif ($r['reference_no'] !== ''): ?>
            <dt>Reference no.</dt><dd><?= e($r['reference_no']) ?></dd>
        <?php endif; ?>
        <dt>Received by</dt><dd><?= e((string) $r['cashier_name']) ?></dd>
    </dl>
    <footer><p><?= e($settings->get('receipt_footer', 'Thank you for choosing us!')) ?></p></footer>
</article>
</body></html>
