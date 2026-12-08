<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LinkProtectionSubmission extends Model
{
    use HasFactory;

    protected $table = 'link_protection_submissions';

    protected $fillable = [
        'link_protection_id',
        'session_id',
        'ip_address',
        'data',
    ];

    protected $casts = [
        'data' => 'array',
    ];

    public function protection()
    {
        return $this->belongsTo(
            LinkProtection::class,
            'link_protection_id'
        );
    }
}