@php
  $isCity = !empty($city);
  $cName = $isCity ? (is_object($city) ? $city->name : ucfirst($city)) : 'CityIcons';
  $cSlug = $isCity ? (is_object($city) ? $city->slug : strtolower($city)) : null;
  $brandsUrl = $isCity ? url('/' . $cSlug . '/featured-brands') : url('/featured-brands');
  $privacyUrl = $isCity ? url('/' . $cSlug . '/policies/privacy') : url('/policies/privacy');
@endphp

<x-layouts.app :title="'Nominate a Story — ' . ($isCity ? $cName . ' Icons' : 'CityIcons Network') . ' · CITYICONS'" :city="$city ?? null" :darkTheme="$isCity" :transparentHeader="$isCity">

  @if($isCity)
    <x-city-header :city="$city" active="nominate" />
  @endif

  <main style="padding: 40px 0 80px;">
    <div class="{{ $isCity ? 'rm-container' : 'vogue-container' }}">

      @if($isCity)
        <div class="rm-page-header">
          <h1 class="rm-page-header-title">Nominate a Story for {{ $cName }}</h1>
          <p class="rm-page-header-sub">Help us discover people worth documenting.</p>
          <p class="rm-page-header-desc">
            You may nominate yourself or another individual for editorial consideration by {{ $cName }} Icons. Nominations are reviewed based on city connection, body of work, verifiable achievement, contribution and lasting relevance.
          </p>
        </div>
      @else
        <div class="editorial-page-header">
          <div class="editorial-page-header__top" style="justify-content:flex-end;">
            <a href="{{ url('/') }}" style="font-size:0.75rem; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; text-decoration:underline;">
              &larr; Back to All-India Home
            </a>
          </div>
          <h1 class="editorial-page-header__title">Nominate a Story</h1>
          <p class="editorial-page-header__dek">
            Nominate yourself or another individual across any CityIcons edition. Every nomination is reviewed independently based on verifiable achievement and civic relevance.
          </p>
        </div>
      @endif

      @if(session('success'))
        <div style="background:{{ $isCity ? '#1b3d22' : '#eef7ef' }}; border:1px solid {{ $isCity ? '#2e7d32' : '#4caf50' }}; color:{{ $isCity ? '#a5d6a7' : '#1b5e20' }}; padding:16px 24px; border-radius:4px; margin-bottom:24px; font-size:0.95rem; font-weight:600;">
          {{ session('success') }}
        </div>
      @endif

      @if($errors->any())
        <div style="background:{{ $isCity ? '#3d1c1f' : '#fdf2f2' }}; border:1px solid var(--vogue-red); color:{{ $isCity ? '#fca5a5' : '#991b1b' }}; padding:16px 24px; border-radius:4px; margin-bottom:24px; font-size:0.9rem;">
          <strong style="display:block; margin-bottom:8px;">Please review the required fields below:</strong>
          <ul style="margin:0 0 0 20px; line-height:1.6;">
            @foreach($errors->all() as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
        </div>
      @endif

      <div class="editorial-split-2col">

        <!-- Nomination Form -->
        <div class="editorial-light-card">
          <form action="{{ url('/nominate') }}" method="POST" enctype="multipart/form-data">
            @csrf

            <h3 style="font-size:0.75rem; font-weight:700; letter-spacing:0.1em; text-transform:uppercase; margin-bottom:16px; border-bottom:1px solid {{ $isCity ? 'var(--border-dark)' : 'var(--vogue-border)' }}; padding-bottom:8px;">
              1. Nominee Information
            </h3>

            <div class="editorial-form-2col">
              <div>
                <label class="editorial-form-label" for="nominee_name">Nominee's Full Name *</label>
                <input id="nominee_name" type="text" name="nominee_name" value="{{ old('nominee_name') }}" required class="editorial-form-input">
              </div>
              <div>
                <label class="editorial-form-label" for="public_name">Preferred Public Name</label>
                <input id="public_name" type="text" name="public_name" value="{{ old('public_name') }}" class="editorial-form-input">
              </div>
            </div>

            <div class="editorial-form-2col">
              <div>
                <label class="editorial-form-label" for="profession">Profession / Current Designation *</label>
                <input id="profession" type="text" name="profession" value="{{ old('profession') }}" required class="editorial-form-input">
              </div>
              <div>
                <label class="editorial-form-label" for="city_connection">City Connection *</label>
                <input id="city_connection" type="text" name="city_connection" value="{{ old('city_connection', $isCity ? $cName : '') }}" placeholder="{{ $isCity ? $cName : 'Bhavnagar, Mumbai, Ahmedabad' }}" required class="editorial-form-input">
              </div>
            </div>

            <div style="margin-bottom:16px;">
              @php
                $dynamicCatOptions = \App\Models\Category::where('is_active', true)
                    ->when($isCity && is_object($city), fn ($q) => $q->forCity($city->id), fn ($q) => $q->whereNull('city_id'))
                    ->orderBy('name')
                    ->pluck('name')
                    ->unique()
                    ->values();
                $catOptions = $dynamicCatOptions->isNotEmpty()
                    ? $dynamicCatOptions
                    : collect(['Business', 'Arts & Culture', 'Education', 'Healthcare', 'Sports', 'Public Service', 'Innovation & Tech', 'Social Impact']);
              @endphp
              <label class="editorial-form-label" for="category">Category or Field *</label>
              <select id="category" name="category" required class="editorial-form-select">
                <option value="">Select Category</option>
                @foreach($catOptions as $catOption)
                  <option value="{{ $catOption }}" {{ old('category') === $catOption ? 'selected' : '' }}>{{ $catOption }}</option>
                @endforeach
              </select>
            </div>

            <div style="margin-bottom:16px;">
              <label class="editorial-form-label" for="about_nominee">About the Nominee *</label>
              <textarea id="about_nominee" name="about_nominee" rows="4" required class="editorial-form-textarea">{{ old('about_nominee') }}</textarea>
            </div>

            <div style="margin-bottom:16px;">
              <label class="editorial-form-label" for="achievements">Key Achievements *</label>
              <textarea id="achievements" name="achievements" rows="3" required class="editorial-form-textarea">{{ old('achievements') }}</textarea>
            </div>

            <div class="editorial-form-2col">
              <div>
                <label class="editorial-form-label" for="supporting_links">Supporting Links</label>
                <input id="supporting_links" type="text" name="supporting_links" value="{{ old('supporting_links') }}" placeholder="News articles, publications, awards" class="editorial-form-input">
              </div>
              <div>
                <label class="editorial-form-label" for="profile_link">Official Website or Social Profile</label>
                <input id="profile_link" type="text" name="profile_link" value="{{ old('profile_link') }}" class="editorial-form-input">
              </div>
            </div>

            <div style="margin-bottom:16px;">
              <label class="editorial-form-label" for="documents">Supporting Document or Portrait (Optional, PDF/JPG/PNG max 5MB)</label>
              <input id="documents" type="file" name="documents" accept=".pdf,.jpg,.jpeg,.png,.webp" class="editorial-form-input">
            </div>

            <div style="margin-bottom:24px;">
              <label class="editorial-form-label" for="why_documented">Why should this story be documented? *</label>
              <textarea id="why_documented" name="why_documented" rows="3" required class="editorial-form-textarea">{{ old('why_documented') }}</textarea>
            </div>

            <h3 style="font-size:0.75rem; font-weight:700; letter-spacing:0.1em; text-transform:uppercase; margin-bottom:16px; border-bottom:1px solid {{ $isCity ? 'var(--border-dark)' : 'var(--vogue-border)' }}; padding-bottom:8px;">
              2. Nominator Details
            </h3>

            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(190px, 1fr)); gap:16px; margin-bottom:24px;">
              <div>
                <label class="editorial-form-label" for="nominator_name">Nominator's Name *</label>
                <input id="nominator_name" type="text" name="nominator_name" value="{{ old('nominator_name') }}" required class="editorial-form-input">
              </div>
              <div>
                <label class="editorial-form-label" for="email">Email Address *</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required class="editorial-form-input">
              </div>
              <div>
                <label class="editorial-form-label" for="phone">Contact Number *</label>
                <input id="phone" type="tel" name="phone" value="{{ old('phone') }}" required class="editorial-form-input">
              </div>
            </div>

            <h3 style="font-size:0.75rem; font-weight:700; letter-spacing:0.1em; text-transform:uppercase; margin-bottom:12px;">
              3. Consent &amp; Confirmations
            </h3>

            <div class="editorial-light-panel" style="padding:20px; margin-bottom:24px; font-size:0.875rem; line-height:1.65;">
              <label style="display:flex; align-items:flex-start; gap:12px; margin-bottom:12px; cursor:pointer;">
                <input type="checkbox" name="confirm_accurate" value="1" {{ old('confirm_accurate') ? 'checked' : '' }} required style="margin-top:4px;">
                <span>I confirm that the submitted information is accurate to the best of my knowledge. *</span>
              </label>

              <label style="display:flex; align-items:flex-start; gap:12px; margin-bottom:12px; cursor:pointer;">
                <input type="checkbox" name="confirm_permission" value="1" {{ old('confirm_permission') ? 'checked' : '' }} required style="margin-top:4px;">
                <span>I confirm that I have permission to submit the supporting material. *</span>
              </label>

              <label style="display:flex; align-items:flex-start; gap:12px; margin-bottom:12px; cursor:pointer;">
                <input type="checkbox" name="confirm_editorial" value="1" {{ old('confirm_editorial') ? 'checked' : '' }} required style="margin-top:4px;">
                <span>I consent to the use of this information for editorial review. *</span>
              </label>

              <label style="display:flex; align-items:flex-start; gap:12px; margin-bottom:12px; cursor:pointer;">
                <input type="checkbox" name="confirm_privacy" value="1" {{ old('confirm_privacy') ? 'checked' : '' }} required style="margin-top:4px;">
                <span>I agree to the <a href="{{ $privacyUrl }}" target="_blank" style="text-decoration:underline; font-weight:600;">Privacy Policy</a> and editorial verification process. *</span>
              </label>

              <label style="display:flex; align-items:flex-start; gap:12px; margin-bottom:0; cursor:pointer;">
                <input type="checkbox" name="opt_newsletter" value="1" {{ old('opt_newsletter') ? 'checked' : '' }} style="margin-top:4px;">
                <span>Receive occasional editorial updates from CityIcons (optional).</span>
              </label>
            </div>

            <button type="submit" class="vogue-btn-red" style="width:100%; padding:16px; border-radius:4px;">
              Submit Nomination
            </button>
          </form>
        </div>

        <!-- Sidebar Notice -->
        <aside style="display:flex; flex-direction:column; gap:24px;">
          <div class="editorial-light-panel">
            <h3 style="font-family:{{ $isCity ? 'var(--font-sans)' : 'var(--font-didot)' }}; font-size:1.35rem; font-weight:{{ $isCity ? '700' : '500' }}; margin-bottom:12px;">
              Important Notice
            </h3>
            <p style="font-size:0.9rem; line-height:1.65; color:{{ $isCity ? 'var(--text-muted)' : 'var(--vogue-muted)' }}; margin-bottom:12px;">
              CityIcons retains complete editorial independence over selection, category, framing, presentation and publication timing.
            </p>
            <p style="font-size:0.9rem; line-height:1.65; color:{{ $isCity ? 'var(--text-muted)' : 'var(--vogue-muted)' }}; margin-bottom:12px;">
              A nomination is a starting point, not a guarantee of publication.
            </p>
            <p style="font-size:0.9rem; line-height:1.65; color:{{ $isCity ? 'var(--text-muted)' : 'var(--vogue-muted)' }}; margin-bottom:0;">
              Commercial profiles are handled separately through our <a href="{{ $brandsUrl }}" style="text-decoration:underline; font-weight:700;">Featured Brands</a> desk.
            </p>
          </div>

          <div class="editorial-light-panel">
            <h4 style="font-size:0.75rem; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; margin-bottom:8px;">
              Need Assistance?
            </h4>
            <p style="font-size:0.875rem; color:{{ $isCity ? 'var(--text-muted)' : 'var(--vogue-muted)' }}; line-height:1.6; margin:0;">
              For inquiries regarding the nomination process or editorial criteria, write to:<br>
              <a href="mailto:editorial@cityicons.in" style="font-weight:700; text-decoration:underline;">editorial@cityicons.in</a>
            </p>
          </div>
        </aside>

      </div>

    </div>
  </main>

</x-layouts.app>
