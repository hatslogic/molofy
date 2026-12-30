<x-mail::message>
# {{ __('Hello :name,', ['name' => $contactPerson]) }}

{{ __('A new private scan link and PIN have been issued for :provider. The previous link and PIN no longer work.', ['provider' => $providerName]) }}

<x-mail::button :url="$link">
{{ __('Open scan link') }}
</x-mail::button>

<x-mail::panel>
**{{ __('Your PIN') }}:** `{{ $pin }}`
</x-mail::panel>

{{ __('Open the link and enter the PIN when asked to sign in.') }}

{{ __('Keep these details private and only share them with your team.') }}
</x-mail::message>
