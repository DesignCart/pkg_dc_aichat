<?php
/**
 * Design Cart AI Chat — vectorisation endpoint.
 *
 * @copyright  (C) 2026 Design Cart / Paweł Nosko
 * @license    GNU General Public License version 2 or later
 */

namespace DesignCart\Component\Dcaichat\Administrator\Controller;

\defined('_JEXEC') or die;

use DesignCart\Component\Dcaichat\Administrator\Helper\DcaichatHelper;
use DesignCart\Library\Dcaichat\Content\Indexer;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Session\Session;

class VectorController extends BaseController
{
    public function vectorize(): void
    {
        $app = Factory::getApplication();

        if (!Session::checkToken('post')) {
            $this->json(['ok' => false, 'error' => 'token', 'message' => Text::_('JINVALID_TOKEN')]);
        }

        if (!$app->getIdentity()->authorise('core.edit', 'com_dcaichat')) {
            $this->json(['ok' => false, 'error' => 'forbidden', 'message' => Text::_('JERROR_ALERTNOAUTHOR')]);
        }

        if (!DcaichatHelper::boot()) {
            $this->json(['ok' => false, 'error' => 'library', 'message' => Text::_('COM_DCAICHAT_ERROR_LIBRARY')]);
        }

        $source    = (string) $app->getInput()->post->getCmd('source', 'article');
        $key       = (string) $app->getInput()->post->getString('key', '');
        $articleId = $app->getInput()->post->getInt('article_id', 0);

        if ($source === 'article' && $key === '' && $articleId > 0) {
            $key = (string) $articleId;
        }

        if ($key === '') {
            $this->json(['ok' => false, 'error' => 'no_article', 'message' => Text::_('COM_DCAICHAT_ERROR_NO_ARTICLE')]);
        }

        $indexer = new Indexer();
        $result  = $source === 'dcmagic'
            ? $indexer->vectorizeOffer($key)
            : $indexer->vectorize((int) $key);

        if (empty($result['ok'])) {
            $this->json([
                'ok'      => false,
                'error'   => (string) ($result['error'] ?? 'error'),
                'message' => $this->message((string) ($result['error'] ?? 'error'), (string) ($result['message'] ?? '')),
            ]);
        }

        $this->json([
            'ok'         => true,
            'source'     => (string) ($result['source'] ?? $source),
            'key'        => (string) ($result['key'] ?? $key),
            'article_id' => (int) ($result['article_id'] ?? $articleId),
            'dims'       => (int) ($result['dims'] ?? 0),
            'model'      => (string) ($result['model'] ?? ''),
            'message'    => Text::_('COM_DCAICHAT_VECTORIZE_SUCCESS'),
        ]);
    }

    private function message(string $error, string $detail = ''): string
    {
        $message = match ($error) {
            'missing_key'            => Text::_('COM_DCAICHAT_ERROR_MISSING_KEY'),
            'unsupported_embeddings' => Text::_('COM_DCAICHAT_ERROR_UNSUPPORTED_EMBEDDINGS'),
            'bad_endpoint'           => Text::_('COM_DCAICHAT_ERROR_BAD_ENDPOINT'),
            'bad_model'              => Text::_('COM_DCAICHAT_ERROR_BAD_MODEL'),
            'no_content'             => Text::_('COM_DCAICHAT_ERROR_NO_CONTENT'),
            'no_article'             => Text::_('COM_DCAICHAT_ERROR_NO_ARTICLE'),
            'no_offer'               => Text::_('COM_DCAICHAT_ERROR_NO_OFFER'),
            default                  => Text::_('COM_DCAICHAT_ERROR_VECTORIZE'),
        };

        if ($detail !== '' && !in_array($error, ['missing_key', 'unsupported_embeddings'], true)) {
            $message .= ' ' . $detail;
        }

        return $message;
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
}
