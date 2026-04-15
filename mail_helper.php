<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'vendor/autoload.php';
require_once 'config.php';

function sendEmail($to, $subject, $body)
{
    global $mailer_un, $mailer_pass;

    $mail = new PHPMailer(true);

    try {
        //Server settings
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = $mailer_un;
        $mail->Password = $mailer_pass;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        //Recipients
        $mail->setFrom($mailer_un, 'System Admin');

        $to = trim($to);
        if (empty($to)) {
            throw new Exception("Recipient email is empty.");
        }
        $mail->addAddress($to);

        //Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $body;

        $mail->send();
        return true;
    } catch (Exception $e) {
        return "Message could not be sent. Mailer Error: {$mail->ErrorInfo}";
    }
}

function sendInterviewNotification($toEmail, $toName, $date, $time, $location, $notes)
{
    $formattedDate = date("F d, Y", strtotime($date));
    $formattedTime = date("h:i A", strtotime($time));
    $name = htmlspecialchars(strtoupper($toName));
    $cleanLocation = htmlspecialchars($location);
    $cleanNotes = !empty($notes) ? nl2br(htmlspecialchars($notes)) : '';

    $notesSection = '';
    if ($cleanNotes) {
        $notesSection = "
        <p style='font-size:14px;'>
            <strong>Additional Notes:</strong><br>
            $cleanNotes
        </p>";
    }

    $body = "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='UTF-8'>
        <title>Interview Schedule</title>
    </head>
    <body style='margin:0; padding:0; background:#f4f6f8; font-family:Arial, Helvetica, sans-serif;'>
        <table width='100%' cellpadding='0' cellspacing='0'>
            <tr>
                <td align='center' style='padding:30px 15px;'>
                    <table width='600' cellpadding='0' cellspacing='0' style='background:#ffffff; border-radius:8px; overflow:hidden; box-shadow:0 2px 8px rgba(0,0,0,0.08);'>
                        <tr>
                            <td style='background:#2f80ed; padding:20px; text-align:center;'>
                                <h2 style='color:#ffffff; margin:0;'>Interview Appointment Scheduled</h2>
                            </td>
                        </tr>
                        <tr>
                            <td style='padding:30px; color:#333333;'>
                                <p style='font-size:15px;'>
                                    Good day <strong>$name</strong>,
                                </p>
                                <p style='font-size:15px;'>
                                    We are pleased to inform you that your application has passed the initial screening.
                                    Your interview has been scheduled with the following details:
                                </p>
                                <table width='100%' cellpadding='10' cellspacing='0' style='background:#f9fafb; border:1px solid #e5e7eb; border-radius:6px; margin:20px 0;'>
                                    <tr>
                                        <td width='120'><strong>Date</strong></td>
                                        <td>$formattedDate</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Time</strong></td>
                                        <td>$formattedTime</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Location</strong></td>
                                        <td>$cleanLocation</td>
                                    </tr>
                                </table>
                                $notesSection
                                <p style='font-size:15px;'>
                                    Please make sure to arrive at least <strong>10 minutes early</strong>.
                                    If you have any questions or need to reschedule, feel free to contact us.
                                </p>
                                <p style='font-size:15px;'>
                                    We look forward to meeting you.
                                </p>
                                <p style='font-size:15px; margin-top:30px;'>
                                    Best regards,<br>
                                    <strong>Human Resources Department</strong>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <td style='background:#f1f5f9; padding:15px; text-align:center; font-size:12px; color:#6b7280;'>
                                © " . date('Y') . " Recruitment System. All rights reserved.
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>
    </body>
    </html>";

    return sendEmail($toEmail, 'Interview Appointment Scheduled', $body);
}

function sendHiringDecisionEmail($toEmail, $toName, $position, $status)
{
    $name = htmlspecialchars(strtoupper($toName));
    $jobTitle = htmlspecialchars($position);
    $isApproved = ($status === 'approved');

    $headerColor = $isApproved ? '#10b981' : '#ef4444';
    $title = $isApproved ? 'Congratulations!' : 'Application Update';
    $subject = $isApproved ? "Great News! Regarding your application for $jobTitle" : "Update regarding your application for $jobTitle";

    if ($isApproved) {
        $message = "
        <p style='font-size:15px;'>
            We are absolutely thrilled to inform you that you have been <strong>HIRED</strong> for the <strong>$jobTitle</strong> position!
        </p>
        <p style='font-size:15px;'>
            Our team was highly impressed with your skills and experience, and we believe you will be a fantastic addition to our company.
        </p>
        <p style='font-size:15px;'>
            Someone from our HR Department will contact you shortly regarding the next steps, including your onboarding schedule and contract details.
        </p>";
    } else {
        $message = "
        <p style='font-size:15px;'>
            Thank you for giving us the opportunity to consider your application for the <strong>$jobTitle</strong> position.
        </p>
        <p style='font-size:15px;'>
            After careful review of all candidates, we regret to inform you that we will not be moving forward with your application at this time.
        </p>
        <p style='font-size:15px;'>
            We appreciate the time and effort you put into the recruitment process and wish you the very best in your future endeavors.
        </p>";
    }

    $body = "
    <!DOCTYPE html>
    <html>
    <head><meta charset='UTF-8'></head>
    <body style='margin:0; padding:0; background:#f4f6f8; font-family:Arial, sans-serif;'>
        <table width='100%' cellpadding='0' cellspacing='0'>
            <tr>
                <td align='center' style='padding:30px 15px;'>
                    <table width='600' cellpadding='0' cellspacing='0' style='background:#ffffff; border-radius:8px; overflow:hidden; box-shadow:0 2px 8px rgba(0,0,0,0.08);'>
                        <tr>
                            <td style='background:$headerColor; padding:20px; text-align:center;'>
                                <h2 style='color:#ffffff; margin:0;'>$title</h2>
                            </td>
                        </tr>
                        <tr>
                            <td style='padding:30px; color:#333333;'>
                                <p style='font-size:15px;'>Dear <strong>$name</strong>,</p>
                                $message
                                <p style='font-size:15px; margin-top:30px;'>
                                    Best regards,<br>
                                    <strong>Human Resources Department</strong>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <td style='background:#f1f5f9; padding:15px; text-align:center; font-size:12px; color:#6b7280;'>
                                © " . date('Y') . " Recruitment System.
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>
    </body>
    </html>";

    return sendEmail($toEmail, $subject, $body);
}

function sendProbationOutcomeEmail($toEmail, $toName, $outcome, $remarks)
{
    $name = htmlspecialchars(strtoupper($toName));
    $cleanOutcome = htmlspecialchars($outcome);
    $cleanRemarks = !empty($remarks) ? nl2br(htmlspecialchars($remarks)) : '';

    $subject = "Update regarding your Probation: $cleanOutcome";

    $headerColor = '#2f80ed'; // Default Info Blue
    $title = "Probation Review Outcome";

    if ($outcome === 'Regularization') {
        $headerColor = '#10b981'; // Success Green
        $title = "Congratulations on your Regularization!";
        $subject = "Congratulations! You are now a Regular Employee";
        $message = "
        <p style='font-size:15px;'>
            We are pleased to inform you that following your probation review, you have been <strong>REGULARIZED</strong> effectively immediately!
        </p>
        <p style='font-size:15px;'>
            Your hard work and dedication during the probationary period have been recognized, and we are excited to have you as a permanent member of our team.
        </p>";
    } elseif ($outcome === 'Extension') {
        $headerColor = '#f59e0b'; // Warning Orange
        $title = "Probation Period Extension";
        $subject = "Important: Update on your Probation Period";
        $message = "
        <p style='font-size:15px;'>
            This is to inform you that your probationary period has been <strong>EXTENDED</strong>.
        </p>
        <p style='font-size:15px;'>
            This extension is intended to provide additional time to achieve the performance standards required for the role. Your supervisor will be in touch to discuss the specific areas for development and the adjusted timeline.
        </p>";
    } else { // Offboarding
        $headerColor = '#ef4444'; // Danger Red
        $title = "End of Probation Notice";
        $subject = "Notification regarding your Probation Period";
        $message = "
        <p style='font-size:15px;'>
            We are writing to inform you of the decision regarding your probationary period.
        </p>
        <p style='font-size:15px;'>
            After careful evaluation, we regret to inform you that you have not successfully completed the probation requirements, and we will be proceeding with <strong>OFFBOARDING</strong>.
        </p>
        <p style='font-size:15px;'>
            An HR representative will contact you regarding the exit process and any remaining administrative requirements.
        </p>";
    }

    $remarksSection = '';
    if ($cleanRemarks) {
        $remarksSection = "
        <div style='background:#f9fafb; border:1px solid #e5e7eb; border-radius:6px; padding:15px; margin:20px 0;'>
            <strong>Admin Remarks:</strong><br>
            <p style='font-size:14px; margin-top:5px; color:#4b5563;'>$cleanRemarks</p>
        </div>";
    }

    $body = "
    <!DOCTYPE html>
    <html>
    <head><meta charset='UTF-8'></head>
    <body style='margin:0; padding:0; background:#f4f6f8; font-family:Arial, sans-serif;'>
        <table width='100%' cellpadding='0' cellspacing='0'>
            <tr>
                <td align='center' style='padding:30px 15px;'>
                    <table width='600' cellpadding='0' cellspacing='0' style='background:#ffffff; border-radius:8px; overflow:hidden; box-shadow:0 2px 8px rgba(0,0,0,0.08);'>
                        <tr>
                            <td style='background:$headerColor; padding:20px; text-align:center;'>
                                <h2 style='color:#ffffff; margin:0;'>$title</h2>
                            </td>
                        </tr>
                        <tr>
                            <td style='padding:30px; color:#333333;'>
                                <p style='font-size:15px;'>Dear <strong>$name</strong>,</p>
                                $message
                                $remarksSection
                                <p style='font-size:15px; margin-top:30px;'>
                                    Best regards,<br>
                                    <strong>Human Resources Department</strong>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <td style='background:#f1f5f9; padding:15px; text-align:center; font-size:12px; color:#6b7280;'>
                                © " . date('Y') . " Recruitment System.
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>
    </body>
    </html>";

    return sendEmail($toEmail, $subject, $body);
}

function sendWelcomeEmail($toEmail, $toName, $position, $startDate)
{
    $name = htmlspecialchars(strtoupper($toName));
    $jobTitle = htmlspecialchars($position);
    $start = date("F d, Y", strtotime($startDate));

    $subject = "Welcome to the Team! Onboarding Instructions";

    $body = "
    <!DOCTYPE html>
    <html>
    <head><meta charset='UTF-8'></head>
    <body style='margin:0; padding:0; background:#f4f6f8; font-family:Arial, sans-serif;'>
        <table width='100%' cellpadding='0' cellspacing='0'>
            <tr>
                <td align='center' style='padding:30px 15px;'>
                    <table width='600' cellpadding='0' cellspacing='0' style='background:#ffffff; border-radius:8px; overflow:hidden; box-shadow:0 2px 8px rgba(0,0,0,0.08);'>
                        <tr>
                            <td style='background:#2f80ed; padding:20px; text-align:center;'>
                                <h1 style='color:#ffffff; margin:0;'>Welcome Aboard!</h1>
                            </td>
                        </tr>
                        <tr>
                            <td style='padding:30px; color:#333333;'>
                                <p style='font-size:15px;'>Dear <strong>$name</strong>,</p>
                                <p style='font-size:15px;'>
                                    We have successfully received your signed contract. Official welcome to the team as our new <strong>$jobTitle</strong>!
                                </p>
                                <p style='font-size:15px;'>
                                    Your tentative start date is <strong>$start</strong>.
                                </p>
                                <div style='background:#e0f2fe; border:1px solid #7dd3fc; border-radius:6px; padding:15px; margin:20px 0;'>
                                    <strong>Next Steps:</strong>
                                    <ul style='margin-bottom:0;'>
                                        <li>Log in to your Applicant Portal.</li>
                                        <li>Navigate to the <strong>Onboarding</strong> tab.</li>
                                        <li>Complete your Personal Information form.</li>
                                        <li>Upload your Government IDs.</li>
                                    </ul>
                                </div>
                                <p style='font-size:15px;'>
                                    Once you complete these steps, HR will schedule your orientation and training.
                                </p>
                                <p style='font-size:15px; margin-top:30px;'>
                                    We are excited to work with you!<br><br>
                                    Best regards,<br>
                                    <strong>Human Resources Department</strong>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <td style='background:#f1f5f9; padding:15px; text-align:center; font-size:12px; color:#6b7280;'>
                                © " . date('Y') . " Recruitment System.
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>
    </body>
    </html>";

    return sendEmail($toEmail, $subject, $body);
}

function sendOnboardingNotification($toEmail, $toName, $type, $date, $time, $location)
{
    $formattedDate = date("F d, Y", strtotime($date));
    $formattedTime = date("h:i A", strtotime($time));
    $name = htmlspecialchars(strtoupper($toName));
    $cleanType = htmlspecialchars(ucfirst($type));
    $cleanLocation = htmlspecialchars($location);

    $subject = "Your $cleanType Schedule is Ready";

    $body = "
    <!DOCTYPE html>
    <html>
    <head><meta charset='UTF-8'></head>
    <body style='margin:0; padding:0; background:#f4f6f8; font-family:Arial, sans-serif;'>
        <table width='100%' cellpadding='0' cellspacing='0'>
            <tr>
                <td align='center' style='padding:30px 15px;'>
                    <table width='600' cellpadding='0' cellspacing='0' style='background:#ffffff; border-radius:8px; overflow:hidden; box-shadow:0 2px 8px rgba(0,0,0,0.08);'>
                        <tr>
                            <td style='background:#6c63ff; padding:20px; text-align:center;'>
                                <h2 style='color:#ffffff; margin:0;'>$cleanType Schedule</h2>
                            </td>
                        </tr>
                        <tr>
                            <td style='padding:30px; color:#333333;'>
                                <p style='font-size:15px;'>Dear <strong>$name</strong>,</p>
                                <p style='font-size:15px;'>
                                    Your <strong>$cleanType</strong> has been scheduled. Please find the details below:
                                </p>
                                <table width='100%' cellpadding='10' cellspacing='0' style='background:#f9fafb; border:1px solid #e5e7eb; border-radius:6px; margin:20px 0;'>
                                    <tr>
                                        <td width='120'><strong>Date</strong></td>
                                        <td>$formattedDate</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Time</strong></td>
                                        <td>$formattedTime</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Location</strong></td>
                                        <td>$cleanLocation</td>
                                    </tr>
                                </table>
                                <p style='font-size:15px;'>
                                    Please be on time. You can view your full itinerary in the Applicant Portal.
                                </p>
                                <p style='font-size:15px; margin-top:30px;'>
                                    Best regards,<br>
                                    <strong>Human Resources Department</strong>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <td style='background:#f1f5f9; padding:15px; text-align:center; font-size:12px; color:#6b7280;'>
                                © " . date('Y') . " Recruitment System.
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>
    </body>
    </html>";

    return sendEmail($toEmail, $subject, $body);
}
?>