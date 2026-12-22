@extends('emails.layouts.base')

@php($subjectLine = $heading)

@section('content')
    <p style="margin: 0 0 6px; color: #15803d; font-size: 12px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase;">Edu Exchange</p>
    <h1 style="margin: 0 0 12px; color: #111827; font-size: 22px; line-height: 1.3;">{{ $heading }}</h1>

    @if ($greetingName)
        <p style="margin: 0 0 10px; color: #374151; font-size: 15px; line-height: 1.7;">Hello {{ $greetingName }},</p>
    @endif
    <p style="margin: 0 0 16px; color: #374151; font-size: 15px; line-height: 1.7;">{{ $body }}</p>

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

    @if ($actionUrl)
        <p style="margin: 0 0 20px;">
            <a href="{{ $actionUrl }}" style="display: inline-block; padding: 12px 20px; background-color: #15803d; color: #ffffff; text-decoration: none; border-radius: 8px; font-size: 14px; font-weight: 600;">{{ $actionText ?: 'Open' }}</a>
        </p>
    @endif

    <p style="margin: 0; color: #4b5563; font-size: 14px; line-height: 1.7;">Regards,<br><strong>{{ config('app.name', 'SoilNWater') }} Team</strong></p>
@endsection
