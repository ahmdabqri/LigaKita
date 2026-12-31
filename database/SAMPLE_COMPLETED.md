# Completed sample competitions

Two optional files add competitions that have been played from start to finish, so every module has
data to look at. Use them as a reference when you test another competition: run your own competition
through the same steps and compare what each page shows.

| File | Competition | Format |
|---|---|---|
| `sample_completed.sql` | Pontian District Youth Cup 2025, U15 | Group stage + knockout ([details](#pontian-district-youth-cup-2025-group-stage--knockout)) |
| `sample_completed_league.sql` | Kukup Community League 2025, OPEN | League ([details](#kukup-community-league-2025-league)) |
| `sample_postponed.sql` | Benut Weekend League 2027, OPEN (in progress) | League with a postponed match ([details](#benut-weekend-league-2027-league-in-progress-postponed-match)) |

All the rows were made by the system itself (Generate Fixtures, Record Match Result, Knockout
Progression) and then exported. All names are fictional, and the MyKad numbers use place code 00.

## How to import

1. Import `ligakita.sql`, then `sample_data.sql` (as usual).
2. Import `sample_completed.sql`, `sample_completed_league.sql` or both, in any order. They can go before
   or after `demo_dates.sql`.
3. Log in as `admin` / `admin123` and choose the competition and category in the top bar.

Their ids start at 5001 (cup) and 6001 (league), so they do not clash with anything you enter while
testing. The team managers are the same accounts as in `sample_data.sql` (password `manager123`). For
example, `benutfc_mgr` then also has **Benut FC (U15, 2025)** and **Benut FC (OPEN, 2025)** in the top bar.

## Pontian District Youth Cup 2025 (group stage + knockout)

### What to look at in each module

| Module | Page | What you should see |
|---|---|---|
| 2.0 | Competitions | Pontian District Youth Cup 2025, group stage + knockout, 08/11/2025 to 13/12/2025, **Completed** |
| 2.0 | Categories | U15: born on or after 01/01/2010, squad 11 to 20, 2 x 30 minutes, maximum 12 teams (12 / 12, full) |
| 2.0 | Competition Rules | Win 3 / draw 1 / loss 0; tie-breaks GD, GF, H2H, FP; top 2 of each group + 2 best 3rd places; extra time then penalties; ban after 2 yellows; red card = 1 match |
| 2.0 | Groups | A: Pontian United, Jeram Batu FC, Sanglang FC, Kukup FC. B: Benut FC, Rimba Terjun FC, Pekan Nanas FC, Penerok FC. C: Air Baloi FC, Serkat United, Rambah Rovers, Ayer Masin FC |
| 3.0 | Venues & Match Slots | 3 venues; group days 08/11, 15/11, 22/11 (6 slots each), a Wednesday 19/11 slot used for a rescheduled match, QF 29/11, SF 06/12, final 13/12 |
| 4.0 | Registrations | 12 approved teams with 14 players each. **Rejected** tab: Kukup FC B ("Only 9 players were registered; the minimum squad is 11"). Benut FC has one rejected player, No. 15, born 2009 (over age) |
| 5.0 | Fixtures & Brackets | 18 group matches and 7 knockout matches. Match 7 (Sanglang FC v Pontian United) was moved from 15/11 to Wednesday 19/11, 4:30 pm |
| 6.0 | Match Results | All 25 results: 57 goals (one own goal), 30 yellow cards, 1 red card. Examples below |
| 6.0 | Squad Status (manager) | Ayer Masin FC: the red card player served the 1-match ban |
| 7.0 | Knockout Progression | Qualified: winners and runners-up of A, B, C plus best 3rd places Serkat United and Rimba Terjun FC. Sanglang FC (3rd in A) misses out on goal difference |
| 8.0 | Standings / public site | Tables below; bracket from the quarter-finals to the final; top scorers |
| 9.0 | Dashboard / Reports | 12 teams, 168 players, 25 / 25 matches, 57 goals; every report can be generated, printed and exported |

### Results worth checking

| Match | Result | What it shows |
|---|---|---|
| 5, Group C | Air Baloi FC 1 – 1 Ayer Masin FC | Red card (Ayer Masin FC No. 5, minute 52), ban served in the next match |
| 12, Group C | Ayer Masin FC 1 – 0 Serkat United | The only goal is an own goal by a Serkat United defender |
| 20, Quarter-final | Pekan Nanas FC 1 – 1 Ayer Masin FC, 1 – 2 aet | Level at full time, won in extra time |
| 21, Quarter-final | Benut FC 1 – 1 Serkat United, 4 – 2 pens | Still level after extra time, decided on penalties |
| 24, Semi-final | Benut FC 2 – 2 Air Baloi FC, 5 – 4 pens | Penalties again |
| 25, Final | Jeram Batu FC 2 – 1 Benut FC | Saving this result marked the competition **Completed** |

### Final group tables

| Group A | P | W | D | L | Goals | Pts |
|---|---|---|---|---|---|---|
| 1 Jeram Batu FC | 3 | 2 | 1 | 0 | 9 – 1 | 7 |
| 2 Pontian United | 3 | 2 | 1 | 0 | 4 – 1 | 7 |
| 3 Sanglang FC | 3 | 1 | 0 | 2 | 3 – 6 | 3 |
| 4 Kukup FC | 3 | 0 | 0 | 3 | 0 – 8 | 0 |

| Group B | P | W | D | L | Goals | Pts |
|---|---|---|---|---|---|---|
| 1 Benut FC | 3 | 2 | 1 | 0 | 7 – 1 | 7 |
| 2 Pekan Nanas FC | 3 | 2 | 1 | 0 | 3 – 1 | 7 |
| 3 Rimba Terjun FC | 3 | 1 | 0 | 2 | 3 – 5 | 3 |
| 4 Penerok FC | 3 | 0 | 0 | 3 | 0 – 6 | 0 |

| Group C | P | W | D | L | Goals | Pts |
|---|---|---|---|---|---|---|
| 1 Air Baloi FC | 3 | 2 | 1 | 0 | 5 – 1 | 7 |
| 2 Ayer Masin FC | 3 | 1 | 2 | 0 | 2 – 1 | 5 |
| 3 Serkat United | 3 | 1 | 0 | 2 | 2 – 3 | 3 |
| 4 Rambah Rovers | 3 | 0 | 1 | 2 | 0 – 4 | 1 |

In groups A and B the top two are level on 7 points, so goal difference (the first tie-break) puts
Jeram Batu FC and Benut FC first. The three 3rd-placed teams all have 3 points; goal difference ranks
them Serkat United (-1), Rimba Terjun FC (-2), Sanglang FC (-3), so the first two go through.

### Honours (Final competition report)

| Award | Winner |
|---|---|
| Champion | Jeram Batu FC |
| Runner-up | Benut FC |
| Top scorer | Player name 1126 (Jeram Batu FC), 6 goals |
| Best attack | Jeram Batu FC, 14 goals |
| Best defence | Jeram Batu FC, 0.33 goals conceded per match |
| Fair play | Rimba Terjun FC, 1 card point |

Discipline report: 2 suspensions. Ayer Masin FC No. 5 (red card) served the ban. Pontian United No. 2
reached 2 yellow cards in the quarter-final the team lost, so it shows "Ban not served: team is out".

## Kukup Community League 2025 (league)

A league is one group holding every team, and every team plays every other team once. There is no
knockout stage, so Module 7.0 is not used, and the competition is completed when the last match is played.

### What to look at in each module

| Module | Page | What you should see |
|---|---|---|
| 2.0 | Competitions | Kukup Community League 2025, League, 06/09/2025 to 25/10/2025, **Completed** |
| 2.0 | Categories | OPEN: no age limit (born on or after 01/01/1950), squad 11 to 25, 2 x 40 minutes, maximum 8 teams (8 / 8, full) |
| 2.0 | Competition Rules | Win 3 / draw 1 / loss 0; tie-breaks goal difference, goals scored, head-to-head, fair play; ban after **3** yellow cards; red card = **2** matches |
| 2.0 | Groups (League Teams) | All 8 teams with their draw numbers: 1 Benut FC, 2 Pontian United, 3 Rambah Rovers, 4 Kukup FC, 5 Air Baloi FC, 6 Serkat United, 7 Pekan Nanas FC, 8 Sanglang FC. Locked, so it shows the final league table |
| 3.0 | Venues & Match Slots | 7 Saturdays from 06/09 to 18/10, Padang Sekolah Kukup and Padang Bandar Pontian, 4:30 pm and 6:00 pm, plus Wednesday 24/09, 6:00 pm |
| 4.0 | Registrations | 8 approved teams with 16 players each (128 players) |
| 5.0 | Fixtures & Brackets | 28 matches in 7 rounds, one round per Saturday. Match 9 (Benut FC v Serkat United) was moved from 20/09 to Wednesday 24/09 |
| 6.0 | Match Results | All 28 results: 71 goals (one own goal), 32 yellow cards, 1 red card, 2 suspensions |
| 8.0 | Standings / public site | League table below; the public page has no Knockout Bracket tab |
| 9.0 | Dashboard / Reports | 8 teams, 128 players, 28 / 28 matches, 71 goals; every report can be generated, printed and exported |

### Results worth checking

| Match | Result | What it shows |
|---|---|---|
| 9, round 3 (Wed 24/09) | Benut FC 2 – 2 Serkat United | Rescheduled match; red card for Serkat United No. 4 (minute 71), a 2-match ban served in rounds 4 and 5 |
| 3, 8 and 12 | Rambah Rovers matches | Rambah Rovers No. 5 gets a yellow card in each; the third gives a 1-match ban, served in match 15 |
| 22, round 6 | Kukup FC 1 – 3 Pontian United | One Pontian United goal is an own goal by Kukup FC No. 3 |
| 25 and 28, last day | Benut FC 3 – 1 Pontian United, Air Baloi FC 1 – 3 Serkat United | Both title rivals win; the title is decided by the second tie-break |

### Final league table

| Pos | Team | P | W | D | L | GF | GA | GD | Pts |
|---|---|---|---|---|---|---|---|---|---|
| 1 | Serkat United | 7 | 5 | 2 | 0 | 17 | 6 | +11 | 17 |
| 2 | Benut FC | 7 | 5 | 2 | 0 | 16 | 5 | +11 | 17 |
| 3 | Air Baloi FC | 7 | 5 | 0 | 2 | 10 | 5 | +5 | 15 |
| 4 | Pontian United | 7 | 3 | 1 | 3 | 10 | 9 | +1 | 10 |
| 5 | Rambah Rovers | 7 | 2 | 2 | 3 | 7 | 7 | 0 | 8 |
| 6 | Sanglang FC | 7 | 2 | 2 | 3 | 5 | 8 | -3 | 8 |
| 7 | Kukup FC | 7 | 1 | 0 | 6 | 4 | 19 | -15 | 3 |
| 8 | Pekan Nanas FC | 7 | 0 | 1 | 6 | 2 | 12 | -10 | 1 |

Serkat United and Benut FC are level on points (17) and on goal difference (+11), so the second
tie-break, goals scored, makes Serkat United champions (17 goals to 16). Rambah Rovers and Sanglang FC
are level on 8 points and are split by goal difference.

### Honours (Final competition report)

| Award | Winner |
|---|---|
| Champion | Serkat United (top of the league table) |
| Runner-up | Benut FC |
| Top scorer | Player name 2096 (Serkat United), 8 goals |
| Best attack | Serkat United, 17 goals |
| Best defence | Air Baloi FC and Benut FC, 0.71 goals conceded per match |
| Fair play | Sanglang FC, 2 card points |

## Benut Weekend League 2027 (league in progress, postponed match)

`sample_postponed.sql` adds a league that is still being played, to show the **Reschedule postponed
match** page (Module 5.0, lk_5002). Import it after `sample_completed_league.sql`, because it registers
that file's players again for this competition. Its ids start at 7001.

- 8 teams, 28 matches in 7 rounds on Saturdays (12/12/2026 to 23/01/2027) at 5:00 pm and 6:45 pm.
- Rounds 1 to 3 are played (results, goals, cards; one red-card ban is still to be served).
- **Match 12, Pontian United v Rambah Rovers** (round 3, Sat 26/12/2026) was called off for heavy rain.
  It is postponed with no new date, so its slot has been freed. The dashboard, the public Overview
  ("Recent updates") and the Results report all show it.
- Rounds 4 to 7 are scheduled.

**Demo:** top bar "Benut Weekend League 2027", OPEN, then Fixtures & Brackets, Match 12, **Reschedule**.

| New date tried | What the clash check says |
|---|---|
| Sat 02/01/2027 | Every slot is refused: both teams already play that day (max 1 match per team per day), and the 5:00 pm and 6:45 pm slots are used. |
| Wed 06/01/2027 | 6:45 pm at Padang Bandar Pontian or Padang Sekolah Kukup passes. Save New Date moves the match there. |
| Wed 13/01/2027 | 6:45 pm at Padang Bandar Pontian passes. |

The reschedule page does not accept a date in the past, so this demo works until the league ends on
30/01/2027. To run it again, import `sample_postponed.sql` again (it puts Match 12 back to postponed).
