<?php
/**
 * Email Configuration
 * Handles email sending for the SCMS
 */

// ========== MAIL CONFIGURATION ==========
// Using PHP's built-in mail() function
// For production, consider using PHPMailer or SwiftMailer with SMTP

define('MAIL_FROM', 'noreply@scms.edu');
define('MAIL_FROM_NAME', 'SCMS - Student Concern Management System');
define('MAIL_REPLY_TO', 'support@scms.edu');

/**
 * Send a single email
 * @param string $to Recipient email
 * @param string $subject Email subject
 * @param string $message Email body
 * @param string $headers Optional email headers
 * @return bool
 */
function send_email(string $to, string $subject, string $message, string $headers = ''): bool {
    if (empty($to) || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
        error_log("Invalid email recipient: $to");
        return false;
    }

    // Build headers if not provided
    if (empty($headers)) {
        $headers = "From: " . MAIL_FROM_NAME . " <" . MAIL_FROM . ">\r\n";
        $headers .= "Reply-To: " . MAIL_REPLY_TO . "\r\n";
        $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
    }

    // Sanitize subject to prevent header injection
    $subject = str_replace(["\r", "\n"], '', $subject);

    // Send the email
    $sent = mail($to, $subject, $message, $headers);

    if ($sent) {
        error_log("Email sent to $to: $subject");
    } else {
        error_log("Failed to send email to $to: $subject");
    }

    return $sent;
}

/**
 * Format a nice HTML-like email template (plain text version)
 * @param string $subject Subject line
 * @param string $greeting Greeting (e.g., "Dear Student")
 * @param string $body Main body content
 * @param array $cta Call-to-action button (url, text)
 * @return string
 */
function format_email(string $subject, string $greeting, string $body, array $cta = []): string {
    $template = <<<EMAIL
$greeting,

$body

EMAIL;

    if (!empty($cta)) {
        $template .= "\n" . str_repeat("=", 50) . "\n";
        $template .= "🔗 " . $cta['text'] . ": " . $cta['url'] . "\n";
        $template .= str_repeat("=", 50) . "\n";
    }

    $template .= <<<EMAIL

---
This is an automated message from SCMS
Student Concern Management System
Do not reply to this email. For support: support@scms.edu

EMAIL;

    return trim($template);
}
