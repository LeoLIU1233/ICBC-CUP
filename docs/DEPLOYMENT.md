# Deployment

## Requirements

- WordPress 6.0+
- PHP 8.0+
- WordPress administrator access
- Free Google AI Studio API key with access to Gemini 3.1 Flash-Lite
- HTTPS-enabled public hosting

## Plugin Deployment

1. Copy `src/wordpress-plugin/icbc-cup-nutri-ai` to the target site at:

   ```text
   wp-content/plugins/icbc-cup-nutri-ai
   ```

2. In WordPress, open **Plugins** and activate **ICBC CUP - Nutri AI Assistant**.
3. Open **Settings > Nutri AI**.
4. Enter the Gemini API key and save the settings.
5. Open the public website in a private browser window and test both English and Chinese messages.

Do not place the API key in JavaScript, a committed configuration file, or repository secrets intended for public builds.

Create or manage the key in [Google AI Studio](https://aistudio.google.com/apikey). The free tier has request and token limits, so production traffic should include monitoring and a fallback message when the quota is exhausted.

## Game Deployment

The games can be embedded as iframe content.

1. Create a public directory such as `wp-content/uploads/icbc-cup-games/`.
2. Upload `nutrition-runner.html` and `nutrition-plate.html`.
3. Add iframe elements to the relevant WordPress page.

Example:

```html
<iframe
  src="/wp-content/uploads/icbc-cup-games/nutrition-runner.html"
  title="Nutrition Runner game"
  width="100%"
  height="520"
  loading="lazy"
></iframe>
```

## Cache Invalidation

After changing plugin assets:

1. Purge the WordPress page cache.
2. Purge the hosting provider or CDN cache.
3. Reload the site in a private window to verify that no stale JavaScript or CSS is being served.

## Release Checklist

- [ ] PHP files pass `php -l`.
- [ ] JavaScript files pass `node --check`.
- [ ] The API key is absent from Git history and client-side code.
- [ ] The chat works in English and Chinese.
- [ ] Empty, oversized, and failed requests show useful messages.
- [ ] The widget is usable at mobile and desktop widths.
- [ ] Both games load and respond to touch and keyboard input.
- [ ] The public site uses HTTPS.
