<?php
/** @var \App\Services\SettingsService $settings */
use App\Helpers\Ui;

$v = static fn (string $k): string => e($settings->get($k));
?>
<form method="post" action="?page=settings_save" enctype="multipart/form-data" class="stack" data-validate>
    <?= Ui::csrf() ?>
    <section class="card">
        <h2>Business information</h2>
        <p class="muted small">Shown on every receipt.</p>
        <div class="form-grid">
            <label class="field">Business name <input name="business_name" required maxlength="100" value="<?= $v('business_name') ?>"></label>
            <label class="field">Phone <input name="business_phone" maxlength="40" value="<?= $v('business_phone') ?>"></label>
            <label class="field">Email <input type="email" name="business_email" maxlength="100" value="<?= $v('business_email') ?>"></label>
            <label class="field">Address <input name="business_address" maxlength="255" value="<?= $v('business_address') ?>"></label>
            <label class="field wide">Receipt footer message <input name="receipt_footer" maxlength="160" value="<?= $v('receipt_footer') ?>"></label>
            <label class="field">Logo (PNG, JPG or WebP, up to 2 MB) <input type="file" name="business_logo" accept="image/png,image/jpeg,image/webp"></label>
            <?php if ($settings->get('business_logo') !== ''): ?><div><img src="<?= e(url($settings->get('business_logo'))) ?>" alt="Current logo" height="64"></div><?php endif; ?>
        </div>
    </section>
    <section class="card">
        <h2>E-wallet</h2>
        <div class="form-grid">
            <label class="field">E-wallet name <input name="ewallet_name" maxlength="40" placeholder="GCash, Maya…" value="<?= $v('ewallet_name') ?>"></label>
            <label class="field">Account name / number <input name="ewallet_account" maxlength="60" value="<?= $v('ewallet_account') ?>"></label>
            <label class="field">QR code image <input type="file" name="ewallet_qr" accept="image/png,image/jpeg,image/webp"></label>
            <?php if ($settings->get('ewallet_qr') !== ''): ?><div><img src="<?= e(url($settings->get('ewallet_qr'))) ?>" alt="Current e-wallet QR code" height="140"></div><?php endif; ?>
        </div>
    </section>
    <div><button class="btn btn-primary btn-lg">Save settings</button></div>
</form>
