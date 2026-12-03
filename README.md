# Vesperia

Application web d'emploi du temps : grille de la semaine avec glisser-déposer,
modules réutilisables (séances type), import depuis un texte ou une photo, profil personnalisable.

PHP sans framework ni dépendance, MySQL, HTML/CSS/JS natifs.

---

## Installation

**Prérequis** : PHP 5.5 ou plus récent (extensions `pdo_mysql`, `gd`, `openssl`, `mbstring`),
MySQL 5.6 ou plus récent, Apache avec `AllowOverride All` (pour les fichiers `.htaccess`).
Testé avec WAMP (Apache 2.4, PHP 5.5, MySQL 5.6).

1. Placer le dossier dans la racine web (ex. `C:\wamp\www\edt-app`).
2. Créer la base : exécuter `database/schema.sql` (phpMyAdmin > onglet SQL).
3. Si les identifiants MySQL diffèrent de `root` sans mot de passe : copier
   `config/config.local.example.php` en `config/config.local.php` et l'adapter.
4. Ouvrir `http://localhost/edt-app/` et créer un compte.

Import par photo (facultatif) : installer [Tesseract OCR](https://github.com/tesseract-ocr/tesseract)
avec la langue française, puis vérifier le chemin `import.tesseract` dans la configuration.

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

```
index.php              Point d'entrée unique : toutes les pages passent par ici
app/
  bootstrap.php        Démarrage : chargement des classes, configuration, session, erreurs
  routes.php           Liste de toutes les pages (route -> contrôleur)
  helpers.php          Fonctions des gabarits : e(), url(), asset(), icone(), champ_csrf()…
  Core/                Socle technique (on y touche rarement)
    Application.php      Traite une requête, transforme les erreurs en pages d'erreur
    Router.php           Associe une route à un contrôleur ; connexion obligatoire et CSRF
    Controller.php       Classe de base des contrôleurs : vue(), rediriger(), json()
    Request.php          Paramètres GET/POST/fichiers de la requête
    Response.php         Réponse HTML, JSON ou redirection
    View.php             Rendu des gabarits de templates/
    Session.php          Session, messages flash, jeton CSRF
    Auth.php             Utilisateur connecté
    Database.php         Connexion PDO unique
    Config.php           Lecture de config/config.php
    HttpException.php    Erreur 404, 405…
  Controllers/         Un contrôleur par fonctionnalité : lit la requête, appelle le reste, choisit la réponse
  Repositories/        Toutes les requêtes SQL, une classe par table
  Services/            Logique métier, sans HTML ni SQL (calcul du planning, avatars, import, couleurs)
  Validation/          Règles de validation des formulaires
  Support/             Petits utilitaires (heures, jours de la semaine, icônes)
config/
  config.php           Réglages par défaut (BDD, fuseau horaire, avatars, grille…)
  config.local.php     Réglages de ta machine (facultatif, non partagé)
templates/             HTML uniquement
  layouts/             Mises en page (app = avec menu, auth = page simple)
  partials/            Morceaux communs (barre latérale, messages…)
  <fonctionnalité>/    Une vue par page ; les fichiers en _nom.php sont des morceaux de page
assets/
  css/                 base.css + layout.css partout, puis une feuille par page
  js/                  app.js partout, puis un script par page
database/              schema.sql (installation neuve) et migrations/ (mises à jour)
uploads/avatars/       Photos de profil envoyées (non versionnées)
```

Les dossiers `app/`, `config/`, `templates/` et `database/` sont interdits d'accès depuis le
navigateur (fichiers `.htaccess`). Seuls `index.php`, `assets/` et `uploads/` sont servis.

### Parcours d'une requête

```
navigateur ──> index.php?r=creneaux/modifier&id=3
                 │
                 ├─ app/bootstrap.php           configuration, session
                 ├─ Router                      route connue ? utilisateur connecté ? jeton CSRF (POST) ?
                 ├─ CreneauController::formulaireModification()
                 │     ├─ CreneauRepository     lit le créneau en base (SQL)
                 │     └─ $this->vue('creneaux/formulaire', [...])
                 │            └─ templates/creneaux/formulaire.php dans templates/layouts/app.php
                 └─ Response->envoyer()
```

### Règles à respecter

- **SQL uniquement dans `app/Repositories/`**, toujours avec des requêtes préparées (`?`).
  Chaque méthode qui touche aux données d'un utilisateur reçoit son identifiant et filtre dessus
  (`WHERE … AND utilisateur_id = ?`) : un utilisateur ne peut jamais lire ou modifier les données d'un autre.
- **HTML uniquement dans `templates/`.** Toute donnée affichée passe par `e()`, y compris les URL :
  `href="<?= e(url('modules')) ?>"`.
- **Les contrôleurs restent courts** : lire la requête, valider, appeler un dépôt ou un service,
  renvoyer une réponse. Un calcul de plus de quelques lignes va dans `Services/`.
- **Chaque formulaire POST contient `<?= champ_csrf() ?>`.** Le routeur refuse les autres.
  En JavaScript, utiliser `Vesperia.envoyer(url, données)` (dans `assets/js/app.js`), qui ajoute le jeton.
- **Après un POST réussi, rediriger** (`return $this->rediriger(...)`) avec un message
  `Session::flash('succes', '…')`. En cas d'erreur de saisie, réafficher le formulaire avec les erreurs.
- **URL** : toujours générées par `url('route', [paramètres])`, jamais écrites à la main.
- **Couleurs : toujours des variables CSS** (`var(--carton)`, `var(--encre)`…), jamais de code couleur en dur,
  sinon l'élément ne s'adaptera pas au thème sombre. Une nouvelle couleur = une variable dans `:root`
  et sa valeur sombre dans `:root[data-theme="sombre"]` (`assets/css/base.css`).
- **Pas de JavaScript ni de CSS dans les gabarits** : déclarer les fichiers de la page avec
  `style_page('…css')` / `script_page('…js')` en haut du gabarit. Les comportements simples passent
  par des attributs : `data-confirmation="Supprimer ?"` sur un formulaire, `data-soumission-auto` sur un champ.
- **Compatibilité PHP 5.5** (version de WAMP actuelle) : pas de `??`, pas de types scalaires
  ni de types de retour, pas de tableaux dans les constantes de classe.
- Nommage : le code est en français (`creneau`, `utilisateur`), les classes suivent le schéma
  `NomController`, `NomRepository`. Une classe par fichier, chemin = espace de noms
  (`App\Services\Planning` → `app/Services/Planning.php`).

---

## Ajouter une fonctionnalité : exemple pas à pas

Exemple : une page « Notes » où l'utilisateur garde des notes de cours.

1. **Base de données** : créer `database/migrations/003_notes.sql` (et reporter la table dans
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

2. **Dépôt** `app/Repositories/NoteRepository.php` : `tousPourUtilisateur($idUtilisateur)`,
   `creer($idUtilisateur, array $d)`… (copier la forme de `ModuleRepository`).

3. **Contrôleur** `app/Controllers/NoteController.php` :
   ```php
   namespace App\Controllers;

   use App\Core\Controller;
   use App\Repositories\NoteRepository;

   class NoteController extends Controller
   {
       public function liste()
       {
           $notes = (new NoteRepository($this->db()))->tousPourUtilisateur($this->utilisateur()['id']);
           return $this->vue('notes/liste', ['titre' => 'Mes notes', 'notes' => $notes]);
       }
   }
   ```

4. **Route** dans `app/routes.php` :
   ```php
   $routes->get('notes', 'NoteController@liste');
   ```

5. **Gabarit** `templates/notes/liste.php` (HTML seulement, données échappées avec `e()`).

6. **Menu** : ajouter une ligne au tableau `$menu` de `templates/partials/barre-laterale.php`.

7. **Styles / script** si besoin : `assets/css/notes.css`, déclaré dans le gabarit avec `style_page('notes.css')`.

8. **Suppression de compte** : ajouter la suppression des notes dans `UtilisateurRepository::supprimer()`.

---

## Où modifier quoi

| Je veux… | Fichier(s) |
|---|---|
| Changer les identifiants de la base | `config/config.local.php` |
| Ajouter une page | `app/routes.php` + un contrôleur + un gabarit |
| Changer le calcul de la grille ou du statut des créneaux du jour | `app/Services/Planning.php` |
| Changer le glisser-déposer ou le trait de l'heure actuelle | `assets/js/planning.js` |
| Ajouter une couleur d'interface ou d'avatar | `app/Services/Apparence.php` |
| Ajouter une icône | `app/Support/Icones.php` |
| Changer une règle de validation | `app/Validation/` |
| Changer le format d'import | `app/Services/ImportParser.php` |
| Changer les couleurs, polices, boutons | `assets/css/base.css` (variables CSS en haut) |
| Changer les couleurs du thème sombre | `assets/css/base.css`, bloc `:root[data-theme="sombre"]` |
| Changer le fonctionnement du thème (auto, bascule) | `assets/js/theme.js` |

## Débogage

`app.debug` (dans la configuration) affiche le détail des erreurs dans la page d'erreur.
À mettre à `false` sur un serveur accessible par d'autres personnes. Les erreurs sont aussi
écrites dans le journal d'erreurs PHP (`error_log`).
