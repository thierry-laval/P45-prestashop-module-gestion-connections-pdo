{* filepath: modules/psdpo_connexions/views/templates/admin/explanations.tpl *}

<div class="panel">
    <div class="panel-heading" role="tab" id="heading_{$accordion_id|escape:'html':'UTF-8'}">
        <h4 class="panel-title">
            <i class="icon-info-circle"></i> {l s='Informations utiles' mod='psdpo_connexions'}
            <a role="button" data-toggle="collapse" href="#collapse_{$accordion_id|escape:'html':'UTF-8'}" aria-expanded="false" aria-controls="collapse_{$accordion_id|escape:'html':'UTF-8'}" style="margin-left:5px; font-size:0.6em; color:green;">
                {l s='Cliquez ici' mod='psdpo_connexions'}
            </a>
        </h4>
    </div>

    <div id="collapse_{$accordion_id|escape:'html':'UTF-8'}" class="panel-collapse collapse" role="tabpanel" aria-labelledby="heading_{$accordion_id|escape:'html':'UTF-8'}">
        <div class="panel-body">

            {* ============================= *}
            {* Pourquoi j’ai créé ce module  *}
            {* ============================= *}
            <div class="explanation-item">
                <h5>{l s='Pourquoi j’ai créé ce module' mod='psdpo_connexions'}</h5>

                <p>
                    Sur <strong>PrestaShop 9</strong>, en particulier sur des hébergements mutualisés, j’ai rencontré un problème récurrent : en ouvrant plusieurs onglets du back-office simultanément, le serveur renvoyait l’erreur :
                </p>
                <pre><code>SQLSTATE[HY000] [1203] User xxx already has more than 'max_user_connections' active connections</code></pre>

                <p>
                    Ce problème est lié aux limites de connexions simultanées de MySQL/MariaDB et à la manière dont PS9 gère les connexions PDO.
                </p>

                <h6>Objectifs du module :</h6>
                <ul>
                    <li><strong>Connexion PDO unique (Singleton)</strong> : limiter le nombre de connexions simultanées.</li>
                    <li><strong>Fermeture automatique des connexions</strong> : libérer les ressources à la fin des scripts lourds.</li>
                    <li><strong>Contrôle via le back-office</strong> : activer ou désactiver le Singleton PDO selon les besoins.</li>
                    <li><strong>Override dynamique et sécurisé</strong> : pas besoin de modifier les fichiers cœur, cache vidé automatiquement.</li>
                </ul>

                <p><strong>En résumé :</strong> ce module simplifie la gestion des connexions PDO, assure la stabilité des boutiques PS9 sur mutualisé et permet de réagir rapidement aux problèmes.</p>
            </div>

            <hr>

            {* ============================= *}
            {* À quoi sert concrètement le module  *}
            {* ============================= *}
            <div class="explanation-item">
                <h5>{l s='À quoi sert concrètement ce module ?' mod='psdpo_connexions'}</h5>

                <p>
                    Ce module agit comme un interrupteur pour la gestion des connexions à la base de données dans PrestaShop. Il permet de stabiliser les boutiques sur hébergements mutualisés en réduisant les erreurs de type <code>Too many connections</code> et en simplifiant la gestion technique.
                </p>

                <h6>{l s='Comportement selon l’option "Activer l’optimisation"' mod='psdpo_connexions'}</h6>
                <div style="margin-left:20px;">
                    <p><strong>OUI (Mode Singleton)</strong><br>
                    Le module force PrestaShop à utiliser une seule et unique connexion PDO pour toutes les requêtes du site. C’est le mode d'origine de PrestaShop et le plus sûr pour éviter les erreurs "Too many connections", il est recommandé dans 99% des cas.
                    </p>

                    <p><strong>NON (Mode Multi-connexions)</strong><br>
                    Le module est désactivé et PrestaShop peut ouvrir plusieurs connexions simultanées. Ce mode est risqué et peut rapidement dépasser la limite de votre hébergeur. À n’utiliser qu’en cas de problème de compatibilité avec un autre module.
                    </p>
                </div>
            </div>

            <hr>

            {* ============================= *}
            {* Le Mystère des Limites de Connexion  *}
            {* ============================= *}
            <div class="explanation-item">
                <h5>{l s='Le Mystère des Limites de Connexion' mod='psdpo_connexions'}</h5>

                <p>
                    Lorsque vous utilisez l'outil de diagnostic pour "Vérifier max_connections", vous pouvez voir un nombre très élevé (par exemple 2000). Pourtant, votre site peut planter avec une erreur "Too many connections" après avoir ouvert seulement 15 ou 20 onglets. Cela s’explique par l’existence de deux limites distinctes :
                </p>

                <div style="margin-left:20px;">
                    <p><strong>1. La Limite Globale du Serveur (<code>max_connections</code>)</strong><br>
                    C'est la capacité totale du serveur MySQL/MariaDB à gérer toutes les connexions simultanées pour tous les clients hébergés sur le même serveur physique. Elle est conçue pour desservir des dizaines, voire des centaines de sites web en même temps.</p>

                    <p><strong>2. La Limite Personnelle de votre Hébergement</strong><br>
                    Sur un hébergement mutualisé, votre compte a un quota limité, généralement entre 15 et 30 connexions simultanées. C’est cette limite que vous atteignez lorsque vous ouvrez plusieurs onglets si le Singleton PDO est désactivé. Cette limite n’est pas visible dans MySQL et ne peut pas être modifiée côté utilisateur.
                    </p>
                </div>
            </div>

            <hr>

            {* ============================= *}
            {* Schéma visuel Singleton vs Multi-connexions  *}
            {* ============================= *}
            <div class="explanation-item">
                <h5>{l s='Schéma explicatif : Singleton vs Multi-connexions' mod='psdpo_connexions'}</h5>
                <div style="border:1px solid #ddd; padding:10px; background:#f9f9f9; font-family:monospace; font-size:0.9em;">
            <pre>
            ╔══════════════════════════════════════╗
            ║           Hébergement mutualisé      ║
            ║   Limite max_user_connections = 20   ║
            ╚══════════════════════════════════════╝

            Mode Multi-connexions (défaut PS9)
            ---------------------------------
            Chaque onglet ouvre une connexion PDO indépendante :
            Onglet 1 → Connexion PDO #1
            Onglet 2 → Connexion PDO #2
            ...
            Onglet 20 → Connexion PDO #20
            Onglet 21 → Connexion PDO #21 → ERREUR Too many connections

            Mode Singleton (module activé)
            -------------------------------
            Tous les onglets partagent **une seule connexion PDO** pour le back-office :
            Onglet 1 → Connexion PDO unique
            Onglet 2 → Connexion PDO unique (réutilisée)
            Onglet 3 → Connexion PDO unique (réutilisée)
            ...
            Onglet 21 → Connexion PDO unique (réutilisée)

            → Le nombre de connexions simultanées est fortement réduit.
            → La limite max_user_connections peut encore être atteinte par d’autres scripts (CRON, imports).
            → Back-office stable même avec plusieurs onglets ouverts.
            </pre>
                </div>
            </div>
        </div>
    </div>
</div>
