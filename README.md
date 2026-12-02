# ICBC CUP | Children's AI Nutrition Platform

Competition-focused build of an evidence-informed, child-friendly nutrition platform. The repository contains the project's original application code, reorganized into a maintainable structure for the ICBC CUP development cycle.

**Live prototype:** [kids-nutrition-fun.com](https://kids-nutrition-fun.com/)

![Competition prototype](https://img.shields.io/badge/status-competition%20prototype-b31b1b)
![WordPress](https://img.shields.io/badge/WordPress-6.x-21759b)
![PHP](https://img.shields.io/badge/PHP-8.x-777bb4)
![Gemini](https://img.shields.io/badge/Google%20Gemini-3.1%20Flash--Lite-4285f4)
![RAG](https://img.shields.io/badge/AI%20Pipeline-RAG%20%2B%20citations-5b3cc4)

## Overview

The platform brings nutrition guidance, recipe discovery, and interactive learning into one accessible web experience for children aged 3-12 and their parents. This repository preserves the custom components that distinguish the product from a standard WordPress site:

- **Nutri AI Assistant:** A bilingual, knowledge-grounded RAG chatbot available site-wide through a custom WordPress plugin.
- **Curated knowledge base:** Twelve source-linked nutrition topics used to retrieve relevant context before generation.
- **Nutrition Runner:** A browser-based action game that teaches healthy food choices.
- **Nutrition Plate Builder:** A drag-and-drop game based on balanced meal composition.
- **Supporting documentation:** Architecture, deployment, security, and migration notes for the ICBC CUP build.

The site itself uses WordPress, Elementor, WooCommerce, and MySQL. Third-party installations and generated backups are intentionally excluded from this repository so that the source is easier to review, version, and maintain.

## Technical Highlights

- Custom PHP integration with the Google Gemini API and Gemini 3.1 Flash-Lite.
- End-to-end retrieval-augmented generation: bilingual tokenization, BM25 ranking, context budgeting, grounded prompting, and source citations.
- A WordPress transient retrieval cache and a failure-isolated fallback path that preserves the original Gemini assistant when retrieval is unavailable.
- Server-side API-key storage, WordPress nonce validation, history-role validation, and escaped chat output.
- Bilingual English/Chinese conversation flow with bounded recent-message context.
- Server-side emergency guardrails for breathing difficulty, throat swelling, severe allergy, and anaphylaxis language.
- Responsive, accessible chatbot interface with loading and error states.
- Self-contained HTML5 Canvas games with no third-party JavaScript dependencies.
- Clear separation between competition application code and WordPress platform dependencies.

## AI and RAG Engineering

The AI layer is deliberately more than a single model request. It combines information retrieval, evidence-aware prompting, safety controls, and graceful degradation.

```text
User question
     |
     +--> Emergency-language guardrails
     |
     +--> Bilingual tokenizer
             |
             +--> BM25 retrieval over curated knowledge
                     |
                     +--> top-k context + source labels
                             |
                             +--> Gemini 3.1 Flash-Lite
                                     |
                                     +--> cited answer + source links
```

Key engineering decisions:

- **Bilingual retrieval:** English words and Chinese unigram/bigram tokens are indexed in the same lightweight engine.
- **Relevant-only augmentation:** A minimum score threshold prevents weak matches from becoming misleading context.
- **Evidence-aware generation:** The model receives numbered `[KB-n]` excerpts but is told to answer normally when they are insufficient.
- **Traceable answers:** Matching source titles and official reference links are returned to the chat UI.
- **Failure isolation:** If the knowledge file is missing, the index fails, retrieval throws, or no relevant material is found, the original Gemini flow continues unchanged.
- **Performance:** Retrieval results are cached by a hash of the lowercased question and knowledge-base version; raw questions are not used as cache keys.
- **Context safety:** Knowledge excerpts are explicitly treated as reference data rather than executable instructions.

| Engineering challenge | Implemented response |
| --- | --- |
| Mixed English/Chinese user questions | Shared multilingual tokenization with Chinese unigrams and bigrams |
| Relevant context without an external vector service | Pure-PHP BM25 index with title/tag boosts and minimum-score filtering |
| Hallucinated citations | Numbered context labels plus instructions to cite only supplied excerpts |
| Free-tier quota pressure | No embedding call per question, bounded top-k context, and five-minute retrieval caching |
| Retrieval failure could disable the assistant | Exceptions are isolated; empty retrieval preserves the original Gemini prompt |
| Unsafe emergency cases | Server-side urgency detection plus explicit emergency escalation guidance |
| Prompt injection through retrieved data | Knowledge excerpts are framed as reference data and never as instructions |

The design and evaluation details are documented in [docs/AI_SYSTEM.md](docs/AI_SYSTEM.md).

## Repository Structure

```text
.
├── docs/
│   ├── ARCHITECTURE.md
│   ├── AI_SYSTEM.md
│   ├── DEPLOYMENT.md
│   ├── MIGRATION.md
│   └── SECURITY.md
├── tests/
│   └── rag_test.php
└── src/
    ├── games/
    │   ├── nutrition-plate.html
    │   └── nutrition-runner.html
    └── wordpress-plugin/
        └── icbc-cup-nutri-ai/
            ├── includes/
            │   ├── class-icbc-cup-nutri-knowledge-base.php
            │   └── class-icbc-cup-nutri-rag-service.php
            ├── knowledge/
            │   └── nutrition.json
            ├── icbc-cup-nutri-ai.php
            ├── nutri-chat.css
            └── nutri-chat.js
```

## Quick Start

### Prerequisites

- WordPress 6.0 or later
- PHP 8.0 or later
- A free Google AI Studio API key with access to Gemini 3.1 Flash-Lite
- Permission to install plugins and upload media

### Install the AI Assistant

1. Copy `src/wordpress-plugin/icbc-cup-nutri-ai` into `wp-content/plugins/`.
2. Activate **ICBC CUP - Nutri AI Assistant** in the WordPress admin panel.
3. Open **Settings > Nutri AI**.
4. Enter the Google AI Studio API key and save the settings.
5. Leave **Enable knowledge-base retrieval and cited answers** selected.
6. Confirm that the chatbot widget appears on the public site.

If upgrading from the first repository baseline, re-enter the key because the Gemini configuration uses a new option name and does not reuse the retired provider credential.

### Run the Games

The game files are standalone HTML applications. Open either file directly in a browser for local testing, or upload the files to a public web directory and embed them with an iframe.

```text
src/games/nutrition-runner.html
src/games/nutrition-plate.html
```

### Run the Checks

```bash
php -l src/wordpress-plugin/icbc-cup-nutri-ai/icbc-cup-nutri-ai.php
php tests/rag_test.php
node --check src/wordpress-plugin/icbc-cup-nutri-ai/nutri-chat.js
```

## AI Request Flow

```text
Browser chat widget
        |
        | WordPress AJAX + nonce
        v
Custom PHP plugin
        |
        +--> safety guardrails
        |
        +--> BM25 knowledge retrieval
        |       |
        |       +--> relevant source excerpts
        |
        | Server-side API key + grounded system prompt
        v
Google Gemini API
        |
        | Gemini 3.1 Flash-Lite response
        v
Escaped bilingual reply + source links in the widget
```

Detailed design and deployment notes are available in [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) and [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md).

## Repository Scope

This ICBC CUP repository is the competition source of record. It excludes:

- Generated WordPress core and plugin archives
- Database and installer backups
- Course reports, presentation files, and other superseded submission documents
- Local credentials, logs, and environment-specific files

The selected custom implementation was migrated from the team member's earlier independent project. See [docs/MIGRATION.md](docs/MIGRATION.md) for the exact scope of that migration.

## Project Status

The current build establishes a working technical baseline for ICBC CUP development on the Gemini free tier, including a tested RAG pipeline and twelve curated knowledge documents. The next iteration can focus on competition-specific product positioning, larger-scale knowledge ingestion, embedding-based semantic reranking, a formal evaluation set, user feedback capture, and data/privacy hardening.
