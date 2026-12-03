<?php
namespace App\Repositories;

use PDO;

/**
 * Requêtes SQL sur la table "modules" (séances réutilisables, ex : un entraînement).
 *
 * Format des données d'un module (créer / modifier) :
 *     ['nom', 'categorie', 'duree_minutes', 'description', 'programme']
 */
class ModuleRepository
{
    private $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function tousPourUtilisateur($idUtilisateur)
    {
        $stmt = $this->db->prepare("SELECT * FROM modules WHERE utilisateur_id = ? ORDER BY nom");
        $stmt->execute([$idUtilisateur]);
        return $stmt->fetchAll();
    }

    public function trouver($id, $idUtilisateur)
    {
        $stmt = $this->db->prepare("SELECT * FROM modules WHERE id = ? AND utilisateur_id = ?");
        $stmt->execute([$id, $idUtilisateur]);
        return $stmt->fetch() ?: null;
    }

    public function compter($idUtilisateur)
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM modules WHERE utilisateur_id = ?");
        $stmt->execute([$idUtilisateur]);
        return (int) $stmt->fetchColumn();
    }

    public function creer($idUtilisateur, array $d)
    {
        $this->db->prepare(
            "INSERT INTO modules (utilisateur_id, nom, categorie, duree_minutes, description, programme)
             VALUES (?, ?, ?, ?, ?, ?)"
        )->execute([
            $idUtilisateur, $d['nom'], $d['categorie'], $d['duree_minutes'], $d['description'], $d['programme'],
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function modifier($id, $idUtilisateur, array $d)
    {
        $this->db->prepare(
            "UPDATE modules SET nom = ?, categorie = ?, duree_minutes = ?, description = ?, programme = ?
             WHERE id = ? AND utilisateur_id = ?"
        )->execute([
            $d['nom'], $d['categorie'], $d['duree_minutes'], $d['description'], $d['programme'], $id, $idUtilisateur,
        ]);
    }

    /** Crée une copie du module, nommée "… (copie)". */
    public function dupliquer($id, $idUtilisateur)
    {
        $module = $this->trouver($id, $idUtilisateur);
        if (!$module) {
            return null;
        }
        $module['nom'] .= ' (copie)';
        return $this->creer($idUtilisateur, $module);
    }

    /**
     * Supprime le module. Les créneaux qui l'utilisaient deviennent des
     * créneaux libres portant le nom du module, pour ne rien perdre de l'emploi du temps.
     */
    public function supprimer($id, $idUtilisateur)
    {
        $this->db->beginTransaction();
        try {
            $this->db->prepare(
                "UPDATE creneaux c JOIN modules m ON c.module_id = m.id
                 SET c.type = 'libre', c.matiere = m.nom, c.module_id = NULL
                 WHERE m.id = ? AND m.utilisateur_id = ?"
            )->execute([$id, $idUtilisateur]);
            $this->db->prepare("DELETE FROM modules WHERE id = ? AND utilisateur_id = ?")->execute([$id, $idUtilisateur]);
            $this->db->commit();
        } catch (\Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}
