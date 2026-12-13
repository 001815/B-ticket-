<?php
/*
 * Shared session bootstrap. Every page and API endpoint includes this
 * instead of calling session_start() directly, so the cookie flags and
 * the same-origin check are applied consistently.
 */
if (session_status() === PHP_SESSION_NONE) {
    $https = (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off")
          || (($_SERVER["HTTP_X_FORWARDED_PROTO"] ?? "") === "https");
    session_set_cookie_params([
        "lifetime" => 0,
        "path"     => "/",
        "secure"   => $https,
        "httponly" => true,
        "samesite" => "Lax",
    ]);
    session_start();
}

/**
 * CSRF defence for state-changing requests: when the browser tells us where
 * a POST came from (Origin / Referer), it must be this same site.
 * Combined with the SameSite=Lax cookie this blocks cross-site form posts.
 * Returns true when the request is acceptable.
 */
function is_same_origin_request(): bool {
    if (in_array($_SERVER["REQUEST_METHOD"] ?? "GET", ["GET", "HEAD", "OPTIONS"], true)) {
        return true;
    }
    $host = strtolower($_SERVER["HTTP_HOST"] ?? "");
    foreach (["HTTP_ORIGIN", "HTTP_REFERER"] as $h) {
        if (!empty($_SERVER[$h])) {
            $src = strtolower((string) parse_url($_SERVER[$h], PHP_URL_HOST));
            $port = parse_url($_SERVER[$h], PHP_URL_PORT);
            if ($port) $src .= ":" . $port;
            return $src === $host;
        }
    }
    return true; // no header sent (old client / privacy setting): SameSite cookie still protects
}
