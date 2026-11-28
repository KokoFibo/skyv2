@php
    $fmt = fn ($n) => $company['currency'].' '.number_format($n, 0, '.', ',');
    $base = max(0, $doc->subtotal - $doc->discount);
    $taxAmount = $doc->total - $base;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Invoice {{ $doc->display_number }}</title>
    @include('pdf.styles')
</head>
<body>
    <div class="head">
        <div>@if ($logo)<img class="logo" src="{{ $logo }}" alt="{{ $company['name'] }}">@endif</div>
        <div class="title">
            <h1>INVOICE</h1>
            <div class="no">{{ $doc->display_number }}</div>
        </div>
    </div>
    <div class="accent"></div>

    <div class="meta">
        <div>
            <h6>Billed to</h6>
            <div class="name">{{ $customer->full_name }}</div>
            @if ($customer->company)<div>{{ $customer->company }}</div>@endif
            @if ($customer->address)<div class="muted">{{ $customer->address }}</div>@endif
        </div>
        <div>
            <h6>Details</h6>
            <table>
                <tr><td>Invoice date</td><td>{{ $doc->invoice_date->format('d F Y') }}</td></tr>
                <tr><td>Due date</td><td><strong>{{ $doc->due_date->format('d F Y') }}</strong></td></tr>
                @if ($doc->contract)<tr><td>Contract no.</td><td>{{ $doc->contract->display_number }}</td></tr>@endif
            </table>
        </div>
    </div>

    <table class="items">
        <thead><tr><th style="width:56%">Item description</th><th class="c" style="width:16%">Qty</th><th class="r" style="width:28%">Amount</th></tr></thead>
        <tbody>
        @foreach ($doc->items as $item)
            <tr>
                <td>{{ $item->package }}</td>
                <td class="c">{{ $item->qty }} {{ $item->qty > 1 ? 'packages' : 'package' }}</td>
                <td class="r">{{ $fmt($item->price * $item->qty) }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr><td class="muted">Subtotal</td><td>{{ $fmt($doc->subtotal) }}</td></tr>
        @if ($doc->discount > 0)<tr><td class="muted">Discount</td><td>− {{ $fmt($doc->discount) }}</td></tr>@endif
        @if ($doc->tax > 0)<tr><td class="muted">Tax ({{ rtrim(rtrim(number_format($doc->tax, 1), '0'), '.') }}%)</td><td>{{ $fmt($taxAmount) }}</td></tr>@endif
        <tr class="grand"><td>Total due</td><td>{{ $fmt($doc->total) }}</td></tr>
    </table>

    <div class="box">
        <h6>Payment instructions</h6>
        <div><strong>{{ $company['bank']['holder'] }}</strong></div>
        <div>{{ $company['bank']['name'] }} · {{ $company['bank']['account'] }}</div>
        @if ($doc->notes)<div class="muted" style="margin-top:8px">{{ $doc->notes }}</div>@endif
    </div>

    @if ($signature)
        <div class="sign"><div class="muted">Sincerely,</div><img src="{{ $signature }}" alt="Signature"><div><strong>{{ $company['bank']['holder'] }}</strong></div><div class="muted">{{ $company['name'] }}</div></div>
    @endif
</body>
</html>
