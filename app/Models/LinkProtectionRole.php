<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LinkProtectionRole extends Model
{
    use HasFactory;

    protected $table = 'link_protection_roles';

    protected $fillable = [
        'link_protection_id',
        'role_id',
    ];

    public function protection()
    {
        return $this->belongsTo(
            LinkProtection::class,
            'link_protection_id'
        );
    }

    public function role()
    {
        return $this->belongsTo(
            Role::class,
            'role_id'
        );
    }
}