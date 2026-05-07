<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Jwt {
    private $secret_key = 'your_secret_key'; // Ganti dengan key yang lebih aman
    private $algorithm = 'HS256';

    public function generate($payload) {
        $header = json_encode(['typ' => 'JWT', 'alg' => $this->algorithm]);
        $header_encoded = $this->base64_url_encode($header);

        $payload_encoded = $this->base64_url_encode(json_encode($payload));

        $signature = hash_hmac('sha256', $header_encoded . '.' . $payload_encoded, $this->secret_key, true);
        $signature_encoded = $this->base64_url_encode($signature);

        return $header_encoded . '.' . $payload_encoded . '.' . $signature_encoded;
    }

    public function create($payload) {
        return $this->generate($payload);
    }

    public function validate($token) {
        $parts = explode('.', $token);
        if (count($parts) !== 3) return false;

        list($header_encoded, $payload_encoded, $signature_encoded) = $parts;

        $signature = hash_hmac('sha256', $header_encoded . '.' . $payload_encoded, $this->secret_key, true);
        $signature_computed = $this->base64_url_encode($signature);

        if ($signature_computed !== $signature_encoded) {
            return false;
        }

        $payload = json_decode($this->base64_url_decode($payload_encoded));
        
        if (isset($payload->exp) && $payload->exp < time()) {
            return false;
        }

        return $payload;
    }

    public function verify($token) {
        return $this->validate($token);
    }

    public function get_token_from_request() {
        $auth_header = null;
        if (isset($_SERVER['HTTP_AUTHORIZATION'])) {
            $auth_header = $_SERVER['HTTP_AUTHORIZATION'];
        } else if (isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
            $auth_header = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
        }

        if ($auth_header) {
            if (preg_match('/Bearer\s(\S+)/', $auth_header, $matches)) {
                return $matches[1];
            }
        }
        return false;
    }

    private function base64_url_encode($data) {
        return str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($data));
    }

    private function base64_url_decode($data) {
        $remainder = strlen($data) % 4;
        if ($remainder) {
            $data .= str_repeat('=', 4 - $remainder);
        }
        return base64_decode(str_replace(['-', '_'], ['+', '/'], $data));
    }
}
