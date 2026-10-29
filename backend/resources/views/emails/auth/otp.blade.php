<x-mail::message>
# Your sign-in code

Use this code to finish signing in to **{{ config('app.name') }}**:

<x-mail::panel>
<div style="font-size: 28px; font-weight: 700; letter-spacing: 0.3em; text-align: center;">
{{ $code }}
</div>
</x-mail::panel>

This code expires in {{ $expiresInMinutes }} minutes and can only be used once.

If you didn't try to sign in, you can safely ignore this email — your account is still secure.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
