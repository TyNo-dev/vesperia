# Vesperia

**Tous tes rendez-vous de la semaine, de l'aube au crépuscule.**

Vesperia est une application web d'emploi du temps. Elle affiche ta semaine sous forme de grille
claire, te montre où tu en es dans ta journée et te laisse tout réorganiser à la souris.

> *Vesperia* vient du latin *vesper*, le soir : l'heure du crépuscule et des rendez-vous.

<!--
  Captures d'écran : ajoute-les dans docs/captures/ puis décommente ces lignes.
  ![Emploi du temps](docs/captures/planning.png)
  ![Thème sombre](docs/captures/sombre.png)
-->

---

## Fonctionnalités

### Ta semaine en un coup d'œil
- **Grille de la semaine** : chaque cours a sa couleur, toujours la même pour une même matière.
- **Glisser-déposer** : déplace un créneau vers un autre jour ou une autre heure, ou allonge-le
  en tirant sa poignée. L'enregistrement est automatique, par pas de 15 minutes.
- **Trait de l'heure actuelle** : un repère rouge indique l'heure qu'il est et entoure le cours en cours.
- **Aujourd'hui** : la liste des cours du jour, avec leur statut (à venir, en cours, terminé),
  le temps restant et une barre de progression.

### Organisation
- **Créneaux** de trois types : cours, module ou créneau libre.
- **Modules** : des séances types réutilisables (un entraînement, un cours type…) avec leur durée
  et leur programme. Placés dans l'emploi du temps, ils calculent tout seuls l'heure de fin.
- **Import** d'un emploi du temps existant, à partir d'un texte simple ou d'une photo (lecture
  automatique). Chaque cours détecté est vérifié avant d'être ajouté.

### À ton image
- **Profil** : photo (recadrée automatiquement) ou initiales sur un dégradé au choix, prénom, formation.
- **Thème clair, sombre ou automatique** (selon le réglage de l'appareil), avec un bouton pour
  basculer en un clic.
- **Six couleurs d'interface** au choix.
- **Affichage réglable** : masquer le week-end, choisir l'heure de début et de fin de la grille.

### Sécurité
- Comptes protégés par mot de passe, jamais stocké en clair.
- Chaque utilisateur ne voit et ne modifie que ses propres données.
- Formulaires protégés contre les envois frauduleux (jeton CSRF).
- Suppression du compte et de toutes ses données à tout moment.

---

## Installation

**Il te faut** : un serveur web avec PHP 5.5 ou plus récent et MySQL 5.6 ou plus récent.
Le plus simple sous Windows : [WAMP](https://www.wampserver.com/).

1. Copie le projet dans le dossier web du serveur (par exemple `C:\wamp\www\vesperia`).
2. Crée la base de données : dans phpMyAdmin, onglet **SQL**, exécute le contenu de `database/schema.sql`.
3. Ouvre `http://localhost/vesperia/` dans ton navigateur et crée ton compte.

Ta base MySQL a un mot de passe ? Copie `includes/config.local.example.php` en
`includes/config.local.php` et renseigne tes identifiants.

L'import par photo est facultatif : il demande d'installer [Tesseract OCR](https://github.com/tesseract-ocr/tesseract)
avec la langue française.

---

## Sous le capot

| | |
|---|---|
| **Serveur** | PHP sans framework ni dépendance, une page PHP par écran, plus des fichiers communs dans `includes/` |
| **Base de données** | MySQL, avec des migrations numérotées |
| **Interface** | HTML, CSS et JavaScript natifs, sans bibliothèque |
| **Thèmes** | Variables CSS : une seule feuille de style pour le clair et le sombre |

```
index.php     Une page par fichier : index.php, creneau.php, modules.php, profil.php…
includes/     Fichiers communs : en-tête, pied de page, fonctions, accès à la base
css/          Styles
js/           Scripts
database/     Structure de la base et migrations
docs/         Documentation
```

Envie de contribuer ou d'ajouter une fonctionnalité ? La **[documentation développeur](docs/DEVELOPPEMENT.md)**
explique l'organisation du code, les règles à suivre et donne un exemple pas à pas.

---

## Pistes pour la suite

- Semaines A/B et navigation de semaine en semaine, avec les vraies dates
- Devoirs et contrôles rattachés aux matières
- Abonnement depuis Google Agenda ou Apple Calendar (export .ics)
- Détection des créneaux qui se chevauchent
- Statistiques : heures par matière
