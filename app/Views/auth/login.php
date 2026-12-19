<?php use App\Core\Csrf; ?>
<div class="card login">
  <h1>📡 SmartFleet</h1>
  <p class="muted">GPS Fleet Tracking &amp; Management</p>
  <form method="post" action="<?= url('/login') ?>" novalidate>
    <?= Csrf::field() ?>
    <label>Email
      <input type="email" name="email" value="<?= e($old['email'] ?? '') ?>" autofocus required>
    </label>
    <?php if (isset($errors['email'])): ?><div class="err"><?= e($errors['email']) ?></div><?php endif; ?>
    <label>Password
      <input type="password" name="password" required>
    </label>
    <?php if (isset($errors['password'])): ?><div class="err"><?= e($errors['password']) ?></div><?php endif; ?>
    <label class="check"><input type="checkbox" name="remember" value="1"> Remember me for 30 days</label>
    <button class="btn block">Sign in</button>
  </form>
  <p class="muted small">Demo: admin@smartfleet.test / Admin@123</p>
</div>
