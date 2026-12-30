<?php

/**
 * Automatio for Matomo
 *
 * @link    https://github.com/automatio-co/matomo-automatio
 * @license MIT
 */

namespace Piwik\Plugins\AutomatioResearch;

use Piwik\Piwik;
use Piwik\Settings\FieldConfig;
use Piwik\Settings\Setting;

/**
 * Administration > System > General settings > AutomatioResearch. Only a super user can open it.
 */
class SystemSettings extends \Piwik\Settings\Plugin\SystemSettings
{
    public const SUPER_USERS = 'superuser';
    public const ADMINS = 'admin';
    public const EVERYONE = 'view';

    /** @var Setting */
    public $apiKey;

    /** @var Setting */
    public $who;

    protected function init()
    {
        $this->apiKey = $this->makeSetting('apiKey', '', FieldConfig::TYPE_STRING, function (FieldConfig $field) {
            $field->title = Piwik::translate('AutomatioResearch_ApiKey');
            $field->uiControl = FieldConfig::UI_CONTROL_PASSWORD;
            $field->description = Piwik::translate('AutomatioResearch_ApiKeyHelp');
            $field->uiControlAttributes = ['autocomplete' => 'off'];
            $field->transform = function ($value) {
                return trim((string) $value);
            };
        });

        $this->who = $this->makeSetting('who', self::ADMINS, FieldConfig::TYPE_STRING, function (FieldConfig $field) {
            $field->title = Piwik::translate('AutomatioResearch_Who');
            $field->uiControl = FieldConfig::UI_CONTROL_SINGLE_SELECT;
            $field->description = Piwik::translate('AutomatioResearch_WhoHelp');
            $field->availableValues = [
                self::SUPER_USERS => Piwik::translate('AutomatioResearch_WhoSuperUsers'),
                self::ADMINS => Piwik::translate('AutomatioResearch_WhoAdmins'),
                self::EVERYONE => Piwik::translate('AutomatioResearch_WhoEveryone'),
            ];
        });
    }

    /** Whether the signed-in person may use the research page. */
    public function mayUse(): bool
    {
        if (Piwik::isUserIsAnonymous()) {
            return false;
        }
        switch ($this->who->getValue()) {
            case self::EVERYONE:
                return Piwik::isUserHasSomeViewAccess();
            case self::ADMINS:
                return Piwik::isUserHasSomeAdminAccess();
            default:
                return Piwik::hasUserSuperUserAccess();
        }
    }
}
