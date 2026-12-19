<?php use App\Core\{Auth, Csrf, Request}; $me = Auth::user(); ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?> · SmartFleet</title>
  <link rel="stylesheet" href="<?= url('assets/style.css') ?>">
  <?php if ($leaflet): ?><link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"><?php endif; ?>
</head>
<body data-base="<?= e(Request::basePath()) ?>" data-csrf="<?= e(Csrf::token()) ?>">
<?php if ($me): ?>
<header class="nav">
  <a class="brand" href="<?= url('/') ?>">📡 SmartFleet</a>
  <nav>
    <a href="<?= url('/') ?>">Dashboard</a>
    <a href="<?= url('/vehicles') ?>">Vehicles</a>
    <a href="<?= url('/trips') ?>">Trips</a>
    <a href="<?= url('/alerts') ?>">Alerts</a>
  </nav>
  <form method="post" action="<?= url('/logout') ?>" class="who">
    <?= Csrf::field() ?>
    <span><?= e($me['name']) ?> <em class="role"><?= e($me['role']) ?></em></span>
    <button class="btn small ghost">Logout</button>
  </form>
</header>
<?php endif; ?>
<main>
  <?php foreach (pull_flash() as [$type, $msg]): ?>
    <div class="flash <?= e($type) ?>"><?= e($msg) ?></div>
  <?php endforeach; ?>
  <?= $content ?>
</main>
<?php if ($leaflet): ?><script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script><?php endif; ?>
<?php foreach ($scripts as $s): ?><script src="<?= url($s) ?>"></script><?php endforeach; ?>
</body>
</html>
