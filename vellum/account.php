<?php
/**
 * VELLUM — account: change password + record summary.
 */
require_once __DIR__ . '/includes/bootstrap.php';
$user = require_login();

$active = 'account';
$pageTitle = 'Account — ' . APP_NAME;

$errors = [];
$done = false;

if (is_post()) {
    csrf_verify();

    $current = (string)post('current_password');
    $new     = (string)post('new_password');
    $confirm = (string)post('confirm_password');

    if (!password_verify($current, $user['password_hash'])) {
        $errors['current_password'] = 'Your current password is not correct.';
    }
    if (strlen($new) < 8) {
        $errors['new_password'] = 'Use at least 8 characters.';
    } elseif (!preg_match('/[0-9]/', $new)) {
        $errors['new_password'] = 'Include at least one number.';
    } elseif ($new === $current) {
        $errors['new_password'] = 'Choose a password different from the current one.';
    }
    if ($new !== $confirm) {
        $errors['confirm_password'] = 'The new passwords do not match.';
    }

    if (!$errors) {
        $st = db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $st->execute([password_hash($new, PASSWORD_DEFAULT), $user['id']]);
        flash('ok', 'Password updated. Use the new one next time you sign in.');
        redirect('account.php');
    }
}

$b = load_biodata((int)$user['id']);
require_once __DIR__ . '/includes/header.php';
?>
<div class="grid-2">
  <div>
    <div class="card">
      <div class="card-head">
        <div><div class="kicker">Security</div><h2>Change password</h2></div>
        <span class="stamp muted spacer">Session protected</span>
      </div>

      <form method="post" data-validate novalidate action="<?= e(url('account.php')) ?>">
        <?= csrf_field() ?>
        <div class="field">
          <label for="current_password">Current password</label>
          <input type="password" id="current_password" name="current_password" required autocomplete="current-password">
          <div class="err-msg <?= isset($errors['current_password']) ? 'show' : '' ?>"><?= e($errors['current_password'] ?? '') ?></div>
        </div>
        <div class="field-row">
          <div class="field">
            <label for="new_password">New password</label>
            <input type="password" id="new_password" name="new_password" required minlength="8" data-minlength="8" autocomplete="new-password">
            <div class="err-msg <?= isset($errors['new_password']) ? 'show' : '' ?>"><?= e($errors['new_password'] ?? '') ?></div>
          </div>
          <div class="field">
            <label for="confirm_password">Confirm new password</label>
            <input type="password" id="confirm_password" name="confirm_password" required autocomplete="new-password">
            <div class="err-msg <?= isset($errors['confirm_password']) ? 'show' : '' ?>"><?= e($errors['confirm_password'] ?? '') ?></div>
          </div>
        </div>
        <div class="actions">
          <button class="btn" type="submit">Update password</button>
        </div>
      </form>
    </div>

    <div class="card plain">
      <div class="kicker">Privacy</div>
      <p class="small muted" style="margin:8px 0 0">
        Every page that touches your record starts with <span class="mono">require_login()</span> and filters by
        <span class="mono">user_id = $_SESSION['uid']</span>. There is no URL that exposes another user's bio-data,
        and the PDF endpoint builds only from your own row.
      </p>
    </div>
  </div>

  <aside class="stack">
    <div class="card plain">
      <div class="kicker">Account</div>
      <h2 style="font-size:18px;margin:6px 0 10px"><?= e($user['full_name']) ?></h2>
      <table class="tbl">
        <tr><td>Email</td><td style="text-align:right"><b><?= e($user['email']) ?></b></td></tr>
        <tr><td>Registered</td><td style="text-align:right"><b><?= e(pretty_date($user['created_at'])) ?></b></td></tr>
        <tr><td>Last sign-in</td><td style="text-align:right"><b><?= e(pretty_date($user['last_login'])) ?></b></td></tr>
        <tr><td>Sign-in count</td><td style="text-align:right"><b><?= (int)$user['login_count'] ?></b></td></tr>
        <tr><td>Bio-data saved</td><td style="text-align:right"><b><?= $b['id'] ? 'Yes' : 'Not yet' ?></b></td></tr>
        <tr><td>Total users</td><td style="text-align:right"><b><?= (int)user_count() ?></b></td></tr>
      </table>
      <div class="actions">
        <a class="btn ghost sm" href="<?= e(url('dashboard.php')) ?>">Dashboard</a>
        <a class="btn ghost sm" href="<?= e(url('logout.php')) ?>" data-confirm="Sign out of Vellum?">Log out</a>
      </div>
    </div>
  </aside>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
