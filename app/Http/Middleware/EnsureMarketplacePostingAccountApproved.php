<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureMarketplacePostingAccountApproved
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user?->isVendor()) {
            if ($user->vendor?->isApproved()) {
                return $next($request);
            }

            $message = 'Your vendor account must be approved by admin before you can post ads or offers.';

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['message' => $message], 403);
            }

            return redirect()->route('vendor.pending')->with('status', $message);
        }

        if ($user?->isConsultant()) {
            if ($user->consultant?->isApproved()) {
                return $next($request);
            }

            $message = 'Your consultant account must be approved by admin before you can post ads or offers.';

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['message' => $message], 403);
            }

            return redirect()->route('consultant.pending')->with('status', $message);
        }

        if ($user?->isServiceProvider()) {
            if ($user->serviceProvider?->isApproved()) {
                return $next($request);
            }

            $message = 'Your service account must be approved by admin before you can post ads or offers.';

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['message' => $message], 403);
            }

            return redirect()->route('service_provider.pending')->with('status', $message);
        }

        if ($user?->isEducator()) {
            if ($user->educator?->isApproved()) {
                return $next($request);
            }

            $message = 'Your teacher profile must be approved by admin before you can post ads or offers.';

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['message' => $message], 403);
            }

            return redirect()->route('educator.pending')->with('status', $message);
        }

        // Schools, colleges, institutes and book sellers
        if ($user?->isSchoolOrInstitute()) {
            if ($user->institute?->isApproved()) {
                return $next($request);
            }

            $message = 'Your '.strtolower(\App\Support\SchoolInstituteHelper::label($user->role)).' profile must be approved by admin before you can post ads or offers.';

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['message' => $message], 403);
            }

            return redirect()->to($user->portalRoute('pending'))->with('status', $message);
        }

        if ($user?->isParent() && ! $user->hasParentProfileEnabled()) {
            $message = 'Your parent profile must be approved before you can post ads or offers.';

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['message' => $message], 403);
            }

            return redirect()->route('parent.pending')->with('status', $message);
        }

        return $next($request);
    }
}
