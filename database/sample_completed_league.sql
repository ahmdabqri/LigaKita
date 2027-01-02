-- ============================================================================
--  LigaKita sample data: a COMPLETED LEAGUE (optional)
-- ============================================================================
--  Kukup Community League 2025, OPEN category, league format (round robin,
--  every team plays every other team once), fully played. Every module has
--  data: competition, category, rules (2.0), match slots (3.0), 8 approved
--  teams with 16 players each (4.0), 28 fixtures in 7 rounds with one
--  rescheduled match (5.0), all results with goals, an own goal, cards, a
--  red card (2-match ban) and a 3-yellow-card ban (6.0), the league table
--  with tie-breaks (8.0), and the competition marked completed. The dashboard
--  and reports (9.0) are worked out from these rows. A league has no
--  knockout stage, so Module 7.0 is not used.
--
--  The rows were made by running the league through the LigaKita pages
--  themselves (Groups with one group, Generate Fixtures, Record Match Result),
--  then exported. All names are fictional; MyKad numbers use place code 00.
--
--  HOW TO IMPORT: after database/ligakita.sql and database/sample_data.sql.
--  It can be imported with or without sample_completed.sql and
--  demo_dates.sql, in any order. Its ids start at 6001.
--  In the administrator top bar choose "Kukup Community League 2025" and
--  category OPEN. What to look at: database/SAMPLE_COMPLETED.md
-- ============================================================================
USE ligakita;
SET FOREIGN_KEY_CHECKS = 0;


-- competitions
INSERT INTO `competitions` (`competition_id`, `created_by`, `name`, `season`, `organiser`, `format`, `start_date`, `end_date`, `description`, `status`) VALUES (6001,1,'Kukup Community League 2025',2025,'Kukup Community Committee','league','2025-09-06','2025-10-25','Completed sample league: every module filled in, for reference.','completed');

-- categories
INSERT INTO `categories` (`category_id`, `competition_id`, `name`, `born_on_or_after`, `min_squad`, `max_squad`, `half_minutes`, `reg_closes`, `max_teams`) VALUES (6001,6001,'OPEN','1950-01-01',11,25,40,'2025-08-30',8);

-- competition_rules
INSERT INTO `competition_rules` (`rule_id`, `category_id`, `pts_win`, `pts_draw`, `pts_loss`, `tiebreak_order`, `qualify_per_group`, `best_thirds`, `ko_draw_rule`, `yellow_limit`, `red_ban`, `clear_yellows`, `max_per_day`, `min_rest`) VALUES (6001,6001,3,1,0,'GD,GF,H2H,FP',0,0,'et_pens',3,2,0,1,0);

-- match_slots
INSERT INTO `match_slots` (`slot_id`, `competition_id`, `venue_id`, `slot_date`, `kickoff`, `length_min`) VALUES (6001,6001,3,'2025-09-06','16:30:00',90);
INSERT INTO `match_slots` (`slot_id`, `competition_id`, `venue_id`, `slot_date`, `kickoff`, `length_min`) VALUES (6002,6001,3,'2025-09-06','18:00:00',90);
INSERT INTO `match_slots` (`slot_id`, `competition_id`, `venue_id`, `slot_date`, `kickoff`, `length_min`) VALUES (6003,6001,1,'2025-09-06','16:30:00',90);
INSERT INTO `match_slots` (`slot_id`, `competition_id`, `venue_id`, `slot_date`, `kickoff`, `length_min`) VALUES (6004,6001,1,'2025-09-06','18:00:00',90);
INSERT INTO `match_slots` (`slot_id`, `competition_id`, `venue_id`, `slot_date`, `kickoff`, `length_min`) VALUES (6005,6001,3,'2025-09-13','16:30:00',90);
INSERT INTO `match_slots` (`slot_id`, `competition_id`, `venue_id`, `slot_date`, `kickoff`, `length_min`) VALUES (6006,6001,3,'2025-09-13','18:00:00',90);
INSERT INTO `match_slots` (`slot_id`, `competition_id`, `venue_id`, `slot_date`, `kickoff`, `length_min`) VALUES (6007,6001,1,'2025-09-13','16:30:00',90);
INSERT INTO `match_slots` (`slot_id`, `competition_id`, `venue_id`, `slot_date`, `kickoff`, `length_min`) VALUES (6008,6001,1,'2025-09-13','18:00:00',90);
INSERT INTO `match_slots` (`slot_id`, `competition_id`, `venue_id`, `slot_date`, `kickoff`, `length_min`) VALUES (6009,6001,3,'2025-09-20','16:30:00',90);
INSERT INTO `match_slots` (`slot_id`, `competition_id`, `venue_id`, `slot_date`, `kickoff`, `length_min`) VALUES (6010,6001,3,'2025-09-20','18:00:00',90);
INSERT INTO `match_slots` (`slot_id`, `competition_id`, `venue_id`, `slot_date`, `kickoff`, `length_min`) VALUES (6011,6001,1,'2025-09-20','16:30:00',90);
INSERT INTO `match_slots` (`slot_id`, `competition_id`, `venue_id`, `slot_date`, `kickoff`, `length_min`) VALUES (6012,6001,1,'2025-09-20','18:00:00',90);
INSERT INTO `match_slots` (`slot_id`, `competition_id`, `venue_id`, `slot_date`, `kickoff`, `length_min`) VALUES (6013,6001,3,'2025-09-27','16:30:00',90);
INSERT INTO `match_slots` (`slot_id`, `competition_id`, `venue_id`, `slot_date`, `kickoff`, `length_min`) VALUES (6014,6001,3,'2025-09-27','18:00:00',90);
INSERT INTO `match_slots` (`slot_id`, `competition_id`, `venue_id`, `slot_date`, `kickoff`, `length_min`) VALUES (6015,6001,1,'2025-09-27','16:30:00',90);
INSERT INTO `match_slots` (`slot_id`, `competition_id`, `venue_id`, `slot_date`, `kickoff`, `length_min`) VALUES (6016,6001,1,'2025-09-27','18:00:00',90);
INSERT INTO `match_slots` (`slot_id`, `competition_id`, `venue_id`, `slot_date`, `kickoff`, `length_min`) VALUES (6017,6001,3,'2025-10-04','16:30:00',90);
INSERT INTO `match_slots` (`slot_id`, `competition_id`, `venue_id`, `slot_date`, `kickoff`, `length_min`) VALUES (6018,6001,3,'2025-10-04','18:00:00',90);
INSERT INTO `match_slots` (`slot_id`, `competition_id`, `venue_id`, `slot_date`, `kickoff`, `length_min`) VALUES (6019,6001,1,'2025-10-04','16:30:00',90);
INSERT INTO `match_slots` (`slot_id`, `competition_id`, `venue_id`, `slot_date`, `kickoff`, `length_min`) VALUES (6020,6001,1,'2025-10-04','18:00:00',90);
INSERT INTO `match_slots` (`slot_id`, `competition_id`, `venue_id`, `slot_date`, `kickoff`, `length_min`) VALUES (6021,6001,3,'2025-10-11','16:30:00',90);
INSERT INTO `match_slots` (`slot_id`, `competition_id`, `venue_id`, `slot_date`, `kickoff`, `length_min`) VALUES (6022,6001,3,'2025-10-11','18:00:00',90);
INSERT INTO `match_slots` (`slot_id`, `competition_id`, `venue_id`, `slot_date`, `kickoff`, `length_min`) VALUES (6023,6001,1,'2025-10-11','16:30:00',90);
INSERT INTO `match_slots` (`slot_id`, `competition_id`, `venue_id`, `slot_date`, `kickoff`, `length_min`) VALUES (6024,6001,1,'2025-10-11','18:00:00',90);
INSERT INTO `match_slots` (`slot_id`, `competition_id`, `venue_id`, `slot_date`, `kickoff`, `length_min`) VALUES (6025,6001,3,'2025-10-18','16:30:00',90);
INSERT INTO `match_slots` (`slot_id`, `competition_id`, `venue_id`, `slot_date`, `kickoff`, `length_min`) VALUES (6026,6001,3,'2025-10-18','18:00:00',90);
INSERT INTO `match_slots` (`slot_id`, `competition_id`, `venue_id`, `slot_date`, `kickoff`, `length_min`) VALUES (6027,6001,1,'2025-10-18','16:30:00',90);
INSERT INTO `match_slots` (`slot_id`, `competition_id`, `venue_id`, `slot_date`, `kickoff`, `length_min`) VALUES (6028,6001,1,'2025-10-18','18:00:00',90);
INSERT INTO `match_slots` (`slot_id`, `competition_id`, `venue_id`, `slot_date`, `kickoff`, `length_min`) VALUES (6029,6001,1,'2025-09-24','18:00:00',90);

-- teams
INSERT INTO `teams` (`team_id`, `category_id`, `manager_id`, `team_name`, `short_name`, `organisation`, `logo_path`, `coach_name`, `coach_phone`, `home_kit`, `away_kit`, `reg_status`, `reject_reason`, `submitted_at`) VALUES (6001,6001,2,'Benut FC','BF','Kelab Bola Sepak Benut',NULL,'Coach name 201','012-555 6200','Home colours 1','Away colours 1','approved',NULL,'2025-08-21 20:00:00');
INSERT INTO `teams` (`team_id`, `category_id`, `manager_id`, `team_name`, `short_name`, `organisation`, `logo_path`, `coach_name`, `coach_phone`, `home_kit`, `away_kit`, `reg_status`, `reject_reason`, `submitted_at`) VALUES (6002,6001,3,'Pontian United','PU','Kelab Bola Sepak Pontian United',NULL,'Coach name 202','012-555 6201','Home colours 2','Away colours 2','approved',NULL,'2025-08-22 20:00:00');
INSERT INTO `teams` (`team_id`, `category_id`, `manager_id`, `team_name`, `short_name`, `organisation`, `logo_path`, `coach_name`, `coach_phone`, `home_kit`, `away_kit`, `reg_status`, `reject_reason`, `submitted_at`) VALUES (6003,6001,4,'Rambah Rovers','RR','Kelab Bola Sepak Rambah Rovers',NULL,'Coach name 203','012-555 6202','Home colours 3','Away colours 3','approved',NULL,'2025-08-23 20:00:00');
INSERT INTO `teams` (`team_id`, `category_id`, `manager_id`, `team_name`, `short_name`, `organisation`, `logo_path`, `coach_name`, `coach_phone`, `home_kit`, `away_kit`, `reg_status`, `reject_reason`, `submitted_at`) VALUES (6004,6001,5,'Kukup FC','KF','Kelab Bola Sepak Kukup',NULL,'Coach name 204','012-555 6203','Home colours 4','Away colours 4','approved',NULL,'2025-08-24 20:00:00');
INSERT INTO `teams` (`team_id`, `category_id`, `manager_id`, `team_name`, `short_name`, `organisation`, `logo_path`, `coach_name`, `coach_phone`, `home_kit`, `away_kit`, `reg_status`, `reject_reason`, `submitted_at`) VALUES (6005,6001,6,'Air Baloi FC','ABF','Kelab Bola Sepak Air Baloi',NULL,'Coach name 205','012-555 6204','Home colours 5','Away colours 5','approved',NULL,'2025-08-25 20:00:00');
INSERT INTO `teams` (`team_id`, `category_id`, `manager_id`, `team_name`, `short_name`, `organisation`, `logo_path`, `coach_name`, `coach_phone`, `home_kit`, `away_kit`, `reg_status`, `reject_reason`, `submitted_at`) VALUES (6006,6001,7,'Serkat United','SU','Kelab Bola Sepak Serkat United',NULL,'Coach name 206','012-555 6205','Home colours 6','Away colours 6','approved',NULL,'2025-08-26 20:00:00');
INSERT INTO `teams` (`team_id`, `category_id`, `manager_id`, `team_name`, `short_name`, `organisation`, `logo_path`, `coach_name`, `coach_phone`, `home_kit`, `away_kit`, `reg_status`, `reject_reason`, `submitted_at`) VALUES (6007,6001,8,'Pekan Nanas FC','PNF','Kelab Bola Sepak Pekan Nanas',NULL,'Coach name 207','012-555 6206','Home colours 7','Away colours 7','approved',NULL,'2025-08-27 20:00:00');
INSERT INTO `teams` (`team_id`, `category_id`, `manager_id`, `team_name`, `short_name`, `organisation`, `logo_path`, `coach_name`, `coach_phone`, `home_kit`, `away_kit`, `reg_status`, `reject_reason`, `submitted_at`) VALUES (6008,6001,9,'Sanglang FC','SF','Kelab Bola Sepak Sanglang',NULL,'Coach name 208','012-555 6207','Home colours 8','Away colours 8','approved',NULL,'2025-08-28 20:00:00');

-- players
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6001,'Player name 2001','910617-00-6001','1991-06-17',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6002,'Player name 2002','041128-00-6002','2004-11-28',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6003,'Player name 2003','910420-00-6003','1991-04-20',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6004,'Player name 2004','050726-00-6004','2005-07-26',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6005,'Player name 2005','060927-00-6005','2006-09-27',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6006,'Player name 2006','031015-00-6006','2003-10-15',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6007,'Player name 2007','950120-00-6007','1995-01-20',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6008,'Player name 2008','900210-00-6008','1990-02-10',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6009,'Player name 2009','910801-00-6009','1991-08-01',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6010,'Player name 2010','031111-00-6010','2003-11-11',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6011,'Player name 2011','940709-00-6011','1994-07-09',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6012,'Player name 2012','990626-00-6012','1999-06-26',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6013,'Player name 2013','001217-00-6013','2000-12-17',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6014,'Player name 2014','901211-00-6014','1990-12-11',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6015,'Player name 2015','900918-00-6015','1990-09-18',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6016,'Player name 2016','970515-00-6016','1997-05-15',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6017,'Player name 2017','921123-00-6017','1992-11-23',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6018,'Player name 2018','060501-00-6018','2006-05-01',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6019,'Player name 2019','990615-00-6019','1999-06-15',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6020,'Player name 2020','010213-00-6020','2001-02-13',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6021,'Player name 2021','060916-00-6021','2006-09-16',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6022,'Player name 2022','910717-00-6022','1991-07-17',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6023,'Player name 2023','030717-00-6023','2003-07-17',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6024,'Player name 2024','960719-00-6024','1996-07-19',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6025,'Player name 2025','030917-00-6025','2003-09-17',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6026,'Player name 2026','881008-00-6026','1988-10-08',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6027,'Player name 2027','920123-00-6027','1992-01-23',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6028,'Player name 2028','041104-00-6028','2004-11-04',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6029,'Player name 2029','010805-00-6029','2001-08-05',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6030,'Player name 2030','030428-00-6030','2003-04-28',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6031,'Player name 2031','911123-00-6031','1991-11-23',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6032,'Player name 2032','021116-00-6032','2002-11-16',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6033,'Player name 2033','050518-00-6033','2005-05-18',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6034,'Player name 2034','001110-00-6034','2000-11-10',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6035,'Player name 2035','051117-00-6035','2005-11-17',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6036,'Player name 2036','030714-00-6036','2003-07-14',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6037,'Player name 2037','940527-00-6037','1994-05-27',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6038,'Player name 2038','960102-00-6038','1996-01-02',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6039,'Player name 2039','921120-00-6039','1992-11-20',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6040,'Player name 2040','020916-00-6040','2002-09-16',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6041,'Player name 2041','990409-00-6041','1999-04-09',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6042,'Player name 2042','030817-00-6042','2003-08-17',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6043,'Player name 2043','030718-00-6043','2003-07-18',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6044,'Player name 2044','890511-00-6044','1989-05-11',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6045,'Player name 2045','020215-00-6045','2002-02-15',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6046,'Player name 2046','040515-00-6046','2004-05-15',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6047,'Player name 2047','930727-00-6047','1993-07-27',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6048,'Player name 2048','030221-00-6048','2003-02-21',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6049,'Player name 2049','960812-00-6049','1996-08-12',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6050,'Player name 2050','910424-00-6050','1991-04-24',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6051,'Player name 2051','010315-00-6051','2001-03-15',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6052,'Player name 2052','880201-00-6052','1988-02-01',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6053,'Player name 2053','021018-00-6053','2002-10-18',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6054,'Player name 2054','901026-00-6054','1990-10-26',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6055,'Player name 2055','940404-00-6055','1994-04-04',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6056,'Player name 2056','890909-00-6056','1989-09-09',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6057,'Player name 2057','990301-00-6057','1999-03-01',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6058,'Player name 2058','981119-00-6058','1998-11-19',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6059,'Player name 2059','060823-00-6059','2006-08-23',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6060,'Player name 2060','920908-00-6060','1992-09-08',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6061,'Player name 2061','031005-00-6061','2003-10-05',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6062,'Player name 2062','040503-00-6062','2004-05-03',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6063,'Player name 2063','011106-00-6063','2001-11-06',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6064,'Player name 2064','921010-00-6064','1992-10-10',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6065,'Player name 2065','040713-00-6065','2004-07-13',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6066,'Player name 2066','920926-00-6066','1992-09-26',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6067,'Player name 2067','940701-00-6067','1994-07-01',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6068,'Player name 2068','910703-00-6068','1991-07-03',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6069,'Player name 2069','890621-00-6069','1989-06-21',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6070,'Player name 2070','990101-00-6070','1999-01-01',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6071,'Player name 2071','040811-00-6071','2004-08-11',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6072,'Player name 2072','970811-00-6072','1997-08-11',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6073,'Player name 2073','910815-00-6073','1991-08-15',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6074,'Player name 2074','061026-00-6074','2006-10-26',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6075,'Player name 2075','930319-00-6075','1993-03-19',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6076,'Player name 2076','040414-00-6076','2004-04-14',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6077,'Player name 2077','980820-00-6077','1998-08-20',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6078,'Player name 2078','951123-00-6078','1995-11-23',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6079,'Player name 2079','900913-00-6079','1990-09-13',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6080,'Player name 2080','890421-00-6080','1989-04-21',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6081,'Player name 2081','930121-00-6081','1993-01-21',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6082,'Player name 2082','050115-00-6082','2005-01-15',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6083,'Player name 2083','940823-00-6083','1994-08-23',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6084,'Player name 2084','880321-00-6084','1988-03-21',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6085,'Player name 2085','040426-00-6085','2004-04-26',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6086,'Player name 2086','040306-00-6086','2004-03-06',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6087,'Player name 2087','930709-00-6087','1993-07-09',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6088,'Player name 2088','010914-00-6088','2001-09-14',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6089,'Player name 2089','900710-00-6089','1990-07-10',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6090,'Player name 2090','930606-00-6090','1993-06-06',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6091,'Player name 2091','960816-00-6091','1996-08-16',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6092,'Player name 2092','010515-00-6092','2001-05-15',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6093,'Player name 2093','930617-00-6093','1993-06-17',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6094,'Player name 2094','030804-00-6094','2003-08-04',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6095,'Player name 2095','040926-00-6095','2004-09-26',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6096,'Player name 2096','960228-00-6096','1996-02-28',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6097,'Player name 2097','940401-00-6097','1994-04-01',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6098,'Player name 2098','900821-00-6098','1990-08-21',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6099,'Player name 2099','980718-00-6099','1998-07-18',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6100,'Player name 2100','930112-00-6100','1993-01-12',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6101,'Player name 2101','930618-00-6101','1993-06-18',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6102,'Player name 2102','060907-00-6102','2006-09-07',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6103,'Player name 2103','911023-00-6103','1991-10-23',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6104,'Player name 2104','960925-00-6104','1996-09-25',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6105,'Player name 2105','061207-00-6105','2006-12-07',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6106,'Player name 2106','060519-00-6106','2006-05-19',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6107,'Player name 2107','961118-00-6107','1996-11-18',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6108,'Player name 2108','920226-00-6108','1992-02-26',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6109,'Player name 2109','960214-00-6109','1996-02-14',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6110,'Player name 2110','930222-00-6110','1993-02-22',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6111,'Player name 2111','890624-00-6111','1989-06-24',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6112,'Player name 2112','931121-00-6112','1993-11-21',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6113,'Player name 2113','910911-00-6113','1991-09-11',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6114,'Player name 2114','961027-00-6114','1996-10-27',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6115,'Player name 2115','900511-00-6115','1990-05-11',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6116,'Player name 2116','930509-00-6116','1993-05-09',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6117,'Player name 2117','900114-00-6117','1990-01-14',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6118,'Player name 2118','960701-00-6118','1996-07-01',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6119,'Player name 2119','890208-00-6119','1989-02-08',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6120,'Player name 2120','880504-00-6120','1988-05-04',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6121,'Player name 2121','911118-00-6121','1991-11-18',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6122,'Player name 2122','060611-00-6122','2006-06-11',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6123,'Player name 2123','021021-00-6123','2002-10-21',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6124,'Player name 2124','890711-00-6124','1989-07-11',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6125,'Player name 2125','941015-00-6125','1994-10-15',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6126,'Player name 2126','011104-00-6126','2001-11-04',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6127,'Player name 2127','990922-00-6127','1999-09-22',NULL);
INSERT INTO `players` (`player_id`, `full_name`, `id_number`, `date_of_birth`, `photo_path`) VALUES (6128,'Player name 2128','960710-00-6128','1996-07-10',NULL);

-- team_players
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6001,6001,6001,1,'GK','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6002,6001,6002,2,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6003,6001,6003,3,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6004,6001,6004,4,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6005,6001,6005,5,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6006,6001,6006,6,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6007,6001,6007,7,'MF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6008,6001,6008,8,'MF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6009,6001,6009,9,'MF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6010,6001,6010,10,'MF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6011,6001,6011,11,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6012,6001,6012,12,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6013,6001,6013,13,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6014,6001,6014,14,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6015,6001,6015,15,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6016,6001,6016,16,'GK','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6017,6002,6017,1,'GK','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6018,6002,6018,2,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6019,6002,6019,3,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6020,6002,6020,4,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6021,6002,6021,5,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6022,6002,6022,6,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6023,6002,6023,7,'MF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6024,6002,6024,8,'MF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6025,6002,6025,9,'MF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6026,6002,6026,10,'MF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6027,6002,6027,11,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6028,6002,6028,12,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6029,6002,6029,13,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6030,6002,6030,14,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6031,6002,6031,15,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6032,6002,6032,16,'GK','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6033,6003,6033,1,'GK','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6034,6003,6034,2,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6035,6003,6035,3,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6036,6003,6036,4,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6037,6003,6037,5,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6038,6003,6038,6,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6039,6003,6039,7,'MF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6040,6003,6040,8,'MF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6041,6003,6041,9,'MF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6042,6003,6042,10,'MF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6043,6003,6043,11,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6044,6003,6044,12,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6045,6003,6045,13,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6046,6003,6046,14,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6047,6003,6047,15,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6048,6003,6048,16,'GK','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6049,6004,6049,1,'GK','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6050,6004,6050,2,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6051,6004,6051,3,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6052,6004,6052,4,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6053,6004,6053,5,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6054,6004,6054,6,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6055,6004,6055,7,'MF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6056,6004,6056,8,'MF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6057,6004,6057,9,'MF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6058,6004,6058,10,'MF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6059,6004,6059,11,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6060,6004,6060,12,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6061,6004,6061,13,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6062,6004,6062,14,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6063,6004,6063,15,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6064,6004,6064,16,'GK','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6065,6005,6065,1,'GK','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6066,6005,6066,2,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6067,6005,6067,3,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6068,6005,6068,4,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6069,6005,6069,5,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6070,6005,6070,6,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6071,6005,6071,7,'MF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6072,6005,6072,8,'MF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6073,6005,6073,9,'MF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6074,6005,6074,10,'MF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6075,6005,6075,11,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6076,6005,6076,12,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6077,6005,6077,13,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6078,6005,6078,14,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6079,6005,6079,15,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6080,6005,6080,16,'GK','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6081,6006,6081,1,'GK','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6082,6006,6082,2,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6083,6006,6083,3,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6084,6006,6084,4,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6085,6006,6085,5,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6086,6006,6086,6,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6087,6006,6087,7,'MF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6088,6006,6088,8,'MF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6089,6006,6089,9,'MF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6090,6006,6090,10,'MF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6091,6006,6091,11,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6092,6006,6092,12,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6093,6006,6093,13,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6094,6006,6094,14,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6095,6006,6095,15,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6096,6006,6096,16,'GK','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6097,6007,6097,1,'GK','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6098,6007,6098,2,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6099,6007,6099,3,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6100,6007,6100,4,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6101,6007,6101,5,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6102,6007,6102,6,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6103,6007,6103,7,'MF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6104,6007,6104,8,'MF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6105,6007,6105,9,'MF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6106,6007,6106,10,'MF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6107,6007,6107,11,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6108,6007,6108,12,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6109,6007,6109,13,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6110,6007,6110,14,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6111,6007,6111,15,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6112,6007,6112,16,'GK','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6113,6008,6113,1,'GK','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6114,6008,6114,2,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6115,6008,6115,3,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6116,6008,6116,4,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6117,6008,6117,5,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6118,6008,6118,6,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6119,6008,6119,7,'MF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6120,6008,6120,8,'MF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6121,6008,6121,9,'MF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6122,6008,6122,10,'MF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6123,6008,6123,11,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6124,6008,6124,12,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6125,6008,6125,13,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6126,6008,6126,14,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6127,6008,6127,15,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (6128,6008,6128,16,'GK','approved');

-- groups
INSERT INTO `groups` (`group_id`, `category_id`, `group_name`) VALUES (6001,6001,'A');

-- group_teams
INSERT INTO `group_teams` (`group_team_id`, `group_id`, `team_id`, `shootout_goals`) VALUES (6001,6001,6001,NULL);
INSERT INTO `group_teams` (`group_team_id`, `group_id`, `team_id`, `shootout_goals`) VALUES (6002,6001,6002,NULL);
INSERT INTO `group_teams` (`group_team_id`, `group_id`, `team_id`, `shootout_goals`) VALUES (6003,6001,6003,NULL);
INSERT INTO `group_teams` (`group_team_id`, `group_id`, `team_id`, `shootout_goals`) VALUES (6004,6001,6004,NULL);
INSERT INTO `group_teams` (`group_team_id`, `group_id`, `team_id`, `shootout_goals`) VALUES (6005,6001,6005,NULL);
INSERT INTO `group_teams` (`group_team_id`, `group_id`, `team_id`, `shootout_goals`) VALUES (6006,6001,6006,NULL);
INSERT INTO `group_teams` (`group_team_id`, `group_id`, `team_id`, `shootout_goals`) VALUES (6007,6001,6007,NULL);
INSERT INTO `group_teams` (`group_team_id`, `group_id`, `team_id`, `shootout_goals`) VALUES (6008,6001,6008,NULL);

-- matches
INSERT INTO `matches` (`match_id`, `category_id`, `group_id`, `slot_id`, `home_team_id`, `away_team_id`, `next_match_id`, `next_side`, `stage`, `match_no`, `status`, `postpone_reason`) VALUES (6001,6001,6001,6003,6001,6008,NULL,NULL,'group',1,'completed',NULL);
INSERT INTO `matches` (`match_id`, `category_id`, `group_id`, `slot_id`, `home_team_id`, `away_team_id`, `next_match_id`, `next_side`, `stage`, `match_no`, `status`, `postpone_reason`) VALUES (6002,6001,6001,6001,6002,6007,NULL,NULL,'group',2,'completed',NULL);
INSERT INTO `matches` (`match_id`, `category_id`, `group_id`, `slot_id`, `home_team_id`, `away_team_id`, `next_match_id`, `next_side`, `stage`, `match_no`, `status`, `postpone_reason`) VALUES (6003,6001,6001,6004,6003,6006,NULL,NULL,'group',3,'completed',NULL);
INSERT INTO `matches` (`match_id`, `category_id`, `group_id`, `slot_id`, `home_team_id`, `away_team_id`, `next_match_id`, `next_side`, `stage`, `match_no`, `status`, `postpone_reason`) VALUES (6004,6001,6001,6002,6004,6005,NULL,NULL,'group',4,'completed',NULL);
INSERT INTO `matches` (`match_id`, `category_id`, `group_id`, `slot_id`, `home_team_id`, `away_team_id`, `next_match_id`, `next_side`, `stage`, `match_no`, `status`, `postpone_reason`) VALUES (6005,6001,6001,6007,6007,6001,NULL,NULL,'group',5,'completed',NULL);
INSERT INTO `matches` (`match_id`, `category_id`, `group_id`, `slot_id`, `home_team_id`, `away_team_id`, `next_match_id`, `next_side`, `stage`, `match_no`, `status`, `postpone_reason`) VALUES (6006,6001,6001,6005,6008,6006,NULL,NULL,'group',6,'completed',NULL);
INSERT INTO `matches` (`match_id`, `category_id`, `group_id`, `slot_id`, `home_team_id`, `away_team_id`, `next_match_id`, `next_side`, `stage`, `match_no`, `status`, `postpone_reason`) VALUES (6007,6001,6001,6008,6002,6005,NULL,NULL,'group',7,'completed',NULL);
INSERT INTO `matches` (`match_id`, `category_id`, `group_id`, `slot_id`, `home_team_id`, `away_team_id`, `next_match_id`, `next_side`, `stage`, `match_no`, `status`, `postpone_reason`) VALUES (6008,6001,6001,6006,6003,6004,NULL,NULL,'group',8,'completed',NULL);
INSERT INTO `matches` (`match_id`, `category_id`, `group_id`, `slot_id`, `home_team_id`, `away_team_id`, `next_match_id`, `next_side`, `stage`, `match_no`, `status`, `postpone_reason`) VALUES (6009,6001,6001,6029,6001,6006,NULL,NULL,'group',9,'completed',NULL);
INSERT INTO `matches` (`match_id`, `category_id`, `group_id`, `slot_id`, `home_team_id`, `away_team_id`, `next_match_id`, `next_side`, `stage`, `match_no`, `status`, `postpone_reason`) VALUES (6010,6001,6001,6009,6007,6005,NULL,NULL,'group',10,'completed',NULL);
INSERT INTO `matches` (`match_id`, `category_id`, `group_id`, `slot_id`, `home_team_id`, `away_team_id`, `next_match_id`, `next_side`, `stage`, `match_no`, `status`, `postpone_reason`) VALUES (6011,6001,6001,6012,6008,6004,NULL,NULL,'group',11,'completed',NULL);
INSERT INTO `matches` (`match_id`, `category_id`, `group_id`, `slot_id`, `home_team_id`, `away_team_id`, `next_match_id`, `next_side`, `stage`, `match_no`, `status`, `postpone_reason`) VALUES (6012,6001,6001,6010,6002,6003,NULL,NULL,'group',12,'completed',NULL);
INSERT INTO `matches` (`match_id`, `category_id`, `group_id`, `slot_id`, `home_team_id`, `away_team_id`, `next_match_id`, `next_side`, `stage`, `match_no`, `status`, `postpone_reason`) VALUES (6013,6001,6001,6015,6005,6001,NULL,NULL,'group',13,'completed',NULL);
INSERT INTO `matches` (`match_id`, `category_id`, `group_id`, `slot_id`, `home_team_id`, `away_team_id`, `next_match_id`, `next_side`, `stage`, `match_no`, `status`, `postpone_reason`) VALUES (6014,6001,6001,6013,6006,6004,NULL,NULL,'group',14,'completed',NULL);
INSERT INTO `matches` (`match_id`, `category_id`, `group_id`, `slot_id`, `home_team_id`, `away_team_id`, `next_match_id`, `next_side`, `stage`, `match_no`, `status`, `postpone_reason`) VALUES (6015,6001,6001,6016,6007,6003,NULL,NULL,'group',15,'completed',NULL);
INSERT INTO `matches` (`match_id`, `category_id`, `group_id`, `slot_id`, `home_team_id`, `away_team_id`, `next_match_id`, `next_side`, `stage`, `match_no`, `status`, `postpone_reason`) VALUES (6016,6001,6001,6014,6008,6002,NULL,NULL,'group',16,'completed',NULL);
INSERT INTO `matches` (`match_id`, `category_id`, `group_id`, `slot_id`, `home_team_id`, `away_team_id`, `next_match_id`, `next_side`, `stage`, `match_no`, `status`, `postpone_reason`) VALUES (6017,6001,6001,6019,6001,6004,NULL,NULL,'group',17,'completed',NULL);
INSERT INTO `matches` (`match_id`, `category_id`, `group_id`, `slot_id`, `home_team_id`, `away_team_id`, `next_match_id`, `next_side`, `stage`, `match_no`, `status`, `postpone_reason`) VALUES (6018,6001,6001,6017,6005,6003,NULL,NULL,'group',18,'completed',NULL);
INSERT INTO `matches` (`match_id`, `category_id`, `group_id`, `slot_id`, `home_team_id`, `away_team_id`, `next_match_id`, `next_side`, `stage`, `match_no`, `status`, `postpone_reason`) VALUES (6019,6001,6001,6020,6006,6002,NULL,NULL,'group',19,'completed',NULL);
INSERT INTO `matches` (`match_id`, `category_id`, `group_id`, `slot_id`, `home_team_id`, `away_team_id`, `next_match_id`, `next_side`, `stage`, `match_no`, `status`, `postpone_reason`) VALUES (6020,6001,6001,6018,6007,6008,NULL,NULL,'group',20,'completed',NULL);
INSERT INTO `matches` (`match_id`, `category_id`, `group_id`, `slot_id`, `home_team_id`, `away_team_id`, `next_match_id`, `next_side`, `stage`, `match_no`, `status`, `postpone_reason`) VALUES (6021,6001,6001,6023,6003,6001,NULL,NULL,'group',21,'completed',NULL);
INSERT INTO `matches` (`match_id`, `category_id`, `group_id`, `slot_id`, `home_team_id`, `away_team_id`, `next_match_id`, `next_side`, `stage`, `match_no`, `status`, `postpone_reason`) VALUES (6022,6001,6001,6021,6004,6002,NULL,NULL,'group',22,'completed',NULL);
INSERT INTO `matches` (`match_id`, `category_id`, `group_id`, `slot_id`, `home_team_id`, `away_team_id`, `next_match_id`, `next_side`, `stage`, `match_no`, `status`, `postpone_reason`) VALUES (6023,6001,6001,6024,6005,6008,NULL,NULL,'group',23,'completed',NULL);
INSERT INTO `matches` (`match_id`, `category_id`, `group_id`, `slot_id`, `home_team_id`, `away_team_id`, `next_match_id`, `next_side`, `stage`, `match_no`, `status`, `postpone_reason`) VALUES (6024,6001,6001,6022,6006,6007,NULL,NULL,'group',24,'completed',NULL);
INSERT INTO `matches` (`match_id`, `category_id`, `group_id`, `slot_id`, `home_team_id`, `away_team_id`, `next_match_id`, `next_side`, `stage`, `match_no`, `status`, `postpone_reason`) VALUES (6025,6001,6001,6027,6001,6002,NULL,NULL,'group',25,'completed',NULL);
INSERT INTO `matches` (`match_id`, `category_id`, `group_id`, `slot_id`, `home_team_id`, `away_team_id`, `next_match_id`, `next_side`, `stage`, `match_no`, `status`, `postpone_reason`) VALUES (6026,6001,6001,6025,6003,6008,NULL,NULL,'group',26,'completed',NULL);
INSERT INTO `matches` (`match_id`, `category_id`, `group_id`, `slot_id`, `home_team_id`, `away_team_id`, `next_match_id`, `next_side`, `stage`, `match_no`, `status`, `postpone_reason`) VALUES (6027,6001,6001,6028,6004,6007,NULL,NULL,'group',27,'completed',NULL);
INSERT INTO `matches` (`match_id`, `category_id`, `group_id`, `slot_id`, `home_team_id`, `away_team_id`, `next_match_id`, `next_side`, `stage`, `match_no`, `status`, `postpone_reason`) VALUES (6028,6001,6001,6026,6005,6006,NULL,NULL,'group',28,'completed',NULL);

-- match_results
INSERT INTO `match_results` (`result_id`, `match_id`, `home_score`, `away_score`, `home_score_et`, `away_score_et`, `home_pens`, `away_pens`, `recorded_at`) VALUES (6001,6001,2,0,NULL,NULL,NULL,NULL,'2025-09-06 19:00:00');
INSERT INTO `match_results` (`result_id`, `match_id`, `home_score`, `away_score`, `home_score_et`, `away_score_et`, `home_pens`, `away_pens`, `recorded_at`) VALUES (6002,6002,2,0,NULL,NULL,NULL,NULL,'2025-09-06 19:00:00');
INSERT INTO `match_results` (`result_id`, `match_id`, `home_score`, `away_score`, `home_score_et`, `away_score_et`, `home_pens`, `away_pens`, `recorded_at`) VALUES (6003,6003,1,1,NULL,NULL,NULL,NULL,'2025-09-06 20:30:00');
INSERT INTO `match_results` (`result_id`, `match_id`, `home_score`, `away_score`, `home_score_et`, `away_score_et`, `home_pens`, `away_pens`, `recorded_at`) VALUES (6004,6004,0,2,NULL,NULL,NULL,NULL,'2025-09-06 20:30:00');
INSERT INTO `match_results` (`result_id`, `match_id`, `home_score`, `away_score`, `home_score_et`, `away_score_et`, `home_pens`, `away_pens`, `recorded_at`) VALUES (6005,6005,1,1,NULL,NULL,NULL,NULL,'2025-09-13 19:00:00');
INSERT INTO `match_results` (`result_id`, `match_id`, `home_score`, `away_score`, `home_score_et`, `away_score_et`, `home_pens`, `away_pens`, `recorded_at`) VALUES (6006,6006,1,3,NULL,NULL,NULL,NULL,'2025-09-13 19:00:00');
INSERT INTO `match_results` (`result_id`, `match_id`, `home_score`, `away_score`, `home_score_et`, `away_score_et`, `home_pens`, `away_pens`, `recorded_at`) VALUES (6007,6007,0,1,NULL,NULL,NULL,NULL,'2025-09-13 20:30:00');
INSERT INTO `match_results` (`result_id`, `match_id`, `home_score`, `away_score`, `home_score_et`, `away_score_et`, `home_pens`, `away_pens`, `recorded_at`) VALUES (6008,6008,4,0,NULL,NULL,NULL,NULL,'2025-09-13 20:30:00');
INSERT INTO `match_results` (`result_id`, `match_id`, `home_score`, `away_score`, `home_score_et`, `away_score_et`, `home_pens`, `away_pens`, `recorded_at`) VALUES (6009,6010,0,2,NULL,NULL,NULL,NULL,'2025-09-20 19:00:00');
INSERT INTO `match_results` (`result_id`, `match_id`, `home_score`, `away_score`, `home_score_et`, `away_score_et`, `home_pens`, `away_pens`, `recorded_at`) VALUES (6010,6011,2,1,NULL,NULL,NULL,NULL,'2025-09-20 20:30:00');
INSERT INTO `match_results` (`result_id`, `match_id`, `home_score`, `away_score`, `home_score_et`, `away_score_et`, `home_pens`, `away_pens`, `recorded_at`) VALUES (6011,6012,2,1,NULL,NULL,NULL,NULL,'2025-09-20 20:30:00');
INSERT INTO `match_results` (`result_id`, `match_id`, `home_score`, `away_score`, `home_score_et`, `away_score_et`, `home_pens`, `away_pens`, `recorded_at`) VALUES (6012,6009,2,2,NULL,NULL,NULL,NULL,'2025-09-24 20:30:00');
INSERT INTO `match_results` (`result_id`, `match_id`, `home_score`, `away_score`, `home_score_et`, `away_score_et`, `home_pens`, `away_pens`, `recorded_at`) VALUES (6013,6013,1,2,NULL,NULL,NULL,NULL,'2025-09-27 19:00:00');
INSERT INTO `match_results` (`result_id`, `match_id`, `home_score`, `away_score`, `home_score_et`, `away_score_et`, `home_pens`, `away_pens`, `recorded_at`) VALUES (6014,6014,3,0,NULL,NULL,NULL,NULL,'2025-09-27 19:00:00');
INSERT INTO `match_results` (`result_id`, `match_id`, `home_score`, `away_score`, `home_score_et`, `away_score_et`, `home_pens`, `away_pens`, `recorded_at`) VALUES (6015,6015,0,1,NULL,NULL,NULL,NULL,'2025-09-27 20:30:00');
INSERT INTO `match_results` (`result_id`, `match_id`, `home_score`, `away_score`, `home_score_et`, `away_score_et`, `home_pens`, `away_pens`, `recorded_at`) VALUES (6016,6016,1,1,NULL,NULL,NULL,NULL,'2025-09-27 20:30:00');
INSERT INTO `match_results` (`result_id`, `match_id`, `home_score`, `away_score`, `home_score_et`, `away_score_et`, `home_pens`, `away_pens`, `recorded_at`) VALUES (6017,6017,4,0,NULL,NULL,NULL,NULL,'2025-10-04 19:00:00');
INSERT INTO `match_results` (`result_id`, `match_id`, `home_score`, `away_score`, `home_score_et`, `away_score_et`, `home_pens`, `away_pens`, `recorded_at`) VALUES (6018,6018,2,0,NULL,NULL,NULL,NULL,'2025-10-04 19:00:00');
INSERT INTO `match_results` (`result_id`, `match_id`, `home_score`, `away_score`, `home_score_et`, `away_score_et`, `home_pens`, `away_pens`, `recorded_at`) VALUES (6019,6019,2,1,NULL,NULL,NULL,NULL,'2025-10-04 20:30:00');
INSERT INTO `match_results` (`result_id`, `match_id`, `home_score`, `away_score`, `home_score_et`, `away_score_et`, `home_pens`, `away_pens`, `recorded_at`) VALUES (6020,6020,0,1,NULL,NULL,NULL,NULL,'2025-10-04 20:30:00');
INSERT INTO `match_results` (`result_id`, `match_id`, `home_score`, `away_score`, `home_score_et`, `away_score_et`, `home_pens`, `away_pens`, `recorded_at`) VALUES (6021,6021,0,2,NULL,NULL,NULL,NULL,'2025-10-11 19:00:00');
INSERT INTO `match_results` (`result_id`, `match_id`, `home_score`, `away_score`, `home_score_et`, `away_score_et`, `home_pens`, `away_pens`, `recorded_at`) VALUES (6022,6022,1,3,NULL,NULL,NULL,NULL,'2025-10-11 19:00:00');
INSERT INTO `match_results` (`result_id`, `match_id`, `home_score`, `away_score`, `home_score_et`, `away_score_et`, `home_pens`, `away_pens`, `recorded_at`) VALUES (6023,6023,1,0,NULL,NULL,NULL,NULL,'2025-10-11 20:30:00');
INSERT INTO `match_results` (`result_id`, `match_id`, `home_score`, `away_score`, `home_score_et`, `away_score_et`, `home_pens`, `away_pens`, `recorded_at`) VALUES (6024,6024,3,0,NULL,NULL,NULL,NULL,'2025-10-11 20:30:00');
INSERT INTO `match_results` (`result_id`, `match_id`, `home_score`, `away_score`, `home_score_et`, `away_score_et`, `home_pens`, `away_pens`, `recorded_at`) VALUES (6025,6025,3,1,NULL,NULL,NULL,NULL,'2025-10-18 19:00:00');
INSERT INTO `match_results` (`result_id`, `match_id`, `home_score`, `away_score`, `home_score_et`, `away_score_et`, `home_pens`, `away_pens`, `recorded_at`) VALUES (6026,6026,0,0,NULL,NULL,NULL,NULL,'2025-10-18 19:00:00');
INSERT INTO `match_results` (`result_id`, `match_id`, `home_score`, `away_score`, `home_score_et`, `away_score_et`, `home_pens`, `away_pens`, `recorded_at`) VALUES (6027,6027,2,1,NULL,NULL,NULL,NULL,'2025-10-18 20:30:00');
INSERT INTO `match_results` (`result_id`, `match_id`, `home_score`, `away_score`, `home_score_et`, `away_score_et`, `home_pens`, `away_pens`, `recorded_at`) VALUES (6028,6028,1,3,NULL,NULL,NULL,NULL,'2025-10-18 20:30:00');

-- match_events
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6001,6001,6016,'goal',34);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6002,6001,6014,'goal',49);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6003,6001,6010,'yellow',25);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6004,6002,6029,'goal',20);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6005,6002,6032,'goal',59);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6006,6002,6106,'yellow',65);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6007,6003,6048,'goal',43);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6008,6003,6096,'goal',29);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6009,6003,6037,'yellow',33);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6010,6003,6090,'yellow',37);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6011,6004,6077,'goal',2);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6012,6004,6077,'goal',39);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6013,6004,6055,'yellow',62);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6014,6005,6105,'goal',8);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6015,6005,6016,'goal',70);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6016,6006,6128,'goal',60);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6017,6006,6094,'goal',4);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6018,6006,6091,'goal',39);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6019,6006,6093,'goal',58);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6020,6007,6079,'goal',55);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6021,6007,6023,'yellow',60);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6022,6008,6038,'goal',50);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6023,6008,6048,'goal',62);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6024,6008,6048,'goal',69);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6025,6008,6048,'goal',77);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6026,6008,6037,'yellow',38);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6027,6010,6080,'goal',19);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6028,6010,6074,'goal',76);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6029,6010,6104,'yellow',23);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6030,6011,6128,'goal',30);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6031,6011,6124,'goal',63);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6032,6011,6061,'goal',53);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6033,6011,6059,'yellow',50);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6034,6012,6031,'goal',42);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6035,6012,6032,'goal',68);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6036,6012,6047,'goal',70);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6037,6012,6027,'yellow',45);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6038,6012,6037,'yellow',42);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6039,6009,6011,'goal',45);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6040,6009,6014,'goal',60);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6041,6009,6090,'goal',4);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6042,6009,6096,'goal',56);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6043,6009,6009,'yellow',37);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6044,6009,6090,'yellow',54);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6045,6009,6084,'red',71);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6046,6013,6073,'goal',4);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6047,6013,6012,'goal',23);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6048,6013,6014,'goal',62);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6049,6013,6007,'yellow',36);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6050,6014,6094,'goal',26);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6051,6014,6091,'goal',27);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6052,6014,6096,'goal',78);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6053,6014,6088,'yellow',22);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6054,6014,6056,'yellow',16);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6055,6015,6047,'goal',35);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6056,6015,6105,'yellow',21);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6057,6015,6040,'yellow',47);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6058,6016,6126,'goal',58);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6059,6016,6030,'goal',20);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6060,6016,6026,'yellow',44);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6061,6017,6014,'goal',16);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6062,6017,6015,'goal',28);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6063,6017,6016,'goal',46);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6064,6017,6009,'goal',51);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6065,6017,6007,'yellow',39);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6066,6017,6055,'yellow',33);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6067,6018,6080,'goal',20);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6068,6018,6078,'goal',59);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6069,6018,6075,'yellow',36);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6070,6018,6039,'yellow',47);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6071,6019,6096,'goal',6);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6072,6019,6092,'goal',32);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6073,6019,6032,'goal',29);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6074,6019,6092,'yellow',31);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6075,6020,6127,'goal',33);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6076,6021,6011,'goal',62);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6077,6021,6015,'goal',71);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6078,6022,6063,'goal',52);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6079,6022,6051,'own_goal',21);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6080,6022,6032,'goal',52);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6081,6022,6031,'goal',63);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6082,6022,6059,'yellow',47);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6083,6022,6026,'yellow',63);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6084,6023,6079,'goal',54);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6085,6023,6073,'yellow',36);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6086,6023,6122,'yellow',74);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6087,6024,6096,'goal',13);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6088,6024,6096,'goal',18);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6089,6024,6096,'goal',50);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6090,6024,6089,'yellow',31);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6091,6025,6013,'goal',52);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6092,6025,6013,'goal',66);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6093,6025,6016,'goal',73);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6094,6025,6032,'goal',70);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6095,6026,6043,'yellow',16);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6096,6026,6119,'yellow',62);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6097,6027,6064,'goal',20);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6098,6027,6064,'goal',23);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6099,6027,6112,'goal',4);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6100,6028,6079,'goal',9);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6101,6028,6095,'goal',20);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6102,6028,6096,'goal',22);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6103,6028,6095,'goal',58);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (6104,6028,6072,'yellow',45);

-- suspensions
INSERT INTO `suspensions` (`suspension_id`, `team_player_id`, `event_id`, `reason`, `matches_banned`, `matches_served`, `status`) VALUES (6034,6037,6038,'yellow_limit',1,1,'served');
INSERT INTO `suspensions` (`suspension_id`, `team_player_id`, `event_id`, `reason`, `matches_banned`, `matches_served`, `status`) VALUES (6035,6084,6045,'red_card',2,2,'served');

-- Organiser contact shown on the public page (fictional names and numbers)
UPDATE competitions SET contact_name = 'Pn. Salmah (league secretary)', contact_phone = '012-555 9002' WHERE competition_id = 6001;

SET FOREIGN_KEY_CHECKS = 1;
