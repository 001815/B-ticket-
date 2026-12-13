<?php
/*
================================================================
 Minimal Africa's Talking SMS client.
 Talks directly to their REST API over cURL — no SDK needed.
 Docs: https://developers.africastalking.com/docs/sms/overview
================================================================
*/

class Sms {

    private $username;
    private $apiKey;
    private $senderId;
    private $lastError = "";

    public function __construct() {
        $this->username = SMS_USERNAME;
        $this->apiKey = SMS_API_KEY;
        $this->senderId = SMS_SENDER_ID;
    }

    public function getLastError(): string {
        return $this->lastError;
    }

    /**
     * Send an SMS. Returns true on success, false on failure.
     * $phone should be in international format, e.g. 2376XXXXXXXX.
     * If it looks like a local Cameroon number (starts with 6 or 2,
     * 9 digits), the 237 country code is added automatically.
     */
    public function send(string $phone, string $message): bool {

        $phone = $this->normalizePhone($phone);

        if (!SMS_API_KEY || SMS_API_KEY === "your-api-key-here") {
            $this->lastError = "SMS gateway is not configured yet (sms-config.php still has placeholder credentials).";
            return false;
        }

        $endpoint = $this->username === "sandbox"
            ? "https://api.sandbox.africastalking.com/version1/messaging"
            : "https://api.africastalking.com/version1/messaging";

        $postFields = [
            "username" => $this->username,
            "to" => $phone,
            "message" => $message,
        ];

        if (!empty($this->senderId)) {
            $postFields["from"] = $this->senderId;
        }

        $ch = curl_init($endpoint);

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($postFields),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_HTTPHEADER => [
                "apiKey: " . $this->apiKey,
                "Content-Type: application/x-www-form-urlencoded",
                "Accept: application/json",
            ],
        ]);

        $response = curl_exec($ch);
        $curlError = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($curlError) {
            $this->lastError = "Connection error: $curlError";
            return false;
        }

        $data = json_decode($response, true);
        $recipients = $data["SMSMessageData"]["Recipients"] ?? [];

        if ($httpCode === 200 && !empty($recipients) && $recipients[0]["status"] === "Success") {
            return true;
        }

        $this->lastError = "SMS gateway error (HTTP $httpCode): " . ($response ?: "no response");
        return false;
    }

    private function normalizePhone(string $phone): string {
        $phone = preg_replace("/[^0-9]/", "", $phone);

        // Already has the 237 country code
        if (substr($phone, 0, 3) === "237" && strlen($phone) === 12) {
            return "+" . $phone;
        }

        // Local 9-digit Cameroon number — prepend the country code
        if (strlen($phone) === 9) {
            return "+237" . $phone;
        }

        // Anything else: assume it's already in a usable international format
        return "+" . ltrim($phone, "+");
    }
}
