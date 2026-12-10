# Environnement de développement

[Documentation](index.md) · [English](../development.md)

Le dépôt fournit son propre outillage de développement dans `dev/` : ni PHP système, ni base de données, ni Node, ni conteneur ne sont nécessaires, et rien n'est installé sur le système. Tout cet outillage est exclu du zip de version. Prérequis : Linux, `bash`, `python3` et `curl`. Le lab de test demande en plus une machine x86_64, car MariaDB ne publie pas d'archive Linux ARM64. Le navigateur headless s'appuie aussi sur des bibliothèques du système (voir [Navigateur headless](#navigateur-headless)).

## Installation

Depuis la racine du dépôt :

```bash
dev/setup/fetch-php.sh              # PHP CLI statique dans dev/php/
dev/setup/fetch-tools.sh            # PHPStan, PHPUnit, Biome, MariaDB et le navigateur headless dans dev/tools/ (SHA256 vérifié)
python3 dev/setup/sync-refs.py      # références locales : Dolibarr 25 ou plus récent, dernières versions de Yaru et libadwaita
```

`fetch-tools.sh` installe des versions figées, chacune vérifiée par son SHA256 avant utilisation. Au plus une fois tous les 7 jours, il cherche aussi des versions plus récentes de ces outils et les liste. Il ne les installe pas : chaque version va avec son SHA256 dans le script, donc changer de version est une modification manuelle, décrite en tête de `dev/setup/fetch-tools.sh`. `--check-updates` lance la recherche tout de suite, `--no-update-check` la saute.

`sync-refs.py` télécharge trois références dans `dev/`, toutes ignorées par git : les sources de Dolibarr dans `dev/dolibarr/`, lues par PHPStan et copiées dans le lab, les sources de libadwaita dans `dev/libadwaita/` et les sources de Yaru dans `dev/yaru/`.

Dolibuntu demande Dolibarr 25 ou plus récent : c'est la première version qui trouve le `theme_vars.inc.php` d'un thème fourni par un module. `sync-refs.py` prend la dernière version stable de Dolibarr quand elle est en 25 ou plus ; tant que la 25.0.0 n'est pas publiée, il prend à la place le dernier commit de la branche `develop`, et le signale. Après une nouvelle référence Dolibarr, réinstallez le lab avec `dev/lab/up.sh --reset`.

```bash
python3 dev/setup/sync-refs.py --only yaru                 # une seule référence (dolibarr, yaru ou libadwaita)
python3 dev/setup/sync-refs.py --yaru-version 26.10.3      # un tag Yaru donné au lieu du dernier
python3 dev/setup/sync-refs.py --libadwaita-version 1.9.4  # un tag libadwaita donné au lieu du dernier
python3 dev/setup/sync-refs.py --dolibarr-version X.Y.Z    # un tag Dolibarr donné (ou une branche, ex. develop) au lieu du choix par défaut
python3 dev/setup/sync-refs.py --if-older-than 7d          # saute les références synchronisées il y a moins de 7 jours
python3 dev/setup/sync-refs.py --force                     # retélécharge même si tout est à jour
```

### Référence libadwaita

libadwaita est la bibliothèque qui donne leur apparence aux applications GNOME ; Dolibuntu suit son style. `dev/libadwaita/` (environ 13 Mo) a la même organisation que le dépôt d'origine : la feuille de style, avec ses couleurs et le style de ses composants, est dans `dev/libadwaita/src/stylesheet/`.

`sync-refs.py` la télécharge depuis github.com/GNOME/libadwaita, le miroir officiel en lecture seule de gitlab.gnome.org/GNOME/libadwaita. Il prend le dernier tag `X.Y.Z` et écarte les tags alpha, beta et rc. Au moment de l'écriture, c'est la 1.10.0.

### Référence Yaru

Yaru est le thème d'Ubuntu ; Dolibuntu lui prend sa couleur d'accent orange. `dev/yaru/` (environ 280 Mo) a la même organisation que le dépôt d'origine : les sources du thème GTK, avec sa palette de couleurs et ses variables, sont dans `dev/yaru/gtk/src/`.

Yaru ne publie pas de releases GitHub, seulement des tags. `sync-refs.py` prend le dernier tag numérique de github.com/ubuntu/yaru (`X.Y.Z`, parfois `X.Y.Z.N`, où `X.Y` est la version d'Ubuntu visée) et écarte les tags d'empaquetage Debian/Ubuntu. Au moment de l'écriture, c'est 27.04.0, qui vise la version d'Ubuntu encore en développement. `--yaru-version 26.10.3` fixe la version de l'Ubuntu stable actuel.

## Contrôles du code

```bash
dev/checks/phpstan.sh               # analyse statique PHP (niveau 5, PHP 8.2 à 8.5)
dev/checks/biome.sh                 # lint JavaScript et CSS
dev/checks/tests.sh                 # tests unitaires (PHPUnit, sans Dolibarr)
```

PHPStan analyse tout le PHP du module, y compris les feuilles de style générées par PHP (`theme/dolibuntu/style.css.php`). Biome analyse `js/`, `css/` et les fichiers `.css` simples de `theme/`. Les tests sont les fichiers `*Test.php` de `dev/tests/Unit/`. Tant qu'il n'y a rien à contrôler (aucun fichier PHP, aucun CSS ni JavaScript, aucun test), chaque script l'indique et s'arrête sans erreur.

PHPStan n'a pas de baseline : le module ne compte aucune erreur connue. Si des erreurs doivent un jour être mises de côté, `dev/checks/phpstan.sh --generate-baseline` écrit `dev/checks/phpstan-baseline.neon`, qu'il faut ensuite ajouter à la main dans `includes:` de `dev/checks/phpstan.neon`.

## Lab de test

`dev/lab/up.sh` démarre un Dolibarr jetable avec Dolibuntu activé, sur `http://127.0.0.1:8094` (identifiants `admin` / `admin`). Il fait tourner MariaDB (port 33307) et le serveur intégré de PHP sous l'utilisateur courant, en écoute sur 127.0.0.1 uniquement, et garde tout son état dans `dev/lab/var/`.

```bash
dev/lab/up.sh                       # démarrer (installe tout au premier lancement)
dev/lab/up.sh --theme md            # utiliser un autre thème pour toute l'instance (eldy, md, dolibuntu)
dev/lab/up.sh --reset               # réinstaller depuis zéro
dev/lab/down.sh                     # arrêter (depuis n'importe quel environnement)
```

Dolibuntu est copié dans le lab (`custom/dolibuntu/`), pas lié : relancez `dev/lab/up.sh` après chaque modification du code. Le module est activé et, si `theme/dolibuntu/style.css.php` existe, `dolibuntu` devient le thème de toute l'instance (`MAIN_THEME`). Tant que le module n'existe pas (`core/modules/modDolibuntu.class.php`), le lab est un Dolibarr seul avec son thème par défaut, eldy ; Dolibarr renvoie alors la page d'accueil vers sa page de configuration, car aucun module supplémentaire n'est activé.

`--theme NOM` choisit un autre thème pour toute l'instance sans rien réinstaller, pour comparer Dolibuntu aux thèmes de Dolibarr (eldy, md). Un simple `dev/lab/up.sh` remet le thème par défaut. Un thème choisi dans le profil d'un utilisateur l'emporte sur celui de l'instance.

```bash
dev/lab/up.sh --theme eldy
dev/lab/browse.sh societe/list.php -o dev/lab/var/screenshots/list-eldy.png
dev/lab/up.sh --theme md
dev/lab/browse.sh societe/list.php -o dev/lab/var/screenshots/list-md.png
dev/lab/up.sh                       # retour au thème par défaut, dolibuntu
dev/lab/browse.sh societe/list.php -o dev/lab/var/screenshots/list-dolibuntu.png
```

Les ports, la langue et le compte administrateur se changent par des variables d'environnement : `LAB_HTTP_PORT` (8094), `LAB_DB_PORT` (33307), `LAB_LANG` (`fr_FR`), `LAB_ADMIN_LOGIN` et `LAB_ADMIN_PASS` (`admin`).

`up.sh` lance aussi un petit surveillant (`dev/lab/lib/watch.sh`, journal `dev/lab/var/log/watch.log`) qui arrête le lab quand `dev/lab/down.sh` le lui demande, ou après `LAB_IDLE_TIMEOUT` secondes sans requête web (14400 par défaut, soit 4 heures ; `0` désactive). Ainsi `down.sh` arrête le lab depuis n'importe quel environnement, par exemple un terminal normal et celui de VS Code installé en Flatpak, dont les identifiants de processus sont séparés mais qui partagent fichiers et ports. `down.sh` n'affiche « Lab arrêté » que si les ports sont réellement fermés ; sinon il échoue et donne les commandes à lancer dans un terminal de la machine hôte : `ss -ltnp | grep -E ':(8094|33307) '` pour voir les processus, et une commande `kill` qui arrête tous les processus en écoute sur ces ports. Lancer `up.sh` sur un lab déjà actif ailleurs ne démarre rien en double.

### Navigateur headless

`dev/lab/browse.sh` ouvre une page du lab dans un Chromium sans interface, connecté en `admin`, et en fait une capture d'écran dans `dev/lab/var/screenshots/`. Il signale aussi les erreurs JavaScript, les requêtes en échec et les nouvelles erreurs PHP. Des actions peuvent être enchaînées : cliquer, remplir un champ, choisir une option, attendre un élément, exécuter du JavaScript. `--dark` simule un système réglé sur un thème sombre (`prefers-color-scheme: dark`). `dev/setup/fetch-tools.sh browser` l'installe dans `dev/tools/` : Chrome for Testing, un Python autonome et Playwright.

```bash
dev/lab/browse.sh societe/list.php
dev/lab/browse.sh societe/list.php --dark --full
dev/lab/browse.sh admin/ihm.php --element '#id-right' --eval 'getComputedStyle(document.body).backgroundColor'
dev/lab/browse.sh --help            # toutes les options et actions
```

Le navigateur n'installe rien sur le système : ni root, ni paquet. Il apporte ce qu'il lui faut :

- **Python** : un CPython autonome de python-build-standalone, dans `dev/tools/python/`. Playwright tourne dans un environnement virtuel construit dessus : le navigateur fonctionne de la même façon que le système ait Python ou non, et une mise à jour du Python du système ne le casse pas.
- **Polices**, seulement quand le système n'en a aucune : les polices Liberation dans `dev/tools/fonts/`, aux mêmes métriques qu'Arial, Times New Roman et Courier New. Sans aucune police, Chromium ne dessine pas le texte sur les captures.

Contrairement à PHP et Biome, qui sont des binaires statiques, Chromium utilise quand même ce que le système fournit :

- **Bibliothèque C** : glibc 2.28 ou plus récente. Les distributions musl comme Alpine ne sont pas prises en charge.
- **Bibliothèques partagées** que Chromium n'embarque pas : NSS/NSPR, GLib, ATK et AT-SPI, D-Bus, X11/xcb (`libX11`, `libxcb`, `libXcomposite`, `libXdamage`, `libXext`, `libXfixes`, `libXrandr`), `libxkbcommon`, `libgbm`, `libdrm`, ALSA (`libasound`), `libudev` et `expat`. Aucun écran ni serveur X n'est nécessaire, seulement les bibliothèques. Une installation de bureau les a déjà. Il en manque en général sur les serveurs minimaux, les conteneurs et les images de CI.
- **Commandes** : `tar` et `gzip`, pour extraire les archives.
- **Architecture** : x86_64 ou ARM64. ARM64 n'est pas testé, et le lab lui-même demande x86_64.
- **Espace disque** : environ 580 Mo dans `dev/tools/` (Chromium 280 Mo, Python 115 Mo, Playwright et son Node intégré 185 Mo), pour environ 220 Mo téléchargés.

La bibliothèque C et les bibliothèques partagées ne peuvent pas être téléchargées de la même façon : elles font partie de la distribution, et des copies prises ailleurs devraient correspondre à sa glibc et apporter leurs propres dépendances. Le script indique plutôt lesquelles installer.

`dev/setup/fetch-tools.sh browser` vérifie tout cela à chaque lancement, même quand le navigateur est déjà installé :

- Il liste les bibliothèques manquantes, avec la commande `dnf` qui les installe sur Fedora.
- Il installe les polices Liberation quand le système n'a aucune police.
- Il démarre Chromium une fois sur une page de test.

Quand tout est installé avec `dev/setup/fetch-tools.sh` sans nommer d'outil, un prérequis manquant fait seulement sauter le navigateur : les autres outils sont quand même installés. Sur Fedora Silverblue et les autres variantes atomiques, ajoutez les bibliothèques manquantes dans une toolbox.

Chromium tourne sans son bac à sable (`--no-sandbox`, le réglage par défaut de Playwright). Le bac à sable demande des espaces de noms utilisateur non privilégiés, souvent indisponibles, par exemple dans Flatpak ou sous AppArmor avec Ubuntu 24.04 et suivantes. C'est sans risque pour les pages du lab local, mais n'utilisez pas ce navigateur pour visiter des sites non fiables.

## Version

`dev/packager.sh` construit `dev/module_dolibuntu-x.y.zip` à partir du commit courant (`git archive HEAD`) ; le dossier de travail doit être propre. Il refuse de se lancer tant que le descripteur du module `core/modules/modDolibuntu.class.php` n'existe pas. Les fichiers de développement (`dev/`, `docs/`, `.agents/`, `.claude/`, `AGENTS.md`, `.gitignore`, `VERSION`) sont exclus du zip.

Le fichier `VERSION` à la racine contient la dernière version **publiée** : les instances installées le lisent sur la branche `main` pour signaler les mises à jour. Ce n'est pas la version en cours de développement (`$this->version` dans le descripteur du module). Il n'existe pas encore : il est créé à la première version publiée. Publiez dans cet ordre :

1. Construisez le zip avec `dev/packager.sh`.
2. Taguez le commit `x.y`, poussez le tag et publiez la version avec son zip.
3. Ensuite seulement, mettez `x.y` dans `VERSION` et poussez-le sur `main`.

`dev/packager.sh` refuse de construire le zip si `VERSION` est absent ou vide dans le commit, ou désigne une version sans tag git.

## Documentation

Cette documentation se trouve dans `docs/`, en anglais, avec la traduction française dans `docs/fr/` sous les mêmes noms de fichiers. Mettez à jour les deux langues dans la même modification.

Le détail de chaque outil est dans [`.agents/skills/dolibuntu/SKILL.md`](../../.agents/skills/dolibuntu/SKILL.md) (en anglais).
