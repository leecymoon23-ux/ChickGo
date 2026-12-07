<?php

if (defined("CHICKGO_BOOTSTRAPPED")) {
    return;
}
define("CHICKGO_BOOTSTRAPPED", true);

function chickgo_is_vercel(): bool {
    return (bool) (getenv("VERCEL") || getenv("VERCEL_ENV") || getenv("VERCEL_URL"));
}

function chickgo_data_dir(): string {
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

function chickgo_data_path(string $filename): string {
    $safeName = basename($filename);
    $seedPath = __DIR__ . "/data/" . $safeName;

    if (!chickgo_is_vercel()) {
        chickgo_data_dir();
        return $seedPath;
    }

    $runtimePath = chickgo_data_dir() . "/" . $safeName;

    if (!file_exists($runtimePath) && file_exists($seedPath)) {
        @copy($seedPath, $runtimePath);
    }

    return $runtimePath;
}

class ChickGoCookieSessionHandler implements SessionHandlerInterface {
    private string $cookieName = "chickgo_session";
    private string $secret;

    public function __construct(string $secret) {
        $this->secret = $secret;
    }

    private function base64UrlEncode(string $data): string {
        return rtrim(strtr(base64_encode($data), "+/", "-_"), "=");
    }

    private function base64UrlDecode(string $data): string|false {
        $pad = strlen($data) % 4;
        if ($pad > 0) {
            $data .= str_repeat("=", 4 - $pad);
        }
        return base64_decode(strtr($data, "-_", "+/"), true);
    }

    private function isHttps(): bool {
        if (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off") {
            return true;
        }
        if (isset($_SERVER["HTTP_X_FORWARDED_PROTO"]) && $_SERVER["HTTP_X_FORWARDED_PROTO"] === "https") {
            return true;
        }
        return false;
    }

    private function sendCookie(string $value, int $expires): void {
        if (headers_sent()) {
            return;
        }
        setcookie($this->cookieName, $value, [
            "expires" => $expires,
            "path" => "/",
            "secure" => $this->isHttps(),
            "httponly" => true,
            "samesite" => "Lax"
        ]);
    }

    public function open(string $path, string $name): bool {
        return true;
    }

    public function close(): bool {
        return true;
    }

    public function read(string $id): string|false {
        $raw = $_COOKIE[$this->cookieName] ?? "";
        if (!is_string($raw) || strpos($raw, ".") === false) {
            return "";
        }

        [$payloadB64, $sig] = explode(".", $raw, 2);
        $expected = hash_hmac("sha256", $payloadB64, $this->secret);

        if (!hash_equals($expected, $sig)) {
            return "";
        }

        $decoded = $this->base64UrlDecode($payloadB64);
        return $decoded === false ? "" : $decoded;
    }

    public function write(string $id, string $data): bool {
        if ($data === "") {
            $this->sendCookie("", time() - 42000);
            return true;
        }

        $payloadB64 = $this->base64UrlEncode($data);
        $sig = hash_hmac("sha256", $payloadB64, $this->secret);
        $this->sendCookie($payloadB64 . "." . $sig, time() + 86400);
        return true;
    }

    public function destroy(string $id): bool {
        unset($_COOKIE[$this->cookieName]);
        $this->sendCookie("", time() - 42000);
        return true;
    }

    public function gc(int $max_lifetime): int|false {
        return 0;
    }
}

function chickgo_start_session(): void {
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
