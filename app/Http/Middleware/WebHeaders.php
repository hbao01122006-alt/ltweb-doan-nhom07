<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class WebHeaders
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->routeIs('support.notifications', 'admin.support.notifications')) {
            $request->headers->set('X-Requested-With', 'XMLHttpRequest');
        }
        $nonce = base64_encode(random_bytes(18));
        $request->attributes->set('csp_nonce', $nonce);
        $response = $next($request);

        // Cho phép tải ô bản đồ từ máy chủ cấu hình ở homestay.ban_do.tile_url (mặc định tile.openstreetmap.org)
        $tile = parse_url((string) config('homestay.ban_do.tile_url'));
        $tileOrigin = isset($tile['scheme'], $tile['host'])
            ? $tile['scheme'] . '://' . $tile['host'] . (isset($tile['port']) ? ':' . $tile['port'] : '')
            : '';

        $policy = [
            "default-src 'self'",
            "script-src 'self' 'nonce-{$nonce}'",
            "style-src 'self' 'unsafe-inline'",
            trim("img-src 'self' data: blob: https://img.vietqr.io/image/ {$tileOrigin}"),
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self' https://sandbox.vnpayment.vn https://sandbox.vnpaytest.vn",
            "frame-ancestors 'none'",
        ];
        $response->headers->set('Content-Security-Policy', implode('; ', $policy));
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'no-referrer');

        return $response;
    }
}
