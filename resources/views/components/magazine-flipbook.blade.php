@props([
  'edition',
  'featured' => false,
])

<x-magazine-book :edition="$edition" :featured="$featured" />
