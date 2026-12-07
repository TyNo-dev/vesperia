/**
 * Comportements communs à toutes les pages, activés par des attributs HTML :
 *
 *   <form data-confirmation="Supprimer ?">   demande confirmation avant l'envoi
 *   <input data-soumission-auto>             envoie le formulaire dès que la valeur change
 *
 * Et l'objet global Vesperia, utilisé par les scripts des pages.
 */
window.Vesperia = {
    /** Jeton CSRF de la page (balise <meta name="csrf-token">). */
    jetonCsrf: function () {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.content : '';
    },

    /**
     * Envoie des données en POST et renvoie la réponse JSON.
     * Le jeton CSRF est ajouté automatiquement.
     */
    envoyer: function (url, donnees) {
        const corps = new URLSearchParams(donnees);
        corps.append('_jeton', Vesperia.jetonCsrf());
        return fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'Accept': 'application/json',
            },
            body: corps.toString(),
        }).then(function (reponse) { return reponse.json(); });
    },

    /** 510 -> "08:30" */
    enHeure: function (minutes) {
        const pad = function (n) { return String(n).padStart(2, '0'); };
        return pad(Math.floor(minutes / 60)) + ':' + pad(minutes % 60);
    },
};

document.addEventListener('submit', function (e) {
    const message = e.target.getAttribute('data-confirmation');
    if (message && !window.confirm(message)) {
        e.preventDefault();
    }
});

// Bouton soleil / lune : bascule immédiatement, puis enregistre le choix dans le profil
document.addEventListener('click', function (e) {
    const bouton = e.target.closest('[data-basculer-theme]');
    if (!bouton || !window.VesperiaTheme) return;

    const nouveau = VesperiaTheme.actuel() === 'sombre' ? 'clair' : 'sombre';
    VesperiaTheme.appliquer(nouveau, true);
    Vesperia.envoyer(bouton.getAttribute('data-url'), { action: 'theme', theme: nouveau }).catch(function () {
        // Pas grave si l'enregistrement échoue : le thème reste appliqué sur cette page
    });
});

document.addEventListener('change', function (e) {
    if (e.target.hasAttribute('data-soumission-auto') && e.target.form) {
        if (e.target.type === 'file' && !e.target.files.length) return;
        e.target.form.submit();
    }
});
