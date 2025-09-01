# Module PDO Singleton pour PrestaShop
**Thierry LAVAL**  
[Contact](mailto:contact@thierrylaval.dev) | [GitHub](https://github.com/thierry-laval) | [Site Web](https://thierrylaval.dev)

## Description

Ce module contrôle et sécurise les connexions PDO dans PrestaShop pour éviter les erreurs `Too many connections`.  
Il permet d’activer ou désactiver le **singleton PDO** via le back-office et offre des outils pour gérer les scripts lourds.

## Fonctionnalités

* **Mode Singleton activé (recommandé)** : toutes les requêtes utilisent **une seule connexion PDO** partagée, stable et sûre.  
* **Mode Multi-connexions (optionnel)** : chaque requête peut créer **une nouvelle connexion**, utile pour certains cas particuliers. ⚠️ Risque de dépasser la limite de connexions de l’hébergeur.  
* **Gestion manuelle des connexions** : méthode `DbPDO::closeAllConnections()` pour libérer les connexions ouvertes.  
* **Wrapper pour scripts lourds** : méthode `runHeavyProcess()` ferme automatiquement les connexions après traitement.

## Installation

1. Renommer le dossier en `psdpo_connexions`.  
2. Copier dans `modules/` ou installer via le Back Office.  
3. Configurer le module selon vos besoins.

## Compatibilité

* PrestaShop 1.7.x → 9.x  
* PHP 7.4 → 8.2

## Pourquoi ce module ?

PrestaShop utilise une connexion PDO unique par défaut. Ce module est utile si :

* Votre hébergeur limite les connexions simultanées (`max_connections`).  
* Vous ouvrez beaucoup d’onglets du back-office.  
* Certains scripts lourds saturent MySQL.

Il permet de **maîtriser le comportement des connexions** et de sécuriser la boutique.

## Exemple de fonctionnement

### Singleton activé (par défaut)

```text
[ Onglet 1 ] → même connexion
[ Onglet 2 ] → même connexion
[ Cron Job ] → même connexion
=> Une seule connexion PDO partagée
```

### Singleton désactivé (via le module)

```text
[ Onglet 1 ] → nouvelle connexion
[ Onglet 2 ] → nouvelle connexion
[ Cron Job ] → nouvelle connexion
=> Plusieurs connexions PDO simultanées
```

Licence
MIT © 2025 Thierry Laval