<?php
/**
 * ============================================================================
 *  MODULE 1.0  User Management
 *  PROGRAM     lk_1001 Log in and log out                    (DFD 1.1)
 *  SCREEN      Figure 4.1 Login                              USER: Administrator, team manager
 * ============================================================================
 *  Checks the username and password, then opens the dashboard of the
 *  user's role. Logging out is in logout.php.
 *
 *  Sections in this file (search for the letter, e.g. "[B]"):
 *   [A] Already logged in: go straight to the dashboard
 *   [B] Check the username and password (Login button)
 *   [C] Login screen (HTML): [C1] pitch panel, [C2] form. Styles: assets/css/login.css
 * ============================================================================
 */
require __DIR__ . '/includes/init.php';

/* ----------------------------------------------------------------------------
 *  [A] Already logged in: go straight to the dashboard
 * ---------------------------------------------------------------------------- */
if ($u = current_user()) {
    redirect(home_for($u));
}

$username = '';
$error = '';

/* ----------------------------------------------------------------------------
 *  [B] Check the username and password (Login button)
 * ---------------------------------------------------------------------------- */
if (is_post()) {
    check_csrf();
    $username = input('username');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Please enter your username and password.';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ?');
        $stmt->execute([$username]);
        $found = $stmt->fetch();
        if (!$found || !password_verify($password, $found['password_hash'])) {
            $error = 'Wrong username or password.';
        } elseif ($found['status'] !== 'active') {
            $error = 'This account has been deactivated. Please contact the committee.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'user_id' => (int) $found['user_id'],
                'full_name' => $found['full_name'],
                'username' => $found['username'],
                'role' => $found['role'],
                'must_change_pw' => (int) $found['must_change_pw'],
            ];
            if (!empty($_POST['remember'])) {
                // Keep the session cookie for 30 days on this device.
                $p = session_get_cookie_params();
                setcookie(session_name(), session_id(), ['expires' => time() + 30 * 86400, 'path' => $p['path'], 'httponly' => true, 'samesite' => 'Lax']);
            }
            if ($found['must_change_pw']) {
                redirect('change_password.php');
            }
            redirect(home_for($_SESSION['user']));
        }
    }
}
?>
<!-- ===== [C] Login screen (HTML): pitch panel on the left, form on the right ===== -->
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Log in · LigaKita</title>
    <link href="<?= url('assets/vendor/bootstrap/css/bootstrap.min.css') ?>" rel="stylesheet">
    <link href="<?= url('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') ?>" rel="stylesheet">
    <link href="<?= url('assets/css/app.css') ?>" rel="stylesheet">
    <link href="<?= url('assets/css/public.css') ?>" rel="stylesheet">
    <link href="<?= url('assets/css/login.css') ?>" rel="stylesheet">
</head>
<body class="login-page">
<main class="login-split">
    <!-- [C1] Pitch panel: brand, headline and the player artwork (same look as the home page) -->
    <section class="login-pitch">
        <a class="nav-brand" href="<?= url('index.php') ?>"><span class="nav-badge"><i class="bi bi-trophy-fill"></i></span><span class="nav-word">Liga<b>Kita</b></span></a>
        <div class="login-pitch-copy">
            <p class="login-kicker">Committee &amp; team managers</p>
            <h1 class="login-title">Matchday<br>starts <span>here.</span></h1>
            <p class="login-text">Set up tournaments, register your squad, record results and follow every table as it changes.</p>
        </div>
        <img class="login-art" src="<?= url('assets/img/hero-player.png') ?>" alt="" width="1018" height="1048" aria-hidden="true">
    </section>

    <!-- [C2] Login form -->
    <section class="login-panel">
        <div class="login-box">
            <p class="login-kicker">Welcome back</p>
            <h2 class="login-heading">Log in to LigaKita</h2>
            <p class="login-sub">Use the username and password given by the tournament committee.</p>

            <?php foreach (take_flashes() as $f): ?>
                <div class="alert alert-<?= e($f['type']) ?> py-2"><?= $f['message'] ?></div>
            <?php endforeach; ?>
            <?php if ($error): ?>
                <div class="alert alert-danger py-2"><i class="bi bi-exclamation-circle me-1"></i><?= e($error) ?></div>
            <?php endif; ?>

            <form method="post" novalidate>
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label req" for="username">Username</label>
                    <div class="login-field">
                        <i class="bi bi-person"></i>
                        <input class="form-control" id="username" name="username" value="<?= e($username) ?>" placeholder="Enter your username" autocomplete="username" autofocus required>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label req" for="password">Password</label>
                    <div class="login-field">
                        <i class="bi bi-lock"></i>
                        <input class="form-control" id="password" name="password" type="password" placeholder="Enter your password" autocomplete="current-password" required>
                        <button class="login-eye" type="button" id="toggle-pw" aria-label="Show password" aria-pressed="false"><i class="bi bi-eye"></i></button>
                    </div>
                </div>
                <div class="login-options">
                    <div class="form-check m-0">
                        <input class="form-check-input" type="checkbox" id="remember" name="remember" value="1">
                        <label class="form-check-label" for="remember">Remember me</label>
                    </div>
                    <span class="text-muted" title="Ask the committee to reset it">Forgot password? Ask the committee.</span>
                </div>
                <button class="btn login-btn w-100" type="submit">Log In <i class="bi bi-arrow-right ms-1"></i></button>
            </form>

            <a class="login-back" href="<?= url('index.php') ?>"><i class="bi bi-arrow-left me-1"></i>Back to fixtures and standings</a>
        </div>
    </section>
</main>
<script>
// Show / hide the password
(() => {
    const btn = document.getElementById('toggle-pw'), pw = document.getElementById('password');
    btn.addEventListener('click', () => {
        const show = pw.type === 'password';
        pw.type = show ? 'text' : 'password';
        btn.setAttribute('aria-pressed', show);
        btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        btn.firstElementChild.className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
    });
})();
</script>
</body>
</html>
