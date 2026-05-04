<?php
session_start();

// Borra los datos guardados en la sesión actual.
$_SESSION = [];

// Si PHP guarda la sesión en una cookie, la caduca también en el navegador.
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// Destruye la sesión en el servidor y devuelve al usuario al login.
session_destroy();

header("Location: login.php");
exit;
