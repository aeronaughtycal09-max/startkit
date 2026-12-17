# NEON RAIN — Sign On Soon — deployment notes

## Deploy
Upload the complete export to HTTPS hosting with PHP 8.1 or later. The visual page and countdown can run on static hosting, but signup, social-proof counts and referrals require PHP. Set the launch date and your social destinations in the builder before exporting. The default launch date is a placeholder.

The page's primary CSS and JavaScript are embedded in index.html. Bundled Monoton and Space Mono fonts are in assets/ with their SIL Open Font Licenses; other chosen Google Fonts may require internet access. The extra style.css is a generated compatibility file and is not loaded by the NEON page. Custom CSS is embedded in index.html. If using a Content Security Policy, authorize the exact inline scripts and styles using appropriate hashes or nonces. Use a modern browser that supports CSS @scope.

## Signup, social proof and referrals
The starting count is an owner-provided baseline plus unique records in the subscriber file. Use zero if the existing records already include everyone in your baseline. Failed and duplicate submissions do not increment the count. The builder preview is a simulation. The count is refreshed on load, after signup, when returning to the tab, and periodically while visible. An unavailable count appears as a dash.

If referral sharing is enabled, a successful signup reveals a personal link; a referred signup saves its referral code with its record. The queue position reflects signup order: referrals do not change the position and no reward is automatically issued. Preserve your subscriber data when redeploying, or counts and referrals will reset.

## Data and notifications
The PHP handler stores subscriber records in data/subscribers.csv.php. It uses a PHP guard and Apache .htaccess, but stronger isolation is recommended: set SOON_SUBSCRIBERS_DIR to a private writable folder outside the web root. On Nginx deny access to /data/; ensure PHP source cannot be downloaded. The PHP process needs write access; never use permissions 777. Retrieve records privately via your host or SFTP, remove the first guard line, and save the remainder as a CSV. Do not publish subscriber data. Add suitable consent/privacy wording and host-level rate limiting.

Mail notifications are enabled. Configure and test the recipient and delivery transport; signup remains saved even if notification delivery fails. SMTP uses bundled PHPMailer only when selected at export. Sender, recipient and SMTP settings are in form-config.php, which must not be exposed or committed to a public repository. Prefer SOON_SMTP_PASSWORD and related SOON_SMTP_* environment variables for secrets. Verify TLS, SPF/DKIM/DMARC and actual inbox delivery. Optional CAPTCHA requires valid provider keys and server configuration.

## Rain and progress
RAIN mm is a decorative animation counter, not a weather measurement. Rain respects reduced-motion preferences. The copyright statement is configured in the builder's Content tab. 

## Local test
Run php -S localhost:8080 from the extracted site folder and visit http://localhost:8080. Test with synthetic email addresses and remove test data before launch.
