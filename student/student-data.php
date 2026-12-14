<?php

require_once __DIR__ . '/auth.php';

function studentLoadCurrentOfferings(int $studentProfileId): array
{
    $result = Database::search(
        'SELECT c.courses_id, c.courses_name, c.credit,
                co.course_offerings_id, ap.academic_period_name
         FROM student_profiles sp
         INNER JOIN programme_has_courses phc ON phc.programme_id = sp.programme_id
         INNER JOIN course_offerings co
            ON co.programme_has_courses_programme_id = phc.programme_id
            AND co.programme_has_courses_courses_id = phc.courses_id
         INNER JOIN courses c ON c.courses_id = phc.courses_id
         INNER JOIN status course_status
            ON course_status.id = c.status_id AND LOWER(course_status.status) = ?
         LEFT JOIN academic_periods ap ON ap.id = co.academic_periods_id
         WHERE sp.id = ?
            AND (co.start_date IS NULL OR co.start_date <= NOW())
            AND (co.end_date IS NULL OR co.end_date >= NOW())
         ORDER BY c.courses_name',
        ['active', $studentProfileId]
    );

    return $result->fetchAll(PDO::FETCH_ASSOC);
}

function studentLoadProfileData(array $student): array
{
    $result = Database::search(
        'SELECT u.id AS user_id, u.first_name, u.last_name, u.email, u.dob,
                u.phone, u.profile_photo_url, sp.student_number, sp.expected_Completion_year,
                sp.emergency_contact, p.programme, i.intake, a.academic_status,
                ua.address_line1, ua.address_line2, ci.city, st.state, co.country
         FROM users u
         INNER JOIN student_profiles sp ON sp.users_id = u.id
         LEFT JOIN programme p ON p.id = sp.programme_id
         LEFT JOIN intake i ON i.id = sp.intake_id
         LEFT JOIN academic_status a ON a.id = sp.academic_status_id
         LEFT JOIN user_address ua
            ON ua.id = (SELECT MAX(ua2.id) FROM user_address ua2 WHERE ua2.users_id = u.id)
         LEFT JOIN city ci ON ci.id = ua.city_id
         LEFT JOIN state st ON st.id = ua.state_id
         LEFT JOIN country co ON co.id = ua.country_id
         WHERE u.id = ? LIMIT 1',
        [(int) $student['user_id']]
    );

    $profile = $result->fetch(PDO::FETCH_ASSOC);
    if (!$profile) {
        throw new RuntimeException('Student profile record is missing.');
    }

    $profile['current_offerings'] = studentLoadCurrentOfferings((int) $student['student_profile_id']);
    return $profile;
}

function studentLoadDashboardData(int $studentProfileId): array
{
    $offerings = studentLoadCurrentOfferings($studentProfileId);

    $classResult = Database::search(
        'SELECT cs.session_title, cs.session_date, cs.start_time, cs.location,
                c.courses_name
         FROM student_profiles sp
         INNER JOIN programme_has_courses phc ON phc.programme_id = sp.programme_id
         INNER JOIN course_offerings co
            ON co.programme_has_courses_programme_id = phc.programme_id
            AND co.programme_has_courses_courses_id = phc.courses_id
         INNER JOIN courses c ON c.courses_id = phc.courses_id
         INNER JOIN status course_status
            ON course_status.id = c.status_id AND LOWER(course_status.status) = ?
         INNER JOIN class_session cs ON cs.course_offerings_course_offerings_id = co.course_offerings_id
         WHERE sp.id = ?
            AND TIMESTAMP(cs.session_date, cs.start_time) >= NOW()
            AND LOWER(TRIM(COALESCE(cs.session_status, ?))) NOT LIKE ?
         ORDER BY cs.session_date, cs.start_time LIMIT 5',
        ['active', $studentProfileId, '', '%cancel%']
    );
    $upcomingClasses = $classResult->fetchAll(PDO::FETCH_ASSOC);

    $assignmentResult = Database::search(
        'SELECT ass.id AS assignment_id, ass.title, ass.due_date, c.courses_name,
                sub.submission_status, sub.submitted_at
         FROM student_profiles sp
         INNER JOIN programme_has_courses phc ON phc.programme_id = sp.programme_id
         INNER JOIN course_offerings co
            ON co.programme_has_courses_programme_id = phc.programme_id
            AND co.programme_has_courses_courses_id = phc.courses_id
         INNER JOIN courses c ON c.courses_id = phc.courses_id
         INNER JOIN assignments ass ON ass.course_offerings_course_offerings_id = co.course_offerings_id
         LEFT JOIN assignment_submissions sub
            ON sub.id = (
                SELECT MAX(sub2.id)
                FROM assignment_submissions sub2
                WHERE sub2.assignments_id = ass.id
                    AND sub2.student_profiles_id = sp.id
            )
         WHERE sp.id = ?
         ORDER BY (ass.due_date IS NULL), ass.due_date ASC, ass.id DESC LIMIT 5',
        [$studentProfileId]
    );
    $assignments = $assignmentResult->fetchAll(PDO::FETCH_ASSOC);

    $dueResult = Database::search(
        'SELECT COUNT(*)
         FROM student_profiles sp
         INNER JOIN programme_has_courses phc ON phc.programme_id = sp.programme_id
         INNER JOIN course_offerings co
            ON co.programme_has_courses_programme_id = phc.programme_id
            AND co.programme_has_courses_courses_id = phc.courses_id
         INNER JOIN assignments ass ON ass.course_offerings_course_offerings_id = co.course_offerings_id
         WHERE sp.id = ?
            AND ass.due_date >= CURDATE()
            AND ass.due_date < DATE_ADD(CURDATE(), INTERVAL 7 DAY)
            AND NOT EXISTS (
                SELECT 1 FROM assignment_submissions sub
                WHERE sub.assignments_id = ass.id
                    AND sub.student_profiles_id = sp.id
            )',
        [$studentProfileId]
    );

    $attendanceResult = Database::search(
        "SELECT SUM(
                    CASE
                        WHEN LOWER(TRIM(COALESCE(attendance_status, '')))
                            IN ('present', 'attended', 'late', 'absent')
                        THEN 1 ELSE 0
                    END
                ) AS recorded_classes,
                SUM(
                    CASE
                        WHEN LOWER(TRIM(COALESCE(attendance_status, '')))
                            IN ('present', 'attended', 'late')
                        THEN 1 ELSE 0
                    END
                ) AS attended_classes
         FROM attendance_marks
         WHERE student_profiles_id = ?",
        [$studentProfileId]
    );
    $attendance = $attendanceResult->fetch(PDO::FETCH_ASSOC) ?: [];
    $recordedClasses = (int) ($attendance['recorded_classes'] ?? 0);
    $attendedClasses = (int) ($attendance['attended_classes'] ?? 0);

    $paymentResult = Database::search(
        'SELECT COUNT(*) FROM payments WHERE student_profiles_id = ?',
        [$studentProfileId]
    );

    $periodNames = array_values(array_filter(array_map(
        static function (array $offering): ?string {
            $period = trim((string) ($offering['academic_period_name'] ?? ''));
            return $period !== '' ? $period : null;
        },
        $offerings
    )));
    $periodNames = array_values(array_unique($periodNames));

    return [
        'offerings' => $offerings,
        'upcoming_classes' => $upcomingClasses,
        'assignments' => $assignments,
        'assignments_due_this_week' => (int) $dueResult->fetchColumn(),
        'attendance' => [
            'recorded_classes' => $recordedClasses,
            'attended_classes' => $attendedClasses,
            'percentage' => $recordedClasses > 0
                ? (int) round(($attendedClasses / $recordedClasses) * 100)
                : null,
        ],
        'announcements' => [],
        'payment_record_count' => (int) $paymentResult->fetchColumn(),
        'current_period' => count($periodNames) > 1
            ? 'Multiple academic periods'
            : ($periodNames[0] ?? null),
        'gpa' => null,
        'tuition_balance' => null,
    ];
}
