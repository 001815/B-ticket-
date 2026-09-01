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

define("SMTP_HOST", "smtp.gmail.com");
define("SMTP_PORT", 587);
define("SMTP_SECURE", "tls");      // "tls" for port 587, "ssl" for port 465
define("SMTP_USER", "your-email@gmail.com");
define("SMTP_PASS", "your-16-char-app-password");

define("SMTP_FROM_EMAIL", "your-email@gmail.com");
define("SMTP_FROM_NAME", "B-Ticket");
