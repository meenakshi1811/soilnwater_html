<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\EduDonation;
use App\Models\EduDonationEnquiry;
use App\Rules\SafeUploadedImage;
use App\Services\PortalNotificationService;
use App\Support\InstituteFileUploader;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Members' donations and requests in Edu Exchange: the /edu-exchange/donate form (signed in), every
 * member listing's public page once an admin approves it (Post a Listing's too), its "I'm interested"
 * / "I can help" message, and the Wanted Items page (the requests).
 */
class EduDonationController extends Controller
{
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        // The phone as 10 digits (without +91, spaces or dashes)
        if ($request->filled('phone')) {
            $digits = preg_replace('/\D+/', '', (string) $request->input('phone'));
            if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
                $digits = substr($digits, 2);
            } elseif (strlen($digits) === 11 && str_starts_with($digits, '0')) {
                $digits = substr($digits, 1);
            }
            $request->merge(['phone' => $digits]);
        }

        $validated = $request->validate([
            'mode' => ['required', Rule::in(['donate', 'request'])],
            'item_type' => ['required', Rule::in(array_keys(EduDonation::TYPES))],
            'title' => ['required', 'string', 'min:3', 'max:255'],
            'description' => ['required', 'string', 'min:10', 'max:800'],
            'item_condition' => ['required', Rule::in(EduDonation::DONATE_FORM_CONDITIONS)],
            'quantity' => ['required', 'integer', 'min:1', 'max:999'],
            // (a request: no "Open Donation")
            'donation_for' => ['required', Rule::in($request->input('mode') === 'request' ? ['individual', 'school', 'ngo', 'other'] : array_keys(EduDonation::DONATION_FOR))],
            // The Request form's own fields
            'class_label' => ['nullable', 'string', 'max:120'],
            'board' => ['nullable', 'string', 'max:120'],
            'edition' => ['nullable', 'string', 'max:120'],
            'request_reason' => [$request->input('mode') === 'request' ? 'required' : 'nullable', 'string', 'min:10', 'max:1000'],
            'needed_by' => ['nullable', 'date', 'after_or_equal:today'],
            'requester_name' => [$request->input('mode') === 'request' && in_array($request->input('donation_for'), ['school', 'ngo'], true) ? 'required' : 'nullable', 'string', 'max:160'],
            'verification_documents' => ['nullable', 'array', 'max:'.EduDonation::MAX_DOCUMENTS],
            'verification_documents.*' => ['file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            // "Other": who it is for, in the member's words
            'donation_for_other' => ['nullable', 'required_if:donation_for,other', 'string', 'max:120'],
            'handover' => ['required', Rule::in(array_keys(EduDonation::HANDOVER))],
            // Courier / Shipping: who pays the courier, and how much when the one receiving it pays
            'delivery_paid_by' => [$request->input('handover') === 'courier' ? 'required' : 'nullable', Rule::in(array_keys(EduDonation::DELIVERY_PAID_BY))],
            'delivery_charge' => [$request->input('handover') === 'courier' && $request->input('delivery_paid_by') === 'buyer' ? 'required' : 'nullable', 'numeric', 'min:1', 'max:99999'],
            'state' => ['required', 'string', 'max:120'],
            'city' => ['required', 'string', 'max:120'],
            'pincode' => ['nullable', 'string', 'regex:/^[0-9]{6}$/'],
            'contact_preference' => ['required', Rule::in(array_keys(EduDonation::CONTACT))],
            // "Show Phone Number": the number to show and to arrange pickup / delivery on
            'phone' => [Rule::requiredIf($request->input('contact_preference') === 'phone'), 'nullable', 'regex:/^[6-9][0-9]{9}$/'],
            'confirm' => ['accepted'],
            // SoilnWater only connects members (every listing has Platform Chat)
            'platform_terms' => ['accepted'],
            'photos' => ['nullable', 'array', 'max:'.EduDonation::MAX_PHOTOS],
            'photos.*' => ['nullable', 'image', new SafeUploadedImage(5120, ['jpg', 'jpeg', 'png', 'webp'])],
            // Donating to a campaign (from its page): it must still be open
            'campaign_id' => ['nullable', 'integer', function (string $attribute, mixed $value, \Closure $fail) use ($request) {
                if ($request->input('mode') !== 'request' && EduCampaignController::openCampaign($value) === null) {
                    $fail('This donation campaign is no longer open. You can still donate without it.');
                }
            }],
        ], [
            'item_type.required' => 'Please choose what you would like to donate or need.',
            'title.required' => 'Please enter an item title.',
            'description.required' => 'Please add a description.',
            'description.min' => 'Please add a few more details in the description (at least 10 characters).',
            'item_condition.required' => 'Please choose the item condition.',
            'state.required' => 'Please select your state.',
            'city.required' => 'Please enter your city.',
            'pincode.regex' => 'PIN code must be 6 digits.',
            'donation_for_other.required_if' => 'Please say who it is for.',
            'request_reason.required' => 'Please tell us why you need these items.',
            'request_reason.min' => 'Please add a few more words about why you need these items (at least 10 characters).',
            'needed_by.after_or_equal' => 'The required-by date cannot be in the past.',
            'requester_name.required' => 'Please enter the name of the school, college or NGO.',
            'verification_documents.max' => 'You can add up to '.EduDonation::MAX_DOCUMENTS.' documents.',
            'verification_documents.*.mimes' => 'Documents must be JPG, PNG or PDF files.',
            'verification_documents.*.max' => 'Each document must be 5 MB or smaller.',
            'delivery_paid_by.required' => 'Please choose who pays the courier charges.',
            'delivery_charge.required' => 'Please enter the courier charge amount.',
            'phone.required' => 'Please enter your phone number, or choose Platform Enquiry.',
            'phone.regex' => 'Please enter a valid 10-digit mobile number.',
            'confirm.accepted' => 'Please tick the confirmation box before submitting.',
            'platform_terms.accepted' => 'Please accept that SoilnWater is only a platform connecting members.',
            'photos.max' => 'You can add up to '.EduDonation::MAX_PHOTOS.' photos.',
            'photos.*.image' => 'Each photo must be an image (JPG, PNG or WebP).',
        ]);

        $user = $request->user();
        // The number they gave ("Show Phone Number"), else their account's (only admins see that one)
        $phone = $validated['contact_preference'] === 'phone'
            ? $validated['phone']
            : ($user->phone_number ?: $user->whatsapp_number);

        $photos = [];
        foreach (array_slice(array_values(array_filter((array) $request->file('photos', []))), 0, EduDonation::MAX_PHOTOS) as $file) {
            $photos[] = InstituteFileUploader::storeImage($file, 'edu-donations');
        }

        $isRequest = $validated['mode'] === 'request';

        // A request's verification documents: private files, only admins can open them
        $documents = [];
        if ($isRequest) {
            foreach (array_slice(array_values(array_filter((array) $request->file('verification_documents', []))), 0, EduDonation::MAX_DOCUMENTS) as $file) {
                $documents[] = [
                    'path' => $file->store('edu-request-documents', EduDonation::DOCUMENTS_DISK),
                    'name' => mb_substr($file->getClientOriginalName(), 0, 150),
                ];
            }
        }
        $clean = fn (?string $value) => ($value = trim((string) $value)) === '' ? null : $value;

        $donation = EduDonation::query()->create([
            'user_id' => $user->id,
            'mode' => $validated['mode'],
            'source' => 'donate_form',
            'campaign_id' => $isRequest ? null : ($validated['campaign_id'] ?? null),
            'item_type' => $validated['item_type'],
            'title' => trim($validated['title']),
            'description' => trim($validated['description']),
            'class_label' => $isRequest ? $clean($validated['class_label'] ?? null) : null,
            'board' => $isRequest ? $clean($validated['board'] ?? null) : null,
            'edition' => $isRequest ? $clean($validated['edition'] ?? null) : null,
            'request_reason' => $isRequest ? $clean($validated['request_reason'] ?? null) : null,
            'needed_by' => $isRequest ? ($validated['needed_by'] ?? null) : null,
            'requester_name' => $isRequest && in_array($validated['donation_for'], ['school', 'ngo'], true) ? $clean($validated['requester_name'] ?? null) : null,
            'verification_documents' => $documents ?: null,
            'item_condition' => $validated['item_condition'], // (a request: the condition that will do)
            'quantity' => $validated['quantity'],
            'photos' => $photos ?: null,
            'donation_for' => $validated['donation_for'],
            'donation_note' => $validated['donation_for'] === 'other' ? trim((string) $validated['donation_for_other']) : null,
            'handover' => $validated['handover'],
            'delivery_paid_by' => $validated['handover'] === 'courier' ? $validated['delivery_paid_by'] : null,
            'delivery_charge' => $validated['handover'] === 'courier' && $validated['delivery_paid_by'] === 'buyer' ? $validated['delivery_charge'] : null,
            'state' => $validated['state'],
            'city' => trim($validated['city']),
            'pincode' => $validated['pincode'] ?? null,
            'contact_preference' => $validated['contact_preference'],
            // (Platform Chat is on for everyone; this records the accepted "no responsibility" box)
            'allow_platform_chat' => true,
            'phone' => $phone,
            'approval_status' => EduDonation::APPROVAL_PENDING,
            'status' => 'open',
        ]);

        \App\Services\EduExchangeNotifier::admins(
            'Edu Exchange '.$donation->kindNoun().' awaiting approval',
            $donation->title.' ('.($user->full_name ?: $user->name).') has been submitted and needs approval.',
            route('admin.edu-donations.show', $donation),
            'approval',
            ['Listing' => $donation->title, 'Type' => $donation->modeLabel(), 'Posted by' => $user->full_name ?: $user->name]
        );

        $message = $isRequest
            ? 'Thank you! Your request has been sent for review. It will show under Wanted Items once approved.'
            : 'Thank you! Your donation has been sent for review. It will show in Edu Exchange once approved.';
        \App\Services\EduExchangeNotifier::user(
            $user,
            ucfirst($donation->kindNoun()).' received',
            str_replace('Thank you! ', '', $message),
            route('user.edu-donations.index'),
            'reviewed',
            'My Listings',
            ['Listing' => $donation->title, 'Type' => $donation->modeLabel()]
        );

        if ($request->expectsJson()) {
            return response()->json(['message' => $message, 'redirect' => route('user.edu-donations.index')]);
        }

        return redirect()->route('user.edu-donations.index')->with('status', $message);
    }

    /**
     * A member's listing page: approved and shown ones, and completed donations / requests (as success
     * stories); the member and admins see it at any time.
     */
    public function show(Request $request, EduDonation $donation): View
    {
        $donation->loadMissing('user');
        $viewer = $request->user();
        $isOwner = $viewer && $viewer->id === $donation->user_id;
        abort_unless($donation->isPubliclyVisible() || $donation->isCompletedStory() || $isOwner || $viewer?->isAdmin(), 404);

        $more = EduDonation::query()
            ->publiclyVisible()
            ->where('mode', $donation->mode)
            ->whereKeyNot($donation->id)
            ->with('user')
            ->latest()
            ->limit(4)
            ->get();

        return view('frontend.edu-exchange.donation', [
            'donation' => $donation,
            'isOwner' => $isOwner,
            'more' => $more,
            'phone' => $this->digits($donation->publicPhone()),
            'savedKeys' => \App\Models\EduFavourite::keysFor($viewer),
        ]);
    }

    /** "I'm interested" (a donation) or "I can help" (a request): to the member, signed in */
    public function enquiry(Request $request, EduDonation $donation): JsonResponse|RedirectResponse
    {
        abort_unless($donation->isPubliclyVisible(), 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'regex:/^[0-9+\s-]{10,15}$/'],
            'email' => ['nullable', 'email', 'max:255'],
            'message' => ['nullable', 'string', 'max:1000'],
        ], [
            'phone.regex' => 'Please enter a valid phone number.',
        ]);

        $user = $request->user();
        if ($user && $user->id === $donation->user_id) {
            return $this->fail($request, ['message' => ['This is your own listing.']]);
        }

        $enquiry = EduDonationEnquiry::query()->create([
            'edu_donation_id' => $donation->id,
            'user_id' => $user?->id,
            'name' => $validated['name'],
            'email' => $validated['email'] ?? $user?->email,
            'phone' => $validated['phone'],
            'message' => trim((string) ($validated['message'] ?? '')) ?: null,
            'status' => 'new',
        ]);

        $donation->loadMissing('user');
        $what = $donation->isRequest() ? 'can help with your request' : 'is interested in your '.$donation->kindNoun();
        PortalNotificationService::notifyUser(
            $donation->user,
            ($donation->isRequest() ? 'Someone can help: ' : 'New interest: ').$donation->title,
            $enquiry->name.' '.$what.' "'.$donation->title.'". Phone: '.$enquiry->phone,
            route('user.edu-donations.index'),
            'engagement'
        );

        $recipient = $donation->user?->email;
        if ($recipient && ! str_ends_with($recipient, '.invalid')) {
            try {
                Mail::raw(
                    "Hello,\n\n".$enquiry->name.' '.$what.' "'.$donation->title."\" on SoilnWater Edu Exchange.\n\n"
                    .'Phone: '.$enquiry->phone."\n"
                    .($enquiry->email ? 'Email: '.$enquiry->email."\n" : '')
                    .($enquiry->message ? "Message: ".$enquiry->message."\n" : '')
                    ."\nSee all messages: ".route('user.edu-donations.index')."\n",
                    fn ($mail) => $mail->to($recipient)->subject('Edu Exchange: '.$enquiry->name.' '.$what)
                );
            } catch (\Throwable $e) {
                Log::error('Failed to send donation enquiry mail', ['enquiry_id' => $enquiry->id, 'error' => $e->getMessage()]);
            }
        }

        $reply = 'Your message has been sent. The member will contact you soon.';
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => $reply]);
        }

        return redirect()->to($donation->publicUrl().'#enquire')->with('status', $reply);
    }

    /** Wanted Items: the approved requests */
    public function wanted(Request $request): View|JsonResponse
    {
        $filters = [
            'type' => $request->string('type')->toString(),
            'city' => $request->string('city')->toString(),
            'q' => trim($request->string('q')->toString()),
            // "donation" (needs a donation) or "buy" (looking to buy)
            'kind' => $request->string('kind')->toString(),
        ];

        $query = match ($filters['kind']) {
            'donation' => EduDonation::query()->donationRequests(),
            'buy' => EduDonation::query()->wantedToBuy(),
            default => EduDonation::query()->requests(),
        };
        $query->publiclyVisible()->with('user');
        if (\App\Support\EduExchangeCategories::exists($filters['type'])) {
            $query->where('item_type', $filters['type']);
        }
        if ($filters['city'] !== '') {
            $query->where('city', $filters['city']);
        }
        if ($filters['q'] !== '') {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $filters['q']).'%';
            $query->where(fn (Builder $search) => $search->where('title', 'like', $like)->orWhere('description', 'like', $like)->orWhere('city', 'like', $like));
        }

        $requests = $query->latest()->paginate(18)->withQueryString();

        // (the next cards, as the visitor scrolls)
        if (\App\Support\EduExchangeScroll::wants($request)) {
            return \App\Support\EduExchangeScroll::response($requests, 'frontend.edu-exchange.partials.wanted-card', 'item');
        }

        return view('frontend.edu-exchange.wanted', [
            'requests' => $requests,
            'filters' => $filters,
            'cities' => EduDonation::query()->requests()->publiclyVisible()->distinct()->orderBy('city')->pluck('city'),
        ]);
    }

    /** Clears the Edu Exchange numbers strip (it counts donations too) */
    public static function forgetStats(): void
    {
        Cache::forget('edu_exchange.stats');
        Cache::forget('edu_exchange.impact');
        Cache::forget('edu_exchange.free_counts');
    }

    /** @param  array<string, list<string>>  $errors */
    private function fail(Request $request, array $errors): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => collect($errors)->flatten()->first(), 'errors' => $errors], 422);
        }

        return back()->withErrors($errors)->withInput();
    }

    private function digits(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if ($digits === null || strlen($digits) < 10) {
            return null;
        }

        return strlen($digits) === 10 ? '91'.$digits : $digits;
    }
}
