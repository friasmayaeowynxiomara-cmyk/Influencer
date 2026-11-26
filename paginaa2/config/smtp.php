<?php

declare(strict_types=1);

function smtpLeerRespuesta($socket): array
{
    $lineas = [];
    while (!feof($socket)) {
        $linea = fgets($socket, 515);
        if ($linea === false) {
            break;
        }
        $linea = rtrim($linea, "\r\n");
        $lineas[] = $linea;
        if (strlen($linea) >= 4 && $linea[3] === ' ') {
            break;
        }
    }
    $codigo = isset($lineas[0]) ? (int)substr($lineas[0], 0, 3) : 0;
    return ['codigo' => $codigo, 'lineas' => $lineas];
}

function smtpEscribir($socket, string $datos): bool
{
    $longitud = strlen($datos);
    $escritos = 0;
    while ($escritos < $longitud) {
        $parcial = fwrite($socket, substr($datos, $escritos));
        if ($parcial === false || $parcial === 0) {
            return false;
        }
        $escritos += $parcial;
    }
    return true;
}

function smtpComando($socket, string $comando, array $codigosEsperados): array
{
    if (!smtpEscribir($socket, $comando . "\r\n")) {
        return ['ok' => false, 'mensaje' => 'No se pudo escribir en el servidor SMTP.'];
    }
    $respuesta = smtpLeerRespuesta($socket);
    if (!in_array($respuesta['codigo'], $codigosEsperados, true)) {
        return ['ok' => false, 'mensaje' => 'El servidor SMTP rechazó la operación (' . $respuesta['codigo'] . ').'];
    }
    return ['ok' => true];
}

function smtpAsunto(string $asunto): string
{
    $asunto = trim(preg_replace('/[\r\n]+/', ' ', $asunto) ?? '');
    if ($asunto === '') {
        $asunto = 'Nueva colaboración';
    }
    if (preg_match('/[^\x20-\x7E]/', $asunto)) {
        return '=?UTF-8?B?' . base64_encode($asunto) . '?=';
    }
    return $asunto;
}

function enviarCorreoSMTP(array $config, string $destino, string $asunto, string $cuerpo): array
{
    $usuario = trim((string)($config['smtp_usuario'] ?? ''));
    $password = preg_replace('/\s+/', '', (string)($config['smtp_password'] ?? ''));
    $destino = trim($destino);

    if (filter_var($usuario, FILTER_VALIDATE_EMAIL) === false || filter_var($destino, FILTER_VALIDATE_EMAIL) === false) {
        return ['ok' => false, 'mensaje' => 'Configura un usuario SMTP y un correo de destino válidos.'];
    }
    if ($password === '') {
        return ['ok' => false, 'mensaje' => 'Configura la contraseña de aplicación de Gmail.'];
    }

    $socket = @fsockopen('ssl://smtp.gmail.com', 465, $errno, $errstr, 10);
    if (!$socket) {
        error_log('SMTP Gmail no disponible: ' . $errstr);
        return ['ok' => false, 'mensaje' => 'No se pudo conectar con Gmail.'];
    }
    stream_set_timeout($socket, 10);

    $respuesta = smtpLeerRespuesta($socket);
    if ($respuesta['codigo'] !== 220) {
        fclose($socket);
        return ['ok' => false, 'mensaje' => 'Gmail no aceptó la conexión SMTP.'];
    }

    $pasos = [
        smtpComando($socket, 'EHLO localhost', [250]),
        smtpComando($socket, 'AUTH LOGIN', [334]),
        smtpComando($socket, base64_encode($usuario), [334]),
        smtpComando($socket, base64_encode($password), [235]),
        smtpComando($socket, 'MAIL FROM:<' . $usuario . '>', [250]),
        smtpComando($socket, 'RCPT TO:<' . $destino . '>', [250, 251]),
        smtpComando($socket, 'DATA', [354]),
    ];
    foreach ($pasos as $resultado) {
        if (!$resultado['ok']) {
            @smtpEscribir($socket, "QUIT\r\n");
            fclose($socket);
            error_log('SMTP Gmail: ' . $resultado['mensaje']);
            return ['ok' => false, 'mensaje' => $resultado['mensaje']];
        }
    }

    $idMensaje = bin2hex(random_bytes(12)) . '@localhost';
    $cabeceras = implode("\r\n", [
        'From: Tiendita <' . $usuario . '>',
        'To: <' . $destino . '>',
        'Subject: ' . smtpAsunto($asunto),
        'Date: ' . date(DATE_RFC2822),
        'Message-ID: <' . $idMensaje . '>',
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: 8bit',
    ]);
    $cuerpo = str_replace(["\r\n", "\r"], "\n", $cuerpo);
    $cuerpo = preg_replace('/^\./m', '..', $cuerpo) ?? $cuerpo;
    $mensaje = $cabeceras . "\r\n\r\n" . str_replace("\n", "\r\n", $cuerpo) . "\r\n.\r\n";

    if (!smtpEscribir($socket, $mensaje)) {
        fclose($socket);
        return ['ok' => false, 'mensaje' => 'No se pudo enviar el contenido del correo.'];
    }
    $respuesta = smtpLeerRespuesta($socket);
    @smtpEscribir($socket, "QUIT\r\n");
    fclose($socket);

    if ($respuesta['codigo'] !== 250) {
        error_log('SMTP Gmail rechazó DATA: ' . $respuesta['codigo']);
        return ['ok' => false, 'mensaje' => 'Gmail no confirmó el envío del correo.'];
    }
    return ['ok' => true, 'mensaje' => 'Correo enviado correctamente.'];
}
