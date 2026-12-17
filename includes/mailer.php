<?php
/**
 * Email OTP Sender (HTTPS API — works on InfinityFree where PHP mail() is disabled)
 * ---------------------------------------------------------------------------
 * RECOMMENDED FREE SETUP (Brevo - 300 free emails/day to ANY user email):
 *   1. Sign up free at https://www.brevo.com
 *   2. Verify your Gmail/email as a Sender (Senders, Domains & Dedicated IPs -> Senders)
 *   3. Go to SMTP & API -> API Keys -> Generate a new API key
 *   4. Paste your API key and verified sender email below.
 * ---------------------------------------------------------------------------
 */

$BREVO_API_KEY   = ''; // Paste Brevo v3 API key (starts with xkeysib-...)
$MAIL_FROM_EMAIL = ''; // Your verified sender email in Brevo (e.g. yourname@gmail.com)
$MAIL_FROM_NAME  = 'PG Life Security';

// Optional alternative: Resend API (requires verified custom domain for arbitrary recipients)
$RESEND_API_KEY  = '';

/**
 * Sends a 6-digit OTP email for signup, reset, or change. Returns [bool $ok, string $error].
 */
function send_otp_email(string $toEmail, string $toName, string $otp, string $purpose): array {
    global $BREVO_API_KEY, $MAIL_FROM_EMAIL, $MAIL_FROM_NAME, $RESEND_API_KEY;

    $actionLabel = match ($purpose) {
        'signup' => 'Email Verification',
        'change' => 'Password Change',
        default  => 'Password Reset',
    };
    $subject = "Your PG Life {$actionLabel} OTP: {$otp}";
    $safeName = htmlspecialchars($toName ?: 'Student', ENT_QUOTES, 'UTF-8');

    $htmlBody = "
      <div style='font-family:Arial,sans-serif;max-width:520px;margin:0 auto;padding:24px;border:1px solid #e2e8f0;border-radius:12px;'>
        <h2 style='color:#1d4ed8;margin-top:0;'>PG Life &mdash; {$actionLabel}</h2>
        <p style='color:#334155;'>Hi {$safeName},</p>
        <p style='color:#334155;'>Use the 6-digit One-Time Password (OTP) below to complete your {$actionLabel}. This code expires in <strong>10 minutes</strong>.</p>
        <div style='background:#f1f5f9;border-radius:10px;padding:18px;text-align:center;margin:20px 0;'>
          <span style='font-size:32px;font-weight:800;letter-spacing:8px;color:#0f172a;'>{$otp}</span>
        </div>
        <p style='color:#64748b;font-size:13px;'>If you did not request this, you can safely ignore this email.</p>
      </div>
    ";
    $textBody = "Hi " . ($toName ?: 'Student') . ",\n\nYour PG Life {$actionLabel} OTP is: {$otp}\nThis code expires in 10 minutes.\n\nIf you did not request this, please ignore this email.";

    // 1) Brevo HTTPS API (Best for InfinityFree)
    if (!empty($BREVO_API_KEY) && !empty($MAIL_FROM_EMAIL) && function_exists('curl_init')) {
        $payload = json_encode([
            'sender'      => ['name' => $MAIL_FROM_NAME, 'email' => $MAIL_FROM_EMAIL],
            'to'          => [['email' => $toEmail, 'name' => $toName ?: $toEmail]],
            'subject'     => $subject,
            'htmlContent' => $htmlBody,
            'textContent' => $textBody,
        ]);
        $ch = curl_init('https://api.brevo.com/v3/smtp/email');
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_HTTPHEADER     => [
                'api-key: ' . $BREVO_API_KEY,
                'Content-Type: application/json',
                'Accept: application/json',
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 8,
            CURLOPT_CONNECTTIMEOUT => 5,
        ]);
        $resp = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err  = curl_error($ch);
        curl_close($ch);

        if ($code >= 200 && $code < 300) {
            return [true, ''];
        }
        return [false, 'Email delivery failed (Brevo HTTP ' . $code . '). Check your API key and verified sender in includes/mailer.php. ' . $err];
    }

    // 2) Resend HTTPS API (Optional)
    if (!empty($RESEND_API_KEY) && function_exists('curl_init')) {
        $from = !empty($MAIL_FROM_EMAIL) ? "{$MAIL_FROM_NAME} <{$MAIL_FROM_EMAIL}>" : 'PG Life <onboarding@resend.dev>';
        $payload = json_encode([
            'from'    => $from,
            'to'      => [$toEmail],
            'subject' => $subject,
            'html'    => $htmlBody,
            'text'    => $textBody,
        ]);
        $ch = curl_init('https://api.resend.com/emails');
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $RESEND_API_KEY,
                'Content-Type: application/json',
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 8,
        ]);
        $resp = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($code >= 200 && $code < 300) {
            return [true, ''];
        }
        return [false, 'Email delivery failed (Resend HTTP ' . $code . ').'];
    }

    return [false, 'Email service is not configured yet. Add your free Brevo API key and verified sender email in includes/mailer.php.'];
}
