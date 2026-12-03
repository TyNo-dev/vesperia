<?php
/**
 * @var string|null $erreur
 * @var string|null $nom
 * @var string|null $email
 */
?>
<?php if (!empty($erreur)): ?>
    <p class="message-erreur"><?= e($erreur) ?></p>
<?php endif; ?>

<form method="post" action="<?= e(url('inscription')) ?>" class="carte carte-formulaire">
    <?= champ_csrf() ?>
    <label>Nom
        <input type="text" name="nom" maxlength="100" required autofocus value="<?= e(isset($nom) ? $nom : '') ?>">
    </label>
    <label>Email
        <input type="email" name="email" maxlength="150" required autocomplete="email" value="<?= e(isset($email) ? $email : '') ?>">
    </label>
    <label>Mot de passe <span class="aide">(6 caractères minimum)</span>
        <input type="password" name="mot_de_passe" required minlength="6" autocomplete="new-password">
    </label>
    <button type="submit" class="btn btn-primaire">Créer mon compte</button>
</form>

<p class="lien-bas">Déjà un compte ? <a href="<?= e(url('connexion')) ?>">Se connecter</a></p>
