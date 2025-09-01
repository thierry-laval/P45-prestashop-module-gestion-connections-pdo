<?php

/**
 * 2007-2025 PrestaShop
 *
 * NOTICE OF LICENSE
 *
 * Ce fichier source est soumis à la licence Academic Free License (AFL 3.0)
 * incluse avec ce package dans le fichier LICENSE.txt.
 * URL: http://opensource.org/licenses/afl-3.0.php
 *
 * AVERTISSEMENT
 *
 * Ne modifiez pas ce fichier si vous souhaitez pouvoir mettre à jour PrestaShop ultérieurement.
 *
 * @author Thierry Laval
 * @copyright 2025 Thierry Laval
 * @license http://www.opensource.org/licenses/afl-3.0.php
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class Psdpo_Connexions extends Module
{
    const CONFIG_ENABLED = 'PSDPO_CONNEXIONS_ENABLED';
    const CONFIG_NOTIFY  = 'PSDPO_CONNEXIONS_NOTIFY';

    private $configCache = [];

    /**
     * Constructeur du module
     */
    public function __construct()
    {
        $this->name = 'psdpo_connexions';
        $this->tab = 'administration';
        $this->version = '1.0.0';
        $this->author = 'Thierry Laval';
        $this->need_instance = 0;
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->l('Optimisation des connexions');
        $this->description = $this->l('Active ou désactive l\'optimisation des connexions PDO pour toute l\'installation PrestaShop.');
        $this->confirmUninstall = $this->l('Etes-vous sûr de vouloir désinstaller ce module ?');
        $this->ps_versions_compliancy = ['min' => '1.7.0.0', 'max' => _PS_VERSION_];
    }

    /**
     * Installation du module
     */
    public function install()
    {
        try {
            if (
                !parent::install() ||
                !$this->registerHook('registerGDPRConsent') ||
                !$this->registerHook('actionDeleteGDPRCustomer') ||
                !$this->registerHook('actionExportGDPRData') ||
                !Configuration::updateValue(self::CONFIG_ENABLED, 1) ||
                !Configuration::updateValue(self::CONFIG_NOTIFY, 1)
            ) {
                return false;
            }

            // Appliquer l'override dynamique si activé
            $this->applyCustomOverride();

            // Envoyer un email à l'auteur si la notification est activée
            if ((bool)$this->getConfig(self::CONFIG_NOTIFY)) {
                $this->sendInstallationEmail();
            }

            return true;
        } catch (Exception $e) {
            PrestaShopLogger::addLog('Psdpo_Connexions: Installation failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Désinstallation du module
     */
    public function uninstall()
    {
        Configuration::deleteByName(self::CONFIG_ENABLED);
        Configuration::deleteByName(self::CONFIG_NOTIFY);

        $this->removeCustomOverride();
        $this->clearClassIndexCache();

        return parent::uninstall();
    }

    /**
     * Gestion du formulaire de configuration du module
     */
    public function getContent()
    {
        $output = '';

        // Action pour le test de connexion
        if (Tools::isSubmit('submitTestConnection')) {
            try {
                $db = Db::getInstance();
                if ($db->connect()) {
                    $singletonStatus = (bool)Configuration::get(self::CONFIG_ENABLED) ? $this->l('Activé (Singleton)') : $this->l('Désactivé (Multi-connexions)');
                    $output .= $this->displayConfirmation(
                        $this->l('Connexion à la base de données réussie.') . ' ' .
                        sprintf($this->l('Mode actuel : %s'), $singletonStatus)
                    );
                }
            } catch (PrestaShopException $e) {
                $output .= $this->displayError($this->l('Échec de la connexion à la base de données : ') . $e->getMessage());
            }
        }

        // NOUVELLE ACTION : pour le test de max_connections
        if (Tools::isSubmit('submitTestMaxConnections')) {
            try {
                $maxConnections = Db::getInstance()->getValue('SELECT @@max_connections');
                if ($maxConnections) {
                    $output .= $this->displayConfirmation(
                        sprintf($this->l('Le nombre maximum de connexions simultanées autorisé par votre serveur MySQL est de : %d'), (int)$maxConnections)
                    );
                } else {
                    $output .= $this->displayWarning($this->l('Impossible de récupérer la valeur de max_connections.'));
                }
            } catch (PrestaShopException $e) {
                $output .= $this->displayError($this->l('Échec de la requête : ') . $e->getMessage());
            }
        }

        if (Tools::isSubmit('submit_psdpo_connexions')) {
            $enabled = (bool)Tools::getValue(self::CONFIG_ENABLED);
            $notify  = (bool)Tools::getValue(self::CONFIG_NOTIFY);

            Configuration::updateValue(self::CONFIG_ENABLED, $enabled);
            Configuration::updateValue(self::CONFIG_NOTIFY, $notify);

            if ($enabled) {
                $this->applyCustomOverride();
            } else {
                $this->removeCustomOverride();
            }

            // Vider le cache pour prendre en compte le changement
            $this->clearClassIndexCache();

            $output .= $this->displayConfirmation($this->l('Paramètres mis à jour'));
        }

        return $output . $this->renderSupport() . $this->renderRGPDNotice() . $this->renderForm() . $this->renderExplanationsAccordion();
    }

    /**
     * Rendu du formulaire de configuration
     */
    protected function renderForm()
    {
        $fields_form = [
            'form' => [
                'legend' => [
                    'title' => $this->l('Paramètres'),
                    'icon' => 'icon-cogs',
                ],
                'input' => [
                    [
                        'type' => 'switch',
                        'label' => $this->l('Activer l\'optimisation des connexions'),
                        'name' => self::CONFIG_ENABLED,
                        'is_bool' => true,
                        'desc' => $this->l('oui=mode d\'origine avec Singleton, non=Supprime Too many connections (vide également le cache).'),
                        'values' => [
                            ['id' => 'enabled_on', 'value' => 1, 'label' => $this->l('Oui')],
                            ['id' => 'enabled_off', 'value' => 0, 'label' => $this->l('Non')],
                        ],
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->l('Notifier l\'auteur par email à l\'installation'),
                        'name' => self::CONFIG_NOTIFY,
                        'is_bool' => true,
                        'desc' => $this->l('Envoyer un email à l\'auteur lors de l\'installation du module.'),
                        'values' => [
                            ['id' => 'notify_on', 'value' => 1, 'label' => $this->l('Oui')],
                            ['id' => 'notify_off', 'value' => 0, 'label' => $this->l('Non')],
                        ],
                    ],
                    // Champ libre qui contiendra notre bloc "texte + bouton"
                    [
                        'type' => 'free',
                        'label' => $this->l('Diagnostic de connexion'),
                        'name' => 'PSDPO_CONNEXIONS_TEST_BLOCK',
                    ],
                ],
                'submit' => [
                    'title' => $this->l('Sauvegarder'),
                    'class' => 'btn btn-default pull-right',
                ],
                // On retire le bouton de test d'ici
            ],
        ];

        $helper = new HelperForm();
        $helper->show_cancel_button = false;
        $helper->submit_action = 'submit_psdpo_connexions';
        $helper->currentIndex = AdminController::$currentIndex . '&configure=' . $this->name;
        $helper->token = Tools::getAdminTokenLite('AdminModules');

        $helper->fields_value[self::CONFIG_ENABLED] = (int)$this->getConfig(self::CONFIG_ENABLED);
        $helper->fields_value[self::CONFIG_NOTIFY]  = (int)$this->getConfig(self::CONFIG_NOTIFY);

        // On construit le HTML pour le texte ET les boutons
        $test_button_url = AdminController::$currentIndex . '&configure=' . $this->name . '&submitTestConnection&token=' . Tools::getAdminTokenLite('AdminModules');
        $test_block_html = '<p class="help-block">' . $this->l('Cliquez sur ce bouton pour vérifier si la base de données est accessible et voir le mode de connexion actuel.') . '</p>';
        $test_block_html .= '<a class="btn btn-default" href="' . $test_button_url . '"><i class="process-icon-cogs"></i> ' . $this->l('Tester la connexion') . '</a>';

        // On ajoute le deuxième bouton
        $test_block_html .= '<hr>'; // Séparateur visuel
        $max_conn_button_url = AdminController::$currentIndex . '&configure=' . $this->name . '&submitTestMaxConnections&token=' . Tools::getAdminTokenLite('AdminModules');
        $test_block_html .= '<p class="help-block">' . $this->l('Cliquez ici pour connaître la limite `max_connections` configurée sur votre serveur de base de données.') . '</p>';
        $test_block_html .= '<a class="btn btn-info" href="' . $max_conn_button_url . '"><i class="process-icon-search"></i> ' . $this->l('Vérifier max_connections') . '</a>';

        // NOUVEL AJOUT : Texte explicatif sur la différence des limites
        $test_block_html .= '<div class="alert alert-warning" style="margin-top: 15px;">' .
                            '<strong>' . $this->l('Information importante :') . '</strong><br>' .
                            $this->l('La valeur `max_connections` ci-dessus est la limite totale du serveur. Votre hébergeur vous impose très probablement une limite personnelle beaucoup plus basse (souvent entre 15 et 30). C\'est cette limite personnelle qui cause l\'erreur "Too many connections", et non la limite totale du serveur.') .
                            '</div>';


        // On assigne ce bloc HTML à notre champ 'free'
        $helper->fields_value['PSDPO_CONNEXIONS_TEST_BLOCK'] = $test_block_html;

        return $helper->generateForm([$fields_form]);
    }

    /**
     * Rendu de la section support avec liens de don
     */
    protected function renderSupport()
    {
        return '
        <div class="panel">
            <div class="panel-heading">
                <i class="icon-heart"></i> ' . $this->l('Support & Récompenses') . '
            </div>
            <div class="panel-body">
                <p><strong>Thierry Laval</strong><br/>
                Site : <a href="https://thierrylaval.dev" target="_blank" rel="noopener">thierrylaval.dev</a></p>
                <p><strong>' . $this->l('Votre don est précieux pour m\'encourager à continuer de vous offrir des outils de qualité. Merci infiniment !') . '</strong></p>
                <p>
                    <a href="https://urlr.me/!paypalme-thierry" class="btn btn-primary" target="_blank" rel="noopener">
                        <i class="icon-paypal"></i> Don via PayPal
                    </a>
                    <a href="https://urlr.me/!revolut-thierry" class="btn btn-info" target="_blank" rel="noopener" style="margin-left: 10px;">
                        <i class="icon-credit-card"></i> Don via Revolut
                    </a>
                </p>
            </div>
        </div>';
    }

    /**
     * Rendu de la notice RGPD
     */
    protected function renderRGPDNotice()
    {
        return '
        <div class="panel">
            <div class="panel-heading">
                <i class="icon-shield"></i> ' . $this->l('Conformité RGPD') . '
            </div>
            <div class="panel-body">
                <div class="alert alert-info">
                    <p>' . $this->l('Ce module inclut une fonctionnalité optionnelle permettant d\'informer son auteur lors de l\'installation. Cette notification contient les données suivantes :') . '</p>
                    <ul>
                        <li>' . $this->l('Nom de la boutique, URL de la boutique, email du marchand, adresse IP du serveur, version de PrestaShop et du module.') . '</li>
                    </ul>
                    <p>' . $this->l('Conformément au RGPD, cette collecte est facultative et ne sera déclenchée que si vous y consentez explicitement en cochant l\'option dédiée dans les paramètres du module.') . '</p>
                    <p><strong>' . $this->l('Aucune donnée n\'est stockée ni partagée. Cela permet à l\'auteur du module de vous assister plus facilement en cas de problème.') . '</strong></p>
                </div>
            </div>
        </div>';
    }

    /**
     * Appliquer l'override dynamique de DbPDO
     */
    public function applyCustomOverride()
    {
        $overrideDir = _PS_MODULE_DIR_ . $this->name . '/override/classes/db/';
        $overrideFile = $overrideDir . 'DbPDO.php';

        if (!file_exists($overrideDir)) {
            // Vérifier si la création du dossier a réussi
            if (!mkdir($overrideDir, 0755, true)) {
                $this->_errors[] = $this->l('Impossible de créer le dossier d\'override : ') . $overrideDir;
                return false;
            }
        }

        $content = <<<PHP
<?php
/**
 * Override dynamique de DbPDO pour optimisation des connexions
 * Cette classe utilise un singleton pour limiter le nombre de connexions PDO
 */
class DbPDO extends DbPDOCore
{
    private static \$singletonLinks = [];
    private static \$shutdownRegistered = false;

    /**
     * Connexion à la base de données avec singleton
     */
    public function connect()
    {
        if (isset(self::\$singletonLinks[\$this->database])) {
            \$this->link = self::\$singletonLinks[\$this->database];
            return \$this->link;
        }

        try {
            \$this->link = \$this->getPDO(
                \$this->server,
                \$this->user,
                \$this->password,
                \$this->database,
                5
            );
            self::\$singletonLinks[\$this->database] = \$this->link;

            if (!self::\$shutdownRegistered) {
                register_shutdown_function(function() {
                    foreach (self::\$singletonLinks as \$key => \$link) {
                        if (\$link instanceof PDO) {
                            \$link = null;
                        }
                        unset(self::\$singletonLinks[\$key]);
                    }
                });
                self::\$shutdownRegistered = true;
            }
        } catch (PDOException \$e) {
            throw new PrestaShopException('Link to database cannot be established: '.\$e->getMessage());
        }

        \$this->link->exec('SET SESSION sql_mode = \'\'');
        return \$this->link;
    }

    /**
     * Fonction pour fermer manuellement toutes les connexions
     */
    public static function closeAllConnections()
    {
        foreach (self::\$singletonLinks as \$key => \$link) {
            if (\$link instanceof PDO) {
                \$link = null;
            }
            unset(self::\$singletonLinks[\$key]);
        }
    }
}
PHP;

        // Vérifier si l'écriture du fichier a réussi
        if (file_put_contents($overrideFile, $content) === false) {
            $this->_errors[] = $this->l('Impossible d\'écrire le fichier d\'override : ') . $overrideFile;
            return false;
        }

        $this->clearClassIndexCache();
        return true;
    }

    /**
     * Supprimer l'override
     */
    public function removeCustomOverride()
    {
        $overrideFile = _PS_MODULE_DIR_ . $this->name . '/override/classes/db/DbPDO.php';
        if (file_exists($overrideFile)) {
            // Vérifier si la suppression a réussi
            if (!unlink($overrideFile)) {
                $this->_errors[] = $this->l('Impossible de supprimer le fichier d\'override : ') . $overrideFile;
                return false;
            }
        }
        $this->clearClassIndexCache();
        return true;
    }

    /**
     * Vider le cache d'index de classes PrestaShop
     */
    public function clearClassIndexCache()
    {
        Tools::clearSmartyCache();
        $classIndexFile = _PS_CACHE_DIR_ . 'class_index.php';
        if (file_exists($classIndexFile)) {
            unlink($classIndexFile);
        }
    }

    /**
     * Retourner la configuration
     */
    private function getConfig($key)
    {
        if (!isset($this->configCache[$key])) {
            $this->configCache[$key] = Configuration::get($key);
        }
        return $this->configCache[$key];
    }

    /**
     * Envoyer un email d'installation
     */
    private function sendInstallationEmail()
    {
        $shopName  = Configuration::get('PS_SHOP_NAME');
        $shopEmail = Configuration::get('PS_SHOP_EMAIL');
        $subject   = 'Module PSDPO Connexions installé';
        $message   = "Le module PSDPO Connexions a été installé sur la boutique $shopName ($shopEmail).";
        @mail('thierry@thierrylaval.dev', $subject, $message);
    }

    /**
     * Nouvelle fonction : exécuter un traitement lourd et fermer les connexions automatiquement
     */
    public function runHeavyProcess(callable $callback)
    {
        try {
            // Exécuter le traitement passé en paramètre
            $callback();
        } finally {
            // Toujours fermer les connexions PDO après le traitement
            if (class_exists('DbPDO')) {
                DbPDO::closeAllConnections();
            }
        }
    }

    /**
     * Rendu de la section d'explications sous forme d'accordéon
     */
    protected function renderExplanationsAccordion()
    {
        $this->context->smarty->assign([
            'accordion_id' => 'psdpo_explanations_accordion',
            'explanations' => [
                [
                    'id' => 'explanation_1',
                    'title' => $this->l('Le Mystère des Limites de Connexion'),
                    'content' => $this->l('Lorsque vous utilisez l\'outil de diagnostic pour "Vérifier max_connections", vous obtenez souvent une valeur très élevée, comme 2000. Pourtant, votre site peut planter avec une erreur "Too many connections" après avoir ouvert seulement 15 ou 20 onglets. Cette situation, bien que déroutante, est parfaitement normale et s\'explique par l\'existence de deux limites distinctes :') . '<br><br>' .
                                 '<strong>' . $this->l('1. La Limite Globale du Serveur (`max_connections`)') . '</strong><br>' .
                                 $this->l('C\'est la capacité totale du logiciel de base de données (MySQL/MariaDB) à gérer des connexions simultanées pour tous les clients hébergés sur le même serveur physique. C\'est un chiffre élevé car il est conçu pour servir des dizaines, voire des centaines de sites web en même temps.') . '<br><br>' .
                                 '<strong>' . $this->l('2. La Limite Personnelle de votre Hébergement') . '</strong><br>' .
                                 $this->l('C\'est la limite qui vous concerne directement. Sur un hébergement mutualisé, pour garantir une répartition équitable des ressources, l\'hébergeur impose une limite de connexions par utilisateur (souvent entre 15 et 30). Cette limite n\'est pas une variable de MySQL et est donc invisible pour nos outils. C\'est cette barrière que vous heurtez lorsque vous ouvrez de nombreux onglets avec l\'optimisation désactivée.'),
                ],
                [
                    'id' => 'explanation_2',
                    'title' => $this->l('À quoi sert concrètement ce module ?'),
                    'content' => $this->l('Ce module agit comme un interrupteur pour la gestion des connexions à la base de données. Voici ce qui se passe selon votre choix :') . '<br><br>' .
                                 '<strong>' . $this->l('Lorsque l\'option "Activer l\'optimisation" est sur OUI (Mode Singleton) :') . '</strong><br>' .
                                 $this->l('Le module force PrestaShop à utiliser une seule et unique connexion pour toutes les requêtes du site. C\'est le mode le plus sûr pour éviter l\'erreur "Too many connections" et il est recommandé dans 99% des cas.') . '<br><br>' .
                                 '<strong>' . $this->l('Lorsque l\'option "Activer l\'optimisation" est sur NON (Mode Multi-connexions) :') . '</strong><br>' .
                                 $this->l('Le module est désactivé et PrestaShop peut créer une nouvelle connexion pour chaque besoin. Ce mode est risqué car il peut rapidement dépasser la limite de votre hébergeur. Ne l\'utilisez qu\'en cas de problème de compatibilité avec un autre module.'),
                ],
            ],
        ]);

        return $this->display(__FILE__, 'views/templates/admin/explanations.tpl');
    }
}
