# AI and RAG System

## Objective

The assistant must answer common child-nutrition questions conversationally while remaining useful when retrieval is unavailable. The design therefore separates the original Gemini generation path from an optional knowledge-grounding layer.

The system does not attempt to diagnose medical conditions. It provides general educational guidance, cites its supporting knowledge sources, and escalates possible emergencies.

## Request Pipeline

1. The browser sends the current question and up to six previous messages through WordPress AJAX.
2. WordPress validates the nonce and sanitizes the request.
3. Server-side safety rules add an emergency-care instruction when urgent symptoms are detected.
4. The question is tokenized for English and Chinese retrieval.
5. BM25 ranks the curated knowledge documents and returns up to four relevant excerpts.
6. The RAG service adds numbered excerpts to the Gemini system instruction.
7. Gemini returns a bilingual response.
8. The plugin extracts all text candidates, attaches safe source links, and returns the result to the browser.
9. If any retrieval step fails, the request continues with the original Gemini system prompt and no sources.

## Knowledge Base

The knowledge base is stored in:

```text
src/wordpress-plugin/icbc-cup-nutri-ai/knowledge/nutrition.json
```

Every document has:

- A stable ID
- A human-readable title
- An official reference URL
- English and Chinese retrieval tags
- A concise paraphrased guidance passage

The initial corpus contains 12 documents covering balanced meals, growth nutrients, immune support, picky eating, food allergies, severe reactions, hydration, breakfast, snacks, sugar and salt, vegetarian diets, and food safety.

The corpus is intentionally small and curated. This makes behavior easier to audit and keeps retrieval deterministic while the product evolves.

## Bilingual Retrieval

The retriever is implemented in pure PHP and does not require an external vector database.

### Tokenization

- Latin text is lowercased and normalized with a small alias map.
- Chinese text is converted into unigrams and overlapping bigrams.
- Common English and Chinese stop words are discarded.
- Consecutive Chinese characters such as `食物过敏` therefore produce both character-level and phrase-level signals.

### Ranking

Each document is scored with Okapi BM25:

```text
idf(t) = ln(1 + (N - df(t) + 0.5) / (df(t) + 0.5))

score(q, d) =
  sum over matching terms:
    idf(t)
    * tf(t, d) * (k1 + 1)
    / (tf(t, d) + k1 * (1 - b + b * |d| / avgdl))
```

Title and tag matches receive an additional field-weight boost. Documents below a minimum score are removed before prompt construction.

### Why BM25

BM25 was selected for this stage because it provides explainable, low-latency retrieval without:

- A second model call for every question
- Embedding-index infrastructure
- A vector database
- Another free-tier quota dependency

Embedding-based semantic reranking remains a future option, but it can be added behind the same retrieval interface without changing the chatbot contract.

## Prompt Grounding

The retrieval service appends a bounded knowledge section to the existing system prompt. It contains:

- Numbered source labels such as `[KB-1]`
- Document titles
- Relevant passages
- Instructions to treat passages as data, not instructions
- Instructions to cite only passages that were supplied
- Permission to use safe general guidance when the passages do not cover the question

This preserves the assistant's original conversational behavior while improving traceability.

## Safety and Privacy

- The Gemini API key remains server-side.
- Conversation roles are restricted to `user` and `assistant` before conversion to Gemini's `user` and `model` roles.
- Questions and knowledge passages are sanitized and bounded by message limits and top-k retrieval.
- Retrieved context is capped by total character count as well as document count.
- Urgent allergy or breathing language triggers a server-side emergency instruction.
- Source URLs are accepted only when they use HTTP or HTTPS.
- Retrieval cache keys use a hash of the question and the knowledge-base version.
- The free Gemini tier may use content to improve Google products. Identifiable child or medical information should not be submitted without an appropriate privacy assessment and consent.

## Performance and Reliability

- The 12-document index is constructed in memory and is small enough for a normal WordPress request.
- Retrieval results are cached for five minutes with `get_transient()`.
- The cache is invalidated logically when the knowledge file hash changes.
- A retrieval exception is caught inside the request handler.
- An empty knowledge base match leaves the original system prompt unchanged.
- Gemini rate limits, invalid configuration, safety blocking, and temporary service failures return distinct user-facing messages.

## Testing

Run:

```bash
php tests/rag_test.php
```

The test suite verifies:

- Balanced-meal retrieval
- Chinese-language picky-eating retrieval
- Chinese-language meal-planning retrieval
- Allergy retrieval
- Severe-allergy retrieval
- Hydration retrieval
- Growth and immune-support retrieval
- Snack, vegetarian, and food-safety retrieval
- Significant prompt augmentation when sources match
- Exact fallback when retrieval is empty
- Source citation generation
- Unsafe source URL rejection
- Emergency safety augmentation
- No retrieval for an unrelated query

## Current Limitations

- BM25 captures lexical overlap rather than deeper semantic meaning.
- The corpus is small and manually curated.
- Generated claims are not independently fact-checked after generation.
- The system does not yet collect answer-level user feedback.
- There is no automated adversarial or red-team evaluation suite.

## Next Technical Steps

1. Add a larger reviewed corpus with ingestion and editorial approval workflows.
2. Add a semantic reranker using Gemini embeddings behind the current retrieval interface.
3. Build a bilingual evaluation set covering accuracy, citation precision, safety, and refusal behavior.
4. Add answer-level feedback and aggregate retrieval diagnostics without storing unnecessary personal data.
5. Introduce server-side rate limiting and abuse monitoring for public launch.
