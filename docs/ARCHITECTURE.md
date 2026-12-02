# Architecture

## System Context

The ICBC CUP prototype is delivered as a WordPress website with two custom application areas: a site-wide AI assistant and two standalone educational games.

```mermaid
flowchart LR
    Parent[Parent or caregiver] --> Browser[Web browser]
    Child[Child] --> Browser

    Browser --> WP[WordPress site]
    Browser --> Games[HTML5 games]
    Browser -->|AJAX request + nonce| Plugin[Nutri WordPress plugin]

    WP --> DB[(MySQL content)]
    Plugin -->|Server-side API key| Gateway[Google Gemini API]
    Gateway --> Model[Gemini 3.1 Flash-Lite]
    Model --> Gateway
    Gateway --> Plugin
    Plugin -->|Escaped response| Browser
```

## Nutri AI Assistant

The custom plugin has four responsibilities:

1. Register an administrator settings page for the Gemini API key.
2. Render the chatbot widget on public pages.
3. Validate browser requests through a WordPress nonce.
4. Build the model request and return a sanitized response.

The client sends only the current question and up to six recent conversation messages. The backend discards any history role other than `user` or `assistant`, appends the current user message once, and adds the system prompt.

The model request uses the Gemini `generateContent` protocol:

- Model: `gemini-3.1-flash-lite`
- Endpoint: `https://generativelanguage.googleapis.com/v1beta/models/gemini-3.1-flash-lite:generateContent`
- Authentication: server-side `x-goog-api-key` header
- System prompt: `systemInstruction.parts[0].text`
- Conversation history: `contents[]`, using the Gemini roles `user` and `model`
- Response limit: 400 output tokens
- Temperature: `0.4`

The reply is assembled from all text parts returned in `candidates[0].content.parts`.

The main request fields are:

```json
{
  "systemInstruction": {
    "parts": [
      { "text": "You are Nutri..." }
    ]
  },
  "contents": [
    {
      "role": "user",
      "parts": [
        { "text": "What is a healthy lunch for a 7-year-old?" }
      ]
    }
  ],
  "generationConfig": {
    "temperature": 0.4,
    "maxOutputTokens": 400
  }
}
```

## Educational Games

Both games are self-contained HTML files with inline CSS and JavaScript.

### Nutrition Runner

- Canvas-based side-scrolling runner.
- Collects healthy foods and penalizes junk food.
- Supports keyboard, mouse, and touch input.
- Uses short game rounds to provide immediate feedback.

### Nutrition Plate Builder

- Six food-group zones based on a MyPlate-style layout.
- Drag-and-drop and touch interactions.
- Tracks plate balance, score, and round progress.
- Teaches meal composition rather than calorie counting.

## Separation of Concerns

| Layer | Responsibility |
| --- | --- |
| WordPress | Authentication, pages, media, recipe content, and hosting |
| Custom plugin | Chat UI, request validation, model integration, and errors |
| Google Gemini API | Model access, free-tier rate limiting, safety filtering, and inference |
| Standalone games | Client-side educational interactions |
| MySQL | Persistent WordPress content and settings |

## Design Considerations

- The API key remains on the server.
- The chatbot limits message length and sends a bounded conversation history.
- Responses are escaped before insertion into the DOM.
- The assistant is designed for general educational guidance, not diagnosis.
- The widget and games use responsive layouts and large interaction targets.

For the next competition iteration, the architecture should add a verified nutrition knowledge source and an evaluation layer between the chatbot and the model.
