<?php
/**
 * @var string|null $erreur
 * @var string|null $email
 */
?>
<?php if (!empty($erreur)): ?>
    <p class="message-erreur"><?= e($erreur) ?></p>
<?php endif; ?>

<form method="post" action="<?= e(url('connexion')) ?>" class="carte carte-formulaire">
    <?= champ_csrf() ?>
    <label>Email
        <input type="email" name="email" required autofocus autocomplete="email" value="<?= e(isset($email) ? $email : '') ?>">
    </label>
    <label>Mot de passe
        <input type="password" name="mot_de_passe" required autocomplete="current-password">
    </label>
    <button type="submit" class="btn btn-primaire">Se connecter</button>
</form>

<p class="lien-bas">Pas encore de compte ? <a href="<?= e(url('inscription')) ?>">Créer un compte</a></p>
