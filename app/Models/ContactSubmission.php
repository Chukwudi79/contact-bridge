<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContactSubmission extends Model
{
    protected $fillable = [
        'tenant_id', 'website_origin', 'recipient', 'first_name', 'last_name', 'email',
        'product', 'message', 'status', 'failure_reason', 'sent_at', 'form_key', 'form_title',
        'organization', 'contact_name', 'structured_payload', 'pdf_path', 'acknowledgement_status',
    ];

    protected function casts(): array
    {
        return ['sent_at' => 'datetime', 'structured_payload' => 'array'];
    }

    public function events(): HasMany
    {
        return $this->hasMany(ContactSubmissionEvent::class)->latest();
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
