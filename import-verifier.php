<?php
/**
 * Import d'un emploi du temps, étape 2 : l'utilisateur corrige les cours détectés
 * (gardés en session par import.php ou import-photo.php), puis valide l'ajout.
 */
require 'includes/init.php';

if (est_post()) {
    // Le formulaire envoie des tableaux : jour[], heure_debut[], heure_fin[], matiere[]
    // Valeur n°$i d'un de ces tableaux, ou '' si absente
    $lire = function ($cle, $i) {
        return isset($_POST[$cle][$i]) && is_string($_POST[$cle][$i]) ? trim($_POST[$cle][$i]) : '';
    };
    $lignes = isset($_POST['jour']) && is_array($_POST['jour']) ? array_keys($_POST['jour']) : [];

    $aAjouter = [];
    $ignores = 0;
    foreach ($lignes as $i) {
        $cours = [
            'jour'        => $lire('jour', $i),
            'heure_debut' => $lire('heure_debut', $i),
            'heure_fin'   => $lire('heure_fin', $i),
            'matiere'     => $lire('matiere', $i),
        ];
        if (Creneau::ligneImportValide($cours)) {
            $aAjouter[] = $cours;
        } else {
            $ignores++;
        }
    }

    Creneau::importer($moi['id'], $aAjouter);
    unset($_SESSION['import']);

    $message = pluriel(count($aAjouter), 'créneau ajouté', 'créneaux ajoutés') . '.';
    if ($ignores) {
        $message .= ' ' . pluriel($ignores, 'ligne incomplète ignorée', 'lignes incomplètes ignorées') . '.';
    }
    flash('succes', $message);
    rediriger('index.php');
}

$coursProposes = isset($_SESSION['import']) ? $_SESSION['import'] : [];

/** Une ligne modifiable du tableau. */
function ligne_import(array $cours)
{
    ?>
    <tr>
        <td>
            <select name="jour[]">
                <?php foreach (Temps::jours() as $jour): ?>
                    <option value="<?= $jour ?>" <?= $cours['jour'] === $jour ? 'selected' : '' ?>><?= ucfirst($jour) ?></option>
                <?php endforeach; ?>
            </select>
        </td>
        <td><input type="time" name="heure_debut[]" value="<?= e($cours['heure_debut']) ?>"></td>
        <td><input type="time" name="heure_fin[]" value="<?= e($cours['heure_fin']) ?>"></td>
        <td><input type="text" name="matiere[]" maxlength="100" value="<?= e($cours['matiere']) ?>"></td>
        <td class="cellule-action">
            <button type="button" class="btn btn-danger btn-petit" data-supprimer-ligne title="Supprimer la ligne">✕</button>
        </td>
    </tr>
    <?php
}

$titre = "Vérifier l'import";
$scripts = ['import.js'];
require 'includes/header.php';
?>

<a href="import.php" class="lien-retour"><?= icone('fleche-gauche', 16) ?> Recommencer l'import</a>
<h1>Vérifier les créneaux détectés</h1>

<p class="texte-intro">
    Corrige les erreurs éventuelles, supprime une ligne avec le bouton ✕ ou ajoute un cours oublié.
    Rien n'est ajouté à ton emploi du temps tant que tu n'as pas cliqué sur « Valider l'import ».
</p>

<form method="post">
    <?= champ_csrf() ?>
    <table>
        <thead>
            <tr>
                <th>Jour</th>
                <th>Début</th>
                <th>Fin</th>
                <th>Matière</th>
                <th></th>
            </tr>
        </thead>
        <tbody id="lignes-import">
            <?php foreach ($coursProposes as $cours) {
                ligne_import($cours);
            } ?>
        </tbody>
    </table>

    <!-- Modèle de ligne vide, copié par js/import.js -->
    <template id="modele-ligne-import">
        <?php ligne_import(['jour' => 'lundi', 'heure_debut' => '', 'heure_fin' => '', 'matiere' => '']); ?>
    </template>

    <div class="groupe-btns">
        <button type="button" class="btn btn-fantome" id="ajouter-ligne-import"><?= icone('plus', 16) ?> Ajouter une ligne</button>
        <button type="submit" class="btn btn-primaire"><?= icone('coche', 16) ?> Valider l'import</button>
    </div>
</form>

<?php require 'includes/footer.php'; ?>
