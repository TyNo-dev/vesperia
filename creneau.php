<?php
/**
 * Ajouter, modifier ou supprimer un créneau.
 *
 *   creneau.php             formulaire d'ajout
 *   creneau.php?jour=mardi  formulaire d'ajout, jour déjà choisi
 *   creneau.php?id=3        formulaire de modification
 *
 * Le formulaire est renvoyé sur cette même page.
 */
require 'includes/init.php';

// Créneau modifié (null pour un ajout)
$id = (int) (est_post() ? champ('id') : parametre('id'));
$creneau = null;
if ($id) {
    $creneau = Creneau::trouver($id, $moi['id']);
    if (!$creneau) {
        page_erreur(404, "Ce créneau n'existe pas.");
    }
}

$modules = Module::tousPour($moi['id']);
$erreurs = [];

if (est_post() && champ('action') === 'supprimer' && $creneau) {
    // --- Suppression ---
    Creneau::supprimer($creneau['id'], $moi['id']);
    flash('succes', "Créneau supprimé.");
    rediriger('index.php');

} elseif (est_post()) {
    // --- Enregistrement (ajout ou modification) ---
    list($donnees, $erreurs) = Creneau::valider($_POST, array_column($modules, 'id'));

    if (!$erreurs) {
        if ($creneau) {
            Creneau::modifier($creneau['id'], $moi['id'], $donnees);
            flash('succes', "Créneau modifié.");
        } else {
            Creneau::creer($moi['id'], $donnees);
            flash('succes', "Créneau ajouté.");
        }
        rediriger('index.php');
    }
    $valeurs = $_POST; // on réaffiche ce qui a été saisi, avec les erreurs

} elseif ($creneau) {
    $valeurs = $creneau;
    $valeurs['heure_debut'] = Temps::courte($creneau['heure_debut']);
    $valeurs['heure_fin'] = Temps::courte($creneau['heure_fin']);

} else {
    $valeurs = ['jour' => parametre('jour'), 'type' => 'cours'];
}

/** Valeur d'un champ du formulaire. */
$valeur = function ($cle, $defaut = '') use ($valeurs) {
    return isset($valeurs[$cle]) && !is_array($valeurs[$cle]) ? (string) $valeurs[$cle] : $defaut;
};
$type = $valeur('type', 'cours');

$titre = $creneau ? 'Modifier le créneau' : 'Ajouter un créneau';
$scripts = ['creneau.js'];
require 'includes/header.php';
?>

<a href="index.php" class="lien-retour"><?= icone('fleche-gauche', 16) ?> Emploi du temps</a>
<h1><?= e($titre) ?></h1>

<?= erreurs_formulaire($erreurs) ?>

<form method="post" class="carte carte-formulaire" id="formulaire-creneau">
    <?= champ_csrf() ?>
    <?php if ($creneau): ?>
        <input type="hidden" name="id" value="<?= (int) $creneau['id'] ?>">
    <?php endif; ?>

    <label>Jour
        <select name="jour" required>
            <?php foreach (Temps::jours() as $jour): ?>
                <option value="<?= $jour ?>" <?= $valeur('jour') === $jour ? 'selected' : '' ?>><?= ucfirst($jour) ?></option>
            <?php endforeach; ?>
        </select>
    </label>

    <div class="formulaire-colonnes">
        <label>Heure de début
            <input type="time" name="heure_debut" id="heure_debut" value="<?= e($valeur('heure_debut')) ?>" required>
        </label>
        <label>Heure de fin
            <input type="time" name="heure_fin" id="heure_fin" value="<?= e($valeur('heure_fin')) ?>" required>
        </label>
    </div>

    <label>Type de créneau
        <select name="type" id="type" required>
            <option value="cours" <?= $type === 'cours' ? 'selected' : '' ?>>Cours</option>
            <option value="module" <?= $type === 'module' ? 'selected' : '' ?> <?= $modules ? '' : 'disabled' ?>>
                Module<?= $modules ? '' : ' (crée d\'abord un module)' ?>
            </option>
            <option value="libre" <?= $type === 'libre' ? 'selected' : '' ?>>Libre / personnalisé</option>
        </select>
    </label>

    <div data-pour-type="cours libre">
        <label>Matière / nom
            <input type="text" name="matiere" maxlength="100" value="<?= e($valeur('matiere')) ?>">
        </label>
    </div>

    <div data-pour-type="module" class="formulaire-pile">
        <label>Module
            <select name="module_id" id="module_id">
                <?php foreach ($modules as $m): ?>
                    <option value="<?= (int) $m['id'] ?>" data-duree="<?= (int) $m['duree_minutes'] ?>"
                        <?= (int) $valeur('module_id') === (int) $m['id'] ? 'selected' : '' ?>>
                        <?= e($m['nom']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Note pour cette séance <span class="aide">(optionnel, ne modifie pas le module)</span>
            <input type="text" name="notes" value="<?= e($valeur('notes')) ?>" placeholder="ex : durée passée à 1 h">
        </label>
        <p class="aide">L'heure de fin se calcule toute seule d'après la durée du module.</p>
    </div>

    <div><button type="submit" class="btn btn-primaire">Enregistrer</button></div>
</form>

<?php if ($creneau): ?>
    <form method="post" class="formulaire-suppression" data-confirmation="Supprimer ce créneau ?">
        <?= champ_csrf() ?>
        <input type="hidden" name="id" value="<?= (int) $creneau['id'] ?>">
        <input type="hidden" name="action" value="supprimer">
        <button type="submit" class="btn btn-danger"><?= icone('corbeille', 16) ?> Supprimer ce créneau</button>
    </form>
<?php endif; ?>

<?php require 'includes/footer.php'; ?>
