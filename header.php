<?php
/**
 * @var \App\Models\User $user
 * @var array<string,string> $nav
 * @var array<string,int> $badges
 * @var string $basePath @var string $navKey @var string $title @var array $flash
 * @var \App\Services\SettingsService $settings
 */
use App\Helpers\Ui;

$business = $settings->get('business_name', 'QUADRO HUB');
$logo     = $settings->get('business_logo', 'public/assets/img/quadro-hub-logo.png');
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title><?= e($title) ?> · <?= e($business) ?></title>
<link rel="icon" type="image/png" href="<?= e(url('public/assets/img/qh-emblem.png')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500;12..96,700&family=Figtree:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(url('public/assets/css/washhub.css')) ?>">
</head>
<body class="app role-<?= e($user->getRole()) ?>">
<div class="bubbles" aria-hidden="true"><i></i><i></i><i></i></div>
<a class="skip" href="#main">Skip to content</a>

<header class="topbar">
    <button class="burger" type="button" data-nav-toggle aria-label="Open menu" aria-controls="sidebar" aria-expanded="false"><span></span><span></span><span></span></button>
    <strong class="topbar-title"><?= e($title) ?></strong>
    <span class="topbar-user"><?= e($user->getFullName()) ?></span>
</header>

<aside class="sidebar glass" id="sidebar" aria-label="Main menu">
    <a class="brand" href="<?= e(url($user->getHomePath())) ?>">
        <img class="brand-img" src="<?= e(url($logo)) ?>" alt="<?= e($business) ?>">
    </a>
    <nav class="nav" aria-label="Sections">
        <?php
        // Logical groups. Keys a role does not have are skipped; unknown keys fall into the last group.
        $groups = [
            'Operations' => ['home', 'new', 'transactions', 'queue'],
            'Finance'    => ['payments', 'history', 'remittances', 'remittance', 'reports'],
            'Manage'     => ['customers', 'services', 'users', 'settings', 'logs'],
        ];
        $placed = array_merge(...array_values($groups));
        $groups['Account'] = array_values(array_diff(array_keys($nav), $placed));
        foreach ($groups as $groupLabel => $keys):
            $items = array_values(array_filter($keys, static fn ($k): bool => isset($nav[$k])));
            if (!$items) { continue; }
        ?>
            <div class="nav-group">
                <p class="nav-heading"><?= e($groupLabel) ?></p>
                <?php foreach ($items as $key): ?>
                    <a href="<?= e(url($basePath) . '?page=' . $key) ?>" class="<?= $navKey === $key ? 'is-active' : '' ?>"<?= $navKey === $key ? ' aria-current="page"' : '' ?>>
                        <?= Ui::navIcon($key) ?>
                        <span class="nav-label"><?= e($nav[$key]) ?></span>
                        <?php if (!empty($badges[$key])): ?><b class="badge" data-badge="<?= e($key) ?>"><?= (int) $badges[$key] ?></b><?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </nav>
    <div class="whoami">
        <div class="whoami-info">
            <strong><?= e($user->getFullName()) ?></strong>
            <span class="muted"><?= e($user->getTitle()) ?></span>
        </div>
        <form method="post" action="<?= e(url('public/index.php?action=logout')) ?>">
            <?= Ui::csrf() ?>
            <button class="signout" type="submit" title="Sign out" aria-label="Sign out"><?= Ui::icon('log-out', 'icon') ?><span>Sign out</span></button>
        </form>
    </div>
</aside>
<div class="scrim" data-nav-close></div>

<main class="content" id="main">
    <div class="page-head"><h1><?= e($title) ?></h1></div>
    <div class="flashes" role="status" aria-live="polite">
        <?php foreach ($flash as $f): ?>
            <div class="flash flash-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
        <?php endforeach; ?>
    </div>
