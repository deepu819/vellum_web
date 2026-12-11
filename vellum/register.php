<?php
/**
 * VELLUM — registration.
 * Server-side validation is authoritative; jQuery repeats it for a nicer feel.
 */
require_once __DIR__ . '/includes/bootstrap.php';

if (auth_user()) {
    redirect('dashboard.php');
}

$active = 'home';
$pageTitle = 'Create account — ' . APP_NAME;

$errors = [];
$old = ['full_name' => '', 'email' => ''];

if (is_post()) {
    csrf_verify();

    $old['full_name'] = trim((string)post('full_name'));
    $old['email']     = trim((string)post('email'));
    $password         = (string)post('password');
    $confirm          = (string)post('password_confirm');

    if ($old['full_name'] === '' || mb_strlen($old['full_name']) < 3) {
        $errors['full_name'] = 'Enter your full name (at least 3 characters).';
    } elseif (!preg_match("/^[A-Za-z][A-Za-z.\\s'-]{2,60}$/", $old['full_name'])) {
        $errors['full_name'] = 'Use letters, spaces and . \' - only.';
    }

    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Enter a valid email address.';
    } else {
        $st = db()->prepare('SELECT id FROM users WHERE email = ?');
        $st->execute([$old['email']]);
        if ($st->fetch()) {
            $errors['email'] = 'That email is already registered. Try signing in instead.';
        }
    }

    if (strlen($password) < 8) {
        $errors['password'] = 'Use at least 8 characters, including a number.';
    } elseif (!preg_match('/[0-9]/', $password)) {
        $errors['password'] = 'Include at least one number.';
    } elseif ($password !== $confirm) {
        $errors['password_confirm'] = 'The two passwords do not match.';
    }

    if (!$errors) {
        $st = db()->prepare('INSERT INTO users (full_name, email, password_hash, created_at, last_login, login_count) VALUES (?,?,?,?,?,1)');
        $st->execute([
            $old['full_name'],
            $old['email'],
            password_hash($password, PASSWORD_DEFAULT),
            now(),
            now(),
        ]);
        $uid = (int)db()->lastInsertId();

        // sensible defaults so the first preview is never broken
        save_prefs($uid, prefs_defaults());

        session_regenerate_id(true);
        $_SESSION['uid'] = $uid;

        flash('ok', 'Welcome to Vellum, ' . $old['full_name'] . '. Fill in your details to begin.');
        redirect('biodata.php');
    } else {
        flash('error', 'Some fields need attention — details are marked below.');
    }
}
require_once __DIR__ . '/includes/header.php';
?>
<div class="wrap" style="padding-top:8px">
  <div class="auth">
    <div class="auth-form">
      <div class="kicker mono small" style="color:var(--ink-3);letter-spacing:.2em;text-transform:uppercase;font-size:9.5px">New record</div>
      <h1 style="font-size:28px;margin:6px 0 6px">Create your account</h1>
      <p class="muted small" style="margin-bottom:22px">One account holds one bio-data, private to you.</p>

      <form method="post" data-validate novalidate action="<?= e(url('register.php')) ?>">
        <?= csrf_field() ?>

        <div class="field">
          <label for="full_name">Full name</label>
          <input type="text" id="full_name" name="full_name" value="<?= e($old['full_name']) ?>"
                 data-rule="name" required maxlength="60" autocomplete="name"
                 class="<?= isset($errors['full_name']) ? 'err' : '' ?>">
          <div class="err-msg <?= isset($errors['full_name']) ? 'show' : '' ?>"><?= e($errors['full_name'] ?? '') ?></div>
        </div>

        <div class="field">
          <label for="email">Email address</label>
          <input type="email" id="email" name="email" value="<?= e($old['email']) ?>"
                 data-rule="email" required autocomplete="email"
                 class="<?= isset($errors['email']) ? 'err' : '' ?>">
          <div class="err-msg <?= isset($errors['email']) ? 'show' : '' ?>"><?= e($errors['email'] ?? '') ?></div>
        </div>

        <div class="field-row">
          <div class="field">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required minlength="8"
                   data-minlength="8" autocomplete="new-password"
                   class="<?= isset($errors['password']) ? 'err' : '' ?>">
            <div class="err-msg <?= isset($errors['password']) ? 'show' : '' ?>"><?= e($errors['password'] ?? '') ?></div>
            <div class="hint">8+ characters, at least one number.</div>
          </div>
          <div class="field">
            <label for="password_confirm">Confirm password</label>
            <input type="password" id="password_confirm" name="password_confirm" required
                   autocomplete="new-password"
                   class="<?= isset($errors['password_confirm']) ? 'err' : '' ?>">
            <div class="err-msg <?= isset($errors['password_confirm']) ? 'show' : '' ?>"><?= e($errors['password_confirm'] ?? '') ?></div>
          </div>
        </div>

        <div class="actions">
          <button class="btn" type="submit">Create account</button>
          <a class="btn ghost" href="<?= e(url('login.php')) ?>">Sign in instead</a>
        </div>
      </form>
    </div>

    <aside class="auth-aside">
      <span class="stamp">Private by default</span>
      <h3>What you get</h3>
      <ul>
        <li>One bio-data record, editable any time</li>
        <li>Photograph upload with instant preview</li>
        <li>Three layouts and full typography control</li>
        <li>PDF download that mirrors the preview</li>
        <li>Strength meter showing what is still missing</li>
      </ul>
      <hr class="rule">
      <p class="small muted" style="margin:0">
        Passwords are stored with <span class="mono">password_hash()</span> — never in plain text.
      </p>
    </aside>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
