<?php
/**
 * ============================================================================
 *  MODULE 5.0  Fixture and Bracket Generation : shared functions
 * ============================================================================
 *  Used by : admin/fixtures.php   (lk_5001 Generate fixtures and bracket)
 *            admin/reschedule.php (lk_5002 Reschedule postponed match)
 *  Tables  : matches (D5 Matches), match_slots + venues (D3 Venues and Slots),
 *            `groups`, group_teams, competition_rules (D2 Competitions)
 *
 *  The fixture generator never saves anything by itself. It returns a DRAFT
 *  (a plain PHP array kept in the session). The draft is only written to the
 *  matches table when the administrator presses Publish Fixtures.
 *
 *  Sections in this file (search for the letter, e.g. "[C]"):
 *   [A] Lookups: stage names, rules, groups, team names
 *   [B] lk_5001 steps 1-2 : round-robin pairings (circle method)
 *   [C] lk_5001 steps 3-4 : placing matches into free slots without clashes
 *   [D] lk_5001 : draft of the group stage
 *   [E] lk_5001 : draft of the knockout bracket (byes for the top seeds)
 *   [F] lk_5001 : PUBLISH FIXTURES (save the draft)
 *   [G] Display helpers for the fixtures list and the reschedule page
 * ============================================================================
 */

/* ----------------------------------------------------------------------------
 *  [A] Lookups: stage names, rules, groups, team names
 * ---------------------------------------------------------------------------- */
/** Stage codes used in matches.stage, with the names shown on screen. */
const STAGE_NAMES = ['group' => 'Group stage', 'r16' => 'Round of 16', 'qf' => 'Quarter-final', 'sf' => 'Semi-final', 'final' => 'Final'];

/** Knockout stage of a round from the number of matches in a full round (8 = round of 16, 4 = quarter-final ...). */
function ko_stage(int $matchesInRound): string
{
    return [8 => 'r16', 4 => 'qf', 2 => 'sf', 1 => 'final'][$matchesInRound];
}

/** Rules of a category, or null when lk_2003 has not been completed. */
function category_rules(PDO $pdo, int $categoryId): ?array
{
    $s = $pdo->prepare('SELECT * FROM competition_rules WHERE category_id = ?');
    $s->execute([$categoryId]);
    return $s->fetch() ?: null;
}

/** Groups of a category with their team ids: [group_id => ['name' => 'A', 'teams' => [team_id, ...]]]. */
function category_groups(PDO $pdo, int $categoryId): array
{
    $s = $pdo->prepare('SELECT g.group_id, g.group_name, gt.team_id FROM `groups` g
                          LEFT JOIN group_teams gt ON gt.group_id = g.group_id
                         WHERE g.category_id = ? ORDER BY g.group_name, gt.group_team_id');
    $s->execute([$categoryId]);
    $groups = [];
    foreach ($s->fetchAll() as $r) {
        $groups[$r['group_id']] ??= ['name' => $r['group_name'], 'teams' => []];
        if ($r['team_id']) {
            $groups[$r['group_id']]['teams'][] = (int) $r['team_id'];
        }
    }
    return $groups;
}

/** Team names of a category: [team_id => name]. */
function team_names(PDO $pdo, int $categoryId): array
{
    $s = $pdo->prepare('SELECT team_id, team_name FROM teams WHERE category_id = ?');
    $s->execute([$categoryId]);
    return array_column($s->fetchAll(), 'team_name', 'team_id');
}

/* ----------------------------------------------------------------------------
 *  [B] lk_5001 STEP 1-2 : Round-robin pairings by the circle method
 * ---------------------------------------------------------------------------- */

/**
 * Every team plays every other team once.
 * 1. If the number of teams is odd, add a "bye" (null). A team drawn against the bye rests that round.
 * 2. Keep the first team fixed and rotate the others one place each round.
 *    In each round pair the 1st with the last, the 2nd with the second last, and so on.
 * Returns rounds: [[ [home, away], [home, away] ], ...]
 */
function round_robin(array $teamIds): array
{
    if (count($teamIds) % 2 === 1) {
        $teamIds[] = null; // the bye
    }
    $n = count($teamIds);
    $rounds = [];
    for ($r = 0; $r < $n - 1; $r++) {
        $pairs = [];
        for ($i = 0; $i < $n / 2; $i++) {
            $home = $teamIds[$i];
            $away = $teamIds[$n - 1 - $i];
            if ($home === null || $away === null) {
                continue; // one team has a bye this round
            }
            // Swap the fixed team's pairing every other round so it does not always play at "home".
            $pairs[] = ($i === 0 && $r % 2 === 1) ? [$away, $home] : [$home, $away];
        }
        $rounds[] = $pairs;
        // Rotate: keep position 0, move the last team to position 1.
        $last = array_pop($teamIds);
        array_splice($teamIds, 1, 0, [$last]);
    }
    return $rounds;
}

/* ----------------------------------------------------------------------------
 *  [C] lk_5001 STEP 3-4 : Placing matches into free match slots without clashes
 * ---------------------------------------------------------------------------- */

/**
 * Free slots of a competition at the chosen venues from a date onwards, grouped by date:
 * [ 'Y-m-d' => [ slot, slot, ... ] ] ordered by date, kick-off and venue.
 * A slot is free when no published match uses it.
 */
function free_slots(PDO $pdo, int $competitionId, array $venueIds, string $fromDate): array
{
    if (!$venueIds) {
        return [];
    }
    $in = implode(',', array_fill(0, count($venueIds), '?'));
    $s = $pdo->prepare("SELECT s.slot_id, s.slot_date, s.kickoff, s.length_min, v.name AS venue
                          FROM match_slots s JOIN venues v ON v.venue_id = s.venue_id
                     LEFT JOIN matches m ON m.slot_id = s.slot_id
                         WHERE s.competition_id = ? AND s.slot_date >= ? AND s.venue_id IN ($in) AND m.match_id IS NULL
                      ORDER BY s.slot_date, s.kickoff, v.name");
    $s->execute([$competitionId, $fromDate, ...array_map('intval', $venueIds)]);
    $days = [];
    foreach ($s->fetchAll() as $slot) {
        $days[$slot['slot_date']][] = $slot;
    }
    return $days;
}

/** Start and end of a slot in minutes after midnight, used for the "same time" check. */
function slot_minutes(array $slot): array
{
    [$h, $m] = array_map('intval', explode(':', $slot['kickoff']));
    return [$h * 60 + $m, $h * 60 + $m + (int) $slot['length_min']];
}

/**
 * Keeps track of when each team already plays, so the generator and the
 * reschedule page can apply the clash rules:
 *   - a team may play at most max_per_day matches on one date
 *   - a team can never have two matches at overlapping times
 */
final class TeamCalendar
{
    /** [team_id][date] => list of [start, end] in minutes */
    private array $busy = [];

    public function __construct(private int $maxPerDay)
    {
    }

    /** Load the published matches of the category (other than $exceptMatch) into the calendar. */
    public function loadPublished(PDO $pdo, int $categoryId, int $exceptMatch = 0): void
    {
        $s = $pdo->prepare('SELECT m.home_team_id, m.away_team_id, s.slot_date, s.kickoff, s.length_min
                              FROM matches m JOIN match_slots s ON s.slot_id = m.slot_id
                             WHERE m.category_id = ? AND m.match_id <> ?');
        $s->execute([$categoryId, $exceptMatch]);
        foreach ($s->fetchAll() as $m) {
            $this->add([$m['home_team_id'], $m['away_team_id']], $m);
        }
    }

    /** Record that the teams play in this slot. */
    public function add(array $teamIds, array $slot): void
    {
        foreach ($teamIds as $t) {
            if ($t) {
                $this->busy[$t][$slot['slot_date']][] = slot_minutes($slot);
            }
        }
    }

    /** Number of matches of a team on a date. */
    public function count(int $teamId, string $date): int
    {
        return count($this->busy[$teamId][$date] ?? []);
    }

    /** Why the team cannot play in this slot, or null when it can. */
    public function problem(?int $teamId, array $slot): ?string
    {
        if (!$teamId) {
            return null; // knockout team not known yet
        }
        $today = $this->busy[$teamId][$slot['slot_date']] ?? [];
        if (count($today) >= $this->maxPerDay) {
            return 'already has ' . count($today) . ' match' . (count($today) > 1 ? 'es' : '') . ' on ' . format_date($slot['slot_date']);
        }
        [$start, $end] = slot_minutes($slot);
        foreach ($today as [$s, $e]) {
            if ($start < $e && $end > $s) {
                return 'already plays at that time';
            }
        }
        return null;
    }
}

/**
 * Put each match into a free slot.
 * $rounds  : [[match, match, ...], ...]  each match is an array with 'home' and 'away' (team ids or null)
 * $days    : result of free_slots()
 * $oneDayPerRound : true for knockout rounds (a round must finish before the next one starts)
 * Each match gets 'slot' (the slot array) or null when no slot could be found.
 */
function place_rounds(array $rounds, array $days, TeamCalendar $cal, bool $oneDayPerRound): array
{
    $dates = array_keys($days);
    $used = [];        // slot_id => true
    $p = 0;            // index of the first match day this round may use
    foreach ($rounds as $r => $matches) {
        $firstUsed = null;
        $lastUsed = null;
        foreach ($matches as $k => $m) {
            $rounds[$r][$k]['slot'] = null;
            // Try the match days in order, starting at this round's first day.
            for ($d = $p; $d < count($dates) && !$rounds[$r][$k]['slot']; $d++) {
                foreach ($days[$dates[$d]] as $slot) {
                    if (isset($used[$slot['slot_id']]) || $cal->problem($m['home'], $slot) || $cal->problem($m['away'], $slot)) {
                        continue; // slot taken, or one of the teams would clash
                    }
                    $used[$slot['slot_id']] = true;
                    $cal->add([$m['home'], $m['away']], $slot);
                    $rounds[$r][$k]['slot'] = $slot;
                    $firstUsed ??= $d;
                    $lastUsed = max($lastUsed ?? $d, $d);
                    break;
                }
            }
        }
        if ($firstUsed !== null) {
            // Group stage: the next round starts on the next match day.
            // Knockout: the next round starts after the LAST day of this round.
            $p = ($oneDayPerRound ? $lastUsed : $firstUsed) + 1;
        }
    }
    return $rounds;
}

/* ----------------------------------------------------------------------------
 *  [D] lk_5001 : Build the draft for the group stage
 * ---------------------------------------------------------------------------- */

function draft_group_stage(PDO $pdo, array $comp, array $cat, array $rules, array $venueIds, string $firstDate): array
{
    // Pair the teams of every group, then join round 1 of all groups, round 2 of all groups ...
    $rounds = [];
    foreach (category_groups($pdo, (int) $cat['category_id']) as $gid => $g) {
        foreach (round_robin($g['teams']) as $r => $pairs) {
            foreach ($pairs as [$home, $away]) {
                $rounds[$r][] = ['stage' => 'group', 'group_id' => $gid, 'group_name' => $g['name'], 'round' => $r + 1,
                                 'home' => $home, 'away' => $away, 'next' => null, 'next_side' => null];
            }
        }
    }
    $cal = new TeamCalendar((int) $rules['max_per_day']);
    $cal->loadPublished($pdo, (int) $cat['category_id']);
    $placed = place_rounds($rounds, free_slots($pdo, (int) $comp['competition_id'], $venueIds, $firstDate), $cal, false);
    return finish_draft(array_merge(...($placed ?: [[]])), 'group', $venueIds, $firstDate);
}

/* ----------------------------------------------------------------------------
 *  [E] lk_5001 : Build the draft for the knockout bracket
 * ---------------------------------------------------------------------------- */

/** Number of teams that go into the knockout stage. */
function knockout_qualifiers(PDO $pdo, array $comp, array $cat, ?array $rules): int
{
    if ($comp['format'] === 'knockout') {
        $s = $pdo->prepare("SELECT COUNT(*) FROM teams WHERE category_id = ? AND reg_status = 'approved'");
        $s->execute([$cat['category_id']]);
        return (int) $s->fetchColumn();
    }
    // Group stage + knockout: qualifiers from each group, plus the best third-placed teams.
    return count(category_groups($pdo, (int) $cat['category_id'])) * (int) ($rules['qualify_per_group'] ?? 0) + (int) ($rules['best_thirds'] ?? 0);
}

/**
 * 1. size = the smallest power of two that is not less than the number of qualifiers.
 * 2. The first round has size/2 positions paired by seed: 1 v size, 2 v size-1, ...
 *    A position whose lower seed does not exist is a bye: the top seed goes straight to round 2,
 *    so no first-round match is created for it.
 * 3. Create the matches of every round up to the final, and link each match to the match its
 *    winner goes to (next = index of that match in the draft, next_side = home or away).
 * The teams stay empty: they are filled in by Module 7.0 after the group stage.
 */
function draft_knockout(PDO $pdo, array $comp, array $cat, array $venueIds, string $firstDate, int $qualifiers): array
{
    $size = 2;
    while ($size < $qualifiers) {
        $size *= 2;
    }
    // Seed order of the bracket positions, e.g. size 8 -> 1,8,4,5,2,7,3,6 so that seeds 1 and 2 can only meet in the final.
    $order = [1];
    for ($n = 2; $n <= $size; $n *= 2) {
        $next = [];
        foreach ($order as $s) {
            $next[] = $s;
            $next[] = $n + 1 - $s;
        }
        $order = $next;
    }

    // Build every round as [position => match or null], from the first round to the final.
    $rounds = [];
    $prev = null;
    for ($inRound = $size / 2; $inRound >= 1; $inRound = intdiv($inRound, 2)) {
        $round = [];
        for ($i = 0; $i < $inRound; $i++) {
            if ($prev === null) {
                // First round: seeds order[2i] v order[2i+1]; no match when the lower seed is a bye.
                $hi = $order[2 * $i];
                $lo = $order[2 * $i + 1];
                $round[$i] = $lo > $qualifiers
                    ? ['bye' => $hi] // marker only, not a match
                    : ['stage' => ko_stage($inRound), 'group_id' => null, 'group_name' => null, 'home' => null, 'away' => null,
                       'home_label' => 'Seed ' . $hi, 'away_label' => 'Seed ' . $lo];
            } else {
                $round[$i] = ['stage' => ko_stage($inRound), 'group_id' => null, 'group_name' => null, 'home' => null, 'away' => null,
                              'home_label' => null, 'away_label' => null];
            }
        }
        $rounds[] = $round;
        $prev = $round;
    }

    // Turn the rounds into one list and link each match to its next match.
    $list = [];
    $index = [];   // [round][position] => index in $list
    foreach ($rounds as $r => $round) {
        foreach ($round as $i => $m) {
            if (isset($m['bye'])) {
                continue;
            }
            $m['round'] = $r + 1;
            $index[$r][$i] = count($list);
            $list[] = $m;
        }
    }
    foreach ($rounds as $r => $round) {
        foreach ($round as $i => $m) {
            $side = $i % 2 === 0 ? 'home' : 'away';
            if (isset($m['bye'])) {
                // The bye seed waits in the next round.
                $list[$index[$r + 1][intdiv($i, 2)]][$side . '_label'] = 'Seed ' . $m['bye'] . ' (bye)';
                continue;
            }
            if ($r < count($rounds) - 1) {
                $list[$index[$r][$i]]['next'] = $index[$r + 1][intdiv($i, 2)];
                $list[$index[$r][$i]]['next_side'] = $side;
            } else {
                $list[$index[$r][$i]]['next'] = null;
                $list[$index[$r][$i]]['next_side'] = null;
            }
        }
    }

    // Place the rounds into slots, one round after another.
    $byRound = [];
    foreach ($list as $k => $m) {
        $byRound[$m['round'] - 1][$k] = $m;
    }
    $cal = new TeamCalendar(1);
    $placed = place_rounds($byRound, free_slots($pdo, (int) $comp['competition_id'], $venueIds, $firstDate), $cal, true);
    foreach ($placed as $round) {
        foreach ($round as $k => $m) {
            $list[$k] = $m;
        }
    }
    return finish_draft($list, 'knockout', $venueIds, $firstDate, $qualifiers, $size);
}

/** Add match numbers and a summary to a draft. */
function finish_draft(array $matches, string $stage, array $venueIds, string $firstDate, int $qualifiers = 0, int $size = 0): array
{
    $dates = [];
    $unplaced = 0;
    foreach ($matches as $m) {
        if ($m['slot']) {
            $dates[$m['slot']['slot_date']] = true;
        } else {
            $unplaced++;
        }
    }
    if ($stage === 'group') {
        // Number group matches in the order they are played; matches without a slot go last.
        usort($matches, fn ($a, $b) => [$a['slot'] ? 0 : 1, $a['slot']['slot_date'] ?? '', $a['slot']['kickoff'] ?? '', $a['slot']['venue'] ?? '']
                                     <=> [$b['slot'] ? 0 : 1, $b['slot']['slot_date'] ?? '', $b['slot']['kickoff'] ?? '', $b['slot']['venue'] ?? '']);
    }
    ksort($dates);
    return ['stage' => $stage, 'venues' => $venueIds, 'first_date' => $firstDate, 'matches' => $matches,
            'dates' => array_keys($dates), 'unplaced' => $unplaced, 'qualifiers' => $qualifiers, 'size' => $size];
}

/* ----------------------------------------------------------------------------
 *  [F] lk_5001 : PUBLISH FIXTURES (save the draft into the matches table)
 * ---------------------------------------------------------------------------- */

/**
 * Saves the draft matches with status "scheduled". Runs in one transaction and checks again
 * that every slot is still free, so two administrators cannot book the same slot.
 * Returns the number of matches saved, or throws RuntimeException with the reason.
 */
function publish_draft(PDO $pdo, array $cat, array $draft): int
{
    $pdo->beginTransaction();
    try {
        $s = $pdo->prepare('SELECT COALESCE(MAX(match_no), 0) FROM matches WHERE category_id = ?');
        $s->execute([$cat['category_id']]);
        $no = (int) $s->fetchColumn();

        $taken = $pdo->prepare('SELECT COUNT(*) FROM matches WHERE slot_id = ?');
        $insert = $pdo->prepare("INSERT INTO matches (category_id, group_id, slot_id, home_team_id, away_team_id, next_match_id, next_side, stage, match_no, status)
                                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'scheduled')");
        // Knockout: insert from the final backwards so that next_match_id already exists.
        $order = array_keys($draft['matches']);
        if ($draft['stage'] === 'knockout') {
            $order = array_reverse($order);
        }
        $newId = [];
        foreach ($order as $k) {
            $m = $draft['matches'][$k];
            if ($m['slot']) {
                $taken->execute([$m['slot']['slot_id']]);
                if ($taken->fetchColumn() > 0) {
                    throw new RuntimeException('The slot ' . format_date($m['slot']['slot_date']) . ' ' . date('g:i a', strtotime($m['slot']['kickoff']))
                        . ' at ' . $m['slot']['venue'] . ' has just been used by another match. Press Regenerate.');
                }
            }
            $insert->execute([$cat['category_id'], $m['group_id'], $m['slot']['slot_id'] ?? null, $m['home'], $m['away'],
                              $m['next'] === null ? null : $newId[$m['next']], $m['next_side'], $m['stage'], $no + $k + 1]);
            $newId[$k] = (int) $pdo->lastInsertId();
        }
        $pdo->commit();
        return count($order);
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex instanceof RuntimeException ? $ex : new RuntimeException('The fixtures could not be saved: ' . $ex->getMessage());
    }
}

/* ----------------------------------------------------------------------------
 *  [G] Display helpers: shown on the fixtures list and the reschedule page
 * ---------------------------------------------------------------------------- */

/** Published matches of a category with slot, venue and team names, in playing order. */
function category_matches(PDO $pdo, int $categoryId): array
{
    $s = $pdo->prepare("SELECT m.*, s.slot_date, s.kickoff, s.length_min, v.name AS venue, g.group_name,
                               h.team_name AS home_name, a.team_name AS away_name
                          FROM matches m
                     LEFT JOIN match_slots s ON s.slot_id = m.slot_id
                     LEFT JOIN venues v ON v.venue_id = s.venue_id
                     LEFT JOIN `groups` g ON g.group_id = m.group_id
                     LEFT JOIN teams h ON h.team_id = m.home_team_id
                     LEFT JOIN teams a ON a.team_id = m.away_team_id
                         WHERE m.category_id = ?
                      ORDER BY FIELD(m.stage, 'group', 'r16', 'qf', 'sf', 'final'), s.slot_date IS NULL, s.slot_date, s.kickoff, m.match_no");
    $s->execute([$categoryId]);
    return $s->fetchAll();
}

/** Name of one side of a published match: the team, "Winner of match N", or "To be decided". */
function side_name(array $m, string $side, array $all): string
{
    if ($m[$side . '_name']) {
        return $m[$side . '_name'];
    }
    foreach ($all as $f) {
        if ((int) $f['next_match_id'] === (int) $m['match_id'] && $f['next_side'] === $side) {
            return 'Winner of match ' . $f['match_no'];
        }
    }
    return $m['stage'] === 'group' ? '–' : 'To be decided';
}

/** "Sat 19/12/2026" */
function format_day(?string $ymd): string
{
    return $ymd ? date('D d/m/Y', strtotime($ymd)) : 'Date to be decided';
}

/** "8:00 am" */
function format_kickoff(?string $time): string
{
    return $time ? date('g:i a', strtotime($time)) : '–';
}
