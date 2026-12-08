<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LinkProtection extends Model
{
    use HasFactory;

    protected $table = 'link_protections';

    protected $fillable = [
        'protectable_id',
        'protectable_type',
        'protection_type',
        'title',
        'description',
        'form_mode',
        'countdown_seconds',
        'allow_skip',
        'is_active',
        'password_hash',
        'pin_hash',
        'form_url',
    ];

    protected $casts = [
        'countdown_seconds' => 'integer',
        'allow_skip' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function protectable()
    {
        return $this->morphTo();
    }

    public function roles()
    {
        return $this->hasMany(
            LinkProtectionRole::class,
            'link_protection_id'
        );
    }

    public function accesses()
    {
        return $this->hasMany(
            LinkProtectionAccess::class,
            'link_protection_id'
        );
    }

    public function submissions()
    {
        return $this->hasMany(
            LinkProtectionSubmission::class,
            'link_protection_id'
        );
    }
}