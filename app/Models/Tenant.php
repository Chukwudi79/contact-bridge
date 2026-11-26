<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tenant extends Model
{
    protected $fillable = ['name', 'slug'];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function sources(): HasMany
    {
        return $this->hasMany(ContactSource::class);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(ContactSubmission::class);
    }
}
