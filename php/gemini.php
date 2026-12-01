<?php
// Utilidades para hablar con la IA. Lo usan leer.php (imagen) y resolver.php / similar.php (texto).
// El archivo se sigue llamando gemini.php y la función pedir_a_gemini() para no tocar a quienes la usan,
// pero ahora habla con DeepSeek (API compatible con OpenAI). Las constantes están en config.php.
require_once __DIR__ . '/config.php';

// Envía una respuesta JSON al navegador y termina.
function responder($datos, $codigo = 200) {
    http_response_code($codigo);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// Limita las peticiones por usuario para cuidar la cuota de la API (1 cada $segundos).
// Debe llamarse con la sesión ya iniciada.
function limitar_peticiones($segundos = 4) {
    $ahora = time();
    $ultima = $_SESSION['ultima_peticion_ia'] ?? 0;
    if ($ahora - $ultima < $segundos) {
        responder(['ok' => false, 'mensaje' => 'Espera unos segundos antes de volver a intentarlo.'], 429);
    }
    $_SESSION['ultima_peticion_ia'] = $ahora;
}

// Convierte las "partes" (formato que usan leer.php y compañía) al formato de mensajes de DeepSeek:
//   ['text' => '...']                                   -> {type: text}
//   ['inline_data' => ['mime_type' =>, 'data' =>]]      -> {type: image_url} con data URI
function partes_a_contenido($partes) {
    $contenido = [];
    foreach ($partes as $parte) {
        if (isset($parte['text'])) {
            $contenido[] = ['type' => 'text', 'text' => $parte['text']];
        } elseif (isset($parte['inline_data'])) {
            $mime = $parte['inline_data']['mime_type'];
            $contenido[] = ['type' => 'image_url', 'image_url' => ['url' => 'data:' . $mime . ';base64,' . $parte['inline_data']['data']]];
        }
    }
    return $contenido;
}

// Hace UNA llamada a DeepSeek. Devuelve [codigo_http, cuerpo, error_curl].
function llamar_modelo($partes, $temperatura) {
    $contenido = partes_a_contenido($partes);
    // Solo texto: se manda como cadena simple; con imagen, como lista de partes
    $soloTexto = count($contenido) === 1 && $contenido[0]['type'] === 'text';
    $cuerpo = [
        'model' => DEEPSEEK_MODELO,
        'messages' => [['role' => 'user', 'content' => $soloTexto ? $contenido[0]['text'] : $contenido]],
        'response_format' => ['type' => 'json_object'],
        'temperature' => $temperatura,
    ];
    $ch = curl_init('https://api.deepseek.com/chat/completions');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 60,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . DEEPSEEK_API_KEY,
        ],
        CURLOPT_POSTFIELDS => json_encode($cuerpo),
    ]);
    $respuesta = curl_exec($ch);
    $codigo = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    return [$codigo, $respuesta, $error];
}

// Pide algo a la IA con un reintento si el servicio está saturado.
// Devuelve ['ok'=>true, 'json'=>array] o ['ok'=>false, 'mensaje'=>string].
function pedir_a_gemini($partes, $temperatura = 0.1) {
    if (DEEPSEEK_API_KEY === 'PON_AQUI_TU_API_KEY') {
        return ['ok' => false, 'mensaje' => 'Falta poner la API key en php/config.php.'];
    }

    [$codigo, $respuesta, $errorCurl] = llamar_modelo($partes, $temperatura);

    // 429 (demasiadas peticiones), 5xx o fallo de red: puede ser momentáneo, se reintenta UNA vez
    if ($respuesta === false || $codigo === 429 || $codigo >= 500) {
        sleep(2);
        [$codigo, $respuesta, $errorCurl] = llamar_modelo($partes, $temperatura);
    }

    if ($codigo !== 200) {
        if ($respuesta === false) {
            return ['ok' => false, 'mensaje' => 'No se pudo conectar con la IA. Revisa tu conexión a internet. (' . $errorCurl . ')'];
        }
        if ($codigo === 401) {
            return ['ok' => false, 'mensaje' => 'La IA rechazó la API key (HTTP 401). Revisa la clave en php/config.php.'];
        }
        if ($codigo === 402) {
            return ['ok' => false, 'mensaje' => 'La cuenta de la IA se quedó sin saldo (HTTP 402). Hay que recargarla en DeepSeek.'];
        }
        if ($codigo === 400 || $codigo === 422) {
            return ['ok' => false, 'mensaje' => 'La IA rechazó la petición (HTTP ' . $codigo . ').'];
        }
        if ($codigo === 429) {
            return ['ok' => false, 'mensaje' => 'La IA recibió demasiadas peticiones. Intenta de nuevo en unos segundos.'];
        }
        return ['ok' => false, 'mensaje' => 'La IA está saturada en este momento. Intenta de nuevo en unos segundos.'];
    }

    // El texto de la respuesta está en choices[0].message.content
    $datos = json_decode($respuesta, true);
    $texto = $datos['choices'][0]['message']['content'] ?? '';
    if (!is_string($texto) || trim($texto) === '') {
        return ['ok' => false, 'mensaje' => 'La IA no devolvió una respuesta. Intenta de nuevo.'];
    }

    $json = json_decode($texto, true);
    if (!is_array($json)) {
        return ['ok' => false, 'mensaje' => 'La IA devolvió una respuesta en un formato inesperado. Intenta de nuevo.'];
    }
    return ['ok' => true, 'json' => $json];
}
