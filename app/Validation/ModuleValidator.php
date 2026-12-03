<?php
namespace App\Validation;

/**
 * Vérifie et normalise les champs du formulaire de module.
 */
class ModuleValidator
{
    /**
     * @return array ['donnees' => [...], 'erreurs' => [message, ...]]
     */
    public function valider(array $champs)
    {
        $valeur = function ($cle) use ($champs) {
            return isset($champs[$cle]) && is_string($champs[$cle]) ? trim($champs[$cle]) : '';
        };

        $duree = $valeur('duree_minutes');
        $donnees = [
            'nom'           => $valeur('nom'),
            'categorie'     => $valeur('categorie') !== '' ? $valeur('categorie') : null,
            'duree_minutes' => $duree !== '' ? (int) $duree : null,
            'description'   => $valeur('description') !== '' ? $valeur('description') : null,
            'programme'     => $valeur('programme') !== '' ? $valeur('programme') : null,
        ];
        $erreurs = [];

        if ($donnees['nom'] === '') {
            $erreurs[] = "Donne un nom au module.";
        } elseif (mb_strlen($donnees['nom']) > 100) {
            $erreurs[] = "Le nom est trop long (100 caractères maximum).";
        }
        if ($donnees['categorie'] !== null && mb_strlen($donnees['categorie']) > 50) {
            $erreurs[] = "La catégorie est trop longue (50 caractères maximum).";
        }
        if ($duree !== '' && (!ctype_digit($duree) || (int) $duree < 1 || (int) $duree > 1440)) {
            $erreurs[] = "La durée doit être un nombre de minutes entre 1 et 1440.";
        }

        return ['donnees' => $donnees, 'erreurs' => $erreurs];
    }
}
