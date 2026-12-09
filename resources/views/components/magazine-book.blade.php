@props([
  'edition',
  'featured' => false,
])

@php
  $cName = $edition->city ? $edition->city->name : 'All-India';
  $issueNum = str_pad((string) ($edition->issue_number ?? 1), 2, '0', STR_PAD_LEFT);
  $dateText = $edition->published_date ? $edition->published_date->format('F Y') : ($edition->month_name . ' ' . $edition->year);
  $coverUrl = $edition->cover_image ? asset(ltrim($edition->cover_image, '/')) : '';
  $pdfUrl = $edition->pdf_path ? asset(ltrim($edition->pdf_path, '/')) : '';
@endphp

<button
  type="button"
  class="ci-book-3d {{ $featured ? 'ci-book-3d--featured' : '' }}"
  data-open-book
  data-pdf-url="{{ $pdfUrl }}"
  data-cover-url="{{ $coverUrl }}"
  data-title="{{ $edition->title }}"
  data-city="{{ $cName }}"
  data-issue="{{ $issueNum }}"
  data-date="{{ $dateText }}"
  data-description="{{ $edition->description }}"
  aria-label="Open {{ $edition->title }} in Full Screen Reader"
>
  <span class="ci-book-3d__volume">
    <span class="ci-book-3d__back" aria-hidden="true"></span>
    <span class="ci-book-3d__pages" aria-hidden="true"></span>
    <span class="ci-book-3d__spine" aria-hidden="true"></span>
    <span class="ci-book-3d__cover">
      @if($coverUrl)
        <img src="{{ $coverUrl }}" alt="{{ $edition->title }}" loading="lazy" draggable="false">
      @else
        <span class="ci-book-3d__fallback">
          <strong class="ci-book-3d__fallback-title">{{ $edition->title }}</strong>
          <span class="ci-book-3d__fallback-meta">{{ $cName }} &middot; {{ $dateText }}</span>
        </span>
      @endif
      <span class="ci-book-3d__hinge" aria-hidden="true"></span>
      <span class="ci-book-3d__sheen" aria-hidden="true"></span>
      <span class="ci-book-3d__cue">
        <i class="fas fa-book-open" aria-hidden="true"></i>
        <span>Open Magazine</span>
      </span>
    </span>
  </span>
  <span class="ci-book-3d__shadow" aria-hidden="true"></span>
</button>

@once
  @push('modals')
    <div id="ciBookReaderModal" class="ci-book-modal" hidden role="dialog" aria-modal="true" aria-labelledby="ciModalBookTitle" data-flip-sound-url="{{ asset('audio/page-flip.mp3') }}">
      <div class="ci-book-modal__backdrop" data-book-modal-close></div>

      <div class="ci-book-modal__header">
        <div class="ci-book-modal__meta">
          <h2 id="ciModalBookTitle" class="ci-book-modal__title" data-modal-title>CityIcons Magazine</h2>
          <span class="ci-book-modal__page-pill" data-modal-status></span>
        </div>
        <div class="ci-book-modal__actions">
          <button type="button" class="ci-book-modal__sound" data-modal-sound aria-label="Toggle page turn sound" title="Page Turn Sound">
            <i class="fas fa-volume-high" aria-hidden="true"></i>
          </button>
          <a href="#" download class="ci-book-modal__download" data-modal-download hidden>
            <i class="fas fa-download" aria-hidden="true"></i>
            <span>Download PDF</span>
          </a>
          <button type="button" class="ci-book-modal__close" data-book-modal-close aria-label="Close Full Screen Book">
            &times;
          </button>
        </div>
      </div>

      <div class="ci-book-modal__stage" data-modal-stage>
        <div class="ci-flipbook-loader" data-modal-loader>
          <i class="fas fa-book-open" aria-hidden="true"></i>
          <span>Opening book...</span>
        </div>

        <button type="button" class="ci-book-modal__arrow ci-book-modal__arrow--prev" data-modal-prev aria-label="Previous Page">
          <i class="fas fa-chevron-left" aria-hidden="true"></i>
        </button>

        <div class="ci-flipbook-spine-wrap" data-modal-spine-wrap>
          <div class="ci-flipbook-edges-left" aria-hidden="true"></div>
          <div class="ci-flipbook-book" data-modal-book-target></div>
          <div class="ci-flipbook-edges-right" aria-hidden="true"></div>
          <div class="ci-flipbook-center-gutter" aria-hidden="true"></div>
        </div>

        <button type="button" class="ci-book-modal__arrow ci-book-modal__arrow--next" data-modal-next aria-label="Next Page">
          <i class="fas fa-chevron-right" aria-hidden="true"></i>
        </button>
      </div>
    </div>
  @endpush

  @push('scripts')
    <script src="{{ asset('js/magazine-flipbook.js') }}?v=20261208b" defer></script>
  @endpush
@endonce
