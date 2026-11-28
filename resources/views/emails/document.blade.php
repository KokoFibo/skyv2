@php
    $fmt = fn ($n) => config('company.currency').' '.number_format($n, 0, '.', ',');
    $isInvoice = $type === 'invoice';
    $date = $isInvoice ? $doc->invoice_date : $doc->quotation_date;
@endphp
@extends('emails.layout')
@section('title', $label.' '.$doc->display_number)
@section('preheader', $label.' '.$doc->display_number.' — '.$fmt($doc->total))
@section('content')
    <h1 style="margin:0 0 14px; font-size:24px; line-height:1.3; color:#0f172a;">{{ $label }} {{ $doc->display_number }}</h1>
    <p style="margin:0 0 6px;">Dear {{ $customer->full_name }},</p>
    <p style="margin:0;">
        @if ($isInvoice)
            Thank you for choosing {{ config('company.name') }}. Please find your invoice attached as a PDF.
        @else
            Thank you for your interest in {{ config('company.name') }}. Please find our quotation attached as a PDF.
        @endif
    </p>

    @if ($note)
        <p style="margin:16px 0 0; padding:14px 16px; background:#f8fafc; border-left:3px solid #0ea5e9; border-radius:6px; color:#475569;">{!! nl2br(e($note)) !!}</p>
    @endif

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:24px 0 8px; background:#f0f9ff; border-radius:12px;">
        <tr>
            <td style="padding:18px 22px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px;">
                    <tr><td style="padding:3px 0; color:#64748b;">{{ $label }} no.</td><td align="right" style="padding:3px 0; font-weight:600;">{{ $doc->display_number }}</td></tr>
                    <tr><td style="padding:3px 0; color:#64748b;">Date</td><td align="right" style="padding:3px 0;">{{ $date->format('d F Y') }}</td></tr>
                    @if ($isInvoice)
                        <tr><td style="padding:3px 0; color:#64748b;">Due date</td><td align="right" style="padding:3px 0; font-weight:600;">{{ $doc->due_date->format('d F Y') }}</td></tr>
                    @endif
                    <tr><td colspan="2" style="padding:8px 0 0;"><div style="border-top:1px solid #bae6fd;"></div></td></tr>
                    <tr><td style="padding:8px 0 0; color:#075985; font-weight:600;">Total</td><td align="right" style="padding:8px 0 0; font-size:20px; font-weight:700; color:#075985;">{{ $fmt($doc->total) }}</td></tr>
                </table>
            </td>
        </tr>
    </table>

    @if ($isInvoice)
        <p style="margin:18px 0 0; font-size:14px;"><strong>Payment to</strong><br>
            {{ config('company.bank.holder') }}<br>{{ config('company.bank.name') }} · {{ config('company.bank.account') }}</p>
    @endif

    <p style="margin:24px 0 0; font-size:14px;">If you have any questions, just reply to this email — we are happy to help.</p>
    <p style="margin:18px 0 0;">Warm regards,<br><strong>{{ config('company.name') }}</strong></p>
@endsection
