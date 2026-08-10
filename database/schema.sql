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
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (parent_user_id) REFERENCES users(id) ON DELETE CASCADE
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
  score DECIMAL(5,2) NOT NULL,
  grade VARCHAR(4),
  remark VARCHAR(160),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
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
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_page_field (page, field_key)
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
