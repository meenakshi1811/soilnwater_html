<?php

namespace App\Http\Controllers\Educator;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class EducatorPendingController extends Controller
{
    public function show(): View|RedirectResponse
    {
        $user = auth()->user();

        if (! $user?->isEducator()) {
            return redirect()->route('login');
        }

        // (no admin approval for the Education Hub's people: approved once their email and phone are verified)
        if ($user->hasVerifiedContact() && \App\Support\EducationOnboarding::activate($user)) {
            $user->load('educator');
        }

        if ($user->educator?->isApproved()) {
            return redirect()->route('educator.dashboard');
        }

        return view('backend.educator.pending', [
            'educator' => $user->educator,
        ]);
    }
}
