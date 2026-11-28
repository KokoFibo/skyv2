@php
    $fmt = fn ($n) => $company['currency'].' '.number_format($n, 0, '.', ',');
    $base = max(0, $doc->subtotal - $doc->discount);
    $taxAmount = $doc->total - $base;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Quotation {{ $doc->display_number }}</title>
    @include('pdf.styles')
</head>
<body>
    <div class="head">
        <div>@if ($logo)<img class="logo" src="{{ $logo }}" alt="{{ $company['name'] }}">@endif</div>
        <div class="title">
            <h1>QUOTATION</h1>
            <div class="no">{{ $doc->display_number }}</div>
        </div>
    </div>
    <div class="accent"></div>

    <div class="meta">
        <div>
            <h6>Prepared for</h6>
            <div class="name">{{ $customer->full_name }}</div>
            @if ($customer->job_title)<div class="muted">{{ $customer->job_title }}</div>@endif
            @if ($customer->company)<div>{{ $customer->company }}</div>@endif
            @if ($customer->address)<div class="muted">{{ $customer->address }}</div>@endif
        </div>
        <div>
            <h6>Details</h6>
            <table>
                <tr><td>Date</td><td>{{ $doc->quotation_date->format('d F Y') }}</td></tr>
                <tr><td>Prepared by</td><td>{{ $company['name'] }}</td></tr>
            </table>
        </div>
    </div>

    <table class="items">
        <thead><tr><th style="width:58%">Package &amp; scope</th><th class="c" style="width:12%">Qty</th><th class="r" style="width:30%">Amount</th></tr></thead>
        <tbody>
        @foreach ($doc->items as $item)
            <tr>
                <td>
                    <strong>{{ $item->package }}</strong>
                    @if ($item->description)<div class="desc rich">{!! $item->description !!}</div>@endif
                </td>
                <td class="c">{{ $item->qty }}</td>
                <td class="r">{{ $fmt($item->price * $item->qty) }}<div class="muted" style="font-size:10px">{{ $fmt($item->price) }} each</div></td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr><td class="muted">Subtotal</td><td>{{ $fmt($doc->subtotal) }}</td></tr>
        @if ($doc->discount > 0)<tr><td class="muted">Discount</td><td>− {{ $fmt($doc->discount) }}</td></tr>@endif
        @if ($doc->tax > 0)<tr><td class="muted">Tax ({{ rtrim(rtrim(number_format($doc->tax, 1), '0'), '.') }}%)</td><td>{{ $fmt($taxAmount) }}</td></tr>@endif
        <tr class="grand"><td>Total</td><td>{{ $fmt($doc->total) }}</td></tr>
    </table>

    @if ($doc->notes)
        <div class="box"><h6>Notes</h6><div>{{ $doc->notes }}</div></div>
    @endif

    @if ($signature)
        <div class="sign"><div class="muted">Sincerely,</div><img src="{{ $signature }}" alt="Signature"><div><strong>{{ $company['bank']['holder'] }}</strong></div><div class="muted">{{ $company['name'] }}</div></div>
    @endif
    @if (config('quotation.include_terms'))
        @include('pdf.partials.process')
    @endif
</body>
</html>
