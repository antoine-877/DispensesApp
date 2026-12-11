# Guide de développement

## 1. Git & Gestion des branches

### 1.1. Synchroniser avec la dernière version de `main`

Pour récupérer les derniers changements et continuer votre travail sur la dernière version :

1. Allez sur GitHub et sélectionnez la branche `origin/main`.
2. Ouvrez l'onglet **Source Control** dans VS Code.
3. Cliquez sur **Sync Changes** pour synchroniser les modifications.

### 1.2. Supprimer les anciennes branches

Pour supprimer les branches qui ont déjà été mergées ou qui ne sont plus utilisées :

1. Ouvrez **Source Control** dans VS Code.
2. Cliquez sur les trois petits points (`...`) à côté de **Changes**.
3. Ouvrez le menu **Branch**.
4. Cliquez sur **Delete Branch**.
5. Sélectionnez les branches à supprimer.

> **Attention :** vérifiez que les branches sont bien mergées ou qu'elles ne contiennent plus de travail nécessaire avant de les supprimer.

---

## 2. Vérification du code avant un push

Avant de pousser vos modifications, exécutez les commandes suivantes pour vérifier et corriger le code.

### 2.1. Vérification avec VP

```bash
npx vp check --fix
```

> **Remarque :** le workflow GitHub Actions `test.yml` effectue déjà cette vérification automatiquement à chaque push.

### 2.2. Formatage avec Laravel Pint

```bash
.\vendor\bin\pint.bat
```

---

## 3. Commandes Laravel (Terminal Laragon)

### 3.1. Génération des fichiers

| Élément    | Commande                                      |
| ---------- | --------------------------------------------- |
| Controller | `php artisan make:controller NomController`   |
| Model      | `php artisan make:model NomModel`             |
| Factory    | `php artisan make:factory NomFactory`         |
| Migration  | `php artisan make:migration create_nom_table` |
| Request    | `php artisan make:request NomRequest`         |

### 3.2. Générer plusieurs éléments simultanément

Créer un Model avec sa Factory, sa Migration et son Controller :

```bash
php artisan make:model NomModel -mfc
```

Créer un Model avec sa Factory, sa Migration, son Controller et ses Requests :

```bash
php artisan make:model NomModel -mfcr
```

---

## 4. Configuration de l'environnement

### 4.1. Créer le fichier `.env`

Copier le fichier `.env.example` vers `.env` :

```bash
copy .env.example .env
```

### 4.2. Générer la clé de l'application

```bash
php artisan key:generate
```

### 4.3. Configuration de la messagerie

Pour la production, définir dans `.env` (jamais dans Git) les variables suivantes :

```dotenv
MAIL_MAILER=smtp
MAIL_SCHEME=smtp
MAIL_HOST=<serveur-smtp>
MAIL_PORT=587
MAIL_USERNAME=<utilisateur-secret>
MAIL_PASSWORD=<mot-de-passe-secret>
MAIL_FROM_ADDRESS="no-reply@domaine.example"
MAIL_FROM_NAME="Dispenses IFOSUP"
```

Le fichier `.env` est exclu du dépôt par `.gitignore`. Après modification, exécuter `php artisan config:clear` puis `php artisan optimize`.

---

## 5. Base de données & Migrations

### 5.1. Lancer les migrations

```bash
php artisan migrate
```

### 5.2. Réinitialiser la base de données

Supprimer toutes les tables et relancer les migrations :

```bash
php artisan migrate:fresh
```

Réinitialiser la base de données et exécuter les Seeders :

```bash
php artisan migrate:fresh --seed
```

> **Attention :** `migrate:fresh` supprime toutes les tables de la base de données. Toutes les données existantes seront perdues.

---

## 6. Commandes Laravel Utiles

### 6.1. Gestion du cache

Vider le cache de configuration :

```bash
php artisan config:clear
```

Vider tous les caches :

```bash
php artisan optimize:clear
```

### 6.2. Gestion des routes

Afficher la liste des routes de l'application :

```bash
php artisan route:list
```

---

## 7. Commandes pour les tests (Pest)

Les tests permettent de vérifier le bon fonctionnement de l'application et de détecter les régressions.

### 7.1. Exécuter tous les tests

```bash
php artisan test
```

### 7.2. Exécuter un fichier de test précis

```bash
php artisan test tests/Feature/NomDuTest.php
```

### 7.3. Exécuter un dossier de tests

```bash
php artisan test tests/Feature
```

### 7.4. Exécuter un test précis par son nom

```bash
php artisan test --filter="nom du test"
```

### 7.5. Arrêter l'exécution dès le premier échec

```bash
php artisan test --stop-on-failure
```

### 7.6. Afficher les détails des tests

```bash
php artisan test --verbose
```

### 7.7. Générer un rapport de couverture

```bash
php artisan test --coverage
```

> **Remarque :** la génération du rapport de couverture nécessite une extension compatible, comme Xdebug ou PCOV, correctement configurée.

---

## 8. Fonctionnalités de l'application

### 8.1. Navigation par rôle

- Les administrateurs et coordinatrices accèdent à la liste des utilisateurs et à la liste des demandes de dispense depuis la navigation principale.
- La coordinatrice dispose également des entrées **Cours** et **Sections** pour gérer le catalogue.
- Sur téléphone et tablette, les entrées sont accessibles depuis le menu latéral. Le lien vers le dépôt GitHub n'est pas affiché dans la sidebar.

### 8.2. Gestion des cours et des sections

- La coordinatrice peut consulter et créer des cours et des sections.
- Lors de la création d'un cours, elle peut rechercher les professeurs et les sections, puis en associer plusieurs au cours.
- Une section comprend un nom et un niveau ou une filière, par exemple **Bac** ou **BES**.

### 8.3. Présentation et thèmes

- L'interface applicative est responsive et utilise la charte IFOSUP définie ci-dessous.
- Les thèmes clair et sombre sont disponibles dans les préférences d'apparence; le mode système suit le réglage de l'appareil.
- Les titres utilisent Poppins et le texte courant Roboto. Les espaces de sécurité autour des en-têtes et les dimensions du logo sont gérés par les layouts partagés.

---

# Charte graphique — IFOSUP Wavre

## 1. Palette de couleurs

### 1.1. Couleurs principales

Le navy porte les titres et les aplats ; le turquoise ne sert qu'en touche.

| Aperçu                                                                                                        | Couleur             | Utilisation                                                           | Code HEX  |
| ------------------------------------------------------------------------------------------------------------- | ------------------- | --------------------------------------------------------------------- | --------- |
| <span style="display:inline-block;width:42px;height:24px;background-color:#1e2d55;border-radius:4px;"></span> | **Navy**            | Titres, texte courant, aplats de fond. Couleur par défaut.            | `#1e2d55` |
| <span style="display:inline-block;width:42px;height:24px;background-color:#62bfc1;border-radius:4px;"></span> | **Turquoise**       | Aplats, filets, puces et surlignages. Jamais en texte sur fond blanc. | `#62bfc1` |
| <span style="display:inline-block;width:42px;height:24px;background-color:#0d7377;border-radius:4px;"></span> | **Turquoise foncé** | Liens et texte d'accent sur fond clair.                               | `#0d7377` |

### 1.2. Couleurs d'accent

Une seule couleur d'accent par document, en petites surfaces : encadrés, icônes et séparateurs.

| Aperçu                                                                                                        | Couleur         | Utilisation                                                           | Code HEX  |
| ------------------------------------------------------------------------------------------------------------- | --------------- | --------------------------------------------------------------------- | --------- |
| <span style="display:inline-block;width:42px;height:24px;background-color:#f2ae35;border-radius:4px;"></span> | **Jaune**       | Filière supérieure, mises en avant chaleureuses. En aplat uniquement. | `#f2ae35` |
| <span style="display:inline-block;width:42px;height:24px;background-color:#e52e45;border-radius:4px;"></span> | **Rouge**       | Alertes et échéances, en aplat.                                       | `#e52e45` |
| <span style="display:inline-block;width:42px;height:24px;background-color:#d3243a;border-radius:4px;"></span> | **Rouge foncé** | Messages importants en texte sur fond clair.                          | `#d3243a` |
| <span style="display:inline-block;width:42px;height:24px;background-color:#5b61a8;border-radius:4px;"></span> | **Violet**      | Distinguer des séries dans un graphique.                              | `#5b61a8` |
| <span style="display:inline-block;width:42px;height:24px;background-color:#ffbdc5;border-radius:4px;"></span> | **Rose**        | Fond doux pour un encadré ou une citation. Jamais en texte.           | `#ffbdc5` |

### 1.3. Couleurs neutres

Le gris du corps de texte et les fonds de tableaux ou d'encadrés.

| Aperçu                                                                                                                              | Couleur             | Utilisation                                      | Code HEX  |
| ----------------------------------------------------------------------------------------------------------------------------------- | ------------------- | ------------------------------------------------ | --------- |
| <span style="display:inline-block;width:42px;height:24px;background-color:#ffffff;border:1px solid #ddd;border-radius:4px;"></span> | **Blanc**           | Fond par défaut et texte sur fond navy.          | `#ffffff` |
| <span style="display:inline-block;width:42px;height:24px;background-color:#f8f8f8;border:1px solid #ddd;border-radius:4px;"></span> | **Gris très clair** | Fond d'encadré et lignes alternées des tableaux. | `#f8f8f8` |
| <span style="display:inline-block;width:42px;height:24px;background-color:#e6e6e6;border-radius:4px;"></span>                       | **Gris clair**      | Filets de séparation et bordures de tableau.     | `#e6e6e6` |
| <span style="display:inline-block;width:42px;height:24px;background-color:#666666;border-radius:4px;"></span>                       | **Gris moyen**      | Légendes, notes de bas de page et sources.       | `#666666` |
| <span style="display:inline-block;width:42px;height:24px;background-color:#444444;border-radius:4px;"></span>                       | **Gris foncé**      | Texte secondaire.                                | `#444444` |

---

## 2. Typographie

Deux familles libres et gratuites, à installer une fois pour toutes sur votre poste.

### 2.1. Poppins

<details>
<summary><strong>Poppins — Titres et intertitres</strong></summary>

**Famille :** Poppins

**Graisses utilisées :**

- Regular : 400
- Bold : 700

**Aperçu typographique :**

# Institut de Formation Supérieure

_Institut de Formation Supérieure_

**Utilisation :** titres, sous-titres et intertitres.

**Téléchargement :** [Google Fonts — Poppins](https://fonts.google.com/specimen/Poppins)

</details>

### 2.2. Roboto

<details>
<summary><strong>Roboto — Corps de texte, légendes et tableaux</strong></summary>

**Famille :** Roboto

**Graisses utilisées :**

- Light : 300
- Regular : 400
- Bold : 700
- Black : 900

**Aperçu typographique :**

Apprendre tout au long de son existence est à la fois une nécessité et une source d'épanouissement personnel.

**Utilisation :** textes courants, descriptions, légendes, tableaux et informations secondaires.

**Téléchargement :** [Google Fonts — Roboto](https://fonts.google.com/specimen/Roboto)

</details>

---

## 3. Règles d'utilisation

### 3.1. Logos

- Laisser autour du logo une zone libre d'au moins la hauteur de la flèche : ni texte, ni image, ni bord de page dans cet espace.
- Conserver les proportions : redimensionner en tirant un coin, jamais un côté. Le logo ne s'étire pas et ne s'incline pas.
- Ne pas recolorer, ni ajouter d'ombre, de contour ou de dégradé. Sur fond sombre ou sur une photo, utiliser la version blanche.
- Ne jamais recomposer le logo : le nom de l'école et la flèche forment un bloc, on ne les sépare pas et on n'en change pas la typographie.
- Partir du SVG dès que possible : il reste net à toutes les tailles.

### 3.2. Documents Word, PowerPoint et autres supports

- Titres en Poppins Bold navy (`#1e2d55`), corps de texte en Roboto Regular navy ou gris foncé (`#444444`) sur fond blanc.
- Le turquoise clair (`#62bfc1`) reste un aplat : filet de titre, puce, surlignage, bandeau de diapositive. Pour du texte ou un lien sur fond blanc, prendre le turquoise foncé (`#0d7377`).
- Une seule couleur d'accent par document, sur de petites surfaces.
- Diapositive de titre : fond navy plein, logo blanc en haut à gauche, texte blanc.
- Diapositives de contenu : fond blanc, titres navy, filet turquoise.

### 3.3. Application à l'interface de l'application

- Utiliser le navy pour les titres, les éléments structurants et les actions principales.
- Réserver le turquoise aux éléments d'accentuation.
- Utiliser le turquoise foncé pour les liens et les textes d'accent sur fond clair.
- Privilégier les fonds blancs et gris très clairs pour préserver la lisibilité.
- Utiliser Poppins pour les titres et Roboto pour les textes courants.

---

## Important Developpement

**Retirer tous les `abort()` dans les Controllers pour la vérification de rôle et créer de vraies Policies propres et professionnelles.**

L'objectif est de centraliser les règles d'autorisation dans les Policies Laravel plutôt que de disperser les vérifications de rôles dans les Controllers.

---

## Next Maj Need
