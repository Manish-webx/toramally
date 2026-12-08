@extends('admin.layout', [
    'title' => $isEdit ? 'Edit ' . ucfirst($item->type) . ': ' . $item->name : 'Add Craft or Collection',
    'header' => $isEdit ? 'Edit: ' . $item->name : 'New Craft / Collection',
])

@section('content')
<div style="margin-bottom:18px">
    <a href="{{ route('admin.crafts.index') }}" class="btn-atelier btn-atelier-secondary btn-atelier-sm">← Back to Crafts &amp; Collections</a>
</div>

@php
    $macroStyles = ['velvet', 'patina', 'scarring', 'miniature', 'tattoo', 'carving', 'bespoke'];
    $houseColours = ['Forest Green', 'Cognac', 'Dark Brown', 'Oxblood', 'Tan', 'Tobacco', 'Black', 'Burgundy', 'Navy', 'Beige', 'Ivory'];
@endphp

<form action="{{ $isEdit ? route('admin.crafts.update', $item->id) : route('admin.crafts.store') }}" method="POST" enctype="multipart/form-data">
    @csrf
    <div class="row g-4">
        <div class="col-12 col-lg-8">
            <div class="card-custom">
                <div class="card-title">Core Details</div>
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label-custom">Type *</label>
                        <select name="type" class="form-control-custom" id="craftTypeSelect">
                            <option value="craft" {{ old('type', $item->type) === 'craft' ? 'selected' : '' }}>Craft (Mega-Menu &amp; Ladder)</option>
                            <option value="collection" {{ old('type', $item->type) === 'collection' ? 'selected' : '' }}>Editorial Collection (Shop Menu)</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label-custom">Name *</label>
                        <input type="text" name="name" id="craftNameInput" class="form-control-custom" value="{{ old('name', $item->name) }}" required placeholder="e.g. Velvet, Patina">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label-custom">URL Slug</label>
                        <input type="text" name="slug" id="craftSlugInput" class="form-control-custom" value="{{ old('slug', $item->slug) }}" placeholder="Auto-generated if blank">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label-custom">Scale Word</label>
                        <input type="text" name="scale_word" class="form-control-custom" value="{{ old('scale_word', $item->scale_word) }}" placeholder="e.g. Effortless, Quiet, Marked">
                    </div>
                    <div class="col-md-8">
                        <label class="form-label-custom">Tagline (Shown under name in Mega-Menu)</label>
                        <input type="text" name="tagline" class="form-control-custom" value="{{ old('tagline', $item->tagline) }}" placeholder="e.g. Soft, everyday / Colour, by hand">
                    </div>

                    <div class="col-12">
                        <label class="form-label-custom">Description</label>
                        <textarea name="description" rows="3" class="form-control-custom" placeholder="Editorial description shown on the craft page...">{{ old('description', $item->description) }}</textarea>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label-custom">Starting Price (INR)</label>
                        <input type="number" min="0" name="from_price" class="form-control-custom" value="{{ old('from_price', $item->from_price) }}" placeholder="Leave blank for By Commission">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label-custom">Lead Time (Weeks)</label>
                        <input type="text" name="lead_weeks" class="form-control-custom" value="{{ old('lead_weeks', $item->lead_weeks) }}" placeholder="e.g. 4 to 6">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label-custom">Buy Mode Note</label>
                        <input type="text" name="buy_mode_note" class="form-control-custom" value="{{ old('buy_mode_note', $item->buy_mode_note) }}" placeholder="e.g. Add to Bag / Commission">
                    </div>
                </div>
            </div>

            <div class="card-custom">
                <div class="card-title">How It Is Made (3 Steps on Craft Page)</div>
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label-custom">1. The Material</label>
                        <input type="text" name="how_1" class="form-control-custom" value="{{ old('how_1', $item->how_1) }}">
                    </div>
                    <div class="col-12">
                        <label class="form-label-custom">2. The Hand</label>
                        <input type="text" name="how_2" class="form-control-custom" value="{{ old('how_2', $item->how_2) }}">
                    </div>
                    <div class="col-12">
                        <label class="form-label-custom">3. The Result</label>
                        <input type="text" name="how_3" class="form-control-custom" value="{{ old('how_3', $item->how_3) }}">
                    </div>
                </div>
            </div>

            <div class="card-custom">
                <div class="card-title">SEO Metadata (Optional)</div>
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label-custom">SEO Title</label>
                        <input type="text" name="seo_title" class="form-control-custom" value="{{ old('seo_title', $item->seo_title) }}">
                    </div>
                    <div class="col-12">
                        <label class="form-label-custom">SEO Description</label>
                        <textarea name="seo_desc" rows="2" class="form-control-custom">{{ old('seo_desc', $item->seo_desc) }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-4">
            <div class="card-custom">
                <div class="card-title">Mega-Menu &amp; Ladder Visual</div>
                <div id="craftTilePreview" style="width:100%;aspect-ratio:1;border-radius:6px;overflow:hidden;border:1px solid var(--line);margin-bottom:14px;background:#222">
                    @if(!empty($visual['image']))
                        <img src="{{ asset($visual['image']) }}" alt="{{ $item->name }}" style="width:100%;height:100%;object-fit:cover;display:block">
                    @endif
                </div>

                <div class="mb-3">
                    <label class="form-label-custom">SVG Texture Style (when no photo uploaded)</label>
                    <select name="macro_style" id="macroStyleSelect" class="form-control-custom">
                        @foreach($macroStyles as $ms)
                            <option value="{{ $ms }}" {{ old('macro_style', $visual['macro_style'] ?? $item->slug) === $ms ? 'selected' : '' }}>{{ ucfirst($ms) }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label-custom">Texture Colour (Name or #Hex)</label>
                    <input type="text" name="macro_colour" id="macroColourInput" list="houseColoursList" class="form-control-custom" value="{{ old('macro_colour', $visual['colour'] ?? 'Oxblood') }}" placeholder="e.g. Forest Green or #26412f">
                    <datalist id="houseColoursList">
                        @foreach($houseColours as $hc)
                            <option value="{{ $hc }}">
                        @endforeach
                    </datalist>
                </div>

                <div class="mb-3">
                    <label class="form-label-custom">Upload Custom Photo (Replaces SVG Tile)</label>
                    <input type="hidden" name="existing_image" value="{{ $visual['image'] ?? '' }}">
                    <input type="file" name="image_file" class="form-control-custom" accept=".jpg,.jpeg,.png,.webp,.svg" style="padding:6px">
                    @if(!empty($visual['image']))
                        <label style="display:flex;align-items:center;gap:6px;margin-top:8px;font-size:12px;color:#b91c1c;cursor:pointer">
                            <input type="checkbox" name="remove_image" value="1"> Remove uploaded photo (use SVG tile)
                        </label>
                    @endif
                </div>
            </div>

            <div class="card-custom">
                <div class="card-title">Display &amp; Ordering</div>
                <div class="mb-3">
                    <label class="form-label-custom">Sort Order</label>
                    <input type="number" name="sort" class="form-control-custom" value="{{ old('sort', $item->sort ?? 10) }}">
                </div>
                <div class="mb-2">
                    <label style="display:flex;align-items:center;gap:8px;font-size:13px;cursor:pointer">
                        <input type="checkbox" name="on_ladder" value="1" {{ old('on_ladder', $item->on_ladder) ? 'checked' : '' }} style="width:16px;height:16px;accent-color:var(--green-900)">
                        Show on Craft Ladder
                    </label>
                </div>
                <div class="mb-4">
                    <label style="display:flex;align-items:center;gap:8px;font-size:13px;cursor:pointer">
                        <input type="checkbox" name="active" value="1" {{ old('active', $item->active) ? 'checked' : '' }} style="width:16px;height:16px;accent-color:var(--green-900)">
                        Active (Visible on website &amp; mega-menu)
                    </label>
                </div>

                <button type="submit" class="btn-atelier btn-atelier-primary" style="width:100%;justify-content:center;padding:12px">
                    {{ $isEdit ? 'Save Changes' : 'Create Craft / Collection' }}
                </button>
            </div>
        </div>
    </div>
</form>

<script src="{{ asset('assets/js/draw.js') }}"></script>
<script>
(function() {
    const preview = document.getElementById('craftTilePreview');
    const styleSel = document.getElementById('macroStyleSelect');
    const colInput = document.getElementById('macroColourInput');
    const hasImg = !!preview.querySelector('img');

    function updatePreview() {
        if (hasImg) return;
        if (window.TMDraw && window.TMDraw.macroSVG) {
            preview.innerHTML = window.TMDraw.macroSVG(styleSel.value || 'patina', colInput.value || 'Oxblood');
            const svg = preview.querySelector('svg');
            if (svg) { svg.style.width = '100%'; svg.style.height = '100%'; svg.style.display = 'block'; }
        }
    }

    updatePreview();
    styleSel.addEventListener('change', updatePreview);
    colInput.addEventListener('input', updatePreview);

    @if(!$isEdit)
    const nameInput = document.getElementById('craftNameInput');
    const slugInput = document.getElementById('craftSlugInput');
    let slugEdited = false;
    slugInput.addEventListener('input', () => { slugEdited = slugInput.value.trim().length > 0; });
    nameInput.addEventListener('input', () => {
        if (!slugEdited) {
            slugInput.value = nameInput.value.toLowerCase().trim().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
        }
    });
    @endif
})();
</script>
@endsection
