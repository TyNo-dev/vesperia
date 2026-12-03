<?php
/**
 * Formulaire d'ajout ou de modification d'un module.
 *
 * @var array|null $module  module modifié, null pour un ajout
 * @var array      $valeurs valeurs des champs
 * @var array      $erreurs
 */
$valeur = function ($cle) use ($valeurs) {
    return isset($valeurs[$cle]) && $valeurs[$cle] !== null ? $valeurs[$cle] : '';
};
$estModification = $module !== null;
?>

<a href="<?= e(url('modules')) ?>" class="lien-retour"><?= icone('fleche-gauche', 16) ?> Mes modules</a>
<h1><?= $estModification ? 'Modifier le module' : 'Créer un module' ?></h1>

<?= partiel('partials/erreurs-formulaire', ['erreurs' => $erreurs]) ?>

<form method="post" action="<?= e(url($estModification ? 'modules/modifier' : 'modules/ajouter')) ?>" class="carte carte-formulaire">
    <?= champ_csrf() ?>
    <?php if ($estModification): ?>
        <input type="hidden" name="id" value="<?= (int) $module['id'] ?>">
    <?php endif; ?>

    <label>Nom du module
        <input type="text" name="nom" maxlength="100" required value="<?= e($valeur('nom')) ?>">
    </label>

    <div class="formulaire-colonnes">
        <label>Catégorie <span class="aide">(optionnel)</span>
            <input type="text" name="categorie" maxlength="50" placeholder="ex : Sport" value="<?= e($valeur('categorie')) ?>">
        </label>
        <label>Durée en minutes <span class="aide">(optionnel)</span>
            <input type="number" name="duree_minutes" min="1" max="1440" value="<?= e($valeur('duree_minutes')) ?>">
        </label>
    </div>

    <label>Description
        <textarea name="description" rows="2"><?= e($valeur('description')) ?></textarea>
    </label>

    <label>Programme détaillé
        <textarea name="programme" rows="5" placeholder="ex : Échauffement / Corps de séance / Retour au calme"><?= e($valeur('programme')) ?></textarea>
    </label>

    <div><button type="submit" class="btn btn-primaire"><?= $estModification ? 'Enregistrer' : 'Créer le module' ?></button></div>
</form>

<?php if ($estModification): ?>
    <form method="post" action="<?= e(url('modules/supprimer')) ?>" class="formulaire-suppression"
          data-confirmation="Supprimer ce module ? Les créneaux qui l'utilisent deviendront des créneaux libres.">
        <?= champ_csrf() ?>
        <input type="hidden" name="id" value="<?= (int) $module['id'] ?>">
        <button type="submit" class="btn btn-danger"><?= icone('corbeille', 16) ?> Supprimer ce module</button>
    </form>
<?php endif; ?>
