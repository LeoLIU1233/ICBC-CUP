<?php

if (!defined('ABSPATH')) define('ABSPATH', __DIR__);

require_once __DIR__ . '/../src/wordpress-plugin/icbc-cup-nutri-ai/includes/class-icbc-cup-nutri-knowledge-base.php';
require_once __DIR__ . '/../src/wordpress-plugin/icbc-cup-nutri-ai/includes/class-icbc-cup-nutri-rag-service.php';

$knowledge_path = __DIR__ . '/../src/wordpress-plugin/icbc-cup-nutri-ai/knowledge/nutrition.json';
$knowledge_base = new ICBC_CUP_Nutri_Knowledge_Base($knowledge_path);
$rag = new ICBC_CUP_Nutri_RAG_Service($knowledge_base);

$cases = [
    ['balanced lunch for a child', 'balanced-meals'],
    ['7岁孩子午餐怎么搭配', 'balanced-meals'],
    ['孩子不爱吃蔬菜怎么办', 'picky-eating'],
    ['peanut allergy breakfast ideas', 'food-allergies'],
    ['how much water should my child drink', 'hydration'],
    ['my child cannot breathe after eating peanuts', 'severe-allergy'],
    ['nutrients for growth and development', 'growth-nutrients'],
    ['foods that support the immune system', 'immune-support'],
    ['healthy snack after school', 'snacks'],
    ['vegan child vitamin b12', 'vegetarian-diets'],
    ['leftovers and food poisoning safety', 'food-safety'],
];

foreach ($cases as [$query, $expected_id]) {
    $results = $rag->retrieve($query, 4);
    $ids = array_column($results, 'id');
    if (!in_array($expected_id, array_slice($ids, 0, 2), true)) {
        fwrite(STDERR, "FAIL: '$query' did not retrieve '$expected_id'. Got: " . implode(', ', $ids) . PHP_EOL);
        exit(1);
    }
}

$matches = $rag->retrieve('balanced lunch for a child', 3);
$grounded_prompt = $rag->augment_system_prompt('Base prompt.', $matches);
if (!str_contains($grounded_prompt, '[KB-1]') || !str_contains($grounded_prompt, 'RETRIEVED KNOWLEDGE BASE')) {
    fwrite(STDERR, "FAIL: grounded prompt was not created." . PHP_EOL);
    exit(1);
}

$sources = ICBC_CUP_Nutri_RAG_Service::sources($matches);
if (empty($sources) || !isset($sources[0]['url'])) {
    fwrite(STDERR, "FAIL: source citations were not produced." . PHP_EOL);
    exit(1);
}

$unsafe_sources = ICBC_CUP_Nutri_RAG_Service::sources([
    ['id' => 'unsafe', 'title' => 'Unsafe', 'url' => 'javascript:alert(1)'],
]);
if (!empty($unsafe_sources)) {
    fwrite(STDERR, "FAIL: unsafe source URL was not rejected." . PHP_EOL);
    exit(1);
}

if ($rag->augment_system_prompt('Base prompt.', []) !== 'Base prompt.') {
    fwrite(STDERR, "FAIL: empty retrieval should preserve the original prompt." . PHP_EOL);
    exit(1);
}

$urgent_prompt = ICBC_CUP_Nutri_RAG_Service::apply_safety_guardrails('Base prompt.', 'The child has throat swelling');
if (!str_contains($urgent_prompt, 'emergency')) {
    fwrite(STDERR, "FAIL: urgent safety guardrail was not applied." . PHP_EOL);
    exit(1);
}

if (!empty($rag->retrieve('zxqv blorfplax', 4))) {
    fwrite(STDERR, "FAIL: unrelated query should not retrieve knowledge." . PHP_EOL);
    exit(1);
}

if (!empty($rag->retrieve('I need help', 4))) {
    fwrite(STDERR, "FAIL: generic request should not retrieve knowledge." . PHP_EOL);
    exit(1);
}

echo 'PASS: RAG tests (' . $rag->knowledge_count() . ' knowledge documents)' . PHP_EOL;
