<?php
/**
 * config/upload.php
 * Utilidades centralizadas para subida de archivos.
 */

declare(strict_types=1);

/* ── Límites y tipos permitidos ───────────────────────────── */
define('UPLOAD_MAX_BYTES', 50 * 1024 * 1024);   // 50 MB

define('UPLOAD_MIME_IMAGEN', [
    'image/jpeg'  => 'jpg',
    'image/png'   => 'png',
    'image/webp'  => 'webp',
    'image/gif'   => 'gif',
]);

define('UPLOAD_MIME_VIDEO', [
    'video/mp4'  => 'mp4',
    'video/webm' => 'webm',
]);

define('UPLOAD_MIME_TODOS', array_merge(UPLOAD_MIME_IMAGEN, UPLOAD_MIME_VIDEO));

/* ── Directorios base (relativo a la raíz del proyecto) ───── */
define('UPLOAD_DIR_PERFIL',    __DIR__ . '/../uploads/perfil/');
define('UPLOAD_DIR_PROYECTOS', __DIR__ . '/../uploads/proyectos/');
define('UPLOAD_DIR_LUGARES',   __DIR__ . '/../uploads/lugares/');
define('UPLOAD_DIR_PRODUCTOS', __DIR__ . '/../uploads/productos/');
define('UPLOAD_DIR_TV',       __DIR__ . '/../uploads/tv/');

/* ── URL pública base ─────────────────────────────────────── */
define('UPLOAD_URL_BASE', 'uploads/');

/**
 * Sube un archivo validado.
 *
 * @param  array  $file     Elemento de $_FILES
 * @param  string $destDir  Directorio absoluto de destino (con barra final)
 * @param  array  $mimes    Array MIME permitidos (usar constantes arriba)
 * @return array  ['ok' => true, 'url' => 'uploads/…'] | ['ok' => false, 'error' => '…']
 */
function subirArchivo(array $file, string $destDir, array $mimes): array
{
    /* 1. Error de PHP */
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $msgs = [
            UPLOAD_ERR_INI_SIZE   => 'El archivo supera el límite del servidor.',
            UPLOAD_ERR_FORM_SIZE  => 'El archivo supera el límite del formulario.',
            UPLOAD_ERR_PARTIAL    => 'Subida incompleta.',
            UPLOAD_ERR_NO_FILE    => 'No se seleccionó ningún archivo.',
            UPLOAD_ERR_NO_TMP_DIR => 'Sin directorio temporal.',
            UPLOAD_ERR_CANT_WRITE => 'No se pudo escribir en disco.',
            UPLOAD_ERR_EXTENSION  => 'Extensión PHP bloqueó la subida.',
        ];
        return ['ok' => false, 'error' => $msgs[$file['error']] ?? 'Error desconocido.'];
    }

    /* 2. Tamaño */
    if ($file['size'] > UPLOAD_MAX_BYTES) {
        return ['ok' => false, 'error' => 'El archivo supera los 50 MB permitidos.'];
    }

    /* 3. MIME real (no confiar en $_FILES['type']) */
    $finfo    = new finfo(FILEINFO_MIME_TYPE);
    $realMime = $finfo->file($file['tmp_name']);

    if (!array_key_exists($realMime, $mimes)) {
        return ['ok' => false, 'error' => "Tipo de archivo no permitido ($realMime)."];
    }

    /* 4. Crear directorio si no existe */
    if (!is_dir($destDir) && !mkdir($destDir, 0755, true)) {
        return ['ok' => false, 'error' => 'No se pudo crear el directorio de subida.'];
    }

    /* 5. Nombre único y seguro */
    $ext      = $mimes[$realMime];
    $nombre   = bin2hex(random_bytes(16)) . '.' . $ext;
    $destPath = $destDir . $nombre;

    /* 6. Mover */
    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        return ['ok' => false, 'error' => 'No se pudo mover el archivo al destino.'];
    }

    /* 7. URL pública relativa a la raíz del proyecto */
    $urlRel = UPLOAD_URL_BASE . basename(rtrim($destDir, '/')) . '/' . $nombre;

    return ['ok' => true, 'url' => $urlRel];
}

function rutaArchivoSubido(string $url): ?string
{
    $url = trim($url);
    if ($url === '') {
        return null;
    }

    $partes = parse_url($url);
    if ($partes === false) {
        return null;
    }

    $hostLocal = strtolower(trim((string)($_SERVER['HTTP_HOST'] ?? '')));
    $hostUrl = strtolower((string)($partes['host'] ?? ''));
    if ($hostUrl !== '' && $hostLocal !== '' && $hostUrl !== $hostLocal) {
        return null;
    }

    $ruta = rawurldecode((string)($partes['path'] ?? $url));
    $ruta = str_replace('\\', '/', $ruta);
    $pos = strrpos($ruta, '/uploads/');
    if ($pos !== false) {
        $ruta = substr($ruta, $pos + 1);
    } elseif (!str_starts_with($ruta, 'uploads/')) {
        return null;
    }

    if (str_starts_with($ruta, 'uploads/')) {
        $ruta = substr($ruta, strlen('uploads/'));
    }
    $segmentos = array_values(array_filter(explode('/', $ruta), static fn($s) => $s !== '' && $s !== '.'));
    if (!$segmentos || in_array('..', $segmentos, true)) {
        return null;
    }

    $base = realpath(__DIR__ . '/../uploads');
    if ($base === false) {
        return null;
    }

    $archivo = realpath($base . DIRECTORY_SEPARATOR . implode(DIRECTORY_SEPARATOR, $segmentos));
    if ($archivo === false || !is_file($archivo)) {
        return null;
    }

    $prefijo = rtrim($base, '/\\') . DIRECTORY_SEPARATOR;
    return str_starts_with($archivo, $prefijo) ? $archivo : null;
}

function eliminarArchivoSubido(string $url): bool
{
    $archivo = rutaArchivoSubido($url);
    return $archivo !== null && is_file($archivo) && unlink($archivo);
}
