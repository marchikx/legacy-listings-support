<?php
declare(strict_types=1);

namespace Listings;

/** INC-4: second layer. Inline script and handlers are refused by the browser even if markup slips into the page. */
final class SecurityHeaders
{
    public static function all(bool $api = false): array
    {
        $csp = $api
            ? "default-src 'none'; frame-ancestors 'none'"
            : "default-src 'self'; script-src 'self'; object-src 'none'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'";
        return [
            'Content-Security-Policy' => $csp,
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'same-origin',
        ];
    }

    public static function send(bool $api = false): void
    {
        foreach (self::all($api) as $name => $value) {
            header("$name: $value");
        }
    }
}
