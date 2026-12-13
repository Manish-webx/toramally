<?php

use App\Models\Collection;
use App\Models\ContentBlock;
use App\Models\JournalPost;
use App\Models\Page;
use App\Models\PressItem;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Support\Str;

if (!function_exists('setting')) {
    function setting(string $key, $default = '')
    {
        return Setting::get($key, $default);
    }
}

if (!function_exists('currencies')) {
    function currencies(): array
    {
        return json_decode(setting('currencies_json', '{"INR":1}'), true) ?: ['INR' => 1];
    }
}

if (!function_exists('currency_rounding')) {
    function currency_rounding(): array
    {
        return json_decode(setting('rounding_json', '{"INR":1}'), true) ?: ['INR' => 1];
    }
}

if (!function_exists('current_currency')) {
    function current_currency(): string
    {
        $c = request()->cookie('tm_cur', 'INR');
        return array_key_exists($c, currencies()) ? $c : 'INR';
    }
}

if (!function_exists('convert_price')) {
    function convert_price(int $inr, ?string $cur = null): int
    {
        $cur = $cur ?: current_currency();
        if ($cur === 'INR') return $inr;
        $rate = (float) (currencies()[$cur] ?? 1);
        $step = (int) (currency_rounding()[$cur] ?? 1) ?: 1;
        return (int) (round($inr / $rate / $step) * $step);
    }
}

if (!function_exists('money_text')) {
    function money_text(int $inr, ?string $cur = null): string
    {
        $cur = $cur ?: current_currency();
        return $cur . ' ' . convert_price($inr, $cur);
    }
}

if (!function_exists('money')) {
    function money(int $inr): string
    {
        return '<span class="money" data-inr="' . $inr . '">' . e(money_text($inr)) . '</span>';
    }
}

if (!function_exists('wa_link')) {
    function wa_link(string $text): string
    {
        $n = preg_replace('/\D/', '', setting('whatsapp'));
        return 'https://wa.me/' . $n . '?text=' . rawurlencode($text);
    }
}

if (!function_exists('client_ip')) {
    function client_ip(): string
    {
        return request()->ip() ?? '0.0.0.0';
    }
}

if (!function_exists('crafts')) {
    function crafts(bool $fresh = false): array
    {
        static $c = null;
        if ($fresh || $c === null) {
            $c = Collection::crafts()->map(fn($item) => $item->toArray())->all();
        }
        return $c;
    }
}

if (!function_exists('craft_by_slug')) {
    function craft_by_slug(string $slug): ?array
    {
        foreach (crafts() as $c) {
            if ($c['slug'] === $slug) return $c;
        }
        return null;
    }
}

if (!function_exists('craft_by_id')) {
    function craft_by_id(?int $id): ?array
    {
        foreach (crafts() as $c) {
            if ((int) $c['id'] === (int) $id) return $c;
        }
        return null;
    }
}

if (!function_exists('craft_index')) {
    function craft_index(string $slug): int
    {
        foreach (crafts() as $i => $c) {
            if ($c['slug'] === $slug) return $i;
        }
        return 0;
    }
}

if (!function_exists('craft_visuals')) {
    function craft_visuals(): array
    {
        $raw = setting('craft_visuals_json', '');
        if (!$raw) {
            return [];
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }
}

if (!function_exists('craft_colour')) {
    function craft_colour(string $slug): string
    {
        $vis = craft_visuals();
        if (!empty($vis[$slug]['colour'])) {
            return (string) $vis[$slug]['colour'];
        }
        return [
            'velvet' => 'Forest Green',
            'patina' => 'Cognac',
            'scarring' => 'Dark Brown',
            'miniature' => 'Oxblood',
            'tattoo' => 'Tan',
            'carving' => 'Tobacco',
            'bespoke' => 'Black'
        ][$slug] ?? 'Oxblood';
    }
}

if (!function_exists('craft_visual_slot')) {
    function craft_visual_slot(string $slug, string $alt = ''): string
    {
        $vis = craft_visuals()[$slug] ?? [];
        $label = $alt ?: ((craft_by_slug($slug)['name'] ?? $slug) . ' craft');
        if (!empty($vis['image'])) {
            return '<img src="' . e(asset($vis['image'])) . '" alt="' . e($label) . '" style="width:100%;height:100%;object-fit:cover;display:block" loading="lazy">';
        }
        $macroStyle = !empty($vis['macro_style']) ? (string) $vis['macro_style'] : $slug;
        return macro_slot($macroStyle, craft_colour($slug), $label);
    }
}

if (!function_exists('draw_slot')) {
    function draw_slot(array $opts, string $alt, string $class = ''): string
    {
        return '<div class="draw ' . e($class) . '" data-draw="' . e(json_encode($opts, JSON_UNESCAPED_UNICODE)) . '" role="img" aria-label="' . e($alt) . '"></div>';
    }
}

if (!function_exists('macro_slot')) {
    function macro_slot(string $craft, string $colour, string $alt = ''): string
    {
        $label = $alt ?: ((craft_by_slug($craft)['name'] ?? $craft) . ' macro detail');
        return '<div class="draw macro-slot" data-macro="' . e(json_encode(['craft' => $craft, 'colour' => $colour])) . '" role="img" aria-label="' . e($label) . '"></div>';
    }
}

if (!function_exists('product_visual')) {
    function product_visual($p, ?string $colour = null, string $kind = 'hero'): string
    {
        $pArr = is_array($p) ? $p : $p->toArray();
        $colours = $pArr['colours'] ?? [];
        if (empty($colours) && isset($pArr['id'])) {
            $colours = Product::find($pArr['id'])?->colours->toArray() ?? [];
        }
        $colour = $colour ?: ($colours[0]['name'] ?? 'Black');
        $craftName = $pArr['craft_name'] ?? ($pArr['craft']['name'] ?? '');
        $alt = ($pArr['name'] ?? '') . ', ' . ($pArr['silhouette'] ?? '') . ' in ' . $colour . ', ' . mb_strtolower($craftName) . ' by hand';
        
        $images = $pArr['images'] ?? [];
        if (empty($images) && isset($pArr['id'])) {
            $images = Product::find($pArr['id'])?->images->toArray() ?? [];
        }

        $matchedColourIds = array_column(array_filter($colours, fn($c) => $c['name'] === $colour), 'id');

        $isHeroReq = in_array($kind, ['hero', 'side'], true);
        $exactKindMatch = fn($imgKind) => ($imgKind === $kind)
            || ($kind === 'any')
            || ($isHeroReq && in_array($imgKind, ['hero', 'side'], true));
        $looseKindMatch = fn($imgKind) => $exactKindMatch($imgKind)
            || ($isHeroReq && $imgKind === 'angle');

        // Pass 1a: Exact colour + exact kind (prefers 'hero'/'side' over 'angle')
        foreach ($images as $img) {
            $colMatch = !empty($img['colour_id']) && in_array($img['colour_id'], $matchedColourIds);
            if ($colMatch && $exactKindMatch($img['kind'])) {
                return '<img src="' . e(asset(ltrim($img['path'], '/'))) . '" alt="' . e($img['alt'] ?: $alt) . '" loading="lazy" decoding="async">';
            }
        }

        // Pass 1b: Exact colour + angle fallback
        foreach ($images as $img) {
            $colMatch = !empty($img['colour_id']) && in_array($img['colour_id'], $matchedColourIds);
            if ($colMatch && $looseKindMatch($img['kind'])) {
                return '<img src="' . e(asset(ltrim($img['path'], '/'))) . '" alt="' . e($img['alt'] ?: $alt) . '" loading="lazy" decoding="async">';
            }
        }

        // Pass 2a: General image (*) + exact kind
        foreach ($images as $img) {
            $isGeneral = empty($img['colour_id']);
            if ($isGeneral && $exactKindMatch($img['kind'])) {
                return '<img src="' . e(asset(ltrim($img['path'], '/'))) . '" alt="' . e($img['alt'] ?: $alt) . '" loading="lazy" decoding="async">';
            }
        }

        // Pass 2b: General image (*) + angle fallback
        foreach ($images as $img) {
            $isGeneral = empty($img['colour_id']);
            if ($isGeneral && $looseKindMatch($img['kind'])) {
                return '<img src="' . e(asset(ltrim($img['path'], '/'))) . '" alt="' . e($img['alt'] ?: $alt) . '" loading="lazy" decoding="async">';
            }
        }

        // Pass 3: If product has any uploaded photo (e.g. attached to another colour or angle), show it rather than falling back to SVG
        if (in_array($kind, ['hero', 'side', 'any'], true) && !empty($images)) {
            foreach ($images as $img) {
                if (in_array($img['kind'], ['hero', 'side'], true)) {
                    return '<img src="' . e(asset(ltrim($img['path'], '/'))) . '" alt="' . e($img['alt'] ?: $alt) . '" loading="lazy" decoding="async">';
                }
            }
            foreach ($images as $img) {
                if ($img['kind'] === 'angle' || $kind === 'any') {
                    return '<img src="' . e(asset(ltrim($img['path'], '/'))) . '" alt="' . e($img['alt'] ?: $alt) . '" loading="lazy" decoding="async">';
                }
            }
            $firstImg = $images[0];
            return '<img src="' . e(asset(ltrim($firstImg['path'], '/'))) . '" alt="' . e($firstImg['alt'] ?: $alt) . '" loading="lazy" decoding="async">';
        }
        
        $craftSlug = $pArr['craft'] ?? ($pArr['craft_slug'] ?? 'patina');
        if (is_array($craftSlug)) $craftSlug = $craftSlug['slug'] ?? 'patina';

        if ($kind === 'macro') {
            return macro_slot($craftSlug, $colour);
        }
        
        $drawing = is_array($pArr['drawing'] ?? null) ? $pArr['drawing'] : (json_decode($pArr['drawing_json'] ?? '{}', true) ?: []);
        return draw_slot([
            'shape' => $drawing['shape'] ?? 'loafer',
            'colour' => $colour,
            'craft' => $craftSlug,
            'art' => $drawing['art'] ?? null
        ], $alt);
    }
}

if (!function_exists('editorial_collections')) {
    function editorial_collections(): array
    {
        return Collection::editorial()->map(fn($item) => $item->toArray())->all();
    }
}

if (!function_exists('collection_by_slug')) {
    function collection_by_slug(string $slug): ?array
    {
        $c = Collection::where('slug', $slug)->where('active', true)->first();
        return $c ? $c->toArray() : null;
    }
}

if (!function_exists('active_categories')) {
    function active_categories(): array
    {
        try {
            return \App\Models\Category::where('active', true)->orderBy('sort')->orderBy('name')->get()->toArray();
        } catch (\Throwable $e) {
            return [];
        }
    }
}

if (!function_exists('is_category_active')) {
    function is_category_active(string $catName): bool
    {
        try {
            $cat = \App\Models\Category::where('name', $catName)
                ->orWhere('slug', strtolower(trim($catName)))
                ->first();
            if ($cat) {
                return (bool) $cat->active;
            }
        } catch (\Throwable $e) {}
        return true;
    }
}

if (!function_exists('published_products')) {
    function published_products(): array
    {
        $inactiveCats = [];
        try {
            $inactiveCats = \App\Models\Category::where('active', false)->pluck('name')->all();
        } catch (\Throwable $e) {}

        $query = Product::with(['craft', 'colours', 'images', 'stock', 'collections'])
            ->whereIn('status', ['Published', 'Sold']);

        if (!empty($inactiveCats)) {
            $query->whereNotIn('category', $inactiveCats);
        }

        $products = $query->orderBy('featured', 'desc')
            ->orderBy('sort')
            ->orderBy('id')
            ->get();

        return $products->map(function ($p) {
            $arr = $p->toArray();
            $arr['colours'] = $p->colours->isEmpty()
                ? [['name' => 'Black', 'hex' => '#1f1c19', 'id' => null, 'price_diff' => 0]]
                : $p->colours->toArray();
            $arr['ready'] = $p->ready_sizes;
            $arr['images'] = $p->images->toArray();
            $arr['collections'] = $p->collections->pluck('slug')->all();
            $arr['craft'] = $p->craft_slug;
            $arr['craft_name'] = $p->craft_name;
            $arr['drawing'] = $p->drawing;
            $arr['occasion_list'] = $p->occasion_list;
            return $arr;
        })->all();
    }
}

if (!function_exists('product_by_slug')) {
    function product_by_slug(string $slug): ?array
    {
        $inactiveCats = [];
        try {
            $inactiveCats = \App\Models\Category::where('active', false)->pluck('name')->all();
        } catch (\Throwable $e) {}

        $query = Product::with(['craft', 'colours', 'images', 'stock', 'collections'])
            ->where('slug', $slug)
            ->whereIn('status', ['Published', 'Sold']);

        if (!empty($inactiveCats)) {
            $query->whereNotIn('category', $inactiveCats);
        }

        $p = $query->first();

        if (!$p) return null;

        $arr = $p->toArray();
        $arr['colours'] = $p->colours->isEmpty()
            ? [['name' => 'Black', 'hex' => '#1f1c19', 'id' => null, 'price_diff' => 0]]
            : $p->colours->toArray();
        $arr['ready'] = $p->ready_sizes;
        $arr['images'] = $p->images->toArray();
        $arr['collections'] = $p->collections->pluck('slug')->all();
        $arr['craft'] = $p->craft_slug;
        $arr['craft_name'] = $p->craft_name;
        $arr['drawing'] = $p->drawing;
        $arr['occasion_list'] = $p->occasion_list;
        return $arr;
    }
}

if (!function_exists('featured_products')) {
    function featured_products(int $n = 6): array
    {
        return array_slice(array_values(array_filter(published_products(), fn($p) => !empty($p['featured']))), 0, $n);
    }
}

if (!function_exists('product_url')) {
    function product_url(array $p): string
    {
        if (($p['category'] ?? '') === 'Service') {
            return url($p['slug']);
        }
        $cat = strtolower($p['category'] ?? 'men');
        $silSlug = Str::slug($p['silhouette'] ?? '') . 's';
        return url("shop/{$cat}/{$silSlug}/" . ($p['slug'] ?? ''));
    }
}

if (!function_exists('availability_label')) {
    function availability_label(array $p): string
    {
        return ($p['availability'] ?? '') === 'Made to Order'
            ? 'Made to Order, ' . ($p['lead_min'] ?? 5) . ' to ' . ($p['lead_max'] ?? 7) . ' weeks'
            : ($p['availability'] ?? '');
    }
}

if (!function_exists('size_options')) {
    function size_options(array $p): array
    {
        if (($p['size_type'] ?? '') === 'belt') return ['80 cm', '85 cm', '90 cm', '95 cm', '100 cm', '105 cm', '110 cm'];
        if (($p['size_type'] ?? '') === 'none') return [];
        $women = ($p['size_type'] ?? '') === 'shoe_women';
        $out = [];
        for ($n = $women ? 3 : 5; $n <= ($women ? 9 : 12); $n += 0.5) $out[] = 'UK ' . rtrim(rtrim(number_format($n, 1), '0'), '.');
        return $out;
    }
}

if (!function_exists('press_items')) {
    function press_items(): array
    {
        return PressItem::where('visible', true)->orderBy('sort')->orderBy('id')->get()->toArray();
    }
}

if (!function_exists('journal_posts')) {
    function journal_posts(string $status = 'Published'): array
    {
        return JournalPost::where('status', $status)->orderBy('published_at', 'desc')->orderBy('id')->get()->toArray();
    }
}

if (!function_exists('journal_by_slug')) {
    function journal_by_slug(string $slug): ?array
    {
        $j = JournalPost::where('slug', $slug)->where('status', 'Published')->first();
        return $j ? $j->toArray() : null;
    }
}

if (!function_exists('page_by_slug')) {
    function page_by_slug(string $slug): ?array
    {
        $p = Page::where('slug', $slug)->first();
        return $p ? $p->toArray() : null;
    }
}

if (!function_exists('content_blocks')) {
    function content_blocks(string $page = 'home'): array
    {
        return ContentBlock::forPage($page);
    }
}

if (!function_exists('search_site')) {
    function search_site(string $term): array
    {
        $t = mb_strtolower(trim($term));
        if ($t === '') return [];
        $syn = [
            'loafer' => ['slip-on', 'belgian', 'penny', 'loafer', 'mule'],
            'demule' => ['mule'],
            'whole cut' => ['wholecut'],
            'laser' => ['scarring'],
            'painted' => ['miniature'],
            'tattooed' => ['tattoo'],
            'wedding' => ['wedding', 'special occasion', 'peshawari'],
            'groom' => ['wedding', 'peshawari'],
            'sherwani' => ['wedding', 'peshawari'],
            'monogram' => ['initials', 'personalisation'],
            'initials' => ['personalisation', 'initials']
        ];
        $norm = fn($s) => strtr(mb_strtolower((string) $s), ['ā' => 'a', 'ō' => 'o', 'ū' => 'u', 'ī' => 'i']);
        $t = $norm($t);
        $terms = [$t];
        foreach ($syn as $k => $v) if (str_contains($t, $k)) $terms = array_merge($terms, $v);
        $words = preg_split('/\s+/', $t);
        $match = function (string $hay) use ($terms, $words) {
            foreach ($terms as $q) if (str_contains($hay, $q)) return true;
            $all = true; foreach ($words as $w) if (!str_contains($hay, $w)) { $all = false; break; }
            if ($all) return true;
            foreach ($words as $w) {
                if (strlen($w) < 5) continue;
                foreach (preg_split('/\W+/', $hay) as $x) if ($x !== '' && levenshtein($w, $x) <= 1) return true;
            }
            return false;
        };
        $res = ['Products' => [], 'Crafts' => [], 'Journal' => [], 'Pages' => []];
        foreach (published_products() as $p) {
            $hay = $norm(implode(' ', [
                $p['name'], $p['silhouette'], $p['category'], $p['line'],
                $p['craft_name'], $p['occasions'], $p['poetic'],
                implode(' ', array_column($p['colours'], 'name')),
                implode(' ', $p['collections'])
            ]));
            if ($match($hay)) $res['Products'][] = ['t' => $p['name'] . ', ' . $p['silhouette'], 'h' => product_url($p)];
        }
        foreach (crafts() as $c) {
            if ($match($norm($c['name'] . ' ' . $c['tagline'] . ' ' . $c['description']))) {
                $res['Crafts'][] = ['t' => $c['name'] . ', ' . mb_strtolower($c['tagline']), 'h' => url('craft/' . $c['slug'])];
            }
        }
        foreach (journal_posts() as $j) {
            if ($match($norm($j['title'] . ' ' . $j['dek'] . ' ' . strip_tags((string) $j['body_html'])))) {
                $res['Journal'][] = ['t' => $j['title'], 'h' => url('journal/' . $j['slug'])];
            }
        }
        $pages = [
            ['Wedding', 'bespoke/wedding', 'wedding groom bride sherwani date'],
            ['Build your pair', 'bespoke/build', 'bespoke custom builder commission initials monogram personalisation colour'],
            ['Size & Fit Guide', 'size-guide', 'size fit measure conversion eu uk us'],
            ['Care Guide', 'care', 'care polish clean cedar trees shoehorn monsoon'],
            ['Aftercare & Repairs', 'restoration', 'restore resole repair patina touch up'],
            ['Visit and appointments', 'visit', 'store kolkata lucknow appointment visit address flagship'],
            ['Shipping & Delivery', 'shipping', 'shipping duties delivery international dhl express'],
            ['Returns, Exchanges & Cancellations', 'returns', 'returns exchange cancellation refund guarantee'],
            ['Payments & Currencies', 'payments', 'payment currency cards upi netbanking gbp usd inr'],
            ['Bespoke & Made-to-Order Terms', 'bespoke-terms', 'bespoke terms commission advance trial fitting pattern'],
            ['Artisans & the Art', 'house/artisans', 'artisans craft 300 processes handmade workshop'],
            ['Tōramally Green', 'house/green', 'green sustainable tyres denim vulcanisation rehman rahul'],
            ['The House', 'house', 'house luxury metropolitan early 1900s connoisseur'],
        ];
        foreach ($pages as [$title, $path, $k]) {
            if ($match($norm($title . ' ' . $k))) {
                $res['Pages'][] = ['t' => $title, 'h' => url($path)];
            }
        }
        return array_map(fn($a) => array_slice($a, 0, 6), $res);
    }
}

if (!function_exists('bespoke_builder_shapes')) {
    function bespoke_builder_shapes(): array
    {
        return [
            'loafer'   => 'Belgian Loafer',
            'penny'    => 'Penny Loafer',
            'mule'     => 'Mule',
            'oxford'   => 'Oxford',
            'wholecut' => 'Wholecut Oxford',
            'derby'    => 'Derby',
            'adelaide' => 'Adelaide Oxford',
            'slipper'  => 'House Slipper',
            'flat'     => 'Ballet Flat',
            'heel'     => 'Heeled Shoe',
            'belt'     => 'Belt',
            'wallet'   => 'Wallet',
            'pebble'   => 'Pebble / Keepsake',
        ];
    }
}

if (!function_exists('bespoke_builder_art_motifs')) {
    function bespoke_builder_art_motifs(): array
    {
        return [
            'lattice'   => 'House lattice (Scarring pattern)',
            'botanical' => 'Botanical border',
            'peacock'   => 'Peacock',
            'mahi'      => 'The house fish (Mahi)',
            'mandala'   => 'Mandala',
            'snake'     => 'Serpent',
            'none'      => 'None / Custom uploaded thumbnail',
        ];
    }
}

if (!function_exists('bespoke_builder_defaults')) {
    function bespoke_builder_defaults(): array
    {
        $craftDescriptions = [];
        foreach (crafts() as $c) {
            $craftDescriptions[$c['slug']] = [
                'name'  => $c['name'],
                'scale' => $c['scale_word'] ?? '',
                'what'  => $c['description'] ?? '',
            ];
        }

        return [
            'steps' => [
                ['key' => 'silhouette', 'label' => 'Silhouette',  'title' => 'Choose a silhouette', 'subtitle' => '', 'enabled' => true],
                ['key' => 'colour',     'label' => 'Colour',      'title' => 'Choose a colour',     'subtitle' => '', 'enabled' => true],
                ['key' => 'craft',      'label' => 'Craft',       'title' => 'Choose a craft',      'subtitle' => '', 'enabled' => true],
                ['key' => 'artwork',    'label' => 'Artwork',     'title' => 'Choose the artwork',  'subtitle' => '', 'enabled' => true],
                ['key' => 'personalise','label' => 'Personalise', 'title' => 'Add your mark',       'subtitle' => '', 'enabled' => true],
                ['key' => 'size',       'label' => 'Size',        'title' => 'Your size',           'subtitle' => '', 'enabled' => true],
                ['key' => 'review',     'label' => 'Review',      'title' => 'Your Tōramally',      'subtitle' => '', 'enabled' => true],
            ],
            'silhouettes' => [
                ['name' => 'Belgian loafer',  'shape' => 'loafer',   'price' => 16000, 'is_accessory' => false, 'image' => '', 'active' => true, 'sort' => 10],
                ['name' => 'Penny loafer',    'shape' => 'penny',    'price' => 17000, 'is_accessory' => false, 'image' => '', 'active' => true, 'sort' => 20],
                ['name' => 'Mule',            'shape' => 'mule',     'price' => 14000, 'is_accessory' => false, 'image' => '', 'active' => true, 'sort' => 30],
                ['name' => 'Oxford',          'shape' => 'oxford',   'price' => 24000, 'is_accessory' => false, 'image' => '', 'active' => true, 'sort' => 40],
                ['name' => 'Wholecut Oxford', 'shape' => 'wholecut', 'price' => 25000, 'is_accessory' => false, 'image' => '', 'active' => true, 'sort' => 50],
                ['name' => 'Derby',           'shape' => 'derby',    'price' => 23000, 'is_accessory' => false, 'image' => '', 'active' => true, 'sort' => 60],
                ['name' => 'Adelaide Oxford', 'shape' => 'adelaide', 'price' => 24000, 'is_accessory' => false, 'image' => '', 'active' => true, 'sort' => 70],
                ['name' => 'Belt',            'shape' => 'belt',     'price' => 7000,  'is_accessory' => true,  'image' => '', 'active' => true, 'sort' => 80],
                ['name' => 'Wallet',          'shape' => 'wallet',   'price' => 5000,  'is_accessory' => true,  'image' => '', 'active' => true, 'sort' => 90],
            ],
            'colours' => [
                ['name' => 'Black',        'hex' => '#1f1c19', 'active' => true, 'sort' => 10],
                ['name' => 'Oxblood',      'hex' => '#4b1719', 'active' => true, 'sort' => 20],
                ['name' => 'Burgundy',     'hex' => '#5e1f2c', 'active' => true, 'sort' => 30],
                ['name' => 'Tobacco',      'hex' => '#6a4528', 'active' => true, 'sort' => 40],
                ['name' => 'Cognac',       'hex' => '#8f4b21', 'active' => true, 'sort' => 50],
                ['name' => 'Dark Brown',   'hex' => '#3c2619', 'active' => true, 'sort' => 60],
                ['name' => 'Tan',          'hex' => '#a66e3d', 'active' => true, 'sort' => 70],
                ['name' => 'Forest Green', 'hex' => '#26412f', 'active' => true, 'sort' => 80],
                ['name' => 'Navy',         'hex' => '#1e2b45', 'active' => true, 'sort' => 90],
                ['name' => 'Beige',        'hex' => '#c9b28f', 'active' => true, 'sort' => 100],
                ['name' => 'Ivory',        'hex' => '#e9e0cc', 'active' => true, 'sort' => 110],
            ],
            'colour_options' => [
                'allow_custom'        => true,
                'custom_label'        => 'Custom',
                'custom_placeholder'  => "#3A5F4B, or 'the green of old bottle glass'",
                'custom_note'         => 'We reply with a photograph of a real swatch for your approval.',
                'custom_extra_weeks'  => 1,
            ],
            'crafts' => [
                [
                    'slug'                => 'patina',
                    'name'                => $craftDescriptions['patina']['name'] ?? 'Patina',
                    'scale'               => $craftDescriptions['patina']['scale'] ?? 'Quiet',
                    'description'         => $craftDescriptions['patina']['what'] ?? '',
                    'macro_colour'        => 'Cognac',
                    'price'               => 2000,
                    'acc_multiplier'      => 0.5,
                    'lead_min'            => 4,
                    'lead_max'            => 6,
                    'triggers_commission' => false,
                    'active'              => true,
                    'sort'                => 10,
                ],
                [
                    'slug'                => 'scarring',
                    'name'                => $craftDescriptions['scarring']['name'] ?? 'Scarring',
                    'scale'               => $craftDescriptions['scarring']['scale'] ?? 'Marked',
                    'description'         => $craftDescriptions['scarring']['what'] ?? '',
                    'macro_colour'        => 'Dark Brown',
                    'price'               => 6000,
                    'acc_multiplier'      => 0.5,
                    'lead_min'            => 5,
                    'lead_max'            => 7,
                    'triggers_commission' => false,
                    'active'              => true,
                    'sort'                => 20,
                ],
                [
                    'slug'                => 'miniature',
                    'name'                => $craftDescriptions['miniature']['name'] ?? 'Miniature',
                    'scale'               => $craftDescriptions['miniature']['scale'] ?? 'Painted',
                    'description'         => $craftDescriptions['miniature']['what'] ?? '',
                    'macro_colour'        => 'Oxblood',
                    'price'               => 7000,
                    'acc_multiplier'      => 0.5,
                    'lead_min'            => 6,
                    'lead_max'            => 8,
                    'triggers_commission' => false,
                    'active'              => true,
                    'sort'                => 30,
                ],
                [
                    'slug'                => 'tattoo',
                    'name'                => $craftDescriptions['tattoo']['name'] ?? 'Tattoo',
                    'scale'               => $craftDescriptions['tattoo']['scale'] ?? 'Expressive',
                    'description'         => $craftDescriptions['tattoo']['what'] ?? '',
                    'macro_colour'        => 'Tan',
                    'price'               => 8000,
                    'acc_multiplier'      => 0.5,
                    'lead_min'            => 6,
                    'lead_max'            => 8,
                    'triggers_commission' => false,
                    'active'              => true,
                    'sort'                => 40,
                ],
                [
                    'slug'                => 'carving',
                    'name'                => $craftDescriptions['carving']['name'] ?? 'Carving',
                    'scale'               => $craftDescriptions['carving']['scale'] ?? 'Sculpted',
                    'description'         => $craftDescriptions['carving']['what'] ?? '',
                    'macro_colour'        => 'Tobacco',
                    'price'               => 45000,
                    'acc_multiplier'      => 0.5,
                    'lead_min'            => 10,
                    'lead_max'            => 14,
                    'triggers_commission' => true,
                    'active'              => true,
                    'sort'                => 50,
                ],
            ],
            'artworks' => [
                ['craft_slug' => 'scarring',  'key' => 'lattice',   'motif' => 'lattice',   'label' => 'House lattice',     'subtitle' => '', 'price' => 0, 'image' => '', 'active' => true, 'sort' => 10],
                ['craft_slug' => 'miniature', 'key' => 'botanical', 'motif' => 'botanical', 'label' => 'Botanical border',  'subtitle' => '', 'price' => 0, 'image' => '', 'active' => true, 'sort' => 20],
                ['craft_slug' => 'miniature', 'key' => 'peacock',   'motif' => 'peacock',   'label' => 'Peacock',           'subtitle' => '', 'price' => 0, 'image' => '', 'active' => true, 'sort' => 30],
                ['craft_slug' => 'miniature', 'key' => 'mahi',      'motif' => 'mahi',      'label' => 'The house fish',    'subtitle' => '', 'price' => 0, 'image' => '', 'active' => true, 'sort' => 40],
                ['craft_slug' => 'tattoo',    'key' => 'mandala',   'motif' => 'mandala',   'label' => 'Mandala',           'subtitle' => '', 'price' => 0, 'image' => '', 'active' => true, 'sort' => 50],
                ['craft_slug' => 'tattoo',    'key' => 'mahi',      'motif' => 'mahi',      'label' => 'The house fish',    'subtitle' => '', 'price' => 0, 'image' => '', 'active' => true, 'sort' => 60],
                ['craft_slug' => 'carving',   'key' => 'snake',     'motif' => 'snake',     'label' => 'Serpent',           'subtitle' => '', 'price' => 0, 'image' => '', 'active' => true, 'sort' => 70],
            ],
            'artwork_options' => [
                'allow_custom'       => true,
                'custom_label'       => 'Your own',
                'custom_sub'         => 'Sketch, pattern or inspiration.',
                'custom_price'       => 8000,
                'custom_extra_weeks' => 2,
                'no_artwork_note'    => '{craft} carries no artwork. The colour is the art. Continue to add your mark.',
            ],
            'personalise' => [
                'initials_enabled'    => true,
                'initials_price'      => 1500,
                'initials_max_length' => 3,
                'placements'          => ['Heel', 'Insole', 'Tongue'],
                'gold_enabled'        => true,
                'gold_label'          => 'Gold initials',
                'gold_price'          => 2500,
                'nails_enabled'       => true,
                'nails_label'         => 'Brass nail monogram on the sole',
                'nails_price'         => 3500,
                'note'                => '',
            ],
            'sizing' => [
                'systems'        => ['India', 'UK', 'EU', 'US'],
                'default_system' => 'India',
                'uk_min'         => 5,
                'uk_max'         => 12,
                'uk_step'        => 0.5,
                'belt_sizes'     => ['80 cm', '85 cm', '90 cm', '95 cm', '100 cm', '105 cm', '110 cm'],
                'wallet_note'    => 'Wallets are one size.',
            ],
            'review' => [
                'preview_caption' => 'Illustration. Your pair is made by hand; a real swatch photograph and design proof follow for custom work.',
                'commission_note' => 'Custom work is quoted by the house after a short conversation. The estimate becomes final once confirmed.',
                'commission_cta'  => 'Commission this pair',
                'bag_cta'         => 'Add to Bag',
                'allow_share'     => true,
                'allow_whatsapp'  => true,
            ],
        ];
    }
}

if (!function_exists('bespoke_builder_config')) {
    function bespoke_builder_config(): array
    {
        $defaults = bespoke_builder_defaults();
        $raw = setting('bespoke_builder_json', '');
        if (!$raw) {
            return $defaults;
        }
        $saved = json_decode($raw, true);
        if (!is_array($saved)) {
            return $defaults;
        }

        $cfg = $defaults;

        // Steps (preserve 7-step order keyed by 'key')
        if (!empty($saved['steps']) && is_array($saved['steps'])) {
            $savedByKey = [];
            foreach ($saved['steps'] as $st) {
                if (!empty($st['key'])) {
                    $savedByKey[$st['key']] = $st;
                }
            }
            foreach ($cfg['steps'] as $i => $defStep) {
                $k = $defStep['key'];
                if (isset($savedByKey[$k])) {
                    $cfg['steps'][$i] = array_merge($defStep, $savedByKey[$k]);
                }
            }
            // Core steps 0 (silhouette) and 6 (review) always remain enabled
            $cfg['steps'][0]['enabled'] = true;
            $cfg['steps'][6]['enabled'] = true;
        }

        foreach (['silhouettes', 'colours', 'crafts', 'artworks'] as $listKey) {
            if (isset($saved[$listKey]) && is_array($saved[$listKey])) {
                $cfg[$listKey] = $saved[$listKey];
                usort($cfg[$listKey], fn($a, $b) => ((int) ($a['sort'] ?? 0)) <=> ((int) ($b['sort'] ?? 0)));
            }
        }

        foreach (['colour_options', 'artwork_options', 'personalise', 'sizing', 'review'] as $objKey) {
            if (isset($saved[$objKey]) && is_array($saved[$objKey])) {
                $cfg[$objKey] = array_merge($defaults[$objKey], $saved[$objKey]);
            }
        }

        return $cfg;
    }
}
