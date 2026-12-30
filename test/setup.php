<?php
// Installs Matomo without its web installer and adds people, a website and visits.
// php setup.php <matomo folder> <mysql port> <database>
[, $root, $port, $database] = $argv;
$plugins = '';
foreach (parse_ini_file("$root/config/global.ini.php", true, INI_SCANNER_RAW)['Plugins']['Plugins'] as $plugin) {
    $plugins .= "Plugins[] = \"$plugin\"\n";
}
file_put_contents("$root/config/config.ini.php", <<<INI
; <?php exit; ?> DO NOT REMOVE THIS LINE
[database]
host = "127.0.0.1"
port = $port
username = "root"
password = ""
dbname = "$database"
tables_prefix = "matomo_"
charset = "utf8mb4"
[General]
salt = "only-for-the-test-0123456789"
enable_trusted_host_check = 0
[Plugins]
$plugins
INI);
define('PIWIK_DOCUMENT_ROOT', $root);
define('PIWIK_USER_PATH', $root);
define('PIWIK_INCLUDE_PATH', $root);
define('PIWIK_ENABLE_DISPATCH', false);
define('PIWIK_ENABLE_ERROR_HANDLER', false);
define('PIWIK_ENABLE_SESSION_START', false);
require "$root/core/bootstrap.php";
(new Piwik\Application\Environment(null))->init();
Piwik\DbHelper::createTables();
Piwik\DbHelper::createAnonymousUser();
Piwik\DbHelper::recordInstallVersion();
new Piwik\Updater();
Piwik\Updater::recordComponentSuccessfullyUpdated('core', Piwik\Version::VERSION);
Piwik\Access::doAsSuperUser(function () {
    $manager = Piwik\Plugin\Manager::getInstance();
    $manager->loadPlugins(Piwik\Config::getInstance()->Plugins['Plugins']);
    $manager->installLoadedPlugins();
    // The columns of the visit tables belong to the updates of the plugins.
    $updater = new Piwik\Updater();
    $updater->updateComponents($updater->getComponentUpdates());
    $manager->activatePlugin('AutomatioResearch');
    $users = Piwik\Plugins\UsersManager\API::getInstance();
    $site = Piwik\Plugins\SitesManager\API::getInstance()->addSite('Example shop', ['https://shop.example.org']);
    foreach (['boss', 'admin', 'reader'] as $name) {
        $users->addUser($name, 'Test-password-1', "$name@example.org");
    }
    (new Piwik\Plugins\UsersManager\UserUpdater())->setSuperUserAccessWithoutCurrentPassword('boss', true);
    $users->setUserAccess('admin', 'admin', $site);
    $users->setUserAccess('reader', 'view', $site);
});
echo 'Matomo ', Piwik\Version::VERSION, " is ready.\n";
