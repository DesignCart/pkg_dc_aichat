<?php
/**
 * Design Cart AI Chat — settings save and connection tests.
 *
 * @copyright  (C) 2026 Design Cart / Paweł Nosko
 * @license    GNU General Public License version 2 or later
 */

namespace DesignCart\Component\Dcaichat\Administrator\Controller;

\defined('_JEXEC') or die;

use DesignCart\Component\Dcaichat\Administrator\Helper\DcaichatHelper;
use DesignCart\Library\Dcaichat\Ai\AiClient;
use DesignCart\Library\Dcaichat\Settings\Settings;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;

class SettingsController extends BaseController
{
    public function apply(): void
    {
        $this->persist(true);
    }

    public function save(): void
    {
        $this->persist(false);
    }

    public function savejson(): void
    {
        $this->checkToken();
        $this->authoriseOrFail();

        $params = $this->postedParams();

        if ($params === null) {
            $this->json(['ok' => false, 'success' => false, 'message' => Text::_('COM_DCAICHAT_ERROR_SAVE')]);
        }

        $model = $this->getModel('Settings');
        $model->saveParams($params);

        $this->json([
            'ok'      => true,
            'success' => true,
            'message' => Text::_('COM_DCAICHAT_SAVE_SUCCESS'),
        ]);
    }

    private function persist(bool $apply): void
    {
        $this->checkToken();
        $this->authoriseOrFail();

        $params = $this->postedParams();

        if ($params === null) {
            $this->setRedirect(DcaichatHelper::settingsUrl(), Text::_('COM_DCAICHAT_ERROR_SAVE'), 'error');
            return;
        }

        $model = $this->getModel('Settings');
        $model->saveParams($params);

        $this->setRedirect(
            $apply ? DcaichatHelper::settingsUrl() : DcaichatHelper::dashboardUrl(),
            Text::_('COM_DCAICHAT_SAVE_SUCCESS'),
            'message'
        );
    }

    private function postedParams(): ?array
    {
        $raw  = (array) $this->input->get('jform', [], 'array');
        $data = $this->getSettingsForm()->filter($raw);

        if (!is_array($data) || !isset($data['params']) || !is_array($data['params'])) {
            return null;
        }

        // Dynamic per-language contact page fields are not part of config.xml,
        // so merge them back after filtering.
        if (isset($raw['params']['contact_pages']) && is_array($raw['params']['contact_pages'])) {
            $data['params']['contact_pages'] = $this->sanitiseContactPages($raw['params']['contact_pages']);
        }

        return $data['params'];
    }

    public function testchat(): void
    {
        $this->test('chat');
    }

    public function testembedding(): void
    {
        $this->test('embedding');
    }

    public function testjson(): void
    {
        $this->checkToken();
        $this->authoriseOrFail();

        if (!DcaichatHelper::boot()) {
            $this->json(['ok' => false, 'success' => false, 'message' => Text::_('COM_DCAICHAT_ERROR_LIBRARY')]);
        }

        $kind   = (string) $this->input->post->getCmd('kind', 'chat');
        $result = $this->runConnectionTest($kind);

        $this->json(['ok' => true] + $result);
    }

    private function test(string $kind): void
    {
        $this->checkToken();
        $this->authoriseOrFail();

        if (!DcaichatHelper::boot()) {
            $this->setRedirect(DcaichatHelper::settingsUrl(), Text::_('COM_DCAICHAT_ERROR_LIBRARY'), 'error');
            return;
        }

        $result = $this->runConnectionTest($kind);

        $this->app->enqueueMessage(
            $result['message'],
            $result['success'] ? 'message' : 'error'
        );

        $this->setRedirect(Route::_('index.php?option=com_dcaichat&view=settings', false));
    }

    /**
     * Tests the API connection using the values currently present in the form
     * (not yet saved), so the user can verify a key before applying.
     *
     * @return array{success:bool,kind:string,message:string,detail:string}
     */
    private function runConnectionTest(string $kind): array
    {
        $data = (array) $this->input->get('jform', [], 'array');
        $form = $this->getSettingsForm();
        $data = $form->filter($data);
        $params = is_array($data['params'] ?? null) ? $data['params'] : [];

        $settings = new Settings($params);
        $client   = new AiClient();

        if ($kind === 'embedding') {
            $ok     = $client->testEmbeddings($settings->embeddingConfig());
            $okMsg  = Text::_('COM_DCAICHAT_TEST_EMBEDDING_OK');
            $errMsg = Text::_('COM_DCAICHAT_TEST_EMBEDDING_FAIL');
        } else {
            $ok     = $client->testChat($settings->chatConfig());
            $okMsg  = Text::_('COM_DCAICHAT_TEST_CHAT_OK');
            $errMsg = Text::_('COM_DCAICHAT_TEST_CHAT_FAIL');
        }

        $detail = $ok ? '' : (string) $client->lastError();

        return [
            'success' => (bool) $ok,
            'kind'    => $kind === 'embedding' ? 'embedding' : 'chat',
            'message' => $ok ? $okMsg : $errMsg,
            'detail'  => $detail,
        ];
    }

    private function json(array $payload): never
    {
        $app = Factory::getApplication();

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        $app->setHeader('Content-Type', 'application/json; charset=utf-8', true);
        $app->sendHeaders();

        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
        $app->close();
    }

    private function sanitiseContactPages(array $pages): array
    {
        $clean = [];

        foreach ($pages as $language => $id) {
            $language = preg_replace('/[^a-z0-9_\-*]/i', '', (string) $language);
            $id       = (int) $id;

            if ($language !== '' && $id > 0) {
                $clean[$language] = $id;
            }
        }

        return $clean;
    }

    private function authoriseOrFail(): void
    {
        $identity = Factory::getApplication()->getIdentity();

        if (!$identity->authorise('core.options', 'com_dcaichat') && !$identity->authorise('core.admin', 'com_dcaichat')) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
    }

    private function getSettingsForm(): \Joomla\CMS\Form\Form
    {
        $model = $this->getModel('Settings');

        return $model->getForm();
    }
}
