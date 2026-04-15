<?php
if (!function_exists('sendNotification')) {
    function sendNotification($userId, $title, $message, $link = '#')
    {
        global $conn;
        if (!$conn)
            return false;

        try {
            $stmt = $conn->prepare("INSERT INTO notifications (user_id, title, message, link) VALUES (?, ?, ?, ?)");
            return $stmt->execute([$userId, $title, $message, $link]);
        } catch (PDOException $e) {
            error_log("Notification Error: " . $e->getMessage());
            return false;
        }
    }
    function notifyAdmins($title, $message, $link = '#')
    {
        global $conn;
        if (!$conn)
            return false;

        try {
            $stmt = $conn->prepare("SELECT id FROM users WHERE role = 'admin'");
            $stmt->execute();
            $admins = $stmt->fetchAll(PDO::FETCH_COLUMN);

            foreach ($admins as $adminId) {
                sendNotification($adminId, $title, $message, $link);
            }
            return true;
        } catch (PDOException $e) {
            error_log("Notify Admins Error: " . $e->getMessage());
            return false;
        }
    }
}
?>