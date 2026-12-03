<?php
namespace App\Services;

use App\Core\Config;

/**
 * Lecture du texte d'une image avec Tesseract OCR (en ligne de commande).
 * Le chemin de l'exécutable se règle dans config/config.php (import.tesseract).
 */
class Ocr
{
    /**
     * @param string $cheminImage fichier image temporaire
     * @return string texte reconnu
     * @throws \RuntimeException si Tesseract est absent ou échoue
     */
    public function lire($cheminImage)
    {
        $tesseract = Config::get('import.tesseract');
        if (!is_file($tesseract)) {
            throw new \RuntimeException("Tesseract est introuvable. Vérifie le chemin dans config/config.php.");
        }

        $sortieSansExtension = tempnam(sys_get_temp_dir(), 'ocr_');
        $commande = escapeshellarg($tesseract) . ' ' . escapeshellarg($cheminImage) . ' '
            . escapeshellarg($sortieSansExtension) . ' -l fra 2>&1';
        exec($commande, $sortie, $code);

        $fichierTexte = $sortieSansExtension . '.txt';
        @unlink($sortieSansExtension);
        if (!is_file($fichierTexte)) {
            throw new \RuntimeException("L'analyse OCR a échoué : " . implode(' ', $sortie));
        }

        $texte = file_get_contents($fichierTexte);
        unlink($fichierTexte);
        return $texte;
    }
}
