# Migration Notes

## Scope

The ICBC CUP repository was initialized by selecting the reusable custom components from the earlier independent nutrition-platform project. The purpose of this step is to create a clean competition baseline while preserving the software that would take significant time to rebuild.

## Migrated Components

| Component | Source | Competition location |
| --- | --- | --- |
| AI chatbot plugin | Original WordPress custom-plugin archive | `src/wordpress-plugin/icbc-cup-nutri-ai/` |
| Nutrition Runner | Original standalone game archive | `src/games/nutrition-runner.html` |
| Nutrition Plate Builder | Original standalone game archive | `src/games/nutrition-plate.html` |

The chatbot was reorganized as an ICBC CUP-maintained component. The migration also:

- Replaced the previous external AI gateway integration with the Google Gemini `generateContent` API.
- Updated the model to the stable `gemini-3.1-flash-lite` identifier.
- Converted conversation history to Gemini's `user` and `model` content roles.
- Updated response parsing for Gemini candidates and text parts.
- Added handling for Gemini safety filters and free-tier rate limits.
- Added a bilingual BM25 retrieval layer over 12 curated nutrition documents.
- Added grounded `[KB-n]` prompt construction, source citations, and a retrieval cache.
- Added a failure-isolated fallback so retrieval errors do not disable the original assistant.
- Added emergency-language safety guardrails and an automated RAG test suite.
- Replaced manual settings saving with the WordPress Settings API.
- Restricted conversation-history roles to `user` and `assistant`.
- Prevented the current question from being duplicated in model history.
- Added input-size validation and clearer API error handling.
- Added the medical-escalation instruction to the system prompt.
- Improved widget accessibility attributes.

## Intentionally Excluded

The following categories were not migrated:

- Course reports, proposals, presentation documents, and meeting notes
- Generated WordPress core files
- Third-party plugin, theme, and language archives
- Database exports, installer backups, and error logs
- Local credentials and hosting-specific configuration

These files either belong to the old submission process, can be installed from upstream packages, contain unnecessary generated content, or should not be committed for security and maintainability reasons.

## Traceability

The original code remains available in the [earlier repository](https://github.com/LeoLIU1233/PWM1_2025_LIU-Yibo). The ICBC CUP repository should be treated as the active development source going forward.
