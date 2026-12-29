<x-mail::layout>
<x-slot:header>
<x-mail::header :url="route('home')">
MOLOFY
</x-mail::header>
</x-slot:header>

{{ $slot }}

@isset($subcopy)
<x-slot:subcopy>
<x-mail::subcopy>
{{ $subcopy }}
</x-mail::subcopy>
</x-slot:subcopy>
@endisset

<x-slot:footer>
<x-mail::footer>
{{ __('© :year MOLOFY. All rights reserved.', ['year' => now()->year]) }}
</x-mail::footer>
</x-slot:footer>
</x-mail::layout>
