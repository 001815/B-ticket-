<?php
/*
================================================================
 EMAIL / SMTP CONFIGURATION
 ------------------------------------------------------------
 Fill these in with real SMTP credentials before emails will
 actually send. Until then, sending will fail silently (booking
 still completes normally — see api/Mailer.php for why).

 EASIEST OPTION: Gmail
   1. Use a Gmail account (create a dedicated one for this app,
      e.g. noreply.bticket@gmail.com — don't use a personal inbox).
   2. Turn on 2-Step Verification on that account.
   3. Go to https://myaccount.google.com/apppasswords and create
      an "App Password" for Mail. Use THAT (16-character code) as
      SMTP_PASS below, not the normal Gmail password.
   4. SMTP_HOST = smtp.gmail.com, SMTP_PORT = 587, SMTP_SECURE = "tls"

 Any other provider works too (Zoho, Outlook, your own hosting's
 SMTP, a transactional service like Mailtrap for testing) — just
 fill in that provider's SMTP host/port/credentials instead.
================================================================
*/

/*
 * Real values now live in mail-config.local.php (git-ignored, never committed).
 * Copy mail-config.local.example.php to mail-config.local.php and fill it in.
 */
$__file = __DIR__ . "/mail-config.local.php";
$__cfg  = is_file($__file) ? (require $__file) : [];
if (!defined("SMTP_HOST")) define("SMTP_HOST", $__cfg["SMTP_HOST"] ?? "");
if (!defined("SMTP_PORT")) define("SMTP_PORT", $__cfg["SMTP_PORT"] ?? 587);
if (!defined("SMTP_SECURE")) define("SMTP_SECURE", $__cfg["SMTP_SECURE"] ?? "");
if (!defined("SMTP_USER")) define("SMTP_USER", $__cfg["SMTP_USER"] ?? "");
if (!defined("SMTP_PASS")) define("SMTP_PASS", $__cfg["SMTP_PASS"] ?? "");
if (!defined("SMTP_FROM_EMAIL")) define("SMTP_FROM_EMAIL", $__cfg["SMTP_FROM_EMAIL"] ?? "");
if (!defined("SMTP_FROM_NAME")) define("SMTP_FROM_NAME", $__cfg["SMTP_FROM_NAME"] ?? "");
unset($__file, $__cfg);
