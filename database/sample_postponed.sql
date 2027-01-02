-- ============================================================================
--  LigaKita sample data: a LEAGUE IN PROGRESS WITH A POSTPONED MATCH (optional)
-- ============================================================================
--  Benut Weekend League 2027, OPEN category, league format, 8 teams, 28
--  matches in 7 rounds (Saturdays 12/12/2026 to 23/01/2027, 5:00 pm and
--  6:45 pm). Rounds 1 to 3 are played with results, goals and cards. One
--  round 3 match, Match 12 Pontian United v Rambah Rovers (Sat 26/12/2026),
--  was called off for heavy rain: it is POSTPONED with no new date, so it
--  can be rescheduled on admin/reschedule.php (Module 5.0, lk_5002).
--  Rounds 4 to 7 are scheduled. Four spare slots are free for the new date:
--    Sat 02/01/2027 8:30 pm Padang Sekolah Kukup  -> refused: both teams
--                                                    already play that day
--    Wed 06/01/2027 6:45 pm Padang Bandar Pontian -> passes the clash check
--    Wed 06/01/2027 6:45 pm Padang Sekolah Kukup  -> passes the clash check
--    Wed 13/01/2027 6:45 pm Padang Bandar Pontian -> passes the clash check
--
--  Teams, managers and players are the fictional ones of the sample data
--  (players registered again for this competition). MyKad codes use 00.
--  Dates are real calendar dates: the reschedule page refuses past dates, so
--  this demo works until the league ends on 30/01/2027.
--
--  HOW TO IMPORT: after database/ligakita.sql and database/sample_data.sql,
--  together with sample_completed_league.sql (it reuses that file's players).
--  Its ids start at 7001. In the administrator top bar choose
--  "Benut Weekend League 2027", category OPEN, then Fixtures & Brackets ->
--  Match 12 -> Reschedule. Guide: database/SAMPLE_COMPLETED.md
-- ============================================================================
USE ligakita;
SET FOREIGN_KEY_CHECKS = 0;

-- Remove an earlier import of this file, so it can be imported again
DELETE FROM `suspensions` WHERE `suspension_id` >= 7001;
DELETE FROM `match_events` WHERE `match_id` BETWEEN 7001 AND 7999;
DELETE FROM `match_results` WHERE `match_id` BETWEEN 7001 AND 7999;
DELETE FROM `matches` WHERE `category_id` = 7001;
DELETE FROM `group_teams` WHERE `group_id` BETWEEN 7001 AND 7999;
DELETE FROM `groups` WHERE `category_id` = 7001;
DELETE FROM `team_players` WHERE `team_id` BETWEEN 7001 AND 7999;
DELETE FROM `teams` WHERE `category_id` = 7001;
DELETE FROM `match_slots` WHERE `competition_id` = 7001;
DELETE FROM `competition_rules` WHERE `category_id` = 7001;
DELETE FROM `categories` WHERE `competition_id` = 7001;
DELETE FROM `competitions` WHERE `competition_id` = 7001;

-- competitions
INSERT INTO `competitions` (`competition_id`, `created_by`, `name`, `season`, `organiser`, `format`, `start_date`, `end_date`, `description`, `status`) VALUES (7001,1,'Benut Weekend League 2027',2027,'Benut Sports Club Committee','league','2026-12-12','2027-01-30','Sample league in progress with one postponed match, for the reschedule demo.','ongoing');

-- categories
INSERT INTO `categories` (`category_id`, `competition_id`, `name`, `born_on_or_after`, `min_squad`, `max_squad`, `half_minutes`, `reg_closes`, `max_teams`) VALUES (7001,7001,'OPEN','1950-01-01',11,25,40,'2026-12-05',8);

-- competition_rules
INSERT INTO `competition_rules` (`rule_id`, `category_id`, `pts_win`, `pts_draw`, `pts_loss`, `tiebreak_order`, `qualify_per_group`, `best_thirds`, `ko_teams`, `ko_draw_rule`, `yellow_limit`, `red_ban`, `clear_yellows`, `max_per_day`, `min_rest`) VALUES (7001,7001,3,1,0,'GD,GF,H2H,FP',0,0,8,'et_pens',3,2,0,1,0);

-- match_slots
INSERT INTO `match_slots` (`slot_id`, `competition_id`, `venue_id`, `slot_date`, `kickoff`, `length_min`) VALUES (7001,7001,3,'2026-12-12','17:00:00',90);
INSERT INTO `match_slots` (`slot_id`, `competition_id`, `venue_id`, `slot_date`, `kickoff`, `length_min`) VALUES (7002,7001,3,'2026-12-12','18:45:00',90);
INSERT INTO `match_slots` (`slot_id`, `competition_id`, `venue_id`, `slot_date`, `kickoff`, `length_min`) VALUES (7003,7001,1,'2026-12-12','17:00:00',90);
INSERT INTO `match_slots` (`slot_id`, `competition_id`, `venue_id`, `slot_date`, `kickoff`, `length_min`) VALUES (7004,7001,1,'2026-12-12','18:45:00',90);
INSERT INTO `match_slots` (`slot_id`, `competition_id`, `venue_id`, `slot_date`, `kickoff`, `length_min`) VALUES (7005,7001,3,'2026-12-19','17:00:00',90);
INSERT INTO `match_slots` (`slot_id`, `competition_id`, `venue_id`, `slot_date`, `kickoff`, `length_min`) VALUES (7006,7001,3,'2026-12-19','18:45:00',90);
INSERT INTO `match_slots` (`slot_id`, `competition_id`, `venue_id`, `slot_date`, `kickoff`, `length_min`) VALUES (7007,7001,1,'2026-12-19','17:00:00',90);
INSERT INTO `match_slots` (`slot_id`, `competition_id`, `venue_id`, `slot_date`, `kickoff`, `length_min`) VALUES (7008,7001,1,'2026-12-19','18:45:00',90);
INSERT INTO `match_slots` (`slot_id`, `competition_id`, `venue_id`, `slot_date`, `kickoff`, `length_min`) VALUES (7009,7001,3,'2026-12-26','17:00:00',90);
INSERT INTO `match_slots` (`slot_id`, `competition_id`, `venue_id`, `slot_date`, `kickoff`, `length_min`) VALUES (7010,7001,3,'2026-12-26','18:45:00',90);
INSERT INTO `match_slots` (`slot_id`, `competition_id`, `venue_id`, `slot_date`, `kickoff`, `length_min`) VALUES (7011,7001,1,'2026-12-26','17:00:00',90);
INSERT INTO `match_slots` (`slot_id`, `competition_id`, `venue_id`, `slot_date`, `kickoff`, `length_min`) VALUES (7012,7001,1,'2026-12-26','18:45:00',90);
INSERT INTO `match_slots` (`slot_id`, `competition_id`, `venue_id`, `slot_date`, `kickoff`, `length_min`) VALUES (7013,7001,3,'2027-01-02','17:00:00',90);
INSERT INTO `match_slots` (`slot_id`, `competition_id`, `venue_id`, `slot_date`, `kickoff`, `length_min`) VALUES (7014,7001,3,'2027-01-02','18:45:00',90);
INSERT INTO `match_slots` (`slot_id`, `competition_id`, `venue_id`, `slot_date`, `kickoff`, `length_min`) VALUES (7015,7001,1,'2027-01-02','17:00:00',90);
INSERT INTO `match_slots` (`slot_id`, `competition_id`, `venue_id`, `slot_date`, `kickoff`, `length_min`) VALUES (7016,7001,1,'2027-01-02','18:45:00',90);
INSERT INTO `match_slots` (`slot_id`, `competition_id`, `venue_id`, `slot_date`, `kickoff`, `length_min`) VALUES (7017,7001,3,'2027-01-09','17:00:00',90);
INSERT INTO `match_slots` (`slot_id`, `competition_id`, `venue_id`, `slot_date`, `kickoff`, `length_min`) VALUES (7018,7001,3,'2027-01-09','18:45:00',90);
INSERT INTO `match_slots` (`slot_id`, `competition_id`, `venue_id`, `slot_date`, `kickoff`, `length_min`) VALUES (7019,7001,1,'2027-01-09','17:00:00',90);
INSERT INTO `match_slots` (`slot_id`, `competition_id`, `venue_id`, `slot_date`, `kickoff`, `length_min`) VALUES (7020,7001,1,'2027-01-09','18:45:00',90);
INSERT INTO `match_slots` (`slot_id`, `competition_id`, `venue_id`, `slot_date`, `kickoff`, `length_min`) VALUES (7021,7001,3,'2027-01-16','17:00:00',90);
INSERT INTO `match_slots` (`slot_id`, `competition_id`, `venue_id`, `slot_date`, `kickoff`, `length_min`) VALUES (7022,7001,3,'2027-01-16','18:45:00',90);
INSERT INTO `match_slots` (`slot_id`, `competition_id`, `venue_id`, `slot_date`, `kickoff`, `length_min`) VALUES (7023,7001,1,'2027-01-16','17:00:00',90);
INSERT INTO `match_slots` (`slot_id`, `competition_id`, `venue_id`, `slot_date`, `kickoff`, `length_min`) VALUES (7024,7001,1,'2027-01-16','18:45:00',90);
INSERT INTO `match_slots` (`slot_id`, `competition_id`, `venue_id`, `slot_date`, `kickoff`, `length_min`) VALUES (7025,7001,3,'2027-01-23','17:00:00',90);
INSERT INTO `match_slots` (`slot_id`, `competition_id`, `venue_id`, `slot_date`, `kickoff`, `length_min`) VALUES (7026,7001,3,'2027-01-23','18:45:00',90);
INSERT INTO `match_slots` (`slot_id`, `competition_id`, `venue_id`, `slot_date`, `kickoff`, `length_min`) VALUES (7027,7001,1,'2027-01-23','17:00:00',90);
INSERT INTO `match_slots` (`slot_id`, `competition_id`, `venue_id`, `slot_date`, `kickoff`, `length_min`) VALUES (7028,7001,1,'2027-01-23','18:45:00',90);
INSERT INTO `match_slots` (`slot_id`, `competition_id`, `venue_id`, `slot_date`, `kickoff`, `length_min`) VALUES (7029,7001,1,'2026-12-30','18:45:00',90);
INSERT INTO `match_slots` (`slot_id`, `competition_id`, `venue_id`, `slot_date`, `kickoff`, `length_min`) VALUES (7030,7001,3,'2027-01-02','20:30:00',90);
INSERT INTO `match_slots` (`slot_id`, `competition_id`, `venue_id`, `slot_date`, `kickoff`, `length_min`) VALUES (7031,7001,1,'2027-01-06','18:45:00',90);
INSERT INTO `match_slots` (`slot_id`, `competition_id`, `venue_id`, `slot_date`, `kickoff`, `length_min`) VALUES (7032,7001,3,'2027-01-06','18:45:00',90);
INSERT INTO `match_slots` (`slot_id`, `competition_id`, `venue_id`, `slot_date`, `kickoff`, `length_min`) VALUES (7033,7001,1,'2027-01-13','18:45:00',90);

-- teams
INSERT INTO `teams` (`team_id`, `category_id`, `manager_id`, `team_name`, `short_name`, `organisation`, `logo_path`, `coach_name`, `coach_phone`, `home_kit`, `away_kit`, `reg_status`, `reject_reason`, `submitted_at`) VALUES (7001,7001,2,'Benut FC','BF','Kelab Bola Sepak Benut',NULL,'Coach name 201','012-555 6200','Home colours 1','Away colours 1','approved',NULL,'2026-11-26 20:00:00');
INSERT INTO `teams` (`team_id`, `category_id`, `manager_id`, `team_name`, `short_name`, `organisation`, `logo_path`, `coach_name`, `coach_phone`, `home_kit`, `away_kit`, `reg_status`, `reject_reason`, `submitted_at`) VALUES (7002,7001,3,'Pontian United','PU','Kelab Bola Sepak Pontian United',NULL,'Coach name 202','012-555 6201','Home colours 2','Away colours 2','approved',NULL,'2026-11-27 20:00:00');
INSERT INTO `teams` (`team_id`, `category_id`, `manager_id`, `team_name`, `short_name`, `organisation`, `logo_path`, `coach_name`, `coach_phone`, `home_kit`, `away_kit`, `reg_status`, `reject_reason`, `submitted_at`) VALUES (7003,7001,4,'Rambah Rovers','RR','Kelab Bola Sepak Rambah Rovers',NULL,'Coach name 203','012-555 6202','Home colours 3','Away colours 3','approved',NULL,'2026-11-28 20:00:00');
INSERT INTO `teams` (`team_id`, `category_id`, `manager_id`, `team_name`, `short_name`, `organisation`, `logo_path`, `coach_name`, `coach_phone`, `home_kit`, `away_kit`, `reg_status`, `reject_reason`, `submitted_at`) VALUES (7004,7001,5,'Kukup FC','KF','Kelab Bola Sepak Kukup',NULL,'Coach name 204','012-555 6203','Home colours 4','Away colours 4','approved',NULL,'2026-11-29 20:00:00');
INSERT INTO `teams` (`team_id`, `category_id`, `manager_id`, `team_name`, `short_name`, `organisation`, `logo_path`, `coach_name`, `coach_phone`, `home_kit`, `away_kit`, `reg_status`, `reject_reason`, `submitted_at`) VALUES (7005,7001,6,'Air Baloi FC','ABF','Kelab Bola Sepak Air Baloi',NULL,'Coach name 205','012-555 6204','Home colours 5','Away colours 5','approved',NULL,'2026-11-30 20:00:00');
INSERT INTO `teams` (`team_id`, `category_id`, `manager_id`, `team_name`, `short_name`, `organisation`, `logo_path`, `coach_name`, `coach_phone`, `home_kit`, `away_kit`, `reg_status`, `reject_reason`, `submitted_at`) VALUES (7006,7001,7,'Serkat United','SU','Kelab Bola Sepak Serkat United',NULL,'Coach name 206','012-555 6205','Home colours 6','Away colours 6','approved',NULL,'2026-12-01 20:00:00');
INSERT INTO `teams` (`team_id`, `category_id`, `manager_id`, `team_name`, `short_name`, `organisation`, `logo_path`, `coach_name`, `coach_phone`, `home_kit`, `away_kit`, `reg_status`, `reject_reason`, `submitted_at`) VALUES (7007,7001,8,'Pekan Nanas FC','PNF','Kelab Bola Sepak Pekan Nanas',NULL,'Coach name 207','012-555 6206','Home colours 7','Away colours 7','approved',NULL,'2026-12-02 20:00:00');
INSERT INTO `teams` (`team_id`, `category_id`, `manager_id`, `team_name`, `short_name`, `organisation`, `logo_path`, `coach_name`, `coach_phone`, `home_kit`, `away_kit`, `reg_status`, `reject_reason`, `submitted_at`) VALUES (7008,7001,9,'Sanglang FC','SF','Kelab Bola Sepak Sanglang',NULL,'Coach name 208','012-555 6207','Home colours 8','Away colours 8','approved',NULL,'2026-12-03 20:00:00');

-- team_players
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7001,7001,6001,1,'GK','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7002,7001,6002,2,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7003,7001,6003,3,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7004,7001,6004,4,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7005,7001,6005,5,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7006,7001,6006,6,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7007,7001,6007,7,'MF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7008,7001,6008,8,'MF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7009,7001,6009,9,'MF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7010,7001,6010,10,'MF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7011,7001,6011,11,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7012,7001,6012,12,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7013,7001,6013,13,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7014,7001,6014,14,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7015,7001,6015,15,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7016,7001,6016,16,'GK','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7017,7002,6017,1,'GK','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7018,7002,6018,2,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7019,7002,6019,3,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7020,7002,6020,4,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7021,7002,6021,5,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7022,7002,6022,6,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7023,7002,6023,7,'MF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7024,7002,6024,8,'MF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7025,7002,6025,9,'MF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7026,7002,6026,10,'MF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7027,7002,6027,11,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7028,7002,6028,12,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7029,7002,6029,13,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7030,7002,6030,14,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7031,7002,6031,15,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7032,7002,6032,16,'GK','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7033,7003,6033,1,'GK','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7034,7003,6034,2,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7035,7003,6035,3,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7036,7003,6036,4,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7037,7003,6037,5,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7038,7003,6038,6,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7039,7003,6039,7,'MF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7040,7003,6040,8,'MF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7041,7003,6041,9,'MF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7042,7003,6042,10,'MF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7043,7003,6043,11,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7044,7003,6044,12,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7045,7003,6045,13,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7046,7003,6046,14,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7047,7003,6047,15,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7048,7003,6048,16,'GK','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7049,7004,6049,1,'GK','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7050,7004,6050,2,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7051,7004,6051,3,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7052,7004,6052,4,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7053,7004,6053,5,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7054,7004,6054,6,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7055,7004,6055,7,'MF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7056,7004,6056,8,'MF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7057,7004,6057,9,'MF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7058,7004,6058,10,'MF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7059,7004,6059,11,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7060,7004,6060,12,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7061,7004,6061,13,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7062,7004,6062,14,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7063,7004,6063,15,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7064,7004,6064,16,'GK','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7065,7005,6065,1,'GK','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7066,7005,6066,2,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7067,7005,6067,3,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7068,7005,6068,4,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7069,7005,6069,5,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7070,7005,6070,6,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7071,7005,6071,7,'MF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7072,7005,6072,8,'MF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7073,7005,6073,9,'MF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7074,7005,6074,10,'MF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7075,7005,6075,11,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7076,7005,6076,12,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7077,7005,6077,13,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7078,7005,6078,14,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7079,7005,6079,15,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7080,7005,6080,16,'GK','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7081,7006,6081,1,'GK','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7082,7006,6082,2,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7083,7006,6083,3,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7084,7006,6084,4,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7085,7006,6085,5,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7086,7006,6086,6,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7087,7006,6087,7,'MF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7088,7006,6088,8,'MF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7089,7006,6089,9,'MF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7090,7006,6090,10,'MF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7091,7006,6091,11,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7092,7006,6092,12,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7093,7006,6093,13,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7094,7006,6094,14,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7095,7006,6095,15,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7096,7006,6096,16,'GK','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7097,7007,6097,1,'GK','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7098,7007,6098,2,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7099,7007,6099,3,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7100,7007,6100,4,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7101,7007,6101,5,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7102,7007,6102,6,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7103,7007,6103,7,'MF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7104,7007,6104,8,'MF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7105,7007,6105,9,'MF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7106,7007,6106,10,'MF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7107,7007,6107,11,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7108,7007,6108,12,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7109,7007,6109,13,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7110,7007,6110,14,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7111,7007,6111,15,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7112,7007,6112,16,'GK','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7113,7008,6113,1,'GK','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7114,7008,6114,2,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7115,7008,6115,3,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7116,7008,6116,4,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7117,7008,6117,5,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7118,7008,6118,6,'DF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7119,7008,6119,7,'MF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7120,7008,6120,8,'MF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7121,7008,6121,9,'MF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7122,7008,6122,10,'MF','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7123,7008,6123,11,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7124,7008,6124,12,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7125,7008,6125,13,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7126,7008,6126,14,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7127,7008,6127,15,'FW','approved');
INSERT INTO `team_players` (`team_player_id`, `team_id`, `player_id`, `jersey_no`, `position`, `status`) VALUES (7128,7008,6128,16,'GK','approved');

-- groups
INSERT INTO `groups` (`group_id`, `category_id`, `group_name`) VALUES (7001,7001,'A');

-- group_teams
INSERT INTO `group_teams` (`group_team_id`, `group_id`, `team_id`, `shootout_goals`) VALUES (7001,7001,7001,NULL);
INSERT INTO `group_teams` (`group_team_id`, `group_id`, `team_id`, `shootout_goals`) VALUES (7002,7001,7002,NULL);
INSERT INTO `group_teams` (`group_team_id`, `group_id`, `team_id`, `shootout_goals`) VALUES (7003,7001,7003,NULL);
INSERT INTO `group_teams` (`group_team_id`, `group_id`, `team_id`, `shootout_goals`) VALUES (7004,7001,7004,NULL);
INSERT INTO `group_teams` (`group_team_id`, `group_id`, `team_id`, `shootout_goals`) VALUES (7005,7001,7005,NULL);
INSERT INTO `group_teams` (`group_team_id`, `group_id`, `team_id`, `shootout_goals`) VALUES (7006,7001,7006,NULL);
INSERT INTO `group_teams` (`group_team_id`, `group_id`, `team_id`, `shootout_goals`) VALUES (7007,7001,7007,NULL);
INSERT INTO `group_teams` (`group_team_id`, `group_id`, `team_id`, `shootout_goals`) VALUES (7008,7001,7008,NULL);

-- matches
INSERT INTO `matches` (`match_id`, `category_id`, `group_id`, `slot_id`, `home_team_id`, `away_team_id`, `next_match_id`, `next_side`, `stage`, `match_no`, `status`, `postpone_reason`) VALUES (7001,7001,7001,7003,7001,7008,NULL,NULL,'group',1,'completed',NULL);
INSERT INTO `matches` (`match_id`, `category_id`, `group_id`, `slot_id`, `home_team_id`, `away_team_id`, `next_match_id`, `next_side`, `stage`, `match_no`, `status`, `postpone_reason`) VALUES (7002,7001,7001,7001,7002,7007,NULL,NULL,'group',2,'completed',NULL);
INSERT INTO `matches` (`match_id`, `category_id`, `group_id`, `slot_id`, `home_team_id`, `away_team_id`, `next_match_id`, `next_side`, `stage`, `match_no`, `status`, `postpone_reason`) VALUES (7003,7001,7001,7004,7003,7006,NULL,NULL,'group',3,'completed',NULL);
INSERT INTO `matches` (`match_id`, `category_id`, `group_id`, `slot_id`, `home_team_id`, `away_team_id`, `next_match_id`, `next_side`, `stage`, `match_no`, `status`, `postpone_reason`) VALUES (7004,7001,7001,7002,7004,7005,NULL,NULL,'group',4,'completed',NULL);
INSERT INTO `matches` (`match_id`, `category_id`, `group_id`, `slot_id`, `home_team_id`, `away_team_id`, `next_match_id`, `next_side`, `stage`, `match_no`, `status`, `postpone_reason`) VALUES (7005,7001,7001,7007,7007,7001,NULL,NULL,'group',5,'completed',NULL);
INSERT INTO `matches` (`match_id`, `category_id`, `group_id`, `slot_id`, `home_team_id`, `away_team_id`, `next_match_id`, `next_side`, `stage`, `match_no`, `status`, `postpone_reason`) VALUES (7006,7001,7001,7005,7008,7006,NULL,NULL,'group',6,'completed',NULL);
INSERT INTO `matches` (`match_id`, `category_id`, `group_id`, `slot_id`, `home_team_id`, `away_team_id`, `next_match_id`, `next_side`, `stage`, `match_no`, `status`, `postpone_reason`) VALUES (7007,7001,7001,7008,7002,7005,NULL,NULL,'group',7,'completed',NULL);
INSERT INTO `matches` (`match_id`, `category_id`, `group_id`, `slot_id`, `home_team_id`, `away_team_id`, `next_match_id`, `next_side`, `stage`, `match_no`, `status`, `postpone_reason`) VALUES (7008,7001,7001,7006,7003,7004,NULL,NULL,'group',8,'completed',NULL);
INSERT INTO `matches` (`match_id`, `category_id`, `group_id`, `slot_id`, `home_team_id`, `away_team_id`, `next_match_id`, `next_side`, `stage`, `match_no`, `status`, `postpone_reason`) VALUES (7009,7001,7001,7029,7001,7006,NULL,NULL,'group',9,'completed',NULL);
INSERT INTO `matches` (`match_id`, `category_id`, `group_id`, `slot_id`, `home_team_id`, `away_team_id`, `next_match_id`, `next_side`, `stage`, `match_no`, `status`, `postpone_reason`) VALUES (7010,7001,7001,7009,7007,7005,NULL,NULL,'group',10,'completed',NULL);
INSERT INTO `matches` (`match_id`, `category_id`, `group_id`, `slot_id`, `home_team_id`, `away_team_id`, `next_match_id`, `next_side`, `stage`, `match_no`, `status`, `postpone_reason`) VALUES (7011,7001,7001,7012,7008,7004,NULL,NULL,'group',11,'completed',NULL);
INSERT INTO `matches` (`match_id`, `category_id`, `group_id`, `slot_id`, `home_team_id`, `away_team_id`, `next_match_id`, `next_side`, `stage`, `match_no`, `status`, `postpone_reason`) VALUES (7012,7001,7001,NULL,7002,7003,NULL,NULL,'group',12,'postponed','Heavy rain, pitch waterlogged | Padang Sekolah Kukup flooded after the evening storm; match called off before kick-off.');
INSERT INTO `matches` (`match_id`, `category_id`, `group_id`, `slot_id`, `home_team_id`, `away_team_id`, `next_match_id`, `next_side`, `stage`, `match_no`, `status`, `postpone_reason`) VALUES (7013,7001,7001,7015,7005,7001,NULL,NULL,'group',13,'scheduled',NULL);
INSERT INTO `matches` (`match_id`, `category_id`, `group_id`, `slot_id`, `home_team_id`, `away_team_id`, `next_match_id`, `next_side`, `stage`, `match_no`, `status`, `postpone_reason`) VALUES (7014,7001,7001,7013,7006,7004,NULL,NULL,'group',14,'scheduled',NULL);
INSERT INTO `matches` (`match_id`, `category_id`, `group_id`, `slot_id`, `home_team_id`, `away_team_id`, `next_match_id`, `next_side`, `stage`, `match_no`, `status`, `postpone_reason`) VALUES (7015,7001,7001,7016,7007,7003,NULL,NULL,'group',15,'scheduled',NULL);
INSERT INTO `matches` (`match_id`, `category_id`, `group_id`, `slot_id`, `home_team_id`, `away_team_id`, `next_match_id`, `next_side`, `stage`, `match_no`, `status`, `postpone_reason`) VALUES (7016,7001,7001,7014,7008,7002,NULL,NULL,'group',16,'scheduled',NULL);
INSERT INTO `matches` (`match_id`, `category_id`, `group_id`, `slot_id`, `home_team_id`, `away_team_id`, `next_match_id`, `next_side`, `stage`, `match_no`, `status`, `postpone_reason`) VALUES (7017,7001,7001,7019,7001,7004,NULL,NULL,'group',17,'scheduled',NULL);
INSERT INTO `matches` (`match_id`, `category_id`, `group_id`, `slot_id`, `home_team_id`, `away_team_id`, `next_match_id`, `next_side`, `stage`, `match_no`, `status`, `postpone_reason`) VALUES (7018,7001,7001,7017,7005,7003,NULL,NULL,'group',18,'scheduled',NULL);
INSERT INTO `matches` (`match_id`, `category_id`, `group_id`, `slot_id`, `home_team_id`, `away_team_id`, `next_match_id`, `next_side`, `stage`, `match_no`, `status`, `postpone_reason`) VALUES (7019,7001,7001,7020,7006,7002,NULL,NULL,'group',19,'scheduled',NULL);
INSERT INTO `matches` (`match_id`, `category_id`, `group_id`, `slot_id`, `home_team_id`, `away_team_id`, `next_match_id`, `next_side`, `stage`, `match_no`, `status`, `postpone_reason`) VALUES (7020,7001,7001,7018,7007,7008,NULL,NULL,'group',20,'scheduled',NULL);
INSERT INTO `matches` (`match_id`, `category_id`, `group_id`, `slot_id`, `home_team_id`, `away_team_id`, `next_match_id`, `next_side`, `stage`, `match_no`, `status`, `postpone_reason`) VALUES (7021,7001,7001,7023,7003,7001,NULL,NULL,'group',21,'scheduled',NULL);
INSERT INTO `matches` (`match_id`, `category_id`, `group_id`, `slot_id`, `home_team_id`, `away_team_id`, `next_match_id`, `next_side`, `stage`, `match_no`, `status`, `postpone_reason`) VALUES (7022,7001,7001,7021,7004,7002,NULL,NULL,'group',22,'scheduled',NULL);
INSERT INTO `matches` (`match_id`, `category_id`, `group_id`, `slot_id`, `home_team_id`, `away_team_id`, `next_match_id`, `next_side`, `stage`, `match_no`, `status`, `postpone_reason`) VALUES (7023,7001,7001,7024,7005,7008,NULL,NULL,'group',23,'scheduled',NULL);
INSERT INTO `matches` (`match_id`, `category_id`, `group_id`, `slot_id`, `home_team_id`, `away_team_id`, `next_match_id`, `next_side`, `stage`, `match_no`, `status`, `postpone_reason`) VALUES (7024,7001,7001,7022,7006,7007,NULL,NULL,'group',24,'scheduled',NULL);
INSERT INTO `matches` (`match_id`, `category_id`, `group_id`, `slot_id`, `home_team_id`, `away_team_id`, `next_match_id`, `next_side`, `stage`, `match_no`, `status`, `postpone_reason`) VALUES (7025,7001,7001,7027,7001,7002,NULL,NULL,'group',25,'scheduled',NULL);
INSERT INTO `matches` (`match_id`, `category_id`, `group_id`, `slot_id`, `home_team_id`, `away_team_id`, `next_match_id`, `next_side`, `stage`, `match_no`, `status`, `postpone_reason`) VALUES (7026,7001,7001,7025,7003,7008,NULL,NULL,'group',26,'scheduled',NULL);
INSERT INTO `matches` (`match_id`, `category_id`, `group_id`, `slot_id`, `home_team_id`, `away_team_id`, `next_match_id`, `next_side`, `stage`, `match_no`, `status`, `postpone_reason`) VALUES (7027,7001,7001,7028,7004,7007,NULL,NULL,'group',27,'scheduled',NULL);
INSERT INTO `matches` (`match_id`, `category_id`, `group_id`, `slot_id`, `home_team_id`, `away_team_id`, `next_match_id`, `next_side`, `stage`, `match_no`, `status`, `postpone_reason`) VALUES (7028,7001,7001,7026,7005,7006,NULL,NULL,'group',28,'scheduled',NULL);

-- match_results
INSERT INTO `match_results` (`result_id`, `match_id`, `home_score`, `away_score`, `home_score_et`, `away_score_et`, `home_pens`, `away_pens`, `recorded_at`) VALUES (7001,7001,2,0,NULL,NULL,NULL,NULL,'2026-12-12 19:00:00');
INSERT INTO `match_results` (`result_id`, `match_id`, `home_score`, `away_score`, `home_score_et`, `away_score_et`, `home_pens`, `away_pens`, `recorded_at`) VALUES (7002,7002,2,0,NULL,NULL,NULL,NULL,'2026-12-12 19:00:00');
INSERT INTO `match_results` (`result_id`, `match_id`, `home_score`, `away_score`, `home_score_et`, `away_score_et`, `home_pens`, `away_pens`, `recorded_at`) VALUES (7003,7003,1,1,NULL,NULL,NULL,NULL,'2026-12-12 20:30:00');
INSERT INTO `match_results` (`result_id`, `match_id`, `home_score`, `away_score`, `home_score_et`, `away_score_et`, `home_pens`, `away_pens`, `recorded_at`) VALUES (7004,7004,0,2,NULL,NULL,NULL,NULL,'2026-12-12 20:30:00');
INSERT INTO `match_results` (`result_id`, `match_id`, `home_score`, `away_score`, `home_score_et`, `away_score_et`, `home_pens`, `away_pens`, `recorded_at`) VALUES (7005,7005,1,1,NULL,NULL,NULL,NULL,'2026-12-19 19:00:00');
INSERT INTO `match_results` (`result_id`, `match_id`, `home_score`, `away_score`, `home_score_et`, `away_score_et`, `home_pens`, `away_pens`, `recorded_at`) VALUES (7006,7006,1,3,NULL,NULL,NULL,NULL,'2026-12-19 19:00:00');
INSERT INTO `match_results` (`result_id`, `match_id`, `home_score`, `away_score`, `home_score_et`, `away_score_et`, `home_pens`, `away_pens`, `recorded_at`) VALUES (7007,7007,0,1,NULL,NULL,NULL,NULL,'2026-12-19 20:30:00');
INSERT INTO `match_results` (`result_id`, `match_id`, `home_score`, `away_score`, `home_score_et`, `away_score_et`, `home_pens`, `away_pens`, `recorded_at`) VALUES (7008,7008,4,0,NULL,NULL,NULL,NULL,'2026-12-19 20:30:00');
INSERT INTO `match_results` (`result_id`, `match_id`, `home_score`, `away_score`, `home_score_et`, `away_score_et`, `home_pens`, `away_pens`, `recorded_at`) VALUES (7009,7010,0,2,NULL,NULL,NULL,NULL,'2026-12-26 19:00:00');
INSERT INTO `match_results` (`result_id`, `match_id`, `home_score`, `away_score`, `home_score_et`, `away_score_et`, `home_pens`, `away_pens`, `recorded_at`) VALUES (7010,7011,2,1,NULL,NULL,NULL,NULL,'2026-12-26 20:30:00');
INSERT INTO `match_results` (`result_id`, `match_id`, `home_score`, `away_score`, `home_score_et`, `away_score_et`, `home_pens`, `away_pens`, `recorded_at`) VALUES (7012,7009,2,2,NULL,NULL,NULL,NULL,'2026-12-30 20:30:00');

-- match_events
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (7001,7001,7016,'goal',34);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (7002,7001,7014,'goal',49);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (7003,7001,7010,'yellow',25);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (7004,7002,7029,'goal',20);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (7005,7002,7032,'goal',59);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (7006,7002,7106,'yellow',65);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (7007,7003,7048,'goal',43);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (7008,7003,7096,'goal',29);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (7009,7003,7037,'yellow',33);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (7010,7003,7090,'yellow',37);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (7011,7004,7077,'goal',2);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (7012,7004,7077,'goal',39);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (7013,7004,7055,'yellow',62);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (7014,7005,7105,'goal',8);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (7015,7005,7016,'goal',70);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (7016,7006,7128,'goal',60);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (7017,7006,7094,'goal',4);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (7018,7006,7091,'goal',39);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (7019,7006,7093,'goal',58);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (7020,7007,7079,'goal',55);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (7021,7007,7023,'yellow',60);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (7022,7008,7038,'goal',50);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (7023,7008,7048,'goal',62);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (7024,7008,7048,'goal',69);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (7025,7008,7048,'goal',77);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (7026,7008,7037,'yellow',38);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (7027,7010,7080,'goal',19);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (7028,7010,7074,'goal',76);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (7029,7010,7104,'yellow',23);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (7030,7011,7128,'goal',30);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (7031,7011,7124,'goal',63);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (7032,7011,7061,'goal',53);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (7033,7011,7059,'yellow',50);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (7039,7009,7011,'goal',45);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (7040,7009,7014,'goal',60);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (7041,7009,7090,'goal',4);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (7042,7009,7096,'goal',56);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (7043,7009,7009,'yellow',37);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (7044,7009,7090,'yellow',54);
INSERT INTO `match_events` (`event_id`, `match_id`, `team_player_id`, `event_type`, `minute`) VALUES (7045,7009,7084,'red',71);

-- suspensions
INSERT INTO `suspensions` (`suspension_id`, `team_player_id`, `event_id`, `reason`, `matches_banned`, `matches_served`, `status`) VALUES (7036,7084,7045,'red_card',2,0,'active');

-- Organiser contact shown on the public page (fictional names and numbers)
UPDATE competitions SET contact_name = 'En. Kamal (club secretary)', contact_phone = '012-555 9004' WHERE competition_id = 7001;

SET FOREIGN_KEY_CHECKS = 1;
