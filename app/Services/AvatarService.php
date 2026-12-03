<?php
namespace App\Services;

use App\Core\Config;

/**
 * Enregistrement des photos de profil.
 *
 * L'image envoyée est vérifiée, recadrée en carré au centre, redimensionnée
 * puis entièrement recréée en PNG : seul le dessin est conservé, aucun
 * contenu caché du fichier d'origine ne peut passer.
 */
class AvatarService
{
    /**
     * @param array $fichier       entrée de $_FILES
     * @param int   $idUtilisateur
     * @return string chemin relatif de la nouvelle image (à stocker en base)
     * @throws \InvalidArgumentException avec un message affichable si l'image est refusée
     */
    public function enregistrer($fichier, $idUtilisateur)
    {
        $this->verifierEnvoi($fichier);

        $infos = @getimagesize($fichier['tmp_name']);
        if (!$infos || !in_array($infos[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF], true)) {
            throw new \InvalidArgumentException("Format non reconnu : utilise une image JPG, PNG ou GIF.");
        }
        $max = Config::get('avatars.dimension_max');
        if ($infos[0] > $max || $infos[1] > $max) {
            throw new \InvalidArgumentException("L'image est trop grande ($max px maximum).");
        }

        $source = @imagecreatefromstring(file_get_contents($fichier['tmp_name']));
        if (!$source) {
            throw new \InvalidArgumentException("Impossible de lire cette image.");
        }

        $taille = Config::get('avatars.taille');
        $cote = min($infos[0], $infos[1]);
        $finale = imagecreatetruecolor($taille, $taille);
        imagealphablending($finale, false);
        imagesavealpha($finale, true);
        imagefill($finale, 0, 0, imagecolorallocatealpha($finale, 0, 0, 0, 127));
        imagecopyresampled(
            $finale, $source,
            0, 0, (int) (($infos[0] - $cote) / 2), (int) (($infos[1] - $cote) / 2),
            $taille, $taille, $cote, $cote
        );

        $dossier = $this->dossier();
        if (!is_dir(RACINE . '/' . $dossier)) {
            mkdir(RACINE . '/' . $dossier, 0755, true);
        }
        $chemin = $dossier . '/avatar_' . (int) $idUtilisateur . '_' . bin2hex(openssl_random_pseudo_bytes(6)) . '.png';
        imagepng($finale, RACINE . '/' . $chemin, 6);
        imagedestroy($source);
        imagedestroy($finale);

        return $chemin;
    }

    /** Supprime une ancienne photo (uniquement dans le dossier des avatars). */
    public function supprimer($chemin)
    {
        if ($chemin && strpos($chemin, $this->dossier() . '/') === 0 && strpos($chemin, '..') === false) {
            $fichier = RACINE . '/' . $chemin;
            if (is_file($fichier)) {
                unlink($fichier);
            }
        }
    }

    private function dossier()
    {
        return trim(Config::get('avatars.dossier'), '/');
    }

    private function verifierEnvoi($fichier)
    {
        if (!$fichier || $fichier['error'] === UPLOAD_ERR_NO_FILE) {
            throw new \InvalidArgumentException("Choisis une image.");
        }
        $poidsMax = Config::get('avatars.poids_max');
        if (in_array($fichier['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $fichier['size'] > $poidsMax) {
            throw new \InvalidArgumentException("L'image est trop lourde (" . round($poidsMax / 1048576) . " Mo maximum).");
        }
        if ($fichier['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($fichier['tmp_name'])) {
            throw new \InvalidArgumentException("L'envoi a échoué, réessaie.");
        }
    }
}
