@props([
  'sections' => collect(),
  'storeRoute',
  'updateRoutePattern',
  'toggleRoutePattern',
  'moveRoutePattern',
  'destroyRoutePattern',
  'categories' => collect(),
  'cities' => collect(),
  'articles' => collect(),
  'heading' => 'Dynamic Sections Order & Configuration',
])

<div class="card">
  <div class="card-header">
    <div>
      <h2 class="card-title">{{ $heading }}</h2>
      <p style="font-size:12px; color:var(--text-muted); margin:4px 0 0;">
        Add, reorder, toggle visibility, or configure dynamic database queries (by category, city, sort, and limit).
      </p>
    </div>
    <button type="button" class="btn btn-primary btn-sm" onclick="openSectionAddModal()">
      <i class="fa-solid fa-plus"></i> Add Section
    </button>
  </div>

  <div class="table-responsive">
    <table class="admin-table">
      <thead>
        <tr>
          <th style="width:90px;">Order</th>
          <th>Section Title &amp; Type</th>
          <th>Dynamic Filters &amp; Query</th>
          <th>Status</th>
          <th style="text-align:right;">Actions</th>
        </tr>
      </thead>
      <tbody>
        @forelse($sections as $sec)
          @php
            $moveUrl = str_replace('__ID__', (string) $sec->id, $moveRoutePattern);
            $toggleUrl = str_replace('__ID__', (string) $sec->id, $toggleRoutePattern);
            $updateUrl = str_replace('__ID__', (string) $sec->id, $updateRoutePattern);
            $destroyUrl = str_replace('__ID__', (string) $sec->id, $destroyRoutePattern);
          @endphp
          <tr>
            <td style="white-space:nowrap;">
              <form action="{{ $moveUrl }}" method="POST" style="display:inline;">
                @csrf
                <input type="hidden" name="direction" value="up">
                <button type="submit" class="btn btn-secondary btn-sm" title="Move Up"><i class="fa-solid fa-arrow-up"></i></button>
              </form>
              <form action="{{ $moveUrl }}" method="POST" style="display:inline;">
                @csrf
                <input type="hidden" name="direction" value="down">
                <button type="submit" class="btn btn-secondary btn-sm" title="Move Down"><i class="fa-solid fa-arrow-down"></i></button>
              </form>
            </td>
            <td>
              <strong style="font-size:13px;">{{ $sec->title ?: (\App\Models\PageSection::SECTION_TYPES[$sec->section_type] ?? $sec->section_type) }}</strong>
              <div style="font-size:11px; color:var(--text-muted); margin-top:3px;">
                <span class="badge badge-info">{{ \App\Models\PageSection::SECTION_TYPES[$sec->section_type] ?? $sec->section_type }}</span>
                <span class="badge" style="background:#f4f4f7; color:#333;">{{ $sec->layout }}</span>
              </div>
            </td>
            <td style="font-size:12px; color:var(--text-muted);">
              @if($sec->category)
                <span class="badge" style="background:#eef2ff; color:#3730a3;">Category: {{ $sec->category->name }}</span>
              @endif
              @if($sec->city)
                <span class="badge" style="background:#ecfdf5; color:#065f46;">City: {{ $sec->city->name }}</span>
              @elseif(!empty($sec->target_city_ids))
                <span class="badge" style="background:#ecfdf5; color:#065f46;">{{ count($sec->target_city_ids) }} Cities</span>
              @endif
              <div style="margin-top:4px;">
                Limit: <strong>{{ $sec->items_limit }}</strong> &middot; Sort: <strong>{{ ucfirst($sec->sort_by) }}</strong>
              </div>
            </td>
            <td>
              <form action="{{ $toggleUrl }}" method="POST" style="display:inline;">
                @csrf
                <button type="submit" class="badge {{ $sec->is_active ? 'badge-success' : 'badge-warning' }}" style="border:none; cursor:pointer;">
                  {{ $sec->is_active ? 'Visible' : 'Hidden' }}
                </button>
              </form>
            </td>
            <td style="text-align:right; white-space:nowrap;">
              <button
                type="button"
                class="btn btn-secondary btn-sm"
                data-edit-section='@json($sec)'
                data-update-url="{{ $updateUrl }}"
                onclick="openSectionEditModal(this)"
              >
                <i class="fa-solid fa-pen"></i> Edit
              </button>
              <form action="{{ $destroyUrl }}" method="POST" style="display:inline;" onsubmit="return confirm('Remove this section?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-danger btn-sm" title="Delete Section">
                  <i class="fa-solid fa-trash"></i>
                </button>
              </form>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="5" style="text-align:center; padding:24px; color:var(--text-muted);">
              No dynamic sections added yet. Click "Add Section" to build custom category, city, hero, or magazine blocks.
            </td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>

<!-- Shared Add Section Modal -->
<div id="ciSectionAddModal" style="display:none; position:fixed; inset:0; z-index:9999; background:rgba(15,15,20,0.65); overflow-y:auto; padding:32px 16px;">
  <div class="card" style="max-width:780px; margin:0 auto;">
    <div class="card-header">
      <h3 class="card-title">Add Dynamic Section</h3>
      <button type="button" class="btn btn-secondary btn-sm" onclick="closeSectionModal('ciSectionAddModal')">&times; Close</button>
    </div>
    <form action="{{ $storeRoute }}" method="POST" enctype="multipart/form-data">
      @csrf
      <x-admin.section-form-fields prefix="add" :categories="$categories" :cities="$cities" :articles="$articles" />
      <div style="margin-top:20px; display:flex; justify-content:flex-end; gap:10px;">
        <button type="button" class="btn btn-secondary" onclick="closeSectionModal('ciSectionAddModal')">Cancel</button>
        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Add Section</button>
      </div>
    </form>
  </div>
</div>

<!-- Shared Edit Section Modal -->
<div id="ciSectionEditModal" style="display:none; position:fixed; inset:0; z-index:9999; background:rgba(15,15,20,0.65); overflow-y:auto; padding:32px 16px;">
  <div class="card" style="max-width:780px; margin:0 auto;">
    <div class="card-header">
      <h3 class="card-title">Configure Section</h3>
      <button type="button" class="btn btn-secondary btn-sm" onclick="closeSectionModal('ciSectionEditModal')">&times; Close</button>
    </div>
    <form id="ciSectionEditForm" action="#" method="POST" enctype="multipart/form-data">
      @csrf
      @method('PUT')
      <x-admin.section-form-fields prefix="edit" :categories="$categories" :cities="$cities" :articles="$articles" />
      <div style="margin-top:20px; display:flex; justify-content:flex-end; gap:10px;">
        <button type="button" class="btn btn-secondary" onclick="closeSectionModal('ciSectionEditModal')">Cancel</button>
        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check"></i> Save Changes</button>
      </div>
    </form>
  </div>
</div>

@once
  @push('scripts')
  <script>
    function syncSectionFormVisibility(root) {
      if (!root) return;
      const type = root.querySelector('[data-sec-input="section_type"]')?.value || 'articles_grid';
      const show = (group, visible) => {
        const el = root.querySelector('[data-sec-group="' + group + '"]');
        if (el) el.style.display = visible ? '' : 'none';
      };

      const isEditorialHtml = type === 'editorial_html';
      const isCityShowcases = type === 'city_showcases';
      const isHero = type === 'hero_banner';
      const isPeople = type === 'people_directory';
      const isArticles = type === 'articles_grid';

      show('layout', isArticles || isEditorialHtml);
      show('category', isArticles || isPeople || type === 'city_news_strip' || isHero);
      show('city', !isEditorialHtml && !isCityShowcases);
      show('target_cities', !isEditorialHtml && !isCityShowcases);
      show('article_type', isArticles);
      show('person_type', isPeople);
      show('pinned_article', isHero);
      show('sort_by', !isEditorialHtml && !isCityShowcases && !isHero);
      show('items_limit', !isEditorialHtml && !isCityShowcases && !isHero);
      show('image', isHero || isEditorialHtml);
      show('body', isEditorialHtml);
    }

    document.querySelectorAll('[data-section-fields-root]').forEach((root) => {
      const sel = root.querySelector('[data-sec-input="section_type"]');
      if (sel) {
        sel.addEventListener('change', () => syncSectionFormVisibility(root));
        syncSectionFormVisibility(root);
      }
    });

    function openSectionAddModal() {
      const modal = document.getElementById('ciSectionAddModal');
      if (modal) {
        modal.style.display = 'block';
        syncSectionFormVisibility(modal.querySelector('[data-section-fields-root]'));
      }
    }

    function openSectionEditModal(btn) {
      const modal = document.getElementById('ciSectionEditModal');
      const form = document.getElementById('ciSectionEditForm');
      if (!modal || !form) return;

      const sec = JSON.parse(btn.getAttribute('data-edit-section') || '{}');
      form.action = btn.getAttribute('data-update-url');

      const root = form.querySelector('[data-section-fields-root]');
      const setVal = (key, val) => {
        const el = root.querySelector('[data-sec-input="' + key + '"]');
        if (!el) return;
        if (el.type === 'checkbox') {
          el.checked = Boolean(val);
        } else {
          el.value = val ?? '';
        }
      };

      setVal('section_type', sec.section_type || 'articles_grid');
      setVal('layout', sec.layout || '4col');
      setVal('title', sec.title || '');
      setVal('subtitle', sec.subtitle || '');
      setVal('category_id', sec.category_id || '');
      setVal('city_id', sec.city_id || '');
      setVal('article_type', sec.article_type || '');
      setVal('person_type', sec.person_type || 'all');
      setVal('article_id', sec.article_id || '');
      setVal('sort_by', sec.sort_by || 'latest');
      setVal('items_limit', sec.items_limit || 4);
      setVal('background_tone', sec.background_tone || 'default');
      setVal('sort_order', sec.sort_order ?? '');
      setVal('cta_label', sec.cta_label || '');
      setVal('cta_url', sec.cta_url || '');
      setVal('body', sec.body || '');
      setVal('is_active', sec.is_active !== false);

      const citySet = new Set((sec.target_city_ids || []).map((id) => String(id)));
      root.querySelectorAll('[data-sec-city-checkbox]').forEach((cb) => {
        cb.checked = citySet.has(cb.getAttribute('data-sec-city-checkbox'));
      });

      syncSectionFormVisibility(root);
      modal.style.display = 'block';
    }

    function closeSectionModal(id) {
      const modal = document.getElementById(id);
      if (modal) modal.style.display = 'none';
    }
  </script>
  @endpush
@endonce
