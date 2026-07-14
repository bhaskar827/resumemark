<?php
/**
 * Lightweight language detection + translation.
 *
 * Uses Google's public "gtx" translate endpoint, which requires no API key
 * and works for personal/low-volume use. It needs outbound internet access
 * from the server. It is not an official/guaranteed API — for production or
 * high-volume use, swap translate_chunk() below to call a paid provider
 * (Google Cloud Translate, DeepL, Azure Translator, etc.) with the same
 * function signature and nothing else in the app needs to change.
 */

define('TRANSLATE_ENDPOINT', 'https://translate.googleapis.com/translate_a/single');

/**
 * Detects the language of $text and, if it isn't English, translates it.
 * Returns:
 *   lang       - detected ISO language code (e.g. 'es', 'fr', 'en')
 *   langName   - human-readable name (e.g. 'Spanish')
 *   text       - English text (translated, or the original if already English
 *                or if translation failed)
 *   translated - bool, true if translation actually happened
 */
function detect_and_translate(string $text): array {
    $chunks = chunk_text_for_translation($text, 1800);
    $translatedParts = [];
    $detectedLang = 'en';
    $anySucceeded = false;

    foreach ($chunks as $i => $chunk) {
        $result = translate_chunk($chunk, 'auto', 'en');
        if ($result === null) {
            // Translation unavailable (offline, blocked, rate-limited) — keep
            // the original chunk so we never lose the person's resume content.
            $translatedParts[] = $chunk;
            continue;
        }
        $anySucceeded = true;
        $translatedParts[] = $result['text'];
        if ($i === 0 && !empty($result['lang'])) {
            $detectedLang = $result['lang'];
        }
    }

    $translated = $anySucceeded && $detectedLang !== 'en';

    return [
        'lang'       => $detectedLang,
        'langName'   => language_name($detectedLang),
        'text'       => $translated ? implode("\n", $translatedParts) : $text,
        'translated' => $translated,
    ];
}

/** Splits text into chunks under $maxChars, breaking on line boundaries. */
function chunk_text_for_translation(string $text, int $maxChars): array {
    $lines = explode("\n", $text);
    $chunks = [];
    $current = '';
    foreach ($lines as $line) {
        if (mb_strlen($current) + mb_strlen($line) + 1 > $maxChars && $current !== '') {
            $chunks[] = $current;
            $current = $line;
        } else {
            $current .= ($current === '' ? '' : "\n") . $line;
        }
    }
    if ($current !== '') {
        $chunks[] = $current;
    }
    return $chunks ?: [$text];
}

/** Translates one chunk. Returns ['lang' => ..., 'text' => ...] or null on failure. */
function translate_chunk(string $text, string $source, string $target): ?array {
    if (trim($text) === '') {
        return ['lang' => $target, 'text' => ''];
    }
    if (!function_exists('curl_init')) {
        return null;
    }

    $url = TRANSLATE_ENDPOINT . '?' . http_build_query([
        'client' => 'gtx',
        'sl'     => $source,
        'tl'     => $target,
        'dt'     => 't',
        'q'      => $text,
    ]);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_USERAGENT      => 'Mozilla/5.0',
        CURLOPT_SSL_VERIFYPEER => true,
    ]);
    $response = curl_exec($ch);
    $failed = ($response === false) || curl_errno($ch);
    curl_close($ch);

    if ($failed) {
        return null;
    }

    $data = json_decode($response, true);
    if (!is_array($data) || empty($data[0])) {
        return null;
    }

    $translated = '';
    foreach ($data[0] as $segment) {
        $translated .= $segment[0] ?? '';
    }
    $detectedLang = $data[2] ?? $target;

    return ['lang' => $detectedLang, 'text' => $translated];
}

/** Human-readable names for common language codes, for display in the UI. */
function language_name(string $code): string {
    $names = [
        'en' => 'English', 'es' => 'Spanish', 'fr' => 'French', 'de' => 'German',
        'it' => 'Italian', 'pt' => 'Portuguese', 'nl' => 'Dutch', 'ru' => 'Russian',
        'zh-CN' => 'Chinese (Simplified)', 'zh-TW' => 'Chinese (Traditional)', 'zh' => 'Chinese',
        'ja' => 'Japanese', 'ko' => 'Korean', 'ar' => 'Arabic', 'hi' => 'Hindi',
        'bn' => 'Bengali', 'ur' => 'Urdu', 'tr' => 'Turkish', 'vi' => 'Vietnamese',
        'th' => 'Thai', 'id' => 'Indonesian', 'ta' => 'Tamil', 'te' => 'Telugu',
        'mr' => 'Marathi', 'gu' => 'Gujarati', 'pa' => 'Punjabi', 'pl' => 'Polish',
        'uk' => 'Ukrainian', 'ro' => 'Romanian', 'el' => 'Greek', 'he' => 'Hebrew',
        'fa' => 'Persian', 'sw' => 'Swahili', 'sv' => 'Swedish', 'no' => 'Norwegian',
        'da' => 'Danish', 'fi' => 'Finnish', 'cs' => 'Czech', 'hu' => 'Hungarian',
    ];
    return $names[$code] ?? strtoupper($code);
}
