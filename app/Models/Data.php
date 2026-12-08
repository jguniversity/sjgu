<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Data extends Model
{
    use HasFactory;
    protected $fillable = [
        'id',
        'shortlink',
        'url',
        'user_id',
        'views',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function protection()
    {
        return $this->morphOne(
            \App\Models\LinkProtection::class,
            'protectable'
        );
    }
}
