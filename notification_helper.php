<?php
// notification_helper.php

function sendNotification($conn, $userId, $role, $title, $message, $link = '#')
{
    try {
        // If userId is provided, send to that user
        if ($userId) {
            $stmt = $conn->prepare("INSERT INTO notifications (user_id, title, message, link) VALUES (?, ?, ?, ?)");
            $stmt->execute([$userId, $title, $message, $link]);
        }
        // If role is provided (and no userId), send to all users of that role
        elseif ($role) {
            $stmt = $conn->prepare("SELECT id FROM users WHERE role = ? AND status = 1");
            $stmt->execute([$role]);
            $users = $stmt->fetchAll(PDO::FETCH_COLUMN);

            $insert = $conn->prepare("INSERT INTO notifications (user_id, title, message, link) VALUES (?, ?, ?, ?)");
            foreach ($users as $uid) {
                $insert->execute([$uid, $title, $message, $link]);
            }
        }
    } catch (PDOException $e) {
        // Silently fail or log error
        error_log("Notification Error: " . $e->getMessage());
    }
}
?>