# Documentation développeur — Vesperia

Ce document s'adresse à qui veut modifier le code ou ajouter une fonctionnalité.
Pour découvrir le projet et l'installer, voir le [README](../README.md).

**Technologies** : PHP sans framework ni dépendance, MySQL, HTML/CSS/JS natifs.

---

## Base de données

Installation neuve : `database/schema.sql` crée toute la base.

### Mettre à jour une base existante

Les changements de structure sont dans `database/migrations/`, numérotés dans l'ordre.
Appliquer, une seule fois chacun, ceux qui n'ont pas encore été passés sur la base :

| Fichier | Contenu |
|---|---|
| `001_comptes.sql` | Table `utilisateurs`, rattachement des créneaux et modules à un compte |
| `002_profil.sql`  | Prénom, formation, avatar, couleurs, préférences d'affichage |
| `003_theme.sql`   | Thème clair / sombre / automatique |

---

## Organisation du code

Une **page = un fichier PHP** à la racine. Ce qui sert à plusieurs pages est dans `includes/`.

```
vesperia/
├── index.php              Emploi du temps (+ glisser-déposer)
├── creneau.php            Ajouter / modifier / supprimer un créneau
├── modules.php            Liste des modules (+ dupliquer, supprimer)
├── module.php             Créer / modifier un module
├── import.php             Import : texte collé
├── import-photo.php       Import : photo (OCR)
├── import-verifier.php    Import : vérification avant ajout
├── profil.php             Profil, personnalisation, mot de passe, suppression du compte
├── connexion.php
├── inscription.php
├── deconnexion.php
│
├── includes/              Fichiers communs (inaccessibles depuis le navigateur)
│   ├── init.php             À inclure en haut de chaque page
│   ├── config.php           Réglages (base de données, fuseau horaire, avatars…)
│   ├── fonctions.php        Fonctions utiles partout : e(), champ(), rediriger(), flash()…
│   ├── header.php           Haut de page : <head>, menu, barre du haut
│   ├── footer.php           Bas de page : scripts
│   ├── icones.php           Icônes SVG
│   ├── Utilisateur.php      ┐
│   ├── Creneau.php          ├ Accès à la base : une classe par table (SQL + validation)
│   ├── Module.php           ┘
│   ├── Planning.php         Calculs de la grille et de la liste du jour
│   ├── Temps.php            Heures, jours et dates en français
│   ├── Apparence.php        Couleurs, thèmes, avatars à initiales
│   ├── Avatar.php           Enregistrement des photos de profil
│   └── Import.php           Lecture d'un texte ou d'une photo à importer
│
├── css/                   base.css + layout.css partout, puis une feuille par page
├── js/                    app.js + theme.js partout, puis un script par page
├── database/              schema.sql (installation neuve) et migrations/
├── uploads/avatars/       Photos de profil envoyées (non versionnées)
└── docs/
```

Convention de nommage dans `includes/` : **un nom en Majuscule est une classe**
(`Creneau.php` contient `class Creneau`), un nom en minuscules est un fichier à inclure.
Les classes sont chargées automatiquement : écrire `Creneau::trouver(...)` suffit, sans `require`.

### Structure d'une page

Toutes les pages suivent le même plan, de haut en bas :

```php
<?php
require 'includes/init.php';        // 1. Démarrage : session, connexion obligatoire, $moi

if (est_post()) {                   // 2. Traitement du formulaire envoyé
    list($donnees, $erreurs) = Module::valider($_POST);
    if (!$erreurs) {
        Module::creer($moi['id'], $donnees);
        flash('succes', "Module créé.");
        rediriger('modules.php');
    }
}

$modules = Module::tousPour($moi['id']);   // 3. Données à afficher

$titre = 'Mes modules';             // 4. Affichage
require 'includes/header.php';
?>
<h1>Mes modules</h1>
...
<?php require 'includes/footer.php'; ?>
```

- `init.php` renvoie vers `connexion.php` si personne n'est connecté. Une page accessible sans compte
  écrit `$pagePublique = true;` **avant** le `require` (voir `connexion.php`).
- Avant `header.php`, on peut définir `$styles = ['planning.css']` et `$scripts = ['planning.js']`
  pour charger les fichiers propres à la page, et `$pageSimple = true` pour une page sans menu.
- Quand une page a plusieurs formulaires, chacun envoie un champ caché `action`
  (`<input type="hidden" name="action" value="infos">`) et la page fait un `switch` dessus (voir `profil.php`).

### Les fonctions à connaître (`includes/fonctions.php`)

| Traitement | |
|---|---|
| `est_post()` | Vrai si un formulaire a été envoyé |
| `champ('nom')` | Champ de formulaire, sans espaces autour (`champ_brut()` pour un mot de passe) |
| `parametre('id')` | Paramètre d'URL (`creneau.php?id=3`) |
| `$moi` | L'utilisateur connecté (`$moi['id']`, `$moi['nom']`…), préparé par `init.php` |
| `rediriger('page.php')` | Redirige et arrête la page |
| `flash('succes', '…')` | Message affiché sur la page suivante |
| `json([...])` | Répond en JSON (appels JavaScript) |
| `page_erreur(404, '…')` | Affiche la page d'erreur et arrête la page |

| Affichage | |
|---|---|
| `e($texte)` | Échappe une donnée avant de l'afficher (**toujours**) |
| `champ_csrf()` | Champ caché obligatoire dans chaque formulaire POST |
| `erreurs_formulaire($erreurs)` | Liste des erreurs de saisie |
| `icone('crayon')`, `avatar($moi)` | Icône SVG, rond d'avatar |

### Règles à respecter

- **SQL uniquement dans les classes de `includes/`** (`Utilisateur`, `Creneau`, `Module`), toujours avec des
  requêtes préparées (`?`). Chaque méthode qui touche aux données d'un utilisateur reçoit son identifiant
  et filtre dessus (`WHERE … AND utilisateur_id = ?`) : un utilisateur ne peut jamais lire ou modifier
  les données d'un autre.
- **Toute donnée affichée passe par `e()`.**
- **Chaque formulaire POST contient `<?= champ_csrf() ?>`.** `init.php` refuse les autres.
  En JavaScript, utiliser `Vesperia.envoyer(url, données)` (dans `js/app.js`), qui ajoute le jeton.
- **Après un POST réussi, rediriger** avec un message `flash('succes', '…')`.
  En cas d'erreur de saisie, réafficher le formulaire avec les erreurs.
- **Couleurs : toujours des variables CSS** (`var(--carton)`, `var(--encre)`…), jamais de code couleur en dur,
  sinon l'élément ne s'adaptera pas au thème sombre. Une nouvelle couleur = une variable dans `:root`
  et sa valeur sombre dans `:root[data-theme="sombre"]` (`css/base.css`).
- **Pas de JavaScript ni de CSS dans les pages** : un fichier dans `css/` ou `js/`, chargé avec
  `$styles` / `$scripts`. Les comportements simples passent par des attributs :
  `data-confirmation="Supprimer ?"` sur un formulaire, `data-soumission-auto` sur un champ.
- **Compatibilité PHP 5.5** (version de WAMP actuelle) : pas de `??`, pas de types scalaires
  ni de types de retour.
- **Nommage** : le code est en français (`creneau`, `utilisateur`).

---

## Ajouter une fonctionnalité : exemple pas à pas

Exemple : une page « Notes » où l'utilisateur garde des notes de cours.

1. **Base de données** : créer `database/migrations/004_notes.sql` (et reporter la table dans
   `database/schema.sql`), puis l'appliquer.
   ```sql
   CREATE TABLE notes (
       id INT AUTO_INCREMENT PRIMARY KEY,
       utilisateur_id INT NOT NULL,
       titre VARCHAR(150) NOT NULL,
       contenu TEXT NULL,
       FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
   );
   ```

2. **Accès à la base** `includes/Note.php` (copier la forme de `Module.php`) :
   ```php
   <?php
   class Note
   {
       public static function tousPour($idUtilisateur)
       {
           $requete = db()->prepare("SELECT * FROM notes WHERE utilisateur_id = ? ORDER BY titre");
           $requete->execute([$idUtilisateur]);
           return $requete->fetchAll();
       }
   }
   ```

3. **Page** `notes.php` à la racine :
   ```php
   <?php
   require 'includes/init.php';

   $notes = Note::tousPour($moi['id']);

   $titre = 'Mes notes';
   require 'includes/header.php';
   ?>
   <h1>Mes notes</h1>
   <?php foreach ($notes as $note): ?>
       <p><?= e($note['titre']) ?></p>
   <?php endforeach; ?>
   <?php require 'includes/footer.php'; ?>
   ```

4. **Menu** : ajouter une ligne au tableau `$menu` de `includes/header.php`.

5. **Styles / script** si besoin : `css/notes.css`, chargé avec `$styles = ['notes.css'];` avant le header.

6. **Suppression de compte** : ajouter la suppression des notes dans `Utilisateur::supprimer()`.

---

## Où modifier quoi

| Je veux… | Fichier(s) |
|---|---|
| Changer les identifiants de la base | `includes/config.local.php` (copie de `config.local.example.php`) |
| Ajouter une page | un fichier `.php` à la racine + une ligne dans le menu (`includes/header.php`) |
| Changer le menu, la barre du haut | `includes/header.php` |
| Changer une requête SQL ou une règle de validation | `includes/Utilisateur.php`, `Creneau.php`, `Module.php` |
| Changer le calcul de la grille ou du statut des créneaux du jour | `includes/Planning.php` |
| Changer le glisser-déposer ou le trait de l'heure actuelle | `js/planning.js` |
| Ajouter une couleur d'interface ou d'avatar | `includes/Apparence.php` |
| Ajouter une icône | `includes/icones.php` |
| Changer le format d'import | `includes/Import.php` |
| Changer les couleurs, polices, boutons | `css/base.css` (variables CSS en haut) |
| Changer les couleurs du thème sombre | `css/base.css`, bloc `:root[data-theme="sombre"]` |
| Changer le fonctionnement du thème (auto, bascule) | `js/theme.js` |

## Débogage

`app.debug` (dans la configuration) affiche le détail des erreurs dans la page d'erreur.
À mettre à `false` sur un serveur accessible par d'autres personnes. Les erreurs sont aussi
écrites dans le journal d'erreurs PHP (`error_log`).
