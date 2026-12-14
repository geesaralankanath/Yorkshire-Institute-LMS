CREATE TABLE IF NOT EXISTS lecturer_settings (
    users_id INT NOT NULL,
    office_location VARCHAR(80) NOT NULL DEFAULT '',
    attendance_duration SMALLINT UNSIGNED NOT NULL DEFAULT 15,
    marking_scale VARCHAR(10) NOT NULL DEFAULT '100',
    calendar_view VARCHAR(16) NOT NULL DEFAULT 'weekly',
    timezone VARCHAR(64) NOT NULL DEFAULT 'Asia/Colombo',
    allow_late_submissions TINYINT(1) NOT NULL DEFAULT 1,
    show_student_contacts TINYINT(1) NOT NULL DEFAULT 1,
    notify_assignment_submissions TINYINT(1) NOT NULL DEFAULT 1,
    notify_attendance_alerts TINYINT(1) NOT NULL DEFAULT 1,
    notify_student_progress TINYINT(1) NOT NULL DEFAULT 1,
    notify_faculty_announcements TINYINT(1) NOT NULL DEFAULT 1,
    notify_weekly_summary TINYINT(1) NOT NULL DEFAULT 0,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (users_id),
    CONSTRAINT fk_lecturer_settings_user
        FOREIGN KEY (users_id) REFERENCES users (id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
