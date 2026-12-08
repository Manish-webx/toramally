@extends('admin.layout', ['title' => 'Bespoke Builder', 'header' => 'Bespoke 7-Step Builder'])

@section('content')
<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:18px">
    <div style="font-size:13px;color:var(--muted)">
        Customise every step, option, price, lead time, and label of the live <a href="{{ url('bespoke/build') }}" target="_blank" style="color:var(--green-900);font-weight:500">/bespoke/build</a> configurator.
    </div>
    <div style="display:flex;gap:10px;align-items:center">
        <a href="{{ url('bespoke/build') }}" target="_blank" class="btn-atelier btn-atelier-secondary btn-atelier-sm">
            Preview Live Builder ↗
        </a>
        <form action="{{ route('admin.builder.reset') }}" method="POST" onsubmit="return confirm('Restore all 7 steps and options back to factory defaults?');">
            @csrf
            <button type="submit" class="btn-atelier btn-atelier-danger btn-atelier-sm">Reset to Defaults</button>
        </form>
    </div>
</div>

<style>
    .b-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-bottom: 18px;
        border-bottom: 1px solid var(--line);
        padding-bottom: 10px;
    }
    .b-tab {
        padding: 8px 14px;
        border: 1px solid var(--line-strong);
        border-radius: 6px;
        background: #fff;
        color: var(--charcoal);
        font-size: 12.5px;
        font-weight: 500;
        cursor: pointer;
        transition: all .15s;
    }
    .b-tab:hover { border-color: var(--green-900); }
    .b-tab.active {
        background: var(--green-900);
        color: #fff;
        border-color: var(--green-900);
    }
    .b-pane { display: none; }
    .b-pane.active { display: block; }
    .b-row-card {
        border: 1px solid var(--line);
        border-radius: 8px;
        padding: 14px;
        margin-bottom: 12px;
        background: #fff;
    }
    .b-svg-thumb {
        width: 110px;
        height: 68px;
        border: 1px solid var(--line);
        border-radius: 6px;
        background: var(--ivory-50);
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
        flex-shrink: 0;
    }
    .b-svg-thumb svg, .b-svg-thumb img {
        width: 100%;
        height: 100%;
        object-fit: contain;
        display: block;
    }
    .b-check {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 12.5px;
        font-weight: 500;
        cursor: pointer;
        user-select: none;
    }
    .b-check input {
        width: 16px;
        height: 16px;
        accent-color: var(--green-900);
    }
    .b-sticky-save {
        position: sticky;
        bottom: 14px;
        z-index: 20;
        display: flex;
        justify-content: space-between;
        align-items: center;
        background: #fff;
        border: 1px solid var(--line-strong);
        box-shadow: 0 8px 24px rgba(31, 61, 43, 0.12);
        border-radius: 8px;
        padding: 12px 18px;
        margin-top: 20px;
    }
</style>

<div class="b-tabs" id="builderTabs">
    <button type="button" class="b-tab active" data-pane="pane-steps">Overview &amp; 7 Steps</button>
    <button type="button" class="b-tab" data-pane="pane-sil">1. Silhouettes</button>
    <button type="button" class="b-tab" data-pane="pane-col">2. Colours</button>
    <button type="button" class="b-tab" data-pane="pane-craft">3. Crafts</button>
    <button type="button" class="b-tab" data-pane="pane-art">4. Artworks</button>
    <button type="button" class="b-tab" data-pane="pane-mark">5. Personalise</button>
    <button type="button" class="b-tab" data-pane="pane-size">6. Sizing</button>
    <button type="button" class="b-tab" data-pane="pane-review">7. Review &amp; Rules</button>
</div>

<form action="{{ route('admin.builder.update') }}" method="POST" enctype="multipart/form-data" id="builderConfigForm">
    @csrf

    {{-- PANE 0: ALL 7 STEPS METADATA --}}
    <div class="b-pane active" id="pane-steps">
        <div class="card-custom">
            <div class="card-title">7-Step Flow Titles, Labels &amp; Visibility</div>
            <p style="font-size:12.5px;color:var(--muted);margin-bottom:14px">
                Customise the progress bar labels, page headings, and optional instructions for all 7 steps. Steps 1 and 7 are always active; Steps 2–6 can be toggled off if you want a shorter flow.
            </p>

            @foreach($builder['steps'] as $idx => $st)
                @php $isCore = in_array($st['key'], ['silhouette', 'review'], true); @endphp
                <div class="b-row-card">
                    <div class="row g-3 align-items-center">
                        <div class="col-md-2">
                            <span style="display:inline-block;font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.08em;color:var(--brass-600);margin-bottom:4px">
                                Step {{ $idx + 1 }} ({{ $st['key'] }})
                            </span>
                            <div>
                                @if($isCore)
                                    <input type="hidden" name="steps[{{ $st['key'] }}][enabled]" value="1">
                                    <span class="badge-custom badge-approved">Required</span>
                                @else
                                    <label class="b-check">
                                        <input type="checkbox" name="steps[{{ $st['key'] }}][enabled]" value="1" {{ !empty($st['enabled']) ? 'checked' : '' }}>
                                        Enabled
                                    </label>
                                @endif
                            </div>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label-custom">Progress Bar Label</label>
                            <input type="text" name="steps[{{ $st['key'] }}][label]" class="form-control-custom" value="{{ $st['label'] }}" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label-custom">Step Heading (H1)</label>
                            <input type="text" name="steps[{{ $st['key'] }}][title]" class="form-control-custom" value="{{ $st['title'] }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label-custom">Subtitle / Guidance (Optional)</label>
                            <input type="text" name="steps[{{ $st['key'] }}][subtitle]" class="form-control-custom" value="{{ $st['subtitle'] ?? '' }}" placeholder="Optional note shown under heading">
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- PANE 1: SILHOUETTES --}}
    <div class="b-pane" id="pane-sil">
        <div class="card-custom">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px">
                <div>
                    <div class="card-title" style="margin-bottom:2px">Step 1: Silhouettes</div>
                    <div style="font-size:12.5px;color:var(--muted)">Add, edit, price, reorder, or upload custom images for silhouettes shown in Step 1.</div>
                </div>
                <button type="button" class="btn-atelier btn-atelier-primary btn-atelier-sm" onclick="addSilhouetteRow()">+ Add Silhouette</button>
            </div>

            <div id="silhouettesContainer">
                @foreach($builder['silhouettes'] as $idx => $sil)
                    <div class="b-row-card sil-row">
                        <div class="row g-3 align-items-center">
                            <div class="col-auto">
                                <div class="b-svg-thumb sil-preview" data-shape="{{ $sil['shape'] ?? 'loafer' }}">
                                    @if(!empty($sil['image']))
                                        <img src="{{ asset($sil['image']) }}" alt="{{ $sil['name'] }}">
                                    @endif
                                </div>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label-custom">Silhouette Name *</label>
                                <input type="text" name="silhouettes[{{ $idx }}][name]" class="form-control-custom" value="{{ $sil['name'] }}" required>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label-custom">SVG Shape</label>
                                <select name="silhouettes[{{ $idx }}][shape]" class="form-control-custom sil-shape-select">
                                    @foreach($shapes as $sk => $sl)
                                        <option value="{{ $sk }}" {{ ($sil['shape'] ?? '') === $sk ? 'selected' : '' }}>{{ $sl }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label-custom">Base Price (INR)</label>
                                <input type="number" min="0" name="silhouettes[{{ $idx }}][price]" class="form-control-custom" value="{{ $sil['price'] }}" required>
                            </div>
                            <div class="col-md-1">
                                <label class="form-label-custom">Sort</label>
                                <input type="number" name="silhouettes[{{ $idx }}][sort]" class="form-control-custom" value="{{ $sil['sort'] ?? (($idx + 1) * 10) }}">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label-custom">Custom Photo (Opt.)</label>
                                <input type="hidden" name="silhouettes[{{ $idx }}][existing_image]" value="{{ $sil['image'] ?? '' }}">
                                <input type="file" name="silhouettes[{{ $idx }}][image_file]" class="form-control-custom" accept=".jpg,.jpeg,.png,.webp,.svg" style="padding:5px">
                                @if(!empty($sil['image']))
                                    <label class="b-check" style="margin-top:4px;font-size:11px;color:#b91c1c">
                                        <input type="checkbox" name="silhouettes[{{ $idx }}][remove_image]" value="1"> Remove photo
                                    </label>
                                @endif
                            </div>
                            <div class="col-auto ms-auto" style="display:flex;flex-direction:column;gap:6px;align-items:flex-end">
                                <div style="display:flex;gap:12px">
                                    <label class="b-check" title="Halves craft surcharge & skips shoe-only options">
                                        <input type="checkbox" name="silhouettes[{{ $idx }}][is_accessory]" value="1" {{ !empty($sil['is_accessory']) ? 'checked' : '' }}>
                                        Accessory
                                    </label>
                                    <label class="b-check">
                                        <input type="checkbox" name="silhouettes[{{ $idx }}][active]" value="1" {{ !empty($sil['active']) ? 'checked' : '' }}>
                                        Active
                                    </label>
                                </div>
                                <button type="button" class="btn-atelier btn-atelier-danger btn-atelier-sm" onclick="removeRow(this, '.sil-row', 1)">Delete</button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- PANE 2: COLOURS --}}
    <div class="b-pane" id="pane-col">
        <div class="card-custom">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px">
                <div>
                    <div class="card-title" style="margin-bottom:2px">Step 2: House Colours</div>
                    <div style="font-size:12.5px;color:var(--muted)">Manage the leather colour palette available in Step 2.</div>
                </div>
                <button type="button" class="btn-atelier btn-atelier-primary btn-atelier-sm" onclick="addColourRow()">+ Add Colour</button>
            </div>

            <div id="coloursContainer">
                @foreach($builder['colours'] as $idx => $col)
                    <div class="b-row-card col-row">
                        <div class="row g-3 align-items-center">
                            <div class="col-md-4">
                                <label class="form-label-custom">Colour Name *</label>
                                <input type="text" name="colours[{{ $idx }}][name]" class="form-control-custom" value="{{ $col['name'] }}" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label-custom">Hex Code</label>
                                <div style="display:flex;gap:8px;align-items:center">
                                    <input type="color" value="{{ $col['hex'] }}" class="col-picker" style="width:42px;height:36px;border:1px solid var(--line);border-radius:6px;padding:2px;cursor:pointer" oninput="this.nextElementSibling.value=this.value">
                                    <input type="text" name="colours[{{ $idx }}][hex]" class="form-control-custom" value="{{ $col['hex'] }}" pattern="^#[0-9a-fA-F]{6}$" oninput="if(/^#[0-9a-fA-F]{6}$/.test(this.value))this.previousElementSibling.value=this.value">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label-custom">Sort</label>
                                <input type="number" name="colours[{{ $idx }}][sort]" class="form-control-custom" value="{{ $col['sort'] ?? (($idx + 1) * 10) }}">
                            </div>
                            <div class="col-auto ms-auto" style="display:flex;gap:14px;align-items:center">
                                <label class="b-check">
                                    <input type="checkbox" name="colours[{{ $idx }}][active]" value="1" {{ !empty($col['active']) ? 'checked' : '' }}>
                                    Active
                                </label>
                                <button type="button" class="btn-atelier btn-atelier-danger btn-atelier-sm" onclick="removeRow(this, '.col-row', 1)">Delete</button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="card-custom">
            <div class="card-title">Custom Colour Option</div>
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="b-check" style="margin-top:24px">
                        <input type="checkbox" name="colour_options[allow_custom]" value="1" {{ !empty($builder['colour_options']['allow_custom']) ? 'checked' : '' }}>
                        Allow "Custom" colour input
                    </label>
                </div>
                <div class="col-md-3">
                    <label class="form-label-custom">Button Label</label>
                    <input type="text" name="colour_options[custom_label]" class="form-control-custom" value="{{ $builder['colour_options']['custom_label'] }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label-custom">Extra Delivery Weeks</label>
                    <input type="number" min="0" name="colour_options[custom_extra_weeks]" class="form-control-custom" value="{{ $builder['colour_options']['custom_extra_weeks'] }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label-custom">Input Placeholder</label>
                    <input type="text" name="colour_options[custom_placeholder]" class="form-control-custom" value="{{ $builder['colour_options']['custom_placeholder'] }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label-custom">Helper Note</label>
                    <input type="text" name="colour_options[custom_note]" class="form-control-custom" value="{{ $builder['colour_options']['custom_note'] }}">
                </div>
            </div>
        </div>
    </div>

    {{-- PANE 3: CRAFTS --}}
    <div class="b-pane" id="pane-craft">
        <div class="card-custom">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px">
                <div>
                    <div class="card-title" style="margin-bottom:2px">Step 3: Crafts</div>
                    <div style="font-size:12.5px;color:var(--muted)">Set craft surcharges, lead times (weeks), accessory multipliers, and descriptions.</div>
                </div>
                <button type="button" class="btn-atelier btn-atelier-primary btn-atelier-sm" onclick="addCraftRow()">+ Add Craft</button>
            </div>

            <div id="craftsContainer">
                @foreach($builder['crafts'] as $idx => $cr)
                    <div class="b-row-card craft-row">
                        <div class="row g-3 align-items-center">
                            <div class="col-md-2">
                                <label class="form-label-custom">Key / Slug *</label>
                                <input type="text" name="crafts[{{ $idx }}][slug]" class="form-control-custom" value="{{ $cr['slug'] }}" required>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label-custom">Display Name *</label>
                                <input type="text" name="crafts[{{ $idx }}][name]" class="form-control-custom" value="{{ $cr['name'] }}" required>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label-custom">Scale Word</label>
                                <input type="text" name="crafts[{{ $idx }}][scale]" class="form-control-custom" value="{{ $cr['scale'] ?? '' }}" placeholder="e.g. Quiet">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label-custom">Surcharge (INR)</label>
                                <input type="number" min="0" name="crafts[{{ $idx }}][price]" class="form-control-custom" value="{{ $cr['price'] }}" required>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label-custom">Accessory Mult.</label>
                                <input type="number" step="0.1" min="0" max="2" name="crafts[{{ $idx }}][acc_multiplier]" class="form-control-custom" value="{{ $cr['acc_multiplier'] ?? 0.5 }}">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label-custom">Lead Weeks (Min–Max)</label>
                                <div style="display:flex;gap:6px">
                                    <input type="number" min="1" name="crafts[{{ $idx }}][lead_min]" class="form-control-custom" value="{{ $cr['lead_min'] }}">
                                    <input type="number" min="1" name="crafts[{{ $idx }}][lead_max]" class="form-control-custom" value="{{ $cr['lead_max'] }}">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label-custom">Tile Colour</label>
                                <input type="text" name="crafts[{{ $idx }}][macro_colour]" class="form-control-custom" value="{{ $cr['macro_colour'] ?? 'Cognac' }}" placeholder="Cognac or #hex">
                            </div>
                            <div class="col-md-5">
                                <label class="form-label-custom">Description</label>
                                <input type="text" name="crafts[{{ $idx }}][description]" class="form-control-custom" value="{{ $cr['description'] ?? '' }}">
                            </div>
                            <div class="col-md-1">
                                <label class="form-label-custom">Sort</label>
                                <input type="number" name="crafts[{{ $idx }}][sort]" class="form-control-custom" value="{{ $cr['sort'] ?? (($idx + 1) * 10) }}">
                            </div>
                            <div class="col-auto ms-auto" style="display:flex;gap:12px;align-items:center">
                                <label class="b-check" title="Forces consultation / commission checkout">
                                    <input type="checkbox" name="crafts[{{ $idx }}][triggers_commission]" value="1" {{ !empty($cr['triggers_commission']) ? 'checked' : '' }}>
                                    Commission Only
                                </label>
                                <label class="b-check">
                                    <input type="checkbox" name="crafts[{{ $idx }}][active]" value="1" {{ !empty($cr['active']) ? 'checked' : '' }}>
                                    Active
                                </label>
                                <button type="button" class="btn-atelier btn-atelier-danger btn-atelier-sm" onclick="removeRow(this, '.craft-row', 1)">Delete</button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- PANE 4: ARTWORKS --}}
    <div class="b-pane" id="pane-art">
        <div class="card-custom">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px">
                <div>
                    <div class="card-title" style="margin-bottom:2px">Step 4: House Artworks</div>
                    <div style="font-size:12.5px;color:var(--muted)">Configure artwork options shown per craft. Crafts with no artworks show the fallback note below.</div>
                </div>
                <button type="button" class="btn-atelier btn-atelier-primary btn-atelier-sm" onclick="addArtworkRow()">+ Add Artwork</button>
            </div>

            <div id="artworksContainer">
                @foreach($builder['artworks'] as $idx => $art)
                    <div class="b-row-card art-row">
                        <div class="row g-3 align-items-center">
                            <div class="col-md-2">
                                <label class="form-label-custom">Craft *</label>
                                <select name="artworks[{{ $idx }}][craft_slug]" class="form-control-custom">
                                    @foreach($builder['crafts'] as $cr)
                                        <option value="{{ $cr['slug'] }}" {{ ($art['craft_slug'] ?? '') === $cr['slug'] ? 'selected' : '' }}>{{ $cr['name'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label-custom">Artwork Label *</label>
                                <input type="text" name="artworks[{{ $idx }}][label]" class="form-control-custom" value="{{ $art['label'] }}" required>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label-custom">Key</label>
                                <input type="text" name="artworks[{{ $idx }}][key]" class="form-control-custom" value="{{ $art['key'] }}">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label-custom">SVG Motif</label>
                                <select name="artworks[{{ $idx }}][motif]" class="form-control-custom">
                                    @foreach($motifs as $mk => $ml)
                                        <option value="{{ $mk }}" {{ ($art['motif'] ?? $art['key']) === $mk ? 'selected' : '' }}>{{ $ml }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label-custom">Extra Price (INR)</label>
                                <input type="number" min="0" name="artworks[{{ $idx }}][price]" class="form-control-custom" value="{{ $art['price'] ?? 0 }}">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label-custom">Subtitle (Opt.)</label>
                                <input type="text" name="artworks[{{ $idx }}][subtitle]" class="form-control-custom" value="{{ $art['subtitle'] ?? '' }}" placeholder="Auto if blank">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label-custom">Custom Artwork Image (Opt.)</label>
                                <input type="hidden" name="artworks[{{ $idx }}][existing_image]" value="{{ $art['image'] ?? '' }}">
                                <input type="file" name="artworks[{{ $idx }}][image_file]" class="form-control-custom" accept=".jpg,.jpeg,.png,.webp,.svg" style="padding:5px">
                                @if(!empty($art['image']))
                                    <div style="display:flex;align-items:center;gap:8px;margin-top:4px">
                                        <img src="{{ asset($art['image']) }}" alt="{{ $art['label'] }}" style="height:28px;border-radius:4px">
                                        <label class="b-check" style="font-size:11px;color:#b91c1c">
                                            <input type="checkbox" name="artworks[{{ $idx }}][remove_image]" value="1"> Remove
                                        </label>
                                    </div>
                                @endif
                            </div>
                            <div class="col-md-1">
                                <label class="form-label-custom">Sort</label>
                                <input type="number" name="artworks[{{ $idx }}][sort]" class="form-control-custom" value="{{ $art['sort'] ?? (($idx + 1) * 10) }}">
                            </div>
                            <div class="col-auto ms-auto" style="display:flex;gap:12px;align-items:center">
                                <label class="b-check">
                                    <input type="checkbox" name="artworks[{{ $idx }}][active]" value="1" {{ !empty($art['active']) ? 'checked' : '' }}>
                                    Active
                                </label>
                                <button type="button" class="btn-atelier btn-atelier-danger btn-atelier-sm" onclick="removeRow(this, '.art-row', 0)">Delete</button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="card-custom">
            <div class="card-title">Custom "Your Own" Artwork &amp; Empty Craft Note</div>
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="b-check" style="margin-top:24px">
                        <input type="checkbox" name="artwork_options[allow_custom]" value="1" {{ !empty($builder['artwork_options']['allow_custom']) ? 'checked' : '' }}>
                        Allow "Your own" artwork upload
                    </label>
                </div>
                <div class="col-md-3">
                    <label class="form-label-custom">Custom Option Label</label>
                    <input type="text" name="artwork_options[custom_label]" class="form-control-custom" value="{{ $builder['artwork_options']['custom_label'] }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label-custom">Custom Artwork Price (INR)</label>
                    <input type="number" min="0" name="artwork_options[custom_price]" class="form-control-custom" value="{{ $builder['artwork_options']['custom_price'] }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label-custom">Extra Weeks</label>
                    <input type="number" min="0" name="artwork_options[custom_extra_weeks]" class="form-control-custom" value="{{ $builder['artwork_options']['custom_extra_weeks'] }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label-custom">Custom Option Description</label>
                    <input type="text" name="artwork_options[custom_sub]" class="form-control-custom" value="{{ $builder['artwork_options']['custom_sub'] }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label-custom">No-Artwork Craft Message ({craft} replaced automatically)</label>
                    <input type="text" name="artwork_options[no_artwork_note]" class="form-control-custom" value="{{ $builder['artwork_options']['no_artwork_note'] }}">
                </div>
            </div>
        </div>
    </div>

    {{-- PANE 5: PERSONALISE --}}
    <div class="b-pane" id="pane-mark">
        <div class="card-custom">
            <div class="card-title">Step 5: Personalisation (Add Your Mark)</div>
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="b-check" style="margin-top:24px">
                        <input type="checkbox" name="personalise[initials_enabled]" value="1" {{ !empty($builder['personalise']['initials_enabled']) ? 'checked' : '' }}>
                        Enable Monogram / Initials
                    </label>
                </div>
                <div class="col-md-4">
                    <label class="form-label-custom">Initials Price (INR)</label>
                    <input type="number" min="0" name="personalise[initials_price]" class="form-control-custom" value="{{ $builder['personalise']['initials_price'] }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label-custom">Max Initials Characters</label>
                    <input type="number" min="1" max="10" name="personalise[initials_max_length]" class="form-control-custom" value="{{ $builder['personalise']['initials_max_length'] }}">
                </div>

                <div class="col-md-12">
                    <label class="form-label-custom">Placement Options (comma-separated)</label>
                    <input type="text" name="personalise[placements_csv]" class="form-control-custom" value="{{ implode(', ', $builder['personalise']['placements']) }}">
                </div>

                <div class="col-md-4">
                    <label class="b-check" style="margin-top:24px">
                        <input type="checkbox" name="personalise[gold_enabled]" value="1" {{ !empty($builder['personalise']['gold_enabled']) ? 'checked' : '' }}>
                        Enable Gold Initials Add-on
                    </label>
                </div>
                <div class="col-md-4">
                    <label class="form-label-custom">Gold Initials Label</label>
                    <input type="text" name="personalise[gold_label]" class="form-control-custom" value="{{ $builder['personalise']['gold_label'] }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label-custom">Gold Initials Price (INR)</label>
                    <input type="number" min="0" name="personalise[gold_price]" class="form-control-custom" value="{{ $builder['personalise']['gold_price'] }}">
                </div>

                <div class="col-md-4">
                    <label class="b-check" style="margin-top:24px">
                        <input type="checkbox" name="personalise[nails_enabled]" value="1" {{ !empty($builder['personalise']['nails_enabled']) ? 'checked' : '' }}>
                        Enable Brass Sole Nails (Shoes only)
                    </label>
                </div>
                <div class="col-md-4">
                    <label class="form-label-custom">Brass Nails Label</label>
                    <input type="text" name="personalise[nails_label]" class="form-control-custom" value="{{ $builder['personalise']['nails_label'] }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label-custom">Brass Nails Price (INR)</label>
                    <input type="number" min="0" name="personalise[nails_price]" class="form-control-custom" value="{{ $builder['personalise']['nails_price'] }}">
                </div>

                <div class="col-12">
                    <label class="form-label-custom">Custom Footer Note (Optional — leave blank for default price notice)</label>
                    <input type="text" name="personalise[note]" class="form-control-custom" value="{{ $builder['personalise']['note'] ?? '' }}" placeholder="Initials add INR 1500. Leave blank for none.">
                </div>
            </div>
        </div>
    </div>

    {{-- PANE 6: SIZING --}}
    <div class="b-pane" id="pane-size">
        <div class="card-custom">
            <div class="card-title">Step 6: Sizing Options</div>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label-custom">Enabled Size Systems</label>
                    <div style="display:flex;gap:16px;padding-top:6px">
                        @foreach(['India', 'UK', 'EU', 'US'] as $sys)
                            <label class="b-check">
                                <input type="checkbox" name="sizing[systems][]" value="{{ $sys }}" {{ in_array($sys, $builder['sizing']['systems'], true) ? 'checked' : '' }}>
                                {{ $sys }}
                            </label>
                        @endforeach
                    </div>
                </div>
                <div class="col-md-6">
                    <label class="form-label-custom">Default Size System</label>
                    <select name="sizing[default_system]" class="form-control-custom">
                        @foreach(['India', 'UK', 'EU', 'US'] as $sys)
                            <option value="{{ $sys }}" {{ ($builder['sizing']['default_system'] ?? 'India') === $sys ? 'selected' : '' }}>{{ $sys }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label-custom">Min Shoe Size (UK Base)</label>
                    <input type="number" step="0.5" min="1" name="sizing[uk_min]" class="form-control-custom" value="{{ $builder['sizing']['uk_min'] }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label-custom">Max Shoe Size (UK Base)</label>
                    <input type="number" step="0.5" min="2" name="sizing[uk_max]" class="form-control-custom" value="{{ $builder['sizing']['uk_max'] }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label-custom">Size Increment</label>
                    <select name="sizing[uk_step]" class="form-control-custom">
                        <option value="0.5" {{ (float)$builder['sizing']['uk_step'] === 0.5 ? 'selected' : '' }}>0.5 (Half sizes)</option>
                        <option value="1" {{ (float)$builder['sizing']['uk_step'] === 1.0 ? 'selected' : '' }}>1.0 (Full sizes only)</option>
                    </select>
                </div>
                <div class="col-md-8">
                    <label class="form-label-custom">Belt Waist Sizes (comma-separated)</label>
                    <input type="text" name="sizing[belt_sizes_csv]" class="form-control-custom" value="{{ implode(', ', $builder['sizing']['belt_sizes']) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label-custom">Wallet Size Note</label>
                    <input type="text" name="sizing[wallet_note]" class="form-control-custom" value="{{ $builder['sizing']['wallet_note'] }}">
                </div>
            </div>
        </div>
    </div>

    {{-- PANE 7: REVIEW & COMMISSION RULES --}}
    <div class="b-pane" id="pane-review">
        <div class="card-custom">
            <div class="card-title">Step 7: Review, Summary &amp; Commission Rules</div>
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label-custom">Commission Threshold (INR)</label>
                    <input type="number" min="0" name="commission_threshold" class="form-control-custom" value="{{ $commissionThreshold }}">
                    <div style="font-size:11.5px;color:var(--muted);margin-top:3px">Builds at or above this amount automatically route to House Consultation instead of Add to Bag.</div>
                </div>
                <div class="col-md-4">
                    <label class="form-label-custom">Add to Bag Button Label</label>
                    <input type="text" name="review[bag_cta]" class="form-control-custom" value="{{ $builder['review']['bag_cta'] }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label-custom">Commission Button Label</label>
                    <input type="text" name="review[commission_cta]" class="form-control-custom" value="{{ $builder['review']['commission_cta'] }}">
                </div>
                <div class="col-12">
                    <label class="form-label-custom">Commission Consultation Notice</label>
                    <textarea name="review[commission_note]" rows="2" class="form-control-custom">{{ $builder['review']['commission_note'] }}</textarea>
                </div>
                <div class="col-12">
                    <label class="form-label-custom">Left Preview Illustration Caption</label>
                    <textarea name="review[preview_caption]" rows="2" class="form-control-custom">{{ $builder['review']['preview_caption'] }}</textarea>
                </div>
                <div class="col-md-4">
                    <label class="b-check">
                        <input type="checkbox" name="review[allow_share]" value="1" {{ !empty($builder['review']['allow_share']) ? 'checked' : '' }}>
                        Show "Copy link to this design"
                    </label>
                </div>
                <div class="col-md-4">
                    <label class="b-check">
                        <input type="checkbox" name="review[allow_whatsapp]" value="1" {{ !empty($builder['review']['allow_whatsapp']) ? 'checked' : '' }}>
                        Show "Discuss your commission" WhatsApp link
                    </label>
                </div>
            </div>
        </div>
    </div>

    <div class="b-sticky-save">
        <span style="font-size:12.5px;color:var(--muted)">Changes apply across all 7 steps on <strong>/bespoke/build</strong> immediately upon saving.</span>
        <button type="submit" class="btn-atelier btn-atelier-primary">Save 7-Step Builder Configuration</button>
    </div>
</form>

<script src="{{ asset('assets/js/draw.js') }}"></script>
<script>
(function() {
    // Tab Switching
    const tabs = document.querySelectorAll('#builderTabs .b-tab');
    const panes = document.querySelectorAll('.b-pane');
    const activeTabKey = 'tm_admin_builder_tab';

    function showPane(id) {
        tabs.forEach(t => t.classList.toggle('active', t.dataset.pane === id));
        panes.forEach(p => p.classList.toggle('active', p.id === id));
        try { sessionStorage.setItem(activeTabKey, id); } catch (e) {}
    }

    tabs.forEach(t => t.addEventListener('click', () => showPane(t.dataset.pane)));
    try {
        const saved = sessionStorage.getItem(activeTabKey);
        if (saved && document.getElementById(saved)) showPane(saved);
    } catch (e) {}

    // Render SVG previews for silhouette rows
    function renderSilPreview(row) {
        const box = row.querySelector('.sil-preview');
        if (!box) return;
        if (box.querySelector('img')) return;
        const sel = row.querySelector('.sil-shape-select');
        const shape = sel ? sel.value : (box.dataset.shape || 'loafer');
        if (window.TMDraw && window.TMDraw.shoeSVG) {
            box.innerHTML = window.TMDraw.shoeSVG({ shape: shape, colour: 'Cognac', craft: 'patina' });
        }
    }

    document.querySelectorAll('.sil-row').forEach(row => {
        renderSilPreview(row);
        const sel = row.querySelector('.sil-shape-select');
        if (sel) {
            sel.addEventListener('change', () => {
                const box = row.querySelector('.sil-preview');
                if (box && !box.querySelector('img')) renderSilPreview(row);
            });
        }
    });

    // Dynamic Add / Remove Rows
    let silIdx = {{ count($builder['silhouettes']) + 10 }};
    let colIdx = {{ count($builder['colours']) + 10 }};
    let craftIdx = {{ count($builder['crafts']) + 10 }};
    let artIdx = {{ count($builder['artworks']) + 10 }};

    const shapeOptions = `@foreach($shapes as $sk => $sl)<option value="{{ $sk }}">{{ $sl }}</option>@endforeach`;
    const craftOptions = `@foreach($builder['crafts'] as $cr)<option value="{{ $cr['slug'] }}">{{ $cr['name'] }}</option>@endforeach`;
    const motifOptions = `@foreach($motifs as $mk => $ml)<option value="{{ $mk }}">{{ $ml }}</option>@endforeach`;

    window.removeRow = function(btn, selector, minCount) {
        const rows = document.querySelectorAll(selector);
        if (rows.length <= minCount) {
            alert('At least ' + minCount + ' item(s) must remain.');
            return;
        }
        btn.closest(selector).remove();
    };

    window.addSilhouetteRow = function() {
        const i = silIdx++;
        const div = document.createElement('div');
        div.className = 'b-row-card sil-row';
        div.innerHTML = `
            <div class="row g-3 align-items-center">
                <div class="col-auto"><div class="b-svg-thumb sil-preview" data-shape="loafer"></div></div>
                <div class="col-md-3">
                    <label class="form-label-custom">Silhouette Name *</label>
                    <input type="text" name="silhouettes[${i}][name]" class="form-control-custom" placeholder="e.g. Jodhpur Boot" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label-custom">SVG Shape</label>
                    <select name="silhouettes[${i}][shape]" class="form-control-custom sil-shape-select">${shapeOptions}</select>
                </div>
                <div class="col-md-2">
                    <label class="form-label-custom">Base Price (INR)</label>
                    <input type="number" min="0" name="silhouettes[${i}][price]" class="form-control-custom" value="18000" required>
                </div>
                <div class="col-md-1">
                    <label class="form-label-custom">Sort</label>
                    <input type="number" name="silhouettes[${i}][sort]" class="form-control-custom" value="${(i + 1) * 10}">
                </div>
                <div class="col-md-2">
                    <label class="form-label-custom">Custom Photo (Opt.)</label>
                    <input type="hidden" name="silhouettes[${i}][existing_image]" value="">
                    <input type="file" name="silhouettes[${i}][image_file]" class="form-control-custom" accept=".jpg,.jpeg,.png,.webp,.svg" style="padding:5px">
                </div>
                <div class="col-auto ms-auto" style="display:flex;flex-direction:column;gap:6px;align-items:flex-end">
                    <div style="display:flex;gap:12px">
                        <label class="b-check"><input type="checkbox" name="silhouettes[${i}][is_accessory]" value="1"> Accessory</label>
                        <label class="b-check"><input type="checkbox" name="silhouettes[${i}][active]" value="1" checked> Active</label>
                    </div>
                    <button type="button" class="btn-atelier btn-atelier-danger btn-atelier-sm" onclick="removeRow(this, '.sil-row', 1)">Delete</button>
                </div>
            </div>`;
        document.getElementById('silhouettesContainer').appendChild(div);
        renderSilPreview(div);
        div.querySelector('.sil-shape-select').addEventListener('change', () => renderSilPreview(div));
    };

    window.addColourRow = function() {
        const i = colIdx++;
        const div = document.createElement('div');
        div.className = 'b-row-card col-row';
        div.innerHTML = `
            <div class="row g-3 align-items-center">
                <div class="col-md-4">
                    <label class="form-label-custom">Colour Name *</label>
                    <input type="text" name="colours[${i}][name]" class="form-control-custom" placeholder="e.g. Emerald" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label-custom">Hex Code</label>
                    <div style="display:flex;gap:8px;align-items:center">
                        <input type="color" value="#1f3d2b" style="width:42px;height:36px;border:1px solid var(--line);border-radius:6px;padding:2px;cursor:pointer" oninput="this.nextElementSibling.value=this.value">
                        <input type="text" name="colours[${i}][hex]" class="form-control-custom" value="#1f3d2b" pattern="^#[0-9a-fA-F]{6}$" oninput="if(/^#[0-9a-fA-F]{6}$/.test(this.value))this.previousElementSibling.value=this.value">
                    </div>
                </div>
                <div class="col-md-2">
                    <label class="form-label-custom">Sort</label>
                    <input type="number" name="colours[${i}][sort]" class="form-control-custom" value="${(i + 1) * 10}">
                </div>
                <div class="col-auto ms-auto" style="display:flex;gap:14px;align-items:center">
                    <label class="b-check"><input type="checkbox" name="colours[${i}][active]" value="1" checked> Active</label>
                    <button type="button" class="btn-atelier btn-atelier-danger btn-atelier-sm" onclick="removeRow(this, '.col-row', 1)">Delete</button>
                </div>
            </div>`;
        document.getElementById('coloursContainer').appendChild(div);
    };

    window.addCraftRow = function() {
        const i = craftIdx++;
        const div = document.createElement('div');
        div.className = 'b-row-card craft-row';
        div.innerHTML = `
            <div class="row g-3 align-items-center">
                <div class="col-md-2">
                    <label class="form-label-custom">Key / Slug *</label>
                    <input type="text" name="crafts[${i}][slug]" class="form-control-custom" placeholder="e.g. embroidery" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label-custom">Display Name *</label>
                    <input type="text" name="crafts[${i}][name]" class="form-control-custom" placeholder="Embroidery" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label-custom">Scale Word</label>
                    <input type="text" name="crafts[${i}][scale]" class="form-control-custom" placeholder="Threaded">
                </div>
                <div class="col-md-2">
                    <label class="form-label-custom">Surcharge (INR)</label>
                    <input type="number" min="0" name="crafts[${i}][price]" class="form-control-custom" value="10000" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label-custom">Accessory Mult.</label>
                    <input type="number" step="0.1" min="0" max="2" name="crafts[${i}][acc_multiplier]" class="form-control-custom" value="0.5">
                </div>
                <div class="col-md-2">
                    <label class="form-label-custom">Lead Weeks (Min–Max)</label>
                    <div style="display:flex;gap:6px">
                        <input type="number" min="1" name="crafts[${i}][lead_min]" class="form-control-custom" value="6">
                        <input type="number" min="1" name="crafts[${i}][lead_max]" class="form-control-custom" value="8">
                    </div>
                </div>
                <div class="col-md-2">
                    <label class="form-label-custom">Tile Colour</label>
                    <input type="text" name="crafts[${i}][macro_colour]" class="form-control-custom" value="Oxblood">
                </div>
                <div class="col-md-5">
                    <label class="form-label-custom">Description</label>
                    <input type="text" name="crafts[${i}][description]" class="form-control-custom">
                </div>
                <div class="col-md-1">
                    <label class="form-label-custom">Sort</label>
                    <input type="number" name="crafts[${i}][sort]" class="form-control-custom" value="${(i + 1) * 10}">
                </div>
                <div class="col-auto ms-auto" style="display:flex;gap:12px;align-items:center">
                    <label class="b-check"><input type="checkbox" name="crafts[${i}][triggers_commission]" value="1"> Commission Only</label>
                    <label class="b-check"><input type="checkbox" name="crafts[${i}][active]" value="1" checked> Active</label>
                    <button type="button" class="btn-atelier btn-atelier-danger btn-atelier-sm" onclick="removeRow(this, '.craft-row', 1)">Delete</button>
                </div>
            </div>`;
        document.getElementById('craftsContainer').appendChild(div);
    };

    window.addArtworkRow = function() {
        const i = artIdx++;
        const div = document.createElement('div');
        div.className = 'b-row-card art-row';
        div.innerHTML = `
            <div class="row g-3 align-items-center">
                <div class="col-md-2">
                    <label class="form-label-custom">Craft *</label>
                    <select name="artworks[${i}][craft_slug]" class="form-control-custom">${craftOptions}</select>
                </div>
                <div class="col-md-2">
                    <label class="form-label-custom">Artwork Label *</label>
                    <input type="text" name="artworks[${i}][label]" class="form-control-custom" placeholder="e.g. Lotus" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label-custom">Key</label>
                    <input type="text" name="artworks[${i}][key]" class="form-control-custom" placeholder="lotus">
                </div>
                <div class="col-md-2">
                    <label class="form-label-custom">SVG Motif</label>
                    <select name="artworks[${i}][motif]" class="form-control-custom">${motifOptions}</select>
                </div>
                <div class="col-md-2">
                    <label class="form-label-custom">Extra Price (INR)</label>
                    <input type="number" min="0" name="artworks[${i}][price]" class="form-control-custom" value="0">
                </div>
                <div class="col-md-2">
                    <label class="form-label-custom">Subtitle (Opt.)</label>
                    <input type="text" name="artworks[${i}][subtitle]" class="form-control-custom" placeholder="Auto if blank">
                </div>
                <div class="col-md-3">
                    <label class="form-label-custom">Custom Artwork Image (Opt.)</label>
                    <input type="hidden" name="artworks[${i}][existing_image]" value="">
                    <input type="file" name="artworks[${i}][image_file]" class="form-control-custom" accept=".jpg,.jpeg,.png,.webp,.svg" style="padding:5px">
                </div>
                <div class="col-md-1">
                    <label class="form-label-custom">Sort</label>
                    <input type="number" name="artworks[${i}][sort]" class="form-control-custom" value="${(i + 1) * 10}">
                </div>
                <div class="col-auto ms-auto" style="display:flex;gap:12px;align-items:center">
                    <label class="b-check"><input type="checkbox" name="artworks[${i}][active]" value="1" checked> Active</label>
                    <button type="button" class="btn-atelier btn-atelier-danger btn-atelier-sm" onclick="removeRow(this, '.art-row', 0)">Delete</button>
                </div>
            </div>`;
        document.getElementById('artworksContainer').appendChild(div);
    };
})();
</script>
@endsection
