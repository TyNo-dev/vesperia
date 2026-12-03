<?php
/**
 * Barre latérale : logo, menu, carte "Ta semaine", utilisateur et déconnexion.
 *
 * Pour ajouter une entrée au menu : ajoute une ligne à $menu ci-dessous
 * [route, libellé, icône, préfixe de route qui la rend active].
 *
 * @var array  $moi
 * @var array  $resume
 * @var string $routeActive
 */
use App\Services\Apparence;
use App\Support\Heure;

$menu = [
    ['planning', 'Emploi du temps', 'calendrier', ['planning', 'creneaux']],
    ['modules',  'Modules',         'modules',    ['modules']],
    ['import',   'Importer',        'importer',   ['import']],
    ['profil',   'Profil',          'utilisateur', ['profil']],
];

$estActif = function (array $prefixes) use ($routeActive) {
    $racine = explode('/', $routeActive);
    return in_array($racine[0], $prefixes, true);
};

$progressionSemaine = round((date('N') / 7) * 100);
?>
<aside class="barre-laterale">
    <a href="<?= e(url()) ?>" class="marque"><?= logo() ?></a>

    <p class="menu-titre">Menu</p>
    <nav class="menu">
        <?php foreach ($menu as $lien): ?>
            <a href="<?= e(url($lien[0])) ?>" class="<?= $estActif($lien[3]) ? 'actif' : '' ?>">
                <?= icone($lien[2]) ?>
                <span><?= e($lien[1]) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="carte-semaine">
        <p class="carte-semaine-titre">Ta semaine</p>
        <p class="carte-semaine-texte">
            <?= pluriel($resume['nb'], 'créneau', 'créneaux') ?> · <?= Heure::dureeLisible($resume['minutes']) ?> planifiées
        </p>
        <div class="barre-progression"><span style="width: <?= $progressionSemaine ?>%;"></span></div>
        <a href="<?= e(url('creneaux/ajouter')) ?>" class="btn btn-primaire btn-plein"><?= icone('etincelle', 16) ?> Nouveau créneau</a>
    </div>

    <div class="menu-bas">
        <a href="<?= e(url('profil')) ?>" class="carte-utilisateur">
            <?= avatar($moi, 36) ?>
            <span>
                <strong><?= e(Apparence::nomComplet($moi)) ?></strong>
                <small><?= e($moi['formation'] ?: $moi['email']) ?></small>
            </span>
        </a>
        <form method="post" action="<?= e(url('deconnexion')) ?>">
            <?= champ_csrf() ?>
            <button type="submit" class="lien-deconnexion">
                <?= icone('sortie') ?>
                <span>Déconnexion</span>
            </button>
        </form>
    </div>
</aside>
