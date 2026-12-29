<?php
/**
 * Owner Notification & Admin Leads Configuration
 * ---------------------------------------------------------------------------
 * InfinityFree disables PHP mail(), so this helper uses HTTPS (port 443)
 * push notifications that work reliably on free hosting:
 *
 *   1) ntfy.sh (Easiest - 30 seconds):
 *      Install the free "ntfy" app on Android/iOS, subscribe to a unique topic
 *      name (e.g. "pglife-zameer-alerts-7051"), and set $NTFY_TOPIC below.
 *
 *   2) Telegram Bot (Optional):
 *      Create a bot with @BotFather, get your Chat ID from @userinfobot, and
 *      fill in $TELEGRAM_BOT_TOKEN and $TELEGRAM_CHAT_ID below.
 *
 *   3) Resend Email API (Optional, free tier at resend.com):
 *      Fill in $RESEND_API_KEY and $OWNER_EMAIL below for email alerts.
 * ---------------------------------------------------------------------------
 */

// Password to open https://mirzameer.site.je/admin_leads.php (CHANGE THIS!)
$ADMIN_LEADS_PASSWORD = 'change_me_123';

// 1) ntfy.sh instant phone push (set a private, hard-to-guess topic name)
$NTFY_TOPIC = ''; // e.g. 'pglife-zameer-alerts-7051'

// 2) Telegram Bot instant push (leave blank to skip)
$TELEGRAM_BOT_TOKEN = '';
$TELEGRAM_CHAT_ID   = '';

// 3) Resend HTTP Email API (leave blank to skip)
$RESEND_API_KEY = '';
$OWNER_EMAIL    = '';

/**
 * Sends a non-blocking notification to all configured channels.
 * Never throws or breaks the user's AJAX request if a channel is unconfigured.
 */
function send_owner_notification(string $title, string $message): void {
    global $NTFY_TOPIC, $TELEGRAM_BOT_TOKEN, $TELEGRAM_CHAT_ID, $RESEND_API_KEY, $OWNER_EMAIL;

    // Channel 1: ntfy.sh push notification
    if (!empty($NTFY_TOPIC) && function_exists('curl_init')) {
        $ch = curl_init('https://ntfy.sh/' . rawurlencode($NTFY_TOPIC));
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $message,
            CURLOPT_HTTPHEADER     => [
                'Title: ' . $title,
                'Priority: high',
                'Tags: house,bell',
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 4,
            CURLOPT_CONNECTTIMEOUT => 3,
        ]);
        @curl_exec($ch);
        curl_close($ch);
    }

    // Channel 2: Telegram Bot push notification
    if (!empty($TELEGRAM_BOT_TOKEN) && !empty($TELEGRAM_CHAT_ID) && function_exists('curl_init')) {
        $tgUrl = 'https://api.telegram.org/bot' . $TELEGRAM_BOT_TOKEN . '/sendMessage';
        $payload = http_build_query([
            'chat_id'    => $TELEGRAM_CHAT_ID,
            'text'       => "*{$title}*\n\n{$message}",
            'parse_mode' => 'Markdown',
        ]);
        $ch = curl_init($tgUrl);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 4,
            CURLOPT_CONNECTTIMEOUT => 3,
        ]);
        @curl_exec($ch);
        curl_close($ch);
    }

    // Channel 3: Resend Email API (HTTPS)
    if (!empty($RESEND_API_KEY) && !empty($OWNER_EMAIL) && function_exists('curl_init')) {
        $body = json_encode([
            'from'    => 'PG Life Alerts <onboarding@resend.dev>',
            'to'      => [$OWNER_EMAIL],
            'subject' => $title,
            'text'    => $message,
        ]);
        $ch = curl_init('https://api.resend.com/emails');
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $body,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $RESEND_API_KEY,
                'Content-Type: application/json',
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 5,
            CURLOPT_CONNECTTIMEOUT => 3,
        ]);
        @curl_exec($ch);
        curl_close($ch);
    }
}
