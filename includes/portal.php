<?php
/**
 * ============================================================================
 *  MODULE 8.0  Standings, Brackets and Public Portal : shared functions
 * ============================================================================
 *  Used by : index.php, tournament.php          (lk_8002 Public portal)
 *            admin/standings.php                 (lk_8001 Calculate group standings)
 *            admin/knockout.php                  (bracket, Module 7.0)
 *            manager/fixtures.php, standings.php, bracket.php (lk_8003)
 *  Tables  : competitions, categories (D2), teams, players (D4: names only),
 *            matches (D5), match_results, match_events (D6)
 *  The group tables themselves are worked out in includes/standings.php.
 *  Public pages never show a player's date of birth, ID number or photo.
 *
 *  Sections in this file (search for the letter, e.g. "[B]"):
 *   [A] Lists of matches (upcoming, results) with names and scores
 *   [B] Top scorers (lk_8001) and a team's record (lk_8003)
 *   [C] Category summary: number of teams, stage, recent updates
 *   [D] Display parts: group tables, bracket, top scorer bars, match row
 * ============================================================================
 */

/* ----------------------------------------------------------------------------
 *  [A] Lists of matches (upcoming, results) with names and scores
 * ---------------------------------------------------------------------------- */

/**
 * Published matches with competition, category, slot, venue, team names and result.
 * $where is SQL added after WHERE (with ? placeholders for $params).
 */
function portal_matches(PDO $pdo, string $where, array $params, string $order, int $limit = 0): array
{
    $s = $pdo->prepare("SELECT m.*, c.competition_id, c.name AS comp_name, c.format AS comp_format, k.name AS cat_name, s.slot_date, s.kickoff, v.name AS venue,
                               g.group_name, h.team_name AS home_name, a.team_name AS away_name, h.logo_path AS home_logo, a.logo_path AS away_logo,
                               r.home_score, r.away_score, r.home_score_et, r.away_score_et, r.home_pens, r.away_pens, r.recorded_at
                          FROM matches m
                          JOIN categories k ON k.category_id = m.category_id
                          JOIN competitions c ON c.competition_id = k.competition_id
                     LEFT JOIN match_slots s ON s.slot_id = m.slot_id
                     LEFT JOIN venues v ON v.venue_id = s.venue_id
                     LEFT JOIN `groups` g ON g.group_id = m.group_id
                     LEFT JOIN teams h ON h.team_id = m.home_team_id
                     LEFT JOIN teams a ON a.team_id = m.away_team_id
                     LEFT JOIN match_results r ON r.match_id = m.match_id
                         WHERE $where ORDER BY $order" . ($limit ? ' LIMIT ' . (int) $limit : ''));
    $s->execute($params);
    return $s->fetchAll();
}

/**
 * Next scheduled matches of one category, or of every competition when $categoryId is null.
 * Across all competitions only matches from today on are listed; inside one category the next
 * match is the first one still scheduled, even when its day has passed and the result is not in yet.
 */
function upcoming_matches(PDO $pdo, ?int $categoryId, int $limit): array
{
    return portal_matches($pdo, "m.status = 'scheduled' AND s.slot_date IS NOT NULL" . ($categoryId ? ' AND m.category_id = ?' : ' AND s.slot_date >= CURDATE()'),
                          $categoryId ? [$categoryId] : [], 's.slot_date, s.kickoff, m.match_no', $limit);
}

/** Latest results of one category, or of every competition when $categoryId is null. */
function latest_results(PDO $pdo, ?int $categoryId, int $limit): array
{
    return portal_matches($pdo, "m.status = 'completed'" . ($categoryId ? ' AND m.category_id = ?' : ''),
                          $categoryId ? [$categoryId] : [], 's.slot_date DESC, s.kickoff DESC, m.match_no DESC', $limit);
}

/** Goals and cards of the completed matches of a category: [match_id => [event, ...]] in minute order. */
function category_events(PDO $pdo, int $categoryId): array
{
    $s = $pdo->prepare('SELECT e.match_id, e.event_type, e.minute, p.full_name, tp.jersey_no, tp.team_id, t.team_name
                          FROM match_events e JOIN matches m ON m.match_id = e.match_id
                          JOIN team_players tp ON tp.team_player_id = e.team_player_id
                          JOIN players p ON p.player_id = tp.player_id JOIN teams t ON t.team_id = tp.team_id
                         WHERE m.category_id = ? ORDER BY e.match_id, e.minute, e.event_id');
    $s->execute([$categoryId]);
    $out = [];
    foreach ($s->fetchAll() as $e) {
        $out[$e['match_id']][] = $e;
    }
    return $out;
}

/** Short status of a match for the public lists: FT, AET, Pens, Upcoming, Postponed. */
function match_status_label(array $m): string
{
    if ($m['status'] === 'postponed') {
        return 'Postponed';
    }
    if ($m['status'] !== 'completed' || $m['home_score'] === null) {
        return 'Upcoming';
    }
    return $m['home_pens'] !== null ? 'Pens' : ($m['home_score_et'] !== null ? 'AET' : 'FT');
}

/** "Group A", "League", "Quarter-final" ... A league is one group, so its matches show "League". */
function stage_text(array $m, ?string $format = null): string
{
    $format ??= $m['comp_format'] ?? null;
    if ($m['stage'] !== 'group') {
        return STAGE_NAMES[$m['stage']];
    }
    return $format === 'league' || empty($m['group_name']) ? 'League' : 'Group ' . $m['group_name'];
}

/* ----------------------------------------------------------------------------
 *  [B] Top scorers (lk_8001) and a team's record (lk_8003)
 * ---------------------------------------------------------------------------- */

/**
 * Goals per player in a category, own goals not counted, most goals first. Players with the
 * same number of goals share a rank (1, 2, 3, 3, 5 ...). "matches" is the number of matches
 * the player's team has played (the system has no line-ups).
 */
function top_scorers(PDO $pdo, int $categoryId, int $limit = 0): array
{
    $s = $pdo->prepare("SELECT tp.team_player_id, p.full_name, tp.jersey_no, t.team_id, t.team_name, COUNT(*) AS goals,
                               (SELECT COUNT(*) FROM matches m2 WHERE m2.status = 'completed' AND (m2.home_team_id = t.team_id OR m2.away_team_id = t.team_id)) AS matches
                          FROM match_events e JOIN matches m ON m.match_id = e.match_id
                          JOIN team_players tp ON tp.team_player_id = e.team_player_id
                          JOIN players p ON p.player_id = tp.player_id JOIN teams t ON t.team_id = tp.team_id
                         WHERE m.category_id = ? AND e.event_type = 'goal'
                      GROUP BY tp.team_player_id, p.full_name, tp.jersey_no, t.team_id, t.team_name
                      ORDER BY goals DESC, p.full_name");
    $s->execute([$categoryId]);
    $rows = $s->fetchAll();
    foreach ($rows as $i => &$r) {
        $r['goals'] = (int) $r['goals'];
        $r['rank'] = $i > 0 && $rows[$i - 1]['goals'] === $r['goals'] ? $rows[$i - 1]['rank'] : $i + 1;
    }
    unset($r);
    return $limit ? array_slice($rows, 0, $limit) : $rows;
}

/**
 * Matches of one team with the result from the team's side:
 * ['matches' => [match + 'opponent', 'for', 'against', 'outcome' W/D/L], 'upcoming' => [scheduled or
 *  postponed matches, with 'opponent'], 'next' => first scheduled match with a date, or null,
 *  'record' => ['p', 'w', 'd', 'l', 'gf', 'ga']]. A knockout match decided on penalties counts
 * as a draw (D) in the record, with the shoot-out shown next to the score.
 */
function team_record(PDO $pdo, int $teamId): array
{
    $all = portal_matches($pdo, 'm.home_team_id = ? OR m.away_team_id = ?', [$teamId, $teamId], 's.slot_date IS NULL, s.slot_date, s.kickoff');
    $out = ['matches' => [], 'upcoming' => [], 'next' => null, 'record' => ['p' => 0, 'w' => 0, 'd' => 0, 'l' => 0, 'gf' => 0, 'ga' => 0]];
    foreach ($all as $m) {
        $side = (int) $m['home_team_id'] === $teamId ? 'home' : 'away';
        $other = $side === 'home' ? 'away' : 'home';
        $m['opponent'] = $m[$other . '_name'] ?? 'To be decided';
        $m['side'] = $side;
        if ($m['status'] === 'completed' && $m['home_score'] !== null) {
            $m['for'] = (int) ($m[$side . '_score_et'] ?? $m[$side . '_score']);
            $m['against'] = (int) ($m[$other . '_score_et'] ?? $m[$other . '_score']);
            $m['outcome'] = $m['for'] > $m['against'] ? 'W' : ($m['for'] === $m['against'] ? 'D' : 'L');
            $r = &$out['record'];
            $r['p']++;
            $r[strtolower($m['outcome'])]++;
            $r['gf'] += $m['for'];
            $r['ga'] += $m['against'];
            unset($r);
            $out['matches'][] = $m;
        } else {
            // Scheduled or postponed: every one is kept in 'upcoming' (lk_8003 list), the first
            // scheduled one with a date is the next match.
            $out['upcoming'][] = $m;
            if ($m['status'] === 'scheduled' && !$out['next'] && $m['slot_date']) {
                $out['next'] = $m;
            }
        }
    }
    return $out;
}

/* ----------------------------------------------------------------------------
 *  [C] Category summary: number of teams, stage, recent updates
 * ---------------------------------------------------------------------------- */

/** Where a category is: Fixtures not published / Group stage / League / Knockout stage / Completed. */
function category_stage(array $comp, array $matches): string
{
    if (!$matches) {
        return 'Fixtures not published yet';
    }
    $open = array_filter($matches, fn ($m) => $m['status'] !== 'completed');
    if (!$open) {
        return 'Completed';
    }
    $groupOpen = array_filter($open, fn ($m) => $m['stage'] === 'group');
    if ($groupOpen) {
        return $comp['format'] === 'league' ? 'League' : 'Group stage';
    }
    return 'Knockout stage';
}

/**
 * "Recent updates" (Chapter 4: worked out from the match changes, no extra table):
 * postponed matches first, then the latest results recorded, newest first.
 */
function recent_updates(PDO $pdo, int $categoryId, int $limit = 5): array
{
    $out = [];
    foreach (portal_matches($pdo, "m.category_id = ? AND m.status = 'postponed'", [$categoryId], 'm.match_no') as $m) {
        $out[] = ['date' => null, 'text' => 'Match ' . $m['match_no'] . ' (' . ($m['home_name'] ?? '?') . ' v ' . ($m['away_name'] ?? '?') . ') postponed'
                                           . ($m['postpone_reason'] ? ': ' . $m['postpone_reason'] : '') . '. New date to be announced.'];
    }
    foreach (portal_matches($pdo, "m.category_id = ? AND m.status = 'completed'", [$categoryId], 'r.recorded_at DESC, m.match_no DESC', $limit) as $m) {
        $out[] = ['date' => $m['recorded_at'], 'text' => 'Result: ' . $m['home_name'] . ' ' . score_text($m) . ' ' . $m['away_name'] . ' (' . stage_text($m) . ')'];
    }
    return array_slice($out, 0, $limit);
}

/* ----------------------------------------------------------------------------
 *  [D] Display parts: group tables, bracket, top scorer bars, match row
 * ---------------------------------------------------------------------------- */

/**
 * Team ids in a qualifying position of the group tables: the first qualify_per_group of each
 * group and the best third-placed teams that also go through (group + knockout format only).
 * Also used by the Group standings report (lk_9002).
 */
function qualifying_ids(array $standings, array $comp, ?array $rules): array
{
    if ($comp['format'] !== 'group_knockout') {
        return [];
    }
    $q = (int) ($rules['qualify_per_group'] ?? 0);
    $b = (int) ($rules['best_thirds'] ?? 0);
    $ids = $b ? array_column(array_slice(rank_place($standings, $q + 1), 0, $b), 'team_id') : [];
    foreach ($standings as $g) {
        foreach ($g['rows'] as $r) {
            if ($r['pos'] <= $q) {
                $ids[] = $r['team_id'];
            }
        }
    }
    return $ids;
}

/**
 * The table of every group (lk_8001). Rows in a qualifying position are shaded: the first
 * qualify_per_group of each group, and the best third-placed teams that also go through.
 * $highlight is a team_id to show in bold (the team manager's own team).
 */
function render_group_tables(array $standings, array $comp, ?array $rules, int $highlight = 0, bool $compact = false): void
{
    $qualifyIds = qualifying_ids($standings, $comp, $rules);
    foreach ($standings as $g): ?>
        <div class="<?= $compact ? '' : ($comp['format'] === 'league' ? 'col-12' : 'col-xl-6') ?>">
            <div class="card h-100 standings-card" data-group="<?= e($g['name']) ?>">
                <div class="card-header d-flex justify-content-between"><?= $comp['format'] === 'league' ? 'League table' : 'Group ' . e($g['name']) ?>
                    <span class="small text-muted fw-normal"><?= $g['total'] ? $g['played'] . ' of ' . $g['total'] . ' matches played' : 'No matches yet' ?></span></div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0 standings-table <?= $compact ? 'standings-compact' : '' ?>">
                        <thead><tr><th class="ps-3">Pos</th><th>Team</th><th class="text-end">P</th>
                            <?php if (!$compact): ?><th class="text-end">W</th><th class="text-end">D</th><th class="text-end">L</th><th class="text-end">GF</th><th class="text-end">GA</th><?php endif; ?>
                            <th class="text-end">GD</th><th class="text-end">Pts</th><th class="pe-3 form-head" title="Last <?= FORM_MATCHES ?> matches, latest on the right">Form</th></tr></thead>
                        <tbody>
                        <?php foreach ($g['rows'] as $r):
                            $qualifies = in_array($r['team_id'], $qualifyIds, true);
                            $first = $comp['format'] === 'league' && $r['pos'] === 1;   // league leader: gold row ?>
                            <tr class="<?= $qualifies ? 'qualify-row' : '' ?> <?= $first ? 'is-first' : '' ?> <?= $r['team_id'] === $highlight ? 'fw-bold' : '' ?>">
                                <td class="ps-3"><?= $first ? '<span class="lead-pos" title="Top of the table">1</span>' : $r['pos'] ?></td>
                                <td><?= e($r['team_name']) ?><?= $r['so'] !== null ? ' <span class="small text-muted" title="Placed by a penalty shoot-out">(shoot-out ' . $r['so'] . ')</span>' : '' ?></td>
                                <td class="text-end"><?= $r['p'] ?></td>
                                <?php if (!$compact): ?><td class="text-end"><?= $r['w'] ?></td><td class="text-end"><?= $r['d'] ?></td><td class="text-end"><?= $r['l'] ?></td><td class="text-end"><?= $r['gf'] ?></td><td class="text-end"><?= $r['ga'] ?></td><?php endif; ?>
                                <td class="text-end"><?= ($r['gd'] > 0 ? '+' : '') . $r['gd'] ?></td>
                                <td class="text-end fw-semibold"><?= $r['pts'] ?></td>
                                <td class="pe-3 text-nowrap form-cell"><?= form_badges($r['form']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    <?php endforeach;
}

/** Form column: one small W / D / L badge per recent match (latest on the right), empty dots for matches not played. */
function form_badges(array $form): string
{
    $html = '<span class="form-badges">';
    for ($i = count($form); $i < FORM_MATCHES; $i++) {
        $html .= '<span class="form-badge form-none" title="Not played yet"></span>';
    }
    foreach ($form as $f) {
        $word = ['W' => 'Won', 'D' => 'Drew', 'L' => 'Lost'][$f['r']];
        $title = $word . ' ' . $f['score'] . ' v ' . $f['opp'] . ($f['date'] ? ', ' . date('d/m/Y', strtotime($f['date'])) : '');
        $html .= '<span class="form-badge form-' . strtolower($f['r']) . '" title="' . e($title) . '">' . $f['r'] . '</span>';
    }
    return $html . '</span>';
}

/**
 * Group tables with their key, in one row. A league has one table, so it takes the full width
 * and the key is a short note under it; group tables share the row with the key card.
 */
function render_standings(array $standings, array $comp, ?array $rules, int $highlight = 0): void
{ ?>
    <div class="row g-4 mb-4">
        <?php render_group_tables($standings, $comp, $rules, $highlight); ?>
        <?php if ($comp['format'] === 'league'): ?>
            <div class="col-12 mt-2"><?php render_league_note($rules); ?></div>
        <?php else: ?>
            <div class="col-xl-6"><?php render_standings_key($comp, $rules); ?></div>
        <?php endif; ?>
    </div>
<?php }

/** League: points and tie-break order as one small line under the table ($form: add the Form key). */
function render_league_note(?array $rules, bool $form = true): void
{
    $order = array_map(fn ($c) => TIEBREAKS[$c] ?? $c, array_filter(explode(',', (string) ($rules['tiebreak_order'] ?? ''))));
    $steps = array_map(fn ($i, $o) => ($i + 1) . '. ' . $o, array_keys($order), $order);
    ?>
    <p class="small text-muted mb-0 league-note" id="standings-key"><i class="bi bi-info-circle me-1"></i>
        <strong>Points:</strong> win <?= (int) ($rules['pts_win'] ?? 3) ?>, draw <?= (int) ($rules['pts_draw'] ?? 1) ?>, loss <?= (int) ($rules['pts_loss'] ?? 0) ?>.
        <strong>Teams level on points</strong> are ranked by <?= e(implode(', ', $steps)) ?>; teams still level are listed in alphabetical order.
        <?php if ($form): ?><strong>Form:</strong> last <?= FORM_MATCHES ?> matches, latest on the right (W win, D draw, L loss).<?php endif; ?></p>
    <?php
}

/** Group stage: points, tie-break order and who qualifies as one small note under the table (team manager Standings). */
function render_group_note(?array $rules): void
{
    $q = (int) ($rules['qualify_per_group'] ?? 0);
    $b = (int) ($rules['best_thirds'] ?? 0);
    $order = array_map(fn ($c) => TIEBREAKS[$c] ?? $c, array_filter(explode(',', (string) ($rules['tiebreak_order'] ?? ''))));
    $order[] = 'Penalty shoot-out, if still level';
    $steps = array_map(fn ($i, $o) => ($i + 1) . '. ' . $o, array_keys($order), $order);
    $next = $q === 1 ? 'runners-up' : ordinal($q + 1) . '-placed teams';
    ?>
    <p class="small text-muted mb-0 league-note" id="standings-key"><i class="bi bi-info-circle me-1"></i>
        <strong>Points:</strong> win <?= (int) ($rules['pts_win'] ?? 3) ?>, draw <?= (int) ($rules['pts_draw'] ?? 1) ?>, loss <?= (int) ($rules['pts_loss'] ?? 0) ?>.
        <strong>Teams level on points</strong> are ranked by <?= e(implode(', ', $steps)) ?>.
        <?php if ($q): ?><strong>Qualify:</strong> <?= $q === 1 ? 'group winners' : 'top ' . $q . ' of each group' ?><?= $b ? ', plus the best ' . $b . ' ' . e($next) . ' (ranked by points, goal difference, then goals scored)' : '' ?>.<?php endif; ?></p>
    <?php
}

/** The "Key and tie-break order" card that goes with the group tables. */
function render_standings_key(array $comp, ?array $rules): void
{
    $q = (int) ($rules['qualify_per_group'] ?? 0);
    $b = (int) ($rules['best_thirds'] ?? 0);
    $order = array_map(fn ($c) => TIEBREAKS[$c] ?? $c, array_filter(explode(',', (string) ($rules['tiebreak_order'] ?? ''))));
    ?>
    <div class="card h-100">
        <div class="card-header">Key and tie-break order</div>
        <div class="card-body small">
            <?php if ($comp['format'] === 'group_knockout'): ?>
                <p class="d-flex align-items-center gap-2"><span class="key-swatch qualify-row"></span>
                    Shaded rows: in a qualifying place (<?= $q === 1 ? 'group winners' : 'top ' . $q . ' of each group' ?><?= $b ? ', plus the best ' . $b . ' ' . ($q === 1 ? 'runners-up' : ordinal($q + 1) . '-placed teams') : '' ?>).</p>
            <?php endif; ?>
            <p class="mb-1 fw-semibold">Points: win <?= (int) ($rules['pts_win'] ?? 3) ?>, draw <?= (int) ($rules['pts_draw'] ?? 1) ?>, loss <?= (int) ($rules['pts_loss'] ?? 0) ?>. Teams level on points are ranked by:</p>
            <ol class="mb-2"><?php foreach ($order as $o): ?><li><?= e($o) ?></li><?php endforeach; ?><li>Penalty shoot-out, if still level</li></ol>
            <p class="mb-2 d-flex align-items-center gap-2"><?= form_badges([['r' => 'W', 'score' => '', 'opp' => '', 'date' => ''], ['r' => 'D', 'score' => '', 'opp' => '', 'date' => ''], ['r' => 'L', 'score' => '', 'opp' => '', 'date' => '']]) ?>
                Form: last <?= FORM_MATCHES ?> matches, latest on the right (W win, D draw, L loss).</p>
            <?php if ($b): ?><p class="mb-0 text-muted">Best <?= e($q === 1 ? 'runners-up' : ordinal($q + 1) . '-placed teams') ?> are ranked by points, goal difference, then goals scored.</p><?php endif; ?>
        </div>
    </div>
    <?php
}

/** The knockout bracket (Figure 4.19): one column per round, scores, winners in bold, the champion.
 *  $highlight: a team_id whose matches are marked (team manager view); $crests: team badges by the names;
 *  $maybe: [match_id, 'home'|'away'], a place not filled yet that the team would take (marked with a dashed line). */
function render_bracket(PDO $pdo, array $comp, array $cat, ?array $rules, int $highlight = 0, bool $crests = false, ?array $maybe = null): void
{
    $all = category_matches($pdo, (int) $cat['category_id']);
    $sizes = ['r16' => 16, 'qf' => 8, 'sf' => 4, 'final' => 2];
    $ko = array_filter($all, fn ($m) => $m['stage'] !== 'group');
    if (!$ko) {
        echo '<div class="card"><div class="card-body text-muted">The knockout bracket has not been published yet.</div></div>';
        return;
    }
    $byId = array_column($all, null, 'match_id');
    $labels = ko_published_labels($pdo, $comp, $cat, $rules, $all);
    $s = $pdo->prepare('SELECT r.* FROM match_results r JOIN matches m ON m.match_id = r.match_id WHERE m.category_id = ?');
    $s->execute([$cat['category_id']]);
    $results = array_column($s->fetchAll(), null, 'match_id');

    $size = max(array_map(fn ($m) => $sizes[$m['stage']], $ko));
    $rounds = (int) round(log($size, 2));
    $feeders = [];
    $final = null;
    foreach ($ko as $m) {
        if ($m['next_match_id']) {
            $feeders[$m['next_match_id']][$m['next_side']] = (int) $m['match_id'];
        } else {
            $final = (int) $m['match_id'];
        }
    }
    // Each round is a column; a match of round r takes 2^r rows of the grid.
    $cells = [];   // [round][position] => match_id
    $walk = function (int $id, int $round, int $pos) use (&$walk, &$cells, $feeders): void {
        $cells[$round][$pos] = $id;
        foreach (['home' => 0, 'away' => 1] as $side => $half) {
            if (isset($feeders[$id][$side])) {
                $walk($feeders[$id][$side], $round - 1, $pos * 2 + $half);
            }
        }
    };
    $walk($final, $rounds - 1, 0);
    $champion = null;
    if (isset($results[$final]) && ($w = winner_side($results[$final]))) {
        $champion = $byId[$final][$w . '_name'];
    }
    ?>
    <div class="card">
        <div class="card-header">Knockout bracket · <?= e($cat['name']) ?></div>
        <div class="card-body overflow-auto">
            <div class="bracket" style="--rows: <?= $size / 2 ?>; grid-template-columns: repeat(<?= $rounds ?>, minmax(190px, 1fr)) 170px; min-width: <?= $rounds * 222 + 170 ?>px">
                <?php for ($r = 0; $r < $rounds; $r++): $anyId = reset($cells[$r]); ?>
                    <div class="bracket-head" style="grid-column: <?= $r + 1 ?>"><?= e(STAGE_NAMES[$byId[$anyId]['stage']]) ?></div>
                    <?php foreach ($cells[$r] as $pos => $id): $m = $byId[$id]; $res = $results[$id] ?? null; $w = $res ? winner_side($res) : null;
                        // Lines: "feeds" = has a next match; "fed" = an earlier match feeds it; the vertical
                        // line goes down from the upper match of a pair and up from the lower one.
                        $line = ($m['next_match_id'] ? ' feeds' . ($pos % 2 ? ' feeds-up' : ' feeds-down') : '') . (isset($feeders[$id]) ? ' fed' : ''); ?>
                        <div class="bracket-cell<?= $line ?>" style="grid-column: <?= $r + 1 ?>; grid-row: <?= $pos * 2 ** $r + 2 ?> / span <?= 2 ** $r ?>">
                            <div class="bracket-match <?= $highlight && in_array($highlight, [(int) $m['home_team_id'], (int) $m['away_team_id']], true) ? 'is-ours' : '' ?>" data-match="<?= $m['match_no'] ?>">
                                <?php foreach (['home', 'away'] as $side): ?>
                                    <div class="bracket-team <?= $w === $side ? 'fw-bold is-winner' : ($w ? 'is-loser' : '') ?> <?= $m[$side . '_name'] ? '' : 'text-muted' ?> <?= $highlight && (int) $m[$side . '_team_id'] === $highlight ? 'is-us' : '' ?> <?= $maybe === [(int) $id, $side] ? 'is-maybe' : '' ?>">
                                        <span class="text-truncate"><?= $crests ? team_crest($m[$side . '_name']) : '' ?><?= e(side_name($m, $side, $all, $labels)) ?></span>
                                        <span><?= $res ? ($res[$side . '_score_et'] ?? $res[$side . '_score']) . ($res['home_pens'] !== null ? ' (' . $res[$side . '_pens'] . ')' : '') : '–' ?></span>
                                    </div>
                                <?php endforeach; ?>
                                <div class="bracket-meta">Match <?= $m['match_no'] ?> · <?= $m['slot_date'] ? date('d/m', strtotime($m['slot_date'])) . ' ' . format_kickoff($m['kickoff']) : 'Date to be decided' ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endfor; ?>
                <div class="bracket-head" style="grid-column: <?= $rounds + 1 ?>">Champion</div>
                <div class="bracket-cell" style="grid-column: <?= $rounds + 1 ?>; grid-row: 2 / span <?= $size / 2 ?>">
                    <div class="bracket-champion" id="champion"><i class="bi bi-trophy d-block fs-4 mb-1"></i><?= $champion ? '<strong>' . e($champion) . '</strong>' : '<span class="text-muted">To be decided</span>' ?></div>
                </div>
            </div>
            <div class="small text-muted mt-3">Winners in bold. Scores after extra time where played; penalty scores in brackets.</div>
        </div>
    </div>
    <?php
}

/** Top scorers as a bar list: one bar per player, length = goals, the number written next to it. */
function render_scorer_bars(array $scorers): void
{
    $max = max(array_column($scorers, 'goals') ?: [1]);
    foreach ($scorers as $p): ?>
        <div class="scorer-bar-row" title="<?= e($p['full_name'] . ' (' . $p['team_name'] . '): ' . $p['goals'] . ' goal' . ($p['goals'] > 1 ? 's' : '')) ?>">
            <div class="scorer-bar-name"><span class="fw-semibold"><?= e($p['full_name']) ?></span><span class="small text-muted d-block"><?= e($p['team_name']) ?></span></div>
            <div class="scorer-bar-track"><span class="scorer-bar" style="width: <?= round($p['goals'] / $max * 100) ?>%"></span></div>
            <div class="scorer-bar-value"><?= $p['goals'] ?></div>
        </div>
    <?php endforeach;
}

/* ----------------------------------------------------------------------------
 *  [H] Home page and tournament page (lk_8002): team crests, numbers, tournament
 *      cards, match lines by day and the big scoreboard
 * ---------------------------------------------------------------------------- */

/**
 * A round team badge: the team's logo when one is uploaded, otherwise its short name on a
 * colour picked from the name (the same team always gets the same colour).
 * "Benut FC" -> BEN, "Pontian United" -> PU, "Air Baloi FC" -> AB.
 */
function team_crest(?string $name, ?string $logo = null, string $extraClass = ''): string
{
    if ($name === null || $name === '') {
        return '<span class="crest crest-tbd ' . $extraClass . '" aria-hidden="true">?</span>';
    }
    if ($logo && is_file(__DIR__ . '/../' . $logo)) {
        return '<span class="crest crest-logo ' . $extraClass . '" aria-hidden="true"><img src="' . e(url($logo)) . '" alt=""></span>';
    }
    $words = array_values(array_filter(preg_split('/\s+/', strtoupper($name)), fn ($w) => !in_array($w, ['FC', 'F.C.', 'SC', 'CLUB'], true)));
    $short = count($words) === 1 ? mb_substr($words[0], 0, 3) : implode('', array_map(fn ($w) => mb_substr($w, 0, 1), array_slice($words, 0, 3)));
    $kits = ['#146c43', '#b02a37', '#1d3a6e', '#9a6b00', '#5a2a82', '#0f6f78', '#b4521a', '#343a40'];
    $colour = $kits[crc32($name) % count($kits)];
    return '<span class="crest ' . $extraClass . '" style="--crest: ' . $colour . '" aria-hidden="true">' . e($short) . '</span>';
}

/** Numbers across every tournament: tournaments, approved teams, matches played, goals (own goals included). */
function home_numbers(PDO $pdo): array
{
    $one = fn (string $sql) => (int) $pdo->query($sql)->fetchColumn();
    return [
        'Tournaments' => $one('SELECT COUNT(*) FROM competitions'),
        'Teams' => $one("SELECT COUNT(*) FROM teams WHERE reg_status = 'approved'"),
        'Matches played' => $one("SELECT COUNT(*) FROM matches WHERE status = 'completed'"),
        'Goals' => $one("SELECT COUNT(*) FROM match_events WHERE event_type IN ('goal', 'own_goal')"),
    ];
}

/**
 * One card per tournament: its categories with matches played, approved teams, the stage
 * and the champion (or the league leader while it is running).
 * [['comp' => row, 'played' => n, 'total' => n, 'teams' => n, 'cats' => [['name', 'stage', 'who', 'label'], ...]], ...]
 */
function home_tournaments(PDO $pdo): array
{
    $comps = $pdo->query("SELECT * FROM competitions ORDER BY FIELD(status, 'ongoing', 'upcoming', 'completed'), start_date DESC")->fetchAll();
    $cards = [];
    foreach ($comps as $c) {
        $s = $pdo->prepare("SELECT k.*, (SELECT COUNT(*) FROM teams t WHERE t.category_id = k.category_id AND t.reg_status = 'approved') AS n_team
                              FROM categories k WHERE k.competition_id = ? ORDER BY k.name");
        $s->execute([$c['competition_id']]);
        $card = ['comp' => $c, 'played' => 0, 'total' => 0, 'teams' => 0, 'cats' => []];
        foreach ($s->fetchAll() as $k) {
            $matches = portal_matches($pdo, 'm.category_id = ?', [$k['category_id']], 'm.match_no');
            $done = array_filter($matches, fn ($m) => $m['status'] === 'completed');
            $card['played'] += count($done);
            $card['total'] += count($matches);
            $card['teams'] += (int) $k['n_team'];
            $stage = category_stage($c, $matches);
            [$who, $label] = [null, null];
            if ($c['format'] === 'league') {
                // League: the top of the table is the leader, and the champion once every match is played.
                $st = $done ? array_values(group_standings($pdo, (int) $k['category_id'])) : [];
                if ($st && $st[0]['rows']) {
                    [$who, $label] = [$st[0]['rows'][0]['team_name'], $stage === 'Completed' ? 'Champion' : 'Top of the table'];
                }
            } else {
                foreach ($done as $m) {
                    if ($m['stage'] === 'final' && ($w = match_winner($m))) {
                        [$who, $label] = [$w, 'Champion'];
                    }
                }
            }
            $card['cats'][] = ['id' => (int) $k['category_id'], 'name' => $k['name'], 'stage' => $stage, 'who' => $who, 'label' => $label,
                              'teams' => (int) $k['n_team'], 'max' => (int) $k['max_teams'], 'reg_closes' => $k['reg_closes']];
        }
        $cards[] = $card;
    }
    return $cards;
}

/** Matches grouped by their day: [Y-m-d => [match, ...]]. */
function by_day(array $matches): array
{
    $days = [];
    foreach ($matches as $m) {
        $days[$m['slot_date']][] = $m;
    }
    return $days;
}

/** Final score of a match as [home, away] (after extra time when it was played). */
function final_score(array $m): array
{
    return $m['home_score_et'] !== null ? [$m['home_score_et'], $m['away_score_et']] : [$m['home_score'], $m['away_score']];
}

/** One match line: crests, names, score (or kick-off time), and a meta line under it
 *  (default: tournament · category · stage). Names can be given for knockout places. */
function match_line(array $m, ?string $meta = null, ?string $homeName = null, ?string $awayName = null): void
{
    $done = $m['status'] === 'completed';
    $win = $done ? match_winner($m) : null;
    [$h, $a] = $done ? final_score($m) : [null, null];
    $pens = $done && $m['home_pens'] !== null ? $m[($m['home_pens'] > $m['away_pens'] ? 'home' : 'away') . '_name'] . ' won ' . max($m['home_pens'], $m['away_pens']) . '–' . min($m['home_pens'], $m['away_pens']) . ' on penalties' : '';
    $extra = $pens;   // the score already includes extra time; only the shoot-out is added
    $link = url('tournament.php?cat=' . $m['category_id'] . '&tab=fixtures' . ($done ? '&show=results' : ''));
    ?>
    <a class="match-line" href="<?= $link ?>">
        <span class="ml-team ml-home <?= $win && $win === $m['home_name'] ? 'is-winner' : '' ?>"><span class="ml-name"><?= e($homeName ?? $m['home_name'] ?? 'To be decided') ?></span><?= team_crest($m['home_name'], $m['home_logo']) ?></span>
        <span class="ml-mid">
            <?php if ($done): ?><span class="ml-score"><?= $h ?><i>–</i><?= $a ?></span><?php if ($extra): ?><span class="ml-extra"><?= e($extra) ?></span><?php endif; ?>
            <?php else: ?><span class="ml-time"><?= e(format_kickoff($m['kickoff'])) ?></span><?php endif; ?>
        </span>
        <span class="ml-team ml-away <?= $win && $win === $m['away_name'] ? 'is-winner' : '' ?>"><?= team_crest($m['away_name'], $m['away_logo']) ?><span class="ml-name"><?= e($awayName ?? $m['away_name'] ?? 'To be decided') ?></span></span>
        <span class="ml-meta"><?= e($meta ?? $m['comp_name'] . ' · ' . $m['cat_name'] . ' · ' . stage_text($m) . (!$done && $m['venue'] ? ' · ' . $m['venue'] : '')) ?></span>
    </a>
    <?php
}

/** Big scoreboard for one match: next match (VS + countdown) or a result (score,
 *  extra time / penalties, champion after a final). Used on the home page and the
 *  tournament Overview. $head = text on the right of the kicker. */
function render_scoreboard(?array $f, string $kicker, string $head, ?string $homeName = null, ?string $awayName = null, string $empty = 'No matches have been scheduled yet.', string $id = 'featured-match'): void
{
    if (!$f) {
        echo '<div class="scoreboard sb-empty" id="' . e($id) . '"><i class="bi bi-calendar2-week d-block fs-2 mb-2"></i>' . e($empty) . '</div>';
        return;
    }
    $done = $f['status'] === 'completed';
    $win = $done ? match_winner($f) : null;
    [$h, $a] = $done ? final_score($f) : [null, null];
    $home = $homeName ?? $f['home_name'] ?? 'To be decided';
    $away = $awayName ?? $f['away_name'] ?? 'To be decided';
    ?>
    <div class="scoreboard sb-wide" id="<?= e($id) ?>">
        <div class="sb-head">
            <span class="sb-kicker"><?= e($kicker) ?></span>
            <span><?= e($head) ?></span>
        </div>
        <div class="sb-body">
            <div class="sb-team <?= $win && $win === $f['home_name'] ? 'is-winner' : '' ?>"><?= team_crest($f['home_name'], $f['home_logo'], 'crest-lg') ?><span><?= e($home) ?></span></div>
            <div class="sb-centre">
                <?php if ($done): ?>
                    <div class="sb-score"><?= $h ?><i>:</i><?= $a ?></div>
                    <div class="sb-note"><?= $f['home_score_et'] !== null ? 'After extra time' : 'Full time' ?><?= $f['home_pens'] !== null ? ' · ' . $f['home_pens'] . '–' . $f['away_pens'] . ' on penalties' : '' ?></div>
                <?php else: ?>
                    <div class="sb-vs">VS</div>
                    <?php if ($f['slot_date']): ?><div class="sb-countdown" id="countdown" data-kickoff="<?= e($f['slot_date'] . 'T' . $f['kickoff']) ?>"><?= date('D d M', strtotime($f['slot_date'])) ?></div><?php endif; ?>
                <?php endif; ?>
            </div>
            <div class="sb-team <?= $win && $win === $f['away_name'] ? 'is-winner' : '' ?>"><?= team_crest($f['away_name'], $f['away_logo'], 'crest-lg') ?><span><?= e($away) ?></span></div>
        </div>
        <div class="sb-foot">
            <span><i class="bi bi-calendar-event me-1"></i><?= $f['slot_date'] ? date('l, j F Y', strtotime($f['slot_date'])) . ', ' . e(format_kickoff($f['kickoff'])) : 'Date to be decided' ?></span>
            <span><i class="bi bi-geo-alt me-1"></i><?= e($f['venue'] ?? 'Venue to be confirmed') ?></span>
            <?php if ($done && $f['stage'] === 'final' && $win): ?><span class="sb-champion"><i class="bi bi-trophy-fill me-1"></i>Champion: <?= e($win) ?></span><?php endif; ?>
        </div>
    </div>
    <?php
}
