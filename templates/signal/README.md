# Signal — Something good is coming

## Deploy
Upload every extracted file, including form-config.php, assets/ and data/, to HTTPS hosting with PHP 8.1+. No build step is required. The design works on static hosts; the form does not.

## Calendar and social proof
Calendar uses the configured launch date/time, duration and location; the builder interprets datetime-local in your browser timezone and exports an absolute UTC instant. Test the time before publishing. ICS, Google Calendar and Outlook are supported. Decorative avatars are not subscriber photos. The preview count is a simulation. Production shows your owner-supplied baseline plus saved unique subscriber records; use zero if the existing CSV already includes your baseline. Counts refresh on load, after signup and every 30 seconds while visible. Duplicate or failed signups do not add records. Static hosting, file URLs and template packages without a backend show a dash, not a fictional count. Preserve subscriber data on redeploy. The public count endpoint reveals only an aggregate, not emails.

## Browser runtime
Open index.html, not a JavaScript source file. The readable browser runtime is embedded at the end of index.html; this export does not include standalone script.js or custom.js files. Optional custom JavaScript follows the runtime in its own inline script and still runs only in the exported site. CSS and assets remain separate files. If your host enforces a Content Security Policy that prohibits inline scripts, authorize these exact blocks with script hashes or nonces rather than broadly weakening the policy. Do not disable antivirus protection. A named antivirus detection still needs investigation; this packaging change is not an antivirus certification.

## Email notifications
Notifications are enabled. No recipient is configured yet. Add one in the builder or form-config.php.
Selected transport: SMTP through bundled PHPMailer 7.1.1 (no Composer required). Host mail() requires an enabled host mail service; SMTP requires an authorized provider/relay and sender address. Use a domain-owned sender, configure SPF/DKIM/DMARC, and test inbox/spam folders. Acceptance by mail() or an SMTP server is not guaranteed inbox delivery. There is no automatic welcome email.

### Optional SMTP
Choose SMTP in the builder before export to include lib/PHPMailer/. Settings and any entered password are kept in form-config.php, never public HTML/CSS/JS. The password is memory-only in the builder and is deliberately excluded from saved browser drafts; re-enter after a reload. For safer deployment leave the password blank and configure SOON_SMTP_PASSWORD on the server. Supported environment overrides: SOON_SMTP_HOST, SOON_SMTP_PORT, SOON_SMTP_ENCRYPTION (starttls, smtps, none), SOON_SMTP_AUTH (true/false), SOON_SMTP_USERNAME, SOON_SMTP_PASSWORD and SOON_SMTP_FROM. STARTTLS usually uses 587; implicit TLS usually uses 465. Use your provider’s app password if required. TLS certificate/hostname verification is not disabled. Authenticated plaintext connections are rejected except to loopback. Disable authentication only for an explicitly trusted relay. A valid provider-authorized sender is required for SMTP. Your host must allow outbound SMTP and have OpenSSL plus an up-to-date CA trust store.

Site ZIPs containing form-config.php are sensitive: do not publish them, put them in a public repository, or upload PHP config to a static host that serves source. Prefer server environment variables for credentials. The bundled PHPMailer source/license/version are in lib/PHPMailer/; it is used only when SMTP is selected. If switching an existing mail()-only export manually to SMTP, export again so the library is included.

Recipient/sender and field settings live in form-config.php, not in public HTML or JavaScript. Keep PHP configured correctly so source files cannot be downloaded. Sender can be blank to use your host’s default; using a configured domain-owned address is recommended. Visitor email is Reply-To, never From.

Every valid new email is saved BEFORE notification is attempted. Mail failures are logged privately by PHP; the visitor still succeeds because the submission is retained. Duplicate emails are not added or notified again. Add host-level/IP rate limiting for public campaigns.

## Private records
The handler saves CSV-format data to data/subscribers.csv.php, protected by a first-line PHP guard and Apache .htaccess. For better isolation, set SOON_SUBSCRIBERS_DIR to a writable folder outside the document root. The PHP process needs write permission; never use 777. On Nginx, deny /data/ access too. Direct requests to the protected PHP records return 404 when PHP runs correctly.

Download records privately via SFTP/your host’s file manager, remove the first guard line, and save the remainder locally as subscribers.csv. Never publish this CSV. Columns include name, phone, company, message, consent, UTC time and extra_fields_json. Existing version-1 two-column data is migrated under a lock. Spreadsheet formula cells are escaped.

## Form fields and privacy
The exported form includes your selected fields, required-field rules, lengths and optional consent. Add the privacy/consent wording required for your use and jurisdiction. This is not a complete marketing or anti-abuse platform.

## Fonts
Selected fonts from the locally available DM Sans, Instrument Serif, Bebas Neue, Montserrat and Fredoka families are bundled with their SIL Open Font License. Any other chosen Google Fonts load through @import at the beginning of style.css and require internet access. The catalog is a local snapshot; new Google families added later require a catalog refresh.

## Time-based progress
Enter work already completed in the builder. That measured percentage and its fixed as-of time are exported. The remaining fraction fills over the time left until launch, reaching 100% at the deadline. Refresh never restarts it. Example: 50% measured at the start of a 10-day remaining period becomes 75% after 5 days. This is a time-based projection, not a task tracker; it also works with the numeric countdown hidden. Circular countdown unit mode uses days/total campaign days, hours/24, minutes/60 and seconds/60, resetting at unit rollovers. Campaign mode makes every ring decrease with the overall remaining fraction. Reduced-motion removes transitions, not time updates.

## Design and motion
The selected countdown/layout/effects match the builder. Left and right split backgrounds have independent media/overlay/effect settings; mobile stacks panels in the selected physical left-first/right-first order. Templates are editable layouts, not flattened screenshots. Flip cards use real per-digit split-flap animation. Diamond numerals remain upright. Circular borders are real SVG progress. Mosaic days and hours use the same transparent surface; no separate days photograph is exported. The concentric dial is real SVG with live HTML numbers. Odometer rolls each changing digit from the real deadline; Seven-segment uses native inline SVG; Crystal panels use CSS glass with a readable no-blur fallback. Circular is a true circle, distinct from Circular progress. The optional first-O heading dial represents the actual remaining seconds and sweeps clockwise, with no duplicate seconds tile; hiding seconds/countdown restores the ordinary O and a heading without O falls back to its normal seconds tile. The exported deadline is fixed: reload never resets it. Each countdown unit has an independent visibility switch, all on in preset defaults. Dotted and grain textures are optional; grid textures are not included. Decorative artwork and template photos are bundled. Animation, particles and video respect reduced-motion preferences. Custom JS runs only in exports. External MP4 URLs are not downloaded. Uploaded images/icons are real files in assets/. The default Dune photograph is AI-generated. Named CSS hooks include .heading, .subscribe, .countdown, .countdown-cell, .countdown-value, .subscribe-form, .form-input, .subscribe-button, .socials, .brand and .launch-progress. Starter sections are in custom.css when seeded by the builder.

## Local PHP test
From this folder run: php -S localhost:8080
Visit http://localhost:8080 and submit synthetic data. Notifications only work if that PHP environment can send mail. Remove test data before launch.
