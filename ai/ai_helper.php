<?php

/**
 * Potong teks panjang dengan aman (jalan walau ekstensi mbstring tidak aktif di hosting).
 */
function ai_cut_text(string $text, int $maxLength): string
{
    if (function_exists('mb_substr')) {
        return mb_substr($text, 0, $maxLength, 'UTF-8');
    }
    return substr($text, 0, $maxLength);
}

/**
 * Catat hasil panggilan AI (sukses maupun gagal) ke tabel ai_logs.
 * Dibungkus try/catch agar error logging tidak pernah menggagalkan CRUD utama.
 */
function ai_log(
    mysqli $conn,
    string $targetType,
    ?int $targetId,
    string $fitur,
    string $provider,
    string $status,
    ?int $httpCode = null,
    ?string $errorMessage = null
): void {
    $allowedTargets = ['article', 'gallery', 'other'];
    if (!in_array($targetType, $allowedTargets, true)) {
        $targetType = 'other';
    }

    $fitur    = ai_cut_text(trim($fitur), 30);
    $provider = ai_cut_text(trim($provider), 30);
    $status   = ai_cut_text(trim($status), 30);
    $errorMsg = $errorMessage !== null ? ai_cut_text(trim($errorMessage), 500) : null;

    try {
        $stmt = $conn->prepare(
            "INSERT INTO ai_logs (target_type, target_id, fitur, provider, status, http_code, error_message)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        if (!$stmt) {
            return;
        }
        $stmt->bind_param(
            'sisssis',
            $targetType,
            $targetId,
            $fitur,
            $provider,
            $status,
            $httpCode,
            $errorMsg
        );
        $stmt->execute();
        $stmt->close();
    } catch (Throwable $e) {
        error_log('Gagal menulis ai_logs: ' . $e->getMessage());
    }
}

/**
 * Moderasi kelayakan gambar & saran tag menggunakan Gemini REST API (cURL).
 * Selalu mengembalikan array seragam:
 *   [
 *     'ok'        => bool,
 *     'status'    => string, // 'success'|'disabled'|'file_error'|'file_too_large'|'invalid_image'|'config_error'|'curl_error'|'http_error'|'safety_blocked'|'invalid_json'
 *     'http_code' => ?int,
 *     'error'     => ?string,
 *     'data'      => ?array  // ['label', 'score', 'decision', 'note', 'tags']
 *   ]
 */
function ai_moderate_image(string $imagePath, array $config): array
{
    $enabled = !empty($config['enabled']);
    $apiKey  = trim((string) ($config['api_key'] ?? ''));
    $model   = trim((string) ($config['model'] ?? ''));
    $model   = preg_replace('#^models/#', '', $model);
    $timeout = max(5, (int) ($config['timeout'] ?? 20));

    // 1. Cek apakah fitur AI diaktifkan dan konfigurasi lengkap
    if (!$enabled || $apiKey === '') {
        return [
            'ok'        => false,
            'status'    => 'disabled',
            'http_code' => null,
            'error'     => 'Fitur AI dinonaktifkan atau API key kosong.',
            'data'      => null,
        ];
    }

    if ($model === '') {
        return [
            'ok'        => false,
            'status'    => 'config_error',
            'http_code' => null,
            'error'     => 'Nama model AI belum diatur.',
            'data'      => null,
        ];
    }

    // 2. Cek file gambar & MIME asli (bukan cuma percaya ekstensi nama file)
    if (!file_exists($imagePath) || !is_readable($imagePath)) {
        return [
            'ok'        => false,
            'status'    => 'file_error',
            'http_code' => null,
            'error'     => 'File gambar tidak ditemukan atau tidak bisa dibaca.',
            'data'      => null,
        ];
    }

    $fileSize = filesize($imagePath);
    if ($fileSize === false || $fileSize > 4 * 1024 * 1024) {
        return [
            'ok'        => false,
            'status'    => 'file_too_large',
            'http_code' => null,
            'error'     => 'Ukuran file melebihi batas aman 4MB untuk dikirim ke API.',
            'data'      => null,
        ];
    }

    $imgInfo      = @getimagesize($imagePath);
    $mime         = $imgInfo['mime'] ?? '';
    $allowedMimes = ['image/jpeg', 'image/png', 'image/gif'];
    if (!in_array($mime, $allowedMimes, true)) {
        return [
            'ok'        => false,
            'status'    => 'invalid_image',
            'http_code' => null,
            'error'     => 'Format gambar asli tidak didukung atau file rusak.',
            'data'      => null,
        ];
    }

    $rawBytes = file_get_contents($imagePath);
    if ($rawBytes === false) {
        return [
            'ok'        => false,
            'status'    => 'file_error',
            'http_code' => null,
            'error'     => 'Gagal membaca isi file gambar.',
            'data'      => null,
        ];
    }

    // 3. Susun prompt klasifikasi & payload JSON Gemini
    $prompt = "Lakukan klasifikasi kelayakan gambar untuk website jurnal harian.\n"
        . "Periksa apakah mengandung: konten_dewasa, kekerasan, atau benda_berbahaya.\n"
        . "Balas HANYA JSON valid dengan format persis berikut:\n"
        . "{\n"
        . "  \"label\": \"aman\",\n"
        . "  \"score\": 0.95,\n"
        . "  \"decision\": \"terbit\",\n"
        . "  \"note\": \"alasan singkat maksimal 1 kalimat\",\n"
        . "  \"tags\": [\"tag1\", \"tag2\", \"tag3\"]\n"
        . "}\n"
        . "Aturan:\n"
        . "- label hanya boleh: aman, konten_dewasa, kekerasan, atau benda_berbahaya.\n"
        // . "- score berupa angka desimal 0.00 sampai 1.00.\n"
        . "- score berupa angka desimal 0.00 sampai 1.00 (tingkat keyakinan atas label yang dipilih).\n"
        . "- decision hanya boleh: terbit (jika aman), review_manual (jika ragu), atau tolak (jika tidak pantas).\n"
        . "- tags berisi 2 sampai 4 kata topik umum huruf kecil yang tepat (hindari menebak nama lokasi spesifik jika tidak jelas).";

    $url = 'https://generativelanguage.googleapis.com/v1beta/models/'
        . rawurlencode($model)
        . ':generateContent';

    $payload = [
        'contents' => [
            [
                'parts' => [
                    ['text' => $prompt],
                    [
                        'inline_data' => [
                            'mime_type' => $mime,
                            'data'      => base64_encode($rawBytes),
                        ],
                    ],
                ],
            ],
        ],
        'generationConfig' => [
            'responseMimeType' => 'application/json',
        ],
    ];

    // 4. Kirim request lewat cURL
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_TIMEOUT        => $timeout,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'x-goog-api-key: ' . $apiKey,
        ],
        CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE),
    ]);

    $response = curl_exec($ch);
    $curlErr  = curl_error($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($response === false || $curlErr !== '') {
        return [
            'ok'        => false,
            'status'    => 'curl_error',
            'http_code' => $httpCode > 0 ? $httpCode : null,
            'error'     => $curlErr !== '' ? $curlErr : 'Gagal menghubungi server AI.',
            'data'      => null,
        ];
    }

    $envelope = json_decode($response, true);

    if ($httpCode !== 200) {
        $apiMsg = $envelope['error']['message'] ?? ('HTTP Error ' . $httpCode);
        return [
            'ok'        => false,
            'status'    => 'http_error',
            'http_code' => $httpCode,
            'error'     => (string) $apiMsg,
            'data'      => null,
        ];
    }

    // 5. Cek apakah diblokir filter keamanan internal API sebelum menghasilkan teks
    $blockReason  = $envelope['promptFeedback']['blockReason'] ?? null;
    $finishReason = $envelope['candidates'][0]['finishReason'] ?? null;
    if ($blockReason !== null || $finishReason === 'SAFETY') {
        return [
            'ok'        => false,
            'status'    => 'safety_blocked',
            'http_code' => $httpCode,
            'error'     => 'Respons diblokir filter keamanan API: ' . ($blockReason ?? $finishReason),
            'data'      => null,
        ];
    }

    // 6. Ekstrak teks JSON dari AI lalu validasi ketat setiap field-nya
    $aiText = $envelope['candidates'][0]['content']['parts'][0]['text'] ?? null;
    if (!is_string($aiText) || trim($aiText) === '') {
        return [
            'ok'        => false,
            'status'    => 'invalid_json',
            'http_code' => $httpCode,
            'error'     => 'Respons API tidak memuat teks JSON.',
            'data'      => null,
        ];
    }

    $cleanJson = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', trim($aiText));
    $parsed    = json_decode($cleanJson, true);
    if (json_last_error() !== JSON_ERROR_NONE || !is_array($parsed)) {
        return [
            'ok'        => false,
            'status'    => 'invalid_json',
            'http_code' => $httpCode,
            'error'     => 'JSON dari AI tidak valid: ' . json_last_error_msg(),
            'data'      => null,
        ];
    }

    $allowedLabels    = ['aman', 'konten_dewasa', 'kekerasan', 'benda_berbahaya'];
    $allowedDecisions = ['terbit', 'review_manual', 'tolak'];

    $label    = strtolower(trim((string) ($parsed['label'] ?? '')));
    $decision = strtolower(trim((string) ($parsed['decision'] ?? '')));
    $scoreRaw = $parsed['score'] ?? null;

    if (!in_array($label, $allowedLabels, true) || !in_array($decision, $allowedDecisions, true) || !is_numeric($scoreRaw)) {
        return [
            'ok'        => false,
            'status'    => 'invalid_json',
            'http_code' => $httpCode,
            'error'     => 'Field label, decision, atau score tidak sesuai format yang diminta.',
            'data'      => null,
        ];
    }

    $score = round(max(0.0, min(1.0, (float) $scoreRaw)), 2);
    $note  = isset($parsed['note']) && is_string($parsed['note'])
        ? ai_cut_text(trim($parsed['note']), 250)
        : '';
    // Validasi konsistensi label + ambang keyakinan di sisi server
    $rawDecision = $decision;
    if ($label === 'aman') {
        $decision = ($score >= 0.70) ? 'terbit' : 'review_manual';
    } else {
        // konten_dewasa, kekerasan, atau benda_berbahaya
        $decision = ($score >= 0.75) ? 'tolak' : 'review_manual';
    }

    if ($decision !== $rawDecision) {
        $note = ai_cut_text(
            trim("[Koreksi sistem: AI mengusulkan {$rawDecision}] " . $note),
            250
        );
    }
    $tags = [];
    if (isset($parsed['tags']) && is_array($parsed['tags'])) {
        foreach ($parsed['tags'] as $tag) {
            if (!is_string($tag)) {
                continue;
            }
            $cleanTag = ai_cut_text(strtolower(trim($tag)), 40);
            if ($cleanTag !== '') {
                $tags[] = $cleanTag;
            }
        }
        $tags = array_slice(array_values(array_unique($tags)), 0, 4);
    }

    return [
        'ok'        => true,
        'status'    => 'success',
        'http_code' => $httpCode,
        'error'     => null,
        'data'      => [
            'label'    => $label,
            'score'    => $score,
            'decision' => $decision,
            'note'     => $note,
            'tags'     => $tags,
        ],
    ];
}
