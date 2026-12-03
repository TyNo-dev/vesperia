<?php
/**
 * Import étape 2 : l'utilisateur corrige les créneaux détectés avant de valider.
 *
 * @var array $creneaux créneaux proposés (jour, heure_debut, heure_fin, matiere)
 */

script_page('import.js');
?>
<a href="<?= e(url('import')) ?>" class="lien-retour"><?= icone('fleche-gauche', 16) ?> Recommencer l'import</a>
<h1>Vérifier les créneaux détectés</h1>

<p class="texte-intro">
    Corrige les erreurs éventuelles, supprime une ligne avec le bouton ✕ ou ajoute un cours oublié.
    Rien n'est ajouté à ton emploi du temps tant que tu n'as pas cliqué sur « Valider l'import ».
</p>

<form method="post" action="<?= e(url('import/verifier')) ?>">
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
            <?php foreach ($creneaux as $c): ?>
                <?= partiel('import/_ligne', ['creneau' => $c]) ?>
            <?php endforeach; ?>
        </tbody>
    </table>

    <!-- Modèle de ligne vide, copié par assets/js/import.js -->
    <template id="modele-ligne-import">
        <?= partiel('import/_ligne', ['creneau' => ['jour' => 'lundi', 'heure_debut' => '', 'heure_fin' => '', 'matiere' => '']]) ?>
    </template>

    <div class="groupe-btns">
        <button type="button" class="btn btn-fantome" id="ajouter-ligne-import"><?= icone('plus', 16) ?> Ajouter une ligne</button>
        <button type="submit" class="btn btn-primaire"><?= icone('coche', 16) ?> Valider l'import</button>
    </div>
</form>
