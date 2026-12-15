<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MicrositeLink extends Model
{
    use HasFactory;
    protected $fillable = [
        'id',
        'microsite_id',
        'title',
        'link',
        'token',
        'views',
        'position',
    ];

    protected $casts = [
        'position' => 'integer',
    ];

    public function microsite()
    {
        return $this->belongsTo(Microsite::class, 'microsite_id');
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $model->token = bin2hex(random_bytes(16));
        });
    }

    public function protection()
    {
        return $this->morphOne(
            \App\Models\LinkProtection::class,
            'protectable'
        );
    }
}
