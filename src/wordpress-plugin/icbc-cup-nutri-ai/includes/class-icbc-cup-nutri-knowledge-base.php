<?php

if (!defined('ABSPATH')) exit;

/**
 * Lightweight in-process BM25 index for the curated nutrition knowledge base.
 */
final class ICBC_CUP_Nutri_Knowledge_Base {
    private string $source_path;
    private array $documents = [];
    private array $token_counts = [];
    private array $field_boost_counts = [];
    private array $document_lengths = [];
    private array $document_frequencies = [];
    private float $average_document_length = 1.0;

    private const K1 = 1.3;
    private const B = 0.65;

    private const STOP_WORDS = [
        'a', 'an', 'and', 'are', 'as', 'at', 'be', 'can', 'do', 'does', 'for',
        'from', 'help', 'how', 'i', 'in', 'is', 'it', 'need', 'of', 'on', 'or',
        'please', 'should', 'the', 'to', 'what', 'when', 'where', 'which', 'with',
        'my', 'your',
    ];

    private const CHINESE_STOP_CHARS = [
        '的', '了', '吗', '呢', '和', '与', '我', '你', '他', '她', '它', '是',
        '有', '在', '这', '那', '个', '请', '吗', '呀', '啊', '吧',
    ];

    private const ENGLISH_ALIASES = [
        'kids' => 'child',
        'children' => 'child',
        'childs' => 'child',
        'allergies' => 'allergy',
        'allergens' => 'allergen',
        'recipes' => 'recipe',
        'foods' => 'food',
        'snacks' => 'snack',
        'vegetables' => 'vegetable',
        'veggies' => 'vegetable',
        'fruits' => 'fruit',
        'immunity' => 'immune',
        'fussy' => 'picky',
        'sodas' => 'soda',
        'drinks' => 'drink',
        'breathing' => 'breathe',
    ];

    public function __construct(string $source_path) {
        $this->source_path = $source_path;
        $this->load();
    }

    public function search(string $query, int $limit = 4, float $minimum_score = 0.8): array {
        $query_tokens = array_values(array_unique(self::tokenize($query)));
        if (empty($query_tokens) || empty($this->documents)) return [];

        $limit = max(1, min(10, $limit));
        $document_count = count($this->documents);
        $results = [];

        foreach ($this->documents as $document) {
            $id = $document['id'];
            $counts = $this->token_counts[$id] ?? [];
            $field_counts = $this->field_boost_counts[$id] ?? [];
            $length = max(1, $this->document_lengths[$id] ?? 1);
            $score = 0.0;
            $matched_tokens = 0;

            foreach ($query_tokens as $token) {
                $frequency = $counts[$token] ?? 0;
                $field_frequency = $field_counts[$token] ?? 0;
                if ($frequency === 0 && $field_frequency === 0) continue;

                $matched_tokens++;
                $document_frequency = $this->document_frequencies[$token] ?? 1;
                $idf = log(1 + (($document_count - $document_frequency + 0.5) / ($document_frequency + 0.5)));
                $normalizer = self::K1 * (1 - self::B + self::B * ($length / $this->average_document_length));
                $score += $idf * (($frequency * (self::K1 + 1)) / ($frequency + $normalizer));
                $score += 0.6 * $idf * min(3, $field_frequency);
            }

            if ($matched_tokens === 0 || $score < $minimum_score) continue;

            $document['score'] = round($score, 4);
            $document['matched_tokens'] = $matched_tokens;
            $results[] = $document;
        }

        usort($results, static function (array $left, array $right): int {
            return $right['score'] <=> $left['score'];
        });

        return array_slice($results, 0, $limit);
    }

    public function version(): string {
        $hash = hash_file('sha256', $this->source_path);
        return is_string($hash) ? substr($hash, 0, 16) : 'unknown';
    }

    public function count(): int {
        return count($this->documents);
    }

    public static function tokenize(string $text): array {
        $text = strtolower($text);
        preg_match_all('/[a-z0-9]+|[\x{4E00}-\x{9FFF}]+/u', $text, $matches);

        $tokens = [];
        foreach ($matches[0] as $segment) {
            if (preg_match('/^[a-z0-9]+$/', $segment)) {
                $token = self::normalize_english_token($segment);
                if ($token !== '' && !in_array($token, self::STOP_WORDS, true)) {
                    $tokens[] = $token;
                }
                continue;
            }

            preg_match_all('/./u', $segment, $characters);
            $characters = $characters[0] ?? [];
            foreach ($characters as $character) {
                if (!in_array($character, self::CHINESE_STOP_CHARS, true)) {
                    $tokens[] = $character;
                }
            }

            for ($index = 0; $index < count($characters) - 1; $index++) {
                $bigram = $characters[$index] . $characters[$index + 1];
                if (!in_array($characters[$index], self::CHINESE_STOP_CHARS, true)
                    && !in_array($characters[$index + 1], self::CHINESE_STOP_CHARS, true)) {
                    $tokens[] = $bigram;
                }
            }
        }

        return $tokens;
    }

    private static function normalize_english_token(string $token): string {
        if (isset(self::ENGLISH_ALIASES[$token])) return self::ENGLISH_ALIASES[$token];
        if (strlen($token) > 4 && str_ends_with($token, 'ies')) {
            return substr($token, 0, -3) . 'y';
        }
        if (strlen($token) > 3 && str_ends_with($token, 's') && !str_ends_with($token, 'ss')) {
            return substr($token, 0, -1);
        }
        return $token;
    }

    private function load(): void {
        if (!is_readable($this->source_path)) {
            throw new RuntimeException('The nutrition knowledge base is not readable.');
        }

        $payload = json_decode(file_get_contents($this->source_path), true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($payload) || !isset($payload['documents']) || !is_array($payload['documents'])) {
            throw new RuntimeException('The nutrition knowledge base has an invalid structure.');
        }

        foreach ($payload['documents'] as $document) {
            if (!is_array($document)) continue;

            $id = trim((string) ($document['id'] ?? ''));
            $title = trim((string) ($document['title'] ?? ''));
            $content = trim((string) ($document['content'] ?? ''));
            $url = trim((string) ($document['url'] ?? ''));
            $tags = isset($document['tags']) && is_array($document['tags']) ? $document['tags'] : [];
            if ($id === '' || $title === '' || $content === '') continue;

            $this->documents[] = [
                'id' => $id,
                'title' => $title,
                'content' => $content,
                'url' => $url,
                'tags' => $tags,
            ];

            $body_tokens = self::tokenize($content);
            $field_tokens = self::tokenize($title . ' ' . implode(' ', $tags));
            $all_tokens = array_merge($body_tokens, $field_tokens);
            $this->token_counts[$id] = array_count_values($all_tokens);
            $this->field_boost_counts[$id] = array_count_values($field_tokens);
            $this->document_lengths[$id] = max(1, count($all_tokens));
        }

        if (empty($this->documents)) {
            throw new RuntimeException('The nutrition knowledge base contains no valid documents.');
        }

        foreach ($this->token_counts as $counts) {
            foreach (array_keys($counts) as $token) {
                $this->document_frequencies[$token] = ($this->document_frequencies[$token] ?? 0) + 1;
            }
        }

        $this->average_document_length = array_sum($this->document_lengths) / max(1, count($this->document_lengths));
    }
}
