@props([
  'prefix' => 'new',
  'categories' => collect(),
  'cities' => collect(),
  'articles' => collect(),
])

<div data-section-fields-root>
  <div class="admin-grid-2">
    <div class="form-group">
      <label class="form-label" for="{{ $prefix }}_section_type">Section Type *</label>
      <select id="{{ $prefix }}_section_type" name="section_type" class="form-control" data-sec-input="section_type" required>
        @foreach(\App\Models\PageSection::SECTION_TYPES as $tKey => $tLabel)
          <option value="{{ $tKey }}" {{ $prefix === 'add' && $tKey === 'articles_grid' ? 'selected' : '' }}>{{ $tLabel }}</option>
        @endforeach
      </select>
    </div>

    <div class="form-group" data-sec-group="layout">
      <label class="form-label" for="{{ $prefix }}_layout">Layout Style *</label>
      <select id="{{ $prefix }}_layout" name="layout" class="form-control" data-sec-input="layout">
        @foreach(\App\Models\PageSection::LAYOUT_OPTIONS as $lKey => $lLabel)
          <option value="{{ $lKey }}">{{ $lLabel }}</option>
        @endforeach
      </select>
    </div>
  </div>

  <div class="admin-grid-2">
    <div class="form-group">
      <label class="form-label" for="{{ $prefix }}_title">Section Heading</label>
      <input type="text" id="{{ $prefix }}_title" name="title" class="form-control" data-sec-input="title" placeholder="e.g. Beauty & Aesthetics, Cover Story">
    </div>
    <div class="form-group">
      <label class="form-label" for="{{ $prefix }}_subtitle">Optional Intro Line</label>
      <input type="text" id="{{ $prefix }}_subtitle" name="subtitle" class="form-control" data-sec-input="subtitle" placeholder="Leave blank for clean unboxed heading">
    </div>
  </div>

  <div class="admin-grid-3" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(170px, 1fr)); gap:12px;">
    <div class="form-group" data-sec-group="category">
      <label class="form-label" for="{{ $prefix }}_category_id">Category Filter</label>
      <select id="{{ $prefix }}_category_id" name="category_id" class="form-control" data-sec-input="category_id">
        <option value="">All Categories</option>
        @foreach($categories as $cat)
          <option value="{{ $cat->id }}">{{ $cat->name }} ({{ $cat->type }})</option>
        @endforeach
      </select>
    </div>

    <div class="form-group" data-sec-group="city">
      <label class="form-label" for="{{ $prefix }}_city_id">Primary City Filter</label>
      <select id="{{ $prefix }}_city_id" name="city_id" class="form-control" data-sec-input="city_id">
        <option value="">All India / Any City</option>
        @foreach($cities as $c)
          <option value="{{ $c->id }}">{{ $c->name }}</option>
        @endforeach
      </select>
    </div>

    <div class="form-group" data-sec-group="article_type">
      <label class="form-label" for="{{ $prefix }}_article_type">Article Format</label>
      <select id="{{ $prefix }}_article_type" name="article_type" class="form-control" data-sec-input="article_type">
        <option value="">Any Format</option>
        <option value="article">Feature Article</option>
        <option value="story">Longform Story</option>
        <option value="in-city">City Dispatch</option>
      </select>
    </div>

    <div class="form-group" data-sec-group="person_type">
      <label class="form-label" for="{{ $prefix }}_person_type">People Tier</label>
      <select id="{{ $prefix }}_person_type" name="person_type" class="form-control" data-sec-input="person_type">
        <option value="all">All People</option>
        <option value="icon">Icons Only</option>
        <option value="rising">Rising Only</option>
        <option value="voice">Voices Only</option>
      </select>
    </div>
  </div>

  <div class="form-group" data-sec-group="pinned_article">
    <label class="form-label" for="{{ $prefix }}_article_id">Pin Specific Cover Article (Optional)</label>
    <select id="{{ $prefix }}_article_id" name="article_id" class="form-control" data-sec-input="article_id">
      <option value="">Auto (Latest Cover / Featured Story)</option>
      @foreach($articles as $art)
        <option value="{{ $art->id }}">{{ $art->title }}</option>
      @endforeach
    </select>
  </div>

  <div class="form-group" data-sec-group="target_cities">
    <label class="form-label">Or Filter Multiple Cities (Leave unchecked for all)</label>
    <div class="role-city-grid">
      @foreach($cities as $c)
        <label class="role-city-chip" style="padding:6px 10px;">
          <input type="checkbox" name="target_city_ids[]" value="{{ $c->id }}" data-sec-city-checkbox="{{ $c->id }}">
          <span style="font-weight:600; font-size:12px;">{{ $c->name }}</span>
        </label>
      @endforeach
    </div>
  </div>

  <div class="admin-grid-3" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(150px, 1fr)); gap:12px;">
    <div class="form-group" data-sec-group="sort_by">
      <label class="form-label" for="{{ $prefix }}_sort_by">Sort Order *</label>
      <select id="{{ $prefix }}_sort_by" name="sort_by" class="form-control" data-sec-input="sort_by">
        @foreach(\App\Models\PageSection::SORT_OPTIONS as $sKey => $sLabel)
          <option value="{{ $sKey }}">{{ $sLabel }}</option>
        @endforeach
      </select>
    </div>

    <div class="form-group" data-sec-group="items_limit">
      <label class="form-label" for="{{ $prefix }}_items_limit">Display Limit *</label>
      <input type="number" id="{{ $prefix }}_items_limit" name="items_limit" value="4" min="1" max="48" class="form-control" data-sec-input="items_limit">
    </div>

    <div class="form-group">
      <label class="form-label" for="{{ $prefix }}_background_tone">Surface Tone</label>
      <select id="{{ $prefix }}_background_tone" name="background_tone" class="form-control" data-sec-input="background_tone">
        @foreach(\App\Models\PageSection::BACKGROUND_TONES as $bKey => $bLabel)
          <option value="{{ $bKey }}">{{ $bLabel }}</option>
        @endforeach
      </select>
    </div>

    <div class="form-group">
      <label class="form-label" for="{{ $prefix }}_sort_order">Position Order</label>
      <input type="number" id="{{ $prefix }}_sort_order" name="sort_order" min="0" class="form-control" data-sec-input="sort_order" placeholder="Auto">
    </div>
  </div>

  <div class="admin-grid-2">
    <div class="form-group">
      <label class="form-label" for="{{ $prefix }}_cta_label">Action / Explore Link Text</label>
      <input type="text" id="{{ $prefix }}_cta_label" name="cta_label" class="form-control" data-sec-input="cta_label" placeholder="Auto (e.g. Explore All Stories)">
    </div>
    <div class="form-group">
      <label class="form-label" for="{{ $prefix }}_cta_url">Action URL (Optional Override)</label>
      <input type="text" id="{{ $prefix }}_cta_url" name="cta_url" class="form-control" data-sec-input="cta_url" placeholder="Auto from category / section (or /p/slug)">
    </div>
  </div>

  <div class="form-group" data-sec-group="image">
    <label class="form-label" for="{{ $prefix }}_image_file">Custom Banner / Hero Image (Optional)</label>
    <input type="file" id="{{ $prefix }}_image_file" name="image_file" accept="image/*" class="form-control">
  </div>

  <div class="form-group" data-sec-group="body">
    <label class="form-label" for="{{ $prefix }}_body">Editorial HTML Content (For Rich Content Blocks)</label>
    <textarea id="{{ $prefix }}_body" name="body" rows="4" class="form-control" data-sec-input="body" placeholder="Enter editorial copy or HTML markup..."></textarea>
  </div>

  <label style="display:inline-flex; align-items:center; gap:8px; cursor:pointer; font-size:13px; font-weight:700; margin-top:4px;">
    <input type="checkbox" name="is_active" value="1" checked data-sec-input="is_active" style="accent-color:var(--primary); width:16px; height:16px;">
    <span>Visible / Published Section</span>
  </label>
</div>
