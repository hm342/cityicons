@props([
  'tags' => collect(),
  'selectedIds' => [],
])

@php
  $selectedList = collect(old('tags', $selectedIds))->map(fn ($v) => (int) $v)->all();
  $uid = 'tag-picker-' . uniqid();
@endphp

<div class="ci-tag-picker" id="{{ $uid }}">
  <input type="hidden" name="tags_present" value="1">

  <div style="display:flex; align-items:center; justify-content:space-between; gap:8px; margin-bottom:8px;">
    <input
      type="text"
      class="form-control"
      placeholder="Search tags..."
      style="padding:7px 10px; font-size:12px;"
      oninput="filterAdminTagPicker('{{ $uid }}', this.value)"
    >
    <span class="badge badge-info" style="white-space:nowrap; font-size:11px;" data-tag-count>
      {{ count($selectedList) }} selected
    </span>
  </div>

  <div style="max-height:150px; overflow-y:auto; border:1px solid var(--border-color); border-radius:8px; padding:8px; display:flex; flex-wrap:wrap; gap:6px; background:#fafbfd;" data-tag-list>
    @forelse($tags as $tag)
      @php $checked = in_array((int) $tag->id, $selectedList, true); @endphp
      <label
        data-tag-item
        data-tag-name="{{ strtolower($tag->name) }}"
        data-city-id="{{ $tag->city_id ?? '' }}"
        style="display:inline-flex; align-items:center; gap:5px; padding:4px 9px; border-radius:999px; border:1px solid {{ $checked ? 'var(--primary)' : 'var(--border-color)' }}; background:{{ $checked ? 'var(--primary-light)' : '#ffffff' }}; font-size:11px; font-weight:600; cursor:pointer; color:{{ $checked ? 'var(--primary-dark)' : 'var(--text-dark)' }};"
      >
        <input
          type="checkbox"
          name="tags[]"
          value="{{ $tag->id }}"
          {{ $checked ? 'checked' : '' }}
          style="accent-color:var(--primary);"
          onchange="refreshTagPickerCount('{{ $uid }}', this)"
        >
        <span>#{{ $tag->name }}</span>
      </label>
    @empty
      <span style="font-size:12px; color:var(--text-muted); padding:4px;">No tags available yet.</span>
    @endforelse
  </div>
</div>

@once
<script>
  function filterAdminTagPicker(containerId, query) {
    const root = document.getElementById(containerId);
    if (!root) return;
    const term = (query || '').trim().toLowerCase();
    root.querySelectorAll('[data-tag-item]').forEach((item) => {
      const matchSearch = !term || (item.dataset.tagName || '').includes(term);
      const matchCity = item.dataset.cityHidden !== '1';
      item.style.display = (matchSearch && matchCity) ? 'inline-flex' : 'none';
    });
  }

  function refreshTagPickerCount(containerId, input) {
    const root = document.getElementById(containerId);
    if (!root) return;
    const label = input?.closest('[data-tag-item]');
    if (label && input) {
      label.style.borderColor = input.checked ? 'var(--primary)' : 'var(--border-color)';
      label.style.background = input.checked ? 'var(--primary-light)' : '#ffffff';
      label.style.color = input.checked ? 'var(--primary-dark)' : 'var(--text-dark)';
    }
    const count = root.querySelectorAll('input[type="checkbox"]:checked').length;
    const badge = root.querySelector('[data-tag-count]');
    if (badge) badge.textContent = count + ' selected';
  }
</script>
@endonce
