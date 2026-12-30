@extends('emails.layouts.base')

@php
    $subjectLine = 'Welcome to SoilnWater';
    $steps = match ($role) {
        'student' => [
            'Add your class, board, school and subjects, so we can show you the right study material.',
            'Explore notes, question papers and courses in the Education Hub.',
            'Find teachers, tutors and institutions near you.',
        ],
        'teacher' => [
            'Complete your public profile: photo, headline, about you, subjects, classes, qualifications and experience.',
            'Upload notes, question papers and study material for students.',
            'Answer enquiries from students and parents.',
        ],
        default => [
            'Complete your public profile: logo, about, board or university, classes and facilities.',
            'Add notices, achievements and photos to your public page.',
            'Answer enquiries from students and parents.',
        ],
    };
@endphp

@section('content')
    <p style="margin: 0 0 6px; color: #15803d; font-size: 12px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase;">Education Hub</p>
    <h1 style="margin: 0 0 12px; color: #111827; font-size: 22px; line-height: 1.3;">Welcome to SoilnWater!</h1>

    <p style="margin: 0 0 10px; color: #374151; font-size: 15px; line-height: 1.7;">Hello {{ $name }},</p>
    <p style="margin: 0 0 16px; color: #374151; font-size: 15px; line-height: 1.7;">
        Thank you for joining SoilnWater as a <strong>{{ $roleLabel }}</strong>. Your email and phone number are verified and your account is active: you can sign in and use your dashboard right away.
    </p>

    <p style="margin: 0 0 8px; color: #111827; font-size: 15px; font-weight: 700;">Your next steps</p>
    <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="margin: 0 0 18px;">
        <tr>
            <td style="padding: 14px 16px; background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px;">
                @foreach ($steps as $step)
                    <p style="margin: 0 0 6px; font-size: 14px; line-height: 1.6; color: #334155;">{{ $loop->iteration }}. {{ $step }}</p>
                @endforeach
            </td>
        </tr>
    </table>

    <p style="margin: 0 0 12px;">
        <a href="{{ $profileUrl }}" style="display: inline-block; padding: 12px 20px; background-color: #15803d; color: #ffffff; text-decoration: none; border-radius: 8px; font-size: 14px; font-weight: 600;">{{ $role === 'student' ? 'Complete my profile' : 'Complete my public profile' }}</a>
    </p>
    <p style="margin: 0 0 20px; font-size: 14px; line-height: 1.7; color: #4b5563;">
        <a href="{{ $dashboardUrl }}" style="color: #15803d;">Go to my dashboard</a>
        @if ($publicUrl)
            &nbsp;·&nbsp; <a href="{{ $publicUrl }}" style="color: #15803d;">See my public page</a>
        @endif
    </p>

    <p style="margin: 0; color: #4b5563; font-size: 14px; line-height: 1.7;">Regards,<br><strong>{{ config('app.name', 'SoilNWater') }} Team</strong></p>
@endsection
