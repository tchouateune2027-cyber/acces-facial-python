<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Personne extends Model
{
    protected $fillable = [
        'prenom',
        'nom',
        'matricule',
        'email',
        'classe',
        'photo',
        'encoding',
        'autorise',
        'actif'
    ];
    protected $casts = [
        'encoding' => 'array',
        'autorise' => 'boolean',
        'actif'    => 'boolean',
    ];
    public function acces()
    {
        return $this->hasMany(Acces::class);
    }
    public function scopeActifs($query)
    {
        return $query->where('actif', true);
    }
    public function getNomCompletAttribute(): string
    {
        return $this->prenom . ' ' . $this->nom;
    }
}
