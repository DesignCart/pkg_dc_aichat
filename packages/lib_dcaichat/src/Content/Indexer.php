<?php
/**
 * Design Cart AI Chat — article vectorisation.
 *
 * @copyright  (C) 2026 Design Cart / Paweł Nosko
 * @license    GNU General Public License version 2 or later
 */

namespace DesignCart\Library\Dcaichat\Content;

defined('_JEXEC') or die;

use DesignCart\Library\Dcaichat\Ai\AiClient;
use DesignCart\Library\Dcaichat\Integrations\Dcmagic\DcmagicOffers;
use DesignCart\Library\Dcaichat\Settings\Settings;

/**
 * Builds and stores a semantic vector for one Joomla article. This class is
 * deliberately isolated so it can be reused by the admin screen, the auto
 * vectorisation plugin and future CLI tools.
 */
final class Indexer
{
    private ArticleRepository $articles;

    private DocumentBuilder $documents;

    private VectorStore $vectors;

    private AiClient $ai;

    private Settings $settings;

    private DcmagicOffers $dcmagic;

    public function __construct(
        ?ArticleRepository $articles = null,
        ?DocumentBuilder $documents = null,
        ?VectorStore $vectors = null,
        ?AiClient $ai = null,
        ?Settings $settings = null,
        ?DcmagicOffers $dcmagic = null
    ) {
        $this->articles  = $articles ?? new ArticleRepository();
        $this->documents = $documents ?? new DocumentBuilder();
        $this->vectors   = $vectors ?? new VectorStore();
        $this->ai        = $ai ?? new AiClient();
        $this->settings  = $settings ?? new Settings();
        $this->dcmagic   = $dcmagic ?? new DcmagicOffers();
    }

    /**
     * @return array{ok:bool,error:string,message:string,article_id:int,source:string,key:string,dims:int,model:string,modified:string}
     */
    public function vectorize(int $articleId): array
    {
        $article = $this->articles->find($articleId);

        if (!$article) {
            return $this->failure('no_article', ['article_id' => $articleId]);
        }

        $maxChars = (int) $this->settings->get('vector_max_chars', 6000);
        $document = $this->documents->build($article, $maxChars);

        if ($document === '') {
            return $this->failure('no_content', ['article_id' => $articleId]);
        }

        return $this->store(
            'article',
            (string) $articleId,
            $articleId,
            $document,
            $this->documents->language($article),
            $this->documents->sourceModified($article)
        );
    }

    /**
     * Vectorises one com_dcmagic offer page.
     *
     * @return array{ok:bool,error:string,message:string,article_id:int,source:string,key:string,dims:int,model:string,modified:string}
     */
    public function vectorizeOffer(string $key): array
    {
        if (!$this->dcmagic->isAvailable()) {
            return $this->failure('no_offer', ['source' => 'dcmagic', 'key' => $key]);
        }

        $offer = $this->dcmagic->get($key);

        if (!$offer) {
            return $this->failure('no_offer', ['source' => 'dcmagic', 'key' => $key]);
        }

        $maxChars = (int) $this->settings->get('vector_max_chars', 6000);
        $document = trim((string) $offer['title'] . "\n" . (string) $offer['document']);
        $document = \DesignCart\Library\Dcaichat\Support\Text::truncate($document, $maxChars);

        if (trim($document) === '') {
            return $this->failure('no_content', ['source' => 'dcmagic', 'key' => $key]);
        }

        return $this->store('dcmagic', $key, 0, $document, (string) $offer['lang'], (string) $offer['modified']);
    }

    private function store(string $source, string $key, int $articleId, string $document, string $lang, string $modified): array
    {
        $out = $this->failure('', [
            'article_id' => $articleId,
            'source'     => $source,
            'key'        => $key,
        ]);

        $config = $this->settings->embeddingConfig();
        $prefix = trim((string) $config['prefix']);
        $input  = ($prefix !== '' ? $prefix . ' ' : '') . $document;
        $vector = $this->ai->embeddings($config, $input, ['timeout' => 60]);

        if (!is_array($vector) || $vector === []) {
            $out['error']   = $this->mapError($this->ai->lastError());
            $out['message'] = $this->ai->lastError();
            return $out;
        }

        $saved = $this->vectors->save([
            'article_id'      => $articleId,
            'source'          => $source,
            'source_key'      => $key,
            'lang'            => $lang !== '' ? $lang : '*',
            'provider'        => (string) $config['provider'],
            'model'           => (string) $config['model'],
            'dims'            => count($vector),
            'vector'          => json_encode($vector, JSON_UNESCAPED_UNICODE),
            'checksum'        => md5($document),
            'source_modified' => $modified,
            'status'          => 'ok',
            'error'           => '',
        ]);

        if (!$saved) {
            $out['error'] = 'save';
            return $out;
        }

        $out['ok']       = true;
        $out['dims']     = count($vector);
        $out['model']    = (string) $config['model'];
        $out['modified'] = $modified;

        return $out;
    }

    private function failure(string $error, array $extra = []): array
    {
        return array_merge([
            'ok'         => false,
            'error'      => $error,
            'message'    => '',
            'article_id' => 0,
            'source'     => 'article',
            'key'        => '',
            'dims'       => 0,
            'model'      => '',
            'modified'   => '',
        ], $extra);
    }

    public function remove(int $articleId): void
    {
        $this->vectors->delete('article', (string) $articleId);
    }

    public function removeOffer(string $key): void
    {
        $this->vectors->delete('dcmagic', $key);
    }

    public function isStale(?object $vector, object $article): bool
    {
        if (!$vector) {
            return true;
        }

        $modified = $this->documents->sourceModified($article);

        if ((string) $vector->source_modified !== '' && $modified !== '' && $vector->source_modified < $modified) {
            return true;
        }

        return false;
    }

    public function settings(): Settings
    {
        return $this->settings;
    }

    private function mapError(string $error): string
    {
        return match (true) {
            $error === 'missing_key'            => 'missing_key',
            $error === 'unsupported_embeddings' => 'unsupported_embeddings',
            $error === 'bad_endpoint'           => 'bad_endpoint',
            $error === 'bad_model'              => 'bad_model',
            $error === 'empty'                  => 'empty',
            default                             => 'api',
        };
    }
}
