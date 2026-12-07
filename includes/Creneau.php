<?php
/**
 * Modèle "creneaux" : les cours et activités de l'emploi du temps.
 *
 * Toutes les méthodes reçoivent l'identifiant de l'utilisateur et filtrent dessus :
 * un utilisateur ne peut jamais lire ni modifier les créneaux d'un autre.
 *
 * Données d'un créneau : jour, heure_debut, heure_fin, type (cours|module|libre),
 * matiere (cours et libre), module_id et notes (module).
 */
class Creneau
{
    /** Tous les créneaux de l'utilisateur, avec le nom du module éventuel. */
    public static function tousPour($idUtilisateur)
    {
        $requete = db()->prepare("
            SELECT c.id, c.jour, c.heure_debut, c.heure_fin, c.type, c.matiere, c.notes, c.module_id,
                   m.nom AS module_nom
            FROM creneaux c
            LEFT JOIN modules m ON c.module_id = m.id
            WHERE c.utilisateur_id = ?
            ORDER BY c.heure_debut
        ");
        $requete->execute([$idUtilisateur]);
        return $requete->fetchAll();
    }

    public static function trouver($id, $idUtilisateur)
    {
        $requete = db()->prepare("SELECT * FROM creneaux WHERE id = ? AND utilisateur_id = ?");
        $requete->execute([$id, $idUtilisateur]);
        return $requete->fetch() ?: null;
    }

    public static function creer($idUtilisateur, array $d)
    {
        db()->prepare(
            "INSERT INTO creneaux (utilisateur_id, jour, heure_debut, heure_fin, type, matiere, module_id, notes)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
        )->execute([
            $idUtilisateur, $d['jour'], $d['heure_debut'], $d['heure_fin'],
            $d['type'], $d['matiere'], $d['module_id'], $d['notes'],
        ]);
    }

    /** Ajoute des cours importés (jour, heure_debut, heure_fin, matiere), tous ou aucun. */
    public static function importer($idUtilisateur, array $cours)
    {
        db()->beginTransaction();
        try {
            foreach ($cours as $c) {
                $c += ['type' => 'cours', 'module_id' => null, 'notes' => null];
                self::creer($idUtilisateur, $c);
            }
            db()->commit();
        } catch (Exception $e) {
            db()->rollBack();
            throw $e;
        }
    }

    public static function modifier($id, $idUtilisateur, array $d)
    {
        db()->prepare(
            "UPDATE creneaux
             SET jour = ?, heure_debut = ?, heure_fin = ?, type = ?, matiere = ?, module_id = ?, notes = ?
             WHERE id = ? AND utilisateur_id = ?"
        )->execute([
            $d['jour'], $d['heure_debut'], $d['heure_fin'], $d['type'],
            $d['matiere'], $d['module_id'], $d['notes'], $id, $idUtilisateur,
        ]);
    }

    /** Change le jour et les horaires (glisser-déposer dans la grille). */
    public static function deplacer($id, $idUtilisateur, $jour, $heureDebut, $heureFin)
    {
        db()->prepare("UPDATE creneaux SET jour = ?, heure_debut = ?, heure_fin = ? WHERE id = ? AND utilisateur_id = ?")
            ->execute([$jour, $heureDebut, $heureFin, $id, $idUtilisateur]);
    }

    public static function supprimer($id, $idUtilisateur)
    {
        db()->prepare("DELETE FROM creneaux WHERE id = ? AND utilisateur_id = ?")->execute([$id, $idUtilisateur]);
    }

    /** Nombre de créneaux et durée totale (en minutes) sur la semaine. */
    public static function statistiques($idUtilisateur)
    {
        $requete = db()->prepare("
            SELECT COUNT(*) AS nb,
                   COALESCE(SUM(TIME_TO_SEC(TIMEDIFF(heure_fin, heure_debut))) / 60, 0) AS minutes
            FROM creneaux WHERE utilisateur_id = ?
        ");
        $requete->execute([$idUtilisateur]);
        $ligne = $requete->fetch();
        return ['nb' => (int) $ligne['nb'], 'minutes' => (int) $ligne['minutes']];
    }

    // -----------------------------------------------------------------
    // Validation
    // -----------------------------------------------------------------

    /**
     * Vérifie les champs du formulaire de créneau.
     *
     * @param array $champs     champs envoyés ($_POST)
     * @param array $idsModules identifiants des modules de l'utilisateur
     * @return array [données nettoyées, liste des erreurs]
     */
    public static function valider(array $champs, array $idsModules)
    {
        $lire = function ($cle) use ($champs) {
            return isset($champs[$cle]) && is_string($champs[$cle]) ? trim($champs[$cle]) : '';
        };

        $d = [
            'jour'        => $lire('jour'),
            'heure_debut' => $lire('heure_debut'),
            'heure_fin'   => $lire('heure_fin'),
            'type'        => $lire('type'),
            'matiere'     => null,
            'module_id'   => null,
            'notes'       => null,
        ];
        $erreurs = [];

        if (!Temps::estJour($d['jour'])) {
            $erreurs[] = "Choisis un jour de la semaine.";
        }
        if (!Temps::heureValide($d['heure_debut']) || !Temps::heureValide($d['heure_fin'])) {
            $erreurs[] = "Indique une heure de début et de fin valides.";
        } elseif ($d['heure_fin'] <= $d['heure_debut']) {
            $erreurs[] = "L'heure de fin doit être après l'heure de début.";
        }

        if ($d['type'] === 'module') {
            $d['module_id'] = (int) $lire('module_id');
            $d['notes'] = $lire('notes') !== '' ? $lire('notes') : null;
            if (!in_array($d['module_id'], array_map('intval', $idsModules), true)) {
                $erreurs[] = "Choisis un de tes modules.";
            }
        } elseif ($d['type'] === 'cours' || $d['type'] === 'libre') {
            $d['matiere'] = $lire('matiere');
            if ($d['matiere'] === '') {
                $erreurs[] = "Donne un nom à ce créneau (matière, activité…).";
            } elseif (mb_strlen($d['matiere']) > 100) {
                $erreurs[] = "Le nom est trop long (100 caractères maximum).";
            }
        } else {
            $erreurs[] = "Type de créneau inconnu.";
        }

        return [$d, $erreurs];
    }

    /** Vrai si une ligne de l'import (jour, heure_debut, heure_fin, matiere) est complète et cohérente. */
    public static function ligneImportValide(array $c)
    {
        return Temps::estJour($c['jour'])
            && Temps::heureValide($c['heure_debut'])
            && Temps::heureValide($c['heure_fin'])
            && $c['heure_fin'] > $c['heure_debut']
            && $c['matiere'] !== ''
            && mb_strlen($c['matiere']) <= 100;
    }
}
