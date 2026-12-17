EV3 Cue Zero — standalone website
==================================

Upload everything in this ZIP to PHP-enabled hosting (keep the folder structure).
index.html is the page. assets/ holds images, video and fonts.

Signup: the form posts to subscribe.php, which emails the site owner.
Configure config/subscribe-config.php before testing.
Set transport to "php_mail" or "smtp" and enter the recipient/sender details.
For SMTP, add credentials only to the server-side config file, never to index.html.
For best protection, set EV3_SIGNUP_CONFIG to a config file outside the web root.
Otherwise, config/.htaccess blocks direct access on Apache; on Nginx, deny /config/.
Configure PHP mail/SMTP and test delivery.
A successful response means the mail transport accepted the message, not that it
reached the inbox. This standalone endpoint emails signups; it does not save a list.

Calendar and WhatsApp buttons work without a server.

Fonts are bundled under assets/fonts with their OFL licences.