<?php
namespace App\Validation;

use App\Support\Heure;
use App\Support\Semaine;

/**
 * Vérifie et normalise les champs du formulaire de créneau.
 *
 *     $resultat = (new CreneauValidator())->valider($champs, $idsModules);
 *     if ($resultat['erreurs']) { ... } else { $depot->creer($id, $resultat['donnees']); }
 */
class CreneauValidator
{
    /**
     * @param array $champs     champs envoyés par le formulaire
     * @param array $idsModules identifiants des modules de l'utilisateur
     * @return array ['donnees' => [...], 'erreurs' => [message, ...]]
     */
    public function valider(array $champs, array $idsModules)
    {
        $valeur = function ($cle) use ($champs) {
            return isset($champs[$cle]) && is_string($champs[$cle]) ? trim($champs[$cle]) : '';
        };

        $donnees = [
            'jour'        => $valeur('jour'),
            'heure_debut' => $valeur('heure_debut'),
            'heure_fin'   => $valeur('heure_fin'),
            'type'        => $valeur('type'),
            'matiere'     => null,
            'module_id'   => null,
            'notes'       => null,
        ];
        $erreurs = [];

        if (!Semaine::estJour($donnees['jour'])) {
            $erreurs[] = "Choisis un jour de la semaine.";
        }
        if (!Heure::estValide($donnees['heure_debut']) || !Heure::estValide($donnees['heure_fin'])) {
            $erreurs[] = "Indique une heure de début et de fin valides.";
        } elseif ($donnees['heure_fin'] <= $donnees['heure_debut']) {
            $erreurs[] = "L'heure de fin doit être après l'heure de début.";
        }

        if ($donnees['type'] === 'module') {
            $idModule = (int) $valeur('module_id');
            if (!in_array($idModule, array_map('intval', $idsModules), true)) {
                $erreurs[] = "Choisis un de tes modules.";
            }
            $donnees['module_id'] = $idModule;
            $donnees['notes'] = $valeur('notes') !== '' ? $valeur('notes') : null;
        } elseif (in_array($donnees['type'], ['cours', 'libre'], true)) {
            $donnees['matiere'] = $valeur('matiere');
            if ($donnees['matiere'] === '') {
                $erreurs[] = "Donne un nom à ce créneau (matière, activité…).";
            } elseif (mb_strlen($donnees['matiere']) > 100) {
                $erreurs[] = "Le nom est trop long (100 caractères maximum).";
            }
        } else {
            $erreurs[] = "Type de créneau inconnu.";
        }

        return ['donnees' => $donnees, 'erreurs' => $erreurs];
    }

    /**
     * Vérifie un créneau importé (lignes de la page de vérification de l'import).
     * @return bool
     */
    public function importValide(array $creneau)
    {
        return Semaine::estJour($creneau['jour'])
            && Heure::estValide($creneau['heure_debut'])
            && Heure::estValide($creneau['heure_fin'])
            && $creneau['heure_fin'] > $creneau['heure_debut']
            && $creneau['matiere'] !== ''
            && mb_strlen($creneau['matiere']) <= 100;
    }
}
