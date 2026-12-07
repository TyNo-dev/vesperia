<?php
/**
 * Modèle "modules" : séances réutilisables (ex : un entraînement) que l'on peut
 * placer plusieurs fois dans l'emploi du temps.
 *
 * Données d'un module : nom, categorie, duree_minutes, description, programme.
 */
class Module
{
    public static function tousPour($idUtilisateur)
    {
        $requete = db()->prepare("SELECT * FROM modules WHERE utilisateur_id = ? ORDER BY nom");
        $requete->execute([$idUtilisateur]);
        return $requete->fetchAll();
    }

    public static function trouver($id, $idUtilisateur)
    {
        $requete = db()->prepare("SELECT * FROM modules WHERE id = ? AND utilisateur_id = ?");
        $requete->execute([$id, $idUtilisateur]);
        return $requete->fetch() ?: null;
    }

    public static function compter($idUtilisateur)
    {
        $requete = db()->prepare("SELECT COUNT(*) FROM modules WHERE utilisateur_id = ?");
        $requete->execute([$idUtilisateur]);
        return (int) $requete->fetchColumn();
    }

    public static function creer($idUtilisateur, array $d)
    {
        db()->prepare(
            "INSERT INTO modules (utilisateur_id, nom, categorie, duree_minutes, description, programme)
             VALUES (?, ?, ?, ?, ?, ?)"
        )->execute([$idUtilisateur, $d['nom'], $d['categorie'], $d['duree_minutes'], $d['description'], $d['programme']]);
    }

    public static function modifier($id, $idUtilisateur, array $d)
    {
        db()->prepare(
            "UPDATE modules SET nom = ?, categorie = ?, duree_minutes = ?, description = ?, programme = ?
             WHERE id = ? AND utilisateur_id = ?"
        )->execute([$d['nom'], $d['categorie'], $d['duree_minutes'], $d['description'], $d['programme'], $id, $idUtilisateur]);
    }

    /** Crée une copie nommée "… (copie)". */
    public static function dupliquer(array $module, $idUtilisateur)
    {
        $module['nom'] .= ' (copie)';
        self::creer($idUtilisateur, $module);
    }

    /**
     * Supprime le module. Les créneaux qui l'utilisaient deviennent des créneaux
     * libres portant le nom du module : l'emploi du temps ne perd rien.
     */
    public static function supprimer($id, $idUtilisateur)
    {
        db()->beginTransaction();
        try {
            db()->prepare(
                "UPDATE creneaux c JOIN modules m ON c.module_id = m.id
                 SET c.type = 'libre', c.matiere = m.nom, c.module_id = NULL
                 WHERE m.id = ? AND m.utilisateur_id = ?"
            )->execute([$id, $idUtilisateur]);
            db()->prepare("DELETE FROM modules WHERE id = ? AND utilisateur_id = ?")->execute([$id, $idUtilisateur]);
            db()->commit();
        } catch (Exception $e) {
            db()->rollBack();
            throw $e;
        }
    }

    // -----------------------------------------------------------------
    // Validation
    // -----------------------------------------------------------------

    /**
     * Vérifie les champs du formulaire de module.
     *
     * @return array [données nettoyées, liste des erreurs]
     */
    public static function valider(array $champs)
    {
        $lire = function ($cle) use ($champs) {
            return isset($champs[$cle]) && is_string($champs[$cle]) ? trim($champs[$cle]) : '';
        };
        $sinonNull = function ($valeur) {
            return $valeur !== '' ? $valeur : null;
        };

        $duree = $lire('duree_minutes');
        $d = [
            'nom'           => $lire('nom'),
            'categorie'     => $sinonNull($lire('categorie')),
            'duree_minutes' => $duree !== '' ? (int) $duree : null,
            'description'   => $sinonNull($lire('description')),
            'programme'     => $sinonNull($lire('programme')),
        ];
        $erreurs = [];

        if ($d['nom'] === '') {
            $erreurs[] = "Donne un nom au module.";
        } elseif (mb_strlen($d['nom']) > 100) {
            $erreurs[] = "Le nom est trop long (100 caractères maximum).";
        }
        if ($d['categorie'] !== null && mb_strlen($d['categorie']) > 50) {
            $erreurs[] = "La catégorie est trop longue (50 caractères maximum).";
        }
        if ($duree !== '' && (!ctype_digit($duree) || $d['duree_minutes'] < 1 || $d['duree_minutes'] > 1440)) {
            $erreurs[] = "La durée doit être un nombre de minutes entre 1 et 1440.";
        }

        return [$d, $erreurs];
    }
}
