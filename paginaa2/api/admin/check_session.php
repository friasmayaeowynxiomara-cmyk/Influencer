<?php
/**
 * api/admin/check_session.php
 * GET — devuelve si la sesión admin está activa.
 * Usado por index.html para saber si mostrar el candado como "ya logueado".
 */
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../../config/auth.php';
sessionStart();

echo json_encode(['loggedIn' => isLoggedIn()]);
