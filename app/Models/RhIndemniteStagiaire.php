<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RhIndemniteStagiaire extends Model
{
    protected $table = 'rh_indemnites_stagiaires';
    protected $guarded = [];
    protected $casts = [
        'montant' => 'decimal:2',
        'date_paiement' => 'date',
        'valide_le' => 'datetime',
    ];

    public function employe()
    {
        return $this->belongsTo(Employe::class);
    }

    public function contrat()
    {
        return $this->belongsTo(RhContrat::class, 'contrat_id');
    }
}
