<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Acces extends Model
{
    protected $table = 'acces';
    protected $fillable = [
        'personne_id',
        'statut',
        'photo_passage',
        'confiance',
        'source'
    ];
    protected $casts = ['confiance' => 'float'];

    public function personne()
    {
        return $this->belongsTo(Personne::class);
    }
    public function scopeAujourdhui($query)
    {
        return $query->whereDate('created_at', today());
    }
    public function scopeAutorises($query)
    {
        return $query->where('statut', 'autorise');
    }
    public function scopeRefuses($query)
    {
        return $query->where('statut', 'refuse');
    }
    public function scopeInconnus($query)
    {
        return $query->where('statut', 'inconnu');
    }
}
