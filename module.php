<?php
/**
 * Créer ou modifier un module.
 *
 *   module.php        formulaire de création
 *   module.php?id=3   formulaire de modification
 *
 * La suppression se fait depuis la liste (modules.php).
 */
require 'includes/init.php';

// Module modifié (null pour une création)
$id = (int) (est_post() ? champ('id') : parametre('id'));
$module = null;
if ($id) {
    $module = Module::trouver($id, $moi['id']);
    if (!$module) {
        page_erreur(404, "Ce module n'existe pas.");
    }
}

$erreurs = [];
$valeurs = $module ?: [];

if (est_post()) {
    list($donnees, $erreurs) = Module::valider($_POST);

    if (!$erreurs) {
        if ($module) {
            Module::modifier($module['id'], $moi['id'], $donnees);
            flash('succes', "Module enregistré.");
        } else {
            Module::creer($moi['id'], $donnees);
            flash('succes', "Module créé.");
        }
        rediriger('modules.php');
    }
    $valeurs = $_POST; // on réaffiche ce qui a été saisi, avec les erreurs
}

/** Valeur d'un champ du formulaire. */
$valeur = function ($cle) use ($valeurs) {
    return isset($valeurs[$cle]) && !is_array($valeurs[$cle]) ? $valeurs[$cle] : '';
};

$titre = $module ? 'Modifier le module' : 'Créer un module';
require 'includes/header.php';
?>

<a href="modules.php" class="lien-retour"><?= icone('fleche-gauche', 16) ?> Mes modules</a>
<h1><?= e($titre) ?></h1>

<?= erreurs_formulaire($erreurs) ?>

<form method="post" class="carte carte-formulaire">
    <?= champ_csrf() ?>
    <?php if ($module): ?>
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

    <div><button type="submit" class="btn btn-primaire"><?= $module ? 'Enregistrer' : 'Créer le module' ?></button></div>
</form>

<?php if ($module): ?>
    <form method="post" action="modules.php" class="formulaire-suppression"
          data-confirmation="Supprimer ce module ? Les créneaux qui l'utilisent deviendront des créneaux libres.">
        <?= champ_csrf() ?>
        <input type="hidden" name="id" value="<?= (int) $module['id'] ?>">
        <input type="hidden" name="action" value="supprimer">
        <button type="submit" class="btn btn-danger"><?= icone('corbeille', 16) ?> Supprimer ce module</button>
    </form>
<?php endif; ?>

<?php require 'includes/footer.php'; ?>
