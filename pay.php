<?php
/** @var \App\Models\Transaction $t @var array $payments @var string $idemKey @var \App\Services\SettingsService $settings */
use App\Helpers\DateFormatter;
use App\Helpers\Ui;

$id = $t->getId();
$balance = $t->getBalance();
$payable = $t->isPayable();
$qr = $settings->get('ewallet_qr');
$veh = $t->getVehicles()[0] ?? null;
?>
<div class="row" style="margin-bottom:14px"><a class="btn btn-ghost" href="?page=queue">&larr; Payment queue</a>
    <a class="btn btn-ghost" href="?page=view&id=<?= $id ?>">Open transaction</a></div>

<div class="pay-layout">
    <section class="card">
        <h2>Washing Assignment</h2>
        <p class="muted small">Washing assignments are managed by Staff and Admin. Cashier access is limited to payment processing.</p>
        <dl class="kv">
            <dt>Original washer</dt><dd><?= e($t->getRow()['original_assigned_staff_name'] ?? $t->getStaffName()) ?></dd>
            <dt>Current washer</dt><dd><?= e($t->getAssignedStaffName() ?: 'Not assigned') ?></dd>
        </dl>
    </section>

    <section class="card">
        <h2><?= e($t->getTxnNo()) ?></h2>
        <dl class="kv">
            <dt>Customer</dt><dd><?= e($t->getCustomerName()) ?></dd>
            <dt>Contact number</dt><dd><?= e($t->getPhone()) ?></dd>
            <dt>Vehicle type</dt><dd><?= $veh ? e($veh->getLabel()) : '—' ?></dd>
            <dt>Plate number</dt><dd><?= $veh ? e($veh->getPlate()) : '—' ?></dd>
            <dt>Arrangement</dt><dd><?= Ui::arrangement($t->getArrangement()) ?></dd>
            <dt>Transaction status</dt><dd><?= Ui::txnStatus($t->getStatus()) ?></dd>
            <dt>Payment status</dt><dd><?= Ui::payStatus($t->getPaymentStatus()) ?></dd>
        </dl>
        <h3 style="margin:16px 0 6px">Selected services</h3>
        <ul class="summary-list">
            <?php foreach ($t->getLines() as $l): ?><li><span><?= e($l['service_name']) ?></span><span><?= Ui::money($l['unit_price']) ?></span></li><?php endforeach; ?>
        </ul>
        <dl class="kv" style="margin-top:12px">
            <dt>Total amount</dt><dd><strong><?= Ui::money($t->getTotal()) ?></strong></dd>
            <dt>Already paid</dt><dd><?= Ui::money($t->getPaidTotal()) ?></dd>
            <dt>Remaining balance</dt><dd><strong><?= Ui::money($balance) ?></strong></dd>
        </dl>
        <?php if ($payments): ?>
            <h3 style="margin:16px 0 6px">Payments so far</h3>
            <?= Ui::table([
                ['label' => 'Receipt', 'render' => static fn (array $p): string => '<a href="?page=receipt&id=' . (int) $p['id'] . '" target="_blank" rel="noopener">' . e($p['receipt_no']) . '</a>'],
                ['label' => 'Method', 'render' => static fn (array $p): string => Ui::method($p['method'])],
                ['label' => 'Amount', 'class' => 'num', 'render' => static fn (array $p): string => Ui::money($p['amount'])],
                ['label' => 'Status', 'render' => static fn (array $p): string => Ui::paymentRowStatus($p['status'])],
            ], $payments) ?>
        <?php endif; ?>
    </section>

    <section class="card">
        <?php if (!$payable): ?>
            <h2>Payment</h2>
            <div class="notice notice-success">Nothing left to pay. This transaction is fully paid.</div>
        <?php else: ?>
        <div class="amount-due"><span>Amount due now</span><strong id="due-display"><?= Ui::money($balance) ?></strong>
            <span><?= e($t->getTxnNo()) ?> · Full payment required</span></div>

        <form method="post" action="?page=pay_post" data-pay-form data-validate class="stack" style="margin-top:14px">
            <?= Ui::csrf() ?>
            <input type="hidden" name="id" value="<?= $id ?>">
            <input type="hidden" name="idem_key" value="<?= e($idemKey) ?>">

            <div class="method-tabs" role="radiogroup" aria-label="Payment method">
                <label><input type="radio" name="method" value="cash" checked> Cash</label>
                <label><input type="radio" name="method" value="ewallet"> E-Wallet</label>
            </div>

            <label class="field">Amount to collect
                <input type="number" name="amount" data-amount step="0.01" min="0.01" max="<?= e(number_format($balance, 2, '.', '')) ?>" inputmode="decimal"
                       value="<?= e(number_format($balance, 2, '.', '')) ?>" readonly required>
            </label>

            <div class="method-panel stack" data-method="cash">
                <label class="field">Amount received (cash)
                    <input type="number" name="tendered" data-received step="0.01" min="0" inputmode="decimal" placeholder="0.00" required>
                </label>
                <div class="quick-cash">
                    <button type="button" class="btn btn-ghost btn-sm" data-set-received="<?= e(number_format($balance, 2, '.', '')) ?>">Exact</button>
                    <?php foreach ([100, 200, 500, 1000] as $note): if ($note >= $balance): ?>
                        <button type="button" class="btn btn-ghost btn-sm" data-set-received="<?= $note ?>">₱<?= $note ?></button>
                    <?php endif; endforeach; ?>
                </div>
                <div class="change-box" data-change aria-live="polite">Enter the cash received.</div>
            </div>

            <div class="method-panel stack" data-method="ewallet" hidden>
                <div class="qr-box">
                    <?php if ($qr !== ''): ?>
                        <img src="<?= e(url($qr)) ?>" alt="Business e-wallet QR code" width="260" height="260">
                        <strong><?= e($settings->get('ewallet_name', 'E-Wallet')) ?></strong>
                        <span class="muted"><?= e($settings->get('ewallet_account')) ?></span>
                    <?php else: ?>
                        <div class="notice notice-warning">No business QR code is set. Ask the Admin to upload it in Settings.</div>
                    <?php endif; ?>
                    <strong>Customer pays exactly <span data-qr-amount><?= Ui::money($balance) ?></span></strong>
                    <span class="muted small">Reference: <?= e($t->getTxnNo()) ?></span>
                </div>
                <label class="field">E-wallet reference number <small class="hint">From the e-wallet app, 6 to 30 letters or digits</small>
                    <input name="reference" maxlength="30" autocomplete="off" autocapitalize="characters" required>
                </label>
                <label class="check"><input type="checkbox" name="wallet_checked" value="1" required>
                    <span>I checked the e-wallet app: the exact amount arrived with this reference number.</span></label>
            </div>

            <button class="btn btn-success btn-lg btn-block" type="submit">Confirm payment</button>
        </form>

        <div class="method-panel" data-method-reject style="margin-top:12px">
            <button type="button" class="btn btn-danger btn-block" data-reject-toggle>E-wallet payment not found? Reject it</button>
            <form method="post" action="?page=reject" data-reject-box hidden class="stack" style="margin-top:10px" data-validate>
                <?= Ui::csrf() ?><input type="hidden" name="id" value="<?= $id ?>">
                <input type="hidden" name="amount" value="<?= e(number_format($balance, 2, '.', '')) ?>">
                <label class="field">Reference number the customer showed <input name="reference" maxlength="30" required></label>
                <label class="field">Why it is rejected <textarea name="reason" minlength="3" maxlength="255" required placeholder="e.g. not in the e-wallet app, wrong amount"></textarea></label>
                <button class="btn btn-danger" data-confirm="Record this e-wallet payment as rejected? It will not count as money received." data-confirm-ok="Reject payment">Record as rejected</button>
            </form>
        </div>
        <?php endif; ?>
    </section>
</div>
<script>
(function () {
    var a = document.querySelector('[data-amount]');
    if (!a) { return; }
    var show = function () {
        var n = parseFloat(a.value) || 0, t = '₱' + n.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        document.getElementById('due-display').textContent = t;
        document.querySelector('[data-qr-amount]').textContent = t;
    };
    a.addEventListener('input', show);
})();
</script>
