<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;

/**
 * Laravel counts every "throttle:5,1" route of one visitor together, so three
 * messages on one form would block a different form. Here each route has its own
 * count, which is what the numbers in the route files mean.
 */
final class ThrottleEachRoute extends ThrottleRequests
{
    /**
     * @param  Request  $request
     */
    protected function resolveRequestSignature($request): string
    {
        return sha1(parent::resolveRequestSignature($request).'|'.$request->method().'|'.$request->route()?->uri());
    }
}
