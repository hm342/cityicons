@props([
  'editions',
])

<div class="ci-shelf-rack">
  <div class="ci-shelf-rack__track">
    @foreach($editions as $edition)
      <article class="ci-shelf-slot" data-bookshelf-item>
        <div class="ci-shelf-slot__stage">
          <x-magazine-book :edition="$edition" />
        </div>

        <div class="ci-shelf-slot__ledge" aria-hidden="true"></div>

        <div class="ci-shelf-slot__info">
          <h3 class="ci-shelf-slot__title">{{ $edition->title }}</h3>
          <p class="ci-shelf-slot__issue">
            Issue #{{ str_pad((string) ($edition->issue_number ?? 1), 2, '0', STR_PAD_LEFT) }}
            @if($edition->city) &middot; {{ $edition->city->name }} @endif
            &middot; {{ $edition->month_name }} {{ $edition->year }}
            @if($edition->page_count)
              &middot; {{ $edition->page_count }} Pages
            @endif
          </p>

          <div class="ci-shelf-slot__actions">
            <button type="button" class="ci-shelf-action-open" data-open-book-sibling>
              <span>Open Magazine</span>
              <i class="fas fa-arrow-right" aria-hidden="true"></i>
            </button>

            @if($edition->pdf_path)
              <a
                href="{{ asset(ltrim($edition->pdf_path, '/')) }}"
                download
                class="ci-shelf-action-pdf"
                aria-label="Download {{ $edition->title }} PDF"
              >
                <i class="fas fa-download" aria-hidden="true"></i>
                <span>PDF</span>
              </a>
            @endif
          </div>
        </div>
      </article>
    @endforeach
  </div>
</div>
