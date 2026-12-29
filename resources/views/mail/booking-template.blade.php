<x-mail::message>
# {{ addcslashes($subjectLine, '\\\\`*_[]') }}

{!! nl2br(e($body)) !!}
</x-mail::message>
