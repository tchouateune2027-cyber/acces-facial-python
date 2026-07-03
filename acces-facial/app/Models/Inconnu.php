<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Inconnu extends Model
{
    protected $fillable = ['photo', 'encoding', 'confiance', 'traite'];
    protected $casts = [
        'encoding'  => 'array',
        'confiance' => 'float',
        'traite'    => 'boolean',
    ];
    public function scopeNonTraites($query)
    {
        return $query->where('traite', false);
    }
}
