@extends('emails.layout')
@section('title', 'Reset your password')
@section('preheader', 'Use this link to choose a new password.')
@section('content')
    <h1 style="margin:0 0 14px; font-size:24px; line-height:1.3; color:#0f172a;">Reset your password</h1>
    <p style="margin:0 0 6px;">Hi {{ $name }},</p>
    <p style="margin:0;">We received a request to reset the password for your {{ config('company.name') }} account. Click the button below to choose a new one.</p>
    @include('emails.partials.button', ['url' => $url, 'label' => 'Choose a new password'])
    <p style="margin:0 0 6px; font-size:13px; color:#64748b;">This link expires in {{ $expiresIn }}. If you did not request a reset, you can safely ignore this email — your password will not change.</p>
    <hr style="border:0; border-top:1px solid #e2e8f0; margin:24px 0 16px;">
    <p style="margin:0; font-size:12px; color:#94a3b8; word-break:break-all;">Button not working? Paste this link into your browser:<br><a href="{{ $url }}" style="color:#0284c7;">{{ $url }}</a></p>
@endsection
