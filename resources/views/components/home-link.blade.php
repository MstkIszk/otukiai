@props([
    'label' => 'トップへ',
])

<a {{ $attributes->merge(['href' => route('home')]) }}>
    {{ $label }}
</a>