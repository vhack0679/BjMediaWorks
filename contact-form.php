<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\SMTP;

header('Content-Type: application/json; charset=UTF-8');

// Disable output buffering and error display for security.
ini_set('display_errors', '0');
error_reporting(0);

set_error_handler(function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
});

register_shutdown_function(function () {
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'A server error occurred. Please try again later.']);
    }
});

logContactFormError('contact-form.php executed');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);

if (!is_array($data)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid request payload.']);
    exit;
}

$name = trim((string)($data['name'] ?? ''));
$email = trim((string)($data['email'] ?? ''));
date_default_timezone_set('Asia/Kolkata');
$date = trim((string)($data['date'] ?? ''));
$service = trim((string)($data['service'] ?? ''));
$message = trim((string)($data['message'] ?? ''));
$honeypot = trim((string)($data['honeypot'] ?? ''));

if ($honeypot !== '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Submission blocked.']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Please enter a valid email address.']);
    exit;
}

if (mb_strlen($name) < 2 || !preg_match('/^[a-zA-Z\s.\']+$/u', $name)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Please enter a valid name.']);
    exit;
}

if (mb_strlen($message) < 10 || mb_strlen($message) > 2000) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Message length must be between 10 and 2000 characters.']);
    exit;
}

if (preg_match('/[<>]/', $message)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Message contains invalid characters.']);
    exit;
}

$adminEmail = 'contact@bjmediaworks.in';
$siteName = 'BJ Media Works';

$subjectAdmin = "New enquiry from {$name} via website";
$subjectCustomer = "Thank you for contacting {$siteName}";

$bodyAdmin = "<h2>New website enquiry</h2>\n"
    . "<p><strong>Name:</strong> " . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . "</p>\n"
    . "<p><strong>Email:</strong> " . htmlspecialchars($email, ENT_QUOTES, 'UTF-8') . "</p>\n"
    . "<p><strong>Preferred date:</strong> " . htmlspecialchars($date, ENT_QUOTES, 'UTF-8') . "</p>\n"
    . "<p><strong>Service:</strong> " . htmlspecialchars($service, ENT_QUOTES, 'UTF-8') . "</p>\n"
    . "<p><strong>Message:</strong><br>" . nl2br(htmlspecialchars($message, ENT_QUOTES, 'UTF-8')) . "</p>\n"
    . "<p><em>Sent from website contact form.</em></p>";

$bodyCustomer = "<h2>Thank you for reaching out to {$siteName}</h2>\n"
    . "<p>Hi " . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . ",</p>\n"
    . "<p>We have received your enquiry and will get back to you as soon as possible.</p>\n"
    . "<p><strong>Service requested:</strong> " . htmlspecialchars($service, ENT_QUOTES, 'UTF-8') . "</p>\n"
    . "<p><strong>Date:</strong> " . htmlspecialchars($date, ENT_QUOTES, 'UTF-8') . "</p>\n"
    . "<p>Here is a copy of your message:</p>\n"
    . "<p>" . nl2br(htmlspecialchars($message, ENT_QUOTES, 'UTF-8')) . "</p>\n"
    . "<p>Thank you,<br>{$siteName} Team</p>";

$sentAdmin = false;
$sentCustomer = false;

function sendPlainMail($to, $subject, $htmlContent, $fromEmail, $replyTo = null) {
    $boundary = md5(time());
    $headers = [];
    $headers[] = 'MIME-Version: 1.0';
    $headers[] = 'Content-Type: multipart/alternative; boundary="' . $boundary . '"';
    $headers[] = 'From: ' . $fromEmail;
    if ($replyTo) {
        $headers[] = 'Reply-To: ' . $replyTo;
    }
    $headers[] = 'X-Mailer: PHP/' . phpversion();

    $body = "--{$boundary}\r\n";
    $body .= "Content-Type: text/plain; charset=UTF-8\r\n\r\n";
    $body .= strip_tags(str_replace(['<br>', '<br/>', '<br />'], "\n", $htmlContent)) . "\r\n";
    $body .= "--{$boundary}\r\n";
    $body .= "Content-Type: text/html; charset=UTF-8\r\n\r\n";
    $body .= $htmlContent . "\r\n";
    $body .= "--{$boundary}--";

    return mail($to, $subject, $body, implode("\r\n", $headers), '-f' . $fromEmail);
}

function logContactFormError($message) {
    $logPath = __DIR__ . '/contact-form.log';
    error_log(date('[Y-m-d H:i:s] ') . $message . "\n", 3, $logPath);
}

$phPMailerLoaded = false;
$phPMailerPath = __DIR__ . '/PHPMailer/PHPMailer';
$phPMailerFiles = ['PHPMailer.php', 'Exception.php', 'SMTP.php'];
$missingFiles = [];

foreach ($phPMailerFiles as $file) {
    if (!file_exists($phPMailerPath . '/' . $file)) {
        $missingFiles[] = $file;
    }
}

if (empty($missingFiles)) {
    require_once $phPMailerPath . '/PHPMailer.php';
    require_once $phPMailerPath . '/Exception.php';
    require_once $phPMailerPath . '/SMTP.php';
    if (class_exists('PHPMailer\\PHPMailer\\PHPMailer', false)) {
        $phPMailerLoaded = true;
        logContactFormError('PHPMailer loaded successfully.');
    } else {
        logContactFormError('PHPMailer files included but class not found.');
    }
} else {
    logContactFormError('PHPMailer files missing in ' . $phPMailerPath . ': ' . implode(', ', $missingFiles));
}

try {
    if ($phPMailerLoaded) {
        $mail = new PHPMailer(true);
        $mail->CharSet = 'UTF-8';
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'bjmediaworksin@gmail.com';
        $mail->Password = 'jzbj ozcl rqyn ypqv';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;
        $mail->SMTPDebug = SMTP::DEBUG_OFF;
        $mail->setFrom('contact@bjmediaworks.in', 'BJ Media Works');
        $mail->addAddress($adminEmail, $siteName . ' Admin');
        $mail->addReplyTo('contact@bjmediaworks.in', 'BJ Media Works');
        $mail->isHTML(true);
        $mail->Subject = $subjectAdmin;
        $mail->Body = $bodyAdmin;
        $mail->AltBody = strip_tags(str_replace(['<br>', '<br/>', '<br />'], "\n", $bodyAdmin));
        $sentAdmin = $mail->send();

        if ($sentAdmin) {
            $mail->clearAllRecipients();
            $mail->clearAttachments();
            $mail->addAddress($email, $name);
            $mail->Subject = $subjectCustomer;
            $mail->Body = $bodyCustomer;
            $mail->AltBody = strip_tags(str_replace(['<br>', '<br/>', '<br />'], "\n", $bodyCustomer));
            $sentCustomer = $mail->send();
        } else {
            logContactFormError('PHPMailer admin send failed: ' . $mail->ErrorInfo);
        }
    } else {
        throw new Exception('PHPMailer not loaded.');
    }
} catch (Exception $e) {
    logContactFormError('PHPMailer exception: ' . $e->getMessage());
    $sentAdmin = false;
    $sentCustomer = false;
}

if (!$sentAdmin) {
    if (!$phPMailerLoaded) {
        logContactFormError('PHPMailer not loaded, using fallback mail().');
    }
    if (isset($mail) && !$sentAdmin) {
        logContactFormError('PHPMailer error info: ' . $mail->ErrorInfo);
    }
    $sentAdmin = sendPlainMail($adminEmail, $subjectAdmin, $bodyAdmin, $adminEmail, $email);
    if ($sentAdmin) {
        $sentCustomer = sendPlainMail($email, $subjectCustomer, $bodyCustomer, $adminEmail, $adminEmail);
        if (!$sentCustomer) {
            logContactFormError('Fallback mail() succeeded for admin, but customer email failed.');
        }
    } else {
        logContactFormError('Fallback mail() failed for admin. Last error: ' . print_r(error_get_last(), true));
    }
}

if ($sentAdmin && $sentCustomer) {
    echo json_encode(['success' => true, 'message' => 'Your enquiry was sent successfully. Thank you!']);
    exit;
}

http_response_code(500);
echo json_encode(['success' => false, 'message' => 'Unable to send your enquiry at this time. Please try again later.']);
