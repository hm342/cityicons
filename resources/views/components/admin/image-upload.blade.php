@props([
  'name',
  'label' => 'Upload Image',
  'currentImage' => null,
  'helper' => 'Choose a PNG, JPG, or WebP file from your computer (max 5 MB).',
  'previewShape' => 'rect',
  'previewFit' => 'cover',
  'previewBg' => 'light',
  'removeName' => null,
])

@php
  $inputId = 'file-' . str_replace(['_', '.'], '-', $name) . '-' . \Illuminate\Support\Str::random(6);
  $previewId = 'preview-' . $inputId;
  $removeField = $removeName ?? ('remove_' . $name);
  $fit = $previewFit === 'contain' ? 'contain' : 'cover';
  $bgStyle = $previewBg === 'dark' ? 'background:#141418; padding:14px; border-radius:8px;' : '';
@endphp

<div class="form-group admin-upload-box" style="margin-bottom:0;" data-upload-wrapper>
  <label class="form-label" for="{{ $inputId }}">{{ $label }}</label>

  <div
    id="{{ $previewId }}"
    style="margin-bottom:12px; {{ $currentImage ? '' : 'display:none;' }} text-align:center; {{ $bgStyle }}"
    data-upload-preview-wrap
  >
    <img
      src="{{ $currentImage ?? '' }}"
      alt="Preview"
      data-upload-preview-img
      style="{{ $previewShape === 'circle' ? 'width:104px; height:104px; border-radius:50%;' : ($fit === 'contain' ? 'max-width:100%; max-height:96px; width:auto; border-radius:6px;' : 'width:100%; max-height:170px; border-radius:8px;') }} object-fit:{{ $fit }}; border:1px solid var(--border-color); display:inline-block;"
    >
  </div>

  <label
    for="{{ $inputId }}"
    style="display:flex; align-items:center; justify-content:center; gap:10px; padding:14px 16px; border:2px dashed #cfd4e2; border-radius:10px; background:#fafbfd; cursor:pointer; font-size:13px; font-weight:600; color:var(--text-dark); transition:all 0.15s;"
  >
    <i class="fa-solid fa-cloud-arrow-up" style="color:var(--primary); font-size:16px;"></i>
    <span data-upload-filename>{{ $currentImage ? 'Choose New Local Image File' : 'Choose Image File from Device' }}</span>
  </label>

  <input
    type="file"
    id="{{ $inputId }}"
    name="{{ $name }}"
    accept=".jpg,.jpeg,.png,.webp,.gif,.avif"
    data-local-upload
    style="display:none;"
  >

  @if($helper)
    <div class="form-text" style="margin-top:6px;">{{ $helper }}</div>
  @endif

  @if($currentImage)
    <label style="display:inline-flex; align-items:center; gap:6px; margin-top:8px; font-size:12px; color:#b91c1c; cursor:pointer;">
      <input type="checkbox" name="{{ $removeField }}" value="1" style="accent-color:#dc2626;">
      <span>Remove current image</span>
    </label>
  @endif
</div>
