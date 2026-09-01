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

define("SMS_USERNAME", "sandbox");          // "sandbox" for testing, your app name once live
define("SMS_API_KEY", "atsk_26735dcf10db01afb1ea8fa5d5135cc835368f1c12e89b9b8534b47645f53ed0232851c7");
define("SMS_SENDER_ID", "");                // optional short code / sender name approved on your account, leave blank if you don't have one

// While true, if the SMS provider isn't configured yet (or a send fails),
// the verification code is still returned in the API response so you can
// test the reset flow without a working SMS setup. Set this to false once
// SMS is confirmed working — never leave it true in production, since it
// defeats the purpose of the SMS step entirely.
define("SMS_DEBUG_MODE", true);
