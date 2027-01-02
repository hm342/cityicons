@props(['slug' => 'editorial', 'city' => null])

@php
  $isCity = !empty($city);
  $cName = $isCity ? (is_object($city) ? $city->name : ucfirst($city)) : 'CityIcons';
  $cSlug = $isCity ? (is_object($city) ? $city->slug : strtolower($city)) : null;
  $backUrl = $isCity ? url('/' . $cSlug) : url('/');
  $backLabel = $isCity ? "Back to {$cName} Subsite" : "Back to All-India Home";
  $policies = [
    'editorial' => [
      'title' => 'Editorial Policy',
      'num' => '13',
      'content' => '
        <p>Bhavnagar Icons independently selects stories based on editorial relevance, credible work, verifiable achievement, public value and connection to Bhavnagar.</p>
        <p><strong>Editorial selection cannot be purchased.</strong></p>
        <h2>Our editorial team retains final authority over:</h2>
        <ul>
          <li>Story selection</li>
          <li>Category placement</li>
          <li>Editorial angle</li>
          <li>Headlines</li>
          <li>Presentation</li>
          <li>Publication schedule</li>
          <li>Corrections and updates</li>
        </ul>
        <p>Subjects may review factual details, name spellings, designations, photographs and sensitive personal information before publication.</p>
        <p>Subjects do not control the final editorial framing.</p>
        <p>Paid collaborations are published separately under Featured Brands and are clearly labelled as Paid Partnership, Sponsored, Advertisement or Event Partner.</p>
      '
    ],
    'selection' => [
      'title' => 'Selection Policy',
      'num' => '14',
      'content' => '
        <p>Selection may consider:</p>
        <ul>
          <li>A credible connection to Bhavnagar</li>
          <li>An established body of work or credible future potential</li>
          <li>Verifiable achievements</li>
          <li>Contribution to a field, community or wider public</li>
          <li>Strength and relevance of the journey</li>
          <li>Availability of reliable supporting information</li>
          <li>Long-term documentation value</li>
        </ul>
        <p>Follower count, publicity or personal influence alone does not determine selection.</p>
        <p>Nominations do not guarantee publication.</p>
        <p>Bhavnagar Icons does not publish active political officeholders or party-affiliated political profiles within Icons.</p>
        <p>Government officers, public servants and civic professionals may be considered based on verified work and editorial relevance.</p>
      '
    ],
    'fact-checking' => [
      'title' => 'Fact-Checking Policy',
      'num' => '15',
      'content' => '
        <p>Accuracy is central to our editorial work.</p>
        <h2>Before publication, we seek to verify significant factual claims including:</h2>
        <ul>
          <li>Names and preferred public names</li>
          <li>Current designations</li>
          <li>Dates and timelines</li>
          <li>Numerical claims</li>
          <li>Institutions and qualifications</li>
          <li>Awards and professional recognition</li>
          <li>Project, film, organisation and place names</li>
          <li>Direct quotations</li>
          <li>Government and public-service appointments</li>
        </ul>
        <p>Verification may involve official records, credible published sources, institutional information and confirmation from the subject.</p>
        <p>Where a claim cannot be responsibly verified, it may be removed, qualified or held from publication.</p>
      '
    ],
    'political' => [
      'title' => 'Political Policy',
      'num' => '16',
      'content' => '
        <p>Bhavnagar Icons maintains a non-partisan editorial position.</p>
        <p>Active political officeholders, party representatives and individuals currently campaigning for political office are not eligible for Icons or Rising selection.</p>
        <p>They may appear only where necessary within factual civic or public-interest reporting. Such coverage does not represent endorsement, recognition or editorial status.</p>
        <p>Past political involvement may be reviewed on a case-by-case basis when the proposed story concerns a separate and independently established body of work.</p>
        <p>Editorial coverage of civic matters does not represent support for any political party, candidate or ideology.</p>
        <p><strong>Political advertising is not accepted.</strong></p>
      '
    ],
    'corrections' => [
      'title' => 'Corrections Policy',
      'num' => '17',
      'content' => '
        <p>We are committed to correcting verified factual errors transparently and promptly.</p>
        <p>Readers and subjects may report a possible error by contacting: <strong>editorial@cityicons.in</strong></p>
        <h2>Please include:</h2>
        <ul>
          <li>The story title or page link</li>
          <li>The information believed to be incorrect</li>
          <li>The proposed correction</li>
          <li>Supporting evidence or reliable sources</li>
        </ul>
        <p>Verified material errors will be corrected. Where appropriate, a correction or update note may be added to the published story.</p>
        <p>Requests based solely on preference, retrospective withdrawal of cooperation or disagreement with editorial judgment may not qualify as factual corrections. Privacy, safety and legal concerns will be reviewed separately.</p>
      '
    ],
    'paid-content' => [
      'title' => 'Paid Content Disclosure',
      'num' => '18',
      'content' => '
        <p>Featured Brands is a commercial content category.</p>
        <p>Commercial content is clearly identified using one or more of the following labels:</p>
        <ul>
          <li><strong>Featured Brand</strong></li>
          <li><strong>Paid Partnership</strong></li>
          <li><strong>Sponsored</strong></li>
          <li><strong>Advertisement</strong></li>
          <li><strong>Event Partner</strong></li>
        </ul>
        <p>Payment provides agreed commercial visibility. It does not provide editorial selection, Icon status, Rising status or inclusion in The List.</p>
        <p>Advertising clients and commercial partners do not receive control over independent editorial coverage.</p>
        <p>Commercial partners may review paid content for factual and brand accuracy before publication. Final publication remains subject to our content standards.</p>
      '
    ],
    'editorial-integrity' => [
      'title' => 'Editorial Integrity',
      'num' => '19',
      'content' => '
        <p>Bhavnagar Icons does not fabricate facts, achievements, quotations, credentials or documentary events.</p>
        <p>Artificial intelligence and digital tools may assist with internal research, transcription, editing or production, but they do not replace editorial verification.</p>
        <p>Synthetic images will not be presented as authentic documentary photographs of people or events.</p>
        <p>Material visual alterations that could mislead readers about a person, place or event will not be used in independent editorial coverage.</p>
      '
    ],
    'privacy' => [
      'title' => 'Privacy Policy',
      'num' => '20',
      'content' => '
        <h2>1. Data Fiduciary &amp; Scope</h2>
        <p>CityIcons (&ldquo;we&rdquo;, &ldquo;us&rdquo;) acts as the Data Fiduciary under the Digital Personal Data Protection Act, 2023 (DPDPA) for personal data collected on <strong>cityicons.in</strong> across our National and City editions.</p>
        <h2>2. Personal Data Collected &amp; Purpose Limitation</h2>
        <ul>
          <li><strong>Nominations:</strong> Nominee and nominator names, email, contact number, public links, and uploaded supporting documents are stored in private access-controlled storage solely to verify eligibility and conduct editorial review.</li>
          <li><strong>Contact &amp; Commercial Inquiries:</strong> Contact names, business emails, and message details are processed strictly to respond to reader correspondence, corrections, or partnership inquiries.</li>
          <li><strong>Story Alerts Newsletter:</strong> Subscriber emails are used exclusively to deliver new-story notifications for your chosen edition until you unsubscribe via the single-click link in each email.</li>
        </ul>
        <h2>3. Storage, Security &amp; Retention</h2>
        <p><strong>We do not sell personal information.</strong> Data is hosted on access-controlled servers and shared only with essential infrastructure and transactional email providers bound to confidentiality. Unsubscribed records and rejected or withdrawn inquiries are anonymized or deleted upon verification request, subject to lawful archival obligations.</p>
        <h2>4. Your Rights Under DPDPA 2023</h2>
        <p>You have the right to request summary access to personal data processed about you, request correction or completion of inaccurate data, request erasure of data no longer necessary for editorial or legal purposes, and withdraw consent at any time without affecting prior lawful processing.</p>
        <h2>5. Grievance Officer &amp; Redressal</h2>
        <p>To exercise your rights or raise a privacy grievance, contact our Grievance Officer: <strong>__GRIEVANCE_NAME__</strong> at <strong>__GRIEVANCE_EMAIL__</strong> (__OFFICE_ADDRESS__). Unresolved grievances after internal redressal may be referred to the Data Protection Board of India in accordance with applicable law.</p>
        <p><small>Last updated: 9 December 2026</small></p>
      '
    ],
    'cookies' => [
      'title' => 'Cookie Policy',
      'num' => '21',
      'content' => '
        <p>CityIcons uses strictly necessary cookies (such as session and CSRF security tokens) to keep forms, reading sessions, and authentication secure. These essential cookies cannot be disabled via site preferences.</p>
        <p>Optional measurement technologies (such as Google Analytics 4) remain disabled by default and load only if you choose <strong>Accept Analytics</strong> in the Cookie Preferences banner.</p>
        <p>You may withdraw or change your cookie preference at any time using the <strong>Cookie Preferences</strong> link in the website footer.</p>
      '
    ],
    'terms' => [
      'title' => 'Terms Of Use',
      'num' => '22',
      'content' => '
        <p>By accessing or using this website, you agree to these Terms of Use. In these Terms, "CityIcons", "Bhavnagar Icons", "we", "us" and "our" refer to the operator of cityicons.in.</p>
        <h2>No Award or Official Status</h2>
        <p>Publication by Bhavnagar Icons does not confer an award, legal title, certification, membership or official status. Icons is an editorial documentary category.</p>
        <h2>Governing Jurisdiction</h2>
        <p>These terms are governed by the applicable laws of India. Any dispute will be subject to the jurisdiction of the competent courts in Bhavnagar, Gujarat.</p>
        <p><small>Last updated: 18 November 2026</small></p>
      '
    ],
    'content-and-image-rights' => [
      'title' => 'Content And Image Rights',
      'num' => '23',
      'content' => '
        <p>Photographs, videos, documents and creative materials are published where CityIcons has obtained ownership, permission, licence or another lawful right to use the material for editorial purposes.</p>
        <p>Image credits are provided where required and available.</p>
        <p>If you believe that material published on this website infringes your copyright or other rights, contact: <strong>editorial@cityicons.in</strong></p>
      '
    ],
    'accessibility' => [
      'title' => 'Accessibility Statement',
      'num' => '24',
      'content' => '
        <p>We aim to make the CityIcons website clear, readable and usable across common devices and assistive technologies.</p>
        <p>We work towards maintaining readable text contrast, descriptive image alt text, keyboard-friendly navigation, clear heading structures, and mobile responsiveness.</p>
        <p>Visitors experiencing an accessibility issue may contact: <strong>editorial@cityicons.in</strong></p>
      '
    ]
  ];

  $contactEmail = !empty($siteSettings['contact_email']) ? $siteSettings['contact_email'] : 'editorial@cityicons.in';
  $grievanceName = !empty($siteSettings['grievance_officer_name']) ? $siteSettings['grievance_officer_name'] : 'Editorial & Privacy Desk';
  $grievanceEmail = !empty($siteSettings['grievance_officer_email']) ? $siteSettings['grievance_officer_email'] : $contactEmail;
  $officeAddress = !empty($siteSettings['contact_office_address']) ? $siteSettings['contact_office_address'] : 'India · Independent Editorial Network';
  $current = $policies[$slug] ?? $policies['editorial'];
  $renderedContent = str_replace(
      ['editorial@cityicons.in', '__GRIEVANCE_NAME__', '__GRIEVANCE_EMAIL__', '__OFFICE_ADDRESS__'],
      [e($contactEmail), e($grievanceName), e($grievanceEmail), e($officeAddress)],
      $current['content']
  );
  $safeCName = e($cName);
  $safeSiteName = e($siteSettings['site_name'] ?? 'CityIcons');
  if ($isCity && $cName !== 'Bhavnagar') {
      $renderedContent = str_replace('Bhavnagar Icons', $safeCName . ' Icons', $renderedContent);
      $renderedContent = str_replace('to Bhavnagar', 'to ' . $safeCName, $renderedContent);
      $renderedContent = str_replace('connected to Bhavnagar', 'connected to ' . $safeCName, $renderedContent);
      $renderedContent = str_replace('Bhavnagar, Gujarat', $safeCName . ', India', $renderedContent);
  } elseif (!$isCity) {
      $renderedContent = str_replace('"CityIcons", "Bhavnagar Icons"', '"' . $safeSiteName . '"', $renderedContent);
      $renderedContent = str_replace('Bhavnagar Icons', $safeSiteName, $renderedContent);
      $renderedContent = str_replace('to Bhavnagar', "to India's cities", $renderedContent);
      $renderedContent = str_replace('connected to Bhavnagar', "connected to India's cities", $renderedContent);
      $renderedContent = str_replace('competent courts in Bhavnagar, Gujarat', 'competent courts in India', $renderedContent);
  }
  $policyCanonical = $cSlug ? url('/' . $cSlug . '/policies/' . $slug) : url('/policies/' . $slug);
@endphp

<x-layouts.app
  :title="$current['title'] . ' — ' . ($isCity ? $cName . ' Icons' : 'CityIcons') . ' Policies'"
  :description="$current['title'] . ' governing editorial independence, verification, and reader privacy at ' . ($isCity ? $cName . ' Icons' : ($siteSettings['site_name'] ?? 'CityIcons')) . '.'"
  :canonical="$policyCanonical"
  :city="$city ?? null"
  :darkTheme="$isCity"
  :transparentHeader="$isCity"
>

  @if($isCity)
    <x-slot:header>
      <x-city-header :city="$city" active="policies" />
    </x-slot:header>
  @endif

  <div style="padding: 24px 0 64px;">
    <div class="{{ $isCity ? 'rm-container' : 'vogue-container' }}">

      @if($isCity)
        <div class="rm-page-header">
          <div style="margin-bottom:10px;">
            <a href="{{ $backUrl }}" style="font-size:0.75rem; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; color:var(--text-dim); text-decoration:underline;">
              &larr; {{ $backLabel }}
            </a>
          </div>
          <h1 class="rm-page-header-title">{{ $current['title'] }}</h1>
          <p class="rm-page-header-sub">Selected with purpose. Documented with responsibility.</p>
        </div>
      @else
        <div class="editorial-page-header">
          <div class="editorial-page-header__top" style="justify-content:flex-end;">
            <a href="{{ $backUrl }}" style="font-size:0.75rem; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; text-decoration:underline;">
              &larr; {{ $backLabel }}
            </a>
          </div>
          <h1 class="editorial-page-header__title">{{ $current['title'] }}</h1>
          <p class="editorial-page-header__dek" style="font-style:italic;">
            Selected with purpose. Documented with responsibility.
          </p>
        </div>
      @endif

      <div class="editorial-split-2col">

        <!-- Policy Content Body -->
        <div class="editorial-light-card">
          <div class="editorial-policy-prose">
            {!! $renderedContent !!}
          </div>
        </div>

        <!-- Policy Navigation Sidebar -->
        <div class="editorial-light-panel">
          <h2 style="font-size:0.75rem; font-weight:700; letter-spacing:0.1em; text-transform:uppercase; margin-bottom:16px; border-bottom:1px solid {{ $isCity ? 'var(--border-dark)' : 'var(--vogue-border)' }}; padding-bottom:8px;">
            Policies Directory
          </h2>

          <ul style="list-style:none; font-size:0.8125rem; line-height:2.2; font-weight:600; text-transform:uppercase; letter-spacing:0.04em;">
            @foreach($policies as $key => $p)
              <li>
                <a href="{{ $cSlug ? url('/' . $cSlug . '/policies/' . $key) : url('/policies/' . $key) }}"
                   style="{{ $slug === $key ? 'color:var(--vogue-red); font-weight:700;' : ($isCity ? 'color:var(--text-muted);' : 'color:var(--vogue-muted);') }}">
                  {{ $p['title'] }}
                </a>
              </li>
            @endforeach
          </ul>

          <div style="margin-top:24px; border-top:1px solid {{ $isCity ? 'var(--border-dark)' : 'var(--vogue-border)' }}; padding-top:16px; font-size:0.8125rem; color:{{ $isCity ? 'var(--text-muted)' : 'var(--vogue-muted)' }};">
            <strong>Editorial Desk</strong><br>
            <a href="mailto:{{ $contactEmail }}" style="text-decoration:underline; color:{{ $isCity ? '#ffffff' : 'var(--vogue-black)' }};">{{ $contactEmail }}</a>
          </div>
        </div>

      </div>

    </div>
  </div>

</x-layouts.app>
