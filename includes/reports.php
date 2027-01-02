<?php
/**
 * ============================================================================
 *  MODULE 9.0  Reports and Dashboard : shared functions
 * ============================================================================
 *  Used by : admin/index.php       (lk_9001 Administrator dashboard)
 *            admin/reports.php     (lk_9002 Generate and print reports, on screen)
 *            admin/report_pdf.php  (lk_9002 Export PDF, with includes/report_pdf.php)
 *  Tables  : competitions, categories, groups, competition_rules (D2),
 *            teams, players, team_players, users (D4), matches (D5),
 *            match_results, match_events (D6), suspensions (D7, worked out
 *            again by discipline() in includes/results.php)
 *
 *  A report is built once as plain data (title, key figures, graph, tables)
 *  by build_report(). The same data is then shown on screen by render_report()
 *  and written to a PDF file by report_pdf() (includes/report_pdf.php), so the
 *  screen, the printout and the PDF always match.
 *
 *  Sections in this file (search for the letter, e.g. "[B]"):
 *   [A] Report types and filters
 *   [B] Data shared by the reports (matches, goals and cards up to a date)
 *   [C] The seven reports (one function each)
 *   [D] Dashboard figures (lk_9001)
 *   [E] Showing a report on screen
 * ============================================================================
 */

/* ----------------------------------------------------------------------------
 *  [A] Report types and filters
 * ---------------------------------------------------------------------------- */

/**
 * The reports of Table 4.36 (Chapter 4): key => [name, how often it is produced, filters that
 * apply to it, short description]. Filters: 'stage' (all stages or one stage) and 'upto'
 * (only the matches played up to and including that day).
 */
const REPORT_TYPES = [
    'results'       => ['Match results summary', 'After each match day', ['stage', 'upto'], 'Every completed match with its score and goal scorers.'],
    'standings'     => ['Group standings', 'After each match day', ['upto'], 'The group tables as they stood on the chosen day.'],
    'discipline'    => ['Discipline report', 'After each match day', ['stage', 'upto'], 'Cards of each team and player, and the suspensions.'],
    'scorers'       => ['Top scorers', 'On request', ['stage', 'upto'], 'Goals of each player, own goals not counted.'],
    'teams'         => ['Team performance', 'On request', ['stage', 'upto'], 'Played, won, drawn, lost, goals and cards of each team.'],
    'registrations' => ['Registration list', 'On request', [], 'Teams of the category with their status and approved players.'],
    'final'         => ['Final competition report', 'End of competition', [], 'Champion, top scorer, honours and all final tables.'],
];

/** Stages that have matches in the category, for the Stage filter: ['all' => 'All stages', 'group' => 'Group stage', ...]. */
function report_stages(PDO $pdo, array $comp, int $categoryId): array
{
    $s = $pdo->prepare("SELECT DISTINCT stage FROM matches WHERE category_id = ? ORDER BY FIELD(stage, 'group', 'r16', 'qf', 'sf', 'final')");
    $s->execute([$categoryId]);
    $out = ['all' => 'All stages'];
    foreach ($s->fetchAll(PDO::FETCH_COLUMN) as $st) {
        $out[$st] = $st === 'group' && $comp['format'] === 'league' ? 'League matches' : STAGE_NAMES[$st];
    }
    return $out;
}

/** A table column: label, alignment (L, C or R) and width in the PDF in millimetres. */
function col(string $label, string $align = 'L', float $width = 20): array
{
    return ['label' => $label, 'align' => $align, 'w' => $width];
}

/* ----------------------------------------------------------------------------
 *  [B] Data shared by the reports (matches, goals and cards up to a date)
 * ---------------------------------------------------------------------------- */

/**
 * Match days of the category (dates with a match), first day first: [Y-m-d => day number].
 * The "Up to match day" filter lists them, so a report is taken at a day of the tournament.
 */
function report_match_days(PDO $pdo, int $categoryId): array
{
    $s = $pdo->prepare('SELECT DISTINCT s.slot_date FROM matches m JOIN match_slots s ON s.slot_id = m.slot_id
                         WHERE m.category_id = ? ORDER BY s.slot_date');
    $s->execute([$categoryId]);
    $days = [];
    foreach ($s->fetchAll(PDO::FETCH_COLUMN) as $i => $d) {
        $days[$d] = $i + 1;
    }
    return $days;
}

/** Knockout stage played on each match day, for the filter labels: [Y-m-d => 'Quarter-final', ...] (group days left out). */
function report_day_stages(PDO $pdo, int $categoryId): array
{
    $s = $pdo->prepare("SELECT s.slot_date, MIN(m.stage) FROM matches m JOIN match_slots s ON s.slot_id = m.slot_id
                         WHERE m.category_id = ? AND m.stage <> 'group' GROUP BY s.slot_date");
    $s->execute([$categoryId]);
    return array_map(fn ($st) => STAGE_NAMES[$st] ?? $st, $s->fetchAll(PDO::FETCH_KEY_PAIR));
}

/** The match day a report is taken at by default: the last day with a result, else the last day reached, else day 1. */
function default_match_day(PDO $pdo, int $categoryId, array $days): ?string
{
    if (!$days) {
        return null;
    }
    $s = $pdo->prepare("SELECT MAX(s.slot_date) FROM matches m JOIN match_slots s ON s.slot_id = m.slot_id
                         WHERE m.category_id = ? AND m.status = 'completed'");
    $s->execute([$categoryId]);
    $last = $s->fetchColumn();
    if ($last && isset($days[$last])) {
        return $last;
    }
    $reached = array_filter(array_keys($days), fn ($d) => $d <= date('Y-m-d'));
    return $reached ? max($reached) : array_key_first($days);
}

/** Completed matches of the category played up to $upTo, of one stage or all ('all'), in date order. */
function report_matches(PDO $pdo, int $categoryId, string $stage, string $upTo): array
{
    return portal_matches($pdo, "m.category_id = ? AND m.status = 'completed' AND s.slot_date <= ?" . ($stage !== 'all' ? ' AND m.stage = ?' : ''),
                          $stage !== 'all' ? [$categoryId, $upTo, $stage] : [$categoryId, $upTo], 's.slot_date, s.kickoff, m.match_no');
}

/** Goals and cards of the given matches: [event + team_player_id, full_name, jersey_no, team_id, team_name], minute order. */
function report_events(PDO $pdo, array $matchIds): array
{
    if (!$matchIds) {
        return [];
    }
    $in = implode(',', array_fill(0, count($matchIds), '?'));
    $s = $pdo->prepare("SELECT e.event_id, e.match_id, e.event_type, e.minute, tp.team_player_id, tp.jersey_no, p.full_name, t.team_id, t.team_name
                          FROM match_events e JOIN team_players tp ON tp.team_player_id = e.team_player_id
                          JOIN players p ON p.player_id = tp.player_id JOIN teams t ON t.team_id = tp.team_id
                         WHERE e.match_id IN ($in) ORDER BY e.match_id, e.minute, e.event_id");
    $s->execute(array_values($matchIds));
    return $s->fetchAll();
}

/** Final goals of each side of a match: after extra time when it was played. */
function final_goals(array $m): array
{
    return [(int) ($m['home_score_et'] ?? $m['home_score']), (int) ($m['away_score_et'] ?? $m['away_score'])];
}

/**
 * Goals scored on each match day, for the bar graph: [label => goals]. A group stage day is
 * "Day 1 (07/11)"; a knockout day is named after its round, e.g. "Quarter-final (28/11)".
 */
function goals_per_day(array $matches, array $dayNo = []): array
{
    $out = [];
    $groupDay = 0;
    foreach ($matches as $m) {
        $date = date('d/m', strtotime($m['slot_date']));
        if ($m['stage'] === 'group') {
            $label = $out ? array_key_last($out) : '';
            if (!str_ends_with($label, "($date)")) {
                // Same day numbers as the "Up to match day" filter (report_match_days).
                $n = $dayNo[$m['slot_date']] ?? ++$groupDay;
                $label = 'Day ' . $n . " ($date)";
            }
        } else {
            $label = STAGE_NAMES[$m['stage']] . " ($date)";
        }
        $out[$label] = ($out[$label] ?? 0) + array_sum(final_goals($m));
    }
    return $out;
}

/** Played, won, drawn, lost, goals, clean sheets of every team in the matches (a knockout win on penalties counts as a draw). */
function team_totals(array $matches, array $teamNames): array
{
    $out = [];
    foreach ($teamNames as $id => $name) {
        $out[$id] = ['team_id' => (int) $id, 'team_name' => $name, 'p' => 0, 'w' => 0, 'd' => 0, 'l' => 0, 'gf' => 0, 'ga' => 0, 'cs' => 0, 'yellow' => 0, 'red' => 0];
    }
    foreach ($matches as $m) {
        [$h, $a] = final_goals($m);
        foreach ([[(int) $m['home_team_id'], $h, $a], [(int) $m['away_team_id'], $a, $h]] as [$id, $for, $against]) {
            if (!isset($out[$id])) {
                continue;
            }
            $t = &$out[$id];
            $t['p']++;
            $t[$for > $against ? 'w' : ($for === $against ? 'd' : 'l')]++;
            $t['gf'] += $for;
            $t['ga'] += $against;
            $t['cs'] += $against === 0 ? 1 : 0;
            unset($t);
        }
    }
    return $out;
}

/**
 * Teams that have no match left to play a suspension in: the losers of knockout matches, the
 * teams left out of a published knockout draw, and every team once all matches are played.
 * A ban of a player in such a team is never served, so it is not counted as "suspended now".
 */
function teams_out(PDO $pdo, int $categoryId): array
{
    $all = portal_matches($pdo, 'm.category_id = ?', [$categoryId], 'm.match_no');
    if ($all && !array_filter($all, fn ($m) => $m['status'] !== 'completed')) {
        return array_map('intval', array_keys(team_names($pdo, $categoryId)));
    }
    $out = [];
    $inKo = [];
    foreach ($all as $m) {
        if ($m['stage'] === 'group') {
            continue;
        }
        $inKo[] = (int) $m['home_team_id'];
        $inKo[] = (int) $m['away_team_id'];
        if ($m['status'] === 'completed' && ($w = winner_side($m))) {
            $out[] = (int) ($w === 'home' ? $m['away_team_id'] : $m['home_team_id']);
        }
    }
    if (array_filter($inKo) && array_filter($all, fn ($m) => $m['stage'] === 'group')) {
        $s = $pdo->prepare('SELECT gt.team_id FROM group_teams gt JOIN `groups` g ON g.group_id = gt.group_id WHERE g.category_id = ?');
        $s->execute([$categoryId]);
        $out = array_merge($out, array_diff(array_map('intval', $s->fetchAll(PDO::FETCH_COLUMN)), $inKo));
    }
    return array_values(array_unique($out));
}

/** Shared ranks for a list sorted best first: equal $key values get the same rank (1, 2, 2, 4 ...). */
function shared_ranks(array $rows, string $key): array
{
    foreach ($rows as $i => &$r) {
        $r['rank'] = $i > 0 && $rows[$i - 1][$key] === $r[$key] ? $rows[$i - 1]['rank'] : $i + 1;
    }
    unset($r);
    return $rows;
}

/** "Player name 10 12', Player name 9 40' (og)" for the goals of one match. */
function scorer_text(array $events): string
{
    $goals = array_filter($events, fn ($e) => in_array($e['event_type'], ['goal', 'own_goal'], true));
    return implode(', ', array_map(fn ($e) => $e['full_name'] . ' ' . $e['minute'] . "'" . ($e['event_type'] === 'own_goal' ? ' (og)' : ''), $goals));
}

/** Rows of a group table for a report section, with the rows to shade. */
function standings_section(array $g, array $comp, array $qualifyIds, bool $compact = false): array
{
    $cols = $compact
        ? [col('Pos', 'L', 12), col('Team', 'L', 54), col('P', 'R', 12), col('W', 'R', 12), col('D', 'R', 12), col('L', 'R', 12), col('GD', 'R', 15), col('Pts', 'R', 15), col('Form', 'C', 16)]
        : [col('Pos', 'L', 12), col('Team', 'L', 44), col('P', 'R', 12), col('W', 'R', 12), col('D', 'R', 12), col('L', 'R', 12), col('GF', 'R', 14), col('GA', 'R', 14), col('GD', 'R', 15), col('Pts', 'R', 17), col('Form', 'C', 16)];
    $rows = [];
    $shade = [];
    foreach ($g['rows'] as $i => $r) {
        $gd = ($r['gd'] > 0 ? '+' : '') . $r['gd'];
        $name = $r['team_name'] . ($r['so'] !== null ? ' (shoot-out ' . $r['so'] . ')' : '');
        $form = implode(' ', array_column($r['form'] ?? [], 'r')) ?: '-';   // last matches, latest on the right
        $rows[] = $compact ? [$r['pos'], $name, $r['p'], $r['w'], $r['d'], $r['l'], $gd, $r['pts'], $form]
                           : [$r['pos'], $name, $r['p'], $r['w'], $r['d'], $r['l'], $r['gf'], $r['ga'], $gd, $r['pts'], $form];
        if (in_array($r['team_id'], $qualifyIds, true)) {
            $shade[] = $i;
        }
    }
    return ['heading' => ($comp['format'] === 'league' ? 'League table' : 'Group ' . $g['name']) . ' · ' . $g['played'] . ' of ' . $g['total'] . ' matches played',
            'cols' => $cols, 'rows' => $rows, 'shade' => $shade];
}

/* ----------------------------------------------------------------------------
 *  [C] The seven reports
 * ---------------------------------------------------------------------------- */

/**
 * lk_9002: runs the query of the chosen report for the category, stage and date, and returns it as data:
 * ['type', 'title', 'filters' (text), 'landscape' (bool), 'summary' => [[label, value], ...],
 *  'notice' (text or null), 'chart' => null or ['title', 'labels', 'values', 'horizontal'],
 *  'sections' => [['heading', 'cols' => [col()...], 'rows' => [[cell, ...], ...], 'shade' => [row index], 'note', 'empty'], ...]]
 */
function build_report(PDO $pdo, array $comp, array $cat, string $type, string $stage, string $upTo): array
{
    $catId = (int) $cat['category_id'];
    $rules = category_rules($pdo, $catId);
    [$name, , $filters] = REPORT_TYPES[$type];
    $stages = report_stages($pdo, $comp, $catId);
    $filterText = [$comp['name'], $cat['name']];
    if (in_array('stage', $filters, true)) {
        $filterText[] = $stages[$stage] ?? 'All stages';
    }
    if (in_array('upto', $filters, true)) {
        $days = report_match_days($pdo, $catId);
        $filterText[] = isset($days[$upTo]) ? 'up to match day ' . $days[$upTo] . ' (' . format_date($upTo) . ')' : 'up to ' . format_date($upTo);
    }
    $rep = ['type' => $type, 'title' => $name, 'filters' => implode(' · ', $filterText), 'landscape' => false,
            'summary' => [], 'notice' => null, 'chart' => null, 'sections' => []];
    return match ($type) {
        'results'       => report_results($pdo, $rep, $catId, $stage, $upTo),
        'standings'     => report_standings($pdo, $rep, $comp, $catId, $rules, $upTo),
        'discipline'    => report_discipline($pdo, $rep, $catId, $stage, $upTo),
        'scorers'       => report_scorers($pdo, $rep, $catId, $stage, $upTo),
        'teams'         => report_teams($pdo, $rep, $catId, $stage, $upTo),
        'registrations' => report_registrations($pdo, $rep, $catId),
        'final'         => report_final($pdo, $rep, $comp, $catId, $rules),
    };
}

/** 1. Match results summary: every completed match with score and scorers, goals per match day. */
function report_results(PDO $pdo, array $rep, int $catId, string $stage, string $upTo): array
{
    $matches = report_matches($pdo, $catId, $stage, $upTo);
    $events = [];
    foreach (report_events($pdo, array_column($matches, 'match_id')) as $e) {
        $events[$e['match_id']][] = $e;
    }
    $goals = array_sum(array_map(fn ($m) => array_sum(final_goals($m)), $matches));
    $rows = [];
    foreach ($matches as $m) {
        $rows[] = [format_date($m['slot_date']), $m['match_no'], stage_text($m), $m['home_name'], score_text($m), $m['away_name'], scorer_text($events[$m['match_id']] ?? [])];
    }
    // Matches due by the date that have no result yet, and postponed matches.
    $open = portal_matches($pdo, "m.category_id = ? AND ((m.status = 'scheduled' AND s.slot_date <= ?) OR m.status = 'postponed')" . ($stage !== 'all' ? ' AND m.stage = ?' : ''),
                           $stage !== 'all' ? [$catId, $upTo, $stage] : [$catId, $upTo], 'm.match_no');
    $rep['landscape'] = true;
    $rep['summary'] = [['Matches played', count($matches)], ['Goals scored', $goals],
                       ['Goals per match', $matches ? number_format($goals / count($matches), 1) : '0'], ['Matches not played', count($open)]];
    $perDay = goals_per_day($matches, report_match_days($pdo, $catId));
    $rep['chart'] = $perDay ? ['title' => 'Goals per match day', 'labels' => array_keys($perDay), 'values' => array_values($perDay), 'horizontal' => false] : null;
    $rep['sections'][] = ['heading' => 'Results', 'rows' => $rows, 'empty' => 'No match has a result yet.',
        'cols' => [col('Date', 'L', 22), col('No.', 'R', 10), col('Stage', 'L', 28), col('Home', 'L', 38), col('Score', 'C', 34), col('Away', 'L', 38), col('Goal scorers', 'L', 97)],
        'note' => 'Scores after extra time are marked aet; a draw decided by a penalty shoot-out shows the penalties.'];
    if ($open) {
        $rep['sections'][] = ['heading' => 'Matches not played yet', 'empty' => '',
            'cols' => [col('No.', 'R', 12), col('Date', 'L', 28), col('Stage', 'L', 34), col('Match', 'L', 120), col('Status', 'L', 73)],
            'rows' => array_map(fn ($m) => [$m['match_no'], $m['slot_date'] ? format_date($m['slot_date']) : 'No date', stage_text($m),
                ($m['home_name'] ?? 'To be decided') . ' v ' . ($m['away_name'] ?? 'To be decided'),
                $m['status'] === 'postponed' ? 'Postponed' . ($m['postpone_reason'] ? ': ' . $m['postpone_reason'] : '') : 'Result not recorded'], $open)];
    }
    return $rep;
}

/** 2. Group standings: the group tables as they stood on the chosen day. */
function report_standings(PDO $pdo, array $rep, array $comp, int $catId, ?array $rules, string $upTo): array
{
    if ($comp['format'] === 'knockout') {
        $rep['notice'] = 'This competition is knockout only, so it has no group tables. Use the Match results summary instead.';
        return $rep;
    }
    $standings = group_standings($pdo, $catId, $rules, $upTo);
    if (!$standings) {
        $rep['notice'] = 'The groups of this category have not been drawn yet.';
        return $rep;
    }
    $qualifyIds = qualifying_ids($standings, $comp, $rules);
    foreach ($standings as $g) {
        $rep['sections'][] = standings_section($g, $comp, $qualifyIds);
    }
    $order = array_map(fn ($c) => TIEBREAKS[$c] ?? $c, array_filter(explode(',', (string) ($rules['tiebreak_order'] ?? ''))));
    $note = 'Points: win ' . ($rules['pts_win'] ?? 3) . ', draw ' . ($rules['pts_draw'] ?? 1) . ', loss ' . ($rules['pts_loss'] ?? 0)
          . '. Teams level on points are ranked by: ' . implode(', ', $order)
          . ($comp['format'] === 'league' ? ', then alphabetical order.' : ', then a penalty shoot-out.')
          . ' Form: last ' . FORM_MATCHES . ' matches, latest on the right (W win, D draw, L loss).';
    if ($qualifyIds) {
        $note .= ' Shaded rows are in a qualifying place.';
    }
    $rep['sections'][count($rep['sections']) - 1]['note'] = $note;
    $played = array_sum(array_column($standings, 'played'));
    $total = array_sum(array_column($standings, 'total'));
    $rep['summary'] = [[$comp['format'] === 'league' ? 'Teams' : 'Groups', $comp['format'] === 'league' ? count(reset($standings)['rows']) : count($standings)],
                       ['Matches played', "$played of $total"], ['Goals scored', array_sum(array_map(fn ($g) => array_sum(array_column($g['rows'], 'gf')), $standings))]];
    return $rep;
}

/** 3. Discipline report: cards of each team and player, suspensions given, served and still to serve. */
function report_discipline(PDO $pdo, array $rep, int $catId, string $stage, string $upTo): array
{
    $matches = report_matches($pdo, $catId, $stage, $upTo);
    $cards = array_filter(report_events($pdo, array_column($matches, 'match_id')), fn ($e) => in_array($e['event_type'], ['yellow', 'red'], true));
    // Bans as they stood at the end of the chosen day (from every stage, because a ban carries over).
    $disc = discipline($pdo, $catId, ['match_id' => 0, 'slot_date' => $upTo, 'kickoff' => '23:59:59', 'match_no' => PHP_INT_MAX, 'stage' => 'group']);

    $teams = team_totals([], team_names($pdo, $catId));
    $players = [];
    foreach ($cards as $c) {
        $teams[$c['team_id']][$c['event_type']]++;
        $players[$c['team_player_id']] ??= ['name' => 'No. ' . $c['jersey_no'] . ' ' . $c['full_name'], 'team' => $c['team_name'], 'yellow' => 0, 'red' => 0];
        $players[$c['team_player_id']][$c['event_type']]++;
    }
    $bans = ['given' => [], 'banned' => [], 'served' => []];
    foreach ($disc['bans'] as $b) {
        $bans['given'][$b['team_id']] = ($bans['given'][$b['team_id']] ?? 0) + 1;
        $bans['banned'][$b['team_id']] = ($bans['banned'][$b['team_id']] ?? 0) + $b['banned'];
        $bans['served'][$b['team_id']] = ($bans['served'][$b['team_id']] ?? 0) + $b['served'];
    }
    // Player status: suspended (matches still to miss), at risk (one yellow card from a ban), or ban served.
    // A team that is out of the competition has no match left, so its bans cannot be served.
    $out = teams_out($pdo, $catId);
    $s = $pdo->prepare('SELECT tp.team_player_id, tp.team_id FROM team_players tp JOIN teams t ON t.team_id = tp.team_id WHERE t.category_id = ?');
    $s->execute([$catId]);
    $teamOf = array_map('intval', $s->fetchAll(PDO::FETCH_KEY_PAIR));
    $status = [];
    foreach ($disc['bans'] as $b) {
        $left = $b['banned'] - $b['served'];
        $status[$b['team_player_id']] = $left <= 0 ? ($status[$b['team_player_id']] ?? 'Ban served')
            : (in_array($b['team_id'], $out, true) ? 'Ban not served: team is out' : "Suspended: $left match" . ($left > 1 ? 'es' : '') . ' to miss');
    }
    foreach ($disc['yellows'] as $tp => $n) {
        if ($disc['limit'] > 1 && $n === $disc['limit'] - 1 && !isset($status[$tp]) && !in_array($teamOf[$tp] ?? 0, $out, true)) {
            $status[$tp] = 'At risk: one more yellow card is a ban';
        }
    }

    $teamRows = array_values(array_filter($teams, fn ($t) => $t['yellow'] + $t['red'] > 0 || isset($bans['given'][$t['team_id']])));
    usort($teamRows, fn ($a, $b) => [$b['yellow'] + $b['red'], $b['red'], $a['team_name']] <=> [$a['yellow'] + $a['red'], $a['red'], $b['team_name']]);
    uasort($players, fn ($a, $b) => [$b['red'], $b['yellow'], $a['team'], $a['name']] <=> [$a['red'], $a['yellow'], $b['team'], $b['name']]);
    $suspendedNow = count(array_filter($status, fn ($s) => str_starts_with($s, 'Suspended')));

    $rep['summary'] = [['Yellow cards', array_sum(array_column($teams, 'yellow'))], ['Red cards', array_sum(array_column($teams, 'red'))],
                       ['Suspensions given', count($disc['bans'])], ['Players suspended now', $suspendedNow]];
    $top = array_slice($teamRows, 0, 6);
    $rep['chart'] = $top ? ['title' => 'Cards per team (top ' . count($top) . ')', 'labels' => array_column($top, 'team_name'),
                            'values' => array_map(fn ($t) => $t['yellow'] + $t['red'], $top), 'horizontal' => false] : null;
    $rep['sections'][] = ['heading' => 'Cards and suspensions of each team', 'empty' => 'No cards recorded.',
        'cols' => [col('Team', 'L', 60), col('Yellow', 'R', 20), col('Red', 'R', 20), col('Bans', 'R', 20), col('Matches missed', 'R', 30), col('Still to miss', 'R', 30)],
        'rows' => array_map(function ($t) use ($bans, $out) {
            $left = ($bans['banned'][$t['team_id']] ?? 0) - ($bans['served'][$t['team_id']] ?? 0);
            return [$t['team_name'] . (in_array($t['team_id'], $out, true) ? ' (out)' : ''), $t['yellow'], $t['red'], $bans['given'][$t['team_id']] ?? 0,
                    $bans['served'][$t['team_id']] ?? 0, $left];
        }, $teamRows)];
    $rows = [];
    foreach ($players + array_fill_keys(array_keys(array_diff_key($status, $players)), null) as $tp => $p) {
        $p ??= ['name' => player_label($pdo, (int) $tp), 'team' => '', 'yellow' => 0, 'red' => 0];
        $rows[] = [$p['name'], $p['team'], $p['yellow'], $p['red'], $status[$tp] ?? ''];
    }
    $rep['sections'][] = ['heading' => 'Players with cards', 'empty' => 'No cards recorded.', 'rows' => $rows,
        'cols' => [col('Player', 'L', 50), col('Team', 'L', 40), col('Yellow', 'R', 16), col('Red', 'R', 14), col('Status', 'L', 60)],
        'note' => 'Reaching ' . $disc['limit'] . ' yellow cards gives a 1-match ban; a red card gives a ban as set in Competition Rules. '
                . 'Suspensions are worked out from every match up to ' . format_date($upTo) . ', whatever stage is chosen. '
                . '(out) = the team has no match left, so its bans are not served.'];
    return $rep;
}

/** Name and team of a registered player, for a player who appears only through a ban. */
function player_label(PDO $pdo, int $teamPlayerId): string
{
    $s = $pdo->prepare('SELECT tp.jersey_no, p.full_name FROM team_players tp JOIN players p ON p.player_id = tp.player_id WHERE tp.team_player_id = ?');
    $s->execute([$teamPlayerId]);
    $r = $s->fetch();
    return $r ? 'No. ' . $r['jersey_no'] . ' ' . $r['full_name'] : '';
}

/** 4. Top scorers: goals of each player in the chosen stage up to the date. */
function report_scorers(PDO $pdo, array $rep, int $catId, string $stage, string $upTo): array
{
    $matches = report_matches($pdo, $catId, $stage, $upTo);
    $events = report_events($pdo, array_column($matches, 'match_id'));
    $players = [];
    foreach ($events as $e) {
        if ($e['event_type'] === 'goal') {
            $players[$e['team_player_id']] ??= ['name' => $e['full_name'], 'no' => $e['jersey_no'], 'team' => $e['team_name'], 'goals' => 0];
            $players[$e['team_player_id']]['goals']++;
        }
    }
    $players = array_values($players);
    usort($players, fn ($a, $b) => [$b['goals'], $a['name']] <=> [$a['goals'], $b['name']]);
    $players = shared_ranks($players, 'goals');
    $own = count(array_filter($events, fn ($e) => $e['event_type'] === 'own_goal'));
    $rep['summary'] = [['Goals by players', array_sum(array_column($players, 'goals'))], ['Own goals', $own], ['Players who scored', count($players)]];
    $top = array_slice($players, 0, 5);
    $rep['chart'] = $top ? ['title' => 'Top ' . count($top) . ' scorers', 'labels' => array_map(fn ($p) => $p['name'] . ' (' . $p['team'] . ')', $top),
                            'values' => array_column($top, 'goals'), 'horizontal' => true] : null;
    $rep['sections'][] = ['heading' => 'Goals of each player', 'empty' => 'No goals recorded.',
        'cols' => [col('Rank', 'L', 16), col('No.', 'R', 12), col('Player', 'L', 70), col('Team', 'L', 60), col('Goals', 'R', 22)],
        'rows' => array_map(fn ($p) => [$p['rank'], $p['no'], $p['name'], $p['team'], $p['goals']], $players),
        'note' => 'Players level on goals share the same rank. Own goals are not counted for the player.'];
    return $rep;
}

/** 5. Team performance: record, goals, clean sheets and cards of every team. */
function report_teams(PDO $pdo, array $rep, int $catId, string $stage, string $upTo): array
{
    $matches = report_matches($pdo, $catId, $stage, $upTo);
    $teams = team_totals($matches, team_names($pdo, $catId));
    foreach (report_events($pdo, array_column($matches, 'match_id')) as $e) {
        if (in_array($e['event_type'], ['yellow', 'red'], true) && isset($teams[$e['team_id']])) {
            $teams[$e['team_id']][$e['event_type']]++;
        }
    }
    $teams = array_values(array_filter($teams, fn ($t) => $t['p'] > 0));
    usort($teams, fn ($a, $b) => [$b['w'], $b['gf'] - $b['ga'], $b['gf'], $a['team_name']] <=> [$a['w'], $a['gf'] - $a['ga'], $a['gf'], $b['team_name']]);
    $rep['summary'] = [['Teams', count($teams)], ['Matches played', count($matches)], ['Goals scored', array_sum(array_column($teams, 'gf'))],
                       ['Clean sheets', array_sum(array_column($teams, 'cs'))]];
    $byGoals = $teams;
    usort($byGoals, fn ($a, $b) => [$b['gf'], $a['team_name']] <=> [$a['gf'], $b['team_name']]);
    $rep['chart'] = $teams ? ['title' => 'Goals scored per team', 'labels' => array_column($byGoals, 'team_name'), 'values' => array_column($byGoals, 'gf'), 'horizontal' => false] : null;
    $rep['sections'][] = ['heading' => 'Record of each team', 'empty' => 'No match has a result yet.',
        'cols' => [col('Team', 'L', 50), col('P', 'R', 12), col('W', 'R', 12), col('D', 'R', 12), col('L', 'R', 12), col('GF', 'R', 14), col('GA', 'R', 14),
                   col('GD', 'R', 14), col('Clean sheets', 'R', 22), col('Yellow', 'R', 15), col('Red', 'R', 13)],
        'rows' => array_map(fn ($t) => [$t['team_name'], $t['p'], $t['w'], $t['d'], $t['l'], $t['gf'], $t['ga'], ($t['gf'] - $t['ga'] > 0 ? '+' : '') . ($t['gf'] - $t['ga']),
                                        $t['cs'], $t['yellow'], $t['red']], $teams),
        'note' => 'Goals include extra time. A knockout match decided by a penalty shoot-out counts as a draw. Teams are ordered by wins, goal difference, then goals scored.'];
    return $rep;
}

/** 6. Registration list: every team of the category with its status, then the approved players of each approved team. */
function report_registrations(PDO $pdo, array $rep, int $catId): array
{
    $s = $pdo->prepare("SELECT t.team_id, t.team_name, t.organisation, t.coach_name, t.reg_status, t.submitted_at, u.full_name AS manager, u.phone,
                               (SELECT COUNT(*) FROM team_players tp WHERE tp.team_id = t.team_id AND tp.status = 'approved') AS approved,
                               (SELECT COUNT(*) FROM team_players tp WHERE tp.team_id = t.team_id) AS total
                          FROM teams t JOIN users u ON u.user_id = t.manager_id
                         WHERE t.category_id = ? ORDER BY FIELD(t.reg_status, 'approved', 'pending', 'draft', 'rejected'), t.team_name");
    $s->execute([$catId]);
    $teams = $s->fetchAll();
    $count = fn ($st) => count(array_filter($teams, fn ($t) => $t['reg_status'] === $st));
    $rep['landscape'] = true;
    $rep['summary'] = [['Teams approved', $count('approved')], ['Waiting for approval', $count('pending')], ['Draft or rejected', $count('draft') + $count('rejected')],
                       ['Players approved', array_sum(array_column(array_filter($teams, fn ($t) => $t['reg_status'] === 'approved'), 'approved'))]];
    $rep['sections'][] = ['heading' => 'Teams', 'empty' => 'No team has registered.',
        'cols' => [col('Team', 'L', 45), col('Organisation', 'L', 55), col('Team manager', 'L', 40), col('Phone', 'L', 28), col('Coach', 'L', 37), col('Status', 'L', 22), col('Players', 'R', 18), col('Submitted', 'L', 22)],
        'rows' => array_map(fn ($t) => [$t['team_name'], $t['organisation'], $t['manager'], $t['phone'], $t['coach_name'], ucfirst($t['reg_status']),
                                        $t['approved'] . ' of ' . $t['total'], $t['submitted_at'] ? format_date(substr($t['submitted_at'], 0, 10)) : '-'], $teams),
        'note' => 'Players: approved players of the total registered.'];
    $p = $pdo->prepare("SELECT tp.jersey_no, p.full_name, p.date_of_birth, tp.position FROM team_players tp JOIN players p ON p.player_id = tp.player_id
                         WHERE tp.team_id = ? AND tp.status = 'approved' ORDER BY tp.jersey_no");
    foreach (array_filter($teams, fn ($t) => $t['reg_status'] === 'approved') as $t) {
        $p->execute([$t['team_id']]);
        $rep['sections'][] = ['heading' => $t['team_name'] . ' · approved players', 'empty' => 'No approved players.',
            'cols' => [col('No.', 'R', 14), col('Player', 'L', 100), col('Position', 'L', 30), col('Date of birth', 'L', 40)],
            'rows' => array_map(fn ($r) => [$r['jersey_no'], $r['full_name'], $r['position'] ?? '-', format_date($r['date_of_birth'])], $p->fetchAll())];
    }
    return $rep;
}

/** 7. Final competition report: champion, runner-up, honours, knockout results and final tables. */
function report_final(PDO $pdo, array $rep, array $comp, int $catId, ?array $rules): array
{
    $all = portal_matches($pdo, 'm.category_id = ?', [$catId], 's.slot_date IS NULL, s.slot_date, s.kickoff, m.match_no');
    $played = array_values(array_filter($all, fn ($m) => $m['status'] === 'completed' && $m['home_score'] !== null));
    $stage = category_stage($comp, $all);
    $standings = $comp['format'] !== 'knockout' ? group_standings($pdo, $catId, $rules) : [];

    // Champion and runner-up: the winner and loser of the final, or the top two of a finished league.
    $champion = $runnerUp = 'Not decided yet';
    if ($comp['format'] === 'league') {
        $rows = $standings ? reset($standings)['rows'] : [];
        if ($stage === 'Completed' && count($rows) > 1) {
            [$champion, $runnerUp] = [$rows[0]['team_name'], $rows[1]['team_name']];
        }
    } else {
        foreach ($played as $m) {
            if ($m['stage'] === 'final' && ($w = match_winner($m))) {
                $champion = $w;
                $runnerUp = $w === $m['home_name'] ? $m['away_name'] : $m['home_name'];
            }
        }
    }
    if ($stage !== 'Completed') {
        $rep['notice'] = 'The competition is not finished yet (' . $stage . '). This report shows the results so far; print it again after the last match.';
    }

    $events = report_events($pdo, array_column($played, 'match_id'));
    $teams = team_totals($played, team_names($pdo, $catId));
    foreach ($events as $e) {
        if (in_array($e['event_type'], ['yellow', 'red'], true) && isset($teams[$e['team_id']])) {
            $teams[$e['team_id']][$e['event_type']]++;
        }
    }
    $teams = array_filter($teams, fn ($t) => $t['p'] > 0);
    $scorers = top_scorers($pdo, $catId);
    $best = fn (callable $key, bool $high) => $teams ? (function () use ($teams, $key, $high) {
        $v = array_map($key, $teams);
        $top = $high ? max($v) : min($v);
        return [implode(', ', array_column(array_filter($teams, fn ($t) => $key($t) === $top), 'team_name')), $top];
    })() : ['-', 0];
    [$attack, $gf] = $best(fn ($t) => $t['gf'], true);
    [$defence, $ga] = $best(fn ($t) => $t['ga'] / $t['p'], false);
    [$fair, $fp] = $best(fn ($t) => $t['yellow'] + 3 * $t['red'], false);
    $first = array_filter($scorers, fn ($p) => $p['rank'] === 1);

    $goals = array_sum(array_map(fn ($m) => array_sum(final_goals($m)), $played));
    $rep['summary'] = [['Champion', $champion], ['Runner-up', $runnerUp], ['Matches played', count($played) . ' of ' . count($all)], ['Goals scored', $goals],
                       ['Yellow cards', array_sum(array_column($teams, 'yellow'))], ['Red cards', array_sum(array_column($teams, 'red'))]];
    $rep['sections'][] = ['heading' => 'Honours', 'empty' => '',
        'cols' => [col('Award', 'L', 45), col('Winner', 'L', 85), col('Detail', 'L', 50)],
        'rows' => [['Champion', $champion, $comp['format'] === 'league' ? 'Top of the league table' : 'Winner of the final'],
                   ['Runner-up', $runnerUp, $comp['format'] === 'league' ? 'Second in the league table' : 'Loser of the final'],
                   ['Top scorer', $first ? implode(', ', array_map(fn ($p) => $p['full_name'] . ' (' . $p['team_name'] . ')', $first)) : '-', $first ? reset($first)['goals'] . ' goals' : ''],
                   ['Best attack', $attack, $gf . ' goals scored'],
                   ['Best defence', $defence, number_format((float) $ga, 2) . ' goals conceded per match'],
                   ['Fair play', $fair, $fp . ' card points (yellow 1, red 3)']],
        'note' => 'Worked out from the results. Teams level on an award share it.'];
    $ko = array_values(array_filter($all, fn ($m) => $m['stage'] !== 'group'));
    if ($ko) {
        $rep['sections'][] = ['heading' => 'Knockout results', 'empty' => '',
            'cols' => [col('Stage', 'L', 30), col('Date', 'L', 24), col('Home', 'L', 42), col('Score', 'C', 40), col('Away', 'L', 44)],
            'rows' => array_map(fn ($m) => [STAGE_NAMES[$m['stage']], $m['slot_date'] ? format_date($m['slot_date']) : '-', $m['home_name'] ?? 'To be decided',
                                            score_text($m) ?: ($m['status'] === 'postponed' ? 'Postponed' : 'Not played'), $m['away_name'] ?? 'To be decided'], $ko)];
    }
    $qualifyIds = qualifying_ids($standings, $comp, $rules);
    foreach ($standings as $g) {
        $rep['sections'][] = standings_section($g, $comp, $qualifyIds);
    }
    if ($standings) {
        $order = array_map(fn ($c) => TIEBREAKS[$c] ?? $c, array_filter(explode(',', (string) ($rules['tiebreak_order'] ?? ''))));
        $rep['sections'][count($rep['sections']) - 1]['note'] = 'Teams level on points are ranked by: ' . implode(', ', $order)
            . ($comp['format'] === 'league' ? ', then alphabetical order.' : ', then a penalty shoot-out.')
            . ' Form: last ' . FORM_MATCHES . ' matches, latest on the right.';
    }
    return $rep;
}

/* ----------------------------------------------------------------------------
 *  [D] Dashboard figures (lk_9001)
 * ---------------------------------------------------------------------------- */

/**
 * lk_9001 steps 1 to 4 for one category: counts, goals per match day, and the items that need
 * attention: [['text', 'link', 'level' (warning or danger)], ...].
 */
function dashboard_data(PDO $pdo, array $comp, array $cat): array
{
    $catId = (int) $cat['category_id'];
    $one = function (string $sql) use ($pdo, $catId) {
        $s = $pdo->prepare($sql);
        $s->execute([$catId]);
        return (int) $s->fetchColumn();
    };
    // Step 1: count the approved teams and players, the completed matches and the goals.
    $all = portal_matches($pdo, 'm.category_id = ?', [$catId], 's.slot_date IS NULL, s.slot_date, s.kickoff, m.match_no');
    $played = array_values(array_filter($all, fn ($m) => $m['status'] === 'completed' && $m['home_score'] !== null));
    $out = [
        'teams'   => $one("SELECT COUNT(*) FROM teams WHERE category_id = ? AND reg_status = 'approved'"),
        'players' => $one("SELECT COUNT(*) FROM team_players tp JOIN teams t ON t.team_id = tp.team_id WHERE t.category_id = ? AND t.reg_status = 'approved' AND tp.status = 'approved'"),
        'played'  => count($played),
        'total'   => count($all),
        'goals'   => array_sum(array_map(fn ($m) => array_sum(final_goals($m)), $played)),
        'stage'   => category_stage($comp, $all),
        // Step 2: goals per match day for the bar graph.
        'per_day' => goals_per_day($played, report_match_days($pdo, $catId)),
    ];
    $next = array_values(array_filter($all, fn ($m) => $m['status'] === 'scheduled'));
    $out['next_stage'] = $next ? stage_text($next[0]) : '';

    // Step 4: items that need attention.
    $items = [];
    $add = function (int $n, string $one, string $many, string $link, string $level = 'warning') use (&$items) {
        if ($n > 0) {
            $items[] = ['text' => str_replace('%d', (string) $n, $n === 1 ? $one : $many), 'link' => $link, 'level' => $level];
        }
    };
    $add($one("SELECT COUNT(*) FROM teams WHERE category_id = ? AND reg_status = 'pending'"),
         '%d team registration is waiting for approval', '%d team registrations are waiting for approval', 'admin/registrations.php');
    $add(count(array_filter($all, fn ($m) => $m['status'] === 'postponed')),
         '%d postponed match has no new date', '%d postponed matches have no new date', 'admin/fixtures.php', 'danger');
    // Matches to be recorded (same rule as the To record tab of admin/results.php): both teams known and
    // the match day reached. Past days are overdue; today's matches are a reminder for after full time.
    $due = fn ($m) => $m['status'] === 'scheduled' && $m['slot_date'] !== null && $m['home_team_id'] !== null && $m['away_team_id'] !== null;
    $add(count(array_filter($all, fn ($m) => $due($m) && $m['slot_date'] < date('Y-m-d'))),
         '%d match has been played but has no result yet', '%d matches have been played but have no result yet', 'admin/results.php?show=todo', 'danger');
    $add(count(array_filter($all, fn ($m) => $due($m) && $m['slot_date'] === date('Y-m-d'))),
         '%d match is played today: record its result after full time', '%d matches are played today: record their results after full time', 'admin/results.php?show=todo');
    $add(count(array_filter($all, fn ($m) => $m['status'] === 'scheduled' && $m['slot_id'] === null)),
         '%d match has no date and venue (slot)', '%d matches have no date and venue (slot)', 'admin/fixtures.php');
    $disc = discipline($pdo, $catId);
    $gone = teams_out($pdo, $catId);
    $suspended = count(array_unique(array_column(array_filter($disc['bans'], fn ($b) => $b['served'] < $b['banned'] && !in_array($b['team_id'], $gone, true)), 'team_player_id')));
    $add($suspended, '%d player is suspended for the next match', '%d players are suspended for their next match', 'admin/reports.php?type=discipline&go=1');
    $out['attention'] = $items;
    return $out;
}

/* ----------------------------------------------------------------------------
 *  [E] Showing a report on screen
 * ---------------------------------------------------------------------------- */

/** The bar graph: a canvas that assets/js/charts.js draws with Chart.js, and a text list for screen readers. */
function render_chart(array $chart, string $id, int $height = 260): void
{
    $data = ['labels' => $chart['labels'], 'values' => $chart['values'], 'horizontal' => $chart['horizontal'] ?? false];
    $summary = implode(', ', array_map(fn ($l, $v) => "$l: $v", $chart['labels'], $chart['values']));
    $h = ($chart['horizontal'] ?? false) ? max(160, 44 * count($chart['labels'])) : $height;
    ?>
    <div class="chart-box" style="height: <?= $h ?>px">
        <canvas id="<?= e($id) ?>" class="lk-chart" role="img" aria-label="<?= e($chart['title'] . ': ' . $summary) ?>" data-chart="<?= e(json_encode($data)) ?>"></canvas>
    </div>
    <?php
}

/** A report built by build_report(), with its Print and Export PDF buttons. $pdfLink is the address of the PDF. */
function render_report(array $rep, string $pdfLink, string $generatedBy): void
{
    ?>
    <div class="report rep-card" id="report" data-type="<?= e($rep['type']) ?>">
        <div class="rep-head">
            <div class="me-auto"><span class="nm-kicker">Report</span><h2 class="rep-title" id="report-title"><?= e($rep['title']) ?></h2><span class="rep-filters" id="report-filters"><?= e($rep['filters']) ?></span></div>
            <div class="d-flex gap-2 no-print">
                <button type="button" class="btn btn-sm btn-outline-light" id="print-btn" onclick="window.print()"><i class="bi bi-printer me-1"></i>Print</button>
                <a class="btn btn-sm btn-gold" id="pdf-btn" href="<?= e($pdfLink) ?>"><i class="bi bi-file-earmark-pdf me-1"></i>Export PDF</a>
            </div>
        </div>
        <div class="rep-body">
            <?php if ($rep['notice']): ?><p class="rules-info rep-notice mb-3" id="report-notice"><i class="bi bi-info-circle"></i><span><?= e($rep['notice']) ?></span></p><?php endif; ?>
            <?php if ($rep['summary']): ?>
                <div class="rep-stats report-summary">
                    <?php foreach ($rep['summary'] as [$label, $value]): ?>
                        <div class="summary-tile"><span><?= e($label) ?></span><strong><?= e((string) $value) ?></strong></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <?php if ($rep['chart']): ?>
                <h3 class="report-h"><?= e($rep['chart']['title']) ?></h3>
                <div class="rep-chart"><?php render_chart($rep['chart'], 'report-chart'); ?></div>
            <?php endif; ?>
            <?php foreach ($rep['sections'] as $sec): ?>
                <h3 class="report-h"><?= e($sec['heading']) ?></h3>
                <div class="table-responsive rep-table-wrap">
                    <table class="table table-sm align-middle report-table mb-0">
                        <thead><tr><?php foreach ($sec['cols'] as $c): ?><th class="<?= ['R' => 'text-end', 'C' => 'text-center'][$c['align']] ?? '' ?>"><?= e($c['label']) ?></th><?php endforeach; ?></tr></thead>
                        <tbody>
                        <?php if (!$sec['rows']): ?><tr><td colspan="<?= count($sec['cols']) ?>" class="text-muted text-center py-3"><?= e($sec['empty'] ?? 'Nothing to show.') ?></td></tr><?php endif; ?>
                        <?php foreach ($sec['rows'] as $i => $row): ?>
                            <tr class="<?= in_array($i, $sec['shade'] ?? [], true) ? 'qualify-row' : '' ?>">
                                <?php foreach (array_values($row) as $j => $cell): ?><td class="<?= ['R' => 'text-end', 'C' => 'text-center text-nowrap'][$sec['cols'][$j]['align']] ?? '' ?>"><?= e((string) $cell) ?></td><?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php if (!empty($sec['note'])): ?><p class="rules-hint mt-2 mb-0"><?= e($sec['note']) ?></p><?php endif; ?>
            <?php endforeach; ?>
            <p class="rep-generated" id="report-generated"><i class="bi bi-clock me-1"></i>Generated <?= date('d/m/Y, g:i a') ?> by <?= e($generatedBy) ?>.</p>
        </div>
    </div>
    <?php
}
