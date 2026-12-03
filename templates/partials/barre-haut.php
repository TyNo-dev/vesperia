<?php
/**
 * Barre du haut : message d'accueil, date du jour et avatar.
 *
 * @var array $moi
 */
use App\Services\Apparence;
use App\Support\Semaine;
?>
<header class="barre-haut">
    <div>
        <p class="barre-haut-salut">Bonjour, <?= e(Apparence::prenomOuNom($moi)) ?></p>
        <p class="barre-haut-date"><?= e(Semaine::dateDuJour()) ?></p>
    </div>
    <div class="barre-haut-actions">
        <!-- Bascule clair / sombre : gérée par assets/js/app.js, enregistrée dans le profil -->
        <button type="button" class="bouton-theme" data-basculer-theme
                data-url="<?= e(url('profil/theme')) ?>" title="Changer de thème" aria-label="Changer de thème">
            <span class="icone-si-clair"><?= icone('lune') ?></span>
            <span class="icone-si-sombre"><?= icone('soleil') ?></span>
        </button>
        <a href="<?= e(url('profil')) ?>" class="lien-avatar" title="Mon profil"><?= avatar($moi, 44) ?></a>
    </div>
</header>
