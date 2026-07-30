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
$phone = trim((string)($data['phone'] ?? ''));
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

if (!preg_match('/^\d{10}$/', $phone)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Please enter a valid 10-digit phone number.']);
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
    . "<p><strong>Phone:</strong> " . htmlspecialchars($phone, ENT_QUOTES, 'UTF-8') . "</p>\n"
    . "<p><strong>Preferred date:</strong> " . htmlspecialchars($date, ENT_QUOTES, 'UTF-8') . "</p>\n"
    . "<p><strong>Service:</strong> " . htmlspecialchars($service, ENT_QUOTES, 'UTF-8') . "</p>\n"
    . "<p><strong>Message:</strong><br>" . nl2br(htmlspecialchars($message, ENT_QUOTES, 'UTF-8')) . "</p>\n"
    . "<p><em>Sent from website contact form.</em></p>";

$customerName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
$customerPhone = htmlspecialchars($phone, ENT_QUOTES, 'UTF-8');
$customerService = htmlspecialchars($service, ENT_QUOTES, 'UTF-8');
$customerDate = htmlspecialchars($date, ENT_QUOTES, 'UTF-8');
$customerMessage = nl2br(htmlspecialchars($message, ENT_QUOTES, 'UTF-8'));
$brandLogoUrl = 'https://bjmediaworks.in/logo.png';

// Table-based markup and inline styles provide reliable rendering across major email clients.
$bodyCustomer = '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="x-apple-disable-message-reformatting">
    <title>Thank you for contacting ' . $siteName . '</title>
    <style>
        @media only screen and (max-width: 600px) {
            .email-shell { width: 100% !important; }
            .email-content { padding: 32px 24px !important; }
            .email-header { padding: 28px 24px !important; }
            .detail-label, .detail-value { display: block !important; width: 100% !important; }
            .detail-label { padding-bottom: 6px !important; }
            .detail-value { padding-left: 0 !important; }
        }
    </style>
</head>
<body style="margin:0; padding:0; background-color:#f4f6f8; color:#20252b; font-family:Arial, Helvetica, sans-serif;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="width:100%; background-color:#f4f6f8;">
        <tr>
            <td align="center" style="padding:32px 16px;">
                <table role="presentation" class="email-shell" width="600" cellspacing="0" cellpadding="0" border="0" style="width:600px; max-width:600px; background-color:#ffffff; border-radius:18px; overflow:hidden; box-shadow:0 8px 28px rgba(25, 35, 45, 0.08);">
                    <tr>
                        <td class="email-header" align="center" style="padding:30px 40px; background:linear-gradient(135deg, #050505 0%, #18232d 100%); border-bottom:4px solid #f5bb24;">
                            <img src="' . $brandLogoUrl . '" width="128" alt="' . $siteName . '" style="display:block; width:128px; max-width:128px; height:auto; border:0; outline:none; text-decoration:none;">
                        </td>
                    </tr>
                    <tr>
                        <td class="email-content" style="padding:40px;">
                            <p style="margin:0 0 12px; color:#d69200; font-size:13px; font-weight:700; letter-spacing:1.4px; text-transform:uppercase;">Enquiry received</p>
                            <h1 style="margin:0 0 18px; color:#17212b; font-size:28px; line-height:36px; font-weight:700;">Thanks for reaching out, ' . $customerName . '!</h1>
                            <p style="margin:0 0 28px; color:#59636d; font-size:16px; line-height:25px;">We have received your enquiry and a member of our team will get back to you as soon as possible.</p>

                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="width:100%; margin:0 0 28px; background-color:#fffaf0; border:1px solid #f6e2ab; border-radius:12px;">
                                <tr>
                                    <td style="padding:20px 22px;">
                                        <p style="margin:0 0 14px; color:#17212b; font-size:16px; font-weight:700;">Your enquiry details</p>
                                        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="width:100%;">
                                            <tr>
                                                <td class="detail-label" valign="top" style="width:120px; padding:0 12px 10px 0; color:#8a6a21; font-size:14px; font-weight:700;">Service</td>
                                                <td class="detail-value" valign="top" style="padding:0 0 10px 12px; color:#303a43; font-size:14px; line-height:21px; border-left:1px solid #eddca9;">' . $customerService . '</td>
                                            </tr>
                                            <tr>
                                                <td class="detail-label" valign="top" style="width:120px; padding:10px 12px; color:#8a6a21; font-size:14px; font-weight:700; border-top:1px solid #f2e6c2;">Phone</td>
                                                <td class="detail-value" valign="top" style="padding:10px 0 10px 12px; color:#303a43; font-size:14px; line-height:21px; border-top:1px solid #f2e6c2; border-left:1px solid #eddca9;">' . $customerPhone . '</td>
                                            </tr>
                                            <tr>
                                                <td class="detail-label" valign="top" style="width:120px; padding:10px 12px 0 0; color:#8a6a21; font-size:14px; font-weight:700; border-top:1px solid #f2e6c2;">Preferred date</td>
                                                <td class="detail-value" valign="top" style="padding:10px 0 0 12px; color:#303a43; font-size:14px; line-height:21px; border-top:1px solid #f2e6c2; border-left:1px solid #eddca9;">' . $customerDate . '</td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:0 0 10px; color:#17212b; font-size:16px; font-weight:700;">Your message</p>
                            <div style="margin:0 0 30px; padding:18px 20px; background-color:#f7f8fa; border-left:4px solid #f5bb24; border-radius:0 8px 8px 0; color:#59636d; font-size:15px; line-height:24px;">' . $customerMessage . '</div>
                            <p style="margin:0; color:#59636d; font-size:16px; line-height:25px;">Warm regards,<br><strong style="color:#17212b;">' . $siteName . ' Team</strong></p>
                        </td>
                    </tr>
                    <tr>
                        <td align="center" style="padding:22px 28px; background-color:#17212b; color:#aeb7c0; font-size:12px; line-height:18px;">
                            © ' . date('Y') . ' ' . $siteName . '. All rights reserved.<br>
                            This is an automated confirmation of your website enquiry.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>';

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
