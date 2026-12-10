<?php
/** @var string $date @var array $closing @var array $fin @var array $f @var array $payments */
use App\Helpers\DateFormatter;
use App\Helpers\Ui;
?>
<form method="get" class="card filters" data-no-guard>
    <input type="hidden" name="page" value="reports">
    <label class="field">Closing date <input type="date" name="date" value="<?= e($date) ?>" max="<?= e(date('Y-m-d')) ?>"></label>
    <div class="actions"><button class="btn btn-primary">Show</button></div>
</form>
<section class="card">
    <div class="card-head"><h2>Daily closing · <?= e(DateFormatter::date($date)) ?></h2><button class="btn btn-ghost btn-sm" type="button" data-print>Print</button></div>
    <div class="stats">
        <?= Ui::stat('Total collected', Ui::money($closing['total']), $closing['payments'] . ' verified payment(s)', 'success') ?>
        <?= Ui::stat('Cash collected', Ui::money($closing['cash']), 'To be remitted') ?>
        <?= Ui::stat('E-Wallet collected', Ui::money($closing['ewallet']), 'Goes to business account', 'info') ?>
        <?= Ui::stat('Remitted today', Ui::money($closing['remitted']), Ui::money($closing['remitted_verified']) . ' verified by Admin') ?>
        <?= Ui::stat('Unremitted cash', Ui::money($closing['unremitted']), 'All days, until Admin verifies', $closing['unremitted'] > 0 ? 'error' : 'neutral') ?>
        <?= Ui::stat('Transactions', (string) $closing['transactions'], $closing['paid'] . ' paid · ' . $closing['unpaid'] . ' unpaid') ?>
        <?= Ui::stat('Outstanding balance', Ui::money($closing['outstanding']), 'On transactions submitted that day', 'warning') ?>
    </div>
</section>
<section class="card">
    <h2>My payments on <?= e(DateFormatter::date($date)) ?></h2>
    <?= Ui::table([
        ['label' => 'Receipt', 'render' => static fn (array $p): string => '<a href="?page=receipt&id=' . (int) $p['id'] . '" target="_blank" rel="noopener">' . e($p['receipt_no']) . '</a>'],
        ['label' => 'Transaction', 'render' => static fn (array $p): string => e($p['txn_no'])],
        ['label' => 'Customer', 'render' => static fn (array $p): string => e((string) $p['customer_name'])],
        ['label' => 'Method', 'render' => static fn (array $p): string => Ui::method($p['method'])],
        ['label' => 'Amount', 'class' => 'num', 'render' => static fn (array $p): string => Ui::money($p['amount'])],
        ['label' => 'Time', 'render' => static fn (array $p): string => e(DateFormatter::time((string) $p['paid_at']))],
    ], $payments, 'You received no payments on this date.') ?>
</section>
