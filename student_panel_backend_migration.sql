-- Yorkshire Institute LMS: Student Panel backend schema extension
-- Review-only migration. Do not execute until approved.
-- Target: the existing MySQL/InnoDB schema; run once after backup and review.
-- This migration does not drop tables, columns, indexes, or records.
-- It adds nullable/defaulted metadata, relational tables, and reference rows.
-- Existing records are not assigned inferred enrollments, sessions, results,
-- or audiences.

-- Shared private-file metadata. Store only opaque storage keys here; never
-- expose storage_key as a public URL. Authorization remains an application concern.
CREATE TABLE IF NOT EXISTS private_files (
    id INT NOT NULL AUTO_INCREMENT,
    storage_key VARCHAR(255) NOT NULL,
    original_filename VARCHAR(255) NOT NULL,
    mime_type VARCHAR(127) NOT NULL,
    size_bytes BIGINT UNSIGNED NOT NULL,
    sha256 CHAR(64) NULL,
    uploaded_by_users_id INT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_private_files_storage_key (storage_key),
    KEY idx_private_files_uploaded_by (uploaded_by_users_id),
    CONSTRAINT fk_private_files_uploaded_by
        FOREIGN KEY (uploaded_by_users_id) REFERENCES users (id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Course offerings can target multiple intakes without duplicating offering data.
CREATE TABLE IF NOT EXISTS course_offering_intakes (
    course_offerings_id INT NOT NULL,
    intake_id INT NOT NULL,
    PRIMARY KEY (course_offerings_id, intake_id),
    KEY idx_course_offering_intakes_intake (intake_id),
    CONSTRAINT fk_course_offering_intakes_offering
        FOREIGN KEY (course_offerings_id) REFERENCES course_offerings (course_offerings_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_course_offering_intakes_intake
        FOREIGN KEY (intake_id) REFERENCES intake (id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Explicit student-to-offering enrollment and completion state.
CREATE TABLE IF NOT EXISTS course_enrollments (
    id INT NOT NULL AUTO_INCREMENT,
    student_profiles_id INT NOT NULL,
    course_offerings_id INT NOT NULL,
    enrollment_status VARCHAR(20) NOT NULL DEFAULT 'enrolled',
    enrolled_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    completed_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_course_enrollments_student_offering (student_profiles_id, course_offerings_id),
    KEY idx_course_enrollments_offering_status (course_offerings_id, enrollment_status),
    CONSTRAINT fk_course_enrollments_student
        FOREIGN KEY (student_profiles_id) REFERENCES student_profiles (id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_course_enrollments_offering
        FOREIGN KEY (course_offerings_id) REFERENCES course_offerings (course_offerings_id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Link course handbook records to private file metadata; existing handbooks
-- remain intact and unlinked until their actual files are identified.
ALTER TABLE course_handbooks
    ADD COLUMN private_files_id INT NULL,
    ADD COLUMN published_at DATETIME NULL,
    ADD KEY idx_course_handbooks_private_file (private_files_id),
    ADD CONSTRAINT fk_course_handbooks_private_file
        FOREIGN KEY (private_files_id) REFERENCES private_files (id)
        ON DELETE RESTRICT ON UPDATE CASCADE;

-- Keep legacy due_date for existing clients/data. New deadlines can store an
-- exact local date-time and IANA time-zone name.
ALTER TABLE assignments
    ADD COLUMN due_at DATETIME NULL,
    ADD COLUMN due_timezone VARCHAR(64) NULL,
    ADD COLUMN max_attempts SMALLINT UNSIGNED NOT NULL DEFAULT 1;

-- assignment_submissions remains the existing student/assignment parent record;
-- this child table stores successive file attempts and notes without copying
-- student or assignment ownership into a second structure.
CREATE TABLE IF NOT EXISTS assignment_submission_attempts (
    id INT NOT NULL AUTO_INCREMENT,
    assignment_submissions_id INT NOT NULL,
    attempt_number SMALLINT UNSIGNED NOT NULL,
    private_files_id INT NULL,
    student_note TEXT NULL,
    attempt_status VARCHAR(45) NOT NULL DEFAULT 'submitted',
    submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_submission_attempt_number (assignment_submissions_id, attempt_number),
    UNIQUE KEY uq_submission_attempt_private_file (private_files_id),
    KEY idx_submission_attempts_submitted_at (assignment_submissions_id, submitted_at),
    CONSTRAINT fk_submission_attempts_submission
        FOREIGN KEY (assignment_submissions_id) REFERENCES assignment_submissions (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_submission_attempts_private_file
        FOREIGN KEY (private_files_id) REFERENCES private_files (id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Preserve dated legacy submission records as attempt 1. No file is inferred.
INSERT INTO assignment_submission_attempts (
    assignment_submissions_id,
    attempt_number,
    student_note,
    attempt_status,
    submitted_at
)
SELECT
    s.id,
    1,
    NULL,
    COALESCE(NULLIF(TRIM(s.submission_status), ''), 'submitted'),
    CAST(s.submitted_at AS DATETIME)
FROM assignment_submissions AS s
WHERE s.submitted_at IS NOT NULL
  AND NOT EXISTS (
      SELECT 1
      FROM assignment_submission_attempts AS a
      WHERE a.assignment_submissions_id = s.id
        AND a.attempt_number = 1
  );

-- Meeting details are nullable so existing class sessions retain their values.
ALTER TABLE class_session
    ADD COLUMN meeting_url VARCHAR(2048) NULL,
    ADD COLUMN class_format VARCHAR(24) NULL,
    ADD COLUMN time_zone_name VARCHAR(64) NULL,
    ADD KEY idx_class_session_date_time (session_date, start_time);

-- Session-level lecturer assignment complements the existing course-level
-- courses.users_id mapping without changing it.
CREATE TABLE IF NOT EXISTS class_session_lecturers (
    class_session_id INT NOT NULL,
    lecturer_profiles_id INT NOT NULL,
    assignment_role VARCHAR(24) NOT NULL DEFAULT 'lecturer',
    PRIMARY KEY (class_session_id, lecturer_profiles_id),
    KEY idx_class_session_lecturers_lecturer (lecturer_profiles_id),
    CONSTRAINT fk_class_session_lecturers_session
        FOREIGN KEY (class_session_id) REFERENCES class_session (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_class_session_lecturers_lecturer
        FOREIGN KEY (lecturer_profiles_id) REFERENCES lecturer_profiles (id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Existing attendance registers remain unassigned until a real session mapping
-- is known. Nullable linkage avoids inventing relationships for legacy records.
ALTER TABLE attendance_registers
    ADD COLUMN class_session_id INT NULL,
    ADD KEY idx_attendance_registers_class_session (class_session_id),
    ADD CONSTRAINT fk_attendance_registers_class_session
        FOREIGN KEY (class_session_id) REFERENCES class_session (id)
        ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE attendance_marks
    ADD KEY idx_attendance_marks_student_register (student_profiles_id, attendance_registers_id);

-- Draft is the safe default for existing announcements: publication is explicit.
-- Audience mappings are normalized into separate many-to-many tables below.
ALTER TABLE announcements
    ADD COLUMN status VARCHAR(20) NOT NULL DEFAULT 'draft',
    ADD COLUMN audience_mode VARCHAR(20) NOT NULL DEFAULT 'all_students',
    ADD COLUMN published_at DATETIME NULL,
    ADD COLUMN expires_at DATETIME NULL,
    ADD KEY idx_announcements_status_published (status, published_at);

CREATE TABLE IF NOT EXISTS announcement_programme_audiences (
    announcements_id INT NOT NULL,
    programme_id INT NOT NULL,
    PRIMARY KEY (announcements_id, programme_id),
    KEY idx_announcement_programme_audiences_programme (programme_id),
    CONSTRAINT fk_announcement_programme_audiences_announcement
        FOREIGN KEY (announcements_id) REFERENCES announcements (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_announcement_programme_audiences_programme
        FOREIGN KEY (programme_id) REFERENCES programme (id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS announcement_intake_audiences (
    announcements_id INT NOT NULL,
    intake_id INT NOT NULL,
    PRIMARY KEY (announcements_id, intake_id),
    KEY idx_announcement_intake_audiences_intake (intake_id),
    CONSTRAINT fk_announcement_intake_audiences_announcement
        FOREIGN KEY (announcements_id) REFERENCES announcements (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_announcement_intake_audiences_intake
        FOREIGN KEY (intake_id) REFERENCES intake (id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS announcement_student_audiences (
    announcements_id INT NOT NULL,
    student_profiles_id INT NOT NULL,
    PRIMARY KEY (announcements_id, student_profiles_id),
    KEY idx_announcement_student_audiences_student (student_profiles_id),
    CONSTRAINT fk_announcement_student_audiences_announcement
        FOREIGN KEY (announcements_id) REFERENCES announcements (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_announcement_student_audiences_student
        FOREIGN KEY (student_profiles_id) REFERENCES student_profiles (id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS announcement_attachments (
    announcements_id INT NOT NULL,
    private_files_id INT NOT NULL,
    display_order SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    PRIMARY KEY (announcements_id, private_files_id),
    KEY idx_announcement_attachments_file (private_files_id),
    CONSTRAINT fk_announcement_attachments_announcement
        FOREIGN KEY (announcements_id) REFERENCES announcements (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_announcement_attachments_file
        FOREIGN KEY (private_files_id) REFERENCES private_files (id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS student_announcement_notifications (
    announcements_id INT NOT NULL,
    student_profiles_id INT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    read_at DATETIME NULL,
    PRIMARY KEY (announcements_id, student_profiles_id),
    KEY idx_student_announcement_notifications_unread (student_profiles_id, read_at),
    CONSTRAINT fk_student_announcement_notifications_announcement
        FOREIGN KEY (announcements_id) REFERENCES announcements (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_student_announcement_notifications_student
        FOREIGN KEY (student_profiles_id) REFERENCES student_profiles (id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Letter catalog and status codes are reference data, not simulated requests.
CREATE TABLE IF NOT EXISTS academic_letter_types (
    id SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
    type_code VARCHAR(40) NOT NULL,
    display_name VARCHAR(100) NOT NULL,
    description TEXT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_academic_letter_types_code (type_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO academic_letter_types (type_code, display_name) VALUES
    ('internship', 'Internship Letter'),
    ('course_transcript', 'Course Transcript'),
    ('module_completion', 'Module Completion Letter'),
    ('student_confirmation', 'Student Confirmation Letter');

CREATE TABLE IF NOT EXISTS academic_letter_request_statuses (
    status_code VARCHAR(20) NOT NULL,
    display_name VARCHAR(50) NOT NULL,
    PRIMARY KEY (status_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO academic_letter_request_statuses (status_code, display_name) VALUES
    ('submitted', 'Submitted'),
    ('in_review', 'In Review'),
    ('approved', 'Approved'),
    ('rejected', 'Rejected'),
    ('cancelled', 'Cancelled');

CREATE TABLE IF NOT EXISTS student_academic_letter_requests (
    id INT NOT NULL AUTO_INCREMENT,
    student_profiles_id INT NOT NULL,
    academic_letter_types_id SMALLINT UNSIGNED NOT NULL,
    status_code VARCHAR(20) NOT NULL DEFAULT 'submitted',
    purpose VARCHAR(1000) NOT NULL,
    recipient VARCHAR(200) NULL,
    notes TEXT NULL,
    document_id VARCHAR(64) NULL,
    requested_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_student_academic_letter_document_id (document_id),
    KEY idx_student_academic_letter_requests_history (student_profiles_id, requested_at, id),
    KEY idx_student_academic_letter_requests_status (status_code, requested_at),
    CONSTRAINT fk_student_academic_letter_requests_student
        FOREIGN KEY (student_profiles_id) REFERENCES student_profiles (id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_student_academic_letter_requests_type
        FOREIGN KEY (academic_letter_types_id) REFERENCES academic_letter_types (id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_student_academic_letter_requests_status
        FOREIGN KEY (status_code) REFERENCES academic_letter_request_statuses (status_code)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS academic_letter_request_reviews (
    id INT NOT NULL AUTO_INCREMENT,
    student_academic_letter_requests_id INT NOT NULL,
    reviewer_users_id INT NULL,
    status_code VARCHAR(20) NOT NULL,
    rejection_reason TEXT NULL,
    review_note TEXT NULL,
    reviewed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_academic_letter_request_reviews_history (
        student_academic_letter_requests_id, reviewed_at, id
    ),
    KEY idx_academic_letter_request_reviews_reviewer (reviewer_users_id),
    CONSTRAINT fk_academic_letter_request_reviews_request
        FOREIGN KEY (student_academic_letter_requests_id)
        REFERENCES student_academic_letter_requests (id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_academic_letter_request_reviews_reviewer
        FOREIGN KEY (reviewer_users_id) REFERENCES users (id)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_academic_letter_request_reviews_status
        FOREIGN KEY (status_code) REFERENCES academic_letter_request_statuses (status_code)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Selects the completed enrollment(s) relevant to a module-completion letter.
CREATE TABLE IF NOT EXISTS academic_letter_request_course_enrollments (
    student_academic_letter_requests_id INT NOT NULL,
    course_enrollments_id INT NOT NULL,
    PRIMARY KEY (student_academic_letter_requests_id, course_enrollments_id),
    KEY idx_letter_request_course_enrollments_enrollment (course_enrollments_id),
    CONSTRAINT fk_letter_request_course_enrollments_request
        FOREIGN KEY (student_academic_letter_requests_id)
        REFERENCES student_academic_letter_requests (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_letter_request_course_enrollments_enrollment
        FOREIGN KEY (course_enrollments_id) REFERENCES course_enrollments (id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS academic_letter_internship_details (
    student_academic_letter_requests_id INT NOT NULL,
    organisation_name VARCHAR(150) NOT NULL,
    contact_person VARCHAR(150) NULL,
    placement_start_date DATE NULL,
    placement_end_date DATE NULL,
    PRIMARY KEY (student_academic_letter_requests_id),
    CONSTRAINT fk_academic_letter_internship_details_request
        FOREIGN KEY (student_academic_letter_requests_id)
        REFERENCES student_academic_letter_requests (id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS academic_letter_files (
    id INT NOT NULL AUTO_INCREMENT,
    student_academic_letter_requests_id INT NOT NULL,
    private_files_id INT NOT NULL,
    file_role VARCHAR(24) NOT NULL DEFAULT 'approved_document',
    issued_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_academic_letter_files_private_file (private_files_id),
    KEY idx_academic_letter_files_request_role (
        student_academic_letter_requests_id, file_role
    ),
    CONSTRAINT fk_academic_letter_files_request
        FOREIGN KEY (student_academic_letter_requests_id)
        REFERENCES student_academic_letter_requests (id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_academic_letter_files_private_file
        FOREIGN KEY (private_files_id) REFERENCES private_files (id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Final course results are separate from assignment-level grading_records.
-- GPA is derived from grade_points and the existing courses.credit value.
CREATE TABLE IF NOT EXISTS student_course_results (
    id INT NOT NULL AUTO_INCREMENT,
    course_enrollments_id INT NOT NULL,
    marks_awarded DECIMAL(8,2) NULL,
    grade_code VARCHAR(12) NULL,
    grade_points DECIMAL(5,2) NULL,
    result_status VARCHAR(20) NOT NULL DEFAULT 'draft',
    released_at DATETIME NULL,
    recorded_by_users_id INT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_student_course_results_enrollment (course_enrollments_id),
    KEY idx_student_course_results_status (result_status, released_at),
    KEY idx_student_course_results_recorder (recorded_by_users_id),
    CONSTRAINT fk_student_course_results_enrollment
        FOREIGN KEY (course_enrollments_id) REFERENCES course_enrollments (id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_student_course_results_recorder
        FOREIGN KEY (recorded_by_users_id) REFERENCES users (id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE
SQL SECURITY INVOKER
VIEW student_term_gpa AS
SELECT
    ce.student_profiles_id,
    co.academic_periods_id,
    ROUND(SUM(r.grade_points * c.credit) / NULLIF(SUM(c.credit), 0), 2) AS term_gpa,
    SUM(c.credit) AS credits_counted,
    COUNT(*) AS courses_counted
FROM student_course_results AS r
INNER JOIN course_enrollments AS ce
    ON ce.id = r.course_enrollments_id
INNER JOIN course_offerings AS co
    ON co.course_offerings_id = ce.course_offerings_id
INNER JOIN programme_has_courses AS phc
    ON phc.programme_id = co.programme_has_courses_programme_id
    AND phc.courses_id = co.programme_has_courses_courses_id
INNER JOIN courses AS c
    ON c.courses_id = phc.courses_id
WHERE r.result_status = 'released'
  AND r.grade_points IS NOT NULL
GROUP BY ce.student_profiles_id, co.academic_periods_id;

CREATE
SQL SECURITY INVOKER
VIEW student_cumulative_gpa AS
SELECT
    ce.student_profiles_id,
    ROUND(SUM(r.grade_points * c.credit) / NULLIF(SUM(c.credit), 0), 2) AS cumulative_gpa,
    SUM(c.credit) AS credits_counted,
    COUNT(*) AS courses_counted
FROM student_course_results AS r
INNER JOIN course_enrollments AS ce
    ON ce.id = r.course_enrollments_id
INNER JOIN course_offerings AS co
    ON co.course_offerings_id = ce.course_offerings_id
INNER JOIN programme_has_courses AS phc
    ON phc.programme_id = co.programme_has_courses_programme_id
    AND phc.courses_id = co.programme_has_courses_courses_id
INNER JOIN courses AS c
    ON c.courses_id = phc.courses_id
WHERE r.result_status = 'released'
  AND r.grade_points IS NOT NULL
GROUP BY ce.student_profiles_id;
