<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class CountUniqueVisitor
{
    public function handle(Request $request, Closure $next): Response
    {
        $ip = $request->ip();
        $agent = $request->userAgent();

        if (!$request->isMethod('GET') || !$ip || !$agent || $request->expectsJson()
            || $request->user()?->is_organizer
            || preg_match('/bot|crawler|spider|slurp|facebookexternalhit|curl|wget|headlesschrome/i', $agent)
            || str_contains(strtolower($request->header('Sec-Purpose', '').' '.$request->header('Purpose', '')), 'prefetch')) {
            return $next($request);
        }

        $now = now();
        $recent = DB::table('visitors')->where('ip', $ip)
            ->whereBetween('visited_at', [$now->copy()->subHours(24), $now])
            ->latest('visited_at')->latest('id')->value('id');

        if ($recent === null) {
            DB::table('visitors')->insert(['ip' => $ip, 'visited_at' => $now]);
        } else {
            DB::table('visitors')->where('id', $recent)->where('visited_at', '<', $now)
                ->update(['visited_at' => $now]);
        }

        return $next($request);
    }
}
