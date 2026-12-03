<?php
/**
 * Une ligne modifiable du tableau de vérification de l'import.
 *
 * @var array $creneau
 */
use App\Support\Semaine;
?>
<tr>
    <td>
        <select name="jour[]">
            <?php foreach (Semaine::jours() as $jour): ?>
                <option value="<?= $jour ?>" <?= $creneau['jour'] === $jour ? 'selected' : '' ?>><?= ucfirst($jour) ?></option>
            <?php endforeach; ?>
        </select>
    </td>
    <td><input type="time" name="heure_debut[]" value="<?= e($creneau['heure_debut']) ?>"></td>
    <td><input type="time" name="heure_fin[]" value="<?= e($creneau['heure_fin']) ?>"></td>
    <td><input type="text" name="matiere[]" maxlength="100" value="<?= e($creneau['matiere']) ?>"></td>
    <td class="cellule-action">
        <button type="button" class="btn btn-danger btn-petit" data-supprimer-ligne title="Supprimer la ligne">✕</button>
    </td>
</tr>
