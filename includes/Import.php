<?php
/**
 * Import d'un emploi du temps : transforme du texte (ou une photo) en liste de cours
 * à vérifier avant l'enregistrement.
 * Chaque cours : ['jour', 'heure_debut', 'heure_fin', 'matiere'].
 */
class Import
{
    /**
     * Texte collé par l'utilisateur, une ligne par cours :
     *     jour;heure_debut;heure_fin;matiere
     *     lundi;08:00;10:00;Mathématiques
     * Les lignes mal formées sont ignorées.
     */
    public static function depuisTexte($texte)
    {
        $resultats = [];

        foreach (preg_split('/\r\n|\r|\n/', trim($texte)) as $ligne) {
            $parties = array_map('trim', explode(';', trim($ligne)));
            if (count($parties) < 4) {
                continue;
            }

            list($jour, $debut, $fin, $matiere) = $parties;
            $jour = mb_strtolower($jour);

            if (!Temps::estJour($jour)
                || !preg_match('/^\d{1,2}:\d{2}$/', $debut)
                || !preg_match('/^\d{1,2}:\d{2}$/', $fin)) {
                continue;
            }

            $resultats[] = [
                'jour'        => $jour,
                'heure_debut' => self::normaliserHeure($debut),
                'heure_fin'   => self::normaliserHeure($fin),
                'matiere'     => $matiere !== '' ? $matiere : 'Cours',
            ];
        }

        return $resultats;
    }

    /**
     * Lit le texte d'une photo avec Tesseract OCR (en ligne de commande).
     * Le chemin de l'exécutable se règle dans includes/config.php (import.tesseract).
     *
     * @throws RuntimeException si Tesseract est absent ou échoue
     */
    public static function lirePhoto($cheminImage)
    {
        $tesseract = config('import.tesseract');
        if (!is_file($tesseract)) {
            throw new RuntimeException("Tesseract est introuvable. Vérifie le chemin dans includes/config.php.");
        }

        $sortieSansExtension = tempnam(sys_get_temp_dir(), 'ocr_');
        $commande = escapeshellarg($tesseract) . ' ' . escapeshellarg($cheminImage) . ' '
            . escapeshellarg($sortieSansExtension) . ' -l fra 2>&1';
        exec($commande, $sortie, $code);

        $fichierTexte = $sortieSansExtension . '.txt';
        @unlink($sortieSansExtension);
        if (!is_file($fichierTexte)) {
            throw new RuntimeException("L'analyse OCR a échoué : " . implode(' ', $sortie));
        }

        $texte = file_get_contents($fichierTexte);
        unlink($fichierTexte);
        return $texte;
    }

    /**
     * Texte brut renvoyé par l'OCR. Heuristique ligne par ligne :
     * - une ligne qui contient un jour devient le "jour courant" ;
     * - une ligne qui contient au moins 2 horaires (08h00, 08:00, 08.00) donne un cours,
     *   le reste du texte devenant la matière.
     * Le résultat est une proposition, toujours vérifiée par l'utilisateur.
     */
    public static function depuisTexteOcr($texte)
    {
        $resultats = [];
        $jourCourant = null;

        foreach (preg_split('/\r\n|\r|\n/', $texte) as $ligne) {
            $ligne = trim($ligne);
            if ($ligne === '') {
                continue;
            }

            $minuscules = mb_strtolower($ligne);
            foreach (Temps::jours() as $jour) {
                if (strpos($minuscules, $jour) !== false) {
                    $jourCourant = $jour;
                    break;
                }
            }

            preg_match_all('/(\d{1,2})[h:.](\d{2})/', $ligne, $horaires, PREG_SET_ORDER);
            if (count($horaires) < 2 || !$jourCourant) {
                continue;
            }

            $matiere = preg_replace('/(\d{1,2})[h:.](\d{2})/', '', $ligne);
            $matiere = str_ireplace($jourCourant, '', $matiere);
            $matiere = preg_replace('/[-–>→_]+/u', ' ', $matiere);
            $matiere = trim(preg_replace('/\s+/', ' ', $matiere));

            $resultats[] = [
                'jour'        => $jourCourant,
                'heure_debut' => sprintf('%02d:%02d', $horaires[0][1], $horaires[0][2]),
                'heure_fin'   => sprintf('%02d:%02d', $horaires[1][1], $horaires[1][2]),
                'matiere'     => $matiere !== '' ? $matiere : 'Cours',
            ];
        }

        return $resultats;
    }

    /** "8:00" -> "08:00" */
    private static function normaliserHeure($heure)
    {
        list($h, $m) = explode(':', $heure);
        return sprintf('%02d:%02d', $h, $m);
    }
}
