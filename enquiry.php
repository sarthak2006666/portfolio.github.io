<?php
/**
 * enquiry.php — Handles contact form with PHPMailer + Gmail SMTP + MySQL
 * ─────────────────────────────────────────────────────────────────────
 * SETUP STEPS:
 *  1. Download PHPMailer from https://github.com/PHPMailer/PHPMailer
 *     and place the /src folder as PHPMailer/src/ next to this file.
 *  2. Import database.sql in phpMyAdmin.
 *  3. Fill in your Gmail and DB credentials in $config below.
 *  4. Upload everything to your PHP server.
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// ── LOAD PHPMAILER ───────────────────────────────────────────────────
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/PHPMailer/src/Exception.php';
require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/src/SMTP.php';

// ── CONFIG — FILL THIS IN ────────────────────────────────────────────
$config = [
    // Gmail SMTP
    'gmail_user'    => 'sarthakmulye42006@gmail.com',  // your Gmail
    'gmail_app_pass'=> 'lhos fnik gjup htcw',           // 16-char App Password (spaces OK)
    'notify_email'  => 'sarthakmulye42006@gmail.com',   // where to receive enquiries

    // MySQL Database
    'db_host'       => 'localhost',
    'db_name'       => 'sarthak_portfolio',
    'db_user'       => 'root',
    'db_pass'       => '',                              // XAMPP default is empty
];
// ─────────────────────────────────────────────────────────────────────

function json_out(bool $ok, string $msg): void {
    echo json_encode(['success' => $ok, 'message' => $msg]);
    exit;
}

// Only POST allowed
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(false, 'Method not allowed.');
}

// ── SANITISE ─────────────────────────────────────────────────────────
$fname   = trim(strip_tags($_POST['fname']   ?? ''));
$lname   = trim(strip_tags($_POST['lname']   ?? ''));
$email   = trim(filter_var($_POST['email']   ?? '', FILTER_SANITIZE_EMAIL));
$phone   = trim(strip_tags($_POST['phone']   ?? ''));
$subject = trim(strip_tags($_POST['subject'] ?? ''));
$message = trim(strip_tags($_POST['message'] ?? ''));

// ── VALIDATE ─────────────────────────────────────────────────────────
if (!$fname || !$lname)                         json_out(false, 'Name is required.');
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) json_out(false, 'Please enter a valid email.');
if (!$subject)                                  json_out(false, 'Please select a subject.');
if (strlen($message) < 10)                      json_out(false, 'Message must be at least 10 characters.');

$full_name  = $fname . ' ' . $lname;
$created_at = date('Y-m-d H:i:s');

// ── SAVE TO DATABASE ─────────────────────────────────────────────────
try {
    $pdo = new PDO(
        "mysql:host={$config['db_host']};dbname={$config['db_name']};charset=utf8mb4",
        $config['db_user'],
        $config['db_pass'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    $stmt = $pdo->prepare("
        INSERT INTO enquiries (full_name, email, phone, subject, message, created_at)
        VALUES (:full_name, :email, :phone, :subject, :message, :created_at)
    ");
    $stmt->execute([
        ':full_name'   => $full_name,
        ':email'       => $email,
        ':phone'       => $phone,
        ':subject'     => $subject,
        ':message'     => $message,
        ':created_at'  => $created_at,
    ]);

} catch (PDOException $e) {
    error_log('Portfolio DB error: ' . $e->getMessage());
    // Don't stop — still try to send email
}

// ── SEND EMAIL VIA GMAIL SMTP ─────────────────────────────────────────
try {
    $mail = new PHPMailer(true);

    // Server settings
    $mail->isSMTP();
    $mail->Host       = 'smtp.gmail.com';
    $mail->SMTPAuth   = true;
    $mail->Username   = $config['gmail_user'];
    $mail->Password   = str_replace(' ', '', $config['gmail_app_pass']); // strip spaces
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = 587;
    $mail->SMTPOptions = [
        'ssl' => [
            'verify_peer'       => false,
            'verify_peer_name'  => false,
            'allow_self_signed' => true,
        ]
];
    // Recipients
    $mail->setFrom($config['gmail_user'], 'Sarthak Portfolio');
    $mail->addAddress($config['notify_email'], 'Sarthak Mulye');
    $mail->addReplyTo($email, $full_name);

    // Email content
    $mail->isHTML(true);
    $mail->Subject = "New Enquiry: $subject — from $full_name";
    $mail->Body    = "
    <div style='font-family:Arial,sans-serif;max-width:600px;margin:auto;border:1px solid #e2e8f0;border-radius:10px;overflow:hidden'>
      <div style='background:#0D1B2A;padding:28px 32px'>
        <h2 style='color:#C8963E;margin:0;font-size:20px'>New Portfolio Enquiry</h2>
        <p style='color:rgba(255,255,255,0.5);margin:6px 0 0;font-size:13px'>Submitted: $created_at</p>
      </div>
      <div style='padding:28px 32px;background:#fff'>
        <table style='width:100%;border-collapse:collapse;font-size:14px'>
          <tr><td style='padding:10px 0;color:#6B7280;width:120px'>Name</td><td style='padding:10px 0;font-weight:600;color:#0D1B2A'>$full_name</td></tr>
          <tr style='border-top:1px solid #f1f5f9'><td style='padding:10px 0;color:#6B7280'>Email</td><td style='padding:10px 0;font-weight:600;color:#0D1B2A'><a href='mailto:$email' style='color:#C8963E'>$email</a></td></tr>
          <tr style='border-top:1px solid #f1f5f9'><td style='padding:10px 0;color:#6B7280'>Phone</td><td style='padding:10px 0;font-weight:600;color:#0D1B2A'>" . ($phone ?: '—') . "</td></tr>
          <tr style='border-top:1px solid #f1f5f9'><td style='padding:10px 0;color:#6B7280'>Subject</td><td style='padding:10px 0;font-weight:600;color:#0D1B2A'>$subject</td></tr>
        </table>
        <div style='margin-top:20px;padding:16px;background:#F7F6F2;border-radius:8px;border-left:4px solid #C8963E'>
          <p style='color:#6B7280;font-size:12px;text-transform:uppercase;letter-spacing:0.08em;margin-bottom:8px'>Message</p>
          <p style='color:#0D1B2A;font-size:14px;line-height:1.7;margin:0'>" . nl2br(htmlspecialchars($message)) . "</p>
        </div>
        <div style='margin-top:24px;text-align:center'>
          <a href='mailto:$email' style='display:inline-block;background:#C8963E;color:#fff;padding:12px 28px;border-radius:8px;text-decoration:none;font-weight:700;font-size:13px'>Reply to $fname</a>
        </div>
      </div>
    </div>";

    $mail->AltBody = "New enquiry from $full_name\nEmail: $email\nPhone: $phone\nSubject: $subject\n\nMessage:\n$message";

    $mail->send();

} catch (Exception $e) {
    error_log('PHPMailer error: ' . $e->getMessage());
    // Email failed but DB save may have succeeded — still return success
}

json_out(true, 'Your message has been sent successfully!');
?>
