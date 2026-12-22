@props(['title' => config('app.name', 'GPA Rank')])

@include('layouts.public', [
    'title' => $title,
    'header' => $header ?? null,
    'slot' => $slot,
])
