@use('App\Support\Money')
@use('App\Models\Setting')
@php
    $locale = app()->getLocale();
    $end = $locale === 'ar' ? 'left' : 'right';
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ \App\Http\Middleware\SetLocale::direction() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ __('orders.labels.invoice') }} {{ $order->order_number }}</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Arial, sans-serif; color: #292722; margin: 0; padding: 32px; font-size: 14px; }
        .sheet { max-width: 760px; margin: 0 auto; }
        header { display: flex; justify-content: space-between; border-bottom: 2px solid #183B35; padding-bottom: 16px; gap: 24px; }
        h1 { margin: 0; font-family: Georgia, serif; letter-spacing: 4px; font-size: 22px; color: #183B35; }
        .cols { display: flex; justify-content: space-between; gap: 24px; margin: 24px 0; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 9px 6px; border-bottom: 1px solid #ddd3c1; text-align: start; vertical-align: top; }
        .num { text-align: {{ $end }}; white-space: nowrap; }
        tfoot td { border: 0; padding: 4px 6px; }
        tfoot tr:last-child td { font-weight: 700; font-size: 16px; border-top: 2px solid #183B35; padding-top: 10px; }
        button { margin-bottom: 24px; padding: 10px 22px; background: #183B35; color: #F4EFE6; border: 0; cursor: pointer; }
        @media print { button { display: none; } body { padding: 0; } }
    </style>
</head>
<body>
<div class="sheet">
    <button type="button" onclick="window.print()">{{ __('admin.actions.print') }}</button>

    <header>
        <div>
            <h1>BODA STORE</h1>
            <div>{{ Setting::get('store.address_'.$locale) }}</div>
            <div dir="ltr">{{ Setting::get('store.phone') }} · {{ Setting::get('store.email') }}</div>
        </div>
        <div class="num">
            <strong>{{ __('orders.labels.invoice') }}</strong>
            <div dir="ltr">{{ $order->order_number }}</div>
            <div>{{ $order->placed_at?->isoFormat('LL') }}</div>
        </div>
    </header>

    <div class="cols">
        <div>
            <strong>{{ __('orders.labels.shipping_address') }}</strong>
            <div><bdi>{{ $order->customer_name }}</bdi></div>
            @foreach ($order->shipping_address_lines as $line)
                <div><bdi>{{ $line }}</bdi></div>
            @endforeach
            <div dir="ltr">{{ $order->customer_phone }}</div>
        </div>
        <div>
            <div><strong>{{ __('orders.labels.payment_method') }}:</strong> {{ __('orders.payment_method.'.$order->payment_method) }}</div>
            <div><strong>{{ __('orders.labels.delivery_method') }}:</strong> {{ $order->shipping_method_name }}</div>
            <div><strong>{{ __('orders.labels.status') }}:</strong> {{ $order->status->label() }}</div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>{{ __('orders.labels.items') }}</th>
                <th class="num">{{ __('orders.labels.quantity') }}</th>
                <th class="num">{{ __('common.labels.price') }}</th>
                <th class="num">{{ __('orders.labels.total') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->items as $item)
                <tr>
                    <td>{{ $item->product_name }}@if ($item->variant_label)<br><small>{{ $item->variant_label }}</small>@endif<br><small dir="ltr">{{ $item->sku }}</small></td>
                    <td class="num">{{ $item->quantity }}</td>
                    <td class="num">{{ Money::format($item->unit_price) }}</td>
                    <td class="num">{{ Money::format($item->line_total) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr><td colspan="3" class="num">{{ __('orders.labels.subtotal') }}</td><td class="num">{{ Money::format($order->subtotal) }}</td></tr>
            @if ($order->discount_total > 0)
                <tr><td colspan="3" class="num">{{ __('orders.labels.discount') }} {{ $order->coupon_code }}</td><td class="num">{{ Money::discount($order->discount_total) }}</td></tr>
            @endif
            <tr><td colspan="3" class="num">{{ __('orders.labels.shipping') }}</td><td class="num">{{ Money::format($order->shipping_total) }}</td></tr>
            <tr><td colspan="3" class="num">{{ __('orders.labels.total') }}</td><td class="num">{{ Money::format($order->grand_total) }}</td></tr>
        </tfoot>
    </table>

    @if ($order->delivery_notes)
        <p><strong>{{ __('orders.labels.notes') }}:</strong> {{ $order->delivery_notes }}</p>
    @endif
</div>
</body>
</html>
