<?php
/**
 * Liste des modules : séances réutilisables (ex : un entraînement) que l'on peut
 * placer plusieurs fois dans l'emploi du temps.
 *
 * Reçoit aussi les boutons « Dupliquer » et « Supprimer » (POST, champ action).
 * La création et la modification se font sur module.php.
 */
require 'includes/init.php';

if (est_post()) {
    $module = Module::trouver((int) champ('id'), $moi['id']);
    if (!$module) {
        page_erreur(404, "Ce module n'existe pas.");
    }

    if (champ('action') === 'dupliquer') {
        Module::dupliquer($module, $moi['id']);
        flash('succes', "Module dupliqué.");
    } elseif (champ('action') === 'supprimer') {
        Module::supprimer($module['id'], $moi['id']);
        flash('succes', "Module supprimé. Ses créneaux sont devenus des créneaux libres.");
    }
    rediriger('modules.php');
}

$modules = Module::tousPour($moi['id']);

$titre = 'Mes modules';
require 'includes/header.php';
?>

<div class="entete-page">
    <h1>Mes modules</h1>
    <a class="btn btn-primaire" href="module.php"><?= icone('plus', 16) ?> Créer un module</a>
</div>

<?php if (!$modules): ?>
    <div class="carte etat-vide">
        <p>Un module est une séance réutilisable (un entraînement, un cours type…) que tu peux placer plusieurs fois dans ton emploi du temps.</p>
        <a class="btn btn-primaire" href="module.php">Créer mon premier module</a>
    </div>
<?php else: ?>
    <table>
        <thead>
            <tr>
                <th>Nom</th>
                <th>Catégorie</th>
                <th>Durée</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($modules as $m): ?>
                <tr>
                    <td><?= e($m['nom']) ?></td>
                    <td><?= e($m['categorie'] ?: '—') ?></td>
                    <td><?= $m['duree_minutes'] ? (int) $m['duree_minutes'] . ' min' : '—' ?></td>
                    <td>
                        <div class="actions">
                            <a class="btn btn-primaire btn-petit" href="module.php?id=<?= (int) $m['id'] ?>">
                                <?= icone('crayon', 14) ?> Modifier
                            </a>
                            <form method="post">
                                <?= champ_csrf() ?>
                                <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                                <input type="hidden" name="action" value="dupliquer">
                                <button type="submit" class="btn btn-fantome btn-petit"><?= icone('copier', 14) ?> Dupliquer</button>
                            </form>
                            <form method="post"
                                  data-confirmation="Supprimer ce module ? Les créneaux qui l'utilisent deviendront des créneaux libres.">
                                <?= champ_csrf() ?>
                                <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                                <input type="hidden" name="action" value="supprimer">
                                <button type="submit" class="btn btn-danger btn-petit"><?= icone('corbeille', 14) ?> Supprimer</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<?php require 'includes/footer.php'; ?>
