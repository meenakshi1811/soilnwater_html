@extends('emails.layouts.base')

@php($subjectLine = 'New '.$roleLabel.' registered')

@section('content')
    <p style="margin: 0 0 6px; color: #15803d; font-size: 12px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase;">Education Hub · New registration</p>
    <h1 style="margin: 0 0 12px; color: #111827; font-size: 22px; line-height: 1.3;">New {{ $roleLabel }} registered</h1>

    <p style="margin: 0 0 16px; color: #374151; font-size: 15px; line-height: 1.7;">
        {{ $name }} signed up as a <strong>{{ $roleLabel }}</strong> and verified their email and phone number. The account was approved automatically and is active.
    </p>

    @if ($details !== [])
        <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="margin: 0 0 18px;">
            <tr>
                <td style="padding: 14px 16px; background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px;">
                    @foreach ($details as $label => $value)
                        <p style="margin: 0 0 6px; font-size: 13px; color: #334155;"><strong>{{ $label }}:</strong> {{ $value }}</p>
                    @endforeach
                </td>
            </tr>
        </table>
    @endif

    @if ($adminUrl)
        <p style="margin: 0 0 20px;">
            <a href="{{ $adminUrl }}" style="display: inline-block; padding: 12px 20px; background-color: #15803d; color: #ffffff; text-decoration: none; border-radius: 8px; font-size: 14px; font-weight: 600;">Open in admin</a>
        </p>
    @endif

    <p style="margin: 0; color: #4b5563; font-size: 14px; line-height: 1.7;">Regards,<br><strong>{{ config('app.name', 'SoilNWater') }} Team</strong></p>
@endsection
