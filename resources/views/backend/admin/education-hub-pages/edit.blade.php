{{-- Admin → Education Hub Pages: everything on the "Who are you?" pages (students, teachers,
     institutions), their cards on the Education Hub, and the shared settings
     (Admin\EducationHubPageController; the content's shape: App\Support\EducationHubPages). --}}
@extends('backend.layouts.app')
@section('title', 'Education Hub Pages')

@push('styles')
<style>
  .ehp-tabs .nav-link { font-weight: 600; }
  .ehp-section { scroll-margin-top: 90px; }
  .ehp-section h5 { font-weight: 700; }
  .ehp-hint { font-size: .82rem; color: #64748b; }
  .ehp-row { border: 1px solid #e2e8f0; border-radius: 12px; padding: .75rem; margin-bottom: .75rem; background: #fbfcfe; }
  .ehp-row__head { display: flex; align-items: center; justify-content: space-between; gap: .5rem; margin-bottom: .5rem; }
  .ehp-icon-preview { width: 2.4rem; justify-content: center; color: #15803d; }
  .ehp-photo { max-height: 160px; border-radius: 10px; object-fit: cover; }
  .ehp-save { position: sticky; bottom: 0; z-index: 5; padding: .75rem 0; background: linear-gradient(180deg, rgba(255,255,255,0) 0%, #fff 35%); }
  .ehp-toc a { display: block; padding: .2rem 0; color: #334155; text-decoration: none; font-size: .88rem; }
  .ehp-toc a:hover { color: #15803d; }
</style>
@endpush

@section('content')
@php
    $name = fn (string $dotted): string => \App\Http\Controllers\Admin\EducationHubPageController::inputName($dotted);
    // after a failed save: what was typed
    $c = old('content', $content);
    $lines = fn ($value): string => is_array($value) ? implode("\n", $value) : (string) $value;
    $v = fn (string $dotted) => data_get($c, $dotted, '');
@endphp

<div class="admin-panel ems-page">
  <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
    <div>
      <p class="ems-kicker mb-1">Homepage · Education Hub</p>
      <h2 class="admin-title mb-1">Education Hub Pages</h2>
      <p class="text-secondary mb-0">Everything on the "Who are you?" pages for students, teachers and institutions, and their cards on the Education Hub.</p>
    </div>
    <a href="{{ $pageUrl }}" target="_blank" rel="noopener" class="btn btn-light"><i class="fa-solid fa-arrow-up-right-from-square me-1"></i> View {{ $common ? 'Education Hub' : 'page' }}</a>
  </div>

  <ul class="nav nav-pills ehp-tabs mb-4 flex-wrap gap-1">
    @foreach ($tabs as $tabKey => $tabLabel)
      <li class="nav-item">
        <a class="nav-link {{ $tabKey === $key ? 'active' : '' }}" href="{{ route('admin.education-hub-pages.edit', $tabKey) }}">
          @if ($tabKey === \App\Support\EducationHubPages::COMMON)<i class="fa-solid fa-sliders me-1"></i>@endif{{ $tabLabel }}
        </a>
      </li>
    @endforeach
  </ul>

  @if (session('status'))
    <div class="alert alert-success">{{ session('status') }}</div>
  @endif
  @if ($errors->any())
    <div class="alert alert-danger">Nothing was saved: please check the fields marked in red.</div>
  @endif

  <form method="POST" enctype="multipart/form-data" action="{{ route('admin.education-hub-pages.update', $key) }}" id="ehpForm" novalidate>
    @csrf
    @method('PUT')

    @if ($common)
      {{-- ======== Shared settings ======== --}}
      <div class="row g-4">
        <div class="col-lg-8">
          <div class="chart-card p-3 p-lg-4 mb-4">
            <h5 class="mb-1">Cards on the Education Hub</h5>
            <p class="ehp-hint">The heading above the three cards. Each card's own text is on its page's tab.</p>
            <label class="form-label fw-semibold" for="ehpWho">Heading <span class="text-danger">*</span></label>
            <input type="text" id="ehpWho" name="{{ $name('content.who_title') }}" maxlength="60" required value="{{ $v('who_title') }}" class="form-control @error('content.who_title') is-invalid @enderror">
            @error('content.who_title')<div class="invalid-feedback">{{ $message }}</div>@enderror
          </div>

          <div class="chart-card p-3 p-lg-4 mb-4">
            <h5 class="mb-1">Contact window</h5>
            <p class="ehp-hint">Opens from "Contact Us", "Become a Partner" and every link set to "Contact window" on the three pages. Leave the phone or email empty to leave it out.</p>
            <div class="mb-3">
              <label class="form-label fw-semibold" for="ehpCTitle">Window title <span class="text-danger">*</span></label>
              <input type="text" id="ehpCTitle" name="{{ $name('content.contact_title') }}" maxlength="80" required value="{{ $v('contact_title') }}" class="form-control @error('content.contact_title') is-invalid @enderror">
              @error('content.contact_title')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label fw-semibold" for="ehpPhone">Phone</label>
                <input type="text" id="ehpPhone" name="{{ $name('content.phone') }}" maxlength="30" value="{{ $v('phone') }}" class="form-control @error('content.phone') is-invalid @enderror" placeholder="+91 …">
                @error('content.phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>
              <div class="col-md-6">
                <label class="form-label fw-semibold" for="ehpEmail">Email</label>
                <input type="email" id="ehpEmail" name="{{ $name('content.email') }}" maxlength="120" value="{{ $v('email') }}" class="form-control @error('content.email') is-invalid @enderror">
                @error('content.email')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>
              <div class="col-12">
                <label class="form-label fw-semibold" for="ehpHours">Hours</label>
                <input type="text" id="ehpHours" name="{{ $name('content.hours') }}" maxlength="120" value="{{ $v('hours') }}" class="form-control @error('content.hours') is-invalid @enderror" placeholder="Mon–Sat, 9 AM – 6 PM IST">
                @error('content.hours')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>
            </div>
          </div>
        </div>
      </div>
    @else
      <div class="row g-4">
        <div class="col-xl-9">

          {{-- ======== The card on the Education Hub ======== --}}
          <section class="chart-card p-3 p-lg-4 mb-4 ehp-section" id="ehp-card">
            <h5 class="mb-1">Card on the Education Hub</h5>
            <p class="ehp-hint">One of the three "Who Are You?" cards at the top of /education-hub; it opens this page.</p>
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label fw-semibold small">Card title <span class="text-danger">*</span></label>
                <input type="text" name="{{ $name('content.card.title') }}" maxlength="80" required value="{{ $v('card.title') }}" class="form-control form-control-sm @error('content.card.title') is-invalid @enderror">
                @error('content.card.title')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>
              <div class="col-md-6">
                <label class="form-label fw-semibold small">Button text <span class="text-danger">*</span></label>
                <input type="text" name="{{ $name('content.card.button') }}" maxlength="40" required value="{{ $v('card.button') }}" class="form-control form-control-sm @error('content.card.button') is-invalid @enderror">
                @error('content.card.button')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>
              <div class="col-md-6">
                @include('backend.admin.education-hub-pages.partials.icon-field', ['key' => 'content.card.icon', 'label' => 'Icon', 'value' => $v('card.icon'), 'required' => true])
              </div>
              <div class="col-md-6">
                <label class="form-label fw-semibold small">Colour</label>
                <select name="{{ $name('content.card.tone') }}" class="form-select form-select-sm @error('content.card.tone') is-invalid @enderror">
                  @foreach (\App\Support\EducationHubPages::CARD_TONES as $tone => $toneLabel)
                    <option value="{{ $tone }}" @selected($v('card.tone') === $tone)>{{ $toneLabel }}</option>
                  @endforeach
                </select>
              </div>
            </div>
          </section>

          {{-- ======== Top of the page ======== --}}
          <section class="chart-card p-3 p-lg-4 mb-4 ehp-section" id="ehp-hero">
            <h5 class="mb-1">Top of the page</h5>
            <p class="ehp-hint">The green bar's page name, the big title and the lines under it, and the photo. Lines left empty are not shown.</p>
            <div class="row g-3">
              <div class="col-md-5">
                <label class="form-label fw-semibold small">Name in the green bar <span class="text-danger">*</span></label>
                <input type="text" name="{{ $name('content.crumb') }}" maxlength="60" required value="{{ $v('crumb') }}" class="form-control form-control-sm @error('content.crumb') is-invalid @enderror" placeholder="For Students">
                @error('content.crumb')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>
              <div class="col-md-7">
                <label class="form-label fw-semibold small">Title <span class="text-danger">*</span></label>
                <input type="text" name="{{ $name('content.title') }}" maxlength="120" required value="{{ $v('title') }}" class="form-control form-control-sm @error('content.title') is-invalid @enderror">
                @error('content.title')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>
              <div class="col-md-8">
                <label class="form-label fw-semibold small">Line with the brand name</label>
                <input type="text" name="{{ $name('content.brand_line') }}" maxlength="160" value="{{ $v('brand_line') }}" class="form-control form-control-sm @error('content.brand_line') is-invalid @enderror" placeholder="Empty: not shown">
                @error('content.brand_line')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>
              <div class="col-md-4">
                <label class="form-label fw-semibold small">Brand name (in colour)</label>
                <input type="text" name="{{ $name('content.brand_word') }}" maxlength="40" value="{{ $v('brand_word') }}" class="form-control form-control-sm @error('content.brand_word') is-invalid @enderror" placeholder="e.g. SoilnWater">
                @error('content.brand_word')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>
              <div class="col-md-12">
                <label class="form-label fw-semibold small">Bold line</label>
                <input type="text" name="{{ $name('content.lead') }}" maxlength="200" value="{{ $v('lead') }}" class="form-control form-control-sm @error('content.lead') is-invalid @enderror" placeholder="Empty: not shown">
                @error('content.lead')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>
              <div class="col-md-4">
                <label class="form-label fw-semibold small">Words with dots <span class="text-secondary fw-normal">(one per line)</span></label>
                <textarea name="{{ $name('content.words') }}" rows="4" maxlength="300" class="form-control form-control-sm @error('content.words') is-invalid @enderror" placeholder="Empty: not shown">{{ $lines($v('words')) }}</textarea>
                @error('content.words')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>
              <div class="col-md-8">
                <label class="form-label fw-semibold small">Text</label>
                <textarea name="{{ $name('content.text') }}" rows="4" maxlength="500" class="form-control form-control-sm @error('content.text') is-invalid @enderror">{{ $v('text') }}</textarea>
                @error('content.text')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>
              <div class="col-md-12">
                <label class="form-label fw-semibold small d-block" for="ehpPhoto">Photo</label>
                <div class="d-flex flex-wrap align-items-start gap-3">
                  <img src="{{ $photoUrl }}" alt="" class="ehp-photo js-photo-preview">
                  <div class="flex-grow-1">
                    <input type="file" id="ehpPhoto" name="photo" accept="image/jpeg,image/png,image/webp" class="form-control form-control-sm @error('photo') is-invalid @enderror">
                    @error('photo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="form-text">JPG, PNG or WEBP, up to 5 MB. A wide photo with the people on the right works best (about 1200 × 900 or larger).</div>
                    @if ($hasOwnPhoto)
                      <div class="form-check mt-2">
                        <input class="form-check-input" type="checkbox" id="ehpRemovePhoto" name="remove_photo" value="1">
                        <label class="form-check-label small" for="ehpRemovePhoto">Remove this photo (the built-in one comes back)</label>
                      </div>
                    @endif
                  </div>
                </div>
              </div>
            </div>
          </section>

          {{-- ======== Why join ======== --}}
          <section class="chart-card p-3 p-lg-4 mb-4 ehp-section" id="ehp-why">
            <h5 class="mb-1">Why join (the row of tiles)</h5>
            <p class="ehp-hint">Up to 12 tiles. Remove them all to hide the section.</p>
            <div class="mb-3">
              <label class="form-label fw-semibold small">Heading</label>
              <input type="text" name="{{ $name('content.why_title') }}" maxlength="120" value="{{ $v('why_title') }}" class="form-control form-control-sm @error('content.why_title') is-invalid @enderror">
              @error('content.why_title')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            @include('backend.admin.education-hub-pages.partials.repeater', ['type' => 'why', 'items' => $c['why'] ?? [], 'max' => 12, 'add' => 'Add a tile'])
          </section>

          {{-- ======== Collaborate with us ======== --}}
          <section class="chart-card p-3 p-lg-4 mb-4 ehp-section" id="ehp-collab">
            <h5 class="mb-1">"Collaborate with Us" box</h5>
            <p class="ehp-hint">Leave its title and points empty to hide the box.</p>
            <div class="row g-3">
              <div class="col-md-3">
                <label class="form-label fw-semibold small">Label</label>
                <input type="text" name="{{ $name('content.collab.label') }}" maxlength="40" value="{{ $v('collab.label') }}" class="form-control form-control-sm @error('content.collab.label') is-invalid @enderror" placeholder="Collaborate">
              </div>
              <div class="col-md-3">
                <label class="form-label fw-semibold small">Label, 2nd line</label>
                <input type="text" name="{{ $name('content.collab.label_accent') }}" maxlength="40" value="{{ $v('collab.label_accent') }}" class="form-control form-control-sm @error('content.collab.label_accent') is-invalid @enderror" placeholder="with Us">
              </div>
              <div class="col-md-6">
                <label class="form-label fw-semibold small">Title</label>
                <input type="text" name="{{ $name('content.collab.title') }}" maxlength="160" value="{{ $v('collab.title') }}" class="form-control form-control-sm @error('content.collab.title') is-invalid @enderror">
                @error('content.collab.title')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>
              <div class="col-md-12">
                <label class="form-label fw-semibold small">Intro</label>
                <input type="text" name="{{ $name('content.collab.intro') }}" maxlength="300" value="{{ $v('collab.intro') }}" class="form-control form-control-sm @error('content.collab.intro') is-invalid @enderror">
              </div>
              <div class="col-md-12">
                <label class="form-label fw-semibold small">Points <span class="text-secondary fw-normal">(one per line, each with a tick)</span></label>
                <textarea name="{{ $name('content.collab.items') }}" rows="4" maxlength="2000" class="form-control form-control-sm @error('content.collab.items') is-invalid @enderror">{{ $lines($v('collab.items')) }}</textarea>
                @error('content.collab.items')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>
            </div>
          </section>

          {{-- ======== Panels ======== --}}
          <section class="chart-card p-3 p-lg-4 mb-4 ehp-section" id="ehp-panels">
            <h5 class="mb-1">Panels</h5>
            <p class="ehp-hint">Boxes side by side with a list of points and a button, like the institutions' "Institutional Listing". Up to 4.</p>
            @include('backend.admin.education-hub-pages.partials.repeater', ['type' => 'panels', 'items' => $c['panels'] ?? [], 'max' => 4, 'add' => 'Add a panel'])
          </section>

          {{-- ======== Sign-up buttons ======== --}}
          <section class="chart-card p-3 p-lg-4 mb-4 ehp-section" id="ehp-cta">
            <h5 class="mb-1">Sign-up buttons</h5>
            <p class="ehp-hint">The big button and the one beside it. Leave a button's text empty to hide it.</p>
            <p class="small fw-semibold text-secondary mb-1">Main button</p>
            @include('backend.admin.education-hub-pages.partials.button-fields', ['base' => 'content.cta.primary', 'button' => $c['cta']['primary'] ?? []])
            <hr>
            <p class="small fw-semibold text-secondary mb-1">Second button</p>
            @include('backend.admin.education-hub-pages.partials.button-fields', ['base' => 'content.cta.secondary', 'button' => $c['cta']['secondary'] ?? []])
          </section>

          {{-- ======== Video and help ======== --}}
          <section class="chart-card p-3 p-lg-4 mb-4 ehp-section" id="ehp-media">
            <h5 class="mb-1">Video and "Need help?" box</h5>
            <p class="ehp-hint">With no video link the card says "Coming soon". Leave a title empty to hide that box.</p>
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label fw-semibold small">Video title</label>
                <input type="text" name="{{ $name('content.video.title') }}" maxlength="160" value="{{ $v('video.title') }}" class="form-control form-control-sm @error('content.video.title') is-invalid @enderror">
                @error('content.video.title')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>
              <div class="col-md-6">
                <label class="form-label fw-semibold small">Video link <span class="text-secondary fw-normal">(e.g. YouTube)</span></label>
                <input type="url" name="{{ $name('content.video.url') }}" maxlength="500" value="{{ $v('video.url') }}" class="form-control form-control-sm @error('content.video.url') is-invalid @enderror" placeholder="https://www.youtube.com/watch?v=…">
                @error('content.video.url')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>
              <div class="col-md-6">
                <label class="form-label fw-semibold small">Help box title</label>
                <input type="text" name="{{ $name('content.help.title') }}" maxlength="120" value="{{ $v('help.title') }}" class="form-control form-control-sm @error('content.help.title') is-invalid @enderror">
                @error('content.help.title')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>
              <div class="col-md-6">
                <label class="form-label fw-semibold small">Button text</label>
                <input type="text" name="{{ $name('content.help.button') }}" maxlength="40" value="{{ $v('help.button') }}" class="form-control form-control-sm @error('content.help.button') is-invalid @enderror" placeholder="Contact Us">
              </div>
              <div class="col-md-12">
                <label class="form-label fw-semibold small">Help box text</label>
                <input type="text" name="{{ $name('content.help.text') }}" maxlength="300" value="{{ $v('help.text') }}" class="form-control form-control-sm @error('content.help.text') is-invalid @enderror">
              </div>
              <div class="col-md-12">
                <label class="form-label fw-semibold small">Email subject <span class="text-secondary fw-normal">(when they email from the contact window)</span></label>
                <input type="text" name="{{ $name('content.help.subject') }}" maxlength="200" value="{{ $v('help.subject') }}" class="form-control form-control-sm @error('content.help.subject') is-invalid @enderror">
              </div>
            </div>
          </section>

          {{-- ======== Quick links ======== --}}
          <section class="chart-card p-3 p-lg-4 mb-4 ehp-section" id="ehp-quick">
            <h5 class="mb-1">Quick links</h5>
            <p class="ehp-hint">Up to 8 tiles in one row. Remove them all to hide the section.</p>
            <div class="mb-3">
              <label class="form-label fw-semibold small">Heading</label>
              <input type="text" name="{{ $name('content.quick_title') }}" maxlength="120" value="{{ $v('quick_title') }}" class="form-control form-control-sm @error('content.quick_title') is-invalid @enderror">
            </div>
            @include('backend.admin.education-hub-pages.partials.repeater', ['type' => 'quick', 'items' => $c['quick'] ?? [], 'max' => 8, 'add' => 'Add a quick link'])
          </section>

          {{-- ======== FAQs ======== --}}
          <section class="chart-card p-3 p-lg-4 mb-4 ehp-section" id="ehp-faqs">
            <h5 class="mb-1">Questions (FAQs)</h5>
            <p class="ehp-hint">Up to 20. Remove them all to hide the section (then point no link at "the FAQs").</p>
            <div class="mb-3">
              <label class="form-label fw-semibold small">Heading</label>
              <input type="text" name="{{ $name('content.faqs_title') }}" maxlength="120" value="{{ $v('faqs_title') }}" class="form-control form-control-sm @error('content.faqs_title') is-invalid @enderror" placeholder="Frequently Asked Questions">
            </div>
            @include('backend.admin.education-hub-pages.partials.repeater', ['type' => 'faqs', 'items' => $c['faqs'] ?? [], 'max' => 20, 'add' => 'Add a question'])
          </section>

          {{-- ======== Search engines ======== --}}
          <section class="chart-card p-3 p-lg-4 mb-4 ehp-section" id="ehp-seo">
            <h5 class="mb-1">Search engines (Google)</h5>
            <div class="row g-3">
              <div class="col-md-12">
                <label class="form-label fw-semibold small">Page title <span class="text-secondary fw-normal">("| Education Hub | SoilnWater" is added)</span> <span class="text-danger">*</span></label>
                <input type="text" name="{{ $name('content.meta_title') }}" maxlength="120" required value="{{ $v('meta_title') }}" class="form-control form-control-sm @error('content.meta_title') is-invalid @enderror">
                @error('content.meta_title')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>
              <div class="col-md-12">
                <label class="form-label fw-semibold small">Description</label>
                <textarea name="{{ $name('content.meta_description') }}" rows="2" maxlength="300" class="form-control form-control-sm @error('content.meta_description') is-invalid @enderror">{{ $v('meta_description') }}</textarea>
                @error('content.meta_description')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>
            </div>
          </section>
        </div>

        <div class="col-xl-3 d-none d-xl-block">
          <div class="chart-card p-3 ehp-toc position-sticky" style="top: 90px;">
            <p class="small fw-bold text-secondary mb-1">On this page</p>
            <a href="#ehp-card">Card on the Education Hub</a>
            <a href="#ehp-hero">Top of the page</a>
            <a href="#ehp-why">Why join</a>
            <a href="#ehp-collab">Collaborate with Us</a>
            <a href="#ehp-panels">Panels</a>
            <a href="#ehp-cta">Sign-up buttons</a>
            <a href="#ehp-media">Video and help</a>
            <a href="#ehp-quick">Quick links</a>
            <a href="#ehp-faqs">Questions</a>
            <a href="#ehp-seo">Search engines</a>
          </div>
        </div>
      </div>
    @endif

    <div class="ehp-save d-flex flex-wrap align-items-center gap-2">
      <button type="submit" class="btn btn-success"><i class="fa-solid fa-floppy-disk me-1"></i> Save changes</button>
      @if ($row)
        <button type="submit" form="ehpReset" class="btn btn-outline-secondary"><i class="fa-solid fa-rotate-left me-1"></i> Restore the built-in content</button>
        <span class="small text-secondary">Last saved {{ $row->updated_at?->format('d M Y, h:i A') }}</span>
      @endif
    </div>
  </form>

  @if ($row)
    <form method="POST" action="{{ route('admin.education-hub-pages.reset', $key) }}" id="ehpReset"
          onsubmit="return confirm('Throw away all your changes on this tab and bring back the built-in content{{ $common ? '' : ' and photo' }}?');">
      @csrf
      @method('DELETE')
    </form>
  @endif
</div>
@endsection

@push('scripts')
<script>
(function () {
  var form = document.getElementById('ehpForm');
  if (!form) return;
  var counter = 0;

  // "Opens": the address or the email subject, when one is needed
  function syncLink(select) {
    var wrap = select.closest('.js-link-wrap');
    var box = wrap.querySelector('.js-link-value');
    var label = wrap.querySelector('.js-link-value-label');
    var input = box.querySelector('input');
    var type = select.value;
    box.hidden = !(type === 'url' || type === 'contact');
    if (type === 'url') {
      label.textContent = 'Address';
      input.placeholder = 'https://… or /a-page';
    } else if (type === 'contact') {
      label.textContent = 'Email subject';
      input.placeholder = 'Education Hub: …';
    }
  }

  function numberRows(rep) {
    rep.querySelectorAll(':scope > .js-rep-list > .js-rep-row').forEach(function (row, index) {
      var num = row.querySelector('.js-rep-num');
      if (num) num.textContent = index + 1;
    });
    var list = rep.querySelector('.js-rep-list');
    var add = rep.querySelector('[data-rep-add]');
    if (add) add.disabled = list.children.length >= parseInt(rep.dataset.max || '99', 10);
    var empty = rep.querySelector('.js-rep-empty');
    if (empty) empty.hidden = list.children.length > 0;
  }

  form.querySelectorAll('.js-link').forEach(syncLink);
  form.querySelectorAll('.js-rep').forEach(numberRows);

  form.addEventListener('change', function (event) {
    if (event.target.matches('.js-link')) syncLink(event.target);
  });

  // the icon's preview, as it is typed
  form.addEventListener('input', function (event) {
    if (!event.target.matches('.js-icon')) return;
    var preview = event.target.closest('.input-group').querySelector('.ehp-icon-preview i');
    var value = event.target.value.trim();
    preview.className = 'fa-solid ' + (/^fa-[a-z0-9-]+$/.test(value) ? value : '');
  });

  // the chosen photo, before it is saved
  var photo = document.getElementById('ehpPhoto');
  if (photo) {
    photo.addEventListener('change', function () {
      var file = photo.files && photo.files[0];
      var preview = document.querySelector('.js-photo-preview');
      if (file && preview) preview.src = URL.createObjectURL(file);
    });
  }

  form.addEventListener('click', function (event) {
    var add = event.target.closest('[data-rep-add]');
    if (add) {
      var rep = add.closest('.js-rep');
      var list = rep.querySelector('.js-rep-list');
      var html = rep.querySelector('template').innerHTML.replace(/__i__/g, 'n' + Date.now() + (counter++));
      list.insertAdjacentHTML('beforeend', html);
      var row = list.lastElementChild;
      row.querySelectorAll('.js-link').forEach(syncLink);
      numberRows(rep);
      var first = row.querySelector('input, textarea');
      if (first) first.focus();
      return;
    }

    var remove = event.target.closest('[data-rep-remove]');
    if (remove) {
      if (!confirm('Remove this item?')) return;
      var removed = remove.closest('.js-rep-row');
      var from = removed.closest('.js-rep');
      removed.remove();
      numberRows(from);
      return;
    }

    var move = event.target.closest('[data-rep-move]');
    if (move) {
      var item = move.closest('.js-rep-row');
      if (move.dataset.repMove === 'up' && item.previousElementSibling) {
        item.parentNode.insertBefore(item, item.previousElementSibling);
      } else if (move.dataset.repMove === 'down' && item.nextElementSibling) {
        item.parentNode.insertBefore(item.nextElementSibling, item);
      }
      numberRows(item.closest('.js-rep'));
    }
  });

  // the first field with a problem, in view
  var invalid = form.querySelector('.is-invalid');
  if (invalid) {
    invalid.scrollIntoView({ block: 'center' });
  }
})();
</script>
@endpush
