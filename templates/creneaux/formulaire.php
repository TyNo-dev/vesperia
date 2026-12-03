<?php
/**
 * Formulaire d'ajout ou de modification d'un créneau.
 *
 * @var array|null $creneau créneau modifié, null pour un ajout
 * @var array      $valeurs valeurs des champs
 * @var array      $erreurs
 * @var array      $modules modules de l'utilisateur
 */
use App\Support\Semaine;

script_page('creneau-formulaire.js');

$valeur = function ($cle, $defaut = '') use ($valeurs) {
    return isset($valeurs[$cle]) && $valeurs[$cle] !== null ? $valeurs[$cle] : $defaut;
};
$type = $valeur('type', 'cours');
$estModification = $creneau !== null;
?>

<a href="<?= e(url('planning')) ?>" class="lien-retour"><?= icone('fleche-gauche', 16) ?> Emploi du temps</a>
<h1><?= $estModification ? 'Modifier le créneau' : 'Ajouter un créneau' ?></h1>

<?= partiel('partials/erreurs-formulaire', ['erreurs' => $erreurs]) ?>

<form method="post" action="<?= e(url($estModification ? 'creneaux/modifier' : 'creneaux/ajouter')) ?>"
      class="carte carte-formulaire" id="formulaire-creneau">
    <?= champ_csrf() ?>
    <?php if ($estModification): ?>
        <input type="hidden" name="id" value="<?= (int) $creneau['id'] ?>">
    <?php endif; ?>

    <label>Jour
        <select name="jour" required>
            <?php foreach (Semaine::jours() as $jour): ?>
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

<?php if ($estModification): ?>
    <form method="post" action="<?= e(url('creneaux/supprimer')) ?>" class="formulaire-suppression"
          data-confirmation="Supprimer ce créneau ?">
        <?= champ_csrf() ?>
        <input type="hidden" name="id" value="<?= (int) $creneau['id'] ?>">
        <button type="submit" class="btn btn-danger"><?= icone('corbeille', 16) ?> Supprimer ce créneau</button>
    </form>
<?php endif; ?>
