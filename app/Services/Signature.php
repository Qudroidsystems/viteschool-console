<?php

namespace App\Services;

/** The signature on every call between the console and a portal. Each portal has the same class (App\Services\Console\ConsoleSignature). */
class Signature
{
    public static function make(string $key, string $method, string $path, string $time, string $nonce, string $body): string
    {
        $parts = [strtoupper($method), trim($path, '/'), $time, $nonce, hash('sha256', $body)];

        return hash_hmac('sha256', implode("\n", $parts), $key);
    }
}
