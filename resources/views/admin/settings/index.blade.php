@extends('layouts.admin')

@section('header_title', 'Site, Design & Homepage Controls')

@section('content')

  @php
    $activeTab = old('active_tab', request('tab', 'pages-copy'));
    $validTabs = ['pages-copy', 'brand', 'nav-theme', 'homepage', 'footer', 'alerts'];
    if (!in_array($activeTab, $validTabs, true)) {
      $activeTab = 'pages-copy';
    }
  @endphp

  <div style="max-width:1000px;" data-admin-tabs>
    <form action="{{ route('admin.settings.update') }}" method="POST" enctype="multipart/form-data">
      @csrf
      <input type="hidden" name="home_cities_submitted" value="1">
      <input type="hidden" name="header_footer_controls_submitted" value="1">
      <input type="hidden" name="active_tab" value="{{ $activeTab }}">

      <div class="admin-tabs" role="tablist" aria-label="Settings Sections">
        <button type="button" role="tab" aria-selected="{{ $activeTab === 'pages-copy' ? 'true' : 'false' }}" class="admin-tab-btn {{ $activeTab === 'pages-copy' ? 'is-active' : '' }}" data-tab-target="pages-copy">About, Contact &amp; Advertise</button>
        <button type="button" role="tab" aria-selected="{{ $activeTab === 'brand' ? 'true' : 'false' }}" class="admin-tab-btn {{ $activeTab === 'brand' ? 'is-active' : '' }}" data-tab-target="brand">Brand &amp; Header</button>
        <button type="button" role="tab" aria-selected="{{ $activeTab === 'nav-theme' ? 'true' : 'false' }}" class="admin-tab-btn {{ $activeTab === 'nav-theme' ? 'is-active' : '' }}" data-tab-target="nav-theme">Fullscreen Nav Theme</button>
        <button type="button" role="tab" aria-selected="{{ $activeTab === 'homepage' ? 'true' : 'false' }}" class="admin-tab-btn {{ $activeTab === 'homepage' ? 'is-active' : '' }}" data-tab-target="homepage">Homepage &amp; Cities</button>
        <button type="button" role="tab" aria-selected="{{ $activeTab === 'footer' ? 'true' : 'false' }}" class="admin-tab-btn {{ $activeTab === 'footer' ? 'is-active' : '' }}" data-tab-target="footer">Footer &amp; Buttons</button>
        <button type="button" role="tab" aria-selected="{{ $activeTab === 'alerts' ? 'true' : 'false' }}" class="admin-tab-btn {{ $activeTab === 'alerts' ? 'is-active' : '' }}" data-tab-target="alerts">Notifications &amp; Analytics</button>
      </div>

      <!-- Tab 1 (Primary): Brand & Header (also toggled) -->
      <div class="admin-tab-panel" data-tab-panel="brand">
        <div class="card">
          <h2 class="card-title" style="margin-bottom:20px;">
            <i class="fa-solid fa-flag" style="color:var(--primary); margin-right:8px;"></i> Brand Identity &amp; Top Header
          </h2>

          <div class="admin-grid-2">
            <div class="form-group">
              <label class="form-label" for="site_name">Site Brand Name *</label>
              <input type="text" id="site_name" name="site_name" value="{{ old('site_name', $settings['site_name'] ?? 'CITYICONS') }}" required class="form-control" style="font-weight:700;">
            </div>
            <div class="form-group">
              <label class="form-label" for="tagline">Official Tagline</label>
              <input type="text" id="tagline" name="tagline" value="{{ old('tagline', $settings['tagline'] ?? "India's City Magazine") }}" class="form-control">
            </div>
          </div>

          <div class="admin-grid-2">
            <div class="form-group">
              <label class="form-label" for="header_subscribe_label">Header Subscribe Button Text *</label>
              <input type="text" id="header_subscribe_label" name="header_subscribe_label" value="{{ old('header_subscribe_label', $settings['header_subscribe_label'] ?? 'Subscribe') }}" class="form-control">
            </div>
            <div class="form-group" style="display:flex; flex-direction:column; gap:10px; padding-top:20px;">
              <label style="display:flex; align-items:center; gap:10px; cursor:pointer;">
                <input type="checkbox" name="header_show_subscribe" value="1" {{ ($settings['header_show_subscribe'] ?? '1') === '1' ? 'checked' : '' }} style="accent-color:var(--primary); width:18px; height:18px;">
                <strong style="font-size:13px;">Show Subscribe CTA Button in Top Header</strong>
              </label>
              <label style="display:flex; align-items:center; gap:10px; cursor:pointer;">
                <input type="checkbox" name="header_show_search" value="1" {{ ($settings['header_show_search'] ?? '1') === '1' ? 'checked' : '' }} style="accent-color:var(--primary); width:18px; height:18px;">
                <strong style="font-size:13px;">Show Search Icon in Top Header</strong>
              </label>
            </div>
          </div>

          <div class="admin-grid-2" style="border-top:1px solid var(--border-color); padding-top:16px; margin-top:8px;">
            <div>
              <x-admin.image-upload
                name="site_logo_light_file"
                removeName="remove_site_logo_light"
                label="Header Light-Canvas Logo (Optional Override)"
                :currentImage="!empty($settings['site_logo_light']) ? $settings['site_logo_light'] : null"
                previewFit="contain"
                helper="Replaces default dark ink masthead logo on white National pages (max 2 MB; empty margins are trimmed automatically)."
              />
            </div>
            <div>
              <x-admin.image-upload
                name="site_logo_dark_file"
                removeName="remove_site_logo_dark"
                label="Dark Canvas / Footer Logo (Optional Override)"
                :currentImage="!empty($settings['site_logo_dark']) ? $settings['site_logo_dark'] : null"
                previewFit="contain"
                previewBg="dark"
                helper="Automatically cropped to full size and converted to crisp white for Footer and Dark Drawer (max 2 MB)."
              />
            </div>
          </div>
        </div>
      </div>

      <!-- Tab 2: Fullscreen Navigation Theme -->
      <div class="admin-tab-panel" data-tab-panel="nav-theme">
        <div class="card">
          <h2 class="card-title" style="margin-bottom:20px;">
            <i class="fa-solid fa-palette" style="color:var(--primary); margin-right:8px;"></i> Fullscreen Navigation Slidebar Theme
          </h2>

          <div class="admin-grid-2">
            <div class="form-group">
              <label class="form-label" for="nav_theme_tone">Background Theme Tone</label>
              <select id="nav_theme_tone" name="nav_theme_tone" class="form-control">
                <option value="black" {{ ($settings['nav_theme_tone'] ?? 'black') === 'black' ? 'selected' : '' }}>Deep Editorial Black (#111113)</option>
                <option value="gray" {{ ($settings['nav_theme_tone'] ?? 'black') === 'gray' ? 'selected' : '' }}>Charcoal Gray (#1d1e22)</option>
              </select>
            </div>

            <div class="form-group">
              <label class="form-label" for="nav_accent_color">Navigation Accent Color</label>
              <input type="color" id="nav_accent_color" name="nav_accent_color" value="{{ old('nav_accent_color', $settings['nav_accent_color'] ?? '#B51622') }}" class="form-control" style="height:42px; padding:4px; max-width:120px;">
            </div>
          </div>

          <div class="admin-grid-2">
            <div class="form-group">
              <label class="form-label" for="nav_follow_handle">Left Column Follow Handle</label>
              <input type="text" id="nav_follow_handle" name="nav_follow_handle" value="{{ old('nav_follow_handle', $settings['nav_follow_handle'] ?? '@cityicons.in') }}" class="form-control">
            </div>

            <div class="form-group">
              <label class="form-label" for="nav_cities_box_title">Bottom Cities Button Label</label>
              <input type="text" id="nav_cities_box_title" name="nav_cities_box_title" value="{{ old('nav_cities_box_title', $settings['nav_cities_box_title'] ?? 'Explore Cities') }}" class="form-control">
            </div>
          </div>

          <div class="admin-grid-2">
            <label style="display:flex; align-items:center; gap:10px; cursor:pointer;">
              <input type="checkbox" name="nav_show_search" value="1" {{ ($settings['nav_show_search'] ?? '1') === '1' ? 'checked' : '' }} style="accent-color:var(--primary); width:18px; height:18px;">
              <span style="font-size:13px; font-weight:600;">Show Bottom Search Input in Fullscreen Nav</span>
            </label>

            <label style="display:flex; align-items:center; gap:10px; cursor:pointer;">
              <input type="checkbox" name="nav_show_cities_box" value="1" {{ ($settings['nav_show_cities_box'] ?? '1') === '1' ? 'checked' : '' }} style="accent-color:var(--primary); width:18px; height:18px;">
              <span style="font-size:13px; font-weight:600;">Show Bottom Cities Box in Fullscreen Nav</span>
            </label>
          </div>
        </div>
      </div>

      <!-- Tab 3: Landing Page Sections & Cities Builder -->
      <div class="admin-tab-panel" data-tab-panel="homepage">
        <div class="card">
          <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:18px;">
            <h2 class="card-title" style="margin:0;">
              <i class="fa-solid fa-house" style="color:var(--primary); margin-right:8px;"></i> Landing Page Hero &amp; Multi-City Showcases
            </h2>
            <a href="{{ route('admin.homepage.index') }}" class="btn btn-primary btn-sm">
              <i class="fa-solid fa-table-cells-large"></i> Open Full Homepage Section Builder &rarr;
            </a>
          </div>

          <div class="admin-grid-3" style="display:grid; grid-template-columns:1fr 1fr 180px; gap:12px;">
            <div class="form-group">
              <label class="form-label" for="hero_headline">Fallback Hero Headline</label>
              <input type="text" id="hero_headline" name="hero_headline" value="{{ old('hero_headline', $settings['hero_headline'] ?? 'Stories, People & Cities Across India.') }}" class="form-control">
            </div>
            <div class="form-group">
              <label class="form-label" for="hero_tagline">Fallback Hero Subline</label>
              <input type="text" id="hero_tagline" name="hero_tagline" value="{{ old('hero_tagline', $settings['hero_tagline'] ?? ($settings['hero_subline'] ?? '')) }}" class="form-control">
            </div>
            <div class="form-group">
              <label class="form-label" for="home_cities_limit">Stories Per City Block</label>
              <input type="number" id="home_cities_limit" name="home_cities_limit" min="3" max="12" value="{{ old('home_cities_limit', $settings['home_cities_limit'] ?? 7) }}" class="form-control">
            </div>
          </div>

          <div style="border-top:1px solid var(--border-color); padding-top:18px; margin-bottom:24px;">
            <h3 style="font-size:13px; font-weight:800; text-transform:uppercase; margin-bottom:10px;">
              Landing Page Section Order &amp; Visibility
            </h3>
            <div class="table-responsive">
              <table class="admin-table">
                <thead>
                  <tr>
                    <th style="width:70px;">Show</th>
                    <th style="width:90px;">Order</th>
                    <th>Section Block</th>
                    <th>Display Heading &amp; Source</th>
                  </tr>
                </thead>
                <tbody>
                  @foreach($landingSections ?? [] as $lSec)
                    @php $lKey = $lSec['key']; @endphp
                    <tr>
                      <td>
                        <input type="checkbox" name="landing_sections[{{ $lKey }}][enabled]" value="1" {{ ($lSec['enabled'] ?? true) ? 'checked' : '' }} style="accent-color:var(--primary); width:18px; height:18px;">
                      </td>
                      <td>
                        <input type="number" name="landing_sections[{{ $lKey }}][order]" value="{{ $lSec['order'] ?? 1 }}" min="1" max="20" class="form-control" style="padding:6px 10px;">
                      </td>
                      <td>
                        <strong style="font-size:13px;">{{ $lSec['admin_label'] }}</strong>
                      </td>
                      <td>
                        <input type="text" name="landing_sections[{{ $lKey }}][title]" value="{{ $lSec['title'] ?? '' }}" class="form-control" style="padding:6px 10px; font-weight:600; margin-bottom:6px;">
                      </td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
          </div>

          <div style="border-top:1px solid var(--border-color); padding-top:16px;">
            <h3 style="font-size:13px; font-weight:800; text-transform:uppercase; margin-bottom:6px;">
              Landing Page Cities (Select 1, 2 or Multiple Cities)
            </h3>
            <p class="form-text" style="margin-bottom:12px;">
              Check whichever cities should have their own showcase section on the All-India landing page, and set their exact order and layout.
            </p>
            <div class="table-responsive">
              <table class="admin-table">
                <thead>
                  <tr>
                    <th style="width:70px;">Show</th>
                    <th>City Edition</th>
                    <th style="width:110px;">Order</th>
                    <th>Section Layout</th>
                  </tr>
                </thead>
                <tbody>
                  @foreach($cities as $city)
                    <tr>
                      <td>
                        <input type="checkbox" name="home_city_ids[]" value="{{ $city->id }}" {{ $city->show_on_home ? 'checked' : '' }} style="accent-color:var(--primary); width:17px; height:17px;">
                      </td>
                      <td><strong>{{ $city->name }}</strong> ({{ $city->state }})</td>
                      <td>
                        <input type="number" name="city_home_orders[{{ $city->id }}]" value="{{ $city->home_sort_order ?? 0 }}" min="0" class="form-control" style="padding:6px 10px;">
                      </td>
                      <td>
                        <select name="city_home_layouts[{{ $city->id }}]" class="form-control" style="max-width:220px; padding:6px 10px;">
                          <option value="grid" {{ ($city->home_layout ?? 'grid') === 'grid' ? 'selected' : '' }}>Sticky Lead + 6-Story Grid</option>
                          <option value="cinema" {{ ($city->home_layout ?? 'grid') === 'cinema' ? 'selected' : '' }}>Cinema Banner + Carousel</option>
                        </select>
                      </td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>

      <!-- Tab 4: Single-Part Footer & Buttons -->
      <div class="admin-tab-panel" data-tab-panel="footer">
        <div class="card">
          <h2 class="card-title" style="margin-bottom:20px;">
            <i class="fa-solid fa-table-columns" style="color:var(--primary); margin-right:8px;"></i> Single-Part Footer &amp; Contact Controls
          </h2>

          <div class="admin-grid-2">
            <div class="form-group">
              <label class="form-label" for="footer_tagline">Left Column Tagline</label>
              <input type="text" id="footer_tagline" name="footer_tagline" value="{{ old('footer_tagline', $settings['footer_tagline'] ?? 'Independent city-focused editorial documentation.') }}" class="form-control">
            </div>
            <div class="form-group">
              <label class="form-label" for="footer_subline">Left Column Italic Subline</label>
              <input type="text" id="footer_subline" name="footer_subline" value="{{ old('footer_subline', $settings['footer_subline'] ?? 'Selected with purpose. Documented with responsibility.') }}" class="form-control">
            </div>
          </div>

          <div class="admin-grid-2">
            <div class="form-group">
              <label class="form-label" for="contact_email">Editorial Email</label>
              <input type="email" id="contact_email" name="contact_email" value="{{ old('contact_email', $settings['contact_email'] ?? 'editorial@cityicons.in') }}" class="form-control">
            </div>
            <div class="form-group">
              <label class="form-label" for="advertise_email">Advertising Email</label>
              <input type="email" id="advertise_email" name="advertise_email" value="{{ old('advertise_email', $settings['advertise_email'] ?? 'advertise@cityicons.in') }}" class="form-control">
            </div>
          </div>

          <div class="admin-grid-2">
            <div class="form-group">
              <label class="form-label" for="footer_subscribe_label">Footer Subscribe Button Label *</label>
              <input type="text" id="footer_subscribe_label" name="footer_subscribe_label" value="{{ old('footer_subscribe_label', $settings['footer_subscribe_label'] ?? 'Subscribe') }}" class="form-control">
            </div>
            <div class="form-group">
              <label class="form-label" for="footer_advertise_label">Footer Advertise Button Label *</label>
              <input type="text" id="footer_advertise_label" name="footer_advertise_label" value="{{ old('footer_advertise_label', $settings['footer_advertise_label'] ?? 'Advertise with Us') }}" class="form-control">
            </div>
          </div>

          <div class="admin-grid-2">
            <div class="form-group">
              <label class="form-label" for="footer_advertise_url">Advertise Button Destination URL</label>
              <input type="text" id="footer_advertise_url" name="footer_advertise_url" value="{{ old('footer_advertise_url', $settings['footer_advertise_url'] ?? '/advertise') }}" class="form-control">
            </div>
            <div class="form-group">
              <label class="form-label" for="footer_copyright">Bottom Legal Note</label>
              <input type="text" id="footer_copyright" name="footer_copyright" value="{{ old('footer_copyright', $settings['footer_copyright'] ?? 'Selected with purpose. Documented with responsibility.') }}" class="form-control">
            </div>
          </div>

          <div class="form-group">
            <label class="form-label" for="disclosure_text">Legal &amp; Commercial Disclosure Statement</label>
            <textarea id="disclosure_text" name="disclosure_text" rows="3" class="form-control">{{ old('disclosure_text', $settings['disclosure_text'] ?? '') }}</textarea>
          </div>

          <div class="admin-grid-3" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(170px, 1fr)); gap:12px;">
            <div class="form-group">
              <label class="form-label" for="footer_explore_title">Explore Column Heading</label>
              <input type="text" id="footer_explore_title" name="footer_explore_title" value="{{ old('footer_explore_title', $settings['footer_explore_title'] ?? 'Explore') }}" class="form-control">
            </div>
            <div class="form-group">
              <label class="form-label" for="footer_policies_title">Policies Column Heading</label>
              <input type="text" id="footer_policies_title" name="footer_policies_title" value="{{ old('footer_policies_title', $settings['footer_policies_title'] ?? 'Policies') }}" class="form-control">
            </div>
            <div class="form-group">
              <label class="form-label" for="footer_contact_title">Contact Column Heading</label>
              <input type="text" id="footer_contact_title" name="footer_contact_title" value="{{ old('footer_contact_title', $settings['footer_contact_title'] ?? 'Contact') }}" class="form-control">
            </div>
          </div>

          <div style="display:flex; gap:20px; flex-wrap:wrap; margin-bottom:18px; padding:12px; background:#fafbfd; border:1px solid var(--border-color); border-radius:6px;">
            <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-size:13px; font-weight:600;">
              <input type="checkbox" name="footer_show_explore" value="1" {{ ($settings['footer_show_explore'] ?? '1') === '1' ? 'checked' : '' }} style="accent-color:var(--primary);">
              <span>Show Explore Column</span>
            </label>
            <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-size:13px; font-weight:600;">
              <input type="checkbox" name="footer_show_policies" value="1" {{ ($settings['footer_show_policies'] ?? '1') === '1' ? 'checked' : '' }} style="accent-color:var(--primary);">
              <span>Show Policies Column</span>
            </label>
            <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-size:13px; font-weight:600;">
              <input type="checkbox" name="footer_show_social" value="1" {{ ($settings['footer_show_social'] ?? '1') === '1' ? 'checked' : '' }} style="accent-color:var(--primary);">
              <span>Show Social Channels</span>
            </label>
          </div>

          <h3 style="font-size:13px; font-weight:700; text-transform:uppercase; margin:20px 0 12px;">Social Channels</h3>
          <div class="admin-grid-2">
            <div class="form-group">
              <label class="form-label" for="instagram_url">Instagram URL</label>
              <input type="url" id="instagram_url" name="instagram_url" value="{{ old('instagram_url', $settings['instagram_url'] ?? '') }}" class="form-control">
            </div>
            <div class="form-group">
              <label class="form-label" for="facebook_url">Facebook URL</label>
              <input type="url" id="facebook_url" name="facebook_url" value="{{ old('facebook_url', $settings['facebook_url'] ?? '') }}" class="form-control">
            </div>
            <div class="form-group">
              <label class="form-label" for="linkedin_url">LinkedIn URL</label>
              <input type="url" id="linkedin_url" name="linkedin_url" value="{{ old('linkedin_url', $settings['linkedin_url'] ?? '') }}" class="form-control">
            </div>
            <div class="form-group">
              <label class="form-label" for="twitter_url">X (Twitter) URL</label>
              <input type="url" id="twitter_url" name="twitter_url" value="{{ old('twitter_url', $settings['twitter_url'] ?? '') }}" class="form-control">
            </div>
            <div class="form-group">
              <label class="form-label" for="threads_url">Threads URL</label>
              <input type="url" id="threads_url" name="threads_url" value="{{ old('threads_url', $settings['threads_url'] ?? '') }}" class="form-control">
            </div>
            <div class="form-group">
              <label class="form-label" for="pinterest_url">Pinterest URL</label>
              <input type="url" id="pinterest_url" name="pinterest_url" value="{{ old('pinterest_url', $settings['pinterest_url'] ?? '') }}" class="form-control">
            </div>
          </div>
        </div>
      </div>

      <!-- Tab 5: About, Contact & Advertise Copy -->
      <div class="admin-tab-panel is-active" data-tab-panel="pages-copy">
        <div class="card">
          <h2 class="card-title" style="margin-bottom:20px;">
            <i class="fa-solid fa-file-pen" style="color:var(--primary); margin-right:8px;"></i> Editable About, Contact &amp; Advertise Pages
          </h2>

          <h3 style="font-size:13px; font-weight:700; text-transform:uppercase; color:var(--primary); margin-bottom:12px;">About Page (/about)</h3>
          <div class="admin-grid-2">
            <div class="form-group">
              <label class="form-label" for="about_page_title">About Heading</label>
              <input type="text" id="about_page_title" name="about_page_title" value="{{ old('about_page_title', $settings['about_page_title'] ?? 'About CityIcons') }}" class="form-control">
            </div>
            <div class="form-group">
              <label class="form-label" for="about_mission_heading">Purpose Section Heading</label>
              <input type="text" id="about_mission_heading" name="about_mission_heading" value="{{ old('about_mission_heading', $settings['about_mission_heading'] ?? 'Our Editorial Purpose') }}" class="form-control">
            </div>
          </div>

          <div class="form-group">
            <label class="form-label" for="about_page_dek">About Subtitle / Lead Copy</label>
            <textarea id="about_page_dek" name="about_page_dek" rows="2" class="form-control">{{ old('about_page_dek', $settings['about_page_dek'] ?? 'An independent city-first editorial platform across India documenting credible people, meaningful work, and stories worth remembering.') }}</textarea>
          </div>

          <div class="form-group">
            <label class="form-label" for="about_mission_body">Editorial Manifesto / Body Paragraphs</label>
            <textarea id="about_mission_body" name="about_mission_body" rows="5" class="form-control">{{ old('about_mission_body', $settings['about_mission_body'] ?? "CityIcons India documents the thinkers, designers, institutions, and civic leaders shaping India's cities.\n\nWe prioritize research, human context, and verifiable contribution over viral volume. Every profile and narrative is crafted to form part of a city's lasting record.") }}</textarea>
          </div>

          <div class="admin-grid-2">
            <div class="form-group">
              <label class="form-label" for="about_principles_heading">Principles Heading</label>
              <input type="text" id="about_principles_heading" name="about_principles_heading" value="{{ old('about_principles_heading', $settings['about_principles_heading'] ?? 'What Guides Every Story') }}" class="form-control">
            </div>
            <div class="form-group">
              <label class="form-label" for="about_principles_body">Principles Quote Summary</label>
              <input type="text" id="about_principles_body" name="about_principles_body" value="{{ old('about_principles_body', $settings['about_principles_body'] ?? 'Editorial independence is non-negotiable. Recognition on CityIcons cannot be bought.') }}" class="form-control">
            </div>
          </div>

          <div class="admin-grid-2">
            <div class="form-group">
              <label class="form-label" for="about_pillars_heading">Editorial Pillars Heading</label>
              <input type="text" id="about_pillars_heading" name="about_pillars_heading" value="{{ old('about_pillars_heading', $settings['about_pillars_heading'] ?? 'Three Editorial Pillars') }}" class="form-control">
            </div>
            <div class="form-group">
              <label class="form-label" for="about_process_heading">Documentation Process Heading</label>
              <input type="text" id="about_process_heading" name="about_process_heading" value="{{ old('about_process_heading', $settings['about_process_heading'] ?? 'How Stories Are Documented') }}" class="form-control">
            </div>
          </div>

          <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:14px;">
            <div class="form-group">
              <label class="form-label" for="about_pillar_1_title">Pillar 1 Title</label>
              <input type="text" id="about_pillar_1_title" name="about_pillar_1_title" value="{{ old('about_pillar_1_title', $settings['about_pillar_1_title'] ?? 'Independent Research') }}" class="form-control" style="margin-bottom:6px;">
              <textarea name="about_pillar_1_body" rows="2" class="form-control">{{ old('about_pillar_1_body', $settings['about_pillar_1_body'] ?? 'Every story begins with primary research, interviews, and regional verification.') }}</textarea>
            </div>
            <div class="form-group">
              <label class="form-label" for="about_pillar_2_title">Pillar 2 Title</label>
              <input type="text" id="about_pillar_2_title" name="about_pillar_2_title" value="{{ old('about_pillar_2_title', $settings['about_pillar_2_title'] ?? 'City-First Craft') }}" class="form-control" style="margin-bottom:6px;">
              <textarea name="about_pillar_2_body" rows="2" class="form-control">{{ old('about_pillar_2_body', $settings['about_pillar_2_body'] ?? 'Each city edition chronicles local architecture, living culture, entrepreneurship, and leadership.') }}</textarea>
            </div>
            <div class="form-group">
              <label class="form-label" for="about_pillar_3_title">Pillar 3 Title</label>
              <input type="text" id="about_pillar_3_title" name="about_pillar_3_title" value="{{ old('about_pillar_3_title', $settings['about_pillar_3_title'] ?? 'Built For Permanence') }}" class="form-control" style="margin-bottom:6px;">
              <textarea name="about_pillar_3_body" rows="2" class="form-control">{{ old('about_pillar_3_body', $settings['about_pillar_3_body'] ?? 'Profiles and quarterly editions belong to an enduring archive rather than a fleeting feed.') }}</textarea>
            </div>
          </div>

          <div class="form-group">
            <label class="form-label" for="about_process_body">Documentation Process Description</label>
            <textarea id="about_process_body" name="about_process_body" rows="2" class="form-control">{{ old('about_process_body', $settings['about_process_body'] ?? 'Every profile moves from community or desk nomination through verification, editorial writing, and archival indexing in monthly editions and print volumes.') }}</textarea>
          </div>

          <h3 style="font-size:13px; font-weight:700; text-transform:uppercase; color:var(--primary); margin:24px 0 12px; border-top:1px solid var(--border-color); padding-top:18px;">Contact Page (/contact)</h3>
          <div class="admin-grid-2">
            <div class="form-group">
              <label class="form-label" for="contact_page_title">Contact Heading</label>
              <input type="text" id="contact_page_title" name="contact_page_title" value="{{ old('contact_page_title', $settings['contact_page_title'] ?? 'Contact CityIcons') }}" class="form-control">
            </div>
            <div class="form-group">
              <label class="form-label" for="contact_office_address">Desk Location / Office Line</label>
              <input type="text" id="contact_office_address" name="contact_office_address" value="{{ old('contact_office_address', $settings['contact_office_address'] ?? 'India · Independent Editorial Network') }}" class="form-control">
            </div>
          </div>

          <div class="admin-grid-2">
            <div class="form-group">
              <label class="form-label" for="grievance_officer_name">DPDPA Grievance Officer Name</label>
              <input type="text" id="grievance_officer_name" name="grievance_officer_name" value="{{ old('grievance_officer_name', $settings['grievance_officer_name'] ?? 'Editorial & Privacy Desk') }}" class="form-control">
            </div>
            <div class="form-group">
              <label class="form-label" for="grievance_officer_email">DPDPA Grievance Officer Email</label>
              <input type="email" id="grievance_officer_email" name="grievance_officer_email" value="{{ old('grievance_officer_email', $settings['grievance_officer_email'] ?? '') }}" class="form-control" placeholder="privacy@cityicons.in">
            </div>
          </div>

          <div class="form-group">
            <label class="form-label" for="contact_page_dek">Contact Lead Copy</label>
            <textarea id="contact_page_dek" name="contact_page_dek" rows="2" class="form-control">{{ old('contact_page_dek', $settings['contact_page_dek'] ?? 'Reach out to the CityIcons editorial team for story submissions, corrections, collaborations, and inquiries.') }}</textarea>
          </div>

          <div class="admin-grid-2">
            <div class="form-group">
              <label class="form-label" for="contact_editorial_note">Editorial Desk Note</label>
              <textarea id="contact_editorial_note" name="contact_editorial_note" rows="2" class="form-control">{{ old('contact_editorial_note', $settings['contact_editorial_note'] ?? 'For story inquiries, corrections, editorial questions and nomination assistance.') }}</textarea>
            </div>
            <div class="form-group">
              <label class="form-label" for="contact_advertise_note">Commercial Desk Note</label>
              <textarea id="contact_advertise_note" name="contact_advertise_note" rows="2" class="form-control">{{ old('contact_advertise_note', $settings['contact_advertise_note'] ?? 'For brand partnerships, sponsored storytelling and featured collaborations.') }}</textarea>
            </div>
          </div>

          <div class="form-group">
            <label class="form-label" for="contact_response_notice">Response Window Notice</label>
            <textarea id="contact_response_notice" name="contact_response_notice" rows="2" class="form-control">{{ old('contact_response_notice', $settings['contact_response_notice'] ?? 'Editorial communications and nominations are reviewed systematically. Due to submission volume, we may not be able to respond individually to every pitch.') }}</textarea>
          </div>

          <h3 style="font-size:13px; font-weight:700; text-transform:uppercase; color:var(--primary); margin:24px 0 12px; border-top:1px solid var(--border-color); padding-top:18px; display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px;">
            <span>Advertise With Us Page (/advertise)</span>
            <a href="{{ route('admin.media-kits.index') }}" class="btn btn-secondary btn-sm" style="text-transform:none; letter-spacing:normal;">
              <i class="fa-solid fa-file-pdf"></i> Manage Media Kit PDFs &amp; Covers &rarr;
            </a>
          </h3>
          <div class="form-group">
            <label class="form-label" for="advertise_hero_title">Advertise Page Headline</label>
            <input type="text" id="advertise_hero_title" name="advertise_hero_title" value="{{ old('advertise_hero_title', $settings['advertise_hero_title'] ?? 'Partner With CityIcons India') }}" class="form-control">
          </div>

          <div class="form-group">
            <label class="form-label" for="advertise_hero_dek">Advertise Subtitle Copy</label>
            <textarea id="advertise_hero_dek" name="advertise_hero_dek" rows="2" class="form-control">{{ old('advertise_hero_dek', $settings['advertise_hero_dek'] ?? 'Connect your brand with discerning readers, civic patrons, design studios, and cultural leaders across India.') }}</textarea>
          </div>

          <div class="form-group" style="margin-bottom:0;">
            <label class="form-label" for="advertise_kit_intro">Media Kit Intro Copy</label>
            <textarea id="advertise_kit_intro" name="advertise_kit_intro" rows="2" class="form-control">{{ old('advertise_kit_intro', $settings['advertise_kit_intro'] ?? 'Discover how bespoke storytelling, quarterly magazine placements, and curated city gatherings can elevate your brand with editorial integrity.') }}</textarea>
          </div>
        </div>
      </div>

      <!-- Tab 6: Notifications & Analytics -->
      <div class="admin-tab-panel" data-tab-panel="alerts">
        <div class="card">
          <h2 class="card-title" style="margin-bottom:20px;">
            <i class="fa-solid fa-bell" style="color:var(--primary); margin-right:8px;"></i> Subscriber Story Notifications &amp; Analytics
          </h2>

          <div class="form-group">
            <label style="display:flex; align-items:center; gap:10px; cursor:pointer;">
              <input type="checkbox" name="notify_subscribers_on_publish" value="1" {{ ($settings['notify_subscribers_on_publish'] ?? '1') === '1' ? 'checked' : '' }} style="accent-color:var(--primary); width:18px; height:18px;">
              <div>
                <strong style="font-size:13px;">Automatically Notify Subscribers When a Story is Published</strong>
                <div class="form-text" style="margin:0;">Sends one email notification per published article to active subscribers matching the story's city or All-India scope.</div>
              </div>
            </label>
          </div>

          <div class="form-group" style="margin-bottom:0;">
            <label class="form-label" for="google_analytics_id">Google Analytics 4 Measurement ID (GA4)</label>
            <input type="text" id="google_analytics_id" name="google_analytics_id" value="{{ old('google_analytics_id', $settings['google_analytics_id'] ?? config('services.google.analytics_id', '')) }}" class="form-control" placeholder="G-XXXXXXXXXX" style="font-family:monospace; max-width:320px;">
          </div>
        </div>
      </div>

      <div style="margin-bottom:40px;">
        <button type="submit" class="btn btn-primary" style="padding:14px 32px; font-size:14px;">
          <i class="fa-solid fa-check"></i> Save All Settings &amp; Controls
        </button>
      </div>

    </form>
  </div>

@endsection
