<?php
/**
 * Page d'accueil : accès rapides, créneaux du jour, grille de la semaine.
 *
 * @var App\Services\Planning $planning
 */
style_page('planning.css');
script_page('planning.js');

$creneauxDuJour = $planning->creneauxDuJour();
?>

<section class="carte">
    <h2 class="titre-section">Accès rapides</h2>
    <div class="grille-raccourcis">
        <a href="<?= e(url('creneaux/ajouter')) ?>" class="raccourci">
            <span class="raccourci-icone ton-violet"><?= icone('calendrier-plus', 22) ?></span>
            Ajouter un créneau
        </a>
        <a href="<?= e(url('modules/ajouter')) ?>" class="raccourci">
            <span class="raccourci-icone ton-orange"><?= icone('livre', 22) ?></span>
            Créer un module
        </a>
        <a href="<?= e(url('modules')) ?>" class="raccourci">
            <span class="raccourci-icone ton-vert"><?= icone('modules', 22) ?></span>
            Gérer mes modules
        </a>
        <a href="<?= e(url('import')) ?>" class="raccourci">
            <span class="raccourci-icone ton-bleu"><?= icone('code', 22) ?></span>
            Importer un emploi du temps
        </a>
    </div>
</section>

<div class="barre-outils">
    <div class="barre-outils-gauche">
        <span class="puce-info"><?= icone('calendrier', 16) ?> <?= pluriel($planning->nbTotal(), 'créneau', 'créneaux') ?> cette semaine</span>
        <span class="puce-info"><?= icone('horloge', 16) ?> <?= count($creneauxDuJour) ?> aujourd'hui</span>
    </div>
    <a class="btn btn-primaire" href="<?= e(url('creneaux/ajouter')) ?>"><?= icone('plus', 16) ?> Nouveau créneau</a>
</div>

<h3 class="etiquette-section">Aujourd'hui · <?= e(ucfirst($planning->jourActuel())) ?></h3>
<?= partiel('planning/_aujourdhui', ['creneaux' => $creneauxDuJour]) ?>

<div class="entete-section">
    <h3 class="etiquette-section">Semaine</h3>
    <span class="aide">
        Glisse un créneau pour le déplacer, tire sa poignée du bas pour changer sa durée
        <?php if ($planning->nbCreneauxMasques()): ?>
            · <a href="<?= e(url('profil')) ?>#personnalisation"><?= pluriel($planning->nbCreneauxMasques(), 'créneau', 'créneaux') ?> le week-end masqué<?= $planning->nbCreneauxMasques() > 1 ? 's' : '' ?></a>
        <?php endif; ?>
    </span>
</div>
<?= partiel('planning/_grille', ['planning' => $planning]) ?>
