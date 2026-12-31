<?php
/**
 * ============================================================================
 *  SHARED      Helper functions used by every module
 * ============================================================================
 *  Loaded by includes/init.php.
 *
 *  Sections in this file (search for the letter, e.g. "[B]"):
 *   [A] Output, links and redirects
 *   [B] Flash messages
 *   [C] Form security (CSRF) and form input
 *   [D] Dates and temporary passwords (Module 1.0)
 *   [E] Fixed lists: competition formats and tie-breaks (Module 2.0)
 *   [F] Competition and category chosen in the top bar
 *   [G] Form error display and setup messages
 *   [H] Competition status (upcoming, ongoing, completed), set automatically
 * ============================================================================
 */

/* ----------------------------------------------------------------------------
 *  [A] Output, links and redirects
 * ---------------------------------------------------------------------------- */
/** Escape text for safe output in HTML. */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Build a URL inside the project, e.g. url('admin/accounts.php'). */
function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

/* ----------------------------------------------------------------------------
 *  [B] Flash messages
 * ---------------------------------------------------------------------------- */
/**
 * Store a one-time message shown on the next page. Types: success, danger, warning, info.
 * The message is escaped when shown, unless $html is true (only for messages whose values are already escaped).
 */
function flash(string $type, string $message, bool $html = false): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $html ? $message : e($message)];
}

function take_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

/* ----------------------------------------------------------------------------
 *  [C] Form security (CSRF) and form input
 * ---------------------------------------------------------------------------- */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/** Stop the request if the form did not come from this site. */
function check_csrf(): void
{
    $sent = $_POST['csrf'] ?? $_GET['csrf'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(400);
        exit('Invalid or expired form. Please go back, reload the page and try again.');
    }
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/** Trimmed text from the submitted form. */
function input(string $key, string $default = ''): string
{
    $value = $_POST[$key] ?? $default;
    return is_string($value) ? trim($value) : $default;
}

/* ----------------------------------------------------------------------------
 *  [D] Dates and temporary passwords (Module 1.0)
 * ---------------------------------------------------------------------------- */
/** Check a dd/mm/yyyy or yyyy-mm-dd date and return it as yyyy-mm-dd, or null if invalid. */
function valid_date(string $value): ?string
{
    $d = DateTime::createFromFormat('!Y-m-d', $value);
    return ($d && $d->format('Y-m-d') === $value) ? $value : null;
}

function format_date(?string $ymd): string
{
    return $ymd ? date('d/m/Y', strtotime($ymd)) : '–';
}

/** Random temporary password without look-alike characters (0/O, 1/l). */
function temp_password(int $length = 10): string
{
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
    $out = '';
    for ($i = 0; $i < $length; $i++) {
        $out .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return $out;
}

/* ----------------------------------------------------------------------------
 *  [E] Fixed lists: competition formats and tie-breaks (Module 2.0)
 * ---------------------------------------------------------------------------- */
const FORMATS = [
    'league' => 'League',
    'knockout' => 'Knockout',
    'group_knockout' => 'Group stage + Knockout',
];

/** Choices for the maximum number of teams of a category (categories.max_teams). */
const MAX_TEAMS = [8, 12, 16, 32];

/** Supervisor's rule: a competition can be deleted only while it is upcoming and no team has registered in it. */
function competition_deletable(PDO $pdo, int $competitionId): bool
{
    $s = $pdo->prepare("SELECT c.status = 'upcoming' AND NOT EXISTS (SELECT 1 FROM teams t JOIN categories k ON k.category_id = t.category_id WHERE k.competition_id = c.competition_id)
                          FROM competitions c WHERE c.competition_id = ?");
    $s->execute([$competitionId]);
    return (bool) $s->fetchColumn();
}

/** [number of groups, teams in the smallest group] of a category (0, 0 before the draw). */
function group_shape(PDO $pdo, int $catId): array
{
    $s = $pdo->prepare('SELECT COUNT(*) AS n, COALESCE(MIN(c), 0) AS m FROM (SELECT g.group_id, COUNT(gt.team_id) AS c FROM `groups` g
                          LEFT JOIN group_teams gt ON gt.group_id = g.group_id WHERE g.category_id = ? GROUP BY g.group_id) x');
    $s->execute([$catId]);
    $r = $s->fetch();
    return [(int) $r['n'], (int) $r['m']];
}

/** Round the knockout stage starts at after the groups (competition_rules.ko_teams): teams => round name. */
const KO_START = [16 => 'Round of 16', 8 => 'Quarter-final', 4 => 'Semi-final'];

const TIEBREAKS = [
    'GD' => 'Goal difference',
    'GF' => 'Goals scored',
    'H2H' => 'Head-to-head result',
    'FP' => 'Fewest cards (fair play)',
];

/* ---------- Selected competition and category (top bar of the admin pages) ---------- */

/* ----------------------------------------------------------------------------
 *  [F] Competition and category chosen in the top bar
 * ---------------------------------------------------------------------------- */
/** Change the selected competition/category when the top bar lists are used. */
function handle_context_switch(PDO $pdo): void
{
    if (isset($_GET['ctx_comp'])) {
        $_SESSION['ctx_comp'] = (int) $_GET['ctx_comp'];
        unset($_SESSION['ctx_cat']);
    }
    if (isset($_GET['ctx_cat'])) {
        $_SESSION['ctx_cat'] = (int) $_GET['ctx_cat'];
    }
}

/**
 * The competition chosen in the top bar, or null if none exist.
 * When nothing is chosen yet: the competition running today, else the next one to start, else the latest one.
 */
function current_competition(PDO $pdo): ?array
{
    $id = $_SESSION['ctx_comp'] ?? 0;
    $stmt = $pdo->prepare('SELECT * FROM competitions WHERE competition_id = ?');
    $stmt->execute([$id]);
    $comp = $stmt->fetch();
    if (!$comp) {
        $comp = $pdo->query('SELECT * FROM competitions
                               ORDER BY CURDATE() BETWEEN start_date AND end_date DESC, start_date > CURDATE() DESC,
                                        CASE WHEN start_date > CURDATE() THEN start_date END, start_date DESC, competition_id DESC
                               LIMIT 1')->fetch() ?: null;
        $_SESSION['ctx_comp'] = $comp['competition_id'] ?? 0;
    }
    return $comp;
}

/** The category chosen in the top bar (or the first of the competition), or null. */
function current_category(PDO $pdo): ?array
{
    $comp = current_competition($pdo);
    if (!$comp) {
        return null;
    }
    $stmt = $pdo->prepare('SELECT * FROM categories WHERE category_id = ? AND competition_id = ?');
    $stmt->execute([$_SESSION['ctx_cat'] ?? 0, $comp['competition_id']]);
    $cat = $stmt->fetch();
    if (!$cat) {
        $stmt = $pdo->prepare('SELECT * FROM categories WHERE competition_id = ? ORDER BY name LIMIT 1');
        $stmt->execute([$comp['competition_id']]);
        $cat = $stmt->fetch() ?: null;
        $_SESSION['ctx_cat'] = $cat['category_id'] ?? 0;
    }
    return $cat;
}

/* ---------- Form validation display ---------- */

/* ----------------------------------------------------------------------------
 *  [G] Form error display and setup messages
 * ---------------------------------------------------------------------------- */
/** "is-invalid" class when the field has an error. */
function inv(array $errors, string $key): string
{
    return isset($errors[$key]) ? 'is-invalid' : '';
}

/** Error message under a field. */
function err(array $errors, string $key): string
{
    return isset($errors[$key]) ? '<div class="invalid-feedback d-block">' . e($errors[$key]) . '</div>' : '';
}

/** Message shown on setup pages when no competition or category exists yet. */
function need_setup(string $what): void
{
    $link = $what === 'competition' ? url('admin/competition_form.php') : url('admin/categories.php');
    $text = $what === 'competition' ? 'Create a competition first.' : 'Add a category to this competition first.';
    echo '<div class="alert alert-info">' . e($text) . ' <a href="' . $link . '">Go there now</a>.</div>';
}

/* ----------------------------------------------------------------------------
 *  [H] Competition status (upcoming, ongoing, completed), set automatically
 * ---------------------------------------------------------------------------- */

/**
 * The administrator does not choose the status; the system sets it:
 *   upcoming  : when the competition is created, until its start date
 *   ongoing   : from the start date (or the first result), until it is finished
 *   completed : when every category has played its final (league: its last match)
 * Called when a competition is saved and when a result is saved or deleted (includes/results.php).
 */
function refresh_competition_status(PDO $pdo, int $competitionId): string
{
    $s = $pdo->prepare('SELECT format, start_date FROM competitions WHERE competition_id = ?');
    $s->execute([$competitionId]);
    $c = $s->fetch();
    if (!$c) {
        return '';
    }
    // Per category: matches, matches not played, finals, finals played, results.
    $s = $pdo->prepare("SELECT k.category_id, COUNT(m.match_id) AS n, SUM(m.status <> 'completed') AS open,
                               SUM(m.stage = 'final') AS finals, SUM(m.stage = 'final' AND m.status = 'completed') AS finals_done,
                               SUM(m.status = 'completed') AS done
                          FROM categories k LEFT JOIN matches m ON m.category_id = k.category_id
                         WHERE k.competition_id = ? GROUP BY k.category_id");
    $s->execute([$competitionId]);
    $cats = array_filter($s->fetchAll(), fn ($k) => (int) $k['n'] > 0);   // categories with fixtures
    $finished = $cats && !array_filter($cats, fn ($k) => $c['format'] === 'league'
        ? (int) $k['open'] > 0
        : (int) $k['finals'] === 0 || (int) $k['finals_done'] < (int) $k['finals']);
    $started = $c['start_date'] <= date('Y-m-d') || array_sum(array_column($cats, 'done')) > 0;
    $status = $finished ? 'completed' : ($started ? 'ongoing' : 'upcoming');
    $pdo->prepare('UPDATE competitions SET status = ? WHERE competition_id = ?')->execute([$status, $competitionId]);
    return $status;
}

/** Competitions whose start date has come are ongoing (run on every page by includes/init.php). */
function start_due_competitions(PDO $pdo): void
{
    $pdo->exec("UPDATE competitions SET status = 'ongoing' WHERE status = 'upcoming' AND start_date <= CURDATE()");
}
