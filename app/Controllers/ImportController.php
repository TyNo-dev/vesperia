<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Repositories\CreneauRepository;
use App\Services\ImportParser;
use App\Services\Ocr;
use App\Validation\CreneauValidator;

/**
 * Import d'un emploi du temps, en 2 étapes :
 *  1. analyse d'un texte collé (ou d'une photo via OCR) -> créneaux proposés, gardés en session ;
 *  2. page de vérification où l'utilisateur corrige, puis valide l'ajout.
 */
class ImportController extends Controller
{
    const CLE_SESSION = 'import_creneaux';

    // --- Étape 1a : texte au format "jour;debut;fin;matiere" ---

    public function formulaireCode()
    {
        return $this->vue('import/code', ['titre' => 'Importer via code']);
    }

    public function analyserCode()
    {
        $texte = $this->requete->input('code', '');
        $creneaux = (new ImportParser())->depuisCode($texte);

        if (!$creneaux) {
            return $this->vue('import/code', [
                'titre'  => 'Importer via code',
                'texte'  => $texte,
                'erreur' => "Aucun créneau valide détecté. Vérifie le format (jour;heure_debut;heure_fin;matiere, un cours par ligne).",
            ]);
        }

        Session::set(self::CLE_SESSION, $creneaux);
        return $this->rediriger('import/verifier');
    }

    // --- Étape 1b : photo analysée par Tesseract OCR ---

    public function formulairePhoto()
    {
        return $this->vue('import/photo', ['titre' => 'Importer une photo']);
    }

    public function analyserPhoto()
    {
        $fichier = $this->requete->fichier('photo');
        if (!$fichier || $fichier['error'] !== UPLOAD_ERR_OK || !@getimagesize($fichier['tmp_name'])) {
            return $this->vue('import/photo', ['titre' => 'Importer une photo', 'erreur' => "Choisis une image valide."]);
        }

        try {
            $texte = (new Ocr())->lire($fichier['tmp_name']);
        } catch (\RuntimeException $e) {
            return $this->vue('import/photo', ['titre' => 'Importer une photo', 'erreur' => $e->getMessage()]);
        }

        Session::set(self::CLE_SESSION, (new ImportParser())->depuisTexteOcr($texte));
        return $this->rediriger('import/verifier');
    }

    // --- Étape 2 : vérification puis ajout ---

    public function verification()
    {
        return $this->vue('import/verification', [
            'titre'    => "Vérifier l'import",
            'creneaux' => Session::get(self::CLE_SESSION, []),
        ]);
    }

    public function valider()
    {
        $jours = (array) $this->requete->input('jour', []);
        $debuts = (array) $this->requete->input('heure_debut', []);
        $fins = (array) $this->requete->input('heure_fin', []);
        $matieres = (array) $this->requete->input('matiere', []);

        $validateur = new CreneauValidator();
        $aAjouter = [];
        $ignores = 0;

        foreach ($jours as $i => $jour) {
            $creneau = [
                'jour'        => (string) $jour,
                'heure_debut' => isset($debuts[$i]) ? trim($debuts[$i]) : '',
                'heure_fin'   => isset($fins[$i]) ? trim($fins[$i]) : '',
                'matiere'     => isset($matieres[$i]) ? trim($matieres[$i]) : '',
            ];
            if ($validateur->importValide($creneau)) {
                $aAjouter[] = $creneau;
            } else {
                $ignores++;
            }
        }

        (new CreneauRepository($this->db()))->creerPlusieurs($this->utilisateur()['id'], $aAjouter);
        Session::retirer(self::CLE_SESSION);

        $message = pluriel(count($aAjouter), 'créneau ajouté', 'créneaux ajoutés') . '.';
        if ($ignores) {
            $message .= ' ' . pluriel($ignores, 'ligne incomplète ignorée', 'lignes incomplètes ignorées') . '.';
        }
        Session::flash('succes', $message);
        return $this->rediriger('planning');
    }
}
