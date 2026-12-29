<?php

namespace Outl1ne\PageManager\Http\Middleware;

use Laravel\Nova\Nova;
use Outl1ne\PageManager\PageManager;

class AuthorizeMiddleware
{
    /**
     * Handle the incoming request.
     *
     * @param \Illuminate\Http\Request $request
     * @param \Closure $next
     * @return \Illuminate\Http\Response
     */
    public function handle($request, $next)
    {
        $tool = collect(Nova::registeredTools())->first(fn ($tool) => $tool instanceof PageManager);

        return optional($tool)->authorize($request) ? $next($request) : abort(403);
    }
}
