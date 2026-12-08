<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LinkProtectionAccess extends Model
{
    use HasFactory;

    protected $table = 'link_protection_accesses';

    protected $fillable = [
        'link_protection_id',
        'user_id',
        'session_id',
        'ip_address',
        'user_agent',
        'status',
    ];

    public function protection()
    {
        return $this->belongsTo(
            LinkProtection::class,
            'link_protection_id'
        );
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}