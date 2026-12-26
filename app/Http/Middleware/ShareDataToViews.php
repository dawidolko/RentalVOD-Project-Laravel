<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ShareDataToViews
{
    public function handle(Request $request, Closure $next)
    {
        /* Every address of the site takes plain values; a list in the address (?query[]=x) is dropped. */
        $request->query->replace(array_filter($request->query->all(), 'is_string'));

        return $next($request);
    }
}
