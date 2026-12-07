<?php
/**
 * Modèle "utilisateurs" : comptes, profil et préférences d'affichage.
 */
class Utilisateur
{
    public static function trouver($id)
    {
        $requete = db()->prepare("SELECT * FROM utilisateurs WHERE id = ?");
        $requete->execute([$id]);
        return $requete->fetch() ?: null;
    }

    public static function trouverParEmail($email)
    {
        $requete = db()->prepare("SELECT * FROM utilisateurs WHERE email = ?");
        $requete->execute([$email]);
        return $requete->fetch() ?: null;
    }

    /** Vrai si l'email est déjà pris par un autre compte que $saufId. */
    public static function emailUtilise($email, $saufId = 0)
    {
        $requete = db()->prepare("SELECT COUNT(*) FROM utilisateurs WHERE email = ? AND id <> ?");
        $requete->execute([$email, (int) $saufId]);
        return $requete->fetchColumn() > 0;
    }

    public static function compter()
    {
        return (int) db()->query("SELECT COUNT(*) FROM utilisateurs")->fetchColumn();
    }

    /** @return int identifiant du nouveau compte */
    public static function creer($nom, $email, $motDePasse)
    {
        db()->prepare("INSERT INTO utilisateurs (nom, email, mot_de_passe) VALUES (?, ?, ?)")
            ->execute([$nom, $email, password_hash($motDePasse, PASSWORD_DEFAULT)]);
        return (int) db()->lastInsertId();
    }

    /** Donne au compte les créneaux et modules créés avant l'existence des comptes. */
    public static function rattacherDonneesSansProprietaire($id)
    {
        db()->prepare("UPDATE modules SET utilisateur_id = ? WHERE utilisateur_id IS NULL")->execute([$id]);
        db()->prepare("UPDATE creneaux SET utilisateur_id = ? WHERE utilisateur_id IS NULL")->execute([$id]);
    }

    public static function modifierInfos($id, $prenom, $nom, $email, $formation)
    {
        db()->prepare("UPDATE utilisateurs SET prenom = ?, nom = ?, email = ?, formation = ? WHERE id = ?")
            ->execute([$prenom, $nom, $email, $formation, $id]);
    }

    public static function modifierPreferences($id, $couleurAccent, $theme, $afficherWeekend, $heureDebut, $heureFin)
    {
        db()->prepare(
            "UPDATE utilisateurs
             SET couleur_accent = ?, theme = ?, afficher_weekend = ?, heure_debut_grille = ?, heure_fin_grille = ?
             WHERE id = ?"
        )->execute([$couleurAccent, $theme, $afficherWeekend ? 1 : 0, $heureDebut, $heureFin, $id]);
    }

    public static function modifierTheme($id, $theme)
    {
        db()->prepare("UPDATE utilisateurs SET theme = ? WHERE id = ?")->execute([$theme, $id]);
    }

    public static function modifierAvatar($id, $chemin)
    {
        db()->prepare("UPDATE utilisateurs SET avatar = ? WHERE id = ?")->execute([$chemin, $id]);
    }

    public static function modifierCouleurAvatar($id, $couleur)
    {
        db()->prepare("UPDATE utilisateurs SET couleur_avatar = ? WHERE id = ?")->execute([$couleur, $id]);
    }

    public static function modifierMotDePasse($id, $motDePasse)
    {
        db()->prepare("UPDATE utilisateurs SET mot_de_passe = ? WHERE id = ?")
            ->execute([password_hash($motDePasse, PASSWORD_DEFAULT), $id]);
    }

    /** Supprime le compte et toutes ses données. */
    public static function supprimer($id)
    {
        db()->beginTransaction();
        try {
            db()->prepare("DELETE FROM creneaux WHERE utilisateur_id = ?")->execute([$id]);
            db()->prepare("DELETE FROM modules WHERE utilisateur_id = ?")->execute([$id]);
            db()->prepare("DELETE FROM utilisateurs WHERE id = ?")->execute([$id]);
            db()->commit();
        } catch (Exception $e) {
            db()->rollBack();
            throw $e;
        }
    }
}
