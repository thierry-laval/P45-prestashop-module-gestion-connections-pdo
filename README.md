# ![left 100%](https://raw.githubusercontent.com/thierry-laval/archives/master/images/logo-portfolio.png "Un bien beau logo !")

## Auteur

👤 &nbsp; **Thierry LAVAL** [🇫🇷 Contactez-moi 🇬🇧](mailto:contact@thierrylaval.dev)

* Github: [@Thierry Laval](https://github.com/thierry-laval)
* LinkedIn: [@Thierry Laval](https://www.linkedin.com/in/thierry-laval)
* Visitez ==> 🏠 [Site Web](https://thierrylaval.dev)

***

### 📎 Projet : Module de gestion des connexions PDO pour PrestaShop

_`Début du projet le 01/09/2025`_

***

### 📌 Description

Ce module permet de **contrôler et sécuriser les connexions à la base de données** dans PrestaShop, en particulier pour éviter les erreurs critiques comme `Too many connections`.  

Il agit sur le **mécanisme de connexion unique PDO (`singleton`)** de PrestaShop via une simple option dans le back-office, tout en offrant des outils supplémentaires pour gérer les situations complexes.
Contrairement aux approches classiques basées sur un override (risquées et non compatibles avec certains modules), PSDPO Connexions utilise un décorateur de service moderne, totalement compatible avec PrestaShop 1.7.8 → 9.

* En plus de cette fonctionnalité principale, il enrichit PrestaShop avec :
  * Des outils pour une **gestion manuelle et sécurisée** des connexions (fermeture forcée, wrapper pour processus lourds).
  * Un contrôle sur le mode Singleton PDO (activer/désactiver).
  * Une gestion de la **conformité RGPD** pour la notification d'installation.
  * Une **section de support** intégrée pour faciliter les dons et le contact.

***

### ⚙️ Fonctionnalités

* **Gestion du Singleton PDO :**
  * **Activé (mode Singleton d'origine)** → PrestaShop utilise **une seule connexion PDO partagée** pour améliorer les performances, ce qui est **sûr et performant**.
  * **Désactivé (mode multi-connexions)** → Chaque appel peut créer **une nouvelle connexion**, utile pour résoudre certains conflits ou problèmes serveur. ⚠️ Risque de dépasser la limite de connexions de l’hébergeur.

* **Gestion manuelle des connexions :**
  * Méthode `DbPDO::closeAllConnections()` pour **fermer toutes les connexions PDO ouvertes**.  
  * Idéal pour les **scripts lourds, imports ou crons** afin d’éviter la saturation de la base.

    ```php
    // Exemple : fermer toutes les connexions PDO ouvertes
    ConnectionManager::closeAllConnections();
    ```

* **Wrapper pour processus lourds :**
  * Méthode `runHeavyProcess()` : exécute un gros script et **ferme automatiquement toutes les connexions PDO**, même en cas d’erreur.  
  * Utile pour sécuriser les traitements longs ou complexes, comme des imports massifs ou des scripts CRON.

    ```php
    // Exemple d'utilisation
    $moduleInstance = Module::getInstanceByName('psdpo_connexions');
    $moduleInstance->runHeavyProcess(function() {
        // Votre code lourd ici
    });
    ```

* **Conformité RGPD :**
  * Le module intègre les hooks RGPD de PrestaShop.
  * Une option facultative permet de notifier l’auteur lors de l’installation (désactivée par défaut, nécessite un consentement explicite)
  * Une notice claire dans le back-office explique les données collectées (URL du site, email, etc.) et requiert un consentement explicite.

* **Section Support & Dons :**
  * Une section dédiée dans la configuration du module avec des liens pour soutenir le développeur via PayPal et Revolut.

### 🚀 Installation

1. Renommer le dossier téléchargé sur GitHub par `psdpo_connexions`.
2. Le copier dans le répertoire `modules/` de votre PrestaShop.
3. Ou le zipper et l'installer via le Back Office de Prestashop (Modules > Gestionnaire de modules).
4. Configurer le module selon vos besoins.

### 🛠️ Compatibilité

* Compatible PrestaShop 1.7.x jusqu’à 9.x.
* Testé avec PHP 7.4 → 8.2.

### 🔍 Pourquoi ce module ?

Par défaut, PrestaShop utilise une connexion PDO unique et persistante (singleton). Cela fonctionne dans la majorité des cas, mais peut poser problème si :

* Le serveur ou l’hébergeur limite sévèrement le nombre de connexions simultanées (`max_connections`).
* Vous ouvrez beaucoup d’onglets du back-office en parallèle.
* Certains traitements lourds (imports, exports) saturent MySQL et ne libèrent pas la connexion.

👉 Ce module vous donne le contrôle total sur cette gestion, sans override risqué.


### ✅ Avantages et ⚠️ Risques

* **Contrôle total** : Vous maîtrisez la gestion des connexions PDO depuis une interface simple.
* **Flexibilité** : Permet de contourner les limites d'hébergement (`Too many connections`) sans intervention technique complexe.
* **Sécurité** : La méthode `runHeavyProcess()` garantit que les connexions sont fermées même si votre script rencontre une erreur, évitant de laisser des connexions "zombies".
* **Risque de performance (si désactivé)** : ⚠️ Désactiver le singleton peut augmenter le nombre de connexions et légèrement impacter les performances sur un site à très fort trafic. À n'utiliser qu'en cas de nécessité.

### 📖 Bonnes pratiques

* **Laisser le singleton activé** dans la majorité des cas pour de meilleures performances.
* **Désactiver le singleton** uniquement si vous rencontrez des erreurs de type "Too many connections".
  * Utiliser `runHeavyProcess()` ou `DbPDO::closeAllConnections()` à la fin de vos scripts CRON ou d'imports pour garantir la libération des ressources.
  * Surveiller le paramètre `max_connections` de votre serveur MySQL/MariaDB.

### 📊 Exemple de fonctionnement

#### Singleton activé (par défaut)

````text
[ Onglet 1 ] → utilise la même connexion
[ Onglet 2 ] → utilise la même connexion
[ Cron Job ] → utilise la même connexion
=> Une seule connexion PDO partagée
````

#### Singleton désactivé (via le module)

```text
[ Onglet 1 ] → ouvre une connexion
[ Onglet 2 ] → ouvre une connexion
[ Cron Job ] → ouvre une connexion
=> Plusieurs connexions PDO simultanées
```

***

### 📦 Technologies utilisées

| Langages / Techs | Description                    |
|------------------|--------------------------------|
| PHP              | Décorateur de service PDO      |
| SQL              | Requêtes MySQL/MariaDB         |
| PrestaShop       | Système de gestion des modules |

***

### Contributions bienvenues

* Forkez le projet  
* Créez une branche pour vos modifications (`git checkout -b feature/ma-fonctionnalite`)  
* Commitez vos changements (`git commit -am 'Ajout d'une fonctionnalité'`)  
* Pushez sur votre branche (`git push origin feature/ma-fonctionnalite`)  
* Ouvrez une Pull Request  

***

### 📝 Licence

Ce projet est sous licence MIT.

Copyright © 2025 Thierry Laval

***

### €€€ Soutenez-moi

Si ce projet vous plaît, n’hésitez pas à me soutenir :

<a href="https://paypal.me/thierrylaval01?country.x=FR&locale.x=fr_FR" target="_blank">  
  <img src="https://www.paypalobjects.com/digitalassets/c/website/logo/full-text/pp_fc_hl.svg" alt="Soutiens-moi !" height="35" width="150">  
</a>

[Voir mon travail](https://github.com/thierry-laval)

***

#### ♥ Love Markdown

Donnez une ⭐️ si ce projet vous plaît !

<span style="font-family:Papyrus; font-size:4em;">FAN DE GITHUB !</span>

<a href="#">  
  <img src="https://github.com/thierry-laval/P00-mes-archives/blob/master/images/octocat-oley.png" height="300">  
</a>

**[⬆ Retour en haut](#auteur)**  
>>>>>>> c45e092f64463c075c079b019f4018692166966e
