<?php
/**
 * Liste des erreurs de validation d'un formulaire.
 *
 * @var array $erreurs
 */
if (!empty($erreurs)): ?>
    <div class="message-erreur" role="alert">
        <?php if (count($erreurs) === 1): ?>
            <?= e($erreurs[0]) ?>
        <?php else: ?>
            <ul>
                <?php foreach ($erreurs as $erreur): ?>
                    <li><?= e($erreur) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
<?php endif;
