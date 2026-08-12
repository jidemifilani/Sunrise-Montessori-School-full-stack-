-- Montessori School Website — MySQL schema
-- Import via phpMyAdmin or: mysql -u user -p montessori_db < schema.sql
--
-- If montessori_db already exists (e.g. created ahead of time via phpMyAdmin or an
-- ad-hoc `CREATE DATABASE`), "IF NOT EXISTS" below silently skips the CHARACTER SET
-- clause too, leaving the DB on the server's default charset (often latin1) — which
-- then silently corrupts/rejects any non-ASCII character (accented names, en-dashes,
-- ₦, emoji) in every table. The ALTER DATABASE line re-asserts utf8mb4 either way,
-- and every CREATE TABLE below also states its charset explicitly rather than relying
-- on inheriting the database default, so this can't happen even on any InnoDB/MySQL
-- default combination.
CREATE DATABASE IF NOT EXISTS montessori_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER DATABASE montessori_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE montessori_db;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(160) NOT NULL UNIQUE,
  phone VARCHAR(40) NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','staff','parent') NOT NULL DEFAULT 'parent',
  status ENUM('active','disabled') NOT NULL DEFAULT 'active',
  failed_attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
  locked_until DATETIME NULL,
  must_change_password TINYINT(1) NOT NULL DEFAULT 0,
  totp_secret VARCHAR(32) NULL,
  totp_enabled TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Admin-managed list of classes (see admin/classes.php). Every class_level column
-- elsewhere is a plain string, not a foreign key to this table — renaming a class here
-- cascades those strings via UPDATE (see admin/classes.php), but historical records
-- are never auto-deleted just because a class is later removed from this list.
CREATE TABLE classes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(60) NOT NULL UNIQUE,
  sort_order INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Admin-managed subject list per class, used by Results Entry so class teachers pick
-- a subject instead of free-typing one each time.
CREATE TABLE subjects (
  id INT AUTO_INCREMENT PRIMARY KEY,
  class_level VARCHAR(60) NOT NULL,
  name VARCHAR(100) NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_class_subject (class_level, name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE students (
  id INT AUTO_INCREMENT PRIMARY KEY,
  parent_user_id INT NOT NULL,
  name VARCHAR(120) NOT NULL,
  dob DATE,
  class_level VARCHAR(60) NOT NULL,
  admission_no VARCHAR(30) UNIQUE,
  status ENUM('active','withdrawn','graduated') NOT NULL DEFAULT 'active',
  photo VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (parent_user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Time-limited, single-use tokens for the "Forgot Password" flow (see forgot-password.php
-- / reset-password.php). A row is deleted the moment it's used or once expired lookups
-- naturally stop matching it (no cron needed — expired rows are just inert clutter).
CREATE TABLE password_reset_tokens (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  token_hash VARCHAR(64) NOT NULL UNIQUE,
  expires_at DATETIME NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Admin-managed academic sessions (e.g. "2026/2027"), used by Results Entry so staff
-- pick a session instead of free-typing one each time.
CREATE TABLE academic_sessions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(20) NOT NULL UNIQUE,
  sort_order INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Parent/staff self-service privacy requests (export or delete their data). Admin
-- fulfils these manually via Admin -> Data Requests — this table is the request queue,
-- not an automated eraser, since deletion has real business/legal tradeoffs a human
-- should weigh (unpaid invoices, safeguarding records, etc.).
CREATE TABLE data_requests (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  request_type ENUM('export','delete') NOT NULL,
  status ENUM('pending','fulfilled') NOT NULL DEFAULT 'pending',
  notes TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  fulfilled_at DATETIME NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Downloadable policy/permission-slip documents (see admin/documents.php).
CREATE TABLE documents (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  file_path VARCHAR(255) NOT NULL,
  uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tour_requests (
  id INT AUTO_INCREMENT PRIMARY KEY,
  parent_name VARCHAR(120) NOT NULL,
  email VARCHAR(160) NOT NULL,
  phone VARCHAR(40) NOT NULL,
  preferred_date DATE NOT NULL,
  visitor_count TINYINT UNSIGNED NOT NULL DEFAULT 1,
  notes TEXT,
  status ENUM('new','confirmed','completed','cancelled') NOT NULL DEFAULT 'new',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE newsletter_subscribers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(160) NOT NULL UNIQUE,
  subscribed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE faqs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  question VARCHAR(255) NOT NULL,
  answer TEXT NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE applications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  child_name VARCHAR(120) NOT NULL,
  dob DATE NOT NULL,
  programme VARCHAR(60) NOT NULL,
  parent_name VARCHAR(120) NOT NULL,
  parent_email VARCHAR(160) NOT NULL,
  parent_phone VARCHAR(40) NOT NULL,
  message TEXT,
  status ENUM('new','reviewed','admitted','declined') NOT NULL DEFAULT 'new',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE enquiries (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(160) NOT NULL,
  phone VARCHAR(40),
  message TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE news (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  slug VARCHAR(220) NOT NULL UNIQUE,
  body TEXT NOT NULL,
  image VARCHAR(255),
  published_at DATETIME,
  deleted_at DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE events (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  event_date DATE NOT NULL,
  location VARCHAR(160),
  details TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE gallery (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(160),
  image_path VARCHAR(255) NOT NULL,
  deleted_at DATETIME NULL,
  uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE announcements (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  body TEXT NOT NULL,
  audience ENUM('all','parents') NOT NULL DEFAULT 'parents',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE results (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  term ENUM('First','Second','Third') NOT NULL,
  session VARCHAR(12) NOT NULL,           -- e.g. 2026/2027
  subject VARCHAR(80) NOT NULL,
  ca_score DECIMAL(5,2) NOT NULL DEFAULT 0,   -- continuous assessment / test score
  exam_score DECIMAL(5,2) NOT NULL DEFAULT 0,
  score DECIMAL(5,2) NOT NULL,                -- ca_score + exam_score, stored (not generated) for simple portability
  grade VARCHAR(4),
  remark VARCHAR(160),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
  UNIQUE KEY uniq_result (student_id, term, session, subject)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Admin-designed grading scale (see admin/grade-scale.php) — calc_grade() in
-- includes/helpers.php reads this instead of hardcoding bands, so each school can set
-- its own cutoffs/labels for a "typical Nigerian" report card grading key.
CREATE TABLE grade_scale (
  id INT AUTO_INCREMENT PRIMARY KEY,
  grade VARCHAR(4) NOT NULL,
  min_score DECIMAL(5,2) NOT NULL,
  max_score DECIMAL(5,2) NOT NULL,
  label VARCHAR(40) NOT NULL,     -- e.g. "Excellent"
  sort_order INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Psychomotor/affective skill categories rated per student per term, the way Nigerian
-- report cards typically rate handwriting, punctuality, neatness, etc. alongside academics.
CREATE TABLE skill_categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  domain ENUM('psychomotor','affective') NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE student_skills (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  category_id INT NOT NULL,
  term ENUM('First','Second','Third') NOT NULL,
  session VARCHAR(12) NOT NULL,
  rating TINYINT UNSIGNED NOT NULL,   -- 1-5
  updated_by INT NOT NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_student_skill (student_id, category_id, term, session),
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
  FOREIGN KEY (category_id) REFERENCES skill_categories(id) ON DELETE CASCADE,
  FOREIGN KEY (updated_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Overall class-teacher / head-of-school remark for a student's report card that term
-- (separate from the per-subject remark already on `results`).
CREATE TABLE report_remarks (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  term ENUM('First','Second','Third') NOT NULL,
  session VARCHAR(12) NOT NULL,
  teacher_remark VARCHAR(300),
  principal_remark VARCHAR(300),
  updated_by INT NOT NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_report_remark (student_id, term, session),
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
  FOREIGN KEY (updated_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Single-row school-wide report card configuration (see admin/report-settings.php) —
-- this is the "admin designs the format" control panel: CA/exam weighting and which
-- optional sections print on the report card.
CREATE TABLE report_card_settings (
  id TINYINT PRIMARY KEY DEFAULT 1,
  ca_max DECIMAL(5,2) NOT NULL DEFAULT 40,
  exam_max DECIMAL(5,2) NOT NULL DEFAULT 60,
  show_position TINYINT(1) NOT NULL DEFAULT 1,
  show_class_average TINYINT(1) NOT NULL DEFAULT 1,
  show_skills TINYINT(1) NOT NULL DEFAULT 1,
  show_photo TINYINT(1) NOT NULL DEFAULT 1,
  show_signatures TINYINT(1) NOT NULL DEFAULT 1,
  next_term_begins DATE NULL,
  grading_note VARCHAR(255),
  footer_note VARCHAR(255) NULL,
  watermark_text VARCHAR(60) NULL,
  show_attendance TINYINT(1) NOT NULL DEFAULT 1,
  show_cumulative_average TINYINT(1) NOT NULL DEFAULT 0,
  show_motto TINYINT(1) NOT NULL DEFAULT 0,
  show_confidential_notice TINYINT(1) NOT NULL DEFAULT 0,
  show_term_dates TINYINT(1) NOT NULL DEFAULT 1,
  show_remark_column TINYINT(1) NOT NULL DEFAULT 1,
  show_reference_number TINYINT(1) NOT NULL DEFAULT 1,
  header_style ENUM('classic','banner') NOT NULL DEFAULT 'classic',
  report_accent_color VARCHAR(7) NULL,
  table_style ENUM('bordered','striped') NOT NULL DEFAULT 'bordered'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE fee_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  class_level VARCHAR(60) NOT NULL,
  term ENUM('First','Second','Third') NOT NULL,
  session VARCHAR(12) NOT NULL,
  description VARCHAR(160) NOT NULL,
  amount DECIMAL(12,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE invoices (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  fee_item_id INT NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  status ENUM('unpaid','paid') NOT NULL DEFAULT 'unpaid',
  paystack_ref VARCHAR(64),
  paid_at DATETIME,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
  FOREIGN KEY (fee_item_id) REFERENCES fee_items(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Rate-limits public forms (contact/admissions). Stores a hash of the submitter's IP, not the IP itself.
CREATE TABLE form_throttle (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ip_hash VARCHAR(64) NOT NULL,
  form VARCHAR(30) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_throttle (ip_hash, form, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Which staff/admin can mark attendance and curriculum progress for which class.
-- Admins bypass this and can manage every class; it only restricts the 'staff' role.
CREATE TABLE class_teachers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  class_level VARCHAR(60) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_teacher_class (user_id, class_level),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE attendance (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  attendance_date DATE NOT NULL,
  status ENUM('present','absent','late') NOT NULL DEFAULT 'present',
  note VARCHAR(255),
  marked_by INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_student_date (student_id, attendance_date),
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
  FOREIGN KEY (marked_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- The master library of Montessori materials/activities per class level.
CREATE TABLE curriculum_activities (
  id INT AUTO_INCREMENT PRIMARY KEY,
  class_level VARCHAR(60) NOT NULL,
  area VARCHAR(60) NOT NULL,
  name VARCHAR(160) NOT NULL,
  description VARCHAR(255),
  sort_order INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Per-child progress against the curriculum library.
CREATE TABLE student_activity_progress (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  activity_id INT NOT NULL,
  status ENUM('introduced','practicing','mastered') NOT NULL DEFAULT 'introduced',
  updated_by INT NOT NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_student_activity (student_id, activity_id),
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
  FOREIGN KEY (activity_id) REFERENCES curriculum_activities(id) ON DELETE CASCADE,
  FOREIGN KEY (updated_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Class-wide weekly "what we're working on" log, visible to all parents in that class.
CREATE TABLE class_activity_log (
  id INT AUTO_INCREMENT PRIMARY KEY,
  class_level VARCHAR(60) NOT NULL,
  week_start DATE NOT NULL,
  title VARCHAR(200) NOT NULL,
  details TEXT,
  created_by INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Admin-editable text for public pages. field_key values are defined in code
-- (see includes/content.php's page_content_schema()); a missing row just means
-- the page falls back to its built-in default text.
CREATE TABLE page_content (
  id INT AUTO_INCREMENT PRIMARY KEY,
  page VARCHAR(40) NOT NULL,
  field_key VARCHAR(60) NOT NULL,
  content TEXT,
  updated_by INT NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_page_field (page, field_key),
  FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Admin-defined extra questions shown on the public admissions form, in addition
-- to the fixed core fields (child name, DOB, programme, parent contact details).
CREATE TABLE admission_form_fields (
  id INT AUTO_INCREMENT PRIMARY KEY,
  field_key VARCHAR(60) NOT NULL UNIQUE,
  label VARCHAR(160) NOT NULL,
  field_type ENUM('text','textarea','select','checkbox','date') NOT NULL DEFAULT 'text',
  options TEXT NULL,
  required TINYINT(1) NOT NULL DEFAULT 0,
  sort_order INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE application_field_values (
  id INT AUTO_INCREMENT PRIMARY KEY,
  application_id INT NOT NULL,
  field_key VARCHAR(60) NOT NULL,
  value TEXT,
  FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE clubs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  slug VARCHAR(140) NOT NULL UNIQUE,
  description TEXT,
  photo VARCHAR(255) NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Which staff/admin can post activities for which club. Admins bypass this and can
-- manage every club; it only restricts the 'staff' role (mirrors class_teachers).
CREATE TABLE club_teachers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  club_id INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_teacher_club (user_id, club_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (club_id) REFERENCES clubs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- media_type 'video_url' embeds YouTube/Vimeo only (validated + normalised in
-- includes/clubs.php) — no raw video file hosting, to keep storage/security bounded.
CREATE TABLE club_activities (
  id INT AUTO_INCREMENT PRIMARY KEY,
  club_id INT NOT NULL,
  title VARCHAR(200) NOT NULL,
  details TEXT,
  media_type ENUM('none','image','video_url') NOT NULL DEFAULT 'none',
  media_path VARCHAR(255) NULL,
  media_url VARCHAR(500) NULL,
  posted_at DATE NOT NULL,
  created_by INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (club_id) REFERENCES clubs(id) ON DELETE CASCADE,
  FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Optional age-range (in months) per class, used by the Class/Age Finder on the
-- Programmes page. NULL means "not configured" — the finder skips classes with no range.
ALTER TABLE classes ADD COLUMN min_age_months INT NULL AFTER sort_order;
ALTER TABLE classes ADD COLUMN max_age_months INT NULL AFTER min_age_months;

-- Optional free-text category for filtering the public News page (see news.php).
ALTER TABLE news ADD COLUMN category VARCHAR(40) NULL AFTER image;

-- Public staff/teacher directory (see team.php / admin/staff-directory.php). Kept
-- separate from `users` (login credentials) since not every staff account should be
-- shown publicly — show_on_site is an explicit admin opt-in per profile.
CREATE TABLE staff_profiles (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL UNIQUE,
  title VARCHAR(120) NOT NULL,
  bio TEXT,
  photo VARCHAR(255) NULL,
  show_on_site TINYINT(1) NOT NULL DEFAULT 0,
  sort_order INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Admin-managed term start/end dates per session (see term-dates.php / admin/term-dates.php).
CREATE TABLE term_dates (
  id INT AUTO_INCREMENT PRIMARY KEY,
  session VARCHAR(12) NOT NULL,
  term ENUM('First','Second','Third') NOT NULL,
  start_date DATE NOT NULL,
  end_date DATE NOT NULL,
  half_term_date DATE NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_term (session, term)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Site-wide dismissible alert banner (see admin/site-alerts.php). Multiple rows can
-- exist for history, but only the most recent `active=1` row is ever shown.
CREATE TABLE site_alerts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  message VARCHAR(500) NOT NULL,
  level ENUM('info','warning','critical') NOT NULL DEFAULT 'info',
  active TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Admin-managed uniform/supplies checklist per class (see uniform.php / admin/uniform-items.php).
CREATE TABLE uniform_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  class_level VARCHAR(60) NOT NULL,
  category ENUM('uniform','supplies') NOT NULL DEFAULT 'uniform',
  item VARCHAR(160) NOT NULL,
  notes VARCHAR(255) NULL,
  sort_order INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Curated links/articles for parents (see resources.php / admin/resources.php).
CREATE TABLE parent_resources (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  description VARCHAR(500),
  url VARCHAR(500) NULL,
  sort_order INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Admin-set seats-per-class-per-session, used to compute the "seats remaining" widget
-- on Programmes/Admissions (capacity minus active students in that class).
CREATE TABLE class_capacity (
  id INT AUTO_INCREMENT PRIMARY KEY,
  class_level VARCHAR(60) NOT NULL,
  session VARCHAR(12) NOT NULL,
  capacity INT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_capacity (class_level, session)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Public staff vacancy listings and the applications submitted against them
-- (see careers.php / admin/careers.php / admin/job-applications.php).
CREATE TABLE job_postings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(160) NOT NULL,
  department VARCHAR(100),
  location VARCHAR(120) NULL,
  employment_type ENUM('full-time','part-time','contract') NOT NULL DEFAULT 'full-time',
  deadline DATE NULL,
  description TEXT NOT NULL,
  requirements TEXT NOT NULL,      -- one requirement per line, rendered as a bullet list
  responsibilities TEXT NULL,      -- one responsibility per line, rendered as a bullet list
  active TINYINT(1) NOT NULL DEFAULT 1,
  posted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE job_applications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  job_id INT NOT NULL,
  applicant_name VARCHAR(120) NOT NULL,
  email VARCHAR(160) NOT NULL,
  phone VARCHAR(40) NOT NULL,
  cover_note TEXT,
  resume_path VARCHAR(255) NULL,
  status ENUM('new','reviewed','shortlisted','rejected','hired') NOT NULL DEFAULT 'new',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (job_id) REFERENCES job_postings(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Parent-submitted testimonials, admin-moderated before they appear on testimonials.php.
CREATE TABLE testimonials (
  id INT AUTO_INCREMENT PRIMARY KEY,
  author_name VARCHAR(120) NOT NULL,
  relationship VARCHAR(100) NULL,
  quote TEXT NOT NULL,
  status ENUM('pending','approved') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Default admin: admin@school.local / Admin@1234 — must_change_password forces a reset on first login
INSERT INTO users (name,email,password_hash,role,must_change_password) VALUES
('Site Administrator','admin@school.local','$2y$10$Tsa5L3.3DoLYh7CFPZp1W.eAEWkNlaC1gCKSBibKh9ljI1VD19VRy','admin',1);

-- Sample content
INSERT INTO news (title,slug,body,published_at) VALUES
('Welcome to Our New Website','welcome-new-website','We are delighted to launch our new school website. Explore our programmes and apply online.',NOW()),
('Term Begins September 8','term-begins-september','The new academic session begins on Monday 8 September. We look forward to welcoming all families.',NOW());
INSERT INTO events (title,event_date,location,details) VALUES
('Open Day','2026-09-20','School Campus','Observe our Montessori classrooms in session and meet the guides.'),
('Parent Orientation','2026-09-05','Main Hall','Orientation for new and returning families.');
-- Starter classes — customise freely via Admin → Classes.
INSERT INTO classes (name,sort_order) VALUES ('Toddler',1),('Primary',2),('Elementary',3);

-- Starter academic session — customise freely via Admin → Sessions.
INSERT INTO academic_sessions (name,sort_order) VALUES ('2026/2027',1);

-- Starter grading scale — customise freely via Admin → Grading Scale.
INSERT INTO grade_scale (grade,min_score,max_score,label,sort_order) VALUES
('A',75,100,'Excellent',1),
('B',60,74.99,'Very Good',2),
('C',50,59.99,'Good',3),
('D',40,49.99,'Pass',4),
('F',0,39.99,'Fail',5);

-- Starter psychomotor/affective skill categories — customise via Admin → Skill Categories.
INSERT INTO skill_categories (name,domain,sort_order) VALUES
('Handwriting','psychomotor',1),
('Verbal Fluency','psychomotor',2),
('Sports & Games','psychomotor',3),
('Musical Skills','psychomotor',4),
('Craft & Art','psychomotor',5),
('Punctuality','affective',1),
('Neatness','affective',2),
('Honesty','affective',3),
('Politeness','affective',4),
('Relationship with Others','affective',5),
('Attentiveness','affective',6);

INSERT INTO report_card_settings (id,ca_max,exam_max,show_position,show_class_average,show_skills,grading_note)
VALUES (1,40,60,1,1,1,'CA = Continuous Assessment (Test), out of 40. Exam is out of 60. Total is out of 100.');

-- Starter FAQs — customise freely via Admin → FAQs.
INSERT INTO faqs (question,answer,sort_order) VALUES
('What age does my child need to be to start?','We welcome children from 18 months in our Toddler Community, through Primary (3-6 years) and Elementary (6-12 years).',1),
('Do you follow a religious curriculum?','No — we are a secular school following the authentic Montessori method, welcoming families of all backgrounds.',2),
('Can I visit before applying?','Yes, we encourage it. Use the "Book a Campus Tour" form to arrange a convenient time to observe a classroom in session.',3),
('How do I apply?','Submit the online Admissions form. Our team will follow up to arrange an observation visit and, subject to availability, an offer.',4),
('Do you offer transportation?','Please contact the school office directly to discuss transportation arrangements for your area.',5),
('How can I pay school fees?','Once enrolled, parents log in to the Parent Portal and pay securely online via Paystack, or contact the office for other arrangements.',6);

-- Starter subjects per class — customise freely via Admin → Results Entry.
INSERT INTO subjects (class_level,name,sort_order) VALUES
('Toddler','Language',1),('Toddler','Practical Life',2),('Toddler','Sensorial',3),
('Primary','Language',1),('Primary','Mathematics',2),('Primary','Practical Life',3),('Primary','Sensorial',4),('Primary','Culture',5),
('Elementary','English',1),('Elementary','Mathematics',2),('Elementary','Science',3),('Elementary','Social Studies',4),('Elementary','French',5);

INSERT INTO clubs (name,slug,description) VALUES
('Chess Club','chess-club','Weekly chess sessions building patience, strategy and quiet concentration for Primary and Elementary children.'),
('Art & Craft Club','art-craft-club','Open-ended painting, sculpture and craft projects that let children explore materials and self-expression.'),
('Gardening Club','gardening-club','Hands-on care of the school garden beds — planting, watering, harvesting, and learning where food comes from.'),
('Coding Club','coding-club','An introductory, screen-light approach to computational thinking through unplugged games and simple block coding.');

-- Starter Montessori curriculum library — customise freely via Admin → Curriculum.
-- Starter age ranges matching the starter class names above — customise via Admin -> Classes.
UPDATE classes SET min_age_months=18, max_age_months=36 WHERE name='Toddler';
UPDATE classes SET min_age_months=36, max_age_months=72 WHERE name='Primary';
UPDATE classes SET min_age_months=72, max_age_months=144 WHERE name='Elementary';

-- Starter parent resources — customise freely via Admin -> Parent Resources.
INSERT INTO parent_resources (title,description,url,sort_order) VALUES
('Montessori at Home: Practical Life Ideas','Simple everyday tasks — pouring, folding, sweeping — that build the same independence we foster in the classroom.',NULL,1),
('Choosing Montessori-Friendly Toys','What to look for (and avoid) when adding toys and materials to your child''s space at home.',NULL,2),
('Supporting a Smooth Morning Routine','How a predictable, child-led morning routine reduces friction and builds independence before the school day even starts.',NULL,3);

-- Starter testimonials, already approved — customise or remove via Admin -> Testimonials.
INSERT INTO testimonials (author_name,relationship,quote,status) VALUES
('A Parent','Parent, Toddler Community','My daughter has blossomed since joining the Toddler Community — she dresses herself, sets the table, and asks endless questions.','approved'),
('A Parent','Parent, Elementary','The mixed-age classroom means my son learns as much from teaching younger children as he does from the guides themselves.','approved'),
('A Parent','Parent, Primary','Visiting the Casa classroom, you can feel the calm concentration. It''s exactly what we hoped Montessori would be.','approved');

INSERT INTO curriculum_activities (class_level,area,name,description,sort_order) VALUES
('Toddler','Practical Life','Pouring Water','Pouring between two small jugs to build coordination and concentration.',1),
('Toddler','Practical Life','Spooning Activity','Transferring objects spoon to spoon to refine grip and control.',2),
('Toddler','Practical Life','Dressing Frame — Buttons','Practising buttoning on a frame to build self-dressing independence.',3),
('Toddler','Sensorial','Object Permanence Box','Posting a ball through a hole and retrieving it to understand object permanence.',4),
('Toddler','Sensorial','Nesting Cups','Ordering cups by size to develop visual discrimination.',5),
('Toddler','Language','First Sounds (I Spy)','Simple sound games to build phonemic awareness before letters.',6),
('Toddler','Motor','Walking on the Line','Walking heel-to-toe along a taped line to build balance and body control.',7),

('Primary','Practical Life','Pouring & Polishing','Refined pouring, spooning and polishing exercises for care of self and environment.',1),
('Primary','Sensorial','Pink Tower','Ten pink cubes graded by size, building visual-spatial discrimination.',2),
('Primary','Sensorial','Brown Stair','Ten brown prisms graded by width, refining discrimination of dimension.',3),
('Primary','Sensorial','Colour Tablets','Matching and grading tablets by colour and shade.',4),
('Primary','Language','Sandpaper Letters','Tracing textured letters while saying their sound, linking touch and phonics.',5),
('Primary','Language','Moveable Alphabet','Building words with cut-out letters before the child can physically write.',6),
('Primary','Mathematics','Number Rods','Ten rods of increasing length introducing quantity one to ten.',7),
('Primary','Mathematics','Golden Beads — Decimal System','Concrete introduction to units, tens, hundreds and thousands.',8),
('Primary','Culture','Continent Map & Globe','Introducing world geography through a puzzle map and land/water globe.',9),

('Elementary','Language','Word Study & Grammar Symbols','Analysing sentence structure using the Montessori grammar symbol set.',1),
('Elementary','Mathematics','Stamp Game','Concrete practice of the four operations using place-value stamps.',2),
('Elementary','Mathematics','Checkerboard — Multiplication','Large-number multiplication made concrete on the decimal checkerboard.',3),
('Elementary','Geometry','Geometric Solids','Exploring 3D forms and their properties through hands-on materials.',4),
('Elementary','Cosmic Education','Great Lessons — Coming of the Universe','The first Great Lesson: an inspiring story of the formation of the universe and Earth.',5),
('Elementary','Cosmic Education','Timeline of Life','A visual timeline exploring the emergence of life on Earth.',6),
('Elementary','Culture','Botany Cabinet','Learning leaf shapes and plant classification through hands-on nomenclature.',7),
('Elementary','Research','Going-Out Research Project','A self-directed research project culminating in a presentation to the class.',8);

-- Single-row site branding overrides (see admin/site-settings.php). NULL columns mean
-- "not overridden yet" — the site falls back to the SCHOOL_LOGO/COLOR_* constants in
-- includes/config.php, so a fresh install looks identical until an admin changes something.
CREATE TABLE site_settings (
  id TINYINT PRIMARY KEY DEFAULT 1,
  logo_path VARCHAR(255) NULL,
  color_primary VARCHAR(7) NULL,
  color_accent VARCHAR(7) NULL,
  color_dark VARCHAR(7) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO site_settings (id) VALUES (1);

-- Homepage hero slider images, admin-managed (see admin/site-settings.php). Seeded with
-- the site's original 4 static images so the homepage looks unchanged until edited.
CREATE TABLE hero_slides (
  id INT AUTO_INCREMENT PRIMARY KEY,
  image_path VARCHAR(255) NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO hero_slides (image_path, sort_order) VALUES
('assets/img/hero.jpg', 1),
('assets/img/programme-toddler.jpg', 2),
('assets/img/programme-primary.jpg', 3),
('assets/img/programme-elementary.jpg', 4);

-- Named, single-image content slots referenced by key from PHP (site_image($pdo,'key')),
-- e.g. the three programme photos reused on the homepage and Programmes page. A missing
-- key just falls back to the page's built-in default image.
CREATE TABLE site_images (
  img_key VARCHAR(60) PRIMARY KEY,
  image_path VARCHAR(255) NOT NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
