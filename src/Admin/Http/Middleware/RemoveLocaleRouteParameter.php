<?php

declare(strict_types=1);

namespace Genie\Eav\Admin\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;

/** Keep the Polyglot URL locale out of controller action arguments. */
class RemoveLocaleRouteParameter
{
    public function handle(Request $request, Closure $next): mixed
    {
        $route = $request->route();
        if ($route instanceof Route) {
            $route->forgetParameter('__locale__');
        }

        return $next($request);
    }
}
