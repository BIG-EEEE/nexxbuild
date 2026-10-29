<x-mail::message>
@if ($intro)
{!! $intro !!}
@else
# Thanks for your order, {{ $order->customer_name }}.

Your payment for order **{{ $order->order_number }}** has been received.
@endif

<x-mail::table>
| Item | Qty | Amount |
| :--- | :-: | -----: |
@foreach ($order->items as $item)
| {{ $item->product_name }} | {{ $item->quantity }} | {{ $order->currency }} {{ number_format((float) $item->subtotal, 2) }} |
@endforeach
</x-mail::table>

**Total: {{ $order->currency }} {{ number_format((float) $order->total, 2) }}**

<x-mail::button :url="$receiptUrl">
{{ $buttonLabel ?? 'View your receipt' }}
</x-mail::button>

@if ($footer)
{!! $footer !!}
@else
If you have any questions about this order, just reply to this email.

Thanks,<br>
{{ config('app.name') }}
@endif
</x-mail::message>
