<?php
/**
 * Plugin Name: ICBC CUP - Nutri AI Assistant
 * Description: ICBC CUP bilingual nutrition assistant with retrieval-augmented generation and Google Gemini.
 * Version: 0.3.0
 * Requires at least: 6.0
 * Requires PHP: 8.0
 * Author: LIU Yibo
 */
if (!defined('ABSPATH')) exit;

require_once __DIR__ . '/includes/class-icbc-cup-nutri-knowledge-base.php';
require_once __DIR__ . '/includes/class-icbc-cup-nutri-rag-service.php';

add_action('admin_menu', function () {
    add_options_page('Nutri AI Settings', 'Nutri AI', 'manage_options', 'icbc-cup-nutri', 'kids_chatbot_settings_page');
});

add_action('admin_init', function () {
    register_setting('icbc_cup_nutri_settings', 'icbc_cup_gemini_api_key', [
        'type'              => 'string',
        'sanitize_callback' => 'sanitize_text_field',
        'default'           => '',
        'show_in_rest'      => false,
    ]);

    register_setting('icbc_cup_nutri_settings', 'icbc_cup_nutri_rag_enabled', [
        'type'              => 'boolean',
        'sanitize_callback' => static fn($value): bool => (bool) absint($value),
        'default'           => true,
        'show_in_rest'      => false,
    ]);
});

function icbc_cup_nutri_get_rag_service(): ?ICBC_CUP_Nutri_RAG_Service {
    static $service = null;
    static $initialized = false;

    if ($initialized) return $service;
    $initialized = true;

    try {
        $knowledge_base = new ICBC_CUP_Nutri_Knowledge_Base(__DIR__ . '/knowledge/nutrition.json');
        $service = new ICBC_CUP_Nutri_RAG_Service($knowledge_base);
    } catch (Throwable $error) {
        $service = null;
    }

    return $service;
}

function kids_chatbot_settings_page() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('You do not have permission to access this page.', 'icbc-cup-nutri-ai'));
    }

    $api_key = get_option('icbc_cup_gemini_api_key', '');
    $rag_service = icbc_cup_nutri_get_rag_service();
    ?>
    <div class="wrap">
        <h1>ICBC CUP | Nutri AI Assistant</h1>
        <p>Connect the public chatbot widget to the Google Gemini API.</p>
        <form method="post" action="options.php">
            <?php settings_fields('icbc_cup_nutri_settings'); ?>
            <table class="form-table">
                <tr>
                    <th scope="row">Google AI Studio API Key</th>
                    <td>
                        <input type="password" name="icbc_cup_gemini_api_key"
                               value="<?php echo esc_attr($api_key); ?>"
                               style="width:480px" placeholder="Paste your Gemini API key here..." />
                        <p class="description">
                            Model: <code>gemini-3.1-flash-lite</code> |
                            Create a key at <a href="https://aistudio.google.com/apikey" target="_blank" rel="noopener noreferrer">Google AI Studio</a>
                        </p>
                        <p>
                            <label>
                                <input type="hidden" name="icbc_cup_nutri_rag_enabled" value="0" />
                                <input type="checkbox" name="icbc_cup_nutri_rag_enabled" value="1"
                                    <?php checked(1, (int) get_option('icbc_cup_nutri_rag_enabled', 1)); ?> />
                                Enable knowledge-base retrieval and cited answers
                            </label>
                        </p>
                        <p class="description">
                            When retrieval fails or finds no relevant content, the assistant automatically falls back to the normal Gemini conversation flow.
                        </p>
                        <p class="description">
                            Knowledge base:
                            <?php if ($rag_service instanceof ICBC_CUP_Nutri_RAG_Service): ?>
                                <strong><?php echo esc_html((string) $rag_service->knowledge_count()); ?> documents indexed</strong>
                            <?php else: ?>
                                <strong>unavailable</strong> - the assistant will use the standard Gemini path.
                            <?php endif; ?>
                        </p>
                    </td>
                </tr>
            </table>
            <?php submit_button('Save Settings'); ?>
        </form>
    </div>
    <?php
}

add_action('wp_ajax_kids_chatbot_message', 'kids_chatbot_handle_message');
add_action('wp_ajax_nopriv_kids_chatbot_message', 'kids_chatbot_handle_message');

function kids_chatbot_handle_message() {
    check_ajax_referer('kids_chatbot_nonce', 'nonce');
    $api_key = get_option('icbc_cup_gemini_api_key', '');
    if (empty($api_key)) wp_send_json_error(['message' => 'API key not configured.']);

    $user_message = sanitize_text_field(wp_unslash($_POST['message'] ?? ''));
    $history      = isset($_POST['history']) && is_array($_POST['history'])
        ? wp_unslash($_POST['history'])
        : [];
    if (empty($user_message)) wp_send_json_error(['message' => 'Empty message.']);
    if (mb_strlen($user_message) > 500) wp_send_json_error(['message' => 'Please keep each question under 500 characters.']);

    $system_prompt = "You are Nutri, a friendly bilingual (English & Chinese) nutrition assistant for Kids Nutrition Fun (https://kids-nutrition-fun.com/), helping parents raise healthy children aged 3-12.
- Answer questions about children's nutrition, recipes, food allergies, healthy eating habits
- Always reply in the SAME language the user writes in (Chinese or English)
- Follow WHO & CDC guidelines
- Keep answers practical and under 150 words
- Do not diagnose medical conditions. For severe symptoms, suspected allergies, or urgent concerns, advise the user to contact a qualified healthcare professional
- Recommend website features: personalized recipes, fun games, progress reports, free signup at https://kids-nutrition-fun.com/login";

    $system_prompt = ICBC_CUP_Nutri_RAG_Service::apply_safety_guardrails($system_prompt, $user_message);
    $rag_sources = [];

    if ((bool) get_option('icbc_cup_nutri_rag_enabled', 1)) {
        $rag_service = icbc_cup_nutri_get_rag_service();
        if ($rag_service instanceof ICBC_CUP_Nutri_RAG_Service) {
            $cache_key = 'icbc_cup_nutri_rag_' . md5(
                strtolower($user_message) . '|' . $rag_service->knowledge_version()
            );
            $matches = get_transient($cache_key);

            try {
                if (!is_array($matches)) {
                    $matches = $rag_service->retrieve($user_message, 4);
                    set_transient($cache_key, $matches, 5 * MINUTE_IN_SECONDS);
                }
                $system_prompt = $rag_service->augment_system_prompt($system_prompt, $matches);
                $rag_sources = ICBC_CUP_Nutri_RAG_Service::sources($matches);
            } catch (Throwable $error) {
                $matches = [];
                $rag_sources = [];
            }
        }
    }

    $contents = [];
    foreach (array_slice($history, -6) as $h) {
        if (!is_array($h) || !isset($h['role'], $h['content'])) continue;

        $role = sanitize_key($h['role']);
        $content = sanitize_text_field($h['content']);
        if (in_array($role, ['user', 'assistant'], true) && $content !== '') {
            $contents[] = [
                'role'  => $role === 'assistant' ? 'model' : 'user',
                'parts' => [['text' => $content]],
            ];
        }
    }
    $contents[] = ['role' => 'user', 'parts' => [['text' => $user_message]]];

    $model = apply_filters('icbc_cup_nutri_model', 'gemini-3.1-flash-lite');
    $endpoint = 'https://generativelanguage.googleapis.com/v1beta/models/'
        . rawurlencode($model)
        . ':generateContent';

    $response = wp_remote_post($endpoint, [
        'timeout' => 30,
        'headers' => [
            'x-goog-api-key' => $api_key,
            'Content-Type'   => 'application/json',
        ],
        'body' => wp_json_encode([
            'systemInstruction' => [
                'parts' => [['text' => $system_prompt]],
            ],
            'contents' => $contents,
            'generationConfig' => [
                'temperature'     => 0.4,
                'maxOutputTokens' => 400,
            ],
        ]),
    ]);

    if (is_wp_error($response)) wp_send_json_error(['message' => 'Connection error: ' . $response->get_error_message()]);

    $http_code = wp_remote_retrieve_response_code($response);
    $body      = json_decode(wp_remote_retrieve_body($response), true);
    if (!is_array($body)) $body = [];

    if ($http_code === 429) {
        wp_send_json_error(['message' => 'Gemini rate limit reached. Please wait a moment and try again.']);
    }
    if (in_array($http_code, [401, 403], true)) {
        wp_send_json_error(['message' => 'The Gemini API key is invalid or does not have access to this model.']);
    }
    if ($http_code >= 500) {
        wp_send_json_error(['message' => 'The Gemini service is temporarily unavailable. Please try again.']);
    }
    if ($http_code < 200 || $http_code >= 300) {
        wp_send_json_error(['message' => 'The Gemini request was rejected. Please verify the API key and model configuration.']);
    }

    $parts = $body['candidates'][0]['content']['parts'] ?? [];
    $reply = '';
    foreach ($parts as $part) {
        if (isset($part['text'])) $reply .= $part['text'];
    }

    $block_reason = $body['promptFeedback']['blockReason'] ?? '';
    $finish_reason = $body['candidates'][0]['finishReason'] ?? '';
    if (empty($reply) && ($block_reason || $finish_reason === 'SAFETY')) {
        wp_send_json_error(['message' => 'This question was blocked by Gemini safety filters.']);
    }
    if (empty($reply)) wp_send_json_error(['message' => 'No response. Please try again.']);
    wp_send_json_success([
        'message' => $reply,
        'sources' => $rag_sources,
    ]);
}

add_action('wp_enqueue_scripts', function () {
    wp_enqueue_style('kids-chatbot-style', plugin_dir_url(__FILE__) . 'nutri-chat.css', [], '0.3.0');
    wp_enqueue_script('kids-chatbot-script', plugin_dir_url(__FILE__) . 'nutri-chat.js', ['jquery'], '0.3.0', true);
    wp_localize_script('kids-chatbot-script', 'kidsChatbot', [
        'ajaxUrl' => admin_url('admin-ajax.php'),
        'nonce'   => wp_create_nonce('kids_chatbot_nonce'),
    ]);
});

add_action('wp_footer', function () { ?>
<div id="kids-chatbot-widget">
    <button id="kids-chatbot-toggle" type="button" aria-label="Open chat" aria-controls="kids-chatbot-window" aria-expanded="false">
        <!-- Apple SVG drawn inline: red body + green leaf + stem + shine, no font needed -->
        <svg class="chat-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64" width="34" height="34" aria-hidden="true">
            <!-- Apple body left half -->
            <path d="M32 18 C16 18 10 30 10 40 C10 52 18 58 26 58 C29 58 31 56 32 56 C33 56 35 58 38 58 C46 58 54 52 54 40 C54 30 48 18 32 18Z" fill="#e53935"/>
            <!-- Highlight shine -->
            <ellipse cx="22" cy="30" rx="5" ry="8" fill="#ef9a9a" opacity="0.45"/>
            <!-- Stem -->
            <path d="M32 18 Q34 10 40 11" stroke="#5D4037" stroke-width="2.5" fill="none" stroke-linecap="round"/>
            <!-- Leaf -->
            <path d="M34 14 Q42 8 44 16 Q38 18 34 14Z" fill="#43A047"/>
        </svg>
        <!-- Close X (shown when open) -->
        <svg class="close-icon" style="display:none" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="white" stroke-width="2.8" stroke-linecap="round" aria-hidden="true">
            <line x1="18" y1="6" x2="6" y2="18"/>
            <line x1="6" y1="6" x2="18" y2="18"/>
        </svg>
        <span class="notif-badge">1</span>
    </button>

    <div id="kids-chatbot-window" role="dialog" aria-label="Nutri assistant" style="display:none">
        <div id="kids-chatbot-header">
            <div class="header-info">
                <div class="avatar">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 40 40" width="26" height="26" aria-hidden="true">
                        <circle cx="14" cy="15" r="10" fill="#81C784"/>
                        <circle cx="26" cy="13" r="9" fill="#66BB6A"/>
                        <circle cx="20" cy="11" r="8" fill="#A5D6A7"/>
                        <rect x="18" y="23" width="4" height="11" rx="2" fill="#388E3C"/>
                    </svg>
                </div>
                <div>
                    <div class="bot-name">Nutri Assistant</div>
                    <div class="bot-status">&#9679; Online / &#22312;&#32447;</div>
                </div>
            </div>
            <button id="kids-chatbot-close" type="button" aria-label="Close chat">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="white" stroke-width="2.8" stroke-linecap="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18"/>
                    <line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            </button>
        </div>

        <div id="kids-chatbot-messages" aria-live="polite">
            <div class="message bot-message">
                <div class="message-bubble">
                    Hi! I'm Nutri, your kids' nutrition assistant!<br><br>
                    &#20320;&#22909;&#65281;&#25105;&#26159; Nutri&#65292;&#24744;&#30340;&#20799;&#31461;&#33829;&#20859;&#23567;&#21161;&#25163;&#65281;<br><br>
                    Ask me anything about healthy eating for your child!
                </div>
            </div>
        </div>

        <div id="kids-chatbot-input-area">
            <input type="text" id="kids-chatbot-input"
                   placeholder="Ask a question... / &#35831;&#36755;&#20837;&#38382;&#39064;..."
                   autocomplete="off" maxlength="500" aria-label="Chat message" />
            <button id="kids-chatbot-send" type="button" aria-label="Send message">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="22" y1="2" x2="11" y2="13"></line>
                    <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                </svg>
            </button>
        </div>
        <div id="kids-chatbot-footer">Powered by ICBC CUP AI</div>
    </div>
</div>
<?php });
