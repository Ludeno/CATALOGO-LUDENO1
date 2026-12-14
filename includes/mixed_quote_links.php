<?php
function mixed_quote_share_token(int $quoteId, string $storedToken): string
{
    $storedToken = trim($storedToken);
    if (preg_match('/^[A-Za-z0-9_-]{16}$/', $storedToken)) return $storedToken;

    $digest = hash_hmac('sha256', 'mixed-quote:' . $quoteId, $storedToken, true);
    return rtrim(strtr(base64_encode(substr($digest, 0, 12)), '+/', '-_'), '=');
}
