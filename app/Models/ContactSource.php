<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContactSource extends Model
{
    protected $fillable = [
        'tenant_id', 'origin', 'recipient', 'is_active', 'email_subject', 'email_eyebrow',
        'email_heading', 'email_intro', 'email_footer', 'email_header_image_path',
        'email_logo_path', 'email_header_color', 'email_accent_color', 'email_background_color',
        'acknowledgement_subject', 'acknowledgement_body', 'pdf_attachment_enabled',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'pdf_attachment_enabled' => 'boolean'];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
