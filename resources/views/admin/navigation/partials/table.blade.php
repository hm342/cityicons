<div style="border:1px solid var(--border-color); border-radius:8px; overflow:hidden;">
  <div style="background:#fafafc; padding:12px 16px; border-bottom:1px solid var(--border-color); display:flex; align-items:center; justify-content:space-between;">
    <strong style="font-size:13px;">{{ $groupTitle }}</strong>
    <span style="font-size:12px; color:var(--text-muted);">{{ $items->count() }} item(s)</span>
  </div>

  <div class="table-responsive">
    <table class="admin-table">
      <thead>
        <tr>
          <th style="width:70px;">Order</th>
          <th>Label</th>
          <th>Type &amp; Target</th>
          <th>Scope</th>
          <th>Status</th>
          <th style="text-align:right;">Controls</th>
        </tr>
      </thead>
      <tbody>
        @forelse($items as $item)
          <tr>
            <td style="white-space:nowrap;">
              <form action="{{ route('admin.navigation.move', $item->id) }}" method="POST" style="display:inline;">
                @csrf
                <input type="hidden" name="direction" value="up">
                <button type="submit" class="btn btn-secondary btn-sm" title="Move Up"><i class="fa-solid fa-arrow-up"></i></button>
              </form>
              <form action="{{ route('admin.navigation.move', $item->id) }}" method="POST" style="display:inline;">
                @csrf
                <input type="hidden" name="direction" value="down">
                <button type="submit" class="btn btn-secondary btn-sm" title="Move Down"><i class="fa-solid fa-arrow-down"></i></button>
              </form>
            </td>
            <td>
              <form action="{{ route('admin.navigation.update', $item->id) }}" method="POST" style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
                @csrf
                @method('PUT')
                <input type="hidden" name="group" value="{{ $item->group }}">
                <input type="hidden" name="type" value="{{ $item->type }}">
                <input type="hidden" name="category_id" value="{{ $item->category_id }}">
                <input type="hidden" name="page_id" value="{{ $item->page_id }}">
                <input type="hidden" name="target" value="{{ $item->target }}">
                <input type="hidden" name="scope" value="{{ $item->scope }}">
                <input type="hidden" name="sort_order" value="{{ $item->sort_order }}">
                @if($item->is_active)
                  <input type="hidden" name="is_active" value="1">
                @endif
                @if($item->open_in_new_tab)
                  <input type="hidden" name="open_in_new_tab" value="1">
                @endif
                <input type="text" name="label" value="{{ $item->label }}" class="form-control" style="max-width:190px; padding:6px 10px; font-weight:600;">
                <button type="submit" class="btn btn-secondary btn-sm" title="Save Label">Save</button>
              </form>
            </td>
            <td>
              <span class="badge" style="background:#f4f4f7; color:#333;">{{ strtoupper($item->type) }}</span>
              <span style="font-size:12px; color:var(--text-muted); margin-left:4px;">
                {{ $item->type === 'category' ? '/category/' . ($item->category?->slug ?: $item->target) : $item->target }}
              </span>
            </td>
            <td>
              <span class="badge badge-info">{{ ucfirst($item->scope) }}</span>
            </td>
            <td>
              <form action="{{ route('admin.navigation.toggle', $item->id) }}" method="POST" style="display:inline;">
                @csrf
                <button type="submit" class="badge {{ $item->is_active ? 'badge-success' : 'badge-warning' }}" style="border:none; cursor:pointer;">
                  {{ $item->is_active ? 'Active' : 'Hidden' }}
                </button>
              </form>
            </td>
            <td style="text-align:right; white-space:nowrap;">
              <button
                type="button"
                class="btn btn-secondary btn-sm"
                data-edit-nav='@json($item)'
                data-update-url="{{ route('admin.navigation.update', $item->id) }}"
                onclick="openNavEditModal(this)"
                title="Edit Link Details"
              >
                <i class="fa-solid fa-pen"></i> Edit
              </button>
              <form action="{{ route('admin.navigation.destroy', $item->id) }}" method="POST" style="display:inline;" onsubmit="return confirm('Remove this navigation link?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-danger btn-sm" title="Delete">
                  <i class="fa-solid fa-trash"></i>
                </button>
              </form>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="6" style="text-align:center; padding:24px; color:var(--text-muted);">
              No links in this navigation group yet. Use the "Add Link / Category" tab to add one.
            </td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>
