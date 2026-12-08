<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** A book seller account with its shop profile (approved or not) */
class EnsureBookSellerAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || $user->role !== 'book_seller') {
            abort(403, 'Book seller access only.');
        }

        if (! $user->institute) {
            abort(403, 'Shop profile not found.');
        }

        return $next($request);
    }
}
