@extends('emails.layout')
@section('title', 'You have been invited')
@section('preheader', 'Set your password to start using '.config('company.name').'.')
@section('content')
    <h1 style="margin:0 0 14px; font-size:24px; line-height:1.3; color:#0f172a;">Welcome aboard, {{ $name }}</h1>
    <p style="margin:0;">{{ $invitedBy }} has invited you to {{ config('company.name') }} as <strong>{{ $role }}</strong>. Create your password to activate your account.</p>
    @include('emails.partials.button', ['url' => $url, 'label' => 'Set my password'])
    <p style="margin:0 0 6px; font-size:13px; color:#64748b;">This invitation link expires in {{ $expiresIn }}. If it has expired, ask your administrator to send a new one, or use “Forgot password” on the sign-in page.</p>
    <hr style="border:0; border-top:1px solid #e2e8f0; margin:24px 0 16px;">
    <p style="margin:0; font-size:12px; color:#94a3b8; word-break:break-all;">Button not working? Paste this link into your browser:<br><a href="{{ $url }}" style="color:#0284c7;">{{ $url }}</a></p>
@endsection
