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

/** Start and end of a slot in minutes counted from 1970, so that slots on different dates can be compared. */
function slot_time(array $slot): array
{
    $day = intdiv((int) strtotime($slot['slot_date'] . ' 00:00:00 UTC'), 60);
    [$start, $end] = slot_minutes($slot);
    return [$day + $start, $day + $end];
}

/** "Sat 02/01/2027, 9:30 am": when a slot ends. */
function slot_end_text(array $slot): string
{
    return format_day($slot['slot_date']) . ', ' . date('g:i a', strtotime($slot['kickoff']) + 60 * (int) $slot['length_min']);
}

/**
 * Published group matches of a category, used when the knockout is placed after them:
 *   per_day  : [date => the most group matches that any one team plays on that date]
 *   last_end : when the last group match ends (slot_time minutes), 0 when there is none
 */
function group_stage_load(PDO $pdo, int $categoryId): array
{
    $s = $pdo->prepare("SELECT m.home_team_id, m.away_team_id, s.slot_date, s.kickoff, s.length_min
                          FROM matches m JOIN match_slots s ON s.slot_id = m.slot_id
                         WHERE m.category_id = ? AND m.stage = 'group'");
    $s->execute([$categoryId]);
    $count = [];
    $perDay = [];
    $lastEnd = 0;
    foreach ($s->fetchAll() as $m) {
        foreach ([$m['home_team_id'], $m['away_team_id']] as $team) {
            if ($team) {
                $count[$m['slot_date']][$team] = ($count[$m['slot_date']][$team] ?? 0) + 1;
                $perDay[$m['slot_date']] = max($perDay[$m['slot_date']] ?? 0, $count[$m['slot_date']][$team]);
            }
        }
        $lastEnd = max($lastEnd, slot_time($m)[1]);
    }
    return ['per_day' => $perDay, 'last_end' => $lastEnd];
}

/**
 * Keeps track of when each team already plays, so the generator and the
 * reschedule page can apply the clash rules:
 *   - a team may play at most max_per_day matches on one date
 *   - a team can never have two matches at overlapping times
 *   - between two matches of a team there must be at least min_rest minutes
 */
final class TeamCalendar
{
    /** [team_id][date] => list of [start, end] in minutes */
    private array $busy = [];

    /** [team_id] => when the team's latest match ends (slot_time minutes) */
    private array $lastEnd = [];

    public function __construct(private int $maxPerDay, private int $minRest = 0)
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
                $this->lastEnd[$t] = max($this->lastEnd[$t] ?? 0, slot_time($slot)[1]);
            }
        }
    }

    /** The earliest time (slot_time minutes) the team's next match may start: after its latest match ends. */
    public function freeFrom(?int $teamId): int
    {
        return $teamId && isset($this->lastEnd[$teamId]) ? $this->lastEnd[$teamId] + $this->minRest : 0;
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
            if ($start < $e + $this->minRest && $end + $this->minRest > $s) {
                return 'needs ' . $this->minRest . ' minutes of rest between matches (other match at '
                     . sprintf('%d:%02d %s', ($s / 60 % 12) ?: 12, $s % 60, $s >= 720 ? 'pm' : 'am') . ')';
            }
        }
        return null;
    }
}

/**
 * Put each match into a free slot, round by round.
 * $rounds   : [[match, match, ...], ...]  each match has 'home' and 'away' (team ids, or null in the knockout)
 * $days     : result of free_slots()
 * $knockout : true for knockout rounds
 * Rules for every match:
 *   - the slot is not used yet and neither team clashes (TeamCalendar: max matches per day, same time)
 *   - GROUP STAGE: a team's next match starts after its previous match has ended, so several
 *     rounds can share one match day when the "max matches per team per day" rule is 2 or 3
 *   - KNOCKOUT: a round starts after the previous round (or the group stage: $notBefore) has ended,
 *     and a team going through the bracket plays at most $maxPerDay matches on one day
 *     ($groupLoad = most group matches that one team already plays on each date)
 *   - $rest minutes of rest are kept after a team's match (min_rest rule)
 * Each match gets 'slot' (the slot array) or null when no slot could be found.
 */
function place_rounds(array $rounds, array $days, TeamCalendar $cal, bool $knockout, int $maxPerDay = 1, int $notBefore = 0, array $groupLoad = [], int $rest = 0): array
{
    $dates = array_keys($days);
    $used = [];        // slot_id => true
    $p = 0;            // index of the first match day this round may use
    $roundsOn = [];    // knockout: date => number of knockout rounds already on that date
    foreach ($rounds as $r => $matches) {
        $firstUsed = null;
        $roundEnd = $notBefore;
        $roundDays = [];
        foreach ($matches as $k => $m) {
            $rounds[$r][$k]['slot'] = null;
            // Try the match days in order, starting at this round's first day.
            for ($d = $p; $d < count($dates) && !$rounds[$r][$k]['slot']; $d++) {
                $date = $dates[$d];
                if ($knockout && ($roundsOn[$date] ?? 0) + ($groupLoad[$date] ?? 0) >= $maxPerDay) {
                    continue; // one more round on this day would be too many matches for a team
                }
                foreach ($days[$date] as $slot) {
                    [$start, $end] = slot_time($slot);
                    if (isset($used[$slot['slot_id']]) || $start < $notBefore
                        || $start < $cal->freeFrom($m['home']) || $start < $cal->freeFrom($m['away'])
                        || $cal->problem($m['home'], $slot) || $cal->problem($m['away'], $slot)) {
                        continue; // slot taken, too early, or one of the teams would clash
                    }
                    $used[$slot['slot_id']] = true;
                    $cal->add([$m['home'], $m['away']], $slot);
                    $rounds[$r][$k]['slot'] = $slot;
                    $firstUsed ??= $d;
                    $roundEnd = max($roundEnd, $end);
                    $roundDays[$date] = true;
                    break;
                }
            }
        }
        if ($firstUsed !== null) {
            $p = $firstUsed;
            if ($knockout) {
                // The next knockout round may only start when this whole round has finished (plus rest).
                $notBefore = $roundEnd + $rest;
                foreach (array_keys($roundDays) as $date) {
                    $roundsOn[$date] = ($roundsOn[$date] ?? 0) + 1;
                }
            }
        }
    }
    return $rounds;
}

/**
 * Knockout rules when match $k is moved to $slot (edit page and lk_5002 reschedule).
 * $matches : [key => ['next' => key or null, 'slot' => slot or null], ...] for the whole bracket
 * $load    : result of group_stage_load()
 * Returns why the slot cannot be used, or null:
 *   - it must start after the matches that feed it (and the group stage) have ended
 *   - it must end before the match its winner goes to starts
 *   - a team on this path of the bracket may not play more than $maxPerDay matches that day
 *   - $rest minutes of rest are kept between the rounds (min_rest rule)
 */
function ko_slot_problem(array $matches, int $k, array $slot, int $maxPerDay, array $load, int $rest = 0): ?string
{
    [$start, $end] = slot_time($slot);
    $date = $slot['slot_date'];
    $restText = $rest ? ' and the ' . $rest . ' minutes of rest' : '';
    if ($load['last_end'] && $start < $load['last_end'] + $rest) {
        return 'it must start after the last group match has ended' . $restText;
    }
    foreach ($matches as $m) {
        if ($m['next'] === $k && $m['slot'] && slot_time($m['slot'])[1] + $rest > $start) {
            return 'it must start after the earlier round has ended (' . slot_end_text($m['slot']) . ')' . $restText;
        }
    }
    $next = $matches[$k]['next'];
    if ($next !== null && $matches[$next]['slot'] && slot_time($matches[$next]['slot'])[0] < $end + $rest) {
        return 'it must end before the next round starts (' . format_day($matches[$next]['slot']['slot_date']) . ', '
             . format_kickoff($matches[$next]['slot']['kickoff']) . ')' . $restText;
    }
    // Matches on this date along the path: earlier rounds that feed this match, then later rounds.
    $earlier = function (int $key) use (&$earlier, $matches, $date): int {
        $most = 0;
        foreach ($matches as $j => $m) {
            if ($m['next'] === $key) {
                $most = max($most, ($m['slot'] && $m['slot']['slot_date'] === $date ? 1 : 0) + $earlier($j));
            }
        }
        return $most;
    };
    $later = 0;
    for ($n = $next; $n !== null; $n = $matches[$n]['next']) {
        $later += $matches[$n]['slot'] && $matches[$n]['slot']['slot_date'] === $date ? 1 : 0;
    }
    $onDay = 1 + $earlier($k) + $later + ($load['per_day'][$date] ?? 0);
    if ($onDay > $maxPerDay) {
        return 'a team would play ' . $onDay . ' matches on ' . format_date($date) . ' (the limit is ' . $maxPerDay . ')';
    }
    return null;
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
    $cal = new TeamCalendar((int) $rules['max_per_day'], (int) ($rules['min_rest'] ?? 0));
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

/** Smallest bracket (2, 4, 8 or 16 places) that holds all the qualifiers. */
function bracket_size(int $qualifiers): int
{
    $size = 2;
    while ($size < $qualifiers) {
        $size *= 2;
    }
    return $size;
}

/**
 * Seed of every bracket position, e.g. size 8 -> [1, 8, 4, 5, 2, 7, 3, 6]:
 * position 0 holds seed 1, position 1 holds seed 8 ... so seeds 1 and 2 can only meet in the final.
 * Seeds higher than the number of qualifiers are empty places: the team next to them gets a bye.
 */
function bracket_order(int $size): array
{
    $order = [1];
    for ($n = 2; $n <= $size; $n *= 2) {
        $next = [];
        foreach ($order as $s) {
            $next[] = $s;
            $next[] = $n + 1 - $s;
        }
        $order = $next;
    }
    return $order;
}

/** 1st, 2nd, 3rd, 4th ... */
function ordinal(int $n): string
{
    return $n . ([1 => 'st', 2 => 'nd', 3 => 'rd'][$n] ?? 'th');
}

/** Every order of the values, e.g. [0, 1] -> [0, 1], [1, 0]. */
function permutations(array $items): Generator
{
    if (count($items) <= 1) {
        yield $items;
        return;
    }
    foreach ($items as $i => $first) {
        $rest = $items;
        unset($rest[$i]);
        foreach (permutations(array_values($rest)) as $perm) {
            yield [$first, ...$perm];
        }
    }
}

/**
 * Names of the bracket places before the teams are known: [position => label].
 * Empty places (byes) are left out.
 *  - Knockout format       : "Draw position 1", "Draw position 2" ... from the top of the bracket.
 *  - Group stage + knockout: "Winner Group A", "Runner-up Group B", "Best 3rd place #1" ...
 *    Group winners take the top seeds (so they get any byes). Runners-up (and 3rd places) are
 *    placed so that two teams from the same group meet as late as possible, never in their
 *    first knockout match when that can be avoided.
 * Module 7.0 (Knockout Progression) uses the same places to put the qualified teams in.
 */
function ko_position_labels(PDO $pdo, array $comp, array $cat, ?array $rules, int $qualifiers, int $size): array
{
    $order = bracket_order($size);
    $labels = [];
    if ($comp['format'] === 'knockout') {
        $n = 0;
        foreach ($order as $p => $seed) {
            if ($seed <= $qualifiers) {
                $labels[$p] = 'Draw position ' . ++$n;
            }
        }
        return $labels;
    }

    $groups = array_values(array_column(category_groups($pdo, (int) $cat['category_id']), 'name'));
    $g = count($groups);
    $q = (int) ($rules['qualify_per_group'] ?? 0);
    $b = (int) ($rules['best_thirds'] ?? 0);
    if ($g === 0 || $g * $q + $b !== $qualifiers) {
        // The groups or rules were changed after the bracket was made.
        foreach ($order as $p => $seed) {
            if ($seed <= $qualifiers) {
                $labels[$p] = 'Qualifier ' . $seed;
            }
        }
        return $labels;
    }

    $pos = array_flip($order);              // seed => position
    $rounds = (int) round(log($size, 2));
    // How early teams of the same group could meet: 1000 for the first round ... 1 for the final.
    $cost = function (array $groupOf) use ($pos, $rounds): int {
        $c = 0;
        $seeds = array_keys($groupOf);
        foreach ($seeds as $x => $s1) {
            foreach (array_slice($seeds, $x + 1) as $s2) {
                if ($groupOf[$s1] === $groupOf[$s2]) {
                    $meet = strlen(decbin($pos[$s1] ^ $pos[$s2])); // round in which the two places meet
                    $c += 10 ** ($rounds - $meet);
                }
            }
        }
        return $c;
    };
    // Seeds 1..g are the group winners (A, B, C ...). Each next place (runner-up, 3rd ...) takes
    // the next g seeds; try every order of the groups and keep the one with the lowest cost.
    $groupOf = [];                          // seed => group index
    for ($i = 0; $i < $g; $i++) {
        $groupOf[$i + 1] = $i;
    }
    for ($t = 2; $t <= $q; $t++) {
        $best = null;
        $bestCost = PHP_INT_MAX;
        foreach (permutations(range(0, $g - 1)) as $perm) {
            $try = $groupOf;
            foreach ($perm as $i => $grp) {
                $try[($t - 1) * $g + $i + 1] = $grp;
            }
            if (($c = $cost($try)) < $bestCost) {
                [$best, $bestCost] = [$try, $c];
            }
        }
        $groupOf = $best;
    }
    $place = fn (int $t) => $t === 1 ? 'Winner' : ($t === 2 ? 'Runner-up' : ordinal($t) . ' place');
    foreach ($groupOf as $seed => $grp) {
        $labels[$pos[$seed]] = $place(intdiv($seed - 1, $g) + 1) . ' Group ' . $groups[$grp];
    }
    for ($n = 1; $n <= $b; $n++) {
        $labels[$pos[$g * $q + $n]] = 'Best ' . ($q === 1 ? 'runner-up' : ordinal($q + 1) . ' place') . ' #' . $n;
    }
    ksort($labels);
    return $labels;
}

/**
 * 1. size = the smallest bracket that holds all qualifiers (2, 4, 8 or 16).
 * 2. The first round pairs the bracket places 0 v 1, 2 v 3 ... (see bracket_order()).
 *    A place without a team is a bye: the team next to it goes straight to round 2.
 * 3. Create the matches of every round up to the final, and link each match to the match its
 *    winner goes to (next = index of that match in the draft, next_side = home or away).
 * 4. Label the places ("Winner Group A", "Draw position 1" ...). The teams themselves are
 *    filled in by Module 7.0 after the group stage.
 * 5. Place the rounds into slots (place_rounds with $knockout = true).
 */
function draft_knockout(PDO $pdo, array $comp, array $cat, ?array $rules, array $venueIds, string $firstDate, int $qualifiers): array
{
    $size = bracket_size($qualifiers);
    $order = bracket_order($size);
    $labels = ko_position_labels($pdo, $comp, $cat, $rules, $qualifiers, $size);

    // Build every round as [position => match or null], from the first round to the final.
    $rounds = [];
    $prev = null;
    for ($inRound = $size / 2; $inRound >= 1; $inRound = intdiv($inRound, 2)) {
        $round = [];
        for ($i = 0; $i < $inRound; $i++) {
            if ($prev === null) {
                // First round: places 2i v 2i+1; no match when the second place is empty (a bye).
                $round[$i] = $order[2 * $i + 1] > $qualifiers
                    ? ['bye' => $labels[2 * $i]] // marker only, not a match
                    : ['stage' => ko_stage($inRound), 'group_id' => null, 'group_name' => null, 'home' => null, 'away' => null,
                       'home_label' => $labels[2 * $i], 'away_label' => $labels[2 * $i + 1]];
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
                // The team with the bye waits in the next round.
                $list[$index[$r + 1][intdiv($i, 2)]][$side . '_label'] = $m['bye'];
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

    // Place the rounds into slots, each round after the previous one has finished.
    $byRound = [];
    foreach ($list as $k => $m) {
        $byRound[$m['round'] - 1][$k] = $m;
    }
    $max = (int) ($rules['max_per_day'] ?? 1);
    $load = group_stage_load($pdo, (int) $cat['category_id']);
    $rest = (int) ($rules['min_rest'] ?? 0);
    $notBefore = $load['last_end'] ? $load['last_end'] + $rest : 0;
    $placed = place_rounds($byRound, free_slots($pdo, (int) $comp['competition_id'], $venueIds, $firstDate),
                           new TeamCalendar($max, $rest), true, $max, $notBefore, $load['per_day'], $rest);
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

/**
 * Name of one side of a published match: the team, "Winner of match N", the place it is waiting
 * for ("Winner Group A", from ko_published_labels()), or "To be decided".
 */
function side_name(array $m, string $side, array $all, array $labels = []): string
{
    if ($m[$side . '_name']) {
        return $m[$side . '_name'];
    }
    foreach ($all as $f) {
        if ((int) $f['next_match_id'] === (int) $m['match_id'] && $f['next_side'] === $side) {
            return 'Winner of match ' . $f['match_no'];
        }
    }
    return $labels[(int) $m['match_id']][$side] ?? ($m['stage'] === 'group' ? '–' : 'To be decided');
}

/**
 * Labels of the knockout places that are still waiting for a team, worked out again from the
 * published bracket: [match_id => ['home' => 'Winner Group A', 'away' => ...]].
 */
function ko_published_labels(PDO $pdo, array $comp, array $cat, ?array $rules, array $all): array
{
    $out = [];
    foreach (ko_places($pdo, $comp, $cat, $rules, $all) as $p) {
        $out[$p['match_id']][$p['side']] = $p['label'];
    }
    return $out;
}

/**
 * The bracket places that are filled by the knockout draw (Module 7.0, lk_7001): every side of a
 * knockout match that is not fed by an earlier match, i.e. the first-round places and the places
 * of teams with a bye. [['match_id' => 21, 'side' => 'home', 'label' => 'Winner Group A'], ...]
 * Walks the bracket from the final back to the first round, so each place gets its position.
 */
function ko_places(PDO $pdo, array $comp, array $cat, ?array $rules, array $all): array
{
    $sizes = ['final' => 2, 'sf' => 4, 'qf' => 8, 'r16' => 16];
    $feeders = [];   // [match_id][side] => match_id of the match whose winner comes in
    $final = null;
    $size = 0;
    foreach ($all as $m) {
        if ($m['stage'] === 'group') {
            continue;
        }
        $size = max($size, $sizes[$m['stage']]);
        if ($m['next_match_id']) {
            $feeders[(int) $m['next_match_id']][$m['next_side']] = (int) $m['match_id'];
        } elseif ($m['stage'] === 'final') {
            $final = (int) $m['match_id'];
        }
    }
    if (!$final) {
        return [];
    }
    $entries = [];   // places waiting for a team: [match_id, side, first position, width]
    $walk = function (int $id, int $lo, int $span) use (&$walk, &$entries, $feeders): void {
        foreach (['home' => 0, 'away' => 1] as $side => $half) {
            $sub = $lo + $half * intdiv($span, 2);
            if (isset($feeders[$id][$side])) {
                $walk($feeders[$id][$side], $sub, intdiv($span, 2));
            } else {
                $entries[] = [$id, $side, $sub, intdiv($span, 2)];
            }
        }
    };
    $walk($final, 0, $size);
    // A place wider than 1 is a bye: its top seed waits here and the other place is empty.
    $qualifiers = $size - array_sum(array_map(fn ($e) => $e[3] - 1, $entries));
    $order = bracket_order($size);
    $labels = ko_position_labels($pdo, $comp, $cat, $rules, $qualifiers, $size);
    $out = [];
    foreach ($entries as [$id, $side, $lo, $width]) {
        $part = array_slice($order, $lo, $width, true);
        $out[] = ['match_id' => $id, 'side' => $side, 'label' => $labels[array_search(min($part), $part, true)] ?? 'To be decided', 'bye' => $width > 1];
    }
    return $out;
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
