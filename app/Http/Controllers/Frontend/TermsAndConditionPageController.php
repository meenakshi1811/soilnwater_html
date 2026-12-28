<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\TermsAndCondition;
use Illuminate\View\View;

class TermsAndConditionPageController extends Controller
{
    /** Each policy's page title and description for search engines, by module key */
    private const META = [
        'main' => ['Terms of Service', 'The terms for using the SoilnWater website, services and apps.'],
        'vendors' => ['Vendor Terms & Conditions', 'The terms for vendors who list their business and products on SoilnWater.'],
        'consultants' => ['Consultant Terms & Conditions', 'The terms for consultants who register and offer their services on SoilnWater.'],
        'services' => ['Service Provider Terms & Conditions', 'The terms for service providers who register and list their services on SoilnWater.'],
        'ads' => ['Advertising Terms & Conditions', 'The terms for placing advertisements and classified listings on SoilnWater.'],
        'offer' => ['Offers & Promotions Terms & Conditions', 'The terms for publishing offers and promotional campaigns on SoilnWater.'],
        'edu_exchange' => ['Edu Exchange Terms & Conditions', 'The terms for selling, exchanging and donating educational items on Edu Exchange.'],
        'privacy_policy' => ['Privacy Policy', 'How SoilnWater collects, uses and protects your personal information.'],
        'cookie_policy' => ['Cookie Policy', 'How SoilnWater uses cookies and how you can control them.'],
    ];

    public function show(string $moduleKey): View
    {
        $terms = TermsAndCondition::query()->where('module_key', $moduleKey)->firstOrFail();

        return view('frontend.terms-and-condition', [
            'pageTitle' => $terms->module_name.' Terms & Conditions',
            ...$this->meta($moduleKey, $terms->module_name.' Terms & Conditions'),
            'termsContent' => $terms?->content,
        ]);
    }

    public function privacyPolicy(): View
    {
        $policy = TermsAndCondition::query()->where('module_key', 'privacy_policy')->firstOrFail();

        return view('frontend.terms-and-condition', [
            'pageTitle' => $policy->module_name,
            ...$this->meta('privacy_policy', $policy->module_name),
            'termsContent' => $policy?->content,
        ]);
    }

    public function cookiePolicy(): View
    {
        $policy = TermsAndCondition::query()->where('module_key', 'cookie_policy')->firstOrFail();

        return view('frontend.terms-and-condition', [
            'pageTitle' => $policy->module_name,
            ...$this->meta('cookie_policy', $policy->module_name),
            'termsContent' => $policy?->content,
        ]);
    }

    /** @return array{metaTitle: string, metaDescription: string} */
    private function meta(string $moduleKey, string $fallbackTitle): array
    {
        [$title, $description] = self::META[$moduleKey] ?? [$fallbackTitle, $fallbackTitle.' of SoilnWater.'];

        return ['metaTitle' => $title.' | SoilnWater', 'metaDescription' => $description];
    }
}
