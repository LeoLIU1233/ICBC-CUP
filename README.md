# ICBC CUP | Children's AI Nutrition Platform

Competition-focused build of an evidence-informed, child-friendly nutrition platform. The repository contains the project's original application code, reorganized into a maintainable structure for the ICBC CUP development cycle.

**Live prototype:** [kids-nutrition-fun.com](https://kids-nutrition-fun.com/)

![Competition prototype](https://img.shields.io/badge/status-competition%20prototype-b31b1b)
![WordPress](https://img.shields.io/badge/WordPress-6.x-21759b)
![PHP](https://img.shields.io/badge/PHP-8.x-777bb4)
![Gemini](https://img.shields.io/badge/Google%20Gemini-3.1%20Flash--Lite-4285f4)

## Overview

The platform brings nutrition guidance, recipe discovery, and interactive learning into one accessible web experience for children aged 3-12 and their parents. This repository preserves the custom components that distinguish the product from a standard WordPress site:

- **Nutri AI Assistant:** A bilingual chatbot available site-wide through a custom WordPress plugin.
- **Nutrition Runner:** A browser-based action game that teaches healthy food choices.
- **Nutrition Plate Builder:** A drag-and-drop game based on balanced meal composition.
- **Supporting documentation:** Architecture, deployment, security, and migration notes for the ICBC CUP build.

The site itself uses WordPress, Elementor, WooCommerce, and MySQL. Third-party installations and generated backups are intentionally excluded from this repository so that the source is easier to review, version, and maintain.

## Technical Highlights

- Custom PHP integration with the Google Gemini API and Gemini 3.1 Flash-Lite.
- Server-side API-key storage; credentials are never exposed to browser JavaScript.
- WordPress nonce validation and escaped chat output.
- Bilingual English/Chinese conversation flow with recent-message context.
- Responsive, accessible chatbot interface with loading and error states.
- Self-contained HTML5 Canvas games with no third-party JavaScript dependencies.
- Clear separation between competition application code and WordPress platform dependencies.

## Repository Structure

```text
.
├── docs/
│   ├── ARCHITECTURE.md
│   ├── DEPLOYMENT.md
│   ├── MIGRATION.md
│   └── SECURITY.md
└── src/
    ├── games/
    │   ├── nutrition-plate.html
    │   └── nutrition-runner.html
    └── wordpress-plugin/
        └── icbc-cup-nutri-ai/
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
5. Confirm that the chatbot widget appears on the public site.

If upgrading from the first repository baseline, re-enter the key because the Gemini configuration uses a new option name and does not reuse the retired provider credential.

### Run the Games

The game files are standalone HTML applications. Open either file directly in a browser for local testing, or upload the files to a public web directory and embed them with an iframe.

```text
src/games/nutrition-runner.html
src/games/nutrition-plate.html
```

## AI Request Flow

```text
Browser chat widget
        |
        | WordPress AJAX + nonce
        v
Custom PHP plugin
        |
        | Server-side API key
        v
Google Gemini API
        |
        | Gemini 3.1 Flash-Lite response
        v
Escaped bilingual reply in the widget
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

The current build establishes a working technical baseline for ICBC CUP development on the Gemini free tier. The next iteration can focus on competition-specific product positioning, verified knowledge grounding, systematic chatbot evaluation, rate-limit handling, and data/privacy hardening.
