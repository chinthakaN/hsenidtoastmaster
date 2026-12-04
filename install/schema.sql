-- hSenid Toastmasters website — schema. Import first, then seed.sql.
-- Works on MySQL 5.7+ and MariaDB 10.3+.
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL,
  phone VARCHAR(40) NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','member') NOT NULL DEFAULT 'member',
  status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  decided_at DATETIME NULL,
  decided_by INT UNSIGNED NULL,
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_attempts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL,
  failed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY ix_login_attempts_email (email, failed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS club (
  id TINYINT UNSIGNED PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  club_no VARCHAR(20) NOT NULL,
  area VARCHAR(20) NOT NULL,
  district VARCHAR(20) NOT NULL,
  about_text TEXT NULL,
  mission TEXT NULL,
  meeting_schedule VARCHAR(255) NULL,
  scheduled_start TIME NOT NULL DEFAULT '15:30:00',
  scheduled_end TIME NOT NULL DEFAULT '17:00:00',
  venue_address VARCHAR(255) NULL,
  attendance_note VARCHAR(255) NULL,
  contact_email VARCHAR(190) NULL,
  website_url VARCHAR(255) NULL,
  instagram_url VARCHAR(255) NULL,
  instagram_qr_image VARCHAR(100) NULL,
  logo_image VARCHAR(100) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS club_officers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(80) NOT NULL,
  user_id INT UNSIGNED NULL,
  display_name VARCHAR(120) NOT NULL DEFAULT '',
  phone VARCHAR(40) NULL,
  show_phone_public TINYINT(1) NOT NULL DEFAULT 0,
  sort_order INT NOT NULL DEFAULT 0,
  CONSTRAINT fk_officers_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS role_types (
  code VARCHAR(30) PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  allows_multiple TINYINT(1) NOT NULL DEFAULT 0,
  sort_order INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS timing_rules (
  segment VARCHAR(30) PRIMARY KEY,
  label VARCHAR(80) NOT NULL,
  green_sec INT NOT NULL,
  amber_sec INT NOT NULL,
  red_sec INT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS agenda_templates (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS template_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  template_id INT UNSIGNED NOT NULL,
  parent_id INT UNSIGNED NULL,
  title VARCHAR(200) NOT NULL,
  duration_sec INT NOT NULL DEFAULT 0,
  kind ENUM('normal','speech_block') NOT NULL DEFAULT 'normal',
  intro_sec INT NOT NULL DEFAULT 0,
  override_sec INT NULL,
  role_code VARCHAR(30) NULL,
  per_each_sec INT NULL,
  per_each_role VARCHAR(30) NULL,
  card_segment VARCHAR(30) NULL,
  sort_order INT NOT NULL DEFAULT 0,
  KEY ix_template_items_template (template_id),
  CONSTRAINT fk_template_items_template FOREIGN KEY (template_id) REFERENCES agenda_templates(id) ON DELETE CASCADE,
  CONSTRAINT fk_template_items_parent FOREIGN KEY (parent_id) REFERENCES template_items(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS meetings (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  number INT UNSIGNED NOT NULL,
  meeting_date DATE NOT NULL,
  start_time TIME NOT NULL DEFAULT '15:30:00',
  meeting_type VARCHAR(40) NOT NULL DEFAULT 'Regular',
  theme VARCHAR(150) NULL,
  banner_image VARCHAR(100) NULL,
  theme_image VARCHAR(100) NULL,
  venue VARCHAR(255) NULL,
  online_allowed TINYINT(1) NOT NULL DEFAULT 0,
  online_link VARCHAR(255) NULL,
  word_of_day VARCHAR(80) NULL,
  word_pos VARCHAR(40) NULL,
  word_meaning VARCHAR(255) NULL,
  word_example VARCHAR(255) NULL,
  phrase_of_day VARCHAR(120) NULL,
  phrase_type VARCHAR(40) NULL,
  phrase_meaning VARCHAR(255) NULL,
  phrase_example1 VARCHAR(255) NULL,
  phrase_example2 VARCHAR(255) NULL,
  status ENUM('draft','published') NOT NULL DEFAULT 'draft',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_meetings_number (number),
  KEY ix_meetings_date (meeting_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS meeting_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  meeting_id INT UNSIGNED NOT NULL,
  parent_id INT UNSIGNED NULL,
  title VARCHAR(200) NOT NULL,
  duration_sec INT NOT NULL DEFAULT 0,
  kind ENUM('normal','speech_block') NOT NULL DEFAULT 'normal',
  intro_sec INT NOT NULL DEFAULT 0,
  override_sec INT NULL,
  role_code VARCHAR(30) NULL,
  per_each_sec INT NULL,
  per_each_role VARCHAR(30) NULL,
  card_segment VARCHAR(30) NULL,
  sort_order INT NOT NULL DEFAULT 0,
  KEY ix_meeting_items_meeting (meeting_id),
  CONSTRAINT fk_meeting_items_meeting FOREIGN KEY (meeting_id) REFERENCES meetings(id) ON DELETE CASCADE,
  CONSTRAINT fk_meeting_items_parent FOREIGN KEY (parent_id) REFERENCES meeting_items(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS role_assignments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  meeting_id INT UNSIGNED NOT NULL,
  role_code VARCHAR(30) NOT NULL,
  user_id INT UNSIGNED NULL,
  guest_name VARCHAR(120) NULL,
  sort_order INT NOT NULL DEFAULT 0,
  KEY ix_role_assignments_meeting (meeting_id),
  CONSTRAINT fk_role_assignments_meeting FOREIGN KEY (meeting_id) REFERENCES meetings(id) ON DELETE CASCADE,
  CONSTRAINT fk_role_assignments_role FOREIGN KEY (role_code) REFERENCES role_types(code),
  CONSTRAINT fk_role_assignments_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS speeches (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  meeting_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NULL,
  guest_name VARCHAR(120) NULL,
  pathway VARCHAR(80) NULL,
  level_project VARCHAR(40) NULL,
  title VARCHAR(200) NULL,
  min_minutes TINYINT UNSIGNED NOT NULL DEFAULT 5,
  max_minutes TINYINT UNSIGNED NOT NULL DEFAULT 7,
  sort_order INT NOT NULL DEFAULT 0,
  KEY ix_speeches_meeting (meeting_id),
  CONSTRAINT fk_speeches_meeting FOREIGN KEY (meeting_id) REFERENCES meetings(id) ON DELETE CASCADE,
  CONSTRAINT fk_speeches_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS speech_evaluators (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  speech_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NULL,
  guest_name VARCHAR(120) NULL,
  KEY ix_speech_evaluators_speech (speech_id),
  CONSTRAINT fk_speech_evaluators_speech FOREIGN KEY (speech_id) REFERENCES speeches(id) ON DELETE CASCADE,
  CONSTRAINT fk_speech_evaluators_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE IF NOT EXISTS home_slides (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  image VARCHAR(100) NOT NULL,
  heading VARCHAR(120) NULL,
  body VARCHAR(300) NULL,
  button_label VARCHAR(40) NULL,
  button_url VARCHAR(255) NULL,
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  show_from DATE NULL,
  show_until DATE NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
