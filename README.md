# FactoryFlow — Système de Gestion d'Usines

> Projet réalisé dans le cadre de l'épreuve **E6 — Parcours de professionnalisation**
> du **BTS SIO option SLAM**.

HILALI Naël 

Lycée Louis Bascan / CFA Trajectoire

Session 2026

**Application en ligne** <https://usine.page.gd>

---

## Présentation du projet

**FactoryFlow** est une application web de gestion d'un parc d'usines de production.
Elle centralise dans une interface unique le suivi des sites de production, du parc
de machines, des employés et des indicateurs de performance industrielle.

### Fonctionnalités principales

- **Tableau de bord** — vue d'ensemble des indicateurs clés (KPI).
- **Gestion des usines** — création, modification, suppression des sites de production.
- **Gestion des machines** — suivi de chaque machine avec son statut
  (`active`, `maintenance`, `arrêt`) et son usine de rattachement.
- **Gestion des employés** — fiches employés (poste, salaire, date d'embauche, usine).
- **Statistiques** — graphiques de production par usine, taux de disponibilité
  des machines, consommations (électricité, eau, gaz), nombre d'employés…
- **Gestion des utilisateurs** — administration des comptes et des droits d'accès.
- **Authentification sécurisée** — mots de passe stockés en **bcrypt** (jamais en clair).

### Rôles utilisateurs

L'application gère trois niveaux d'accès :

| Rôle | Droits |
|---|---|
| **Admin** | Accès complet (lecture/écriture sur toutes les ressources, gestion des utilisateurs). |
| **Manager** | Gestion des usines, machines et employés ; consultation des statistiques. |
| **Opérateur** | Consultation des données métier. |

---

## Stack technique

| Couche | Technologie |
|---|---|
| **Back-end** | PHP 8 (mysqli, sessions, `password_hash` bcrypt) |
| **Base de données** | MySQL 8 (UTF-8 / `utf8mb4`) |
| **Front-end** | HTML5, CSS3 (feuille de style custom), JavaScript |
| **Visualisation** | [Chart.js](https://www.chartjs.org/) (via CDN) |
| **Serveur local** | Apache (fourni par WampServer ou XAMPP) |
| **Version desktop** | [Electron 33](https://www.electronjs.org/) (wrapper de l'app web) |
| **Hébergement en ligne** | page.gd |

---

## Deux modes d'utilisation

- **EN LIGNE** : directement depuis un navigateur, sans rien installer.
- **EN LOCAL** : sur votre propre machine, dans une fenêtre dédiée lancée via
  Electron (le serveur PHP/MySQL local tourne sous WAMP ou XAMPP).

---

## 1. EN LIGNE (accès direct, recommandé pour le jury)

L'application est hébergée et accessible à l'adresse suivante :

> <https://usine.page.gd>

### Comptes de test

| Rôle | Login | Mot de passe |
|---|---|---|
| Administrateur | `admin@usine.com` | `123` |
| Manager | `manager@usine.com` | `123` |
| Opérateur | `operateur@usine.com` | `123` |

Aucune installation n'est nécessaire : ouvrir le lien dans un navigateur
(Chrome, Firefox, Edge…) et se connecter avec l'un des comptes ci-dessus.

---

## 2. EN LOCAL (sur votre machine, via Electron)

### Pré-requis

- **WampServer** : <https://www.wampserver.com/> *(ou XAMPP : <https://www.apachefriends.org/>)*
- **Node.js** : <https://nodejs.org/> *(version LTS recommandée, fournit `npm`)*

WAMP/XAMPP fait tourner Apache + MySQL pour servir le PHP.
Node.js est utilisé uniquement pour lancer la fenêtre Electron.

### Étape 1 — Copier le projet

Placer le dossier complet du projet `FactoryFlow` dans le répertoire web
du serveur local :

- Avec WampServer : `C:\wamp64\www\FactoryFlow`
- Avec XAMPP : `C:\xampp\htdocs\FactoryFlow`

### Étape 2 — Importer la base de données

1. Démarrer WampServer (ou XAMPP) et attendre que les services Apache et
   MySQL soient actifs (icône verte pour WampServer).
2. Ouvrir phpMyAdmin dans un navigateur : <http://localhost/phpmyadmin/>
3. Créer une nouvelle base de données nommée : **`projetbts1`**
4. Sélectionner cette base, puis cliquer sur l'onglet **Importer**.
5. Importer le fichier `sql/projetbts.sql` présent dans le projet.

### Étape 3 — Installer les dépendances Electron

Ouvrir un terminal (PowerShell ou cmd) dans le dossier `electron/` du
projet, puis taper :

```bash
npm install
```

Cette commande télécharge Electron et ses dépendances dans le sous-dossier
`node_modules/`. Elle n'est à faire **qu'une seule fois**.

### Étape 4 — Lancer l'application

Deux possibilités :

- **Méthode simple (recommandée)** — double-cliquer sur le fichier
  `Lancer_FactoryFlow.bat` présent à la racine du projet.
- **Méthode manuelle** — depuis le dossier `electron/`, taper :

  ```bash
  npm start
  ```

Dans les deux cas, la fenêtre **« Gestion d'Usines — FactoryFlow »** s'ouvre
et charge automatiquement l'application depuis `http://localhost/FactoryFlow/`.

Se connecter avec l'un des comptes de test du tableau ci-dessus
(`admin@usine.com` / `123` par défaut).

> **Note** — si Electron affiche « Serveur local indisponible », c'est que
> WampServer / XAMPP n'est pas démarré. Vérifier que l'icône WAMP est verte,
> puis relancer l'application.

### Paramètres de connexion par défaut (MySQL local)

| Paramètre | Valeur |
|---|---|
| Serveur | `localhost` |
| Utilisateur | `root` |
| Mot de passe | *(vide)* |

Ces paramètres correspondent à une installation standard de WampServer
ou XAMPP et n'ont pas besoin d'être modifiés.

---

## Structure du projet

```
FactoryFlow/
├── assets/                     Ressources statiques (CSS, images)
├── config/                     Configuration (connexion BDD)
├── includes/                   Composants PHP réutilisables (header, menu, footer, fonctions)
├── pages/                      Pages de l'application
│   ├── login.php / logout.php  Authentification
│   ├── dashboard.php           Tableau de bord
│   ├── usines.php              CRUD usines
│   ├── machines.php            CRUD machines
│   ├── employes.php            CRUD employés
│   ├── utilisateurs.php        Gestion des comptes
│   └── statistiques.php        KPI + graphiques Chart.js
├── sql/
│   └── projetbts.sql           Script d'installation de la base
├── electron/                   Wrapper desktop (Electron) pour la version locale
│   ├── main.js                 Point d'entrée Electron
│   └── package.json            Dépendances et scripts npm
├── index.php                   Point d'entrée de l'application
└── Lancer_FactoryFlow.bat      Lanceur double-cliquable (mode local)
```

---

## En cas de problème (mode local)

| Symptôme | Solution |
|---|---|
| **« Serveur local indisponible »** au lancement d'Electron | Vérifier que WampServer / XAMPP est démarré (icône verte). |
| Page blanche ou erreur 404 dans la fenêtre Electron | Vérifier que le dossier du projet est bien placé dans `www/` (WampServer) ou `htdocs/` (XAMPP). |
| Erreur de connexion à la base de données | Vérifier que la base `projetbts1` existe et que le fichier `sql/projetbts.sql` a bien été importé via phpMyAdmin. |
| `npm` n'est pas reconnu en tant que commande | Node.js n'est pas installé. Télécharger la version LTS sur <https://nodejs.org/> puis redémarrer le terminal. |
| Impossible de se connecter avec les identifiants | Vérifier que l'import du fichier SQL s'est terminé sans erreur : il contient les comptes de test. |
