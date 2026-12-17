<?php
/** Soon Studio 3.7 — multi-field signup + CAPTCHA + viral referrals + protected CSV + host mail()/optional SMTP. PHP 8.1+. */
declare(strict_types=1);
ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
function respond(int $status, bool $success, string $message, array $extraPayload = []): never {
    http_response_code($status);
    echo json_encode(array_merge(['success' => $success, 'message' => $message], $extraPayload));
    exit;
}
function csvCell(string $value): string {
    return preg_match('/^[=+\-@\t\r\n]/', ltrim($value, ' ')) ? "'" . $value : $value;
}
function verifyCaptchaToken(string $endpoint, string $secret, string $token, string $remoteIp): array {
    $postData = http_build_query(['secret' => $secret, 'response' => $token, 'remoteip' => $remoteIp]);
    if (function_exists('curl_init')) {
        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $postData,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 8,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
        ]);
        $resp = curl_exec($ch);
        curl_close($ch);
        if (is_string($resp) && $resp !== '') {
            $decoded = json_decode($resp, true);
            if (is_array($decoded)) return $decoded;
        }
    }
    $ctx = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
            'content' => $postData,
            'timeout' => 8,
        ],
    ]);
    $resp = @file_get_contents($endpoint, false, $ctx);
    return is_string($resp) ? (json_decode($resp, true) ?: []) : [];
}
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' && ($_GET['count'] ?? '') === '1') {
    $countConfig = require __DIR__ . '/form-config.php';
    if (empty($countConfig['social_proof_enabled'])) respond(404, false, 'Counter unavailable.');
    $start = max(0, (int) ($countConfig['social_proof_start'] ?? 0));
    $dir = getenv('SOON_SUBSCRIBERS_DIR') ?: __DIR__ . '/data';
    $countPath = rtrim($dir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'subscribers.csv.php';
    $count = 0;
    if (is_file($countPath)) {
        $reader = @fopen($countPath, 'r');
        if (!$reader || !flock($reader, LOCK_SH)) respond(503, false, 'Counter temporarily unavailable.');
        fgets($reader); // PHP guard
        $headers = fgetcsv($reader, 0, ',', '"', '');
        if (!is_array($headers) || ($headers[0] ?? '') !== 'email') { flock($reader, LOCK_UN); fclose($reader); respond(503, false, 'Counter temporarily unavailable.'); }
        while (($row = fgetcsv($reader, 0, ',', '"', '')) !== false) if (!empty($row[0])) $count++;
        flock($reader, LOCK_UN); fclose($reader);
    }
    respond(200, true, '', ['count' => $start + $count]);
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: GET, POST'); respond(405, false, 'Please submit the signup form.');
}
if ((int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 16384) respond(413, false, 'Your request is too large.');
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin !== '') {
    $originHost = strtolower((string) parse_url($origin, PHP_URL_HOST));
    $siteHost = strtolower((string) parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST));
    if ($originHost === '' || $originHost !== $siteHost) respond(403, false, 'Please use the form on this website.');
}
$raw = file_get_contents('php://input', false, null, 0, 16385);
if ($raw === false || strlen($raw) > 16384) respond(413, false, 'Your request is too large.');
$input = str_contains(strtolower($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json') ? json_decode($raw, true) : $_POST;
if (!is_array($input)) respond(400, false, 'Please send valid form data.');
if (!empty($input['website'])) respond(200, true, 'Thanks for signing up!');
$config = require __DIR__ . '/form-config.php';
$captcha = is_array($config['captcha'] ?? null) ? $config['captcha'] : [];
$captchaProvider = (string) ($captcha['provider'] ?? 'none');
$captchaSecret = trim((string) (getenv('SOON_CAPTCHA_SECRET') ?: ($captcha['secret_key'] ?? '')));
if (in_array($captchaProvider, ['recaptcha_v2', 'recaptcha_v3', 'turnstile'], true) && $captchaSecret === '') respond(503, false, 'Security verification is not configured. Please contact the site owner.');
if ($captchaProvider === 'math') {
    $ma = (int) ($input['captcha_a'] ?? 0);
    $mb = (int) ($input['captcha_b'] ?? 0);
    $mans = isset($input['captcha_answer']) && $input['captcha_answer'] !== '' ? (int) $input['captcha_answer'] : -9999;
    if ($ma <= 0 || $mb <= 0 || ($ma + $mb) !== $mans) {
        respond(422, false, 'Please solve the math verification challenge accurately.');
    }
} elseif (in_array($captchaProvider, ['recaptcha_v2', 'recaptcha_v3'], true) && $captchaSecret !== '') {
    $token = trim((string) ($input['g-recaptcha-response'] ?? ''));
    if ($token === '') respond(422, false, 'Please complete the reCAPTCHA verification.');
    $check = verifyCaptchaToken('https://www.google.com/recaptcha/api/siteverify', $captchaSecret, $token, (string) ($_SERVER['REMOTE_ADDR'] ?? ''));
    if (empty($check['success'])) respond(422, false, 'reCAPTCHA verification failed. Please try again.');
    if ($captchaProvider === 'recaptcha_v3' && isset($check['score']) && (float) $check['score'] < 0.45) {
        respond(422, false, 'Automated submission blocked. Please try again.');
    }
} elseif ($captchaProvider === 'turnstile' && $captchaSecret !== '') {
    $token = trim((string) ($input['cf-turnstile-response'] ?? ''));
    if ($token === '') respond(422, false, 'Please complete the Turnstile security check.');
    $check = verifyCaptchaToken('https://challenges.cloudflare.com/turnstile/v0/siteverify', $captchaSecret, $token, (string) ($_SERVER['REMOTE_ADDR'] ?? ''));
    if (empty($check['success'])) respond(422, false, 'Security verification failed. Please try again.');
}
$emailInput = $input['email'] ?? '';
if (!is_string($emailInput)) respond(422, false, 'Please enter a valid email address.');
$email = strtolower(trim($emailInput));
if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/', $email)) respond(422, false, 'Please enter a valid email address.');
$values = ['email' => $email];
$labels = ['email' => 'Email'];
$extra = [];
foreach ($config['fields'] as $field) {
    $id = $field['id'];
    if ($id === 'email') continue;
    if (!preg_match('/^(name|phone|company|message|custom_[a-z0-9_]+)$/D', $id)) continue;
    $rawVal = $input[$id] ?? '';
    if (is_array($rawVal)) {
        $rawVal = implode(', ', array_map('strval', $rawVal));
    }
    if (!is_string($rawVal)) respond(422, false, 'Please check the ' . $field['label'] . ' field.');
    $value = trim($rawVal);
    if (!empty($field['required']) && $value === '') respond(422, false, 'Please fill in ' . $field['label'] . '.');
    if (strlen($value) > ((int) ($field['maxLength'] ?? 250)) * 4 || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $value)) respond(422, false, 'Please shorten or correct ' . $field['label'] . '.');
    if ($value !== '' && $field['type'] === 'email' && !filter_var($value, FILTER_VALIDATE_EMAIL)) respond(422, false, 'Please check ' . $field['label'] . '.');
    if ($value !== '' && $field['type'] === 'tel' && (!preg_match('/^[0-9+() .\-xX]{5,60}$/D', $value) || strlen(preg_replace('/\D/', '', $value)) < 5)) respond(422, false, 'Please enter a valid phone number.');
    $values[$id] = $value;
    $labels[$id] = $field['label'];
    if (str_starts_with($id, 'custom_')) $extra[$id] = ['label' => $field['label'], 'value' => $value];
}
/* v1.3: capture the request context used for the consent audit trail. */
$ipAddress = '';
if (PHP_SAPI !== 'cli' && !empty($_SERVER['REMOTE_ADDR'])) {
    $ipAddress = preg_replace('/[^0-9A-Fa-f:.]/', '', (string) $_SERVER['REMOTE_ADDR']);
}
$userAgent = preg_replace('/[\x00-\x1F\x7F]/', ' ', (string) ($_SERVER['HTTP_USER_AGENT'] ?? ''));
$refCode = strtoupper(substr(hash('sha256', 'soon-ref:' . $email), 0, 7));
$referredBy = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($input['referred_by'] ?? ''));
if ($referredBy !== '') $extra['_referred_by'] = ['label' => 'Referred By', 'value' => $referredBy];
$extra['_ref_code'] = ['label' => 'Referral Code', 'value' => $refCode];
$utmSource = substr(preg_replace('/[\x00-\x1F\x7F]/', '', trim((string) ($input['utm_source'] ?? ''))), 0, 120);
$utmMedium = substr(preg_replace('/[\x00-\x1F\x7F]/', '', trim((string) ($input['utm_medium'] ?? ''))), 0, 120);
$utmCampaign = substr(preg_replace('/[\x00-\x1F\x7F]/', '', trim((string) ($input['utm_campaign'] ?? ''))), 0, 120);
$referrerUrl = substr(preg_replace('/[\x00-\x1F\x7F]/', '', trim((string) ($input['referrer'] ?? ($_SERVER['HTTP_REFERER'] ?? '')))), 0, 250);
if (!empty($config['consent_required']) && ($input['consent'] ?? '') !== 'yes') respond(422, false, 'Please check the consent box to continue.');
$consent = ($input['consent'] ?? '') === 'yes' ? 'yes' : '';
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
if (!session_start()) respond(503, false, 'Signups are temporarily unavailable.');
if (time() - (int) ($_SESSION['last_signup'] ?? 0) < 3) {
    header('Retry-After: 3'); respond(429, false, 'Please wait a moment before trying again.');
}
$directory = getenv('SOON_SUBSCRIBERS_DIR') ?: __DIR__ . '/data';
if (!is_dir($directory) && !@mkdir($directory, 0700, true) && !is_dir($directory)) respond(503, false, 'Could not save your signup. Please try later.');
$path = rtrim($directory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'subscribers.csv.php';
$handle = @fopen($path, 'c+');
if ($handle === false || !flock($handle, LOCK_EX)) respond(503, false, 'The list is busy. Please try later.');
@chmod($path, 0600);
$guard = "<?php http_response_code(404); exit; ?>\n";
/* v1.3 (schema v4) adds consent_wording + consent_ip so every stored row is a
   complete consent record. Older 8/12-column files migrate in place below. */
$columns = ['email','name','phone','company','message','extra_fields_json','consent','subscribed_at_utc','utm_source','utm_medium','utm_campaign','referrer','consent_wording','consent_ip'];
$v3Columns = ['email','name','phone','company','message','extra_fields_json','consent','subscribed_at_utc','utm_source','utm_medium','utm_campaign','referrer'];
$v2Columns = ['email','name','phone','company','message','extra_fields_json','consent','subscribed_at_utc'];
$stat = fstat($handle);
if (($stat['size'] ?? 0) === 0) {
    if (fwrite($handle, $guard) !== strlen($guard) || fputcsv($handle, $columns, ',', '"', '') === false) respond(503, false, 'Could not save your signup.');
}
rewind($handle); fgets($handle);
$existingColumns = fgetcsv($handle, 0, ',', '"', '');
// Upgrade v1 (2-column), v2 (8-column) or v3 (12-column) lists cleanly in place under the same exclusive lock.
if (in_array($existingColumns, [['email','subscribed_at_utc'], $v2Columns, $v3Columns], true)) {
    $legacy = [];
    while (($row = fgetcsv($handle, 0, ',', '"', '')) !== false) {
        if ($existingColumns === ['email','subscribed_at_utc']) {
            $legacy[] = array_pad([$row[0] ?? '', '', '', '', '', '', '', $row[1] ?? ''], 14, '');
        } else {
            $legacy[] = array_pad(array_slice($row, 0, count($existingColumns)), 14, '');
        }
    }
    rewind($handle); ftruncate($handle, 0); fwrite($handle, $guard); fputcsv($handle, $columns, ',', '"', '');
    foreach ($legacy as $row) fputcsv($handle, $row, ',', '"', '');
    rewind($handle); fgets($handle); fgetcsv($handle, 0, ',', '"', '');
} elseif ($existingColumns !== $columns) {
    error_log('Soon Studio: unexpected subscriber schema. Backup and inspect data file.');
    respond(503, false, 'Signups are temporarily unavailable.');
}
$csvEmail = csvCell($email);
$rowCount = 0;
while (($row = fgetcsv($handle, 0, ',', '"', '')) !== false) {
    $rowCount++;
    if (strtolower($row[0] ?? '') === $csvEmail) {
        flock($handle, LOCK_UN); fclose($handle); $_SESSION['last_signup'] = time();
        $dupPos = max(1, (int) ($config['referral_base'] ?? 124) + $rowCount - 1);
        respond(200, true, 'Thanks for signing up!', ['ref_code' => $refCode, 'position' => $dupPos]);
    }
}
$timestamp = gmdate('c');
$consentWording = $consent === 'yes' ? csvCell(substr((string) ($config['consent']['text'] ?? $config['consent_text'] ?? ''), 0, 500)) : '';
$row = [$csvEmail, csvCell($values['name'] ?? ''), csvCell($values['phone'] ?? ''), csvCell($values['company'] ?? ''), csvCell($values['message'] ?? ''), json_encode($extra, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE), $consent, $timestamp, csvCell($utmSource), csvCell($utmMedium), csvCell($utmCampaign), csvCell($referrerUrl), $consentWording, csvCell($ipAddress)];
fseek($handle, 0, SEEK_END);
$saved = fputcsv($handle, $row, ',', '"', '') !== false;
fflush($handle); flock($handle, LOCK_UN); fclose($handle);
if (!$saved) respond(503, false, 'Could not save your signup. Please try later.');
$_SESSION['last_signup'] = time();
session_write_close();
$position = max(1, (int) ($config['referral_base'] ?? 124) + $rowCount);
// Build base site URL for referral links in welcome & notification emails
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$hostHeader = preg_replace('/[^A-Za-z0-9.\-:]/', '', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));
$dirUri = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
$personalRefUrl = $scheme . '://' . $hostHeader . ($dirUri !== '' ? $dirUri : '') . '/?ref=' . rawurlencode($refCode);
// The record is already committed. Notification/welcome failure must never discard it.
$sender = trim((string) ($config['sender_email'] ?? ''));
$senderValid = $sender === '' || (filter_var($sender, FILTER_VALIDATE_EMAIL) && !preg_match('/[\r\n]/', $sender));
$transport = ($config['email_transport'] ?? 'mail') === 'smtp' ? 'smtp' : 'mail';
$buildSmtpMailer = static function () use ($config, &$sender): \PHPMailer\PHPMailer\PHPMailer {
    $smtp = is_array($config['smtp'] ?? null) ? $config['smtp'] : [];
    $env = static function (string $name, mixed $fallback): mixed {
        $value = getenv($name);
        return $value !== false && $value !== '' ? $value : $fallback;
    };
    $host = trim((string) $env('SOON_SMTP_HOST', $smtp['host'] ?? ''));
    $port = (int) $env('SOON_SMTP_PORT', $smtp['port'] ?? 587);
    $encryption = strtolower((string) $env('SOON_SMTP_ENCRYPTION', $smtp['encryption'] ?? 'starttls'));
    $authValue = $env('SOON_SMTP_AUTH', $smtp['auth'] ?? true);
    $auth = filter_var($authValue, FILTER_VALIDATE_BOOLEAN);
    $username = (string) $env('SOON_SMTP_USERNAME', $smtp['username'] ?? '');
    $password = (string) $env('SOON_SMTP_PASSWORD', $smtp['password'] ?? '');
    $sender = trim((string) $env('SOON_SMTP_FROM', $sender));
    $validHost = filter_var($host, FILTER_VALIDATE_IP) || filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME);
    if (!$validHost || preg_match('/[\s;\/\\\\]/', $host) || $port < 1 || $port > 65535 || !in_array($encryption, ['starttls', 'smtps', 'none'], true)) throw new RuntimeException('Invalid SMTP settings.');
    if (!filter_var($sender, FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/', $sender)) throw new RuntimeException('SMTP requires a valid sender.');
    if ($auth && ($username === '' || $password === '' || preg_match('/[\r\n\x00]/', $username . $password))) throw new RuntimeException('SMTP authentication is incomplete.');
    $loopback = in_array(strtolower($host), ['localhost', '127.0.0.1', '::1'], true);
    if ($auth && $encryption === 'none' && !$loopback) throw new RuntimeException('Use TLS before sending SMTP credentials.');
    foreach (['Exception.php', 'OAuthTokenProvider.php', 'SMTP.php', 'PHPMailer.php'] as $source) {
        $libPath = __DIR__ . '/lib/PHPMailer/' . $source;
        if (!is_file($libPath)) throw new RuntimeException('SMTP library is missing.');
        require_once $libPath;
    }
    $mailer = new \PHPMailer\PHPMailer\PHPMailer(true);
    $mailer->isSMTP();
    $mailer->Host = str_contains($host, ':') ? '[' . $host . ']' : $host;
    $mailer->Port = $port;
    $mailer->SMTPAuth = $auth;
    $mailer->Username = $username;
    $mailer->Password = $password;
    $mailer->SMTPSecure = $encryption === 'starttls' ? \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS : ($encryption === 'smtps' ? \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS : '');
    $mailer->SMTPAutoTLS = false;
    $mailer->SMTPDebug = 0;
    $mailer->Timeout = 12;
    $mailer->Timelimit = 15;
    $mailer->CharSet = 'UTF-8';
    $mailer->setFrom($sender);
    return $mailer;
};
$recipient = trim((string) ($config['recipient_email'] ?? ''));
if (!empty($config['notify_enabled']) && $recipient !== '') {
    $recipientValid = filter_var($recipient, FILTER_VALIDATE_EMAIL) && !preg_match('/[\r\n]/', $recipient);
    $subjectText = str_replace(["\r", "\n"], ' ', (string) $config['notification_subject']);
    $lines = ['New signup: ' . (string) $config['site_title'], ''];
    foreach ($values as $id => $value) $lines[] = ($labels[$id] ?? $id) . ': ' . $value;
    $lines[] = 'Queue position: #' . $position . ' (Ref code: ' . $refCode . ')';
    if ($referredBy !== '') $lines[] = 'Referred by: ' . $referredBy;
    if ($utmSource !== '' || $utmMedium !== '' || $utmCampaign !== '') {
        $lines[] = 'UTM Attribution: source=' . $utmSource . ' | medium=' . $utmMedium . ' | campaign=' . $utmCampaign;
    }
    if ($referrerUrl !== '') $lines[] = 'Referrer: ' . $referrerUrl;
    $consentCfg = is_array($config['consent'] ?? null) ? $config['consent'] : [];
    $consentText = trim((string) ($consentCfg['text'] ?? $config['consent_text'] ?? ''));
    $lines[] = '';
    $lines[] = '--- CONSENT RECORD ---';
    $lines[] = 'Agreed: ' . ($consent === 'yes' ? 'YES' : 'NO');
    if ($consent === 'yes') {
        $lines[] = 'Wording agreed to: "' . $consentText . '"';
        $lines[] = 'Agreed at (UTC): ' . $timestamp;
        $lines[] = 'Method: explicit opt-in checkbox on the signup form';
        if (!empty($consentCfg['doc_version'])) $lines[] = 'Policy version: ' . (string) $consentCfg['doc_version'];
        $privacyLink = trim((string) ($consentCfg['privacy_link'] ?? ''));
        $lines[] = 'Privacy Policy: ' . (string) ($consentCfg['privacy_title'] ?? 'Privacy Policy') . ($privacyLink !== '' ? ' (' . $privacyLink . ')' : ' (in-page modal, no external URL supplied)');
        if (!empty($consentCfg['terms_link']) || !empty($consentCfg['terms_title'])) {
            $termsLink = trim((string) ($consentCfg['terms_link'] ?? ''));
            $lines[] = 'Terms of Service: ' . (string) ($consentCfg['terms_title'] ?? 'Terms of Service') . ($termsLink !== '' ? ' (' . $termsLink . ')' : ' (in-page modal, no external URL supplied)');
        }
        $lines[] = 'IP address: ' . $ipAddress;
        $lines[] = 'User agent: ' . mb_substr($userAgent, 0, 300);
    }
    $lines[] = '';
    $lines[] = '--- SUBSCRIBER DETAILS ---';
    $lines[] = 'Email: ' . $email;
    foreach ($values as $id => $value) {
        if ($id === 'email') continue;
        if (trim((string) $value) !== '') $lines[] = ($labels[$id] ?? $id) . ': ' . $value;
    }
    $lines[] = 'Consent stored in CSV: ' . ($consent === 'yes' ? 'yes' : 'no');
    $lines[] = '';
    $lines[] = 'Submitted at (UTC): ' . $timestamp;
    if ($recipientValid && $senderValid) {
        if ($transport === 'smtp') {
            try {
                $mailer = $buildSmtpMailer();
                $mailer->addAddress($recipient);
                $mailer->addReplyTo($email);
                $mailer->Subject = $subjectText;
                $mailer->Body = implode("\n", $lines);
                $mailer->isHTML(false);
                $mailer->send();
            } catch (\Throwable $error) {
                error_log('Soon Studio: SMTP notification failed. Signup is saved.');
            }
        } elseif (function_exists('mail')) {
            $subject = '=?UTF-8?B?' . base64_encode($subjectText) . '?=';
            $headers = ['MIME-Version' => '1.0', 'Content-Type' => 'text/plain; charset=UTF-8', 'Reply-To' => $email];
            if ($sender !== '') $headers['From'] = $sender;
            if (!@mail($recipient, $subject, implode("\n", $lines), $headers)) error_log('Soon Studio: mail() did not accept the notification. Signup is saved in CSV.');
        }
    }
}
// Optional branded HTML subscriber auto-responder email (includes coupon, VIP link & personal referral queue link)
$welcome = is_array($config['welcome_email'] ?? null) ? $config['welcome_email'] : [];
if (!empty($welcome['enabled']) && $senderValid) {
    $wSubject = str_replace(["\r", "\n"], ' ', (string) ($welcome['subject'] ?? 'Welcome aboard!'));
    $wHeading = htmlspecialchars((string) ($welcome['heading'] ?? "You're officially on the list"), ENT_QUOTES, 'UTF-8');
    $wBody = nl2br(htmlspecialchars((string) ($welcome['body'] ?? ''), ENT_QUOTES, 'UTF-8'));
    $accent = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($config['accent_color'] ?? '')) ? (string) $config['accent_color'] : '#7c5cff';
    $inc = is_array($config['incentive'] ?? null) ? $config['incentive'] : [];
    $extraBlocks = '';
    if (($inc['mode'] ?? '') === 'coupon' && !empty($inc['code'])) {
        $extraBlocks .= '<div style="margin:20px 0;padding:14px 18px;border:1px dashed ' . $accent . ';border-radius:10px;background:#f8f7ff;text-align:center"><div style="font-size:11px;text-transform:uppercase;letter-spacing:1.5px;color:#666">Early-Access Code</div><div style="margin-top:6px;font-family:monospace;font-size:20px;font-weight:700;letter-spacing:2px;color:#111">' . htmlspecialchars((string) $inc['code'], ENT_QUOTES, 'UTF-8') . '</div></div>';
    }
    if (!empty($inc['url'])) {
        $extraBlocks .= '<p style="margin:20px 0"><a href="' . htmlspecialchars((string) $inc['url'], ENT_QUOTES, 'UTF-8') . '" style="display:inline-block;padding:11px 22px;background:' . $accent . ';color:#ffffff;text-decoration:none;border-radius:8px;font-weight:600">' . htmlspecialchars((string) ($inc['cta_label'] ?? 'Claim early-access perk'), ENT_QUOTES, 'UTF-8') . '</a></p>';
    }
    if (!empty($config['referral_enabled'])) {
        $extraBlocks .= '<div style="margin:20px 0 0;padding:14px 16px;background:#f4f5f7;border-radius:10px;font-size:13px;color:#333"><strong>Queue Position: #' . $position . '</strong><br>Share your personal invite link to move up the waitlist:<br><a href="' . htmlspecialchars($personalRefUrl, ENT_QUOTES, 'UTF-8') . '" style="color:' . $accent . ';word-break:break-all">' . htmlspecialchars($personalRefUrl, ENT_QUOTES, 'UTF-8') . '</a></div>';
    }
    $htmlMail = '<!doctype html><html><body style="margin:0;padding:28px 16px;background:#f4f4f6;font-family:-apple-system,BlinkMacSystemFont,Segoe UI,Roboto,sans-serif;color:#18181b"><div style="max-width:540px;margin:0 auto;background:#ffffff;border-radius:16px;padding:32px 28px;border:1px solid #e4e4e7"><h1 style="margin:0 0 14px;font-size:22px;line-height:1.3;color:#111827">' . $wHeading . '</h1><div style="font-size:15px;line-height:1.65;color:#3f3f46">' . $wBody . '</div>' . $extraBlocks . '<hr style="border:0;border-top:1px solid #ececee;margin:24px 0 14px"><p style="margin:0;font-size:12px;color:#71717a">' . htmlspecialchars((string) ($config['site_title'] ?? ''), ENT_QUOTES, 'UTF-8') . '</p></div></body></html>';
    if ($transport === 'smtp') {
        try {
            $wMailer = $buildSmtpMailer();
            $wMailer->addAddress($email);
            if ($recipient !== '' && filter_var($recipient, FILTER_VALIDATE_EMAIL)) $wMailer->addReplyTo($recipient);
            $wMailer->Subject = $wSubject;
            $wMailer->isHTML(true);
            $wMailer->Body = $htmlMail;
            $wMailer->AltBody = strip_tags(str_replace(['<br>', '<br/>', '<br />'], "\n", $htmlMail));
            $wMailer->send();
        } catch (\Throwable $e) {
            error_log('Soon Studio: SMTP welcome email failed.');
        }
    } elseif (function_exists('mail')) {
        $encSub = '=?UTF-8?B?' . base64_encode($wSubject) . '?=';
        $wHeaders = ['MIME-Version' => '1.0', 'Content-Type' => 'text/html; charset=UTF-8'];
        if ($sender !== '') $wHeaders['From'] = $sender;
        @mail($email, $encSub, $htmlMail, $wHeaders);
    }
}
respond(200, true, 'Thanks for signing up!', ['ref_code' => $refCode, 'position' => $position]);
