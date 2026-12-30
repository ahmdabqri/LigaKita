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
 *            includes/portal.php  (lk_8001 standings pages, Module 8.0)
 *            includes/reports.php (Group standings and final reports, Module 9.0)
 *  Tables  : matches (D5), match_results and match_events (D6),
 *            groups, group_teams and competition_rules (D2), teams (D4)
 *
 *  Sections in this file (search for the letter, e.g. "[B]"):
 *   [A] Group tables: played, won, drawn, lost, goals, points, fair play
 *   [B] Tie-breaks in the order set in Competition Rules
 *   [C] Ranking teams in the same place across the groups (best 3rd places)
 *   [D] Penalty shoot-out between teams still level after every tie-break
 * ============================================================================
 */

/* ----------------------------------------------------------------------------
 *  [A] Group tables
 * ---------------------------------------------------------------------------- */

const FORM_MATCHES = 3;   // recent matches shown in the Form column of every table

/**
 * Tables of every group of a category, best team first:
 * [group_id => ['name' => 'A', 'rows' => [row, ...], 'played' => 5, 'total' => 6, 'level' => [[team, team], ...]]]
 * A row: team_id, team_name, group, p, w, d, l, gf, ga, gd, pts, fp (fair play points: yellow 1, red 3),
 * so (goals in a tie-break penalty shoot-out, or null), pos,
 * form (the team's last FORM_MATCHES results, oldest first: [['r' => 'W', 'score' => '2-1', 'opp' => name, 'date' => Y-m-d], ...]).
 * 'level' lists the sets of teams that are still level after every tie-break and have no
 * shoot-out result yet: [[row, row], ...], shown in name order until the shoot-out is entered.
 * $upTo (Y-m-d) leaves out the matches played after that day: the table as it stood on that day
 * (used by the Group standings report of lk_9002).
 */
function group_standings(PDO $pdo, int $categoryId, ?array $rules = null, ?string $upTo = null): array
{
    $rules ??= category_rules($pdo, $categoryId) ?? ['pts_win' => 3, 'pts_draw' => 1, 'pts_loss' => 0, 'tiebreak_order' => 'GD,GF,H2H,FP'];
    $out = [];
    $s = $pdo->prepare('SELECT g.group_id, g.group_name, t.team_id, t.team_name, gt.shootout_goals FROM `groups` g
                          JOIN group_teams gt ON gt.group_id = g.group_id JOIN teams t ON t.team_id = gt.team_id
                         WHERE g.category_id = ? ORDER BY g.group_name, t.team_name');
    $s->execute([$categoryId]);
    foreach ($s->fetchAll() as $r) {
        $out[$r['group_id']] ??= ['name' => $r['group_name'], 'rows' => [], 'played' => 0, 'total' => 0, 'level' => []];
        $out[$r['group_id']]['rows'][$r['team_id']] = ['team_id' => (int) $r['team_id'], 'team_name' => $r['team_name'], 'group' => $r['group_name'],
            'p' => 0, 'w' => 0, 'd' => 0, 'l' => 0, 'gf' => 0, 'ga' => 0, 'gd' => 0, 'pts' => 0, 'fp' => 0,
            'so' => $r['shootout_goals'] === null ? null : (int) $r['shootout_goals'], 'pos' => 0, 'form' => []];
    }

    // Results of the group matches (a group match has no extra time).
    $s = $pdo->prepare("SELECT m.match_id, m.group_id, m.home_team_id, m.away_team_id, m.status, r.home_score, r.away_score, sl.slot_date
                          FROM matches m LEFT JOIN match_results r ON r.match_id = m.match_id
                          LEFT JOIN match_slots sl ON sl.slot_id = m.slot_id
                         WHERE m.category_id = ? AND m.stage = 'group'
                      ORDER BY sl.slot_date, sl.kickoff, m.match_no");   // in playing order, for the form
    $s->execute([$categoryId]);
    $late = fn ($date) => $upTo !== null && ($date === null || $date > $upTo);   // played after the report date
    $results = [];   // group_id => [[home, away, home goals, away goals], ...] for head-to-head
    foreach ($s->fetchAll() as $m) {
        if (!isset($out[$m['group_id']])) {
            continue;
        }
        $out[$m['group_id']]['total']++;
        if ($m['status'] !== 'completed' || $m['home_score'] === null || $late($m['slot_date'])) {
            continue;
        }
        $out[$m['group_id']]['played']++;
        $results[$m['group_id']][] = [(int) $m['home_team_id'], (int) $m['away_team_id'], (int) $m['home_score'], (int) $m['away_score']];
        foreach ([[(int) $m['home_team_id'], (int) $m['home_score'], (int) $m['away_score'], (int) $m['away_team_id']],
                  [(int) $m['away_team_id'], (int) $m['away_score'], (int) $m['home_score'], (int) $m['home_team_id']]] as [$team, $for, $against, $opp]) {
            if (!isset($out[$m['group_id']]['rows'][$team])) {
                continue;
            }
            $row = &$out[$m['group_id']]['rows'][$team];
            // Form: keep the last FORM_MATCHES results, oldest first.
            $row['form'][] = ['r' => $for > $against ? 'W' : ($for === $against ? 'D' : 'L'), 'score' => $for . '-' . $against,
                              'opp' => $out[$m['group_id']]['rows'][$opp]['team_name'] ?? '', 'date' => (string) $m['slot_date']];
            $row['form'] = array_slice($row['form'], -FORM_MATCHES);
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
                          LEFT JOIN match_slots sl ON sl.slot_id = m.slot_id
                         WHERE m.category_id = ? AND m.stage = 'group' AND (? IS NULL OR sl.slot_date <= ?) GROUP BY tp.team_id");
    $s->execute([$categoryId, $upTo, $upTo]);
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
        foreach ($g['rows'] as $i => &$row) {
            $row['pos'] = $i + 1;
        }
        unset($row);
        // Give each level set the positions it covers, e.g. teams level for 2nd and 3rd place.
        $posOf = array_column($g['rows'], 'pos', 'team_id');
        $g['level'] = array_map(fn ($set) => array_map(fn ($r) => ['pos' => $posOf[$r['team_id']]] + $r, $set), $level);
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
 * those matches. Teams level after every criterion are separated by their penalty shoot-out
 * (see [D]); without one they stay in name order and are added to $level.
 */
function rank_teams(array $rows, array $criteria, array $results, array $rules, array &$level): array
{
    if (count($rows) < 2) {
        return $rows;
    }
    if (!$criteria) {
        // Last step: the penalty shoot-out between these teams, if it has been entered for all of them.
        usort($rows, fn ($a, $b) => strcmp($a['team_name'], $b['team_name']));
        $shootout = array_column($rows, 'so');
        if (in_array(null, $shootout, true) || count(array_unique($shootout)) < count($shootout)) {
            $level[] = $rows;
            return $rows;
        }
        usort($rows, fn ($a, $b) => $b['so'] <=> $a['so']);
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

/* ----------------------------------------------------------------------------
 *  [D] Penalty shoot-out between teams still level after every tie-break
 * ---------------------------------------------------------------------------- */

/**
 * Level sets that decide a place in the knockout stage, so they must be separated by a
 * shoot-out: any set reaching into the places that qualify (and the place of the best
 * third-placed teams, when they also go through). [['group' => 'A', 'group_id' => 1, 'teams' => [row, ...]], ...]
 */
function ties_to_settle(array $standings, ?array $rules): array
{
    $last = (int) ($rules['qualify_per_group'] ?? 0) + ((int) ($rules['best_thirds'] ?? 0) > 0 ? 1 : 0);
    $out = [];
    foreach ($standings as $gid => $g) {
        foreach ($g['level'] as $set) {
            if (min(array_column($set, 'pos')) <= $last) {
                $out[] = ['group' => $g['name'], 'group_id' => $gid, 'teams' => $set];
            }
        }
    }
    return $out;
}

/** Saves the shoot-out goals of the level teams of one group: [team_id => goals]. */
function save_shootout(PDO $pdo, int $groupId, array $goals): void
{
    $s = $pdo->prepare('UPDATE group_teams SET shootout_goals = ? WHERE group_id = ? AND team_id = ?');
    foreach ($goals as $team => $n) {
        $s->execute([$n, $groupId, $team]);
    }
}

/** A result in the group changed, so an earlier shoot-out may no longer be between the right teams. */
function clear_shootouts(PDO $pdo, ?int $groupId): void
{
    if ($groupId) {
        $pdo->prepare('UPDATE group_teams SET shootout_goals = NULL WHERE group_id = ?')->execute([$groupId]);
    }
}
