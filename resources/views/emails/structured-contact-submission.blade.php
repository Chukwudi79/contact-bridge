@php
    $eyebrow = $source->email_eyebrow ?: 'Contact Bridge';
    $heading = $source->email_heading ?: 'A structured form was submitted';
    $intro = $source->email_intro ?: 'A visitor submitted '.$submission['form_title'].' from '.$submission['website_origin'].'.';
    $footer = $source->email_footer ?: 'The complete requirements are attached as a PDF.';
    $headerColor = $source->email_header_color ?: '#111b36';
    $accentColor = $source->email_accent_color ?: '#276ef1';
    $backgroundColor = $source->email_background_color ?: '#f4f7fb';
    $logo = $source->email_logo_path ? url(\Illuminate\Support\Facades\Storage::disk('public')->url($source->email_logo_path)) : null;
@endphp
<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ $heading }}</title></head>
<body style="margin:0;background:{{ $backgroundColor }};color:#172033;font-family:Arial,Helvetica,sans-serif;">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:{{ $backgroundColor }};padding:32px 12px;"><tr><td align="center">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:640px;background:#fff;border:1px solid #e4eaf2;border-radius:12px;overflow:hidden;">
    <tr><td style="padding:30px 36px;background:{{ $headerColor }};color:#fff;">
        @if($logo)<img src="{{ $logo }}" alt="{{ $eyebrow }} logo" style="display:block;max-width:160px;max-height:52px;width:auto;height:auto;margin:0 0 16px;">@endif
        <div style="font-size:12px;letter-spacing:2px;text-transform:uppercase;color:#bcd0f5;">{{ $eyebrow }}</div>
        <h1 style="margin:12px 0 0;font-size:24px;line-height:1.3;">{{ $heading }}</h1>
        <p style="margin:10px 0 0;color:#e0e9fb;font-size:14px;line-height:1.55;">{{ $intro }}</p>
    </td></tr>
    <tr><td style="padding:30px 36px;line-height:1.65;">
        <p style="margin:0 0 8px;color:#70809a;font-size:12px;text-transform:uppercase;letter-spacing:1px;">Organisation</p>
        <p style="margin:0 0 20px;font-size:18px;font-weight:bold;">{{ $submission['organization'] }}</p>
        <p style="margin:0 0 6px;color:#70809a;font-size:12px;text-transform:uppercase;letter-spacing:1px;">Contact</p>
        <p style="margin:0 0 20px;">{{ $submission['contact_name'] }} · <a href="mailto:{{ $submission['email'] }}" style="color:{{ $accentColor }};">{{ $submission['email'] }}</a></p>
        <p style="margin:0;">{{ $footer }}</p>
        <p style="margin:20px 0 0;font-size:13px;color:#70809a;">Form: {{ $submission['form_title'] }}</p>
    </td></tr>
    <tr><td style="padding:18px 36px;background:#f8fafc;color:#8491a7;font-size:12px;line-height:1.55;">Origin: {{ $submission['website_origin'] }} · Recipient: {{ $submission['recipient'] }} · {{ $submission['submitted_at'] }}</td></tr>
</table>
</td></tr></table>
</body>
</html>
