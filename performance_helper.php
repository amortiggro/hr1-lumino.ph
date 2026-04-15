<?php

class PerformanceHelper
{

    /**
     * Calculate HR Rating
     * Based on: Total applicants handled
     */
    public static function getHRRating($conn, $hr_id)
    {
        // Total applications assigned
        $stmt = $conn->prepare("SELECT COUNT(*) FROM job_applications WHERE assigned_hr = :hr_id");
        $stmt->execute(['hr_id' => $hr_id]);
        $total_handled = $stmt->fetchColumn();

        // Let's say 10 applicants = 5 stars (Cap at 5)
        $rating = min(5, ($total_handled / 2));
        return round($rating, 1);
    }

    /**
     * Calculate Applicant Rating
     * Based on: Probation checklist completion + Peer Reviews
     */
    public static function getApplicantRating($conn, $user_id)
    {
        // 1. Probation progress
        $stmt = $conn->prepare("
            SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN completed = 1 THEN 1 ELSE 0 END) as completed
            FROM probation_checklist pc
            JOIN onboarding_schedules os ON os.id = pc.training_id
            JOIN scheduled_appointments sa ON sa.id = os.scheduled_appointment_id
            JOIN job_applications ja ON ja.id = sa.job_application_id
            WHERE ja.user_id = :user_id
        ");
        $stmt->execute(['user_id' => $user_id]);
        $prob = $stmt->fetch(PDO::FETCH_ASSOC);

        $prob_score = 0;
        if ($prob && $prob['total'] > 0) {
            $prob_score = ($prob['completed'] / $prob['total']) * 5;
        }

        // 2. Peer Reviews
        $stmt = $conn->prepare("SELECT AVG(rating) FROM peer_reviews WHERE reviewee_id = :user_id");
        $stmt->execute(['user_id' => $user_id]);
        $peer_avg = $stmt->fetchColumn() ?: 0;

        // Combine (60% Probation, 40% Peer)
        $final = ($prob_score * 0.6) + ($peer_avg * 0.4);
        return round($final ?: 0, 1);
    }

    /**
     * Calculate Admin Rating
     * Based on: Quickness of schedule approvals
     */
    public static function getAdminRating($conn, $admin_id = null)
    {
        // Average hours between schedule creation and approval
        $stmt = $conn->prepare("
            SELECT AVG(TIMESTAMPDIFF(HOUR, created_at, admin_approved_date)) 
            FROM onboarding_schedules 
            WHERE admin_approved = 1 AND admin_approved_date IS NOT NULL
        ");
        $stmt->execute();
        $avg_hours = $stmt->fetchColumn();

        if ($avg_hours === null)
            return 0;

        // Rating logic: 0-24 hrs = 5, 24-48 = 4, etc.
        if ($avg_hours <= 24)
            return 5.0;
        if ($avg_hours <= 48)
            return 4.0;
        if ($avg_hours <= 72)
            return 3.0;
        if ($avg_hours <= 120)
            return 2.0;
        return 1.0;
    }
}
?>