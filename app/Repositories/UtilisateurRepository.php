<?php
namespace App\Repositories;

use PDO;

/**
 * Requêtes SQL sur la table "utilisateurs".
 */
class UtilisateurRepository
{
    private $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function trouver($id)
    {
        $stmt = $this->db->prepare("SELECT * FROM utilisateurs WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function trouverParEmail($email)
    {
        $stmt = $this->db->prepare("SELECT * FROM utilisateurs WHERE email = ?");
        $stmt->execute([$email]);
        return $stmt->fetch() ?: null;
    }

    /** Vrai si l'email est déjà pris (en ignorant éventuellement un compte). */
    public function emailUtilise($email, $saufId = null)
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM utilisateurs WHERE email = ? AND id <> ?");
        $stmt->execute([$email, (int) $saufId]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function compter()
    {
        return (int) $this->db->query("SELECT COUNT(*) FROM utilisateurs")->fetchColumn();
    }

    /** @return int identifiant du nouveau compte */
    public function creer($nom, $email, $motDePasseHache)
    {
        $stmt = $this->db->prepare("INSERT INTO utilisateurs (nom, email, mot_de_passe) VALUES (?, ?, ?)");
        $stmt->execute([$nom, $email, $motDePasseHache]);
        return (int) $this->db->lastInsertId();
    }

    /**
     * Rattache au compte les créneaux et modules créés avant l'existence des comptes.
     */
    public function rattacherDonneesSansProprietaire($id)
    {
        $this->db->prepare("UPDATE modules SET utilisateur_id = ? WHERE utilisateur_id IS NULL")->execute([$id]);
        $this->db->prepare("UPDATE creneaux SET utilisateur_id = ? WHERE utilisateur_id IS NULL")->execute([$id]);
    }

    public function modifierInfos($id, $prenom, $nom, $email, $formation)
    {
        $this->db->prepare("UPDATE utilisateurs SET prenom = ?, nom = ?, email = ?, formation = ? WHERE id = ?")
            ->execute([$prenom, $nom, $email, $formation, $id]);
    }

    public function modifierPreferences($id, $couleurAccent, $theme, $afficherWeekend, $heureDebutGrille, $heureFinGrille)
    {
        $this->db->prepare(
            "UPDATE utilisateurs
             SET couleur_accent = ?, theme = ?, afficher_weekend = ?, heure_debut_grille = ?, heure_fin_grille = ?
             WHERE id = ?"
        )->execute([$couleurAccent, $theme, $afficherWeekend ? 1 : 0, $heureDebutGrille, $heureFinGrille, $id]);
    }

    /** @param string $theme "clair", "sombre" ou "auto" */
    public function modifierTheme($id, $theme)
    {
        $this->db->prepare("UPDATE utilisateurs SET theme = ? WHERE id = ?")->execute([$theme, $id]);
    }

    public function modifierAvatar($id, $chemin)
    {
        $this->db->prepare("UPDATE utilisateurs SET avatar = ? WHERE id = ?")->execute([$chemin, $id]);
    }

    public function modifierCouleurAvatar($id, $couleur)
    {
        $this->db->prepare("UPDATE utilisateurs SET couleur_avatar = ? WHERE id = ?")->execute([$couleur, $id]);
    }

    public function modifierMotDePasse($id, $motDePasseHache)
    {
        $this->db->prepare("UPDATE utilisateurs SET mot_de_passe = ? WHERE id = ?")->execute([$motDePasseHache, $id]);
    }

    /** Supprime le compte et toutes ses données. */
    public function supprimer($id)
    {
        $this->db->beginTransaction();
        try {
            $this->db->prepare("DELETE FROM creneaux WHERE utilisateur_id = ?")->execute([$id]);
            $this->db->prepare("DELETE FROM modules WHERE utilisateur_id = ?")->execute([$id]);
            $this->db->prepare("DELETE FROM utilisateurs WHERE id = ?")->execute([$id]);
            $this->db->commit();
        } catch (\Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}
