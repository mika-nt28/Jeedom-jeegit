# Plugin JeeGit pour Jeedom

**JeeGit** permet de superviser vos dépôts GitHub, d'administrer vos tickets (Issues) et Pull Requests depuis un panel centralisé, de surveiller vos alertes de sécurité Dependabot et d'exécuter des commandes `git pull` locales directement depuis Jeedom ou vos scénarios.

---

## 1. Installation

1. Dans Jeedom, ouvrez le menu **Plugins** > **Gestion des plugins**.
2. Cliquez sur l'icône **+** (Ajouter un plugin) puis sélectionnez la source **GitHub**.
3. Renseignez les informations du dépôt :
   - **ID logique du plugin** : `jeegit`
   - **Utilisateur ou organisation** : *Votre identifiant GitHub*
   - **Nom du dépôt** : `jeegit`
   - **Branche** : `main`
4. Activez le plugin une fois l'installation terminée.

---

## 2. Configuration du plugin

Rendez-vous dans la page de configuration du plugin (**Plugins** > **Gestion des plugins** > **JeeGit**) :

### Paramètres généraux
- **Utilisateur GitHub** : Votre identifiant GitHub.
- **Personal Access Token (PAT)** : Votre jeton d'accès personnel GitHub (`ghp_...` ou `github_pat_...`).

### Activation du Panel (Recommandé)
Dans l'encart **Panel** de la page de configuration du plugin :
- Cochez la case **Afficher le panneau desktop** puis cliquez sur **Sauvegarder**.
- Le menu **Accueil** > **JeeGit** apparaît alors dans votre barre de navigation Jeedom.

### Droits recommandés pour le Token GitHub
Pour exploiter toutes les fonctionnalités du plugin (dépôts privés, création/fermeture de tickets, ouverture/fusion de PR et alertes Dependabot), créez un **Fine-grained personal access token** avec les permissions suivantes :
- **Metadata** : Read-only (requis pour lister vos dépôts)
- **Contents** : Read & Write (pour `git pull` et la fusion de Pull Requests)
- **Issues** : Read & Write (pour lire, créer et fermer des tickets)
- **Pull requests** : Read & Write (pour lire, ouvrir et fusionner les PR)
- **Dependabot alerts** : Read-only (pour le compteur de sécurité)

---

## 3. Gestion des équipements

### Synchronisation automatique
Cliquez sur **Synchroniser mes dépôts** depuis la page principale du plugin : JeeGit interroge votre compte GitHub et crée automatiquement un équipement pour chacun de vos dépôts.

### Configuration d'un dépôt
Dans l'onglet **Équipement** :
- **URL du dépôt GitHub** : URL complète du dépôt (ex. `https://github.com`).
- **Branche cible (Base / Pull)** : Branche principale utilisée lors d'un `git pull` et comme destination des Pull Requests (par défaut `main`).
- **Branche source (Head PR)** : Branche contenant vos modifications à fusionner vers la branche cible lors de la création d'une Pull Request (ex. `dev` ou `beta`).
- **Chemin local (pour Git Pull)** *(optionnel)* : Répertoire sur le serveur Jeedom où exécuter le `git pull` (ex. `/var/www/html/plugins/monplugin`).

---

## 4. Panel JeeGit (Gestion de projet)

Accessible via **Accueil** > **JeeGit**, le panel regroupe tous vos dépôts actifs sur une interface unique :

- **Navigation rapide** : Sélectionnez un dépôt dans le menu latéral gauche pour afficher instantanément ses tickets et Pull Requests.
- **Gestion des Tickets (Issues)** : Consultez la liste des tickets ouverts, ouvrez-en un nouveau via le bouton **Nouveau Ticket**, ou fermez un ticket résolu en un clic.
- **Gestion des Pull Requests** : Visualisez les branches concernées (`head → base`), créez une nouvelle PR via le bouton **Nouvelle PR** (en personnalisant les branches si besoin), fermez une PR ou fusionnez-la (**Merge**) directement depuis Jeedom.

---

## 5. Commandes disponibles

Chaque équipement dispose automatiquement des commandes suivantes :

| Commande | Type | Description |
| :--- | :--- | :--- |
| **Faire un Pull** | Action | Exécute un `git pull` dans le répertoire local configuré (GitHub → Jeedom). |
| **Statut Pull** | Info (Autre) | Indique le résultat et l'horodatage de la dernière synchronisation locale. |
| **Rafraîchir Tout** | Action | Actualise immédiatement les tickets, PR et alertes Dependabot. |
| **Tickets ouverts** | Info (Numérique) | Nombre de tickets actuellement ouverts (hors PR). |
| **Dernier ticket** | Info (Autre) | Numéro, titre et auteur du dernier ticket ouvert. |
| **Créer un ticket** | Action (Message) | Ouvre un nouveau ticket sur le dépôt (*Titre* = titre du ticket, *Message* = description). |
| **Pull Requests ouvertes** | Info (Numérique) | Nombre de Pull Requests ouvertes. |
| **Dernière Pull Request** | Info (Autre) | Numéro, titre et auteur de la dernière PR ouverte. |
| **Créer une Pull Request** | Action (Message) | Ouvre une PR de la *Branche source* vers la *Branche cible* (*Titre* = titre de la PR, *Message* = description). |
| **Alertes Dependabot** | Info (Numérique) | Nombre de vulnérabilités détectées par Dependabot. |

> **Fréquence d'actualisation :** Les informations GitHub sont actualisées automatiquement toutes les heures via le cron Jeedom, ou à la demande via la commande **Rafraîchir Tout**.