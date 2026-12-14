<?php
/*
================================================================
 Minimal SMTP mail client.
 No external libraries needed — talks raw SMTP over a socket.
 Good enough for transactional emails (booking confirmations,
 receipts). For very high volume you'd eventually want a real
 provider's API (SendGrid, Mailgun, etc.) instead.
================================================================
*/

class Mailer {

    private $host;
    private $port;
    private $secure;
    private $username;
    private $password;
    private $fromEmail;
    private $fromName;
    private $lastError = "";

    public function __construct() {
        $this->host = SMTP_HOST;
        $this->port = SMTP_PORT;
        $this->secure = SMTP_SECURE;
        $this->username = SMTP_USER;
        $this->password = SMTP_PASS;
        $this->fromEmail = SMTP_FROM_EMAIL;
        $this->fromName = SMTP_FROM_NAME;
    }

    public function getLastError(): string {
        return $this->lastError;
    }

    /**
     * Send an HTML email. Returns true on success, false on failure
     * (failure is logged, never thrown — a broken email setup should
     * never break the booking flow that triggered it).
     */
    public function send(string $toEmail, string $toName, string $subject, string $htmlBody): bool {

        try {

            // Header-injection guard: no line breaks in anything that goes into a header.
            $toEmail = preg_replace('/[\r\n<>]+/', "", $toEmail);
            $toName  = preg_replace('/[\r\n<>]+/', "", $toName);
            $subject = preg_replace('/[\r\n]+/', " ", $subject);
            if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
                throw new Exception("Invalid recipient address.");
            }

            $transport = $this->secure === "ssl" ? "ssl://" : "tcp://";
            $socket = @stream_socket_client(
                $transport . $this->host . ":" . $this->port,
                $errno, $errstr, 6
            );

            if (!$socket) {
                throw new Exception("Could not connect to SMTP server: $errstr");
            }
            // Never let a slow mail server hang the request for long.
            stream_set_timeout($socket, 8);

            $this->expect($socket, "220");

            $this->command($socket, "EHLO " . $this->host, "250");

            if ($this->secure === "tls") {
                $this->command($socket, "STARTTLS", "220");

                if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new Exception("TLS negotiation failed.");
                }

                $this->command($socket, "EHLO " . $this->host, "250");
            }

            $this->command($socket, "AUTH LOGIN", "334");
            $this->command($socket, base64_encode($this->username), "334");
            $this->command($socket, base64_encode($this->password), "235");

            $this->command($socket, "MAIL FROM:<{$this->fromEmail}>", "250");
            $this->command($socket, "RCPT TO:<{$toEmail}>", "250");
            $this->command($socket, "DATA", "354");

            $boundary = uniqid("bticket_");

            $headers = [];
            $headers[] = "From: {$this->fromName} <{$this->fromEmail}>";
            $headers[] = "To: {$toName} <{$toEmail}>";
            $headers[] = "Subject: " . $this->encodeSubject($subject);
            $headers[] = "MIME-Version: 1.0";
            $headers[] = "Content-Type: text/html; charset=UTF-8";
            $headers[] = "Content-Transfer-Encoding: base64";
            $headers[] = "Date: " . date("r");

            $message = implode("\r\n", $headers) . "\r\n\r\n"
                     . chunk_split(base64_encode($htmlBody), 76, "\r\n");

            // Dot-stuff any line that starts with a lone "." per SMTP spec
            $message = preg_replace("/\n\./", "\n..", $message);

            fwrite($socket, $message . "\r\n.\r\n");
            $this->expect($socket, "250");

            $this->command($socket, "QUIT", "221");

            fclose($socket);

            return true;

        } catch (Exception $e) {
            $this->lastError = $e->getMessage();
            error_log("[Mailer] " . $e->getMessage());
            return false;
        }
    }

    private function command($socket, string $cmd, string $expectedCode) {
        fwrite($socket, $cmd . "\r\n");
        $this->expect($socket, $expectedCode, $cmd);
    }

    private function expect($socket, string $expectedCode, string $context = "") {
        $response = "";
        while ($line = fgets($socket, 515)) {
            $response .= $line;
            // Multi-line SMTP responses use "code-" until the final "code ".
            if (isset($line[3]) && $line[3] === " ") {
                break;
            }
        }

        if (strpos($response, $expectedCode) !== 0) {
            throw new Exception("SMTP error" . ($context ? " after [$context]" : "") . ": " . trim($response));
        }
    }

    private function encodeSubject(string $subject): string {
        return "=?UTF-8?B?" . base64_encode($subject) . "?=";
    }
}
