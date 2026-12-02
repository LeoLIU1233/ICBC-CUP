# Security Notes

## Secrets

- The Google Gemini API key is stored in WordPress options and is editable only by administrators.
- Never commit the key to source code, screenshots, issue reports, or browser-side files.
- Rotate the key immediately if it is exposed.

## Request Validation

- Public chatbot requests use a WordPress nonce.
- The backend accepts only `user` and `assistant` history roles.
- Message and history content are sanitized before model submission.
- Individual player messages are limited to 500 characters.
- Chat output is escaped before it is inserted into the page.

## Data and Privacy

The current prototype does not require users to submit a child profile to use the chatbot. Future personalization work should minimize data collection, define retention rules, provide parental consent where required, and avoid placing identifiable child information in third-party model prompts.

## Health Safety

Nutri provides general educational information and must not be presented as a diagnostic or emergency service. The system prompt directs users with severe symptoms, suspected allergies, or urgent concerns to a qualified healthcare professional. This instruction is a baseline and should be supplemented with server-side content controls and evaluated test cases before production use.

## Known Limitations

- The assistant is not connected to a verified retrieval corpus.
- Model responses are not automatically fact-checked.
- There is no production-grade rate limit or abuse monitoring yet.
- Free-tier quota, rate limits, and service availability are controlled by Google.
- Free-tier terms allow Google to use submitted content to improve its products. Do not send identifiable child information to the API without appropriate consent and a deliberate privacy assessment.

These limitations should be addressed before expanding access or handling sensitive health information.
