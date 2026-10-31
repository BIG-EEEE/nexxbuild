<x-mail::message>
# Test email

This is a test email from **{{ config('app.name') }}**, sent to confirm your outgoing email
settings are working correctly.

If you're reading this, delivery succeeded.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
