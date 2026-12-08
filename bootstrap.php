<?php

if (defined("CHICKGO_BOOTSTRAPPED")) {
    return;
}
define("CHICKGO_BOOTSTRAPPED", true);

function chickgo_is_vercel() {
    return (bool) (getenv("VERCEL") || getenv("VERCEL_ENV") || getenv("VERCEL_URL"));
}

function chickgo_data_dir() {
    if (!chickgo_is_vercel()) {
        $localDir = __DIR__ . "/data";
        if (!is_dir($localDir)) {
            @mkdir($localDir, 0775, true);
        }
        return $localDir;
    }

    $tmpDir = "/tmp/chickgo-data";
    if (!is_dir($tmpDir)) {
        @mkdir($tmpDir, 0775, true);
    }
    return $tmpDir;
}

function chickgo_data_path($filename) {
    $safeName = basename((string) $filename);
    $seedPath = __DIR__ . "/data/" . $safeName;

    if (!chickgo_is_vercel()) {
        chickgo_data_dir();
        return $seedPath;
    }

    $runtimePath = chickgo_data_dir() . "/" . $safeName;

    if (!file_exists($runtimePath) && file_exists($seedPath)) {
        if (!@copy($seedPath, $runtimePath)) {
            return $seedPath;
        }
    }

    if (!file_exists($runtimePath) && file_exists($seedPath)) {
        return $seedPath;
    }

    return $runtimePath;
}

class ChickGoCookieSessionHandler implements SessionHandlerInterface {
    private $cookieName = "chickgo_session";
    private $secret;

    public function __construct($secret) {
        $this->secret = (string) $secret;
    }

    private function base64UrlEncode($data) {
        return rtrim(strtr(base64_encode($data), "+/", "-_"), "=");
    }

    private function base64UrlDecode($data) {
        $pad = strlen($data) % 4;
        if ($pad > 0) {
            $data .= str_repeat("=", 4 - $pad);
        }
        return base64_decode(strtr($data, "-_", "+/"), true);
    }

    private function isHttps() {
        if (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off") {
            return true;
        }
        if (isset($_SERVER["HTTP_X_FORWARDED_PROTO"]) && $_SERVER["HTTP_X_FORWARDED_PROTO"] === "https") {
            return true;
        }
        return false;
    }

    private function sendCookie($value, $expires) {
        if (headers_sent()) {
            return;
        }
        if (PHP_VERSION_ID >= 70300) {
            setcookie($this->cookieName, $value, [
                "expires" => $expires,
                "path" => "/",
                "secure" => $this->isHttps(),
                "httponly" => true,
                "samesite" => "Lax"
            ]);
        } else {
            setcookie($this->cookieName, $value, $expires, "/", "", $this->isHttps(), true);
        }
    }

    #[\ReturnTypeWillChange]
    public function open($path, $name) {
        return true;
    }

    #[\ReturnTypeWillChange]
    public function close() {
        return true;
    }

    #[\ReturnTypeWillChange]
    public function read($id) {
        $raw = isset($_COOKIE[$this->cookieName]) ? $_COOKIE[$this->cookieName] : "";
        if (!is_string($raw) || strpos($raw, ".") === false) {
            return "";
        }

        $parts = explode(".", $raw, 2);
        $payloadB64 = $parts[0];
        $sig = $parts[1];
        $expected = hash_hmac("sha256", $payloadB64, $this->secret);

        if (!hash_equals($expected, $sig)) {
            return "";
        }

        $decoded = $this->base64UrlDecode($payloadB64);
        return $decoded === false ? "" : $decoded;
    }

    #[\ReturnTypeWillChange]
    public function write($id, $data) {
        if ($data === "") {
            $this->sendCookie("", time() - 42000);
            return true;
        }

        $payloadB64 = $this->base64UrlEncode($data);
        $sig = hash_hmac("sha256", $payloadB64, $this->secret);
        $this->sendCookie($payloadB64 . "." . $sig, time() + 86400);
        return true;
    }

    #[\ReturnTypeWillChange]
    public function destroy($id) {
        unset($_COOKIE[$this->cookieName]);
        $this->sendCookie("", time() - 42000);
        return true;
    }

    #[\ReturnTypeWillChange]
    public function gc($max_lifetime) {
        return 0;
    }
}

function chickgo_start_session() {
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    if (chickgo_is_vercel()) {
        if (ob_get_level() === 0) {
            ob_start();
        }
        $secret = getenv("CHICKGO_SESSION_SECRET")
            ?: hash("sha256", "chickgo-vercel-session-" . (getenv("VERCEL_PROJECT_ID") ?: __DIR__));
        session_set_save_handler(new ChickGoCookieSessionHandler($secret), true);
    }

    session_start();
}
