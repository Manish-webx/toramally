@extends('admin.layout', ['title' => 'Crafts & Collections', 'header' => 'Crafts & Collections'])

@section('content')
<div class="card-custom" style="margin-bottom:24px">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:18px;flex-wrap:wrap;gap:12px">
        <div>
            <div class="card-title" style="margin-bottom:2px">Craft Mega-Menu &amp; Craft Ladder</div>
            <div style="font-size:12.5px;color:var(--muted)">
                Controls the <strong>Craft</strong> header dropdown, homepage ladder, footer links, and <code>/craft/{slug}</code> pages.
            </div>
        </div>
        <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
            <form action="{{ route('admin.crafts.index') }}" method="GET" class="toolbar-group">
                <input type="text" name="search" class="form-control-custom" placeholder="Search crafts..." value="{{ request('search') }}" style="width:190px">
                <button type="submit" class="btn-atelier btn-atelier-secondary btn-atelier-sm">Filter</button>
                @if(request()->filled('search'))
                    <a href="{{ route('admin.crafts.index') }}" class="btn-atelier btn-atelier-secondary btn-atelier-sm">Clear</a>
                @endif
            </form>
            <a href="{{ route('admin.crafts.create', ['type' => 'craft']) }}" class="btn-atelier btn-atelier-primary">
                + Add Craft
            </a>
        </div>
    </div>

    <div class="table-responsive">
        <table class="custom-table">
            <thead>
                <tr>
                    <th style="width:50px">Sort</th>
                    <th style="width:68px">Tile</th>
                    <th>Craft Name &amp; Scale</th>
                    <th>Tagline (Mega-Menu Subtitle)</th>
                    <th>From Price &amp; Lead</th>
                    <th style="text-align:center">Products</th>
                    <th>Status</th>
                    <th style="text-align:right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($craftItems as $c)
                    @php
                        $vis = $visuals[$c->slug] ?? [];
                        $macroStyle = !empty($vis['macro_style']) ? $vis['macro_style'] : $c->slug;
                        $macroCol = !empty($vis['colour']) ? $vis['colour'] : craft_colour($c->slug);
                    @endphp
                    <tr>
                        <td style="color:var(--muted);font-weight:600">{{ $c->sort }}</td>
                        <td>
                            <div style="width:52px;height:52px;border-radius:4px;overflow:hidden;border:1px solid var(--line);background:#222">
                                @if(!empty($vis['image']))
                                    <img src="{{ asset($vis['image']) }}" alt="{{ $c->name }}" style="width:100%;height:100%;object-fit:cover;display:block">
                                @else
                                    <div class="craft-macro-preview" data-craft="{{ $macroStyle }}" data-colour="{{ $macroCol }}" style="width:100%;height:100%"></div>
                                @endif
                            </div>
                        </td>
                        <td>
                            <div style="font-weight:600;font-size:15px;color:var(--green-900)">{{ $c->name }}</div>
                            <div style="font-size:11.5px;color:var(--muted)">
                                <code>/craft/{{ $c->slug }}</code>
                                @if($c->scale_word) &middot; {{ $c->scale_word }} @endif
                            </div>
                        </td>
                        <td style="font-size:13px;color:var(--charcoal)">
                            {{ $c->tagline ?: '—' }}
                        </td>
                        <td style="font-size:12.5px">
                            <div><strong>{{ $c->from_price ? 'INR ' . number_format($c->from_price) : 'By commission' }}</strong></div>
                            <div style="color:var(--muted)">{{ $c->lead_weeks ? $c->lead_weeks . ' weeks' : '—' }}</div>
                        </td>
                        <td style="text-align:center">
                            <span class="pill" style="background:var(--ivory-100);color:var(--charcoal)">
                                {{ $c->craft_products_count }}
                            </span>
                        </td>
                        <td>
                            @if($c->active)
                                <span class="pill pill-paid">Active</span>
                            @else
                                <span class="pill pill-unpaid">Hidden</span>
                            @endif
                        </td>
                        <td style="text-align:right">
                            <div style="display:inline-flex;gap:6px;justify-content:flex-end">
                                <a href="{{ url('craft/' . $c->slug) }}" target="_blank" class="btn-atelier btn-atelier-secondary btn-atelier-sm" title="View live page">↗</a>
                                <a href="{{ route('admin.crafts.edit', $c->id) }}" class="btn-atelier btn-atelier-primary btn-atelier-sm">Edit</a>
                                <form action="{{ route('admin.crafts.toggle', $c->id) }}" method="POST" style="display:inline">
                                    @csrf
                                    <button type="submit" class="btn-atelier btn-atelier-secondary btn-atelier-sm">
                                        {{ $c->active ? 'Hide' : 'Show' }}
                                    </button>
                                </form>
                                @if($c->craft_products_count === 0)
                                    <form action="{{ route('admin.crafts.delete', $c->id) }}" method="POST" style="display:inline" onsubmit="return confirm('Delete craft \'{{ $c->name }}\'?');">
                                        @csrf
                                        <button type="submit" class="btn-atelier btn-atelier-danger btn-atelier-sm">Delete</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="text-align:center;color:var(--muted);padding:24px">No crafts found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card-custom">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;flex-wrap:wrap;gap:12px">
        <div>
            <div class="card-title" style="margin-bottom:2px">Editorial Collections (Shop Mega-Menu)</div>
            <div style="font-size:12.5px;color:var(--muted)">Shown under "Collections" in the Shop menu and on collection pages.</div>
        </div>
        <a href="{{ route('admin.crafts.create', ['type' => 'collection']) }}" class="btn-atelier btn-atelier-secondary btn-atelier-sm">
            + Add Collection
        </a>
    </div>

    <div class="table-responsive">
        <table class="custom-table">
            <thead>
                <tr>
                    <th style="width:50px">Sort</th>
                    <th>Collection Name</th>
                    <th>Slug</th>
                    <th>Description</th>
                    <th>Status</th>
                    <th style="text-align:right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($collectionItems as $col)
                    <tr>
                        <td style="color:var(--muted);font-weight:600">{{ $col->sort }}</td>
                        <td><strong style="color:var(--green-900)">{{ $col->name }}</strong></td>
                        <td><code>{{ $col->slug }}</code></td>
                        <td style="font-size:12.5px;color:var(--muted)">{{ $col->description ?: '—' }}</td>
                        <td>
                            @if($col->active)
                                <span class="pill pill-paid">Active</span>
                            @else
                                <span class="pill pill-unpaid">Hidden</span>
                            @endif
                        </td>
                        <td style="text-align:right">
                            <div style="display:inline-flex;gap:6px">
                                <a href="{{ route('admin.crafts.edit', $col->id) }}" class="btn-atelier btn-atelier-primary btn-atelier-sm">Edit</a>
                                <form action="{{ route('admin.crafts.toggle', $col->id) }}" method="POST" style="display:inline">
                                    @csrf
                                    <button type="submit" class="btn-atelier btn-atelier-secondary btn-atelier-sm">
                                        {{ $col->active ? 'Hide' : 'Show' }}
                                    </button>
                                </form>
                                <form action="{{ route('admin.crafts.delete', $col->id) }}" method="POST" style="display:inline" onsubmit="return confirm('Delete collection \'{{ $col->name }}\'?');">
                                    @csrf
                                    <button type="submit" class="btn-atelier btn-atelier-danger btn-atelier-sm">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align:center;color:var(--muted);padding:24px">No editorial collections found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<script src="{{ asset('assets/js/draw.js') }}"></script>
<script>
document.querySelectorAll('.craft-macro-preview').forEach(el => {
    if (window.TMDraw && window.TMDraw.macroSVG) {
        el.innerHTML = window.TMDraw.macroSVG(el.dataset.craft || 'patina', el.dataset.colour || 'Oxblood');
        const svg = el.querySelector('svg');
        if (svg) { svg.style.width = '100%'; svg.style.height = '100%'; svg.style.display = 'block'; }
    }
});
</script>
@endsection
