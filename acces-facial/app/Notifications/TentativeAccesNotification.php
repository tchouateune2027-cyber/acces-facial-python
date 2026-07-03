<?php

namespace App\Notifications;

use App\Models\Acces;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class TentativeAccesNotification extends Notification
{
    use Queueable;

    public function __construct(public Acces $acces) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $personne = $this->acces->personne;
        $nomPersonne = $personne ? $personne->prenom . ' ' . $personne->nom : 'Inconnu';

        return [
            'acces_id' => $this->acces->id,
            'statut' => $this->acces->statut,
            'personne' => $nomPersonne,
            'confiance' => $this->acces->confiance,
            'message' => $personne
                ? "Tentative d'accès {$this->acces->statut} pour {$nomPersonne}."
                : "Tentative d'accès {$this->acces->statut} d'un visage inconnu.",
        ];
    }
}
