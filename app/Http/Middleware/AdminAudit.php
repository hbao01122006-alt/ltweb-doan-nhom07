<?php
namespace App\Http\Middleware;

use App\Models\NhatKyQuanTri;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/** Records successful admin form mutations; never records request bodies, secrets or IP addresses. */
class AdminAudit
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);
        if (!in_array($request->method(), ['POST','PATCH','PUT','DELETE'], true) ||
            $response->getStatusCode() >= 400 || !in_array('success', $request->session()->get('_flash.new', []), true) ||
            in_array('errors', $request->session()->get('_flash.new', []), true)) {
            return $response;
        }
        $target = $request->route()->parameters();
        $name = array_key_first($target);
        $value = $name === null ? null : $target[$name];
        try {
            NhatKyQuanTri::create([
                'user_id' => $request->user()->id,
                'hanh_dong' => $request->route()->getName(),
                'doi_tuong' => $name,
                'doi_tuong_id' => $value instanceof Model ? (string)$value->getKey() : null,
            ]);
        } catch (\Throwable $e) {
            // The mutation may already be committed; do not falsely tell the client it failed.
            Log::warning('Admin audit write failed', ['route' => $request->route()->getName()]);
        }
        return $response;
    }
}
