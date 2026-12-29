# Completed sample competition: Pontian District Youth Cup 2025

`sample_completed.sql` adds a competition that has been played from start to finish, so every module
has data to look at. Use it as a reference when you test another competition: run your own
competition through the same steps and compare what each page shows.

All the rows were made by the system itself (Generate Fixtures, Record Match Result, Knockout
Progression) and then exported. All names are fictional, and the MyKad numbers use place code 00.

## How to import

1. Import `ligakita.sql`, then `sample_data.sql` (as usual).
2. Import `sample_completed.sql`. It can go before or after `demo_dates.sql`.
3. Log in as `admin` / `admin123`. In the top bar, choose **Pontian District Youth Cup 2025** and **U15**.

Its ids start at 5001, so it does not clash with anything you enter while testing. The team managers are
the same accounts as in `sample_data.sql` (password `manager123`). For example, `benutfc_mgr` now has a
2025 team too: choose **Benut FC (U15, 2025)** in the top bar.

## What to look at in each module

| Module | Page | What you should see |
|---|---|---|
| 2.0 | Competitions | Pontian District Youth Cup 2025, group stage + knockout, 08/11/2025 to 13/12/2025, **Completed** |
| 2.0 | Categories | U15: born on or after 01/01/2010, squad 11 to 20, 2 x 30 minutes |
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
