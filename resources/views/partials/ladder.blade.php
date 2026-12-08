<div class="ladder" role="region" aria-label="The craft ladder" tabindex="0"><ol>
@foreach (crafts() as $l)
  @if (!empty($l['on_ladder']))
  <li><a href="{{ url('craft/' . $l['slug']) }}" data-track="select_craft" data-craft="{{ $l['slug'] }}">
    <div class="macro">{!! craft_visual_slot($l['slug']) !!}</div>
    <h3 class="h3">{{ $l['name'] }}</h3><div class="scale">{{ $l['scale_word'] . '. ' . $l['tagline'] }}</div>
    <div class="from">{!! $l['from_price'] ? 'from ' . money((int) $l['from_price']) : 'By commission' !!}</div></a></li>
  @endif
@endforeach
</ol></div>
