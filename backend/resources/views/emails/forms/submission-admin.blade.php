<x-mail::message>
# New submission — {{ $formName }}

Submitted {{ $submittedAt->format('M j, Y \a\t g:ia') }}.

<x-mail::table>
| Field | Value |
| :--- | :--- |
@foreach ($rows as $row)
| {{ $row['label'] }} | {{ $row['value'] }} |
@endforeach
</x-mail::table>

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
