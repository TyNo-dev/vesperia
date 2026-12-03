<?php
/**
 * Messages "flash" (succès / erreur) laissés par l'action précédente.
 *
 *     partiel('partials/messages')                     -> messages généraux
 *     partiel('partials/messages', ['zone' => 'photo']) -> messages d'une section précise
 *
 * @var string|null $zone
 */
use App\Core\Session;

foreach (Session::flashs(isset($zone) ? $zone : null) as $message): ?>
    <p class="<?= $message['type'] === 'succes' ? 'message-succes' : 'message-erreur' ?>" role="status">
        <?= e($message['texte']) ?>
    </p>
<?php endforeach;
