<?php
/**
 * Design Cart AI Chat — full RAG answer flow.
 *
 * @copyright  (C) 2026 Design Cart / Paweł Nosko
 * @license    GNU General Public License version 2 or later
 */

namespace DesignCart\Library\Dcaichat\Chat;

defined('_JEXEC') or die;

use DesignCart\Library\Dcaichat\Ai\AiClient;
use DesignCart\Library\Dcaichat\Content\SemanticSearch;
use DesignCart\Library\Dcaichat\Integrations\Contact\ContactPage;
use DesignCart\Library\Dcaichat\Settings\Settings;
use DesignCart\Library\Dcaichat\Support\Text;

/**
 * One question in, one answer out:
 *   cache -> embed question -> cosine search -> model answer -> log.
 *
 * The flow is shared by the site endpoint, the module and the plugin.
 */
final class ChatService
{
    private Settings $settings;

    private SemanticSearch $search;

    private AiClient $ai;

    private PromptBuilder $prompts;

    private AnswerParser $parser;

    private ResponseCache $cache;

    private RateLimiter $limiter;

    private ChatLogger $logger;

    private ContactPage $contactPage;

    private GreetingResponder $greeting;

    public function __construct(
        ?Settings $settings = null,
        ?SemanticSearch $search = null,
        ?AiClient $ai = null,
        ?PromptBuilder $prompts = null,
        ?AnswerParser $parser = null,
        ?ResponseCache $cache = null,
        ?RateLimiter $limiter = null,
        ?ChatLogger $logger = null,
        ?ContactPage $contactPage = null,
        ?GreetingResponder $greeting = null
    ) {
        $this->settings = $settings ?? new Settings();
        $this->search   = $search ?? new SemanticSearch(null, null, null, null, $this->settings);
        $this->ai       = $ai ?? new AiClient();
        $this->prompts  = $prompts ?? new PromptBuilder();
        $this->parser   = $parser ?? new AnswerParser();
        $this->cache    = $cache ?? new ResponseCache();
        $this->limiter  = $limiter ?? new RateLimiter();
        $this->logger   = $logger ?? new ChatLogger();
        $this->contactPage = $contactPage ?? new ContactPage(null, $this->settings);
        $this->greeting    = $greeting ?? new GreetingResponder();
    }

    /**
     * @return array{ok:bool,error:string,answer:string,unknown:bool,sources:array,cached:bool,duration_ms:int}
     */
    public function ask(string $question, array $opts = []): array
    {
        $started = microtime(true);
        $out     = [
            'ok'          => false,
            'error'       => '',
            'answer'      => '',
            'unknown'     => false,
            'sources'     => [],
            'cached'      => false,
            'duration_ms' => 0,
        ];

        $question = trim($question);
        $language = (string) ($opts['lang'] ?? '*');

        if ($question === '') {
            $out['error'] = 'no_question';
            return $out;
        }

        if (!$this->settings->chatEnabled()) {
            $out['error'] = 'disabled';
            return $out;
        }

        $saveChats = (int) $this->settings->get('save_chats', 1) === 1;
        $greeting  = $this->greeting->reply($question);

        if ($greeting !== null) {
            $out['ok']          = true;
            $out['answer']      = $greeting;
            $out['duration_ms'] = (int) round((microtime(true) - $started) * 1000);
            $this->writeLog(
                $this->logger->hash($question, $language),
                $question,
                $language,
                $out,
                ['hits' => [], 'top' => []],
                $opts,
                $saveChats
            );

            return $out;
        }

        $historyTurns = $saveChats ? (int) $this->settings->get('history_turns', 6) : 0;
        $history      = $this->logger->history(
            (string) ($opts['session'] ?? ''),
            $language,
            $historyTurns,
            (string) ($opts['conversation'] ?? '')
        );
        $historyHash  = $history !== [] ? md5(json_encode($history)) : '';
        $hash         = $this->logger->hash(
            $question . ($historyHash !== '' ? '|' . $historyHash : ''),
            $language
        );

        $cached = $saveChats
            ? $this->cache->get($hash, $language, (int) $this->settings->get('cache_ttl', 600))
            : null;

        if ($cached !== null) {
            $out['ok']          = true;
            $out['answer']      = $cached['answer'];
            $out['unknown']     = $cached['unknown'];
            $out['sources']     = $cached['sources'];
            $out['cached']      = true;
            $out['duration_ms'] = (int) round((microtime(true) - $started) * 1000);

            return $this->withContact($out, $language);
        }

        if (!$this->limiter->allows((string) ($opts['session'] ?? ''), (int) $this->settings->get('rate_limit', 5))) {
            $out['error'] = 'busy';
            return $out;
        }

        $request = [
            'lang'      => $language,
            'top'       => (int) $this->settings->get('top', 3),
            'min_score' => $this->settings->minScore(),
            'max_chars' => (int) $this->settings->get('max_chars', 1500),
        ];

        $searchQuestion = $question;

        if ($history !== []) {
            $previous = [];

            foreach (array_reverse($history) as $turn) {
                if (($turn['role'] ?? '') === 'user') {
                    $previous[] = (string) $turn['content'];
                }

                if (count($previous) >= 3) {
                    break;
                }
            }

            if ($previous !== []) {
                $searchQuestion = Text::truncate(implode(' ', array_reverse($previous)) . ' ' . $question, 500);
            }
        }

        $search = $this->search->search($searchQuestion, $request);

        if (empty($search['ok'])) {
            $out['error']       = (string) ($search['error'] ?? 'search_fail');
            $out['duration_ms'] = (int) round((microtime(true) - $started) * 1000);
            $this->writeLog($hash, $question, $language, $out, $search, $opts, $saveChats);

            return $out;
        }

        $hits = $search['hits'] ?? [];

        if ($hits === []) {
            $out['ok']          = true;
            $out['unknown']     = true;
            $out['duration_ms'] = (int) round((microtime(true) - $started) * 1000);
            $this->writeLog($hash, $question, $language, $out, $search, $opts, $saveChats);

            return $this->withContact($out, $language);
        }

        $messages = [
            ['role' => 'system', 'content' => $this->prompts->system((string) $this->settings->get('system_prompt', ''))],
        ];

        foreach ($history as $turn) {
            $messages[] = $turn;
        }

        $messages[] = ['role' => 'user', 'content' => $this->prompts->user($question, $hits)];

        $answerChars = (int) $this->settings->get('answer_chars', 700);
        $raw         = $this->ai->chat($this->settings->chatConfig(), $messages, [
            'timeout'     => (int) $this->settings->get('timeout', 45),
            'max_tokens'  => max(160, (int) ceil($answerChars / 2.5) + 120),
            'temperature' => 0.2,
        ]);

        if (!is_string($raw) || trim($raw) === '') {
            $out['error'] = 'api';
            $detail       = $this->ai->lastError();

            if (in_array($detail, ['http_401', 'http_403', 'http_429', 'missing_key'], true)) {
                $out['error'] = 'unavailable';
            }

            $out['duration_ms'] = (int) round((microtime(true) - $started) * 1000);
            $this->writeLog($hash, $question, $language, $out, $search, $opts, $saveChats);

            return $out;
        }

        $parsed = $this->parser->parse($raw, $answerChars);

        if ($parsed['unknown'] || $parsed['answer'] === '') {
            $out['ok']          = true;
            $out['unknown']     = true;
            $out['duration_ms'] = (int) round((microtime(true) - $started) * 1000);
            $this->writeLog($hash, $question, $language, $out, $search, $opts, $saveChats);

            return $this->withContact($out, $language);
        }

        $out['ok']          = true;
        $out['answer']      = $parsed['answer'];
        $out['sources']     = $this->collectSources($hits, $parsed['used']);
        $out['duration_ms'] = (int) round((microtime(true) - $started) * 1000);

        $this->writeLog($hash, $question, $language, $out, $search, $opts, $saveChats);

        return $out;
    }

    private function collectSources(array $hits, array $used): array
    {
        if (!$this->settings->get('show_sources', 1)) {
            return [];
        }

        $sources = [];

        foreach (array_values($hits) as $index => $hit) {
            if ($used !== [] && !in_array($index + 1, $used, true)) {
                continue;
            }

            $sources[] = [
                'title' => (string) ($hit['title'] ?? ''),
                'url'   => (string) ($hit['url'] ?? ''),
                'image' => (string) ($hit['image'] ?? ''),
            ];
        }

        return $sources;
    }

    private function withContact(array $out, string $language): array
    {
        if (empty($out['unknown'])) {
            return $out;
        }

        $contact = $this->contactPage->forLanguage($language);

        if ($contact === null) {
            return $out;
        }

        $out['contact'] = $contact;

        $exists = false;

        foreach ((array) ($out['sources'] ?? []) as $source) {
            if (!empty($source['url']) && $source['url'] === $contact['url']) {
                $exists = true;
                break;
            }
        }

        if (!$exists) {
            $out['sources'][] = [
                'title' => (string) ($contact['source_title'] ?? $contact['title'] ?? ''),
                'url'   => (string) ($contact['url'] ?? ''),
                'image' => '',
            ];
        }

        return $out;
    }

    private function writeLog(string $hash, string $question, string $language, array $out, array $search, array $opts, bool $saveChats): void
    {
        // When saving chats is disabled, keep only anonymous operational data
        // (one row per question) so the rate limiter still works.
        $this->logger->log([
            'session'       => (string) ($opts['session'] ?? ''),
            'conversation'  => (string) ($opts['conversation'] ?? ''),
            'ip'            => (string) ($opts['ip'] ?? ($_SERVER['REMOTE_ADDR'] ?? '')),
            'lang'          => $language,
            'question'      => $saveChats ? $question : '',
            'question_hash' => $saveChats ? $hash : '',
            'answer'        => $saveChats ? (string) ($out['answer'] ?? '') : '',
            'sources'       => $saveChats ? json_encode($out['sources'] ?? [], JSON_UNESCAPED_UNICODE) : '[]',
            'unknown'       => !empty($out['unknown']),
            'score'         => $saveChats ? (float) ($search['hits'][0]['score'] ?? 0) : 0.0,
            'hits'          => count($search['hits'] ?? []),
            'top'           => $saveChats ? json_encode($search['top'] ?? [], JSON_UNESCAPED_UNICODE) : '[]',
            'model'         => (string) $this->settings->get('chat_model', ''),
            'duration_ms'   => (int) ($out['duration_ms'] ?? 0),
            'status'        => !empty($out['ok']) ? 'ok' : 'error',
        ]);
    }
}
