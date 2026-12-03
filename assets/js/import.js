/**
 * Vérification de l'import (templates/import/verification.php) :
 * ajout de lignes (copie du <template>) et suppression de lignes.
 */
(function () {
    const lignes = document.getElementById('lignes-import');
    const modele = document.getElementById('modele-ligne-import');
    const boutonAjouter = document.getElementById('ajouter-ligne-import');
    if (!lignes || !modele || !boutonAjouter) return;

    boutonAjouter.addEventListener('click', function () {
        lignes.appendChild(modele.content.cloneNode(true));
    });

    lignes.addEventListener('click', function (e) {
        if (e.target.closest('[data-supprimer-ligne]')) {
            e.target.closest('tr').remove();
        }
    });
})();
