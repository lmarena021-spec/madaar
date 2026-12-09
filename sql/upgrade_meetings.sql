-- =============================================================
--  مَدار · Madar Study OS — Meetings
--  Idempotent. Includes:
--    1. consultation_sessions (with draft + SMS hooks)
--    2. sms_log
-- =============================================================
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ----------------------------------------------------------
-- 1. consultation_sessions
-- ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS consultation_sessions (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  advisor_id      INT UNSIGNED NOT NULL,
  student_id      INT UNSIGNED NOT NULL,
  title           VARCHAR(150) NOT NULL,
  session_type    ENUM('consultation','class') NOT NULL DEFAULT 'consultation',
  draft_group_id  VARCHAR(40) DEFAULT NULL,
  session_date    DATE NOT NULL,
  session_time    TIME NULL,
  notes           TEXT NULL,
  status          ENUM('draft','scheduled','completed','cancelled') NOT NULL DEFAULT 'draft',
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_session_student (student_id, status, session_date),
  KEY idx_session_advisor (advisor_id, status, session_date),
  KEY idx_session_type    (advisor_id, session_type, session_date),
  KEY idx_session_draft   (advisor_id, draft_group_id, status),
  CONSTRAINT fk_sess_student FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_sess_advisor FOREIGN KEY (advisor_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- 2. sms_log
-- ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS sms_log (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id         INT UNSIGNED NOT NULL,
  phone           VARCHAR(20) NOT NULL,
  message         TEXT NOT NULL,
  template_type   VARCHAR(40) NOT NULL,
  related_id      INT UNSIGNED NOT NULL,
  status          ENUM('pending','sent','failed') NOT NULL DEFAULT 'pending',
  api_response    TEXT NULL,
  api_message_id  VARCHAR(40) NULL,
  error_message   VARCHAR(255) NULL,
  sent_at         DATETIME NULL,
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  INDEX idx_sms_user         (user_id, created_at),
  INDEX idx_sms_related      (related_id, template_type),
  INDEX idx_sms_status       (status, created_at),
  INDEX idx_sms_template_type (template_type, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
