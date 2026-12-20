<?php
declare(strict_types=1);

use Listings\SecurityHeaders;

// INC-4, second layer: even if markup slips through, the browser must refuse inline script.
return [
    'every response carries a CSP that blocks inline script' => function (): void {
        check(class_exists(SecurityHeaders::class), 'SecurityHeaders class is missing');
        $csp = SecurityHeaders::all()['Content-Security-Policy'] ?? '';
        check(str_contains($csp, "script-src 'self'"), "CSP must limit scripts to 'self', got: $csp");
        check(!str_contains($csp, 'unsafe-inline'), 'CSP must not allow unsafe-inline');
        check(str_contains($csp, "object-src 'none'"), "CSP must block plugins");
    },
    'responses are not sniffed or framed' => function (): void {
        check(class_exists(SecurityHeaders::class), 'SecurityHeaders class is missing');
        $h = SecurityHeaders::all();
        check(($h['X-Content-Type-Options'] ?? '') === 'nosniff', 'nosniff missing');
        check(str_contains($h['Content-Security-Policy'] ?? '', "frame-ancestors 'none'"), 'framing allowed');
    },
];
