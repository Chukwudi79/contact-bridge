<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ $submission->form_title ?: 'Submission received' }}</title></head>
<body style="margin:0;background:#f4f7fb;color:#172033;font-family:Arial,Helvetica,sans-serif;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f4f7fb;padding:32px 12px;">
        <tr><td align="center">
            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:640px;background:#fff;border:1px solid #e4eaf2;border-radius:12px;">
                <tr><td style="padding:36px;">
                    @foreach($paragraphs as $paragraph)
                        @if($loop->first && str_starts_with($paragraph, 'Dear '.$submission->organization.','))
                            <p>Dear <strong>{{ $submission->organization }}</strong>,</p>
                        @else
                            <p style="white-space:pre-line;">{{ $paragraph }}</p>
                        @endif
                    @endforeach
                </td></tr>
            </table>
        </td></tr>
    </table>
</body>
</html>
