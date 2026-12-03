<?php
/**
 * Liste des créneaux du jour, façon liste de tâches avec avancement.
 *
 * @var array $creneaux résultat de Planning::creneauxDuJour()
 */
use App\Services\Planning;
use App\Support\Heure;

$libelles = Planning::libellesTypes();
?>
<div class="liste-taches">
    <?php foreach ($creneaux as $c): ?>
        <a href="<?= e(url('creneaux/modifier', ['id' => $c['id']])) ?>" class="ligne-tache">
            <div class="ligne-tache-titre">
                <span class="pastille" style="background: <?= e($c['couleur']) ?>;"></span>
                <div>
                    <strong><?= e($c['nom']) ?></strong>
                    <small><?= e($c['horaire']) ?><?= $c['notes'] ? ' · ' . e($c['notes']) : '' ?></small>
                </div>
            </div>
            <div class="ligne-tache-infos">
                <span class="badge badge-contour"><?= icone('horloge', 14) ?> <?= Heure::dureeLisible($c['duree']) ?></span>
                <span class="badge <?= e($c['statut'][1]) ?>"><?= e($c['statut'][0]) ?></span>
                <span class="badge badge-type-<?= e($c['type']) ?>"><?= e($libelles[$c['type']]) ?></span>
                <span class="texte-reste"><?= e($c['reste']) ?></span>
                <span class="progression"><span style="width: <?= (int) $c['pourcentage'] ?>%;"></span></span>
                <span class="pourcentage"><?= (int) $c['pourcentage'] ?>%</span>
                <span class="ligne-tache-menu"><?= icone('points') ?></span>
            </div>
        </a>
    <?php endforeach; ?>

    <a href="<?= e(url('creneaux/ajouter')) ?>" class="ligne-ajout"><?= icone('plus', 18) ?> Ajouter un créneau</a>
</div>
