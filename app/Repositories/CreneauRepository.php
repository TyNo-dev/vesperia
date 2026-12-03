<?php
namespace App\Repositories;

use PDO;

/**
 * Requêtes SQL sur la table "creneaux".
 *
 * Toutes les méthodes prennent l'identifiant de l'utilisateur : un utilisateur
 * ne peut jamais lire ni modifier les créneaux d'un autre.
 *
 * Format des données d'un créneau (créer / modifier) :
 *     ['jour', 'heure_debut', 'heure_fin', 'type', 'matiere', 'module_id', 'notes']
 */
class CreneauRepository
{
    private $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /** Tous les créneaux de l'utilisateur, avec le nom du module éventuel. */
    public function tousPourUtilisateur($idUtilisateur)
    {
        $stmt = $this->db->prepare("
            SELECT c.id, c.jour, c.heure_debut, c.heure_fin, c.type, c.matiere, c.notes, c.module_id,
                   m.nom AS module_nom
            FROM creneaux c
            LEFT JOIN modules m ON c.module_id = m.id
            WHERE c.utilisateur_id = ?
            ORDER BY c.heure_debut ASC
        ");
        $stmt->execute([$idUtilisateur]);
        return $stmt->fetchAll();
    }

    public function trouver($id, $idUtilisateur)
    {
        $stmt = $this->db->prepare("SELECT * FROM creneaux WHERE id = ? AND utilisateur_id = ?");
        $stmt->execute([$id, $idUtilisateur]);
        return $stmt->fetch() ?: null;
    }

    public function creer($idUtilisateur, array $d)
    {
        $this->db->prepare(
            "INSERT INTO creneaux (utilisateur_id, jour, heure_debut, heure_fin, type, matiere, module_id, notes)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
        )->execute([
            $idUtilisateur, $d['jour'], $d['heure_debut'], $d['heure_fin'],
            $d['type'], $d['matiere'], $d['module_id'], $d['notes'],
        ]);
        return (int) $this->db->lastInsertId();
    }

    /** Ajoute plusieurs créneaux de type "cours" d'un coup (import). */
    public function creerPlusieurs($idUtilisateur, array $creneaux)
    {
        $this->db->beginTransaction();
        try {
            foreach ($creneaux as $c) {
                $this->creer($idUtilisateur, [
                    'jour' => $c['jour'], 'heure_debut' => $c['heure_debut'], 'heure_fin' => $c['heure_fin'],
                    'type' => 'cours', 'matiere' => $c['matiere'], 'module_id' => null, 'notes' => null,
                ]);
            }
            $this->db->commit();
        } catch (\Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function modifier($id, $idUtilisateur, array $d)
    {
        $this->db->prepare(
            "UPDATE creneaux
             SET jour = ?, heure_debut = ?, heure_fin = ?, type = ?, matiere = ?, module_id = ?, notes = ?
             WHERE id = ? AND utilisateur_id = ?"
        )->execute([
            $d['jour'], $d['heure_debut'], $d['heure_fin'], $d['type'],
            $d['matiere'], $d['module_id'], $d['notes'], $id, $idUtilisateur,
        ]);
    }

    /** Change le jour et les horaires (glisser-déposer dans la grille). */
    public function deplacer($id, $idUtilisateur, $jour, $heureDebut, $heureFin)
    {
        $stmt = $this->db->prepare(
            "UPDATE creneaux SET jour = ?, heure_debut = ?, heure_fin = ? WHERE id = ? AND utilisateur_id = ?"
        );
        $stmt->execute([$jour, $heureDebut, $heureFin, $id, $idUtilisateur]);
    }

    public function supprimer($id, $idUtilisateur)
    {
        $this->db->prepare("DELETE FROM creneaux WHERE id = ? AND utilisateur_id = ?")->execute([$id, $idUtilisateur]);
    }

    /** Nombre de créneaux et durée totale (en minutes) sur la semaine. */
    public function statistiques($idUtilisateur)
    {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) AS nb,
                   COALESCE(SUM(TIME_TO_SEC(TIMEDIFF(heure_fin, heure_debut))) / 60, 0) AS minutes
            FROM creneaux WHERE utilisateur_id = ?
        ");
        $stmt->execute([$idUtilisateur]);
        $ligne = $stmt->fetch();
        return ['nb' => (int) $ligne['nb'], 'minutes' => (int) $ligne['minutes']];
    }
}
