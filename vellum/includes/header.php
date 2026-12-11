<?php
/**
 * Shared page frame — masthead, navigation, flash messages.
 * Expects (optional): $pageTitle, $active, $steps (int 1-4), $wide (bool)
 */
if (!defined('VELLUM')) {
    define('VELLUM', true);
    require_once __DIR__ . '/bootstrap.php';
}

$__user  = auth_user();
$active  = $active ?? '';
$steps   = $steps ?? 0;
$pageTitle = $pageTitle ?? APP_NAME . ' — ' . APP_TAG;

/** Ticket-style progress tracker: 1 Details, 2 Style, 3 Preview, 4 Export */
function steps_ticket(int $active): string
{
    $items = [1 => ['Details', 'biodata.php'], 2 => ['Style', 'customize.php'], 3 => ['Preview', 'preview.php'], 4 => ['Export', 'preview.php']];
    $out = '<div class="ticket" role="list" aria-label="Progress">';
    foreach ($items as $n => [$label, $href]) {
        $cls = $n < $active ? 'done' : ($n === $active ? 'on' : '');
        $num = $n < $active ? '&#10003;' : sprintf('%02d', $n);
        $out .= '<a class="step ' . $cls . '" role="listitem" href="' . e(url($href)) . '">'
              . '<span class="n">' . $num . '</span>'
              . '<span class="t">' . e($label) . '</span></a>';
    }
    return $out . '</div>';
}

function nav_item(string $key, string $label, string $href, string $active): string
{
    $on = $key === $active ? ' class="on"' : '';
    return '<a href="' . e(url($href)) . '"' . $on . '>' . e($label) . '</a>';
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?></title>
<meta name="description" content="Vellum — create, customise and export a professional bio-data.">
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='6' fill='%23182430'/%3E%3Ctext x='16' y='23' font-family='Georgia,serif' font-size='20' fill='%23BC5A31' text-anchor='middle'%3EV%3C/text%3E%3C/svg%3E">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,wght@0,400;0,600;1,400&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(url('assets/css/vellum.css')) ?>">
<style><?= biodata_stylesheet() ?></style>
</head>
<body>

<header class="masthead">
  <div class="wrap masthead-in">
    <div class="seal" aria-hidden="true">V</div>
    <div>
      <div class="wordmark">Vellum<small>Bio-data Studio</small></div>
    </div>
    <div class="masthead-meta">
      <span class="meta-tag">Records <b><?= (int)user_count() ?></b></span>
      <?php if ($__user): ?>
        <span class="meta-tag">Last entry <b><?= e(pretty_date($__user['last_login'])) ?></b></span>
        <div class="userchip">
          <div class="av"><?= e(initials($__user['full_name'])) ?></div>
          <div class="who"><?= e($__user['full_name']) ?><span>Signed in</span></div>
        </div>
      <?php else: ?>
        <a class="btn sm ghost" href="<?= e(url('login.php')) ?>">Sign in</a>
        <a class="btn sm" href="<?= e(url('register.php')) ?>">Create account</a>
      <?php endif; ?>
    </div>
  </div>

  <?php if ($__user): ?>
  <nav class="nav">
    <div class="wrap" style="display:flex;gap:4px">
        <?= nav_item('dashboard', 'Dashboard', 'dashboard.php', $active) ?>
        <?= nav_item('biodata', 'Details', 'biodata.php', $active) ?>
        <?= nav_item('style', 'Style', 'customize.php', $active) ?>
        <?= nav_item('preview', 'Preview', 'preview.php', $active) ?>
        <?= nav_item('account', 'Account', 'account.php', $active) ?>
        <a href="<?= e(url('logout.php')) ?>" style="margin-left:auto">Log out</a>
    </div>
  </nav>
  <?php endif; ?>
</header>

<main class="page">
  <div class="wrap">
    <?php $__flashes = take_flashes(); ?>
    <?php if ($__flashes): ?>
      <div class="flashes no-print">
        <?php foreach ($__flashes as $f): ?>
          <div class="flash <?= e($f['kind']) ?>">
            <span class="ico"><?= $f['kind'] === 'error' ? '!!' : ($f['kind'] === 'warn' ? '!' : '&#10003;') ?></span>
            <span><?= e($f['text']) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
