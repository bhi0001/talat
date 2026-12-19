@props([
    'items' => [],
    'class' => 'text-sm text-gray-600'
])

@if(!empty($items))

    <div {{ $attributes->merge(['class' => 'space-y-1 '.$class]) }}>

        @foreach((array) $items as $item)

            <p>
                @if(is_array($item))
                    {{ $item['message'] ?? json_encode(
                        $item,
                        JSON_UNESCAPED_UNICODE
                    ) }}
                @else
                    {{ $item }}
                @endif
            </p>

        @endforeach

    </div>

@endif