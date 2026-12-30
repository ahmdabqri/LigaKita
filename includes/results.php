<?php
/**
 * ============================================================================
 *  MODULE 6.0  Match Result and Event Recording : shared functions
 * ============================================================================
 *  Used by : admin/results.php        (lk_6001 list of matches to record)
 *            admin/record_result.php  (lk_6001 Record match result)
 *            includes/teams.php       (lk_4004 squad status uses discipline())
 *  Tables  : match_results, match_events (D6 Results and Events),
 *            suspensions (D7 Suspensions), matches (D5), competition_rules (D2)
 *
 *  Suspensions are worked out again from ALL the cards of the category every
 *  time a result is saved, changed or deleted (rebuild_suspensions()). This
 *  gives the same result as the step-by-step logic in the Chapter 4 spec, but
 *  it also stays correct when an earlier result is corrected later.
 *
 *  Sections in this file (search for the letter, e.g. "[B]"):
 *   [A] Loading a match with its result and the squads
 *   [B] Discipline: yellow card count and suspensions (lk_6001 steps 5-6)
 *   [C] Saving and deleting a result (lk_6001 step 4)
 *   [D] Display helpers
 * ============================================================================
 */

const EVENT_TYPES = ['goal' => 'Goal', 'own_goal' => 'Own goal', 'yellow' => 'Yellow', 'red' => 'Red'];

/* ----------------------------------------------------------------------------
 *  [A] Loading a match with its result and the squads
 * ---------------------------------------------------------------------------- */

/** One match with its category, slot, team names, rules and saved result (or null). */
function result_match(PDO $pdo, int $matchId): ?array
{
    $s = $pdo->prepare("SELECT m.*, k.name AS cat_name, k.competition_id, k.half_minutes, (SELECT c.format FROM competitions c WHERE c.competition_id = k.competition_id) AS comp_format, s.slot_date, s.kickoff, v.name AS venue, g.group_name,
                               h.team_name AS home_name, a.team_name AS away_name, h.logo_path AS home_logo, a.logo_path AS away_logo,
                               r.home_score, r.away_score, r.home_score_et, r.away_score_et, r.home_pens, r.away_pens,
                               COALESCE(cr.ko_draw_rule, 'et_pens') AS ko_draw_rule
                          FROM matches m
                          JOIN categories k ON k.category_id = m.category_id
                     LEFT JOIN match_slots s ON s.slot_id = m.slot_id
                     LEFT JOIN venues v ON v.venue_id = s.venue_id
                     LEFT JOIN `groups` g ON g.group_id = m.group_id
                     LEFT JOIN teams h ON h.team_id = m.home_team_id
                     LEFT JOIN teams a ON a.team_id = m.away_team_id
                     LEFT JOIN match_results r ON r.match_id = m.match_id
                     LEFT JOIN competition_rules cr ON cr.category_id = m.category_id
                         WHERE m.match_id = ?");
    $s->execute([$matchId]);
    return $s->fetch() ?: null;
}

/** Saved goals and cards of a match: [['team_player_id', 'event_type', 'minute', 'team_id'], ...] by minute. */
function match_events(PDO $pdo, int $matchId): array
{
    $s = $pdo->prepare('SELECT e.event_id, e.team_player_id, e.event_type, e.minute, tp.team_id, tp.jersey_no, p.full_name
                          FROM match_events e JOIN team_players tp ON tp.team_player_id = e.team_player_id
                          JOIN players p ON p.player_id = tp.player_id
                         WHERE e.match_id = ? ORDER BY e.minute, e.event_id');
    $s->execute([$matchId]);
    return $s->fetchAll();
}

/** Approved players of a team: [team_player_id => ['jersey_no', 'full_name']] by jersey number. */
function approved_squad(PDO $pdo, int $teamId): array
{
    $s = $pdo->prepare("SELECT tp.team_player_id, tp.jersey_no, p.full_name FROM team_players tp JOIN players p ON p.player_id = tp.player_id
                         WHERE tp.team_id = ? AND tp.status = 'approved' ORDER BY tp.jersey_no");
    $s->execute([$teamId]);
    $out = [];
    foreach ($s->fetchAll() as $r) {
        $out[(int) $r['team_player_id']] = $r;
    }
    return $out;
}

/** Why the result of this match cannot be recorded yet, or null when it can. */
function result_blocked(array $m): ?string
{
    if (!$m['home_team_id'] || !$m['away_team_id']) {
        return 'The teams of this match are not known yet. They come from the knockout draw (Knockout Progression) or from the winners of the earlier matches.';
    }
    if ($m['status'] === 'postponed' || !$m['slot_date']) {
        return 'This match is postponed. Give it a new date first (Fixtures & Brackets, Reschedule).';
    }
    if ($m['slot_date'] > date('Y-m-d')) {
        return 'This match is on ' . format_date($m['slot_date']) . '. Its result can be recorded on or after that day.';
    }
    return null;
}

/* ----------------------------------------------------------------------------
 *  [B] Discipline: yellow card count and suspensions (lk_6001 steps 5-6)
 * ---------------------------------------------------------------------------- */

/**
 * Walks through the completed matches of a category in the order they were played and applies
 * the discipline rules of competition_rules:
 *   - before each match, every active ban of a player in the two teams counts that match as
 *     served (a suspended player is not allowed to play, so he missed it)
 *   - a red card gives a ban of red_ban matches
 *   - a yellow card that brings the player's count to yellow_limit gives a 1-match ban, and the
 *     count starts again from 0 (a player sent off in the same match gets only the red card ban)
 *   - with clear_yellows, the counts go back to 0 when the knockout stage starts
 * Returns:
 *   'bans'    => [['team_player_id', 'event_id', 'reason', 'banned', 'served', 'match_id'], ...]
 *   'yellows' => [team_player_id => yellow cards that have not yet led to a ban]
 *   'limit'   => yellow_limit
 * With $before (a match row with slot_date, kickoff, match_no), only the matches played before
 * that match are used: this gives the bans that are still running when that match is played.
 */
function discipline(PDO $pdo, int $categoryId, ?array $before = null): array
{
    $s = $pdo->prepare('SELECT yellow_limit, red_ban, clear_yellows FROM competition_rules WHERE category_id = ?');
    $s->execute([$categoryId]);
    $rules = $s->fetch() ?: ['yellow_limit' => 2, 'red_ban' => 1, 'clear_yellows' => 0];
    $limit = max(1, (int) $rules['yellow_limit']);

    $s = $pdo->prepare("SELECT m.match_id, m.match_no, m.stage, m.home_team_id, m.away_team_id, s.slot_date, s.kickoff FROM matches m
                          JOIN match_slots s ON s.slot_id = m.slot_id
                         WHERE m.category_id = ? AND m.status = 'completed'
                      ORDER BY s.slot_date, s.kickoff, m.match_no");
    $s->execute([$categoryId]);
    $matches = $s->fetchAll();
    if ($before) {
        $key = fn ($r) => [$r['slot_date'], $r['kickoff'], (int) $r['match_no']];
        $matches = array_values(array_filter($matches, fn ($r) => (int) $r['match_id'] !== (int) $before['match_id'] && $key($r) < $key($before)));
    }

    $s = $pdo->prepare("SELECT e.event_id, e.match_id, e.team_player_id, e.event_type, tp.team_id FROM match_events e
                          JOIN team_players tp ON tp.team_player_id = e.team_player_id
                          JOIN matches m ON m.match_id = e.match_id
                         WHERE m.category_id = ? AND e.event_type IN ('yellow', 'red') ORDER BY e.minute, e.event_id");
    $s->execute([$categoryId]);
    $cards = [];
    foreach ($s->fetchAll() as $c) {
        $cards[(int) $c['match_id']][] = $c;
    }

    $bans = [];
    $yellows = [];
    $cleared = false;
    foreach ($matches as $m) {
        if ($rules['clear_yellows'] && !$cleared && $m['stage'] !== 'group') {
            $yellows = [];      // clear the yellow cards after the group stage
            $cleared = true;
        }
        // 1. Serve the bans of both teams (bans given in earlier matches only).
        foreach ($bans as &$b) {
            if ($b['served'] < $b['banned'] && in_array($b['team_id'], [(int) $m['home_team_id'], (int) $m['away_team_id']], true)) {
                $b['served']++;
            }
        }
        unset($b);
        // 2. New bans from the cards of this match.
        $list = $cards[(int) $m['match_id']] ?? [];
        $sentOff = array_column(array_filter($list, fn ($c) => $c['event_type'] === 'red'), 'team_player_id', 'team_player_id');
        foreach ($list as $c) {
            $tp = (int) $c['team_player_id'];
            $ban = ['team_player_id' => $tp, 'team_id' => (int) $c['team_id'], 'event_id' => (int) $c['event_id'],
                    'match_id' => (int) $m['match_id'], 'served' => 0];
            if ($c['event_type'] === 'red') {
                $bans[] = $ban + ['reason' => 'red_card', 'banned' => (int) $rules['red_ban']];
            } elseif (!isset($sentOff[$tp])) {
                $yellows[$tp] = ($yellows[$tp] ?? 0) + 1;
                if ($yellows[$tp] >= $limit) {
                    $bans[] = $ban + ['reason' => 'yellow_limit', 'banned' => 1];
                    $yellows[$tp] = 0;
                }
            }
        }
    }
    if ($before && $rules['clear_yellows'] && !$cleared && $before['stage'] !== 'group') {
        $yellows = [];          // the match is the first knockout match: yellow cards are already cleared
    }
    return ['bans' => $bans, 'yellows' => $yellows, 'limit' => $limit];
}

/** Replace the suspensions of a category with the ones worked out by discipline(). Call inside a transaction. */
function rebuild_suspensions(PDO $pdo, int $categoryId): array
{
    $pdo->prepare('DELETE s FROM suspensions s JOIN team_players tp ON tp.team_player_id = s.team_player_id
                     JOIN teams t ON t.team_id = tp.team_id WHERE t.category_id = ?')->execute([$categoryId]);
    $d = discipline($pdo, $categoryId);
    $ins = $pdo->prepare('INSERT INTO suspensions (team_player_id, event_id, reason, matches_banned, matches_served, status) VALUES (?, ?, ?, ?, ?, ?)');
    foreach ($d['bans'] as $b) {
        $ins->execute([$b['team_player_id'], $b['event_id'], $b['reason'], $b['banned'], $b['served'],
                       $b['served'] >= $b['banned'] ? 'served' : 'active']);
    }
    return $d;
}

/**
 * Players who may not play in this match because of a ban from an earlier match:
 * [team_player_id => 'Red card' / 'Yellow card limit'] (lk_6001: they cannot score or get a card).
 */
function suspended_for_match(PDO $pdo, array $m): array
{
    $d = discipline($pdo, (int) $m['category_id'], $m);
    $out = [];
    foreach ($d['bans'] as $b) {
        if ($b['served'] < $b['banned'] && in_array($b['team_id'], [(int) $m['home_team_id'], (int) $m['away_team_id']], true)) {
            $out[$b['team_player_id']] = $b['reason'] === 'red_card' ? 'Red card' : 'Yellow card limit';
        }
    }
    return $out;
}

/** Yellow cards of each player that have not led to a ban yet, before this match: [team_player_id => n]. */
function yellows_before(PDO $pdo, array $m): array
{
    return discipline($pdo, (int) $m['category_id'], $m)['yellows'];
}

/* ----------------------------------------------------------------------------
 *  [C] Saving and deleting a result (lk_6001 step 4)
 * ---------------------------------------------------------------------------- */

/**
 * Save the score and events of a match in one transaction, set it to completed and rebuild the
 * suspensions. $events: [['team_player_id' => .., 'event_type' => .., 'minute' => ..], ...]
 * Returns the bans that come from this match's cards.
 */
function save_result(PDO $pdo, array $m, array $score, array $events): array
{
    $pdo->beginTransaction();
    try {
        $catId = (int) $m['category_id'];
        $id = (int) $m['match_id'];
        // Suspensions point at events, so they are removed before the events are replaced.
        $pdo->prepare('DELETE s FROM suspensions s JOIN team_players tp ON tp.team_player_id = s.team_player_id
                         JOIN teams t ON t.team_id = tp.team_id WHERE t.category_id = ?')->execute([$catId]);
        $pdo->prepare('DELETE FROM match_events WHERE match_id = ?')->execute([$id]);
        $pdo->prepare('INSERT INTO match_results (match_id, home_score, away_score, home_score_et, away_score_et, home_pens, away_pens)
                       VALUES (?, ?, ?, ?, ?, ?, ?)
                       ON DUPLICATE KEY UPDATE home_score = VALUES(home_score), away_score = VALUES(away_score),
                           home_score_et = VALUES(home_score_et), away_score_et = VALUES(away_score_et),
                           home_pens = VALUES(home_pens), away_pens = VALUES(away_pens), recorded_at = NOW()')
            ->execute([$id, $score['home'], $score['away'], $score['home_et'], $score['away_et'], $score['home_pens'], $score['away_pens']]);
        $ins = $pdo->prepare('INSERT INTO match_events (match_id, team_player_id, event_type, minute) VALUES (?, ?, ?, ?)');
        foreach ($events as $e) {
            $ins->execute([$id, $e['team_player_id'], $e['event_type'], $e['minute']]);
        }
        $pdo->prepare("UPDATE matches SET status = 'completed' WHERE match_id = ?")->execute([$id]);
        $d = rebuild_suspensions($pdo, $catId);
        // Step 7: a group result changes the standings (lk_8001, worked out each time they are shown);
        // a knockout result moves the winner on to the next match (lk_7002, includes/knockout.php).
        advance_winner($pdo, $id);
        clear_shootouts($pdo, $m['group_id'] ? (int) $m['group_id'] : null);   // a tie-break shoot-out may no longer apply
        refresh_competition_status($pdo, (int) $m['competition_id']);           // ongoing, or completed after the last final
        $pdo->commit();
        return array_values(array_filter($d['bans'], fn ($b) => $b['match_id'] === $id));
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }
}

/** Remove the result of a match (entered by mistake): the match is scheduled again. */
function delete_result(PDO $pdo, array $m): void
{
    $pdo->beginTransaction();
    try {
        $catId = (int) $m['category_id'];
        $pdo->prepare('DELETE s FROM suspensions s JOIN team_players tp ON tp.team_player_id = s.team_player_id
                         JOIN teams t ON t.team_id = tp.team_id WHERE t.category_id = ?')->execute([$catId]);
        $pdo->prepare('DELETE FROM match_events WHERE match_id = ?')->execute([$m['match_id']]);
        $pdo->prepare('DELETE FROM match_results WHERE match_id = ?')->execute([$m['match_id']]);
        $pdo->prepare("UPDATE matches SET status = 'scheduled' WHERE match_id = ?")->execute([$m['match_id']]);
        undo_advance($pdo, $m);   // a knockout winner leaves the next match again (Module 7.0)
        clear_shootouts($pdo, $m['group_id'] ? (int) $m['group_id'] : null);
        rebuild_suspensions($pdo, $catId);
        refresh_competition_status($pdo, (int) $m['competition_id']);           // a completed competition becomes ongoing again
        $pdo->commit();
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }
}

/* ----------------------------------------------------------------------------
 *  [D] Display helpers
 * ---------------------------------------------------------------------------- */

/** "2 – 1", "2 – 2 (aet)", "1 – 1 (4–3 pens)", or "" when there is no result. */
function score_text(array $m): string
{
    if ($m['home_score'] === null) {
        return '';
    }
    if ($m['home_score_et'] !== null) {
        $t = $m['home_score_et'] . ' – ' . $m['away_score_et'] . ' (aet';
        return $t . ($m['home_pens'] !== null ? ', ' . $m['home_pens'] . '–' . $m['away_pens'] . ' pens)' : ')');
    }
    $t = $m['home_score'] . ' – ' . $m['away_score'];
    return $t . ($m['home_pens'] !== null ? ' (' . $m['home_pens'] . '–' . $m['away_pens'] . ' pens)' : '');
}

/** Name of the winner of a knockout match, or null for a draw. */
function match_winner(array $m): ?string
{
    if ($m['home_score'] === null) {
        return null;
    }
    foreach ([['home_pens', 'away_pens'], ['home_score_et', 'away_score_et'], ['home_score', 'away_score']] as [$h, $a]) {
        if ($m[$h] !== null && $m[$h] != $m[$a]) {
            return $m[$h] > $m[$a] ? $m['home_name'] : $m['away_name'];
        }
    }
    return null;
}
