@extends('admin.layout')
@section('content')
<style>
.detail-grid{display:grid;grid-template-columns:minmax(0,1.2fr) minmax(320px,.8fr);gap:20px}.detail-label{margin-bottom:7px;color:#718096;font-size:10px;font-weight:800;letter-spacing:.11em;text-transform:uppercase}.detail-value{line-height:1.65}.message-box{margin-top:20px;padding:18px;border:1px solid #e4eaf2;border-radius:8px;background:#f8fafc;line-height:1.7;white-space:pre-line}.failure-box{margin-top:18px;padding:15px;border:1px solid #ffc7c0;border-radius:8px;background:#fff1ee;color:#9d2e23;font:12px/1.6 Consolas,monospace;white-space:pre-wrap}.reply-field{margin-bottom:15px}.reply-field label{display:block;margin-bottom:7px;color:#526076;font-size:12px;font-weight:700}.reply-field input,.reply-field textarea{width:100%}.reply-field textarea{min-height:150px;padding:11px;border:1px solid #d7deea;border-radius:8px;font:13px "DM Sans",Arial,sans-serif;resize:vertical}.timeline{display:grid;gap:0}.timeline-item{position:relative;padding:0 0 22px 25px;border-left:1px solid #dce4f0}.timeline-item:last-child{padding-bottom:0;border-left:0}.timeline-dot{position:absolute;left:-6px;top:2px;width:11px;height:11px;border:2px solid #fff;border-radius:50%;background:var(--blue);box-shadow:0 0 0 1px #c8d4ea}.timeline-item.failed .timeline-dot{background:var(--coral)}.timeline-item.sent .timeline-dot{background:var(--green)}.timeline-meta{margin-top:4px;color:#7d889b;font-size:11px}.context{margin-top:9px;padding:10px;border-radius:6px;background:#f8fafc;color:#536078;font:11px/1.5 Consolas,monospace;white-space:pre-wrap;overflow:auto}.answer-section{margin-top:20px;padding-top:16px;border-top:1px solid #e4eaf2}.answer-section h3{margin:0 0 12px;color:#111827;font-size:15px}.answer-field{margin:0 0 12px}.answer-field dt{color:#718096;font-size:10px;font-weight:800;letter-spacing:.08em;text-transform:uppercase}.answer-field dd{margin:3px 0 0;line-height:1.6;white-space:pre-line;overflow-wrap:anywhere}.answer-group{margin:12px 0;padding:12px;border:1px solid #e4eaf2;border-radius:8px}.answer-group h4{margin:0 0 8px;font-size:13px}.answer-group ul{margin:0;padding-left:18px;font-size:13px;line-height:1.6}@media(max-width:900px){.detail-grid{grid-template-columns:1fr}}
</style>
<div class="page-head">
    <div><div class="eyebrow">Submission record #{{ $submission->id }}</div><h1>{{ $submission->organization ?: ($submission->contact_name ?: trim($submission->first_name.' '.$submission->last_name)) }}</h1><div class="muted">Received {{ $submission->created_at->format('d M Y, H:i') }} from {{ $submission->website_origin }}
        @if($submission->form_title) · {{ $submission->form_title }} @endif
    </div></div>
    <div class="actions">
        <a class="button secondary" href="{{ route('admin.submissions.index') }}">Back to submissions</a>
        @if($submission->status === 'failed')
            <form method="POST" action="{{ route('admin.submissions.resend', $submission) }}">@csrf<button class="button" type="submit">Resend failed delivery</button></form>
        @endif
        @if($submission->acknowledgement_status === 'failed')
            <form method="POST" action="{{ route('admin.submissions.acknowledgement.resend', $submission) }}">@csrf<button class="button" type="submit">Resend acknowledgement</button></form>
        @endif
        @if($submission->pdf_path)
            <a class="button secondary" href="{{ route('admin.submissions.pdf', $submission) }}">Download PDF</a>
        @endif
    </div>
</div>
<div class="detail-grid">
    <section class="card card-pad">
        <div style="display:flex;justify-content:space-between;gap:16px;align-items:start"><div><div class="detail-label">Company delivery status</div><span class="badge {{ $submission->status }}">{{ str_replace('_',' ', $submission->status) }}</span></div><div style="text-align:right"><div class="detail-label">{{ $submission->form_title ? 'Form' : 'Product' }}</div><div class="detail-value">{{ $submission->form_title ?: ($submission->product ?: 'General inquiry') }}</div></div></div>
        @if($submission->structured_payload)<div style="margin-top:16px"><div class="detail-label">Submitter acknowledgement</div><span class="badge {{ $submission->acknowledgement_status }}">{{ str_replace('_',' ', $submission->acknowledgement_status) }}</span></div>@endif
        @if($submission->failure_reason)<div class="failure-box"><strong>Company delivery error</strong><br>{{ $submission->failure_reason }}</div>@endif
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:18px;margin-top:25px"><div><div class="detail-label">Contact</div><div class="detail-value"><strong>{{ $submission->contact_name ?: trim($submission->first_name.' '.$submission->last_name) }}</strong><br><a href="mailto:{{ $submission->email }}">{{ $submission->email }}</a></div></div><div><div class="detail-label">Recipient inbox</div><div class="detail-value">{{ $submission->recipient }}</div></div></div>

        @if($submission->structured_payload)
            <div class="detail-label" style="margin-top:25px">Structured form responses</div>
            @foreach(($submission->structured_payload['sections'] ?? []) as $section)
                <div class="answer-section"><h3>{{ $section['title'] ?? 'Form section' }}</h3>
                    @foreach(($section['fields'] ?? []) as $field)
                        <dl class="answer-field"><dt>{{ $field['label'] ?? '' }}</dt><dd>{{ $field['value'] ?? '' }}</dd></dl>
                    @endforeach
                    @foreach(($section['groups'] ?? []) as $group)
                        <div class="answer-group"><h4>{{ $group['title'] ?? 'Selected group' }} <span class="muted">· {{ $group['priority'] ?? 'Not specified' }}</span></h4>
                            @if(!empty($group['selected']))<ul>@foreach($group['selected'] as $feature)<li>{{ $feature }}</li>@endforeach</ul>@else<div class="muted" style="font-size:13px">No features selected.</div>@endif
                            @if(!empty($group['notes']))<p style="margin:10px 0 0;white-space:pre-line"><strong>Additional requirements:</strong><br>{{ $group['notes'] }}</p>@endif
                        </div>
                    @endforeach
                </div>
            @endforeach
        @else
            <div class="detail-label" style="margin-top:25px">Visitor message</div><div class="message-box">{{ $submission->message }}</div>
        @endif
        @if($submission->pdf_path)<p class="muted" style="margin-top:18px;font-size:12px">The generated requirements PDF is stored privately and can be downloaded by an administrator.</p>@endif
    </section>

    <aside style="display:grid;gap:20px;align-content:start">
        <section class="card card-pad"><h2 style="margin:0 0 7px">Reply directly</h2><div class="muted" style="margin-bottom:19px;font-size:13px">Send from Contact Bridge to {{ $submission->email }} through the configured SMTP mailbox.</div><form method="POST" action="{{ route('admin.submissions.reply', $submission) }}">@csrf<div class="reply-field"><label for="subject">Subject</label><input id="subject" name="subject" value="{{ old('subject', 'Re: '.($submission->form_title ?: $submission->product ?: 'Your message')) }}" required></div><div class="reply-field"><label for="body">Message</label><textarea id="body" name="body" required>{{ old('body') }}</textarea></div><button class="button" type="submit">Send reply</button></form></section>
        <section class="card card-pad"><h2 style="margin:0 0 20px">Delivery timeline</h2><div class="timeline">@forelse($events as $event)<div class="timeline-item {{ $event->status }}"><i class="timeline-dot"></i><strong style="font-size:13px">{{ ucfirst(str_replace('_', ' ', $event->event)) }}</strong><div class="muted" style="margin-top:4px;font-size:12px">{{ $event->message }}</div><div class="timeline-meta">{{ $event->created_at->format('d M Y, H:i:s') }}@if($event->user) · {{ $event->user->name }}@endif</div>@if($event->context)<div class="context">{{ json_encode($event->context, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</div>@endif</div>@empty<div class="muted">No audit events recorded for this submission.</div>@endforelse</div></section>
    </aside>
</div>
@endsection
