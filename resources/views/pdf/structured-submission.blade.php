<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 34px 38px; }
        body { color: #172033; font: 10px/1.5 DejaVu Sans, sans-serif; }
        h1 { margin: 0 0 5px; color: #0d2242; font-size: 21px; }
        h2 { margin: 24px 0 10px; padding-bottom: 5px; border-bottom: 1px solid #dce4ed; color: #0d2242; font-size: 14px; }
        h3 { margin: 15px 0 5px; color: #0d2242; font-size: 11px; }
        .eyebrow { margin-bottom: 7px; color: #5f9603; font-size: 8px; font-weight: bold; letter-spacing: 1.5px; text-transform: uppercase; }
        .brand-logo { display: block; max-width: 160px; max-height: 52px; margin-bottom: 12px; }
        .meta { margin: 3px 0; color: #526575; }
        .panel { margin-top: 16px; padding: 12px; border: 1px solid #d8e2e8; border-radius: 6px; background: #f8fafc; }
        .field { margin: 8px 0; page-break-inside: avoid; }
        .label { color: #526575; font-size: 8px; font-weight: bold; text-transform: uppercase; }
        .value { margin-top: 2px; white-space: pre-wrap; overflow-wrap: break-word; }
        .feature-list { margin: 4px 0 8px; padding-left: 16px; }
        .muted { color: #64748b; }
        .footer { margin-top: 28px; padding-top: 8px; border-top: 1px solid #d8e2e8; color: #64748b; font-size: 8px; }
    </style>
</head>
<body>
    @if(!empty($logoDataUri))<img class="brand-logo" src="{{ $logoDataUri }}" alt="Company logo">@endif
    <div class="eyebrow">DataPhem · Contact Bridge</div>
    <h1>{{ $submission->form_title }}</h1>
    <div class="meta"><strong>Organisation:</strong> {{ $submission->organization }}</div>
    <div class="meta"><strong>Contact:</strong> {{ $submission->contact_name }} · {{ $submission->email }}</div>
    <div class="meta"><strong>Website:</strong> {{ $submission->website_origin }}</div>
    <div class="meta"><strong>Received:</strong> {{ $submission->created_at->format('d M Y, H:i') }}</div>

    @foreach(($submission->structured_payload['sections'] ?? []) as $section)
        <h2>{{ $section['title'] ?? 'Requirements' }}</h2>
        @foreach(($section['fields'] ?? []) as $field)
            <div class="field">
                <div class="label">{{ $field['label'] ?? '' }}</div>
                <div class="value">{{ $field['value'] ?? '' }}</div>
            </div>
        @endforeach
        @foreach(($section['groups'] ?? []) as $group)
            <h3>{{ $group['title'] ?? 'Selected group' }} <span class="muted">· {{ $group['priority'] ?? 'Not specified' }}</span></h3>
            @if(!empty($group['selected']))
                <ul class="feature-list">
                    @foreach($group['selected'] as $feature)<li>{{ $feature }}</li>@endforeach
                </ul>
            @else
                <div class="value muted">No features selected.</div>
            @endif
            @if(!empty($group['notes']))<div class="field"><div class="label">Additional requirements</div><div class="value">{{ $group['notes'] }}</div></div>@endif
        @endforeach
    @endforeach

    <div class="footer">Consent to be contacted: {{ !empty($submission->structured_payload['consent']) ? 'Yes' : 'No' }}. Please handle this document as confidential business correspondence.</div>
</body>
</html>
