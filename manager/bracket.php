<?php
/**
 * ============================================================================
 *  MODULE 8.0  Standings, Brackets and Public Portal
 *  PROGRAM     lk_8002 Knockout bracket (team manager view)   (DFD 8.2)
 *  SCREEN      Figure 4.19 Knockout Bracket                   USER: Team manager
 * ============================================================================
 *  The knockout bracket of the category of the team chosen in the top bar,
 *  drawn by render_bracket() in includes/portal.php with the team's matches
 *  marked, plus where the team is in the knockout stage: its next match, how
 *  far it went, or (while the groups are still being played) the place it
 *  would take in the bracket if the group stage ended today.
 *
 *  Sections in this file (search for the letter, e.g. "[B]"):
 *   [A] Load the bracket and the team's knockout matches; work out its status
 *   [B0] Heading band: team and knockout status
 *   [B] The team's path: one step per round up to the champion
 *   [C] The bracket
 *  Styles: assets/css/console.css, home.css (crests), manager.css
 * ============================================================================
 */
require __DIR__ . '/../includes/init.php';
$user = require_login('team_manager');
$team = current_team($pdo, $user);
if (!$team) {
    flash('info', 'Register your team first.');
    redirect('manager/team.php');
}

/* ----------------------------------------------------------------------------
 *  [A] Load the bracket and the team's knockout matches; work out its status
 * ---------------------------------------------------------------------------- */
$teamId = (int) $team['team_id'];
$s = $pdo->prepare('SELECT * FROM competitions WHERE competition_id = ?');
$s->execute([$team['competition_id']]);
$comp = $s->fetch();
$s = $pdo->prepare('SELECT * FROM categories WHERE category_id = ?');
$s->execute([$team['category_id']]);
$cat = $s->fetch();
$rules = category_rules($pdo, (int) $cat['category_id']);
$hasKo = $comp['format'] !== 'league';

$all = $hasKo ? category_matches($pdo, (int) $cat['category_id']) : [];
$koAll = array_values(array_filter($all, fn ($m) => $m['stage'] !== 'group'));
$labels = $koAll ? ko_published_labels($pdo, $comp, $cat, $rules, $all) : [];
$rounds = array_values(array_unique(array_column($koAll, 'stage')));   // r16, qf, sf, final in order

// The team's knockout matches by round, with the result from its side.
$rec = team_record($pdo, $teamId);
$mine = [];
foreach (array_merge($rec['matches'], $rec['upcoming']) as $m) {
    if ($m['stage'] !== 'group') {
        $w = $m['status'] === 'completed' ? winner_side($m) : null;
        $m['won'] = $w ? $w === $m['side'] : null;
        $other = $m['side'] === 'home' ? 'away' : 'home';
        $m['opp_label'] = side_name($m, $other, $all, $labels);
        $mine[$m['stage']] = $m;
    }
}
$scoreText = function (array $m): string {
    $o = $m['side'] === 'home' ? 'away' : 'home';
    return $m['for'] . '–' . $m['against'] . ($m['home_pens'] !== null ? ' (' . $m[$m['side'] . '_pens'] . '–' . $m[$o . '_pens'] . ' pens)' : '');
};

// The team's group place now, and the bracket place it would take if the group stage ended today.
$standings = $comp['format'] === 'group_knockout' ? group_standings($pdo, (int) $cat['category_id'], $rules) : [];
$me = null;
foreach ($standings as $g) {
    foreach ($g['rows'] as $r) {
        if ($r['team_id'] === $teamId) {
            $me = $r + ['group_name' => $g['name']];
        }
    }
}
$groupsDone = $standings && !array_filter($standings, fn ($g) => !$g['total'] || $g['played'] < $g['total']);
$myLabel = null;
if ($me && in_array($teamId, qualifying_ids($standings, $comp, $rules), true)) {
    $q = (int) ($rules['qualify_per_group'] ?? 0);
    if ($me['pos'] <= $q) {
        $myLabel = ($me['pos'] === 1 ? 'Winner' : ($me['pos'] === 2 ? 'Runner-up' : ordinal($me['pos']) . ' place')) . ' Group ' . $me['group_name'];
    } else {
        $k = array_search($teamId, array_column(rank_place($standings, $q + 1), 'team_id'), true);
        $myLabel = 'Best ' . ordinal($q + 1) . ' place #' . ($k + 1);
    }
}
$slot = null;   // [match, side] of the place named $myLabel in the published bracket
foreach ($koAll as $m) {
    foreach (['home', 'away'] as $sd) {
        if ($myLabel && !$m[$sd . '_team_id'] && side_name($m, $sd, $all, $labels) === $myLabel) {
            $slot = [$m, $sd];
        }
    }
}

// Status for the band: [kicker, headline, detail, icon, style].
$last = $mine ? end($mine) : null;
$next = array_values(array_filter($mine, fn ($m) => $m['status'] !== 'completed'))[0] ?? null;
$status = null;
if (!$hasKo) {
    $status = ['League', 'No knockout stage', 'The league table decides the champion.', 'bi-table', ''];
} elseif ($last && $last['stage'] === 'final' && $last['won'] !== null) {
    $status = $last['won'] ? ['Knockout stage', 'Champions', 'Won the final ' . $scoreText($last) . ' v ' . $last['opponent'] . '.', 'bi-trophy-fill', 'is-gold']
                           : ['Knockout stage', 'Runner-up', 'Lost the final ' . $scoreText($last) . ' to ' . $last['opponent'] . '.', 'bi-award-fill', 'is-silver'];
} elseif ($last && $last['won'] === false) {
    $status = ['Knockout stage', 'Out in the ' . strtolower(STAGE_NAMES[$last['stage']]), 'Lost ' . $scoreText($last) . ' to ' . $last['opponent'] . '.', 'bi-x-circle', 'is-out'];
} elseif ($next) {
    $status = ['Next · ' . STAGE_NAMES[$next['stage']], 'v ' . $next['opp_label'], ($next['slot_date'] ? date('D d/m/Y', strtotime($next['slot_date'])) . ', ' . format_kickoff($next['kickoff']) : 'Date to be decided') . ' · Match ' . $next['match_no'], 'bi-calendar-event', 'is-next'];
} elseif ($mine) {
    $status = ['Knockout stage', 'Through to the next round', 'Waiting for the next match to be set.', 'bi-check-circle-fill', 'is-next'];
} elseif ($standings && $groupsDone && $koAll && !$slot) {
    $status = ['Knockout stage', 'Did not qualify', $me ? 'Finished ' . ordinal($me['pos']) . ' in Group ' . $me['group_name'] . '.' : 'The team was not in the draw.', 'bi-x-circle', 'is-out'];
} elseif ($me) {
    $status = ['Group ' . $me['group_name'] . ' · ' . ordinal($me['pos']) . ' now', $myLabel ? 'In a qualifying place' : 'Outside the qualifying places',
               $slot ? 'If the groups ended today: ' . STAGE_NAMES[$slot[0]['stage']] . ', match ' . $slot[0]['match_no'] . ', as ' . $myLabel . '.' : ($koAll ? 'The knockout places are filled after the group stage.' : 'The knockout fixtures have not been published yet.'),
               $myLabel ? 'bi-arrow-up-right-circle' : 'bi-hourglass-split', $myLabel ? 'is-next' : ''];
} elseif (!$koAll) {
    $status = ['Knockout stage', 'Not published yet', 'The bracket appears once the committee publishes the knockout fixtures.', 'bi-hourglass-split', ''];
}

$pageTitle = 'Knockout Bracket';
$active = 'Knockout Bracket';
$pageCss = ['assets/css/home.css', 'assets/css/manager.css'];
require __DIR__ . '/../includes/header.php';
?>
<!-- ===== [B0] Heading band: team and knockout status ===== -->
<section class="dash-band reg-band">
    <div class="reg-band-main">
        <?= team_crest($team['team_name'], $team['logo_path'] ?? null, 'crest-lg') ?>
        <div>
            <p class="dash-kicker">Knockout bracket</p>
            <h1 class="dash-title"><?= e($team['team_name']) ?></h1>
            <p class="dash-sub"><?= e($team['comp_name']) ?> · <?= e($team['cat_name']) ?></p>
        </div>
    </div>
    <?php if ($status): ?>
        <div class="ko-status <?= $status[4] ?>" id="ko-status">
            <span class="ko-status-icon"><i class="bi <?= $status[3] ?>"></i></span>
            <div>
                <span class="nm-kicker"><?= e($status[0]) ?></span>
                <strong><?= e($status[1]) ?></strong>
                <small><?= e($status[2]) ?></small>
            </div>
        </div>
    <?php endif; ?>
</section>

<?php if (!$hasKo): ?>
    <div class="block-empty"><i class="bi bi-info-circle me-2"></i>This competition is a league, so it has no knockout stage. See <a href="<?= url('manager/standings.php') ?>">Standings</a>.</div>
<?php elseif (!$koAll): ?>
    <div class="block-empty"><i class="bi bi-diagram-3 me-2"></i>The knockout bracket has not been published yet. It appears here once the committee publishes the knockout fixtures.</div>
<?php else: ?>
    <!-- ===== [B] The team's path: one step per round up to the champion ===== -->
    <?php if ($mine || $slot): ?>
        <section class="mb-4" id="ko-path">
            <h2 class="block-title">Your path</h2>
            <ol class="ko-path">
                <?php $out = false; $started = false;
                foreach ($rounds as $st):
                    $m = $mine[$st] ?? null;
                    if ($m) {
                        $state = $m['status'] !== 'completed' ? 'is-next' : ($m['won'] ? 'is-won' : 'is-lost');
                        $detail = $m['status'] === 'completed' ? ($m['won'] ? 'Won ' : 'Lost ') . $scoreText($m) . ' v ' . $m['opponent']
                                                               : ($m['slot_date'] ? date('D d/m', strtotime($m['slot_date'])) . ' · ' : '') . 'v ' . $m['opp_label'];
                        $started = true;
                    } elseif ($slot && $slot[0]['stage'] === $st) {
                        [$state, $detail, $started] = ['is-maybe', 'Match ' . $slot[0]['match_no'] . ' · as ' . $myLabel . ' (if the groups ended today)', true];
                    } elseif (!$started) {
                        [$state, $detail] = ['is-bye', 'Bye: went straight to the next round'];
                    } else {
                        [$state, $detail] = [$out ? 'is-gone' : 'is-todo', $out ? '' : 'To be played'];
                    }
                    if ($state === 'is-lost') { $out = true; } ?>
                    <li class="<?= $state ?>">
                        <span class="ko-dot"><?= ['is-won' => '<i class="bi bi-check-lg"></i>', 'is-lost' => '<i class="bi bi-x-lg"></i>', 'is-next' => '<i class="bi bi-play-fill"></i>'][$state] ?? '' ?></span>
                        <span class="ko-round"><?= e(STAGE_NAMES[$st]) ?></span>
                        <span class="ko-detail"><?= e($detail) ?></span>
                    </li>
                <?php endforeach; ?>
                <?php $champ = $status && $status[1] === 'Champions'; ?>
                <li class="ko-cup <?= $champ ? 'is-won' : ($out ? 'is-gone' : 'is-todo') ?>">
                    <span class="ko-dot"><i class="bi bi-trophy-fill"></i></span>
                    <span class="ko-round">Champion</span>
                    <span class="ko-detail"><?= $champ ? 'Your team won the cup' : ($out ? '' : 'Win every round') ?></span>
                </li>
            </ol>
        </section>
    <?php endif; ?>

    <!-- ===== [C] The bracket ===== -->
    <section id="bracket-block">
        <h2 class="block-title">Bracket</h2>
        <div class="mgr-bracket"><?php render_bracket($pdo, $comp, $cat, $rules, $teamId, true, $slot ? [(int) $slot[0]['match_id'], $slot[1]] : null); ?></div>
        <p class="small text-muted d-md-none mt-2 mb-0"><i class="bi bi-arrows me-1"></i>Swipe the bracket sideways to see every round.</p>
        <p class="st-legend"><span><i class="st-sw st-sw-me"></i>Your team's matches</span><span><i class="st-sw st-sw-win"></i>Winner</span><?php if ($slot): ?><span><i class="st-sw st-sw-maybe"></i>Your place if the groups ended today</span><?php endif; ?><span>Places not filled yet show where the team comes from, e.g. "Winner Group A".</span></p>
    </section>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
