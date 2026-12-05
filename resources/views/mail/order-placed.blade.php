@use('App\Support\Money')
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ \App\Http\Middleware\SetLocale::direction() }}">
<body style="margin:0;background:#F4EFE6;color:#292722;font-family:Arial,sans-serif;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0">
<tr><td align="center" style="padding:32px 16px;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;">
        <tr><td style="background:#183B35;color:#F4EFE6;padding:24px;font-family:Georgia,serif;letter-spacing:4px;">BODA STORE</td></tr>
        <tr><td style="padding:24px;font-size:14px;line-height:1.7;">
            <p>{{ __('orders.mail.intro', ['name' => $order->customer_name]) }}</p>
            <p><strong>{{ __('orders.labels.order_number') }}:</strong> <span dir="ltr">{{ $order->order_number }}</span></p>
            <table role="presentation" width="100%" cellpadding="6" cellspacing="0" style="border-top:1px solid #ddd3c1;">
                @foreach ($order->items as $item)
                    <tr>
                        <td>{{ $item->product_name }}@if ($item->variant_label) — {{ $item->variant_label }}@endif × {{ $item->quantity }}</td>
                        <td align="{{ app()->getLocale() === 'ar' ? 'left' : 'right' }}">{{ Money::format($item->line_total) }}</td>
                    </tr>
                @endforeach
                @if ($order->discount_total > 0)
                    <tr><td>{{ __('orders.labels.discount') }}</td><td align="{{ app()->getLocale() === 'ar' ? 'left' : 'right' }}">{{ Money::discount($order->discount_total) }}</td></tr>
                @endif
                <tr><td>{{ __('orders.labels.shipping') }}</td><td align="{{ app()->getLocale() === 'ar' ? 'left' : 'right' }}">{{ Money::format($order->shipping_total) }}</td></tr>
                <tr><td><strong>{{ __('orders.labels.total') }}</strong></td><td align="{{ app()->getLocale() === 'ar' ? 'left' : 'right' }}"><strong>{{ Money::format($order->grand_total) }}</strong></td></tr>
            </table>
            <p>{{ __('orders.mail.pay', ['amount' => Money::format($order->grand_total)]) }}</p>
            <p><a href="{{ route('orders.track') }}" style="color:#B8734D;">{{ __('orders.mail.track') }}</a></p>
        </td></tr>
    </table>
</td></tr>
</table>
</body>
</html>
