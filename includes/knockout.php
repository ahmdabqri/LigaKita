<?php
/**
 * ============================================================================
 *  MODULE 7.0  Knockout Progression : shared functions
 * ============================================================================
 *  Used by : admin/knockout.php       (lk_7001 qualified teams and knockout draw)
 *            includes/results.php     (lk_6001 calls lk_7002 after a knockout result)
 *            admin/record_result.php  (stops changes that would break the bracket)
 *  Tables  : matches (D5), match_results (D6), competitions (D2), teams (D4)
 *
 *  The bracket itself (matches, next_match_id, next_side and the names of the
 *  places such as "Winner Group A") is made by Module 5.0 (lk_5001). This
 *  module puts the teams into those places and moves the winners on.
 *
 *  Sections in this file (search for the letter, e.g. "[B]"):
 *   [A] lk_7001 Qualified teams and the draw (steps 1 to 3)
 *   [B] lk_7001 CONFIRM AND PUBLISH / clear the draw (step 4)
 *   [C] lk_7002 Advance match winner
 *   [D] Checks that stop a change from breaking the bracket
 * ============================================================================
 */

/* ----------------------------------------------------------------------------
 *  [A] lk_7001 Qualified teams and the draw (steps 1 to 3)
 * ---------------------------------------------------------------------------- */

/**
 * Works out which team goes into each place of the bracket.
 *  - Group stage + knockout: the places are named "Winner Group A", "Runner-up Group B",
 *    "Best 3rd place #1" ... (Module 5.0). Each is filled from the group tables.
 *    The best third-placed teams are put into the "Best 3rd place" places so that they do not
 *    meet a team from their own group in their first knockout match. When more than one way
 *    is valid, $variant chooses another one (REGENERATE).
 *  - Knockout format: the approved teams are drawn at random into "Draw position 1, 2 ...".
 *    $variant is the number used for the random draw (REGENERATE draws again).
 * Returns ['places' => [...], 'ready' => bool, 'why' => ?string, 'published' => bool, ...].
 */
function ko_draw(PDO $pdo, array $comp, array $cat, ?array $rules, int $variant = 0): array
{
    $catId = (int) $cat['category_id'];
    $all = category_matches($pdo, $catId);
    $places = ko_places($pdo, $comp, $cat, $rules, $all);
    $byId = array_column($all, null, 'match_id');
    $res = ['all' => $all, 'places' => $places, 'ready' => false, 'why' => null, 'published' => false,
            'standings' => [], 'thirds' => [], 'variants' => 1, 'variant' => 0, 'level' => []];
    if (!$places) {
        $res['why'] = 'The knockout bracket has not been published yet. Generate it in Fixtures & Brackets first.';
        return $res;
    }
    // The draw is published once the teams of these places are saved in the matches.
    foreach ($places as $p) {
        if ($byId[$p['match_id']][$p['side'] . '_team_id']) {
            $res['published'] = true;
        }
    }
    $names = team_names($pdo, $catId);

    if ($comp['format'] === 'knockout') {
        // ---- Knockout format: a random draw of the approved teams ----
        $teams = array_keys($names);
        sort($teams);
        $positions = array_values(array_filter($places, fn ($p) => str_starts_with($p['label'], 'Draw position')));
        if (count($teams) !== count($places) || count($positions) !== count($places)) {
            $res['why'] = 'The bracket was made for ' . count($places) . ' teams, but ' . count($teams)
                        . ' teams are approved now. Delete and generate the knockout bracket again in Fixtures & Brackets.';
            return $res;
        }
        mt_srand($variant);
        shuffle($teams);
        mt_srand();
        foreach ($places as $i => &$p) {
            $n = (int) substr($p['label'], strlen('Draw position '));
            $p['team_id'] = $teams[$n - 1];
        }
        unset($p);
        $res['variants'] = PHP_INT_MAX;
        $res['variant'] = $variant;
        $res['ready'] = true;
    } else {
        // ---- Group stage + knockout ----
        // Step 1: the group tables (worked out by the Module 8.0 standings functions).
        $st = group_standings($pdo, $catId, $rules);
        $res['standings'] = $st;
        $byName = [];
        foreach ($st as $g) {
            $byName[$g['name']] = $g;
        }
        $q = (int) ($rules['qualify_per_group'] ?? 0);
        $b = (int) ($rules['best_thirds'] ?? 0);
        // Step 2: rank the teams in the next place (usually 3rd) and take the best $b.
        $res['thirds'] = $b > 0 ? rank_place($st, $q + 1) : [];
        $best = array_slice($res['thirds'], 0, $b);

        // Fill each place from its name.
        $bestSlots = [];
        foreach ($places as $i => &$p) {
            $p['team_id'] = null;
            if (preg_match('/^(Winner|Runner-up|(\d+)(?:st|nd|rd|th) place) Group (\S+)$/', $p['label'], $mm)) {
                $pos = $mm[1] === 'Winner' ? 1 : ($mm[1] === 'Runner-up' ? 2 : (int) $mm[2]);
                $p['team_id'] = $byName[$mm[3]]['rows'][$pos - 1]['team_id'] ?? null;
                $p['group'] = $mm[3];
            } elseif (preg_match('/^Best .* #(\d+)$/', $p['label'], $mm)) {
                $bestSlots[(int) $mm[1] - 1] = $i;
            } else {
                $res['why'] = 'The groups or the competition rules were changed after the knockout bracket was made. Delete and generate the knockout bracket again in Fixtures & Brackets.';
                return $res;
            }
        }
        unset($p);

        // Step 3: put the best third-placed teams into their places so that teams from the same
        // group do not meet in the first knockout match. Keep every valid way (for REGENERATE).
        ksort($bestSlots);
        $valid = [];
        if ($bestSlots && count($best) === count($bestSlots)) {
            foreach (permutations(array_keys($best)) as $perm) {
                $ok = true;
                foreach (array_values($bestSlots) as $k => $i) {
                    $other = ko_opponent_place($places, $i);
                    if ($other !== null && ($places[$other]['group'] ?? null) === $best[$perm[$k]]['group']) {
                        $ok = false;
                    }
                }
                if ($ok) {
                    $valid[] = $perm;
                }
            }
            if (!$valid) {
                $valid[] = array_keys($best);   // no way avoids it: keep the ranking order
            }
            $res['variants'] = count($valid);
            $res['variant'] = $variant % count($valid);
            foreach (array_values($bestSlots) as $k => $i) {
                $places[$i]['team_id'] = $best[$valid[$res['variant']][$k]]['team_id'];
                $places[$i]['group'] = $best[$valid[$res['variant']][$k]]['group'];
            }
        }

        // Teams still level after every tie-break for a place that counts: a penalty shoot-out decides.
        $res['level'] = ties_to_settle($st, $rules);
        $total = array_sum(array_column($st, 'total'));
        $played = array_sum(array_column($st, 'played'));
        if (!group_stage_finished($st)) {
            $res['why'] = $played . ' of ' . $total . ' group matches have a result. The qualified teams below are provisional. '
                        . 'The draw can be published when every group match has a result.';
        } elseif ($res['level']) {
            $res['why'] = 'Some teams are still level after every tie-break. Enter the result of their penalty shoot-out below, then publish the draw.';
        } else {
            $res['ready'] = true;
        }
    }

    // Keep the saved teams once the draw is published.
    foreach ($places as &$p) {
        if ($res['published']) {
            $p['team_id'] = $byId[$p['match_id']][$p['side'] . '_team_id'] ? (int) $byId[$p['match_id']][$p['side'] . '_team_id'] : null;
        }
        $p['team_name'] = $p['team_id'] ? ($names[$p['team_id']] ?? '') : null;
    }
    unset($p);
    $res['places'] = $places;
    return $res;
}

/** Index of the place that meets place $i in the same match, or null (a bye waits for a winner). */
function ko_opponent_place(array $places, int $i): ?int
{
    foreach ($places as $k => $p) {
        if ($k !== $i && $p['match_id'] === $places[$i]['match_id']) {
            return $k;
        }
    }
    return null;
}

/* ----------------------------------------------------------------------------
 *  [B] lk_7001 CONFIRM AND PUBLISH / clear the draw (step 4)
 * ---------------------------------------------------------------------------- */

/** Saves the teams of the draw into the knockout matches (home_team_id / away_team_id). */
function publish_draw(PDO $pdo, array $places): void
{
    $pdo->beginTransaction();
    try {
        foreach ($places as $p) {
            if (!$p['team_id']) {
                throw new RuntimeException('Every place needs a team before the draw can be published.');
            }
            $col = $p['side'] === 'home' ? 'home_team_id' : 'away_team_id';
            $s = $pdo->prepare("UPDATE matches SET $col = ? WHERE match_id = ? AND $col IS NULL");
            $s->execute([$p['team_id'], $p['match_id']]);
            if ($s->rowCount() !== 1) {
                throw new RuntimeException('The draw has already been published.');
            }
        }
        $pdo->commit();
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex instanceof RuntimeException ? $ex : new RuntimeException('The draw could not be saved: ' . $ex->getMessage());
    }
}

/** Takes the teams out of every knockout match again (allowed only before any knockout result). */
function clear_draw(PDO $pdo, int $categoryId): void
{
    $s = $pdo->prepare("SELECT COUNT(*) FROM matches WHERE category_id = ? AND stage <> 'group' AND status = 'completed'");
    $s->execute([$categoryId]);
    if ((int) $s->fetchColumn() > 0) {
        throw new RuntimeException('A knockout match has been played, so the draw cannot be cleared. Delete the knockout results first.');
    }
    $pdo->prepare("UPDATE matches SET home_team_id = NULL, away_team_id = NULL WHERE category_id = ? AND stage <> 'group'")->execute([$categoryId]);
}

/* ----------------------------------------------------------------------------
 *  [C] lk_7002 Advance match winner (called by lk_6001 inside its transaction)
 * ---------------------------------------------------------------------------- */

/**
 * Step 1: the winner is the side with more penalties if there was a shoot-out, otherwise the
 * higher score after extra time if played, otherwise the higher score. Works on a saved result
 * (home_score, home_score_et, home_pens ...) or on the score array of record_result.php
 * (home, home_et, home_pens ...). Returns 'home', 'away' or null (a draw).
 */
function winner_side(array $r): ?string
{
    $n = array_key_exists('home_score', $r) ? '_score' : '';   // saved result or form score
    foreach ([['home_pens', 'away_pens'], ["home{$n}_et", "away{$n}_et"], ["home$n", "away$n"]] as [$h, $a]) {
        if (isset($r[$h], $r[$a]) && $r[$h] != $r[$a]) {
            return $r[$h] > $r[$a] ? 'home' : 'away';
        }
    }
    return null;
}

/**
 * Steps 2 and 3: writes the winner into its side of the next match. After the final, the
 * competition is set to completed when every category of it has played its final.
 */
function advance_winner(PDO $pdo, int $matchId): void
{
    $m = result_match($pdo, $matchId);
    $side = $m ? winner_side($m) : null;
    if (!$m || $m['stage'] === 'group' || !$side) {
        return;
    }
    if ($m['next_match_id']) {
        $col = $m['next_side'] === 'home' ? 'home_team_id' : 'away_team_id';
        $pdo->prepare("UPDATE matches SET $col = ? WHERE match_id = ?")->execute([$m[$side . '_team_id'], $m['next_match_id']]);
    } else {
        $s = $pdo->prepare("SELECT COUNT(*) FROM matches m JOIN categories k ON k.category_id = m.category_id
                             WHERE k.competition_id = ? AND m.stage = 'final' AND m.status <> 'completed'");
        $s->execute([$m['competition_id']]);
        if ((int) $s->fetchColumn() === 0) {
            $pdo->prepare("UPDATE competitions SET status = 'completed' WHERE competition_id = ?")->execute([$m['competition_id']]);
        }
    }
}

/** When a knockout result is deleted: take the winner out of the next match again. */
function undo_advance(PDO $pdo, array $m): void
{
    if ($m['stage'] === 'group') {
        return;
    }
    if ($m['next_match_id']) {
        $col = $m['next_side'] === 'home' ? 'home_team_id' : 'away_team_id';
        $pdo->prepare("UPDATE matches SET $col = NULL WHERE match_id = ?")->execute([$m['next_match_id']]);
    } else {
        $pdo->prepare("UPDATE competitions SET status = 'ongoing' WHERE competition_id = ? AND status = 'completed'")->execute([$m['competition_id']]);
    }
}

/* ----------------------------------------------------------------------------
 *  [D] Checks that stop a change from breaking the bracket
 * ---------------------------------------------------------------------------- */

/**
 * Why a result may not be saved, changed or deleted, or null when it may.
 *  - Group match: once the knockout draw is published, the group tables must not change.
 *  - Knockout match: when the next match has already been played, its winner cannot change.
 * $newSide is the winner of the new result ('home' / 'away'), or null when the result is deleted.
 */
function ko_change_problem(PDO $pdo, array $m, ?string $newSide, bool $deleting = false): ?string
{
    if ($m['stage'] === 'group') {
        $s = $pdo->prepare("SELECT COUNT(*) FROM matches WHERE category_id = ? AND stage <> 'group' AND (home_team_id IS NOT NULL OR away_team_id IS NOT NULL)");
        $s->execute([$m['category_id']]);
        return (int) $s->fetchColumn() > 0
            ? 'The knockout draw has been published, so the group results are locked. To change this result, clear the draw in Knockout Progression first.'
            : null;
    }
    if (!$m['next_match_id']) {
        return null;
    }
    $next = result_match($pdo, (int) $m['next_match_id']);
    if ($next['status'] !== 'completed') {
        return null;
    }
    $winnerNow = $next[$m['next_side'] . '_team_id'];
    $winnerNew = $newSide ? $m[$newSide . '_team_id'] : null;
    if ($deleting || (int) $winnerNow !== (int) $winnerNew) {
        return 'The winner of this match has already played match ' . $next['match_no'] . ' (' . STAGE_NAMES[$next['stage']]
             . '). Delete the result of match ' . $next['match_no'] . ' first.';
    }
    return null;
}
