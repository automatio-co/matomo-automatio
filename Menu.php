<?php

/**
 * Automatio for Matomo
 *
 * @link    https://github.com/automatio-co/matomo-automatio
 * @license MIT
 */

namespace Piwik\Plugins\AutomatioResearch;

use Piwik\Container\StaticContainer;
use Piwik\Menu\MenuTop;
use Piwik\Piwik;

class Menu extends \Piwik\Plugin\Menu
{
    public function configureTopMenu(MenuTop $menu)
    {
        if (StaticContainer::get(SystemSettings::class)->mayUse()) {
            $menu->addItem('AutomatioResearch_Research', null, $this->urlForAction('index'), 60, Piwik::translate('AutomatioResearch_Intro'));
        }
    }
}
