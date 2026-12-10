<?php
/** @var ?string $error @var string $username @var array $flash @var \App\Services\SettingsService $settings */
use App\Helpers\Ui;
$business = $settings->get('business_name', 'QUADRO HUB');
$logo = $settings->get('business_logo', 'public/assets/img/quadro-hub-logo.png');
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Sign in · <?= e($business) ?></title>
<link rel="icon" type="image/png" href="<?= e(url('public/assets/img/qh-emblem.png')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500;12..96,700&family=Figtree:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(url('public/assets/css/washhub.css')) ?>">
</head>
<body class="login-page">
<div class="qh-loader" id="qh-loader" role="status" aria-live="polite">
    <div class="qh-loader-mark"><span class="qh-loader-ring" aria-hidden="true"></span><img src="<?= e(url('public/assets/img/qh-emblem.png')) ?>" alt=""></div>
    <p class="qh-loader-text">Quadro<b>Hub</b></p>
    <div class="qh-loader-bar" aria-hidden="true"></div>
    <span class="sr">Loading…</span>
</div>
<main class="login">
    <section class="card glass login-card">
        <div class="login-brand">
            <img class="brand-img" src="<?= e(url($logo)) ?>" alt="<?= e($business) ?>">
            <p class="muted">Car wash management system</p>
        </div>
        <?php foreach ($flash as $f): ?><div class="flash flash-<?= e($f['type']) ?>"><?= e($f['message']) ?></div><?php endforeach; ?>
        <?php if ($error): ?><div class="flash flash-error" role="alert"><?= e($error) ?></div><?php endif; ?>
        <form method="post" class="stack" data-validate>
            <?= Ui::csrf() ?>
            <label class="field">Username
                <input name="username" value="<?= e($username) ?>" autocomplete="username" autofocus required>
            </label>
            <label class="field">Password
                <input type="password" name="password" autocomplete="current-password" required>
            </label>
            <button class="btn btn-primary btn-block" type="submit">Sign in</button>
        </form>
    </section>
</main>
<script src="<?= e(url('public/assets/js/app.js')) ?>" defer></script>
</body>
</html>
