-- Home page slider (2026-12-04). Import once into the live database in phpMyAdmin.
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
