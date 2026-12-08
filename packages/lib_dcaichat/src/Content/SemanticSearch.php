<?php
/**
 * Design Cart AI Chat — cosine search over article vectors.
 *
 * @copyright  (C) 2026 Design Cart / Paweł Nosko
 * @license    GNU General Public License version 2 or later
 */

namespace DesignCart\Library\Dcaichat\Content;

defined('_JEXEC') or die;

use DesignCart\Library\Dcaichat\Ai\AiClient;
use DesignCart\Library\Dcaichat\Integrations\Dcmagic\DcmagicOffers;
use DesignCart\Library\Dcaichat\Settings\Settings;
use DesignCart\Library\Dcaichat\Support\Text;

final class SemanticSearch
{
    private AiClient $ai;

    private VectorStore $vectors;

    private ArticleRepository $articles;

    private DocumentBuilder $documents;

    private Settings $settings;

    private DcmagicOffers $dcmagic;

    public function __construct(
        ?AiClient $ai = null,
        ?VectorStore $vectors = null,
        ?ArticleRepository $articles = null,
        ?DocumentBuilder $documents = null,
        ?Settings $settings = null,
        ?DcmagicOffers $dcmagic = null
    ) {
        $this->ai        = $ai ?? new AiClient();
        $this->vectors   = $vectors ?? new VectorStore();
        $this->articles  = $articles ?? new ArticleRepository();
        $this->documents = $documents ?? new DocumentBuilder();
        $this->settings  = $settings ?? new Settings();
        $this->dcmagic   = $dcmagic ?? new DcmagicOffers();
    }

    /**
     * @return array{ok:bool,error:string,hits:array,top:array,duration_ms:int}
     */
    public function search(string $question, array $opts = []): array
    {
        $started = microtime(true);
        $out     = [
            'ok'          => false,
            'error'       => '',
            'hits'        => [],
            'top'         => [],
            'duration_ms' => 0,
        ];

        $question = trim($question);

        if ($question === '') {
            $out['error'] = 'no_question';
            return $out;
        }

        $config = $this->settings->embeddingConfig();
        $prefix = trim((string) $config['prefix']);
        $input  = ($prefix !== '' ? $prefix . ' ' : '') . $question;
        $vector = $this->ai->embeddings($config, $input, ['timeout' => 25]);

        if (!is_array($vector) || $vector === []) {
            $out['error'] = 'embed_fail';
            return $out;
        }

        $query = $this->normalise($vector);

        if ($query === null) {
            $out['error'] = 'bad_vector';
            return $out;
        }

        $dims     = count($vector);
        $lang     = (string) ($opts['lang'] ?? $this->articles->currentLanguage());
        $minScore = (float) ($opts['min_score'] ?? $this->settings->minScore());
        $top      = max(1, min(3, (int) ($opts['top'] ?? $this->settings->get('top', 3))));
        $maxChars = (int) ($opts['max_chars'] ?? $this->settings->get('max_chars', 1500));
        $docChars = (int) $this->settings->get('vector_max_chars', 6000);

        $candidates = $this->vectors->candidates($lang, (string) $config['model']);
        $articleIds = [];

        foreach ($candidates as $row) {
            if ((string) ($row->source ?? 'article') === 'article' && (int) $row->article_id > 0) {
                $articleIds[] = (int) $row->article_id;
            }
        }

        $articleTitles = $this->articles->titlesByIds($articleIds);
        $scored        = [];

        foreach ($candidates as $row) {
            if ((int) $row->dims !== $dims) {
                continue;
            }

            $stored = json_decode((string) $row->vector, true);

            if (!is_array($stored) || count($stored) !== $dims) {
                continue;
            }

            $dot = 0.0;
            $sum = 0.0;

            foreach ($stored as $i => $value) {
                $value = (float) $value;
                $dot  += $query[$i] * $value;
                $sum  += $value * $value;
            }

            $score = $sum > 0.0 ? $dot / sqrt($sum) : 0.0;

            if ((string) ($row->source ?? 'article') === 'article') {
                $score += $this->titleBoost($question, $articleTitles[(int) $row->article_id] ?? '');
            }

            $scored[] = [
                'score' => $score,
                'row'   => $row,
            ];
        }

        usort($scored, static fn (array $a, array $b): int => $b['score'] <=> $a['score']);

        foreach (array_slice($scored, 0, 5) as $item) {
            $out['top'][] = [
                'score'      => round($item['score'], 4),
                'source'     => (string) ($item['row']->source ?? 'article'),
                'key'        => (string) ($item['row']->source_key ?? $item['row']->article_id ?? ''),
                'article_id' => (int) $item['row']->article_id,
                'lang'       => (string) $item['row']->lang,
            ];
        }

        $tried = 0;
        $limit = max($top * 6, 12);

        foreach ($scored as $item) {
            if ($item['score'] < $minScore) {
                break;
            }

            if (count($out['hits']) >= $top || $tried >= $limit) {
                break;
            }

            $tried++;
            $source = (string) ($item['row']->source ?? 'article');
            $key    = (string) ($item['row']->source_key ?? $item['row']->article_id ?? '');

            if ($source === 'dcmagic') {
                $offer = $this->dcmagic->get($key);

                if (!$offer) {
                    continue;
                }

                $document = $this->offerDocument($offer, $docChars);

                if ($document === '' || md5($document) !== (string) $item['row']->checksum) {
                    continue;
                }

                $out['hits'][] = [
                    'id'      => 0,
                    'source'  => 'dcmagic',
                    'key'     => $key,
                    'score'   => round($item['score'], 4),
                    'title'   => Text::plain((string) $offer['title'], 200),
                    'url'     => (string) $offer['url'],
                    'image'   => (string) $offer['image'],
                    'excerpt' => Text::truncate($document, max($maxChars, 3000)),
                    'lang'    => (string) $item['row']->lang,
                ];
                continue;
            }

            $article = $this->articles->find((int) $item['row']->article_id);

            if (!$article || !$this->articles->isPublished($article)) {
                continue;
            }

            $document = $this->documents->build($article, $docChars);

            if ($document === '' || md5($document) !== (string) $item['row']->checksum) {
                continue;
            }

            $out['hits'][] = [
                'id'      => (int) $article->id,
                'source'  => 'article',
                'key'     => (string) $article->id,
                'score'   => round($item['score'], 4),
                'title'   => Text::plain($article->title, 200),
                'url'     => $this->articles->url($article),
                'image'   => $this->articles->imageUrl($article),
                'excerpt' => Text::truncate($document, $maxChars),
                'lang'    => (string) $item['row']->lang,
            ];
        }

        $out['ok']          = true;
        $out['duration_ms'] = (int) round((microtime(true) - $started) * 1000);

        return $out;
    }

    /**
     * Small lexical boost when the article title matches a significant word
     * from the question. Helps pages like "Typografia" outrank generic posts.
     */
    private function titleBoost(string $question, string $title): float
    {
        $title = $this->plainWords($title);

        if ($title === []) {
            return 0.0;
        }

        $terms = $this->plainWords($question);
        $stop  = [
            'jest', 'jaka', 'jakie', 'jaki', 'czy', 'dla', 'oraz', 'tego', 'tym', 'tak',
            'moze', 'możesz', 'wiesz', 'prosze', 'proszę', 'the', 'what', 'how', 'are',
            'is', 'and', 'or', 'for', 'with', 'this', 'that', 'about',
        ];
        $terms = array_values(array_diff($terms, $stop));
        $matches = 0;

        foreach ($terms as $term) {
            if (mb_strlen($term, 'UTF-8') < 4) {
                continue;
            }

            $stem = mb_substr($term, 0, max(4, mb_strlen($term, 'UTF-8') - 2), 'UTF-8');

            foreach ($title as $word) {
                $wordStem = mb_substr($word, 0, max(4, mb_strlen($word, 'UTF-8') - 2), 'UTF-8');

                if (str_starts_with($word, $stem) || str_starts_with($term, $wordStem)) {
                    $matches++;
                    break;
                }
            }
        }

        if ($matches === 0) {
            return 0.0;
        }

        return min(0.35, 0.25 + (($matches - 1) * 0.08));
    }

    /**
     * @return string[]
     */
    private function plainWords(string $text): array
    {
        $text = mb_strtolower(Text::plain($text), 'UTF-8');
        $text = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $text) ?? $text;
        $words = preg_split('/\s+/u', trim($text)) ?: [];

        return array_values(array_unique(array_filter($words, static fn ($word) => $word !== '')));
    }

    private function offerDocument(array $offer, int $maxChars): string
    {
        $document = trim((string) ($offer['title'] ?? '') . "\n" . (string) ($offer['document'] ?? ''));

        return Text::truncate($document, $maxChars);
    }

    private function normalise(array $vector): ?array
    {
        $sum = 0.0;

        foreach ($vector as $value) {
            $sum += (float) $value * (float) $value;
        }

        if ($sum <= 0.0) {
            return null;
        }

        $norm = sqrt($sum);

        return array_map(static fn ($value): float => (float) $value / $norm, $vector);
    }
}
