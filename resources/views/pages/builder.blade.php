@extends('layouts.app')

@section('content')
@php
    $b = bespoke_builder_config();

    $silList = [];
    foreach ($b['silhouettes'] as $s) {
        if (empty($s['active'])) continue;
        $silList[] = [
            $s['name'],
            $s['shape'] ?: 'loafer',
            (int) $s['price'],
            !empty($s['is_accessory']),
            !empty($s['image']) ? asset($s['image']) : '',
        ];
    }

    $colourMap = [];
    foreach ($b['colours'] as $c) {
        if (empty($c['active'])) continue;
        $colourMap[$c['name']] = $c['hex'];
    }

    $craftMap = [];
    foreach ($b['crafts'] as $cr) {
        if (empty($cr['active'])) continue;
        $craftMap[$cr['slug']] = [
            'price'               => (int) $cr['price'],
            'weeks'               => [(int) $cr['lead_min'], (int) $cr['lead_max']],
            'acc_multiplier'      => (float) ($cr['acc_multiplier'] ?? 0.5),
            'triggers_commission' => !empty($cr['triggers_commission']),
            'name'                => $cr['name'],
            'scale'               => $cr['scale'] ?? '',
            'description'         => $cr['description'] ?? '',
            'macro_colour'        => $cr['macro_colour'] ?? 'Cognac',
        ];
    }

    $artMap = [];
    foreach ($b['artworks'] as $a) {
        if (empty($a['active'])) continue;
        $artMap[$a['craft_slug']][] = [
            'key'      => $a['key'],
            'label'    => $a['label'],
            'motif'    => $a['motif'] ?? $a['key'],
            'subtitle' => $a['subtitle'] ?? '',
            'price'    => (int) ($a['price'] ?? 0),
            'image'    => !empty($a['image']) ? asset($a['image']) : '',
        ];
    }

    $cfg = [
        'STEPS'       => array_values($b['steps']),
        'SIL'         => $silList,
        'COLOURS'     => $colourMap,
        'COL_OPT'     => $b['colour_options'],
        'CRAFT'       => $craftMap,
        'ART'         => $artMap,
        'ART_OPT'     => $b['artwork_options'],
        'PERSONALISE' => $b['personalise'],
        'SIZING'      => $b['sizing'],
        'REVIEW'      => $b['review'],
        'ADDON'       => [
            'initials' => (int) ($b['personalise']['initials_price'] ?? 1500),
            'gold'     => (int) ($b['personalise']['gold_price'] ?? 2500),
            'nails'    => (int) ($b['personalise']['nails_price'] ?? 3500),
            'custom'   => (int) ($b['artwork_options']['custom_price'] ?? 8000),
        ],
        'from'        => $from ? [
            'sil'    => $from['silhouette'],
            'colour' => $from['colours'][0]['name'] ?? '',
            'craft'  => $from['craft'] ?? '',
            'art'    => $from['drawing']['art'] ?? '',
        ] : null,
    ];
@endphp

<div class="wrap" data-builder>
  @include('partials.crumbs', ['items' => [['Home', ''], ['Bespoke', 'bespoke'], ['Build your pair', null]]])
  <div class="builder">
    <div>
      <div class="prev" data-prev aria-live="polite"></div>
      <p class="small muted" style="margin-top:8px">{{ $b['review']['preview_caption'] }}</p>
    </div>
    <div>
      <div class="prog" data-prog aria-hidden="true"></div>
      <div data-stepbody>
        <noscript><p>The builder needs JavaScript. You can also <a href="{{ url('appointments') }}">book an appointment</a> or message us on WhatsApp.</p></noscript>
      </div>
    </div>
  </div>
</div>
<script type="application/json" id="builderData">{!! json_encode($cfg, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endsection
