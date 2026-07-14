<?php
require_once __DIR__ . '/config.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_FILES['resume'])) {
    json_out(['success' => false, 'error' => 'No file received.'], 400);
}

$file = $_FILES['resume'];
if ($file['error'] !== UPLOAD_ERR_OK) {
    json_out(['success' => false, 'error' => 'Upload failed. Try a smaller file.']);
}

$name = $file['name'];
$ext  = strtolower(pathinfo($name, PATHINFO_EXTENSION));
$tmp  = $file['tmp_name'];

// 5 MB cap
if (filesize($tmp) > 5 * 1024 * 1024) {
    json_out(['success' => false, 'error' => 'File is too large (max 5 MB).']);
}

function extract_txt(string $path): string {
    return file_get_contents($path);
}

function extract_docx(string $path): string {
    $zip = new ZipArchive();
    if ($zip->open($path) !== true) {
        return '';
    }
    $xml = $zip->getFromName('word/document.xml');
    $zip->close();
    if ($xml === false) {
        return '';
    }
    // Paragraph/line breaks become newlines before tags are stripped.
    $xml = str_replace(['</w:p>', '<w:br/>', '<w:br />', '<w:tab/>'], ["\n", "\n", "\n", "\t"], $xml);
    $text = strip_tags($xml);
    return html_entity_decode($text, ENT_QUOTES | ENT_XML1, 'UTF-8');
}

/**
 * OCR text extraction for PNG/JPG images via the Tesseract command-line engine.
 * Requires Tesseract OCR to be installed on the server (see README).
 * Runs with a hard timeout via proc_open so a stalled/misbehaving process
 * (e.g. blocked by a hidden OS prompt) can never hang the request forever.
 */
function extract_image(string $path): string {
    if (!function_exists('proc_open')) {
        return '';
    }
    $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION)) ?: 'png';
    $tmpInput = sys_get_temp_dir() . '/' . uniqid('ocr_', true) . '.' . $ext;
    copy($path, $tmpInput);

    $cmd = escapeshellarg(TESSERACT_CMD) . ' ' . escapeshellarg($tmpInput) . ' stdout -l ' . escapeshellarg(OCR_LANGS);
    $descriptors = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
    $process = @proc_open($cmd, $descriptors, $pipes);

    if (!is_resource($process)) {
        @unlink($tmpInput);
        return '';
    }

    fclose($pipes[0]); // close stdin so the child can never block waiting on input
    stream_set_blocking($pipes[1], false);
    stream_set_blocking($pipes[2], false);

    $output = '';
    $timeoutSeconds = 25;
    $start = time();
    while (true) {
        $output .= stream_get_contents($pipes[1]);
        $status = proc_get_status($process);
        if (!$status['running']) {
            break;
        }
        if (time() - $start > $timeoutSeconds) {
            proc_terminate($process, 9);
            break;
        }
        usleep(150000);
    }
    $output .= stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    proc_close($process);
    @unlink($tmpInput);

    if (stripos($output, 'not recognized') !== false || stripos($output, 'command not found') !== false) {
        return '';
    }
    return trim($output);
}

/**
 * Decodes an ASCII85 (base-85) encoded string, as used by PDF's /ASCII85Decode filter.
 */
function ascii85_decode(string $data): string {
    $data = trim($data);
    if (str_starts_with($data, '<~')) {
        $data = substr($data, 2);
    }
    $end = strpos($data, '~>');
    if ($end !== false) {
        $data = substr($data, 0, $end);
    }
    $data = preg_replace('/\s+/', '', $data);

    $out = '';
    $group = [];
    $len = strlen($data);
    for ($i = 0; $i < $len; $i++) {
        $ch = $data[$i];
        if ($ch === 'z' && count($group) === 0) {
            $out .= "\0\0\0\0";
            continue;
        }
        $group[] = ord($ch) - 33;
        if (count($group) === 5) {
            $out .= ascii85_group_to_bytes($group, 4);
            $group = [];
        }
    }
    if (count($group) > 0) {
        $n = count($group);
        while (count($group) < 5) {
            $group[] = 84; // pad with 'u'
        }
        $out .= substr(ascii85_group_to_bytes($group, 4), 0, $n - 1);
    }
    return $out;
}

function ascii85_group_to_bytes(array $group, int $numBytes): string {
    $value = 0;
    foreach ($group as $g) {
        $value = $value * 85 + $g;
    }
    $bytes = '';
    for ($i = 3; $i >= 0; $i--) {
        $bytes .= chr(($value >> ($i * 8)) & 0xFF);
    }
    return $bytes;
}

/**
 * Minimal, dependency-free PDF text extractor.
 * Handles common cases: uncompressed content streams and streams compressed
 * with FlateDecode and/or ASCII85Decode (chained filters, as many PDF writers
 * — including reportlab — use), extracting Tj / TJ text-showing operators.
 * Scanned (image-only) PDFs will yield little or no text — that's expected
 * without OCR.
 */
function extract_pdf(string $path): string {
    $raw = file_get_contents($path);
    $out = [];

    // Grab every stream ... endstream block, along with its preceding dict.
    if (!preg_match_all('/(<<(?:[^<>]|(?R))*>>)\s*stream\r?\n(.*?)\r?\n?endstream/s', $raw, $matches, PREG_SET_ORDER)) {
        return '';
    }

    foreach ($matches as $m) {
        $dict = $m[1];
        $data = $m[2];

        preg_match('/\/Filter\s*(\[[^\]]*\]|\/\w+)/', $dict, $fm);
        $filterStr  = $fm[1] ?? '';
        $hasAscii85 = stripos($filterStr, 'ASCII85Decode') !== false;
        $hasFlate   = stripos($filterStr, 'FlateDecode') !== false;

        if ($hasAscii85) {
            $data = ascii85_decode($data);
        }
        if ($hasFlate) {
            $decoded = @gzuncompress($data);
            if ($decoded === false) {
                $decoded = @gzinflate(substr($data, 2));
            }
            if ($decoded !== false) {
                $data = $decoded;
            } else {
                continue; // can't decode this stream, skip it
            }
        }

        // Only look at streams that look like page content (contain text ops).
        if (strpos($data, 'BT') === false) {
            continue;
        }

        // Process each BT...ET text object separately so line breaks in the
        // original document are preserved (important for bullet/structure detection).
        if (preg_match_all('/BT(.*?)ET/s', $data, $blocks)) {
            foreach ($blocks[1] as $block) {
                $line = '';
                if (preg_match_all('/\((?:\\\\.|[^()\\\\])*\)\s*Tj/', $block, $tj)) {
                    foreach ($tj[0] as $chunk) {
                        $line .= pdf_unescape(substr($chunk, 1, strrpos($chunk, ')') - 1));
                    }
                }
                if (preg_match_all('/\[(.*?)\]\s*TJ/s', $block, $tjArrays)) {
                    foreach ($tjArrays[1] as $arr) {
                        // Tokenize into strings and numbers, in order, so a large
                        // negative number (a kerning gap PDF writers use in place
                        // of a literal space glyph) can be rendered as a space.
                        preg_match_all('/\((?:\\\\.|[^()\\\\])*\)|-?\d+\.?\d*/', $arr, $tokens);
                        foreach ($tokens[0] as $tok) {
                            if ($tok[0] === '(') {
                                $line .= pdf_unescape(substr($tok, 1, -1));
                            } elseif ((float)$tok <= -100) {
                                $line .= ' ';
                            }
                        }
                    }
                }
                if (trim($line) !== '') {
                    $out[] = $line;
                }
            }
        }
    }

    return implode("\n", $out);
}

function pdf_unescape(string $s): string {
    // Octal escapes (\ddd) represent single characters — decode before anything else.
    $s = preg_replace_callback('/\\\\([0-7]{1,3})/', fn($m) => chr(octdec($m[1])), $s);
    $s = str_replace(['\\n', '\\r', '\\t'], ["\n", "\r", "\t"], $s);
    $s = str_replace(['\\(', '\\)', '\\\\'], ['(', ')', '\\'], $s);
    return $s;
}

$text = '';
try {
    switch ($ext) {
        case 'txt':
            $text = extract_txt($tmp);
            break;
        case 'docx':
            $text = extract_docx($tmp);
            break;
        case 'pdf':
            $text = extract_pdf($tmp);
            break;
        case 'png':
        case 'jpg':
        case 'jpeg':
            $text = extract_image($tmp);
            if ($text === '') {
                json_out([
                    'success' => false,
                    'error'   => 'OCR could not read this image. Make sure Tesseract OCR is installed on the server (see README), and that the image is clear and not too small.',
                ]);
            }
            break;
        default:
            json_out(['success' => false, 'error' => 'Unsupported file type. Upload a .pdf, .docx, .png, .jpg, or .txt file.']);
    }
} catch (Throwable $e) {
    json_out(['success' => false, 'error' => 'Could not read that file.'], 500);
}

$text = trim(preg_replace('/[ \t]+/', ' ', $text ?? ''));

if (mb_strlen($text) < 30) {
    json_out([
        'success' => false,
        'error'   => 'Could not extract readable text from that file. If it\'s a scanned/image PDF, paste the text manually instead.',
    ]);
}

json_out(['success' => true, 'text' => $text, 'fileName' => $name]);
