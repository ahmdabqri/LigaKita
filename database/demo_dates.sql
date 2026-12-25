-- LigaKita OPTIONAL demo helper (fictional sample data only).
-- Import AFTER ligakita.sql and sample_data.sql, before generating fixtures.
--
-- The sample "Pontian District Youth Cup 2026" runs from 12/12/2026 to 09/01/2027, and a
-- result can only be recorded on or after its match day (lk_6001). To show the whole
-- competition at once (group stage, knockout draw, knockout rounds, champion), this script
-- moves the competition, its registration closing dates and all its match slots back
-- 35 days (5 weeks), so every match day is already in the past:
--   group days 07/11, 14/11, 21/11/2026; spare slots 25/11; knockout days 28/11, 02/12, 05/12/2026.
-- When generating the knockout bracket, use 28/11/2026 as the first match date.
USE ligakita;

UPDATE competitions SET start_date = DATE_SUB(start_date, INTERVAL 35 DAY), end_date = DATE_SUB(end_date, INTERVAL 35 DAY), status = 'ongoing'
 WHERE competition_id = 1;
UPDATE categories SET reg_closes = DATE_SUB(reg_closes, INTERVAL 35 DAY) WHERE competition_id = 1;
UPDATE match_slots SET slot_date = DATE_SUB(slot_date, INTERVAL 35 DAY) WHERE competition_id = 1;
