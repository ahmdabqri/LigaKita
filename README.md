# LigaKita

A web-based football tournament management system for district and club tournaments.
Diploma project (DITU 3964), UTeM, Semester 1 Session 2026/2027.

Built with plain PHP 8 (PDO), MySQL/MariaDB and Bootstrap 5. Bootstrap and Bootstrap Icons
are included in `assets/vendor/`, so the system runs without an internet connection.

## Modules finished

| Module | Programs | Status |
|---|---|---|
| 1.0 User Management | lk_1001 Login / logout, lk_1002 Team manager accounts, change password | Done |
| 2.0 Competition, Category and Group Management | lk_2001 Competitions, lk_2002 Categories, lk_2003 Competition rules, lk_2004 Groups | Done |
| 3.0 Venue and Match Slot Management | lk_3001 Venues and match slots | Done |
| 4.0 Team and Player Registration | lk_4001 Register team, lk_4002 Register player and check eligibility, lk_4003 Approve registration, lk_4004 Squad status | Done |
| 5.0 Fixture and Bracket Generation | lk_5001 Generate fixtures and bracket, lk_5002 Reschedule postponed match | Done |
| 6.0 Match Result and Event Recording | lk_6001 Record match result (score, extra time, penalties, goals, cards, suspensions) | Done |
| 7.0 Knockout Progression | lk_7001 Determine qualifiers and knockout draw, lk_7002 Advance match winner | Done |
| 8.0 Standings, Brackets and Public Portal | lk_8001 Calculate group standings, lk_8002 Public portal, lk_8003 Team fixtures and results | Done |
| 9.0 Reports and Dashboard | lk_9001 Administrator dashboard, lk_9002 Generate and print reports | Done |

## Running it on your computer (XAMPP or Laragon)

1. Install [XAMPP](https://www.apachefriends.org/) (PHP 8.1 or newer) or [Laragon](https://laragon.org/).
   Start **Apache** and **MySQL**.
2. Put the project in the web folder so the path is:
   - XAMPP: `C:\xampp\htdocs\ligakita`
   - Laragon: `C:\laragon\www\ligakita`

   With Git: open a terminal in `htdocs` (or `www`) and run
   `git clone https://github.com/ahmdabqri/LigaKita.git ligakita`
3. Open phpMyAdmin (http://localhost/phpmyadmin), go to **Import** and import
   `database/ligakita.sql`. It creates the `ligakita` database with all 15 tables and the admin account.
4. Optional: import `database/sample_data.sql` too (always after `ligakita.sql`). It adds fictional sample data:
   - 3 competitions and 5 categories. Pontian District Youth Cup 2026 is the main demo.
     Piala Belia Benut 2027 is still open for team registration.
   - Rules for U15, 12 team managers and 12 approved U15 teams with squads.
     The U15 teams are already drawn into Groups A, B and C, so fixtures can be generated straight away.
   - 3 venues and 28 match slots: 18 on three Saturdays for the group stage,
     plus 10 for reschedules (30/12/2026) and the knockout days (02/01, 06/01 and 09/01/2027).
   - Four U17 registrations (three waiting for approval, one draft) to try the approval screen.
5. Optional: import `database/sample_completed.sql` and/or `database/sample_completed_league.sql` after
   `sample_data.sql`. They add two competitions already played from start to finish, to compare with when
   you test another one: Pontian District Youth Cup 2025 (group stage + knockout) and Kukup Community
   League 2025 (league). What to look at in each module is listed in `database/SAMPLE_COMPLETED.md`.
6. Open http://localhost/ligakita/

### Logins

| Role | Username | Password |
|---|---|---|
| Administrator | `admin` | `admin123` |
| Team manager (sample data only) | `benutfc_mgr` (and the other `..._mgr` accounts) | `manager123` |

These are demo passwords for local testing only. Change the admin password after the first login
(top right menu, **Change password**).

### Database settings

The defaults in `includes/config.php` match XAMPP and Laragon (host `127.0.0.1`, user `root`, no password).
If your MySQL is different, copy the array from `includes/config.php` into a new file
`includes/config.local.php` and change the values there. That file is ignored by Git.

## Folder layout

```
ligakita/
├── index.php              lk_8002 Public home page (all tournaments)
├── tournament.php         lk_8002 Tournament page: overview, fixtures, standings, bracket, top scorers
├── login.php, logout.php  lk_1001
├── change_password.php
├── admin/                 Administrator pages
│   ├── index.php          lk_9001 Dashboard
│   ├── accounts.php       lk_1002 Team manager accounts
│   ├── competitions.php   Competition list
│   ├── competition_form.php  lk_2001 Create / edit competition
│   ├── categories.php     lk_2002 Categories and age limits
│   ├── rules.php          lk_2003 Competition rules
│   ├── groups.php         lk_2004 Groups and group draw
│   ├── venues.php         lk_3001 Venues and match slots
│   ├── registrations.php  lk_4003 Approve team registrations
│   ├── fixtures.php       lk_5001 Generate fixtures and bracket
│   ├── reschedule.php     lk_5002 Reschedule postponed match
│   ├── results.php        lk_6001 Match results list
│   ├── record_result.php  lk_6001 Record match result
│   ├── knockout.php       lk_7001 Knockout draw, lk_7002 bracket
│   ├── standings.php      lk_8001 Group standings and top scorers
│   ├── reports.php        lk_9002 Reports (generate, print)
│   └── report_pdf.php     lk_9002 Export PDF
├── manager/               Team manager pages
│   ├── index.php          Dashboard (my teams and next step)
│   ├── team.php           lk_4001 Register team
│   ├── players.php        lk_4002 Register players and submit for approval
│   ├── squad.php          lk_4004 Squad status
│   ├── fixtures.php       lk_8003 Team fixtures and results
│   ├── standings.php      lk_8001 Standings (manager view)
│   └── bracket.php        Knockout bracket (manager view)
├── uploads/               Team logos and player photos (not stored in Git)
├── includes/              Config, database connection, login checks, shared layout
│   ├── teams.php          Shared functions of Module 4.0 (eligibility checks, squad status)
│   ├── fixtures.php       Shared functions of Module 5.0 (round robin, slot placing, bracket)
│   ├── results.php        Shared functions of Module 6.0 (saving results, suspensions)
│   ├── knockout.php       Shared functions of Module 7.0 (draw, moving winners on)
│   ├── standings.php      Group tables with tie-breaks (lk_8001, also used by the draw)
│   ├── portal.php         Shared functions of Module 8.0 (match lists, top scorers, tables, bracket)
│   ├── reports.php        Shared functions of Module 9.0 (dashboard figures, the seven reports)
│   ├── report_pdf.php     Writes a report to a PDF file (Module 9.0)
│   ├── lib/fpdf/          FPDF library for PDF files (free, www.fpdf.org)
│   └── public_header.php, public_footer.php  Layout of the public pages
├── assets/                CSS, JavaScript and vendor libraries (Bootstrap, Chart.js)
└── database/              ligakita.sql (structure), sample_data.sql, demo_dates.sql, sample_completed*.sql (optional)
```

## Finding the code of each part

Every file starts with a header that names its module, program (lk_MNNN), DFD process, screen in
Chapter 4 and user. Below the header is a list of the sections in the file. Each section is marked in the code
with its letter, for example `[B]` or `[B2]`.
To find the code of a program, search the whole project for its code, for example `lk_5001`
(VS Code: Ctrl+Shift+F).

| Module | Program | File | Menu item |
|---|---|---|---|
| 1.0 | lk_1001 Login / logout | `login.php`, `logout.php`, `includes/auth.php` | Login page |
| 1.0 | lk_1002 Team manager accounts | `admin/accounts.php` | Team Manager Accounts |
| 2.0 | lk_2001 Create competition | `admin/competition_form.php`, `admin/competitions.php` | Competitions |
| 2.0 | lk_2002 Categories | `admin/categories.php` | Categories |
| 2.0 | lk_2003 Competition rules | `admin/rules.php` | Competition Rules |
| 2.0 | lk_2004 Groups | `admin/groups.php` | Groups |
| 3.0 | lk_3001 Venues and match slots | `admin/venues.php` | Venues & Match Slots |
| 4.0 | lk_4001 Register team | `manager/team.php` | Team Registration (manager) |
| 4.0 | lk_4002 Register player | `manager/players.php`, `includes/teams.php` | Players (manager) |
| 4.0 | lk_4003 Approve registration | `admin/registrations.php`, `includes/teams.php` | Registrations |
| 4.0 | lk_4004 Squad status | `manager/squad.php`, `includes/teams.php` | Squad Status (manager) |
| 5.0 | lk_5001 Generate fixtures and bracket | `admin/fixtures.php`, `includes/fixtures.php` | Fixtures & Brackets |
| 5.0 | lk_5002 Reschedule postponed match | `admin/reschedule.php`, `includes/fixtures.php` | Fixtures & Brackets, then Postpone / Reschedule |
| 6.0 | lk_6001 Record match result | `admin/results.php`, `admin/record_result.php`, `includes/results.php` | Match Results |
| 7.0 | lk_7001 Determine qualifiers and knockout draw | `admin/knockout.php`, `includes/knockout.php`, `includes/standings.php` | Knockout Progression |
| 7.0 | lk_7002 Advance match winner | `includes/knockout.php` (called by `includes/results.php` when a knockout result is saved) | Knockout Progression (bracket) |
| 8.0 | lk_8001 Calculate group standings | `includes/standings.php`, `includes/portal.php`, `admin/standings.php`, `manager/standings.php` | Standings |
| 8.0 | lk_8002 Public portal | `index.php`, `tournament.php`, `includes/portal.php`, `includes/public_header.php` | Public site (no login) |
| 8.0 | lk_8003 Team fixtures and results | `manager/fixtures.php`, `includes/portal.php` | Fixtures & Results (manager) |
| 9.0 | lk_9001 Administrator dashboard | `admin/index.php`, `includes/reports.php`, `assets/js/charts.js` | Dashboard |
| 9.0 | lk_9002 Generate and print reports | `admin/reports.php`, `admin/report_pdf.php`, `includes/reports.php`, `includes/report_pdf.php` | Reports |

Shared parts: `includes/init.php` (loaded first by every page), `includes/helpers.php`,
`includes/header.php` and `includes/footer.php` (menu and layout), `assets/css/app.css` and `assets/js/app.js`.
The schema `database/ligakita.sql` notes which data store (D1 to D7) and module each table belongs to.

## How Module 5.0 works

1. Choose the competition and category in the top bar, then open **Fixtures & Brackets**.
2. Choose the stage (group stage or knockout), the first match date and the venues, then press **Generate Fixtures**.
   The system makes a round robin for each group (circle method). It then places each match in the first
   free slot where no team plays more than the "max matches per team per day" rule (Competition Rules) and
   a team's next match starts only after its previous match has ended plus the "min rest between matches"
   (also in Competition Rules, 0 to 240 minutes). With the per-day rule set to 2 or 3, several
   rounds can share one day, so a short tournament (for example 2 days) fits.
   For the knockout stage it builds the bracket. Each round starts after the previous round has ended,
   and the same per-day rule applies (group matches on that day count too).
   The bracket places are named "Winner Group A", "Runner-up Group B", "Best 3rd place #1"
   (or "Draw position 1, 2 ..." for the Knockout format). Group winners get any byes, and teams
   from the same group are kept apart in the first knockout round.
3. The result is a **draft** that is only kept in the session. Matches can be moved to another free slot,
   or home and away can be swapped, before pressing **Publish Fixtures**.
   Publishing saves the matches with status "scheduled". After that, the groups can no longer be changed.
4. In the published list, **Postpone / Reschedule** opens lk_5002. It shows the free slots on a new date and runs
   the clash check for each one, refuses past dates, saves the reason and tells the admin to inform both team managers (phone or WhatsApp).
   The new date also shows on the managers' Fixtures & Results page. (E-mail notification is not part of the system.)
5. The knockout matches keep these place names ("Winner Group A", "Winner of match N") until the group results
   are entered and Module 7.0 puts the qualified teams in.

Demo tip: for the knockout stage of the sample U15 category, choose **02/01/2027** as the first date.

## How Module 6.0 works

1. Open **Match Results**. It lists the published matches of the category with their score.
   **Record result** appears only for a match whose date has been reached and whose two teams are known.
   Knockout teams are filled in by Module 7.0.
2. Add each goal (team, player, goal or own goal, minute) and each card (yellow or red).
   Only approved players can be chosen. A player who is suspended for this match is shown but cannot be picked.
3. The score is not typed in. It is worked out from the goals as they are added (an own goal counts for the
   other team), so the score and the goal list always agree. In a knockout match that is level at full time,
   goals after full time (2 x the half length, e.g. minute 60 for U15) count as extra time, following the
   "drawn knockout match decided by" rule. If the match is still level, the penalty shoot-out score is typed in;
   it cannot be equal. A stoppage-time goal of the second half is entered as the last minute of normal time.
4. **Save Result** checks the goal and card rows,
   saves the result, sets the match to completed and updates the suspensions:
   - a red card bans the player for the number of matches in Competition Rules;
   - reaching the yellow card limit bans the player for 1 match, and the count starts again;
   - a banned player serves the ban in his team's next matches;
   - with "Clear yellow cards after the group stage", the counts start again in the knockout stage.
   The suspensions are worked out again from all the cards each time a result is saved, edited or deleted,
   so correcting an earlier result keeps them right. Squad Status (team manager) shows the same information.
5. A recorded result is **final**: it cannot be edited or deleted. **View** opens it read-only, so check the score sheet before pressing Save result.

The sample data has no results. To try it, publish the U15 group fixtures first. The matches on 12/12 and 19/12/2026 can then be recorded.

## How Module 7.0 works

1. Generate and publish the knockout bracket in **Fixtures & Brackets** (Module 5.0). Its places are
   named "Winner Group A", "Runner-up Group B", "Best 3rd place #1" ... (or "Draw position 1" ... for a
   knockout-only competition).
2. Open **Knockout Progression**.
   - Group stage + knockout: the page works out the group tables (points, then the tie-breaks in
     Competition Rules), shows the group winners and runners-up and ranks the third-placed teams
     (points, goal difference, goals scored). The best third-placed teams are put into the
     "Best 3rd place" places so that no team meets a team from its own group in its first knockout
     match. Until every group match has a result the table is marked **Provisional** and cannot be published.
   - If teams are still level after every tie-break and their order decides a knockout place, the page
     asks for the result of a **penalty shoot-out** between them (saved in `group_teams.shootout_goals`).
     The team that scores more takes the higher place. Changing a result of that group clears the shoot-out.
   - Knockout format: the approved teams are drawn into the places at random. **Regenerate** draws again.
     Teams in the top places get any byes and go straight to the next round.
3. **Confirm and Publish** saves the teams into the knockout matches, so they appear in Fixtures and
   Match Results. From then on the group results are locked. **Clear draw** undoes it, but only before
   any knockout match has a result.
4. When a knockout result is saved in Match Results, the winner (penalties, then extra time, then the
   score) is written into its place in the next match (lk_7002). After the last final of the competition,
   the competition is set to completed. Deleting or changing a result takes the winner out again, unless
   the next match has already been played (delete that result first).
5. The bracket at the bottom of the page shows every round, the scores (penalties in brackets), the
   winners in bold and the champion.

**Trying the whole competition today.** The sample competition runs until 09/01/2027, and a result can only
be recorded on or after its match day. To show every stage now, import the optional
`database/demo_dates.sql` after `sample_data.sql`. It moves the Pontian District Youth Cup 2026 back five
weeks (group days 07/11, 14/11, 21/11/2026; knockout days 28/11, 02/12, 05/12/2026). Use 28/11/2026 as the
first date of the knockout bracket.

## How Module 8.0 works

Nothing in this module is stored: the tables, top scorers and records are worked out from the results
each time a page opens.

- **Public site** (no login), `index.php`: upcoming matches and latest results of every tournament, and a
  card for each tournament. In the top bar, choosing a tournament fills the Category list with that
  tournament's categories only. Choosing a category opens `tournament.php` with five tabs:
  - **Overview**: the next match, latest results (penalty winners noted), top 5 scorers and recent updates
    (postponed matches and the latest results recorded).
  - **Fixtures & Results**: every match by day, filtered by All / Results / Upcoming, team and date.
    Pressing a played match shows its goals and cards.
  - **Standings** (lk_8001): group tables with the qualifying rows shaded, and the tie-break order.
  - **Knockout Bracket**: the bracket of Module 7.0.
  - **Top Scorers**: goals per player (own goals not counted); players level on goals share a rank.
  Public pages show player names only, never a date of birth, ID number or photo.
- **Administrator**: **Standings** shows the same tables and the top 10 scorers of the category in the top bar.
- **Team manager**: **Fixtures & Results** (lk_8003) shows the team's next match, every result with W / D / L,
  its group table and its totals. **Standings** and **Knockout Bracket** show the whole category.

To see every part filled in, import `database/demo_dates.sql` (see Module 7.0) and record some results.

## How Module 9.0 works

- **Dashboard** (lk_9001) shows the category chosen in the top bar: approved teams and players, matches
  played, goals, a bar graph of goals per match day (Chart.js), the items that need attention (pending
  registrations, postponed matches, played matches without a result, matches without a slot, suspended
  players), the next three matches and the latest results. The setup progress of each category is below.
- **Reports** (lk_9002): choose one of seven reports on the left. Its filters appear (category, and for
  most reports the stage and an "Up to" date); press **Generate** to see it.

  | Report | How often | Filters |
  |---|---|---|
  | Match results summary | After each match day | Stage, up to date |
  | Group standings | After each match day | Up to date (the tables as they stood that day) |
  | Discipline report | After each match day | Stage, up to date |
  | Top scorers | On request | Stage, up to date |
  | Team performance | On request | Stage, up to date |
  | Registration list | On request | Category only |
  | Final competition report | End of competition | Category only |

  **Print** opens the browser's print window with the report only (menu and filters are hidden).
  **Export PDF** downloads a PDF file made by the FPDF library. Both come from the same report data, so they
  always match the screen. A suspended player whose team is out of the competition is shown as
  "Ban not served: team is out" and is not counted on the dashboard.
- The registration list is for the committee only: it shows players' dates of birth but never ID numbers.
- Chart.js (`assets/vendor/chartjs`) and FPDF (`includes/lib/fpdf`) are stored in the project, so no
  internet connection is needed.

## Security notes

- Passwords are stored with `password_hash()` (bcrypt), never as plain text.
- All database queries use PDO prepared statements.
- Every form has a CSRF token; all output is escaped with `htmlspecialchars()`.
- Pages check the user's role (admin or team manager) before showing anything.
- New team manager accounts get a temporary password and must change it at first login.
- Uploads must be real JPG or PNG images up to 2 MB and get random file names; `uploads/.htaccess`
  stops scripts from running in that folder.
- The sample players are fictional. Their MyKad numbers use place-of-birth code 00, which is never issued.
