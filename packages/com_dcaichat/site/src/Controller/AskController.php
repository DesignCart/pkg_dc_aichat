<?php
/**
 * Design Cart AI Chat — public JSON endpoint (task=ask.ask).
 *
 * @copyright  (C) 2026 Design Cart / Paweł Nosko
 * @license    GNU General Public License version 2 or later
 */

namespace DesignCart\Component\Dcaichat\Site\Controller;

\defined('_JEXEC') or die;

$dcaichatBootstrap = JPATH_LIBRARIES . '/dcaichat/bootstrap.php';

if (is_file($dcaichatBootstrap)) {
    require_once $dcaichatBootstrap;
}

use DesignCart\Library\Dcaichat\Chat\ChatService;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Language\Text;

class AskController extends BaseController
{
    /**
     * Returns a fresh CSRF token for the current session. The widget calls this
     * right before asking, because cached front-end pages can contain a token
     * generated for an older session.
     */
    public function token(): void
    {
        $this->json([
            'ok'    => true,
            'token' => (string) Session::getFormToken(),
        ]);
    }

    public function ask(): void
    {
        $app   = Factory::getApplication();
        $input = $app->getInput();

        if (!Session::checkToken('post')) {
            $this->json(['ok' => false, 'error' => 'token']);
        }

        $question = $input->post->getString('q', '');
        $language = $input->post->getString('lang', (string) Factory::getLanguage()->getTag());
        $question = trim(preg_replace('/\s+/u', ' ', $question) ?? $question);

        if ($question === '') {
            $this->json(['ok' => false, 'error' => 'no_question']);
        }

        if (function_exists('mb_strlen') && mb_strlen($question, 'UTF-8') > 400) {
            $this->json(['ok' => false, 'error' => 'long']);
        }

        $session      = (string) Factory::getSession()->getId();
        $conversation = (string) $input->post->getString('conversation', '');
        $conversation = substr(preg_replace('/[^a-zA-Z0-9._-]/', '', $conversation), 0, 64);

        try {
            $service = new ChatService();
            $result  = $service->ask($question, [
                'lang'         => $language,
                'session'      => $session,
                'conversation' => $conversation,
                'ip'           => (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            ]);
        } catch (\Throwable $e) {
            error_log('[DCAICHAT] ' . get_class($e) . ': ' . $e->getMessage()
                . ' in ' . $e->getFile() . ':' . $e->getLine() . "\n" . $e->getTraceAsString());
            $result = ['ok' => false, 'error' => 'error'];
        }

        if (empty($result['ok'])) {
            $error = (string) ($result['error'] ?? 'error');

            if (!in_array($error, ['busy', 'token', 'long', 'no_question', 'disabled', 'unavailable'], true)) {
                $error = 'unavailable';
            }

            $this->json(['ok' => false, 'error' => $error]);
        }

        $sources = [];

        foreach ((array) ($result['sources'] ?? []) as $source) {
            $title = trim((string) ($source['title'] ?? ''));
            $url   = trim((string) ($source['url'] ?? ''));

            if ($title === '' && $url === '') {
                continue;
            }

            $sources[] = [
                'title' => $title,
                'url'   => $url,
                'image' => trim((string) ($source['image'] ?? '')),
            ];
        }

        $contact = null;

        if (!empty($result['contact']) && is_array($result['contact'])) {
            $details = [];

            foreach ((array) ($result['contact']['details'] ?? []) as $detail) {
                $label = trim((string) ($detail['label'] ?? ''));
                $value = trim((string) ($detail['value'] ?? ''));

                if ($label === '' || $value === '') {
                    continue;
                }

                $details[] = [
                    'label' => $label,
                    'value' => $value,
                    'href'  => trim((string) ($detail['href'] ?? '')),
                ];
            }

            $contact = [
                'title'        => trim((string) ($result['contact']['title'] ?? '')),
                'url'          => trim((string) ($result['contact']['url'] ?? '')),
                'source_title' => trim((string) ($result['contact']['source_title'] ?? '')),
                'details'      => $details,
            ];
        }

        $this->json([
            'ok'          => true,
            'answer'      => (string) ($result['answer'] ?? ''),
            'unknown'     => !empty($result['unknown']),
            'sources'     => $sources,
            'contact'     => $contact,
            'cached'      => !empty($result['cached']),
            'duration_ms' => (int) ($result['duration_ms'] ?? 0),
        ]);
    }

    /**
     * @param array $payload
     */
    private function json(array $payload): never
    {
        $app = Factory::getApplication();

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        $app->setHeader('Content-Type', 'application/json; charset=utf-8', true);
        $app->setHeader('X-Robots-Tag', 'noindex', true);
        $app->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0', true);
        $app->sendHeaders();

        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
        $app->close();
    }
}
