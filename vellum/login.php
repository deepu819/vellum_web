<?php
/**
 * VELLUM — sign in.
 */
require_once __DIR__ . '/includes/bootstrap.php';

if (auth_user()) {
    redirect('dashboard.php');
}

$active = 'home';
$pageTitle = 'Sign in — ' . APP_NAME;

$error = '';
$email = '';
$attempts = $_SESSION['login_attempts'] ?? 0;
$lockedUntil = $_SESSION['login_locked_until'] ?? 0;

if (is_post()) {
    csrf_verify();

    if ($lockedUntil > time()) {
        $error = 'Too many attempts. Please wait ' . ceil(($lockedUntil - time()) / 60) . ' minute(s).';
    } else {
        $email    = trim((string)post('email'));
        $password = (string)post('password');

        if ($email === '' || $password === '') {
            $error = 'Both email and password are required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'That does not look like a valid email address.';
        } else {
            $st = db()->prepare('SELECT * FROM users WHERE email = ?');
            $st->execute([$email]);
            $u = $st->fetch();

            if ($u && password_verify($password, $u['password_hash'])) {
                unset($_SESSION['login_attempts'], $_SESSION['login_locked_until']);
                session_regenerate_id(true);
                $_SESSION['uid'] = (int)$u['id'];

                $up = db()->prepare('UPDATE users SET last_login = ?, login_count = login_count + 1 WHERE id = ?');
                $up->execute([now(), $u['id']]);

                unset($_SESSION['intended']);
                flash('ok', 'Signed in. Last visit was ' . pretty_date($u['last_login']) . '.');
                redirect('dashboard.php');
            }

            $attempts++;
            $_SESSION['login_attempts'] = $attempts;
            if ($attempts >= 5) {
                $_SESSION['login_locked_until'] = time() + 300;
                $_SESSION['login_attempts'] = 0;
            }
            $error = 'Email or password is incorrect.' . ($attempts >= 3 ? ' ' . (5 - $attempts) . ' attempt(s) left before a short lockout.' : '');
        }
    }
}
require_once __DIR__ . '/includes/header.php';
?>
<div class="wrap" style="padding-top:8px">
  <div class="auth">
    <div class="auth-form">
      <div class="mono small" style="color:var(--ink-3);letter-spacing:.2em;text-transform:uppercase;font-size:9.5px">Returning user</div>
      <h1 style="font-size:28px;margin:6px 0 6px">Welcome back</h1>
      <p class="muted small" style="margin-bottom:22px">Sign in to view, edit or download your bio-data.</p>

      <?php if ($error): ?>
        <div class="flash error" style="margin-bottom:16px">
          <span class="ico">!!</span><span><?= e($error) ?></span>
        </div>
      <?php endif; ?>

      <form method="post" data-validate novalidate action="<?= e(url('login.php')) ?>">
        <?= csrf_field() ?>
        <div class="field">
          <label for="email">Email address</label>
          <input type="email" id="email" name="email" value="<?= e($email) ?>" data-rule="email" required autocomplete="email" autofocus>
        </div>
        <div class="field">
          <label for="password">Password</label>
          <input type="password" id="password" name="password" required autocomplete="current-password">
        </div>
        <div class="actions">
          <button class="btn" type="submit">Sign in</button>
          <a class="btn ghost" href="<?= e(url('register.php')) ?>">Create account</a>
        </div>
      </form>
    </div>

    <aside class="auth-aside">
      <span class="stamp sage">Session secured</span>
      <h3>Your sheet, only yours</h3>
      <ul>
        <li>Every query is filtered by your session ID</li>
        <li>Opening someone else's record returns "not found"</li>
        <li>Idle sessions expire after four hours</li>
        <li>Password changes require the current password</li>
      </ul>
      <hr class="rule">
      <p class="small muted" style="margin:0">
        Lost your password? Ask the lab instructor to reset it from the
        <span class="mono">users</span> table — there is no email server on localhost.
      </p>
    </aside>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
