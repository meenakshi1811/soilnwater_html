<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EducationHubPage;
use App\Rules\SafeUploadedImage;
use App\Support\EducationHubPages;
use App\Support\SafeUploadName;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin → Education Hub Pages: everything on the Education Hub's "Who are you?" pages
 * (/education-hub/students, /teachers, /institutions), the hub hero's cards that lead to them,
 * and the pages' shared settings (the cards' heading, the contact window). Admins only.
 * The content's shape and the built-in content: App\Support\EducationHubPages.
 */
class EducationHubPageController extends Controller
{
    /** Uploaded photos go here (the built-in ones, in assets/, are never deleted) */
    private const PHOTO_DIR = 'uploads/education-hub';

    public const ICON_RULE = 'regex:/^fa-[a-z0-9-]+$/';

    public static function keys(): array
    {
        return [...array_keys(EducationHubPages::PAGES), EducationHubPages::COMMON];
    }

    /** content.why.2.label → content[why][2][label] (a form field's name) */
    public static function inputName(string $dotted): string
    {
        $parts = explode('.', $dotted);

        return array_shift($parts).implode('', array_map(fn (string $part) => '['.$part.']', $parts));
    }

    public function edit(string $page = 'students'): View
    {
        $common = $page === EducationHubPages::COMMON;

        return view('backend.admin.education-hub-pages.edit', [
            'key' => $page,
            'common' => $common,
            'content' => EducationHubPages::content($page),
            'row' => EducationHubPages::row($page),
            'photoUrl' => $common ? null : EducationHubPages::photoUrl($page),
            'hasOwnPhoto' => ! $common && filled(EducationHubPages::row($page)?->photo_path),
            'pageUrl' => $common ? route('education.hub') : route(EducationHubPages::PAGES[$page]['route']),
            'tabs' => array_map(fn (array $meta) => $meta['label'], EducationHubPages::PAGES) + [EducationHubPages::COMMON => 'Shared settings'],
        ]);
    }

    public function update(Request $request, string $page): RedirectResponse
    {
        $row = EducationHubPage::query()->firstOrNew(['key' => $page]);

        if ($page === EducationHubPages::COMMON) {
            $data = $request->validate([
                'content.who_title' => ['required', 'string', 'max:60'],
                'content.contact_title' => ['required', 'string', 'max:80'],
                'content.phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+()\-\s]+$/'],
                'content.email' => ['nullable', 'email', 'max:120'],
                'content.hours' => ['nullable', 'string', 'max:120'],
            ], [], [
                'content.who_title' => 'heading',
                'content.contact_title' => 'window title',
                'content.phone' => 'phone number',
                'content.email' => 'email address',
                'content.hours' => 'hours',
            ])['content'];

            $row->content = array_map(fn ($value) => trim((string) $value), $data);
        } else {
            $row->content = $this->pageContent($request);
            $this->savePhoto($request, $row);
        }

        $row->updated_by = Auth::guard('web')->id();
        $row->save();
        EducationHubPages::forget();

        return redirect()->route('admin.education-hub-pages.edit', $page)->with('status', 'Saved. The page shows your changes now.');
    }

    /** Back to the built-in content (and photo) */
    public function reset(string $page): RedirectResponse
    {
        $row = EducationHubPage::query()->where('key', $page)->first();
        if ($row) {
            $this->deletePhoto($row->photo_path);
            $row->delete();
        }
        EducationHubPages::forget();

        return redirect()->route('admin.education-hub-pages.edit', $page)->with('status', 'The built-in content is back.');
    }

    /** The form's content, checked and tidied into the stored shape */
    private function pageContent(Request $request): array
    {
        $links = array_keys(EducationHubPages::LINKS);
        $tones = array_keys(EducationHubPages::TONES);
        $icon = ['required', 'string', 'max:60', self::ICON_RULE];
        $optionalIcon = ['nullable', 'string', 'max:60', self::ICON_RULE];
        $text = fn (int $max, bool $required = false): array => [$required ? 'required' : 'nullable', 'string', 'max:'.$max];
        $buttonRules = fn (string $base): array => [
            $base.'.label' => $text(60),
            $base.'.signed_in_label' => $text(60),
            $base.'.icon' => $optionalIcon,
            $base.'.signed_in_icon' => $optionalIcon,
            $base.'.link' => ['required', Rule::in($links)],
            $base.'.value' => $text(255),
        ];

        $rules = [
            'content.card.title' => $text(80, true),
            'content.card.button' => $text(40, true),
            'content.card.icon' => $icon,
            'content.card.tone' => ['required', Rule::in(array_keys(EducationHubPages::CARD_TONES))],
            'content.crumb' => $text(60, true),
            'content.meta_title' => $text(120, true),
            'content.meta_description' => $text(300),
            'content.title' => $text(120, true),
            'content.brand_line' => $text(160),
            'content.brand_word' => $text(40),
            'content.lead' => $text(200),
            'content.words' => $text(300),
            'content.text' => $text(500),
            'content.why_title' => $text(120),
            'content.why' => ['nullable', 'array', 'max:12'],
            'content.why.*.label' => $text(80, true),
            'content.why.*.text' => $text(200),
            'content.why.*.icon' => $icon,
            'content.why.*.tone' => ['required', Rule::in($tones)],
            'content.why.*.badge' => $text(3),
            'content.why.*.link' => ['required', Rule::in($links)],
            'content.why.*.value' => $text(255),
            'content.collab.label' => $text(40),
            'content.collab.label_accent' => $text(40),
            'content.collab.title' => $text(160),
            'content.collab.intro' => $text(300),
            'content.collab.items' => $text(2000),
            'content.panels' => ['nullable', 'array', 'max:4'],
            'content.panels.*.title' => $text(120, true),
            'content.panels.*.intro' => $text(300),
            'content.panels.*.icon' => $icon,
            'content.panels.*.tone' => ['required', Rule::in(array_keys(EducationHubPages::PANEL_TONES))],
            'content.panels.*.items' => $text(2000),
            ...$buttonRules('content.panels.*.button'),
            ...$buttonRules('content.cta.primary'),
            ...$buttonRules('content.cta.secondary'),
            'content.video.title' => $text(160),
            'content.video.url' => $text(500),
            'content.help.title' => $text(120),
            'content.help.text' => $text(300),
            'content.help.button' => $text(40),
            'content.help.subject' => $text(200),
            'content.quick_title' => $text(120),
            'content.quick' => ['nullable', 'array', 'max:8'],
            'content.quick.*.label' => $text(60, true),
            'content.quick.*.icon' => $icon,
            'content.quick.*.tone' => ['required', Rule::in($tones)],
            'content.quick.*.link' => ['required', Rule::in($links)],
            'content.quick.*.value' => $text(255),
            'content.faqs_title' => $text(120),
            'content.faqs' => ['nullable', 'array', 'max:20'],
            'content.faqs.*.q' => $text(250, true),
            'content.faqs.*.a' => $text(2000, true),
            'photo' => ['nullable', 'image', new SafeUploadedImage(5120, ['jpg', 'jpeg', 'png', 'webp'])],
        ];

        // "The label field is required", not "The content.why.2.label field…"
        $attributes = [];
        foreach (array_keys($rules) as $key) {
            $last = substr($key, strrpos($key, '.') + 1);
            // (as the form names them)
            $attributes[$key] = match ($last) {
                'q' => 'question',
                'a' => 'answer',
                'label' => str_contains($key, 'button') || str_contains($key, 'cta') ? 'button text' : 'text',
                'text' => str_contains($key, '.why.') ? 'small text' : 'text',
                'tone' => 'colour',
                'value' => 'address or subject',
                default => str_replace('_', ' ', $last),
            };
        }

        $validator = Validator::make($request->all(), $rules, [
            'regex' => 'Give a Font Awesome icon name, e.g. fa-book.',
            'content.why.max' => 'At most 12 tiles.',
            'content.quick.max' => 'At most 8 quick links.',
            'content.panels.max' => 'At most 4 panels.',
            'content.faqs.max' => 'At most 20 questions.',
        ], $attributes);

        // an address must be one a link can lead to
        $validator->after(function ($validator) use ($request): void {
            $check = function (string $key, ?array $item) use ($validator): void {
                if (($item['link'] ?? '') === 'url' && EducationHubPages::safeUrl((string) ($item['value'] ?? '')) === null) {
                    $validator->errors()->add($key.'.value', 'Give an address starting with https://, / or #.');
                }
            };
            $content = (array) $request->input('content', []);
            foreach (['why', 'quick'] as $list) {
                foreach ((array) ($content[$list] ?? []) as $i => $item) {
                    $check('content.'.$list.'.'.$i, (array) $item);
                }
            }
            foreach ((array) ($content['panels'] ?? []) as $i => $panel) {
                $check('content.panels.'.$i.'.button', (array) ($panel['button'] ?? []));
            }
            foreach (['primary', 'secondary'] as $button) {
                $check('content.cta.'.$button, (array) ($content['cta'][$button] ?? []));
            }
            $video = trim((string) ($content['video']['url'] ?? ''));
            if ($video !== '' && ! preg_match('~^https?://[^\s<>"]+$~i', $video)) {
                $validator->errors()->add('content.video.url', 'Give the video\'s full address, starting with https://.');
            }
        });

        $in = $validator->validate()['content'] ?? [];

        $str = fn ($value): string => trim((string) $value);
        $button = fn (?array $b): array => [
            'label' => $str($b['label'] ?? ''),
            'signed_in_label' => $str($b['signed_in_label'] ?? ''),
            'icon' => $str($b['icon'] ?? ''),
            'signed_in_icon' => $str($b['signed_in_icon'] ?? ''),
            'link' => $str($b['link'] ?? 'page:join'),
            'value' => $str($b['value'] ?? ''),
        ];

        return [
            'card' => [
                'title' => $str($in['card']['title']),
                'button' => $str($in['card']['button']),
                'icon' => $str($in['card']['icon']),
                'tone' => $str($in['card']['tone']),
            ],
            'crumb' => $str($in['crumb']),
            'meta_title' => $str($in['meta_title']),
            'meta_description' => $str($in['meta_description'] ?? ''),
            'title' => $str($in['title']),
            'brand_line' => $str($in['brand_line'] ?? ''),
            'brand_word' => $str($in['brand_word'] ?? ''),
            'lead' => $str($in['lead'] ?? ''),
            'words' => EducationHubPages::lines($in['words'] ?? ''),
            'text' => $str($in['text'] ?? ''),
            'why_title' => $str($in['why_title'] ?? ''),
            'why' => array_values(array_map(fn (array $item): array => [
                'label' => $str($item['label']),
                'text' => $str($item['text'] ?? ''),
                'icon' => $str($item['icon']),
                'tone' => $str($item['tone']),
                'badge' => $str($item['badge'] ?? ''),
                'link' => $str($item['link']),
                'value' => $str($item['value'] ?? ''),
            ], $in['why'] ?? [])),
            'collab' => [
                'label' => $str($in['collab']['label'] ?? ''),
                'label_accent' => $str($in['collab']['label_accent'] ?? ''),
                'title' => $str($in['collab']['title'] ?? ''),
                'intro' => $str($in['collab']['intro'] ?? ''),
                'items' => EducationHubPages::lines($in['collab']['items'] ?? ''),
            ],
            'panels' => array_values(array_map(fn (array $panel): array => [
                'tone' => $str($panel['tone']),
                'icon' => $str($panel['icon']),
                'title' => $str($panel['title']),
                'intro' => $str($panel['intro'] ?? ''),
                'items' => EducationHubPages::lines($panel['items'] ?? ''),
                'button' => $button($panel['button'] ?? []),
            ], $in['panels'] ?? [])),
            'cta' => [
                'primary' => $button($in['cta']['primary'] ?? []),
                'secondary' => $button($in['cta']['secondary'] ?? []),
            ],
            'video' => ['title' => $str($in['video']['title'] ?? ''), 'url' => $str($in['video']['url'] ?? '')],
            'help' => [
                'title' => $str($in['help']['title'] ?? ''),
                'text' => $str($in['help']['text'] ?? ''),
                'button' => $str($in['help']['button'] ?? ''),
                'subject' => $str($in['help']['subject'] ?? ''),
            ],
            'quick_title' => $str($in['quick_title'] ?? ''),
            'quick' => array_values(array_map(fn (array $item): array => [
                'label' => $str($item['label']),
                'icon' => $str($item['icon']),
                'tone' => $str($item['tone']),
                'link' => $str($item['link']),
                'value' => $str($item['value'] ?? ''),
            ], $in['quick'] ?? [])),
            'faqs_title' => $str($in['faqs_title'] ?? ''),
            'faqs' => array_values(array_map(fn (array $faq): array => [
                'q' => $str($faq['q']),
                'a' => $str($faq['a']),
            ], $in['faqs'] ?? [])),
        ];
    }

    private function savePhoto(Request $request, EducationHubPage $row): void
    {
        if ($request->hasFile('photo')) {
            $file = $request->file('photo');
            $directory = public_path(self::PHOTO_DIR);
            if (! File::isDirectory($directory)) {
                File::makeDirectory($directory, 0755, true);
            }
            $filename = SafeUploadName::random($file, $row->key.'-', SafeUploadName::IMAGE, 'jpg');
            $file->move($directory, $filename);

            $this->deletePhoto($row->photo_path);
            $row->photo_path = self::PHOTO_DIR.'/'.$filename;
        } elseif ($request->boolean('remove_photo')) {
            $this->deletePhoto($row->photo_path);
            $row->photo_path = null;
        }
    }

    /** An uploaded photo (only one of ours, never a built-in one) */
    private function deletePhoto(?string $path): void
    {
        if ($path && str_starts_with($path, self::PHOTO_DIR.'/') && ! str_contains($path, '..') && File::exists(public_path($path))) {
            File::delete(public_path($path));
        }
    }
}
