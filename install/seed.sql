-- hSenid Toastmasters website — starter data. Import after schema.sql.
-- Edit club details, officers and venue in the admin screens afterwards.
SET NAMES utf8mb4;

INSERT INTO club (id, name, club_no, area, district, about_text, mission, meeting_schedule, scheduled_start, scheduled_end,
  venue_address, attendance_note, contact_email, website_url, instagram_url)
VALUES (1, 'hSenid Toastmasters Club', '07987754', 'G4', '82',
  'We are a corporate Toastmasters club where members practise public speaking and leadership in a friendly, supportive setting. Guests are always welcome.',
  'We provide a supportive and positive learning experience in which members are empowered to develop communication and leadership skills, resulting in greater self-confidence and personal growth.',
  'Meetings from 3:30 PM to 5:00 PM (edit in Club settings)', '15:30:00', '17:00:00',
  '(Set the venue address in Club settings)', 'Members can join in person or online.', NULL,
  'https://www.toastmasters.org', NULL)
ON DUPLICATE KEY UPDATE id = id;

INSERT INTO club_officers (title, display_name, sort_order) VALUES
 ('President', '', 1), ('Vice President Education', '', 2), ('Vice President Membership', '', 3),
 ('Vice President Public Relations', '', 4), ('Secretary', '', 5), ('Treasurer', '', 6), ('Sergeant at Arms', '', 7);

INSERT INTO role_types (code, name, allows_multiple, sort_order) VALUES
 ('saa', 'Sergeant at Arms', 0, 1), ('president', 'President', 0, 2), ('tmod', 'Toastmaster of the Day (TMOD)', 0, 3),
 ('ge', 'General Evaluator', 0, 4), ('timer', 'Timer', 0, 5), ('ah_counter', 'Ah-Counter', 0, 6),
 ('grammarian', 'Grammarian', 0, 7), ('rr_master', 'Round Robin Master', 0, 8), ('is_host', 'Interactive Session Host', 1, 9),
 ('tt_master', 'Table Topics Master', 0, 10), ('tt_evaluator', 'Table Topics Evaluator', 1, 11),
 ('speaker', 'Speaker', 1, 12), ('speech_evaluator', 'Speech Evaluator', 1, 13)
ON DUPLICATE KEY UPDATE name = VALUES(name);

INSERT INTO timing_rules (segment, label, green_sec, amber_sec, red_sec) VALUES
 ('table_topics', 'Table Topics', 60, 90, 120),
 ('evaluation', 'Evaluations', 120, 150, 180)
ON DUPLICATE KEY UPDATE label = VALUES(label);

-- Standard meeting, based on Meeting 66 with corrected wording.
INSERT INTO agenda_templates (id, name) VALUES (1, 'Standard meeting (Meeting 66 flow)');

INSERT INTO template_items (id, template_id, parent_id, title, duration_sec, kind, intro_sec, override_sec, role_code, per_each_sec, per_each_role, card_segment, sort_order) VALUES
 (1, 1, NULL, 'Greetings & Fellowship', 600, 'normal', 0, NULL, NULL, NULL, NULL, NULL, 10),
 (2, 1, NULL, 'Start of the Meeting', 0, 'normal', 0, NULL, NULL, NULL, NULL, NULL, 20),
 (3, 1, 2, 'Sergeant at Arms opens the meeting', 300, 'normal', 0, NULL, 'saa', NULL, NULL, NULL, 1),
 (4, 1, 2, 'President''s welcome', 120, 'normal', 0, NULL, 'president', NULL, NULL, NULL, 2),
 (5, 1, 2, 'Introduction of the TMOD', 180, 'normal', 0, NULL, 'president', NULL, NULL, NULL, 3),
 (6, 1, NULL, 'Introduction of role players (GE, Timer, Ah-Counter, Grammarian)', 300, 'normal', 0, NULL, 'tmod', NULL, NULL, NULL, 30),
 (7, 1, NULL, 'TMOD introduces the Round Robin Master', 60, 'normal', 0, NULL, 'tmod', NULL, NULL, NULL, 40),
 (8, 1, NULL, 'Round Robin (20 seconds each)', 600, 'normal', 0, NULL, 'rr_master', NULL, NULL, NULL, 50),
 (9, 1, NULL, 'Prepared Speech Session', 0, 'speech_block', 120, NULL, 'tmod', NULL, NULL, NULL, 60),
 (10, 1, NULL, 'Interactive Session', 600, 'normal', 0, NULL, 'is_host', NULL, NULL, NULL, 70),
 (11, 1, NULL, 'TMOD introduces the Table Topics Master', 60, 'normal', 0, NULL, 'tmod', NULL, NULL, NULL, 80),
 (12, 1, NULL, 'Table Topics Master introduces the session and evaluators', 60, 'normal', 0, NULL, 'tt_master', NULL, NULL, NULL, 90),
 (13, 1, NULL, 'Table Topics Session', 600, 'normal', 0, NULL, 'tt_master', NULL, NULL, 'table_topics', 100),
 (14, 1, NULL, 'TMOD invites the General Evaluator', 30, 'normal', 0, NULL, 'tmod', NULL, NULL, NULL, 110),
 (15, 1, NULL, 'Evaluation Session', 0, 'normal', 0, NULL, 'ge', NULL, NULL, NULL, 120),
 (16, 1, 15, 'General Evaluator opens the session', 60, 'normal', 0, NULL, 'ge', NULL, NULL, NULL, 1),
 (17, 1, 15, 'General Evaluator introduces the evaluators', 60, 'normal', 0, NULL, 'ge', NULL, NULL, NULL, 2),
 (18, 1, 15, 'Speech evaluations (2:00 each)', 0, 'normal', 0, NULL, 'speech_evaluator', 120, 'speech_evaluator', 'evaluation', 3),
 (19, 1, 15, 'Table Topics evaluations (2:00 each)', 0, 'normal', 0, NULL, 'tt_evaluator', 120, 'tt_evaluator', 'evaluation', 4),
 (20, 1, 15, 'Timer''s report', 60, 'normal', 0, NULL, 'timer', NULL, NULL, NULL, 5),
 (21, 1, 15, 'Ah-Counter''s report', 60, 'normal', 0, NULL, 'ah_counter', NULL, NULL, NULL, 6),
 (22, 1, 15, 'Grammarian''s report', 240, 'normal', 0, NULL, 'grammarian', NULL, NULL, NULL, 7),
 (23, 1, 15, 'General Evaluator''s report', 300, 'normal', 0, NULL, 'ge', NULL, NULL, NULL, 8),
 (24, 1, NULL, 'General Evaluator returns control to the TMOD', 60, 'normal', 0, NULL, 'ge', NULL, NULL, NULL, 130),
 (25, 1, NULL, 'TMOD hands over to the President', 120, 'normal', 0, NULL, 'tmod', NULL, NULL, NULL, 140),
 (26, 1, NULL, 'President''s closing remarks', 120, 'normal', 0, NULL, 'president', NULL, NULL, NULL, 150),
 (27, 1, NULL, 'Adjournment', 0, 'normal', 0, NULL, NULL, NULL, NULL, NULL, 160);
