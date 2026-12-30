<?php
/**
 * ============================================================================
 *  MODULE 1.0  User Management
 *  PROGRAM     lk_1002 Manage team manager accounts          (DFD 1.2)
 *  SCREEN      Figure 4.2 Team Manager Accounts              USER: Administrator
 * ============================================================================
 *  The administrator creates, edits, deactivates and resets the accounts
 *  of team managers. New accounts get a temporary password (made by
 *  makePassword() in assets/js/app.js; a reset uses temp_password() in
 *  includes/helpers.php) and must change it at first login.
 *
 *  Sections in this file (search for the letter, e.g. "[B]"):
 *   [A] Load the account being edited (?edit=ID)
 *   [B] Form actions: [B1] save account, [B2] reset password / activate
 *   [C] Account list data (search and paging)
 *   [B0] Heading band with the accounts box
 *   [E] Account list with Edit, Reset and Deactivate buttons (full width)
 *   [D] Account form (under the list)
 * ============================================================================
 */
require __DIR__ . '/../includes/init.php';
$admin = require_login('admin');
handle_context_switch($pdo);

/* ----------------------------------------------------------------------------
 *  [A] Load the account being edited (?edit=ID)
 * ---------------------------------------------------------------------------- */
$editId = (int) ($_GET['edit'] ?? $_POST['user_id'] ?? 0);
$form = ['full_name' => '', 'club_name' => '', 'phone' => '', 'email' => '', 'username' => '', 'temp_password' => '', 'must_change_pw' => 1];
$errors = [];

if ($editId) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ? AND role = 'team_manager'");
    $stmt->execute([$editId]);
    $editing = $stmt->fetch();
    if (!$editing) {
        flash('danger', 'Account not found.');
        redirect('admin/accounts.php');
    }
    $form = array_merge($form, $editing);
}

/* ----------------------------------------------------------------------------
 *  [B] Form actions (POST)
 * ---------------------------------------------------------------------------- */
if (is_post()) {
    check_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        // ---- [B1] Save a new or edited account (temporary password is hashed) ----
        foreach (['full_name', 'club_name', 'phone', 'email', 'username', 'temp_password'] as $k) {
            $form[$k] = input($k);
        }
        $form['must_change_pw'] = isset($_POST['must_change_pw']) ? 1 : 0;

        if ($form['full_name'] === '' || mb_strlen($form['full_name']) > 100) {
            $errors['full_name'] = 'Full name is required (up to 100 characters).';
        }
        if ($form['club_name'] === '' || mb_strlen($form['club_name']) > 150) {
            $errors['club_name'] = 'Club / team name is required (up to 150 characters).';
        }
        if (!preg_match('/^[0-9][0-9\- ]{8,13}$/', $form['phone'])) {
            $errors['phone'] = 'Enter a valid phone number, e.g. 012-345 6789.';
        }
        if ($form['email'] !== '' && !filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Enter a valid e-mail address or leave it empty.';
        }
        if (!preg_match('/^[A-Za-z0-9_]{4,50}$/', $form['username'])) {
            $errors['username'] = 'Username must be 4 to 50 letters, digits or underscores.';
        } else {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = ? AND user_id <> ?');
            $stmt->execute([$form['username'], $editId]);
            if ($stmt->fetchColumn() > 0) {
                $errors['username'] = 'This username is already used by another account.';
            }
        }
        if (!$editId && strlen($form['temp_password']) < 8) {
            $errors['temp_password'] = 'Temporary password must have at least 8 characters. Press Generate.';
        }

        if (!$errors) {
            if ($editId) {
                $pdo->prepare('UPDATE users SET full_name = ?, club_name = ?, phone = ?, email = ?, username = ? WHERE user_id = ?')
                    ->execute([$form['full_name'], $form['club_name'], $form['phone'], $form['email'] ?: null, $form['username'], $editId]);
                flash('success', 'Account of ' . $form['full_name'] . ' has been updated.');
            } else {
                $pdo->prepare("INSERT INTO users (full_name, username, password_hash, role, phone, email, club_name, status, must_change_pw)
                               VALUES (?, ?, ?, 'team_manager', ?, ?, ?, 'active', ?)")
                    ->execute([$form['full_name'], $form['username'], password_hash($form['temp_password'], PASSWORD_DEFAULT),
                        $form['phone'], $form['email'] ?: null, $form['club_name'], $form['must_change_pw']]);
                flash('success', 'Account created. Give these login details to the team manager: username <strong>'
                    . e($form['username']) . '</strong>, temporary password <code class="fs-6">' . e($form['temp_password']) . '</code>. '
                    . 'The password is shown only once.', true);
            }
            redirect('admin/accounts.php');
        }
    } elseif ($action === 'reset' || $action === 'toggle') {
        // ---- [B2] Reset the password, or activate / deactivate the account ----
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ? AND role = 'team_manager'");
        $stmt->execute([$id]);
        if ($acc = $stmt->fetch()) {
            if ($action === 'reset') {
                $pw = temp_password();
                $pdo->prepare('UPDATE users SET password_hash = ?, must_change_pw = 1 WHERE user_id = ?')
                    ->execute([password_hash($pw, PASSWORD_DEFAULT), $id]);
                flash('success', 'Password of <strong>' . e($acc['username']) . '</strong> has been reset. New temporary password: <code class="fs-6">'
                    . e($pw) . '</code> (shown only once).', true);
            } else {
                $new = $acc['status'] === 'active' ? 'inactive' : 'active';
                $pdo->prepare('UPDATE users SET status = ? WHERE user_id = ?')->execute([$new, $id]);
                flash('success', 'Account of ' . $acc['full_name'] . ($new === 'active' ? ' has been activated.' : ' has been deactivated.'));
            }
        }
        redirect('admin/accounts.php');
    }
}

/* ----------------------------------------------------------------------------
 *  [C] Account list data (search and paging)
 * ---------------------------------------------------------------------------- */
// List with search and paging (8 per page, as in the design)
$q = trim((string) ($_GET['q'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 8;
$where = "role = 'team_manager'";
$params = [];
if ($q !== '') {
    $where .= ' AND (full_name LIKE ? OR club_name LIKE ? OR username LIKE ?)';
    $params = array_fill(0, 3, '%' . $q . '%');
}
$stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE $where");
$stmt->execute($params);
$total = (int) $stmt->fetchColumn();
$pages = max(1, (int) ceil($total / $perPage));
$page = min($page, $pages);
$stmt = $pdo->prepare("SELECT u.*, (SELECT COUNT(*) FROM teams t WHERE t.manager_id = u.user_id) AS n_team FROM users u
                        WHERE $where ORDER BY full_name LIMIT $perPage OFFSET " . (($page - 1) * $perPage));
$stmt->execute($params);
$accounts = $stmt->fetchAll();

// Numbers for the box in the band: all team manager accounts, active ones, and ones still on a temporary password.
$nums = $pdo->query("SELECT COUNT(*) AS n, SUM(status = 'active') AS n_active, SUM(must_change_pw = 1) AS n_temp FROM users WHERE role = 'team_manager'")->fetch();
$nums = array_map('intval', $nums);
/** Two initials for the avatar of an account. */
$initials = function (string $name): string {
    $w = array_values(array_filter(preg_split('/\s+/', strtoupper($name))));
    return mb_substr($w[0] ?? '?', 0, 1) . (isset($w[1]) ? mb_substr($w[1], 0, 1) : '');
};

$pageTitle = 'Team Manager Accounts';
$active = 'Team Manager Accounts';
$crumb = 'Teams / Team Manager Accounts';
$pageCss = ['assets/css/home.css', 'assets/css/manager.css', 'assets/css/admin.css'];
require __DIR__ . '/../includes/header.php';

function field(string $name, string $label, array $form, array $errors, bool $req = true, string $ph = '', string $type = 'text'): void
{ ?>
    <label class="form-label <?= $req ? 'req' : '' ?>" for="<?= $name ?>"><?= e($label) ?></label>
    <input class="form-control <?= isset($errors[$name]) ? 'is-invalid' : '' ?>" type="<?= $type ?>" id="<?= $name ?>" name="<?= $name ?>"
           value="<?= e((string) $form[$name]) ?>" placeholder="<?= e($ph) ?>">
    <?php if (isset($errors[$name])): ?><div class="invalid-feedback"><?= e($errors[$name]) ?></div><?php endif;
}
?>
<!-- ===== [B0] Heading band with the accounts box ===== -->
<section class="dash-band reg-band">
    <div class="reg-band-main">
        <span class="crest crest-lg crest-new" aria-hidden="true"><i class="bi bi-person-badge"></i></span>
        <div>
            <p class="dash-kicker">Teams · Team manager accounts</p>
            <h1 class="dash-title">Team Manager Accounts</h1>
            <p class="dash-sub">Create a login for each team manager. They use it to register their team and players.</p>
        </div>
    </div>
    <div class="adm-progress" id="account-box">
        <span class="nm-kicker">Accounts</span>
        <div class="adm-progress-num"><b><?= $nums['n_active'] ?></b><span>of <?= $nums['n'] ?> active</span></div>
        <div class="sm-bar"><i style="width: <?= $nums['n'] ? round($nums['n_active'] / $nums['n'] * 100) : 0 ?>%"></i></div>
        <small><?= $nums['n_temp'] ? $nums['n_temp'] . ' still on a temporary password' : 'Every manager has set a password' ?></small>
    </div>
</section>

<!-- ===== [E] Account list with Edit, Reset and Deactivate buttons ===== -->
<div class="fx-list-head acc-head">
    <h2 class="block-title">Accounts<?= $q !== '' ? ' matching “' . e($q) . '”' : '' ?></h2>
    <form method="get" class="acc-search" role="search">
        <i class="bi bi-search"></i>
        <input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Search name, club or username" aria-label="Search accounts">
        <?php if ($q !== ''): ?><a href="<?= url('admin/accounts.php') ?>" class="acc-clear" aria-label="Clear the search"><i class="bi bi-x-lg"></i></a><?php endif; ?>
    </form>
    <a class="btn btn-gold btn-sm acc-new" href="<?= url('admin/accounts.php') ?>#acc-form"><i class="bi bi-plus-lg"></i> New account</a>
</div>
<?php if (!$accounts): ?>
    <p class="block-empty"><?= $q !== '' ? 'No account matches your search.' : 'No team manager accounts yet. Create the first one with the form below.' ?></p>
<?php else: ?>
    <ul class="acc-list" id="account-list">
        <?php foreach ($accounts as $a): $on = $a['status'] === 'active'; ?>
            <li class="acc-row <?= $on ? '' : 'is-off' ?> <?= (int) $a['user_id'] === $editId ? 'is-editing' : '' ?>">
                <span class="acc-avatar"><?= e($initials($a['full_name'])) ?></span>
                <div class="acc-name"><strong><?= e($a['full_name']) ?></strong><span><?= e($a['club_name'] ?: '–') ?></span></div>
                <div class="acc-login"><code><?= e($a['username']) ?></code><?php if ($a['must_change_pw']): ?><small><i class="bi bi-key"></i> Temporary password</small><?php endif; ?></div>
                <div class="acc-contact"><span><i class="bi bi-telephone"></i><?= e($a['phone']) ?></span><?php if ($a['email']): ?><span><i class="bi bi-envelope"></i><?= e($a['email']) ?></span><?php endif; ?></div>
                <div class="acc-teams"><b><?= (int) $a['n_team'] ?></b><span>team<?= $a['n_team'] == 1 ? '' : 's' ?></span></div>
                <span class="acc-state <?= $on ? 'is-on' : 'is-off' ?>"><?= $on ? 'Active' : 'Inactive' ?></span>
                <div class="acc-actions">
                    <a class="btn btn-sm btn-outline-secondary" href="?edit=<?= $a['user_id'] ?>#acc-form" title="Edit" aria-label="Edit <?= e($a['full_name']) ?>"><i class="bi bi-pencil"></i></a>
                    <form method="post" class="d-inline" onsubmit="return confirm('Reset the password of <?= e($a['username']) ?>?')">
                        <?= csrf_field() ?><input type="hidden" name="action" value="reset"><input type="hidden" name="id" value="<?= $a['user_id'] ?>">
                        <button class="btn btn-sm btn-outline-secondary" title="Reset password" aria-label="Reset password"><i class="bi bi-key"></i></button>
                    </form>
                    <form method="post" class="d-inline">
                        <?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= $a['user_id'] ?>">
                        <button class="btn btn-sm <?= $on ? 'btn-outline-danger' : 'btn-outline-success' ?>" title="<?= $on ? 'Deactivate: the manager can no longer log in' : 'Activate: the manager can log in again' ?>"><?= $on ? 'Deactivate' : 'Activate' ?></button>
                    </form>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
<div class="acc-foot">
    <span class="rules-hint">Showing <?= count($accounts) ?> of <?= $total ?> account<?= $total === 1 ? '' : 's' ?><?= $pages > 1 ? ' · Page ' . $page . ' of ' . $pages : '' ?></span>
    <?php if ($pages > 1): ?>
        <span class="ms-auto d-flex gap-1">
            <a class="btn btn-sm btn-outline-secondary <?= $page <= 1 ? 'disabled' : '' ?>" href="?page=<?= $page - 1 ?>&q=<?= urlencode($q) ?>"><i class="bi bi-chevron-left"></i> Prev</a>
            <a class="btn btn-sm btn-outline-secondary <?= $page >= $pages ? 'disabled' : '' ?>" href="?page=<?= $page + 1 ?>&q=<?= urlencode($q) ?>">Next <i class="bi bi-chevron-right"></i></a>
        </span>
    <?php endif; ?>
</div>

<!-- ===== [D] Account form (under the list) ===== -->
<form method="post" novalidate class="card reg-form mt-4" id="acc-form">
    <div class="card-header"><?= $editId ? 'Edit Account · ' . e($form['full_name']) : 'New Team Manager Account' ?></div>
    <div class="card-body">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="user_id" value="<?= $editId ?>">
        <div class="row g-4">
            <div class="col-xl-4">
                <h3 class="form-sec"><i class="bi bi-person"></i>Team manager</h3>
                <div class="mb-3"><?php field('full_name', 'Full name', $form, $errors, true, 'Team manager full name'); ?></div>
                <div><?php field('club_name', 'Club / team name', $form, $errors, true, 'e.g. Benut FC'); ?></div>
            </div>
            <div class="col-xl-4">
                <h3 class="form-sec"><i class="bi bi-telephone"></i>Contact</h3>
                <div class="mb-3"><?php field('phone', 'Phone number', $form, $errors, true, '01X-XXX XXXX'); ?></div>
                <div><?php field('email', 'Email', $form, $errors, false, 'name@email.com', 'email'); ?></div>
            </div>
            <div class="col-xl-4">
                <h3 class="form-sec"><i class="bi bi-shield-lock"></i>Login</h3>
                <div class="mb-3"><?php field('username', 'Username', $form, $errors, true, 'e.g. benutfc_manager'); ?></div>
                <?php if (!$editId): ?>
                    <label class="form-label req" for="temp_password">Temporary password</label>
                    <div class="input-group has-validation">
                        <input class="form-control pw-field <?= isset($errors['temp_password']) ? 'is-invalid' : '' ?>" id="temp_password" name="temp_password"
                               value="<?= e($form['temp_password']) ?>" placeholder="Press Generate">
                        <button class="btn btn-ink" type="button" onclick="document.getElementById('temp_password').value = makePassword()"><i class="bi bi-shuffle"></i> Generate</button>
                        <?php if (isset($errors['temp_password'])): ?><div class="invalid-feedback"><?= e($errors['temp_password']) ?></div><?php endif; ?>
                    </div>
                    <div class="form-check form-switch mt-3">
                        <input class="form-check-input" type="checkbox" role="switch" id="must_change_pw" name="must_change_pw" value="1" <?= $form['must_change_pw'] ? 'checked' : '' ?>>
                        <label class="form-check-label" for="must_change_pw">Must change password at first login</label>
                    </div>
                <?php else: ?>
                    <p class="rules-hint mb-0"><i class="bi bi-key me-1"></i>To give a new password, use the key button in the list. The new temporary password is shown once.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="card-footer reg-actions">
        <?php if ($editId || $errors): ?><a class="btn btn-outline-secondary" href="<?= url('admin/accounts.php') ?>">Cancel</a><?php endif; ?>
        <button class="btn btn-gold" type="submit"><?= $editId ? 'Save changes' : 'Create account' ?> <i class="bi bi-arrow-right"></i></button>
    </div>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>
