CREATE DATABASE IF NOT EXISTS placement
  CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE placement;

CREATE TABLE users (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  email         VARCHAR(100) NOT NULL UNIQUE,
  salt          VARCHAR(32)  NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role          VARCHAR(10)  NOT NULL,
  verified      TINYINT      NOT NULL DEFAULT 0,
  created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chk_role CHECK (role IN ('student','company','admin'))
) ENGINE=InnoDB;

CREATE TABLE students (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  user_id      INT NOT NULL,
  full_name    VARCHAR(100) NOT NULL,
  admission_no VARCHAR(30)  NOT NULL UNIQUE,
  course       VARCHAR(100) NOT NULL,
  phone        VARCHAR(15),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE companies (
  id       INT AUTO_INCREMENT PRIMARY KEY,
  user_id  INT NOT NULL,
  name     VARCHAR(100) NOT NULL,
  location VARCHAR(100) NOT NULL,
  phone    VARCHAR(15),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE opportunities (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  company_id     INT NOT NULL,
  title          VARCHAR(150)  NOT NULL,
  description    VARCHAR(1000) NOT NULL,
  field          VARCHAR(60)   NOT NULL,
  slots          SMALLINT      NOT NULL DEFAULT 1,
  duration_weeks SMALLINT      NOT NULL DEFAULT 12,
  deadline       DATE          NOT NULL,
  created_at     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chk_slots    CHECK (slots BETWEEN 1 AND 999),
  CONSTRAINT chk_duration CHECK (duration_weeks > 0),
  FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE applications (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  student_id     INT NOT NULL,
  opportunity_id INT NOT NULL,
  statement      VARCHAR(1000) NOT NULL,
  status         VARCHAR(10)   NOT NULL DEFAULT 'pending',
  applied_at     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chk_status CHECK (status IN ('pending','approved','rejected')),
  CONSTRAINT uq_student_opportunity UNIQUE (student_id, opportunity_id),
  FOREIGN KEY (student_id)     REFERENCES students(id)      ON DELETE CASCADE,
  FOREIGN KEY (opportunity_id) REFERENCES opportunities(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE approvals (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  application_id INT NOT NULL,
  admin_id       INT NOT NULL,
  decision       VARCHAR(10) NOT NULL,
  remarks        VARCHAR(255),
  decided_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chk_decision CHECK (decision IN ('approved','rejected')),
  FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE,
  FOREIGN KEY (admin_id)       REFERENCES users(id)
) ENGINE=InnoDB;

DELIMITER //

CREATE PROCEDURE register_student(
  IN p_email VARCHAR(100), IN p_password VARCHAR(100),
  IN p_name VARCHAR(100),  IN p_adm VARCHAR(30),
  IN p_course VARCHAR(100), IN p_phone VARCHAR(15))
BEGIN
  DECLARE v_salt VARCHAR(32);
  IF CHAR_LENGTH(p_password) < 8 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Password must be at least 8 characters';
  END IF;
  SET v_salt = REPLACE(UUID(), '-', '');
  INSERT INTO users(email, salt, password_hash, role)
  VALUES (LOWER(TRIM(p_email)), v_salt, SHA2(CONCAT(v_salt, p_password), 256), 'student');
  INSERT INTO students(user_id, full_name, admission_no, course, phone)
  VALUES (LAST_INSERT_ID(), p_name, p_adm, p_course, p_phone);
END//

CREATE PROCEDURE register_company(
  IN p_email VARCHAR(100), IN p_password VARCHAR(100),
  IN p_name VARCHAR(100),  IN p_location VARCHAR(100), IN p_phone VARCHAR(15))
BEGIN
  DECLARE v_salt VARCHAR(32);
  IF CHAR_LENGTH(p_password) < 8 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Password must be at least 8 characters';
  END IF;
  SET v_salt = REPLACE(UUID(), '-', '');
  INSERT INTO users(email, salt, password_hash, role)
  VALUES (LOWER(TRIM(p_email)), v_salt, SHA2(CONCAT(v_salt, p_password), 256), 'company');
  INSERT INTO companies(user_id, name, location, phone)
  VALUES (LAST_INSERT_ID(), p_name, p_location, p_phone);
END//

-- Login: 401 if no row is returned, 403 if verified = 0
CREATE PROCEDURE login_check(IN p_email VARCHAR(100), IN p_password VARCHAR(100))
BEGIN
  SELECT id, role, verified
  FROM users
  WHERE email = LOWER(TRIM(p_email))
    AND password_hash = SHA2(CONCAT(salt, p_password), 256);
END//

CREATE PROCEDURE verify_account(IN p_user INT)
BEGIN
  UPDATE users SET verified = 1 WHERE id = p_user;
END//

-- Creates the administrator account (verified at once). Run once after importing this file.
CREATE PROCEDURE create_admin(IN p_email VARCHAR(100), IN p_password VARCHAR(100))
BEGIN
  DECLARE v_salt VARCHAR(32);
  IF CHAR_LENGTH(p_password) < 8 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Password must be at least 8 characters';
  END IF;
  SET v_salt = REPLACE(UUID(), '-', '');
  INSERT INTO users(email, salt, password_hash, role, verified)
  VALUES (LOWER(TRIM(p_email)), v_salt, SHA2(CONCAT(v_salt, p_password), 256), 'admin', 1);
END//
DELIMITER ;

DELIMITER //

CREATE TRIGGER trg_opportunity_rules
BEFORE INSERT ON opportunities
FOR EACH ROW
BEGIN
  IF NEW.deadline < CURDATE() THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'The deadline cannot be in the past.';
  END IF;
END//

CREATE TRIGGER trg_application_rules
BEFORE INSERT ON applications
FOR EACH ROW
BEGIN
  DECLARE v_deadline DATE;
  SELECT deadline INTO v_deadline
  FROM opportunities WHERE id = NEW.opportunity_id;

  IF v_deadline IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Opportunity not found';
  ELSEIF v_deadline < CURDATE() THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'The deadline for this opportunity has passed.';
  ELSEIF CHAR_LENGTH(TRIM(NEW.statement)) < 20 THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Write at least 20 characters about why you are suited.';
  END IF;
END//

DELIMITER ;
-- A second application to the same opportunity is refused by the
-- UNIQUE (student_id, opportunity_id) constraint.

DELIMITER //

CREATE PROCEDURE decide_application(
  IN p_app INT, IN p_admin INT,
  IN p_decision VARCHAR(10), IN p_remarks VARCHAR(255))
BEGIN
  DECLARE v_status VARCHAR(10);
  DECLARE v_student, v_opp, v_slots, v_filled INT;

  IF p_decision NOT IN ('approved','rejected') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Invalid decision';
  END IF;

  SELECT a.status, a.student_id, a.opportunity_id, o.slots
    INTO v_status, v_student, v_opp, v_slots
  FROM applications a JOIN opportunities o ON o.id = a.opportunity_id
  WHERE a.id = p_app FOR UPDATE;

  IF v_status IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Application not found';
  ELSEIF v_status <> 'pending' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'That application was already decided.';
  END IF;

  IF p_decision = 'approved' THEN
    SELECT COUNT(*) INTO v_filled FROM applications
    WHERE opportunity_id = v_opp AND status = 'approved';
    IF v_filled >= v_slots THEN
      SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'All slots for this opportunity are already filled.';
    END IF;
    IF EXISTS (SELECT 1 FROM applications
               WHERE student_id = v_student AND status = 'approved') THEN
      SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'This student already has an approved placement.';
    END IF;
  END IF;

  UPDATE applications SET status = p_decision WHERE id = p_app;
  INSERT INTO approvals(application_id, admin_id, decision, remarks)
  VALUES (p_app, p_admin, p_decision, p_remarks);
END//

DELIMITER ;

CREATE VIEW report_placed_students AS
SELECT s.full_name, s.admission_no, s.course,
       o.title, c.name AS company, o.duration_weeks
FROM applications a
JOIN students s      ON s.id = a.student_id
JOIN opportunities o ON o.id = a.opportunity_id
JOIN companies c     ON c.id = o.company_id
WHERE a.status = 'approved';

CREATE VIEW report_pending AS
SELECT s.full_name, s.admission_no, o.title, c.name AS company, a.applied_at
FROM applications a
JOIN students s      ON s.id = a.student_id
JOIN opportunities o ON o.id = a.opportunity_id
JOIN companies c     ON c.id = o.company_id
WHERE a.status = 'pending';

CREATE VIEW report_fill_rate AS
SELECT o.title, c.name AS company, o.slots, o.deadline,
       (SELECT COUNT(*) FROM applications x
        WHERE x.opportunity_id = o.id AND x.status = 'approved') AS filled
FROM opportunities o JOIN companies c ON c.id = o.company_id;
