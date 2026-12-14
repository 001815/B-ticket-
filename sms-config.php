<?php
/*
================================================================
 SMS GATEWAY CONFIGURATION (Africa's Talking)
 ------------------------------------------------------------
 Africa's Talking is a widely-used SMS gateway across Cameroon
 and the rest of Africa — this is what api/Sms.php is built for.

 HOW TO SET IT UP:
   1. Create an account at https://africastalking.com
   2. Start on the free Sandbox app first to test everything
      end-to-end without spending money — sandbox messages only
      deliver to phone numbers you've registered as test numbers
      in the dashboard, but the code/API calls work identically
      to production.
   3. In the dashboard, go to Settings > API Key to get your
      username and API key. For the Sandbox, the username is
      always "sandbox".
   4. Once you're ready to send real SMS to real numbers, create
      a "Live" app in the dashboard, generate a Live API key, and
      switch SMS_USERNAME below to your actual app username.

 COST NOTE: Africa's Talking SMS is pay-as-you-go — you'll need
 to load some credit onto your Live app before real messages send.
 Sandbox is free for testing.
================================================================
*/

/*
 * Real values now live in sms-config.local.php (git-ignored, never committed).
 * Copy sms-config.local.example.php to sms-config.local.php and fill it in.
 */
$__file = __DIR__ . "/sms-config.local.php";
$__cfg  = is_file($__file) ? (require $__file) : [];
if (!defined("SMS_USERNAME")) define("SMS_USERNAME", $__cfg["SMS_USERNAME"] ?? "");
if (!defined("SMS_API_KEY")) define("SMS_API_KEY", $__cfg["SMS_API_KEY"] ?? "");
if (!defined("SMS_SENDER_ID")) define("SMS_SENDER_ID", $__cfg["SMS_SENDER_ID"] ?? "");
if (!defined("SMS_DEBUG_MODE")) define("SMS_DEBUG_MODE", $__cfg["SMS_DEBUG_MODE"] ?? false);
unset($__file, $__cfg);
