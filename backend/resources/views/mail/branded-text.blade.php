@if ($greeting){!! $greeting !!}

@endif
@foreach ($blocks as $block)
@if ($block['type'] === 'line' || $block['type'] === 'note')
{!! $block['text'] !!}

@elseif ($block['type'] === 'reference')
{!! $block['label'] !!}: {!! $block['value'] !!}

@elseif ($block['type'] === 'details')
{!! strtoupper($block['title']) !!}
@foreach ($block['rows'] as $label => $value)
{!! $label !!}: {!! str_replace("\n", ', ', $value) !!}
@endforeach

@elseif ($block['type'] === 'action')
{!! $block['label'] !!}: {!! $block['url'] !!}

@endif
@endforeach
Kind regards,
{!! $brand['name'] !!}

--
{!! $brand['legal_name'] !!}
@if ($brand['address']){!! $brand['address'] !!}
@endif
@if ($brand['email']){!! $brand['email'] !!}@endif @if ($brand['phone']) | {!! $brand['phone'] !!}@endif

{!! $brand['website'] !!}
{!! $brand['copyright'] !!}
