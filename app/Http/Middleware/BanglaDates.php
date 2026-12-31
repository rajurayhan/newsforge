<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\Bangla;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Dates and times on the Bangla edition's pages, in Bangla digits (the machine-readable datetime stays as it is). */
final class BanglaDates
{
    public function handle(Request $request, Closure $next): mixed
    {
        $response = $next($request);

        if (! $response instanceof Response || $request->is('admin', 'admin/*') || app()->getLocale() !== 'bn') {
            return $response;
        }

        $html = $response->getContent();

        if (is_string($html) && str_contains((string) $response->headers->get('Content-Type', 'text/html'), 'text/html') && str_contains($html, '<time')) {
            // setContent would drop the view tests and debug tools read, so it is put back.
            $original = $response->original;
            $response->setContent(preg_replace_callback('~(<time\b[^>]*>)([^<]*)(</time>)~u', static fn (array $m): string => $m[1].Bangla::date($m[2]).$m[3], $html) ?? $html);
            $response->original = $original;
        }

        return $response;
    }
}
