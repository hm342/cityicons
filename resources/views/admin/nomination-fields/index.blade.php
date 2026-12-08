@extends('layouts.admin')

@section('header_title', 'Nomination Form Builder')

@section('content')

  <div class="card">
    <div class="card-header">
      <div>
        <h2 class="card-title"><i class="fa-solid fa-list-check" style="color:var(--primary); margin-right:8px;"></i> Public Nomination Form Fields</h2>
        <div class="form-text">
          Add new fields, customize question labels, set dropdown choices, reorder questions, or toggle visibility on the public nomination form.
        </div>
      </div>
      <div style="display:flex; gap:10px;">
        <a href="{{ url('/nominate') }}" target="_blank" class="btn btn-secondary btn-sm">
          <i class="fa-solid fa-arrow-up-right-from-square"></i> Preview Form
        </a>
        <a href="{{ route('admin.nominations.index') }}" class="btn btn-dark btn-sm">
          <i class="fa-solid fa-inbox"></i> Nominations Inbox
        </a>
      </div>
    </div>

    <!-- Add New Custom Field -->
    <div style="background:#f8fafc; border:1px solid var(--border-color); border-radius:8px; padding:20px; margin-bottom:24px;">
      <h3 style="font-size:14px; font-weight:700; margin-bottom:14px;">
        <i class="fa-solid fa-plus-circle" style="color:var(--primary); margin-right:6px;"></i> Add New Question / Field
      </h3>
      <form action="{{ route('admin.nomination-fields.store') }}" method="POST">
        @csrf

        <div class="admin-grid-2">
          <div class="form-group">
            <label class="form-label" for="add_label">Question / Field Label *</label>
            <input type="text" id="add_label" name="label" required class="form-control" placeholder="e.g. Notable Awards or Recognition">
          </div>

          <div class="form-group">
            <label class="form-label" for="add_section">Section Heading</label>
            <input type="text" id="add_section" name="section_title" class="form-control" value="1. Nominee Information" placeholder="e.g. 1. Nominee Information">
          </div>
        </div>

        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); gap:14px;">
          <div class="form-group">
            <label class="form-label" for="add_type">Answer Format *</label>
            <select id="add_type" name="type" class="form-control">
              @foreach($fieldTypes as $tKey => $tLabel)
                <option value="{{ $tKey }}">{{ $tLabel }}</option>
              @endforeach
            </select>
          </div>

          <div class="form-group">
            <label class="form-label" for="add_width">Column Layout *</label>
            <select id="add_width" name="width" class="form-control">
              <option value="full">Full Width Row</option>
              <option value="half">Half Width (2-Column Grid)</option>
            </select>
          </div>

          <div class="form-group">
            <label class="form-label" for="add_placeholder">Placeholder Hint</label>
            <input type="text" id="add_placeholder" name="placeholder" class="form-control" placeholder="Optional example hint...">
          </div>
        </div>

        <div class="admin-grid-2">
          <div class="form-group">
            <label class="form-label" for="add_options">Dropdown Choices (for Dropdown type)</label>
            <textarea id="add_options" name="options_text" rows="2" class="form-control" placeholder="Option 1, Option 2, Option 3 (or one per line)"></textarea>
          </div>

          <div class="form-group">
            <label class="form-label" for="add_helper">Helper Note Below Field</label>
            <input type="text" id="add_helper" name="helper_text" class="form-control" placeholder="Optional editorial note for the nominator...">
          </div>
        </div>

        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:14px; margin-top:4px;">
          <div style="display:flex; gap:18px;">
            <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-size:13px; font-weight:600;">
              <input type="checkbox" name="is_required" value="1" style="accent-color:var(--primary); width:16px; height:16px;">
              <span>Required Field (*)</span>
            </label>
            <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-size:13px; font-weight:600;">
              <input type="checkbox" name="is_active" value="1" checked style="accent-color:var(--primary); width:16px; height:16px;">
              <span>Visible on Public Form</span>
            </label>
          </div>

          <button type="submit" class="btn btn-primary btn-sm">
            <i class="fa-solid fa-plus"></i> Add Form Field
          </button>
        </div>
      </form>
    </div>

    <!-- Existing Fields Table -->
    <div class="table-responsive">
      <table class="admin-table">
        <thead>
          <tr>
            <th style="width:76px;">Order</th>
            <th>Question Label &amp; Key</th>
            <th>Section</th>
            <th>Format</th>
            <th>Status</th>
            <th style="text-align:right;">Edit / Actions</th>
          </tr>
        </thead>
        <tbody>
          @foreach($fields as $field)
            <tr>
              <td style="white-space:nowrap;">
                <form action="{{ route('admin.nomination-fields.move', $field->id) }}" method="POST" style="display:inline;">
                  @csrf
                  <input type="hidden" name="direction" value="up">
                  <button type="submit" class="btn btn-secondary btn-sm" title="Move Up" style="padding:4px 7px;">
                    <i class="fa-solid fa-arrow-up"></i>
                  </button>
                </form>
                <form action="{{ route('admin.nomination-fields.move', $field->id) }}" method="POST" style="display:inline;">
                  @csrf
                  <input type="hidden" name="direction" value="down">
                  <button type="submit" class="btn btn-secondary btn-sm" title="Move Down" style="padding:4px 7px;">
                    <i class="fa-solid fa-arrow-down"></i>
                  </button>
                </form>
              </td>
              <td>
                <div style="font-weight:700; color:var(--text-dark);">
                  {{ $field->label }}
                  @if($field->is_required)
                    <span style="color:var(--primary);">*</span>
                  @endif
                </div>
                <div style="font-size:11px; color:var(--text-muted);">
                  <code>{{ $field->field_key }}</code> · {{ $field->width === 'half' ? 'Half Width' : 'Full Width' }}
                  @if($field->is_core)
                    · <span style="color:#0369a1; font-weight:600;">Core Mapped</span>
                  @endif
                </div>
              </td>
              <td style="font-size:12px; color:var(--text-muted);">{{ $field->section_title }}</td>
              <td>
                <span class="badge" style="background:#f1f5f9; color:#334155;">
                  {{ $fieldTypes[$field->type] ?? ucfirst($field->type) }}
                </span>
              </td>
              <td>
                @if($field->is_active)
                  <span class="badge badge-success">Active</span>
                @else
                  <span class="badge" style="background:#f1f2f6; color:#666;">Hidden</span>
                @endif
              </td>
              <td style="text-align:right; white-space:nowrap;">
                <button
                  type="button"
                  class="btn btn-secondary btn-sm"
                  onclick="document.getElementById('edit-field-{{ $field->id }}').style.display = document.getElementById('edit-field-{{ $field->id }}').style.display === 'none' ? 'table-row' : 'none';"
                >
                  <i class="fa-solid fa-pen"></i> Edit
                </button>
                <form action="{{ route('admin.nomination-fields.toggle', $field->id) }}" method="POST" style="display:inline;">
                  @csrf
                  <button type="submit" class="btn btn-secondary btn-sm" title="Toggle Visibility">
                    {{ $field->is_active ? 'Hide' : 'Show' }}
                  </button>
                </form>
                @if(!$field->is_core)
                  <form action="{{ route('admin.nomination-fields.destroy', $field->id) }}" method="POST" style="display:inline;" data-confirm="Delete field {{ $field->label }}?">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger btn-sm" title="Delete" aria-label="Delete field {{ $field->label }}">
                      <i class="fa-solid fa-trash"></i>
                    </button>
                  </form>
                @endif
              </td>
            </tr>
            <tr id="edit-field-{{ $field->id }}" style="display:none; background:#fafbfc;">
              <td colspan="6" style="padding:18px;">
                <form action="{{ route('admin.nomination-fields.update', $field->id) }}" method="POST">
                  @csrf
                  @method('PUT')

                  <div class="admin-grid-2">
                    <div class="form-group">
                      <label class="form-label">Question Label *</label>
                      <input type="text" name="label" value="{{ $field->label }}" required class="form-control">
                    </div>
                    <div class="form-group">
                      <label class="form-label">Section Heading</label>
                      <input type="text" name="section_title" value="{{ $field->section_title }}" class="form-control">
                    </div>
                  </div>

                  <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(150px, 1fr)); gap:12px;">
                    <div class="form-group">
                      <label class="form-label">Format</label>
                      <select name="type" class="form-control" @if($field->is_core) disabled @endif>
                        @foreach($fieldTypes as $tKey => $tLabel)
                          <option value="{{ $tKey }}" {{ $field->type === $tKey ? 'selected' : '' }}>{{ $tLabel }}</option>
                        @endforeach
                      </select>
                      @if($field->is_core)
                        <input type="hidden" name="type" value="{{ $field->type }}">
                      @endif
                    </div>

                    <div class="form-group">
                      <label class="form-label">Width</label>
                      <select name="width" class="form-control">
                        <option value="full" {{ $field->width === 'full' ? 'selected' : '' }}>Full Width</option>
                        <option value="half" {{ $field->width === 'half' ? 'selected' : '' }}>Half Width</option>
                      </select>
                    </div>

                    <div class="form-group">
                      <label class="form-label">Order #</label>
                      <input type="number" name="sort_order" value="{{ $field->sort_order }}" required class="form-control">
                    </div>

                    <div class="form-group">
                      <label class="form-label">Placeholder</label>
                      <input type="text" name="placeholder" value="{{ $field->placeholder }}" class="form-control">
                    </div>
                  </div>

                  <div class="admin-grid-2">
                    <div class="form-group">
                      <label class="form-label">Helper Text</label>
                      <input type="text" name="helper_text" value="{{ $field->helper_text }}" class="form-control">
                    </div>
                    @if($field->type === 'select' || !$field->is_core)
                      <div class="form-group">
                        <label class="form-label">Dropdown Options (comma or line separated)</label>
                        <input type="text" name="options_text" value="{{ is_array($field->options) ? implode(', ', $field->options) : '' }}" class="form-control">
                      </div>
                    @endif
                  </div>

                  <div style="display:flex; justify-content:space-between; align-items:center;">
                    <div style="display:flex; gap:18px;">
                      <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-size:13px; font-weight:600;">
                        <input type="checkbox" name="is_required" value="1" {{ $field->is_required ? 'checked' : '' }}>
                        <span>Required</span>
                      </label>
                      <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-size:13px; font-weight:600;">
                        <input type="checkbox" name="is_active" value="1" {{ $field->is_active ? 'checked' : '' }}>
                        <span>Active on Form</span>
                      </label>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm">
                      <i class="fa-solid fa-save"></i> Save Changes
                    </button>
                  </div>
                </form>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>

@endsection
