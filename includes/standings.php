<?php
/**
 * ============================================================================
 *  MODULE 8.0  Standings : shared functions (group tables, lk_8001 logic)
 * ============================================================================
 *  Built together with Module 7.0, because the knockout draw (lk_7001) needs
 *  the final group tables. The Standings pages of Module 8.0 use the same
 *  functions. Standings are worked out from the results every time; they are
 *  not stored (Chapter 4 design decision).
 *
 *  Used by : admin/knockout.php   (lk_7001 qualified teams and knockout draw)
 *            includes/knockout.php
 *  Tables  : matches (D5), match_results and match_events (D6),
 *            groups, group_teams and competition_rules (D2), teams (D4)
 *
 *  Sections in this file (search for the letter, e.g. "[B]"):
 *   [A] Group tables: played, won, drawn, lost, goals, points, fair play
 *   [B] Tie-breaks in the order set in Competition Rules
 *   [C] Ranking teams in the same place across the groups (best 3rd places)
 * ============================================================================
 */

/* ----------------------------------------------------------------------------
 *  [A] Group tables
 * ---------------------------------------------------------------------------- */

/**
 * Tables of every group of a category, best team first:
 * [group_id => ['name' => 'A', 'rows' => [row, ...], 'played' => 5, 'total' => 6, 'level' => [[team, team], ...]]]
 * A row: team_id, team_name, group, p, w, d, l, gf, ga, gd, pts, fp (fair play points: yellow 1, red 3), pos.
 * 'level' lists teams that are still level after every tie-break (shown in name order).
 */
function group_standings(PDO $pdo, int $categoryId, ?array $rules = null): array
{
    $rules ??= category_rules($pdo, $categoryId) ?? ['pts_win' => 3, 'pts_draw' => 1, 'pts_loss' => 0, 'tiebreak_order' => 'GD,GF,H2H,FP'];
    $out = [];
    $s = $pdo->prepare('SELECT g.group_id, g.group_name, t.team_id, t.team_name FROM `groups` g
                          JOIN group_teams gt ON gt.group_id = g.group_id JOIN teams t ON t.team_id = gt.team_id
                         WHERE g.category_id = ? ORDER BY g.group_name, t.team_name');
    $s->execute([$categoryId]);
    foreach ($s->fetchAll() as $r) {
        $out[$r['group_id']] ??= ['name' => $r['group_name'], 'rows' => [], 'played' => 0, 'total' => 0, 'level' => []];
        $out[$r['group_id']]['rows'][$r['team_id']] = ['team_id' => (int) $r['team_id'], 'team_name' => $r['team_name'], 'group' => $r['group_name'],
            'p' => 0, 'w' => 0, 'd' => 0, 'l' => 0, 'gf' => 0, 'ga' => 0, 'gd' => 0, 'pts' => 0, 'fp' => 0, 'pos' => 0];
    }

    // Results of the group matches (a group match has no extra time).
    $s = $pdo->prepare("SELECT m.match_id, m.group_id, m.home_team_id, m.away_team_id, m.status, r.home_score, r.away_score
                          FROM matches m LEFT JOIN match_results r ON r.match_id = m.match_id
                         WHERE m.category_id = ? AND m.stage = 'group'");
    $s->execute([$categoryId]);
    $results = [];   // group_id => [[home, away, home goals, away goals], ...] for head-to-head
    foreach ($s->fetchAll() as $m) {
        if (!isset($out[$m['group_id']])) {
            continue;
        }
        $out[$m['group_id']]['total']++;
        if ($m['status'] !== 'completed' || $m['home_score'] === null) {
            continue;
        }
        $out[$m['group_id']]['played']++;
        $results[$m['group_id']][] = [(int) $m['home_team_id'], (int) $m['away_team_id'], (int) $m['home_score'], (int) $m['away_score']];
        foreach ([[(int) $m['home_team_id'], (int) $m['home_score'], (int) $m['away_score']], [(int) $m['away_team_id'], (int) $m['away_score'], (int) $m['home_score']]] as [$team, $for, $against]) {
            if (!isset($out[$m['group_id']]['rows'][$team])) {
                continue;
            }
            $row = &$out[$m['group_id']]['rows'][$team];
            $row['p']++;
            $row['gf'] += $for;
            $row['ga'] += $against;
            $row['gd'] = $row['gf'] - $row['ga'];
            if ($for > $against) {
                $row['w']++;
                $row['pts'] += (int) $rules['pts_win'];
            } elseif ($for === $against) {
                $row['d']++;
                $row['pts'] += (int) $rules['pts_draw'];
            } else {
                $row['l']++;
                $row['pts'] += (int) $rules['pts_loss'];
            }
            unset($row);
        }
    }

    // Fair play points from the cards of the group matches: yellow 1, red 3.
    $s = $pdo->prepare("SELECT tp.team_id, SUM(CASE e.event_type WHEN 'yellow' THEN 1 WHEN 'red' THEN 3 ELSE 0 END) AS fp
                          FROM match_events e JOIN matches m ON m.match_id = e.match_id
                          JOIN team_players tp ON tp.team_player_id = e.team_player_id
                         WHERE m.category_id = ? AND m.stage = 'group' GROUP BY tp.team_id");
    $s->execute([$categoryId]);
    $fp = array_map('intval', $s->fetchAll(PDO::FETCH_KEY_PAIR));

    $criteria = array_values(array_filter(explode(',', (string) $rules['tiebreak_order'])));
    foreach ($out as $gid => &$g) {
        foreach ($g['rows'] as $team => &$row) {
            $row['fp'] = $fp[$team] ?? 0;
        }
        unset($row);
        // Points first, then the tie-breaks in the order of the rules.
        $level = [];
        $g['rows'] = rank_teams(array_values($g['rows']), ['PTS', ...$criteria], $results[$gid] ?? [], $rules, $level);
        $g['level'] = $level;
        foreach ($g['rows'] as $i => &$row) {
            $row['pos'] = $i + 1;
        }
        unset($row);
    }
    unset($g);
    return $out;
}

/** True when every group match of the category has a result. */
function group_stage_finished(array $standings): bool
{
    foreach ($standings as $g) {
        if ($g['total'] === 0 || $g['played'] < $g['total']) {
            return false;
        }
    }
    return (bool) $standings;
}

/* ----------------------------------------------------------------------------
 *  [B] Tie-breaks
 * ---------------------------------------------------------------------------- */

/**
 * Orders teams by the criteria one after another. Teams that are level on one criterion are
 * split by the next one. H2H (head-to-head) is worked out only between the teams that are
 * still level at that point: points in the matches between them, then goal difference in
 * those matches. Teams level after every criterion stay in name order and are added to $level.
 */
function rank_teams(array $rows, array $criteria, array $results, array $rules, array &$level): array
{
    if (count($rows) < 2) {
        return $rows;
    }
    if (!$criteria) {
        usort($rows, fn ($a, $b) => strcmp($a['team_name'], $b['team_name']));
        $level[] = array_column($rows, 'team_name');
        return $rows;
    }
    $c = array_shift($criteria);
    $key = [];   // team_id => value, higher is better
    if ($c === 'H2H') {
        $ids = array_flip(array_column($rows, 'team_id'));
        $mini = [];
        foreach ($results as [$h, $a, $hg, $ag]) {
            if (isset($ids[$h], $ids[$a])) {
                $mini[$h][] = [$hg, $ag];
                $mini[$a][] = [$ag, $hg];
            }
        }
        foreach ($rows as $r) {
            $pts = $gd = 0;
            foreach ($mini[$r['team_id']] ?? [] as [$f, $x]) {
                $pts += $f > $x ? (int) $rules['pts_win'] : ($f === $x ? (int) $rules['pts_draw'] : (int) $rules['pts_loss']);
                $gd += $f - $x;
            }
            $key[$r['team_id']] = $pts * 1000 + $gd;
        }
    } else {
        foreach ($rows as $r) {
            $key[$r['team_id']] = match ($c) {
                'PTS' => $r['pts'],
                'GD' => $r['gd'],
                'GF' => $r['gf'],
                'FP' => -$r['fp'],   // fewer card points is better
                default => 0,
            };
        }
    }
    // Split into groups with the same value, best value first, and rank each group further.
    $byValue = [];
    foreach ($rows as $r) {
        $byValue[$key[$r['team_id']]][] = $r;
    }
    krsort($byValue);
    $ranked = [];
    foreach ($byValue as $same) {
        array_push($ranked, ...rank_teams($same, $criteria, $results, $rules, $level));
    }
    return $ranked;
}

/* ----------------------------------------------------------------------------
 *  [C] Ranking teams in the same place across the groups (best 3rd places)
 * ---------------------------------------------------------------------------- */

/**
 * The teams in place $place of every group, best first: points, goal difference, goals scored
 * (lk_7001 step 2), then fewest card points and team name.
 */
function rank_place(array $standings, int $place): array
{
    $list = [];
    foreach ($standings as $g) {
        if (isset($g['rows'][$place - 1])) {
            $list[] = $g['rows'][$place - 1];
        }
    }
    usort($list, fn ($a, $b) => [$b['pts'], $b['gd'], $b['gf'], $a['fp'], $a['team_name']] <=> [$a['pts'], $a['gd'], $a['gf'], $b['fp'], $b['team_name']]);
    return $list;
}
