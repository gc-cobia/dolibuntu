# Dolibuntu

[English](../index.md) · [Environnement de développement](development.md)

Dolibuntu est un thème Dolibarr dans le style des applications GNOME (libadwaita) avec l'accent orange d'Ubuntu : barre du haut blanche, menu latéral gris, contenu sur des cartes blanches arrondies, onglets et entrées de menu plats, boutons et champs arrondis, et une variante sombre. C'est une surcouche du thème par défaut de Dolibarr, eldy : chaque page garde la disposition d'eldy, et Dolibuntu change les couleurs, les formes, les tailles et la police.

## Prérequis

- Dolibarr 25 ou plus récent. Dolibarr 25 est la première version qui charge les couleurs d'un thème fourni par un module (graphiques, badges de statut). Dolibarr 24 et les versions antérieures ne sont pas prises en charge.
- PHP 8.2 ou plus récent.

## Installation

1. Déployez l'archive `module_dolibuntu-x.y.zip` depuis l'onglet **Déployer/installer un module externe** de **Accueil > Configuration > Modules / Applications**, ou décompressez-la dans le répertoire `custom` de Dolibarr (vous obtenez `custom/dolibuntu/`).
2. Activez **Dolibuntu** dans **Accueil > Configuration > Modules / Applications**.

## Choisir le thème

- **Pour tout le monde** : **Accueil > Configuration > Affichage > Thème et couleurs**, choisissez **dolibuntu**.
- **Pour un seul utilisateur** : sur la fiche de l'utilisateur, onglet **Interface utilisateur**, cochez **Utiliser valeur personnalisée** à côté du thème et choisissez **dolibuntu**. Le réglage caché `MAIN_FORCETHEME` de Dolibarr impose un thème à tous et désactive les choix personnels.

## Mode sombre

Dolibuntu a une variante sombre, réglée pour tout le monde dans **Accueil > Configuration > Affichage > Thème et couleurs**, **Mode thème sombre** :

- **Toujours désactivé** : couleurs claires.
- **Selon navigateur** : sombre quand l'ordinateur ou le navigateur est réglé sur une apparence sombre.
- **Toujours activé** : couleurs sombres.

## Couleurs et police

- Les boutons suivent les applications GNOME : les boutons d'une fiche (Modifier, Cloner…) sont gris, les boutons de suppression sont teintés de rouge, et seul le bouton qui envoie un formulaire (Enregistrer, Créer…) est orange.
- Les couleurs personnalisées sur la page **Thème et couleurs** (menu du haut, menu de gauche, lignes de titre, lignes, texte, liens, boutons d'action), pour tout le monde ou comme valeurs personnelles d'un utilisateur, l'emportent sur celles de Dolibuntu. Quand la couleur des boutons d'action est personnalisée, les boutons d'une fiche prennent cette couleur, comme avec eldy. Sans personnalisation, les champs de couleur de cette page affichent les couleurs de Dolibuntu.
- La police est Ubuntu Sans quand elle est installée sur l'ordinateur de l'utilisateur ; sinon, les polices habituelles de Dolibarr sont utilisées. Dolibuntu ne fournit aucun fichier de police. Une police définie par l'administrateur dans le réglage `THEME_FONT_FAMILY` de Dolibarr l'emporte.

## Désactiver le module

Sans précaution, Dolibarr perdrait sa feuille de style à la désactivation de Dolibuntu : le module remet donc eldy comme thème pour tout le monde quand Dolibuntu était choisi, et supprime le choix personnel de Dolibuntu des utilisateurs (ils suivent alors le thème de tout le monde).

## Limites connues

Quelques pages de Dolibarr construisent le chemin de certaines images à partir du nom du thème sans chercher dans les modules : ces images manquent avec Dolibuntu (et avec tout thème fourni par un module), par exemple le bouton calendrier à côté des champs date. Cela vient de Dolibarr lui-même ; une correction doit être proposée à Dolibarr.
