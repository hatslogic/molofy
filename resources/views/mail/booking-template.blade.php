<x-mail::message>
# {!! preg_replace('/\b((?=[A-Z0-9-]*[0-9])[A-Z0-9]+(?:-[A-Z0-9]+)+)\b/', '<span style="white-space: nowrap;">$1</span>', e(addcslashes($subjectLine, '\\\\`*_[]'))) !!}

@foreach (preg_split('/(?:\r?\n){2,}/', trim($body)) as $paragraph)
@if (str_contains(trim($paragraph), "\n"))
<x-mail::panel>
{!! nl2br(e(trim($paragraph))) !!}
</x-mail::panel>
@else
{{ trim($paragraph) }}
@endif

@endforeach
</x-mail::message>
