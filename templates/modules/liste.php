<?php
/**
 * Liste des modules de l'utilisateur.
 *
 * @var array $modules
 */
?>
<div class="entete-page">
    <h1>Mes modules</h1>
    <a class="btn btn-primaire" href="<?= e(url('modules/ajouter')) ?>"><?= icone('plus', 16) ?> Créer un module</a>
</div>

<?php if (!$modules): ?>
    <div class="carte etat-vide">
        <p>Un module est une séance réutilisable (un entraînement, un cours type…) que tu peux placer plusieurs fois dans ton emploi du temps.</p>
        <a class="btn btn-primaire" href="<?= e(url('modules/ajouter')) ?>">Créer mon premier module</a>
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
                            <a class="btn btn-primaire btn-petit" href="<?= e(url('modules/modifier', ['id' => $m['id']])) ?>">
                                <?= icone('crayon', 14) ?> Modifier
                            </a>
                            <form method="post" action="<?= e(url('modules/dupliquer')) ?>">
                                <?= champ_csrf() ?>
                                <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                                <button type="submit" class="btn btn-fantome btn-petit"><?= icone('copier', 14) ?> Dupliquer</button>
                            </form>
                            <form method="post" action="<?= e(url('modules/supprimer')) ?>"
                                  data-confirmation="Supprimer ce module ? Les créneaux qui l'utilisent deviendront des créneaux libres.">
                                <?= champ_csrf() ?>
                                <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                                <button type="submit" class="btn btn-danger btn-petit"><?= icone('corbeille', 14) ?> Supprimer</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
