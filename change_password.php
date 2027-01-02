<?php
/**
 * ============================================================================
 *  MODULE 1.0  User Management
 *  PROGRAM     Change password (part of lk_1001 / lk_1002)
 *  SCREEN      Change Password                               USER: Administrator, team manager
 * ============================================================================
 *  Team managers must use it after their first login, because their
 *  account starts with a temporary password (see admin/accounts.php).
 *
 *  Sections in this file (search for the letter, e.g. "[B]"):
 *   [A] Check the current password and save the new one
 *   [B0] Heading band   [B] Change password form with live checks
 * ============================================================================
 */
require __DIR__ . '/includes/init.php';
$user = require_login();

$errors = [];

/* ----------------------------------------------------------------------------
 *  [A] Check the current password and save the new one
 * ---------------------------------------------------------------------------- */
if (is_post()) {
    check_csrf();
    $current = $_POST['current'] ?? '';
    $new = $_POST['new'] ?? '';
    $confirm = $_POST['confirm'] ?? '';

    $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE user_id = ?');
    $stmt->execute([$user['user_id']]);
    $hash = $stmt->fetchColumn();

    if (!password_verify($current, (string) $hash)) {
        $errors['current'] = 'Current password is wrong.';
    }
    if (strlen($new) < 8) {
        $errors['new'] = 'New password must have at least 8 characters.';
    } elseif ($new === $current) {
        $errors['new'] = 'New password must be different from the current one.';
    }
    if ($new !== $confirm) {
        $errors['confirm'] = 'The two new passwords do not match.';
    }
    if (!$errors) {
        $pdo->prepare('UPDATE users SET password_hash = ?, must_change_pw = 0 WHERE user_id = ?')
            ->execute([password_hash($new, PASSWORD_DEFAULT), $user['user_id']]);
        $_SESSION['user']['must_change_pw'] = 0;
        flash('success', 'Your password has been changed.');
        redirect(home_for($user));
    }
}

$pageTitle = 'Change Password';
$active = '';
$pageCss = ['assets/css/home.css', 'assets/css/manager.css', 'assets/css/admin.css'];
require __DIR__ . '/includes/header.php';
$forced = !empty($user['must_change_pw']);
?>
<!-- ===== [B0] Heading band ===== -->
<section class="dash-band reg-band">
    <div class="reg-band-main">
        <span class="crest crest-lg crest-new rules-crest" aria-hidden="true"><i class="bi bi-key"></i></span>
        <div>
            <p class="dash-kicker">My account · <?= e($user['full_name']) ?></p>
            <h1 class="dash-title">Change password</h1>
            <p class="dash-sub"><?= $forced ? 'You are using a temporary password from the committee. Choose your own password to continue.' : 'Choose a new password for your account.' ?></p>
        </div>
    </div>
    <div class="reg-band-side">
        <span class="reg-status <?= $forced ? 'st-pending' : 'st-approved' ?>"><?= $forced ? 'Temporary password' : 'Own password' ?></span>
    </div>
</section>

<!-- ===== [B] Change password form ===== -->
<form method="post" novalidate class="pw-form">
    <?= csrf_field() ?>
    <div class="card reg-form mb-4">
        <div class="card-body">
            <div class="row g-4">
                <div class="col-lg-6">
                    <h3 class="form-sec"><i class="bi bi-lock"></i>Current password</h3>
                    <?php pw_field('current', $forced ? 'Temporary password' : 'Current password', $errors, 'current-password'); ?>
                </div>
                <div class="col-lg-6">
                    <h3 class="form-sec"><i class="bi bi-shield-lock"></i>New password</h3>
                    <?php pw_field('new', 'New password', $errors, 'new-password'); ?>
                    <?php pw_field('confirm', 'Confirm new password', $errors, 'new-password'); ?>
                    <ul class="pw-checks list-unstyled mb-0" id="pw-checks">
                        <li data-check="len"><i class="bi bi-circle"></i>At least 8 characters</li>
                        <li data-check="diff"><i class="bi bi-circle"></i>Different from the current password</li>
                        <li data-check="same"><i class="bi bi-circle"></i>Both new passwords match</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
    <div class="res-actions">
        <span class="rules-hint me-auto"><i class="bi bi-info-circle me-1"></i><?= $forced ? 'The other pages open once your own password is saved.' : 'You stay logged in after the change.' ?></span>
        <?php if (!$forced): ?><a class="btn btn-outline-secondary" href="<?= url(home_for($user)) ?>">Cancel</a><?php endif; ?>
        <button class="btn btn-gold" type="submit"><i class="bi bi-check-lg"></i> Save password</button>
    </div>
</form>
<?php
/** One password box with a show / hide button. */
function pw_field(string $name, string $label, array $errors, string $autocomplete): void
{ ?>
    <div class="mb-3">
        <label class="form-label req" for="<?= $name ?>"><?= e($label) ?></label>
        <div class="input-group pw-group">
            <input class="form-control <?= isset($errors[$name]) ? 'is-invalid' : '' ?>" type="password" id="<?= $name ?>" name="<?= $name ?>" autocomplete="<?= $autocomplete ?>" required>
            <button class="btn btn-outline-secondary pw-eye" type="button" aria-label="Show password" data-for="<?= $name ?>"><i class="bi bi-eye"></i></button>
            <?php if (isset($errors[$name])): ?><div class="invalid-feedback"><?= e($errors[$name]) ?></div><?php endif; ?>
        </div>
    </div>
<?php }
?>
<script>
// Show / hide a password, and tick the rules as the new password is typed.
document.querySelectorAll('.pw-eye').forEach(b => b.addEventListener('click', () => {
    const f = document.getElementById(b.dataset.for), show = f.type === 'password';
    f.type = show ? 'text' : 'password';
    b.querySelector('i').className = 'bi ' + (show ? 'bi-eye-slash' : 'bi-eye');
    b.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
}));
const pw = id => document.getElementById(id).value;
function pwChecks() {
    const ok = { len: pw('new').length >= 8, diff: pw('new') !== '' && pw('new') !== pw('current'), same: pw('confirm') !== '' && pw('new') === pw('confirm') };
    document.querySelectorAll('#pw-checks li').forEach(li => {
        const good = ok[li.dataset.check];
        li.classList.toggle('ok', good);
        li.querySelector('i').className = 'bi ' + (good ? 'bi-check-circle-fill' : 'bi-circle');
    });
}
['current', 'new', 'confirm'].forEach(id => document.getElementById(id).addEventListener('input', pwChecks));
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
