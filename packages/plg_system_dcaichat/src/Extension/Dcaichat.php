<?php
/**
 * Design Cart AI Chat — system plugin.
 *
 * Injects the floating popup widget, loads shared assets and keeps article
 * vectors in sync when the "automatic vectorisation" option is enabled.
 *
 * @copyright  (C) 2026 Design Cart / Paweł Nosko
 * @license    GNU General Public License version 2 or later
 */

namespace DesignCart\Plugin\System\Dcaichat\Extension;

\defined('_JEXEC') or die;

use DesignCart\Library\Dcaichat\Chat\WidgetConfig;
use DesignCart\Library\Dcaichat\Chat\WidgetRenderer;
use DesignCart\Library\Dcaichat\Content\Indexer;
use DesignCart\Library\Dcaichat\Settings\Settings;
use DesignCart\Library\Dcaichat\Support\FrontAssets;
use Joomla\CMS\Event\Application\AfterRenderEvent;
use Joomla\CMS\Event\Application\BeforeCompileHeadEvent;
use Joomla\CMS\Event\Model\AfterDeleteEvent;
use Joomla\CMS\Event\Model\AfterSaveEvent;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Event\SubscriberInterface;

final class Dcaichat extends CMSPlugin implements SubscriberInterface
{
    protected $autoloadLanguage = true;

    private bool $assetsRegistered = false;

    private bool $injected = false;

    public static function getSubscribedEvents(): array
    {
        return [
            'onBeforeCompileHead' => 'onBeforeCompileHead',
            'onAfterRender'       => 'onAfterRender',
            'onContentAfterSave'  => 'onContentAfterSave',
            'onContentAfterDelete'=> 'onContentAfterDelete',
        ];
    }

    public function onBeforeCompileHead(BeforeCompileHeadEvent $event): void
    {
        if (!$this->isActivePage() || !$this->bootLibrary()) {
            return;
        }

        FrontAssets::register();
        $this->assetsRegistered = true;
    }

    public function onAfterRender(AfterRenderEvent $event): void
    {
        if ($this->injected || !$this->isActivePage() || (int) $this->params->get('enabled', 1) !== 1) {
            return;
        }

        if (!$this->bootLibrary()) {
            return;
        }

        $app = $this->getApplication();

        if (!$app->getDocument() || $app->getDocument()->getType() !== 'html') {
            return;
        }

        $body = $app->getBody();

        if (!is_string($body) || stripos($body, '</body>') === false) {
            return;
        }

        if (!$this->assetsRegistered) {
            FrontAssets::register();
        }

        $builder = new WidgetConfig();
        $config  = $builder->build($this->params, 'plugin');
        $html    = (new WidgetRenderer())->popup($config, $builder->cssVariables($config));

        $app->setBody(preg_replace('#</body>#i', $html . '</body>', $body, 1));
        $this->injected = true;
    }

    public function onContentAfterSave(AfterSaveEvent $event): void
    {
        $context = (string) $event->getContext();

        if ($context !== 'com_content.article' || !$this->bootLibrary()) {
            return;
        }

        try {
            $settings = new Settings();

            if (!$settings->autoVectorize()) {
                return;
            }

            $article = $event->getItem();
            $id      = (int) ($article->id ?? 0);

            if ($id < 1) {
                return;
            }

            $indexer = new Indexer(null, null, null, null, $settings);

            if ((int) ($article->state ?? 1) !== 1) {
                $indexer->remove($id);
                return;
            }

            $indexer->vectorize($id);
        } catch (\Throwable $e) {
            // Saving an article must never fail because of vectorisation.
        }
    }

    public function onContentAfterDelete(AfterDeleteEvent $event): void
    {
        if ((string) $event->getContext() !== 'com_content.article' || !$this->bootLibrary()) {
            return;
        }

        try {
            $article = $event->getItem();
            $id      = (int) ($article->id ?? 0);

            if ($id > 0) {
                (new Indexer())->remove($id);
            }
        } catch (\Throwable $e) {
            // Ignore.
        }
    }

    private function isActivePage(): bool
    {
        $app = $this->getApplication();

        if (!$app || !$app->isClient('site')) {
            return false;
        }

        if ((int) $this->params->get('enabled', 1) !== 1) {
            return false;
        }

        $option = (string) $app->getInput()->getCmd('option', '');

        return $option !== 'com_dcaichat';
    }

    private function bootLibrary(): bool
    {
        $bootstrap = JPATH_LIBRARIES . '/dcaichat/bootstrap.php';

        if (!is_file($bootstrap)) {
            return false;
        }

        require_once $bootstrap;

        return function_exists('dcaichat_library') && dcaichat_library();
    }
}
