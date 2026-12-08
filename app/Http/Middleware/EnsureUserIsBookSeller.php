<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** An approved book seller (the portal pages); pending ones are sent to sign in again with a note */
class EnsureUserIsBookSeller
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || $user->role !== 'book_seller') {
            abort(403, 'Book seller access only.');
        }

        $shop = $user->institute;
        if (! $shop) {
            abort(403, 'Shop profile not found.');
        }

        if (! $shop->isApproved()) {
            auth()->logout();

            return redirect()->route('login')->withErrors([
                'email' => 'Your book seller account is pending admin approval. You will be notified once approved.',
            ]);
        }

        return $next($request);
    }
}
