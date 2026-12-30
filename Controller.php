<?php

/**
 * Automatio for Matomo
 *
 * @link    https://github.com/automatio-co/matomo-automatio
 * @license MIT
 */

namespace Piwik\Plugins\AutomatioResearch;

use Automatio\Client;
use Automatio\Desk;
use Piwik\API\Request as ApiRequest;
use Piwik\Common;
use Piwik\DataTable;
use Piwik\Nonce;
use Piwik\Piwik;
use Piwik\Plugin\ControllerAdmin;
use Piwik\View;

class Controller extends ControllerAdmin
{
    private const NONCE = 'AutomatioResearch.desk';

    /** @var SystemSettings */
    private $settings;

    public function __construct(SystemSettings $settings)
    {
        $this->settings = $settings;
        parent::__construct();
    }

    public function index()
    {
        $this->checkAccess();

        $view = new View('@AutomatioResearch/index');
        $this->setBasicVariablesView($view);
        $view->hasKey = $this->settings->apiKey->getValue() !== '';
        $view->isSuperUser = Piwik::hasUserSuperUserAccess();
        $view->fields = json_encode(['nonce' => Nonce::getNonce(self::NONCE, 86400)]);
        $view->pages = $this->labels('Actions.getPageUrls', ['flat' => 1], 'url');
        $view->websites = $this->labels('Referrers.getWebsites', [], null);
        return $view->render();
    }

    /**
     * Answers the panel. The browser asks again every few seconds, no request waits for a task.
     */
    public function desk()
    {
        $this->checkAccess();
        Common::sendHeader('Content-Type: application/json; charset=utf-8');
        Common::sendHeader('Cache-Control: no-store');

        $nonce = isset($_POST['nonce']) && is_string($_POST['nonce']) ? $_POST['nonce'] : '';
        if (Nonce::verifyNonceWithErrorMessage(self::NONCE, $nonce) !== '') {
            Common::sendResponseCode(400);
            return $this->refuse('AutomatioResearch_Expired');
        }

        $key = $this->settings->apiKey->getValue();
        if ($key === '') {
            return $this->refuse('AutomatioResearch_NoKey');
        }

        $desk = new Desk(new Client($key, null, 'matomo'), $key, Piwik::getCurrentUserLogin());
        return json_encode($desk->handle($_POST));
    }

    private function checkAccess(): void
    {
        if (!$this->settings->mayUse()) {
            Piwik::checkUserHasSomeViewAccess();
            throw new \Piwik\NoAccessException(Piwik::translate('AutomatioResearch_NoAccess'));
        }
    }

    private function refuse(string $message): string
    {
        return json_encode(['ok' => false, 'again' => false, 'message' => Piwik::translate($message)]);
    }

    /**
     * The five entries of a report with the most visits of the last seven days.
     *
     * @return string[]
     */
    private function labels(string $method, array $parameters, ?string $metadata): array
    {
        $idSite = Common::getRequestVar('idSite', 0, 'int');
        if ($idSite < 1 || !Piwik::isUserHasViewAccess($idSite)) {
            return [];
        }
        try {
            $table = ApiRequest::processRequest($method, $parameters + [
                'idSite' => $idSite,
                'period' => 'range',
                'date' => 'last7',
                'filter_limit' => 5,
                'segment' => '',
            ], []);
        } catch (\Exception $e) {
            // The report is only a shortcut: without it the page still works.
            return [];
        }
        $labels = [];
        if ($table instanceof DataTable) {
            foreach ($table->getRowsWithoutSummaryRow() as $row) {
                $label = $metadata === null ? $row->getColumn('label') : $row->getMetadata($metadata);
                if (is_string($label) && $label !== '') {
                    $labels[] = $label;
                }
            }
        }
        return $labels;
    }
}
