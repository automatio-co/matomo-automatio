<?php

/**
 * Automatio for Matomo
 *
 * @link    https://github.com/automatio-co/matomo-automatio
 * @license MIT
 */

namespace Piwik\Plugins\AutomatioResearch;

require_once __DIR__ . '/client/autoload.php';

class AutomatioResearch extends \Piwik\Plugin
{
    public function registerEvents()
    {
        return [
            'AssetManager.getJavaScriptFiles' => 'getJsFiles',
            'AssetManager.getStylesheetFiles' => 'getStylesheetFiles',
        ];
    }

    public function requiresInternetConnection()
    {
        return true;
    }

    public function getJsFiles(&$files)
    {
        $files[] = 'plugins/AutomatioResearch/client/resources/desk.js';
        $files[] = 'plugins/AutomatioResearch/javascripts/research.js';
    }

    public function getStylesheetFiles(&$files)
    {
        $files[] = 'plugins/AutomatioResearch/client/resources/desk.css';
        $files[] = 'plugins/AutomatioResearch/stylesheets/research.less';
    }
}
