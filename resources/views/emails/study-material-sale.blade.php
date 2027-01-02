@extends('emails.layouts.base')

@section('content')
<h2 style="margin:0 0 12px;font-size:22px;color:#0f172a;">{{ $subjectLine }}</h2>
<p style="margin:0 0 12px;">Hello {{ $recipientName ?: 'there' }},</p>
<p style="margin:0 0 18px;line-height:1.6;">{{ $messageText }}</p>

@if($rows !== [])
<table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="border-collapse:collapse;border:1px solid #dbe5ef;margin-bottom:18px;">
    @foreach($rows as $label => $value)
        <tr>
            <td style="padding:10px 14px;background:#f8fbff;border-bottom:1px solid #dbe5ef;width:40%;font-weight:700;color:#0f172a;">{{ $label }}</td>
            <td style="padding:10px 14px;border-bottom:1px solid #dbe5ef;color:#1e293b;">{{ $value }}</td>
        </tr>
    @endforeach
</table>
@endif

@if($buttonUrl)
<p style="margin:0 0 10px;"><a href="{{ $buttonUrl }}" style="display:inline-block;padding:11px 18px;border-radius:8px;background:#12824e;color:#fff;text-decoration:none;font-weight:700;">{{ $buttonLabel }}</a></p>
@endif
@endsection
