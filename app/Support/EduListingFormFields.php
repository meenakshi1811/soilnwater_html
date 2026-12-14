<?php

namespace App\Support;

use App\Models\EduDonation;
use App\Models\InstituteMaterial;

/**
 * A member's Edu Exchange listing as the form they filled in: the same sections, fields, labels and
 * order as Post a Listing (/edu-exchange/post: For Sale, Donate, Exchange, Wanted) or the Donate /
 * Request form (/edu-exchange/donate), and only the fields that form showed for that listing type.
 * Used by the admin's listing page. Keep in step with those two forms.
 *
 * Each section: ['title' => string, 'fields' => list<['label' => string, 'value' => mixed, 'type' => 'text'|'description'|'photos']>]
 */
final class EduListingFormFields
{
    /** Post a Listing: step 1's choices */
    private const POST_TYPES = ['sale' => 'For Sale', 'donate' => 'Donate', 'exchange' => 'Exchange', 'request' => 'Wanted'];

    /** The Request form's handover choices (said from the requester's side) */
    private const REQUEST_HANDOVER = [
        'pickup' => 'I Will Collect (From the donor)',
        'deliver' => 'Deliver to Me (Within my city)',
        'courier' => 'Courier / Shipping (By arrangement)',
    ];

    /** Post a Listing's condition buttons */
    private const POST_CONDITIONS = ['any' => 'Any', 'new' => 'New', 'like_new' => 'Like New', 'good' => 'Good', 'fair' => 'Fair'];

    /** Post a Listing's "Donation For" choices (the Donate form says "Open Donation" for the last) */
    private const POST_DONATION_FOR = [
        'individual' => 'Individual Student / Family',
        'school' => 'School / College',
        'ngo' => 'NGO / Organisation',
        'open' => 'Open to anyone (Any verified need)',
    ];

    /** Post a Listing's delivery choices: [label, label for Wanted] */
    private const POST_DELIVERY = [
        'pickup' => ['Pickup Only', 'I will collect it'],
        'shipping' => ['Shipping Only', 'Deliver / ship to me'],
        'both' => ['Both (Pickup & Shipping)', 'Either way'],
    ];

    /** @return list<array{title: string, fields: list<array{label: string, value: mixed, type: string}>}> */
    public static function for(EduDonation $listing): array
    {
        return $listing->isFromPostListing() ? self::postListing($listing) : self::donateForm($listing);
    }

    /** Post a Listing (/edu-exchange/post) */
    private static function postListing(EduDonation $d): array
    {
        $mode = $d->mode;
        $wanted = $mode === 'request';
        $contact = match ($d->contact_preference) {
            'both' => ['Platform Enquiry', 'Call / WhatsApp'],
            'phone' => ['Call / WhatsApp'],
            default => ['Platform Enquiry'],
        };

        $pricing = [self::text($wanted ? 'Quantity Needed' : 'Quantity', $d->quantity)];
        if ($mode === 'sale') {
            $pricing[] = self::text('Original Price', self::rupees($d->original_price));
            $pricing[] = self::text('Selling Price', self::rupees($d->price));
            $pricing[] = self::text('Negotiable', $d->negotiable ? 'Yes' : 'No');
        } elseif ($mode === 'donate') {
            $pricing[] = self::text('Price', 'Free for the receiver');
            $pricing[] = self::text('Donation For', self::POST_DONATION_FOR[$d->donation_for] ?? null);
            $pricing[] = self::text('Who should receive it?', $d->donation_note);
        } elseif ($mode === 'exchange') {
            $pricing[] = self::text('What do you want in exchange?', $d->exchange_for);
            $pricing[] = self::text('Accept items from', $d->exchange_category && $d->exchange_category !== 'any' ? EduExchangeCategories::label($d->exchange_category) : 'Any category');
            $pricing[] = self::text('Approx. value of your item', self::rupees($d->item_value));
            $pricing[] = self::text("I'm open to adding or taking a cash difference", $d->cash_difference ? 'Yes' : 'No');
        } else {
            $pricing[] = self::text('Your budget (up to)', self::rupees($d->budget));
            $pricing[] = self::text('Needed by', $d->needed_by?->format('d M Y'));
            $pricing[] = self::text('Free / donated items are also welcome', $d->accept_donation ? 'Yes' : 'No');
        }

        $contactFields = [self::text('Contact Preference', implode(', ', $contact))];
        if (in_array($d->contact_preference, ['phone', 'both'], true)) {
            $contactFields[] = self::text('Phone Number', $d->phone ? '+91 '.$d->phone : null);
        }
        $contactFields[] = self::text('Availability', $d->statusLabel());
        // (the "no responsibility" box: required since Platform Chat is on for every listing; older listings did not have it)
        $contactFields[] = self::text(EduDonation::PLATFORM_TERMS, $d->allow_platform_chat ? 'Yes (ticked)' : null);
        $contactFields[] = self::text($wanted
            ? 'I confirm that this request is genuine, that I need these items for educational use, and that the information provided is true and accurate. I agree to the Terms & Conditions.'
            : ($mode === 'donate'
                // (older Post a Listing donations, from before Donate moved to the Donate form)
                ? 'I confirm that I own this item or have the authority to sell, donate or exchange it, and the information provided is true and accurate. I agree to the Terms & Conditions.'
                : 'I confirm that I own this item or have the authority to sell or exchange it, and the information provided is true and accurate. I agree to the Terms & Conditions.'), 'Yes (ticked)');

        return [
            ['title' => '1. Choose Listing Type', 'fields' => [
                self::text('Listing Type', self::POST_TYPES[$mode] ?? $d->modeLabel()),
            ]],
            ['title' => '2. '.($wanted ? 'What You Need' : 'Item Details'), 'fields' => [
                self::text($wanted ? 'What are you looking for?' : 'Listing Title', $d->title),
                self::text('Main Category', EduExchangeCategories::label($d->item_type)),
                self::text('Subcategory', $d->subcategory),
                self::text($wanted ? 'Acceptable Condition' : 'Item Condition', self::POST_CONDITIONS[$d->item_condition] ?? $d->conditionLabel()),
                self::text('Brand / Publisher', $d->brand),
                self::text('Class / Course', $d->class_label),
                self::text('Board / University', $d->board),
                ['label' => 'Description', 'value' => EduRichText::render($d->description), 'type' => 'description'],
            ]],
            ['title' => '3. '.match ($mode) {
                'donate' => 'Donation Details',
                'exchange' => 'Exchange Details',
                'request' => 'Request Details',
                default => 'Pricing & Quantity',
            }, 'fields' => $pricing],
            ['title' => '4. '.($wanted ? 'Reference Photo (optional)' : 'Photos'), 'fields' => [
                ['label' => 'Photos', 'value' => $d->photoUrls(), 'type' => 'photos'],
            ]],
            ['title' => '5. Location & Delivery', 'fields' => [
                self::text('State', $d->state),
                self::text('City', $d->city),
                self::text('PIN Code', $d->pincode),
                self::text($wanted ? 'How will you get it?' : 'Delivery / Pickup Option', self::POST_DELIVERY[$d->handover][$wanted ? 1 : 0] ?? $d->handoverLabel()),
                ...self::deliveryCharges($d),
            ]],
            ['title' => '6. Contact & Visibility', 'fields' => $contactFields],
        ];
    }

    /** The Donate / Request form (/edu-exchange/donate) */
    private static function donateForm(EduDonation $d): array
    {
        $request = $d->isRequest();
        $handover = EduDonation::HANDOVER[$d->handover] ?? null;

        $contactFields = [
            self::text('State', $d->state),
            self::text('City', $d->city),
            self::text('PIN Code', $d->pincode),
            self::text('Contact Preference', match ($d->contact_preference) {
                'phone' => 'Show Phone Number',
                'chat' => 'Platform Enquiry',
                default => EduDonation::CONTACT[$d->contact_preference] ?? null,
            }),
        ];
        if ($d->contact_preference === 'phone') {
            $contactFields[] = self::text('Phone Number', $d->phone ? '+91 '.$d->phone : null);
        }
        // (the "no responsibility" box: required since Platform Chat is on for every listing; older listings did not have it)
        $contactFields[] = self::text(EduDonation::PLATFORM_TERMS, $d->allow_platform_chat ? 'Yes (ticked)' : null);
        $contactFields[] = self::text($request
            ? 'I confirm that this request is genuine and the items will be used for educational purposes only. I agree to the Terms & Conditions.'
            : 'I confirm that the items listed are genuine and I am willing to donate them for educational use only. I agree to the Terms & Conditions.', 'Yes (ticked)');

        $modeFields = [self::text('I want to', $request ? 'Request Donation' : 'Donate Educational Items')];
        // (opened from a campaign's "Donate to this campaign": the form's campaign note)
        if ($d->campaign_id) {
            $modeFields[] = self::text('Donating to Campaign', $d->campaign?->title ?? 'A deleted campaign');
        }

        // The Request form's own fields, in its order
        $detailFields = [
            self::text($request ? 'What do you need?' : 'What would you like to donate?', EduDonation::TYPES[$d->item_type][0] ?? EduExchangeCategories::label($d->item_type)),
            self::text($request ? 'Item Required' : 'Item Title', $d->title),
        ];
        if ($request) {
            $detailFields[] = self::text('Class / Course', $d->class_label);
            $detailFields[] = self::text('Board / University', $d->board);
            $detailFields[] = self::text('Edition / Year', $d->edition);
        }
        $detailFields[] = ['label' => $request ? 'Item Details' : 'Description', 'value' => EduRichText::render($d->description), 'type' => 'description'];
        $detailFields[] = self::text($request ? 'Acceptable Condition' : 'Item Condition', EduDonation::CONDITIONS[$d->item_condition] ?? null);
        $detailFields[] = self::text($request ? 'Quantity Required' : 'Quantity', $d->quantity);
        if ($request) {
            $detailFields[] = self::text('Reason for Request', $d->request_reason);
            $detailFields[] = self::text('Required By', $d->needed_by?->format('d M Y'));
        }

        $requesterFields = [];
        if ($request) {
            if (in_array($d->donation_for, ['school', 'ngo'], true)) {
                $requesterFields[] = self::text($d->donation_for === 'ngo' ? 'Name of the NGO / Organisation' : 'Name of the School / College', $d->requester_name);
            }
            $requesterFields[] = [
                'label' => 'Verification Documents',
                'value' => collect($d->verificationDocuments())->map(fn ($doc, $i) => [
                    'name' => $doc['name'],
                    'url' => route('admin.edu-donations.document', ['donation' => $d->id, 'index' => $i]),
                ])->all(),
                'type' => 'files',
            ];
        }

        return [
            ['title' => 'Donate / Request', 'fields' => $modeFields],
            ['title' => '1. '.($request ? 'Request Details' : 'Donation Details'), 'fields' => $detailFields],
            ['title' => '2. '.($request ? 'Reference Photos (optional)' : 'Photos'), 'fields' => [
                ['label' => 'Photos', 'value' => $d->photoUrls(), 'type' => 'photos'],
            ]],
            ['title' => '3. '.($request ? 'Requester Details' : 'Donation Preferences'), 'fields' => [
                self::text($request ? 'Requesting For' : 'Donation For', match (true) {
                    $d->donation_for === 'other' => 'Other: '.(trim((string) $d->donation_note) ?: '-'),
                    isset(EduDonation::DONATION_FOR[$d->donation_for]) => EduDonation::DONATION_FOR[$d->donation_for].($d->donation_for === 'open' ? ' (Any verified need)' : ''),
                    default => null,
                }),
                ...$requesterFields,
                self::text($request ? 'How should the items reach you?' : 'Delivery / Handover Option', $handover ? ($request ? self::REQUEST_HANDOVER[$d->handover] ?? $handover[0] : $handover[0].' ('.$handover[1].')') : null),
                ...self::courierCharges($d, $request),
            ]],
            ['title' => '4. Your Location & Contact', 'fields' => $contactFields],
        ];
    }

    /** For Sale with Shipping / Both: the form's "Delivery Charges" (and the amount when the buyer pays) */
    private static function deliveryCharges(EduDonation $d): array
    {
        if (! $d->hasDeliveryCharges()) {
            return [];
        }
        $fields = [self::text('Delivery Charges', $d->delivery_paid_by === 'buyer' ? 'Buyer will pay' : 'I will pay (Free Delivery)')];
        if ($d->delivery_paid_by === 'buyer') {
            $fields[] = self::text('Delivery Charge Amount', self::rupees($d->delivery_charge));
            $fields[] = self::text('Total with delivery', $d->totalWithDeliveryLabel());
        }

        return $fields;
    }

    /** The Donate form's Courier / Shipping charges ("seller" = the donor, "buyer" = the one receiving it) */
    private static function courierCharges(EduDonation $d, bool $request): array
    {
        if (! $d->hasDeliveryCharges()) {
            return [];
        }
        $receiverPays = $d->delivery_paid_by === 'buyer';
        $fields = [self::text('Courier / Shipping Charges', $request
            ? ($receiverPays ? 'I will pay' : 'Donor pays')
            : ($receiverPays ? 'Recipient will pay' : 'I will pay (Free for the recipient)'))];
        if ($receiverPays) {
            $fields[] = self::text('Courier Charge Amount', self::rupees($d->delivery_charge));
        }

        return $fields;
    }

    private static function text(string $label, mixed $value): array
    {
        return ['label' => $label, 'value' => $value, 'type' => 'text'];
    }

    private static function rupees(mixed $amount): ?string
    {
        return $amount === null || $amount === '' ? null : InstituteMaterial::formatRupees($amount);
    }
}
