<?php

namespace crudPackage\Http\Middleware;

use Closure;
use crudPackage\Support\FrontCache;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ClearFrontCache
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $request->isMethodSafe() && $this->succeeded($request, $response))
        {
            FrontCache::clear();
        }

        return $response;
    }

    protected function succeeded(Request $request, Response $response): bool
    {
        if ($response->getStatusCode() >= 400)
        {
            return false;
        }

        $flashed = $request->hasSession() ? $request->session()->get('_flash.new', []) : [];

        return array_intersect(['error', 'errors'], $flashed) === [];
    }
}
