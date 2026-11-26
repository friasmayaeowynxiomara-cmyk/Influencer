<?php

declare(strict_types=1);

function pedidoComoMensaje(array $pedido): string
{
    $lineas = [
        'Pedido Tiendita',
        '',
        'Folio: ' . $pedido['folio'],
        'Nombre: ' . $pedido['nombre'],
        'Teléfono: ' . $pedido['telefono'],
        '',
        'Productos:',
    ];

    foreach ((array)($pedido['detalle'] ?? []) as $item) {
        $lineas[] = '- ' . $item['cantidad'] . ' x ' . $item['nombre'] . ' — $' . number_format((float)$item['subtotal'], 2);
    }

    $lineas[] = '';
    $lineas[] = 'Subtotal: $' . number_format((float)$pedido['subtotal'], 2);
    $lineas[] = 'Total: $' . number_format((float)$pedido['total'], 2);
    if (!empty($pedido['notas'])) {
        $lineas[] = '';
        $lineas[] = 'Notas / dirección: ' . $pedido['notas'];
    }
    $lineas[] = '';
    $lineas[] = 'Gracias.';

    return implode("\n", $lineas);
}

function enviarMensajePedido(array $pedido, string $metodo, array $config): array
{
    $proveedor = strtolower(trim((string)($config['proveedor_mensajeria'] ?? 'ninguno')));
    $destino = preg_replace('/\D/', '', (string)($config['telefono_whatsapp'] ?? ''));
    $mensaje = pedidoComoMensaje($pedido);

    if ($proveedor === '' || $proveedor === 'ninguno') {
        return ['ok' => false, 'mensaje' => 'Recibo guardado. Configura una API de mensajería para el envío automático.'];
    }
    if (strlen($destino) < 7) {
        return ['ok' => false, 'mensaje' => 'Configura el número de WhatsApp o SMS de destino.'];
    }
    if (!in_array($metodo, ['whatsapp', 'sms'], true)) {
        return ['ok' => false, 'mensaje' => 'Método de envío no válido.'];
    }

    if ($proveedor === 'webhook') {
        $url = trim((string)($config['webhook_url'] ?? ''));
        if (!preg_match('/^https?:\/\//i', $url)) {
            return ['ok' => false, 'mensaje' => 'Configura una URL de webhook válida.'];
        }
        $respuesta = httpSolicitud('POST', $url, [
            'headers' => ['Content-Type: application/json'],
            'json' => [
                'evento' => 'pedido_tienda',
                'metodo' => $metodo,
                'destino' => '+' . $destino,
                'mensaje' => $mensaje,
                'pedido' => $pedido,
            ],
        ]);
        return $respuesta['ok']
            ? ['ok' => true, 'mensaje' => 'Recibo enviado correctamente.']
            : ['ok' => false, 'mensaje' => 'El webhook no confirmó el envío.'];
    }

    if ($proveedor === 'twilio') {
        $sid = trim((string)($config['api_key'] ?? ''));
        $token = trim((string)($config['api_secret'] ?? ''));
        $remitente = trim((string)($config['remitente'] ?? ''));
        if ($sid === '' || $token === '' || $remitente === '') {
            return ['ok' => false, 'mensaje' => 'Completa el Account SID, Auth Token y remitente de Twilio.'];
        }
        $remitenteDigitos = preg_replace('/\D/', '', $remitente);
        if ($metodo === 'whatsapp') {
            $to = 'whatsapp:+' . $destino;
            $from = 'whatsapp:+' . $remitenteDigitos;
        } else {
            $to = '+' . $destino;
            $from = '+' . $remitenteDigitos;
        }
        $respuesta = httpSolicitud('POST', 'https://api.twilio.com/2010-04-01/Accounts/' . rawurlencode($sid) . '/Messages.json', [
            'auth' => [$sid, $token],
            'form' => ['To' => $to, 'From' => $from, 'Body' => $mensaje],
        ]);
        return $respuesta['ok']
            ? ['ok' => true, 'mensaje' => 'Recibo enviado correctamente.']
            : ['ok' => false, 'mensaje' => 'Twilio no confirmó el envío.'];
    }

    if ($proveedor === 'ultramsg') {
        if ($metodo !== 'whatsapp') {
            return ['ok' => false, 'mensaje' => 'Ultramsg solo admite WhatsApp.'];
        }
        $token = trim((string)($config['api_key'] ?? ''));
        $instancia = trim((string)($config['remitente'] ?? ''));
        if ($token === '' || $instancia === '') {
            return ['ok' => false, 'mensaje' => 'Completa el token y la instancia de Ultramsg.'];
        }
        $respuesta = httpSolicitud('POST', 'https://api.ultramsg.com/' . rawurlencode($instancia) . '/messages', [
            'form' => ['token' => $token, 'to' => '+' . $destino, 'body' => $mensaje],
        ]);
        return $respuesta['ok']
            ? ['ok' => true, 'mensaje' => 'Recibo enviado correctamente.']
            : ['ok' => false, 'mensaje' => 'Ultramsg no confirmó el envío.'];
    }

    return ['ok' => false, 'mensaje' => 'Proveedor de mensajería no soportado.'];
}

function httpSolicitud(string $metodo, string $url, array $opciones = []): array
{
    if (!function_exists('curl_init')) {
        return ['ok' => false, 'status' => 0, 'body' => 'cURL no está disponible.'];
    }

    $curl = curl_init($url);
    $headers = $opciones['headers'] ?? [];
    if (isset($opciones['auth'])) {
        $headers[] = 'Authorization: Basic ' . base64_encode($opciones['auth'][0] . ':' . $opciones['auth'][1]);
    }

    curl_setopt_array($curl, [
        CURLOPT_CUSTOMREQUEST => $metodo,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_USERAGENT => 'Tiendita-Pedidos/1.0',
    ]);

    if (isset($opciones['json'])) {
        $payload = json_encode($opciones['json'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        curl_setopt($curl, CURLOPT_POSTFIELDS, $payload);
    } elseif (isset($opciones['form'])) {
        curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($opciones['form']));
    }

    $body = curl_exec($curl);
    $status = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $error = curl_error($curl);
    curl_close($curl);

    return [
        'ok' => $body !== false && $status >= 200 && $status < 300,
        'status' => $status,
        'body' => $body !== false ? mb_substr((string)$body, 0, 500) : $error,
    ];
}
