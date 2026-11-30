<?php
// Funzione di controllo per proteggere le pagine
function controlla_autenticazione() {
    if (session_status() == PHP_SESSION_NONE) {
        session_name('budget_sid');
        session_start();
    }

    if (!isset($_SESSION['loggato']) || $_SESSION['loggato'] !== true) {
        header("Location: login.php");
        exit;
    }

    // Dopo un reset da "Password dimenticata?" l'utente deve cambiare la password
    // temporanea prima di poter usare il resto dell'app.
    $pagina_corrente = basename($_SERVER['SCRIPT_NAME'] ?? '');
    if (!empty($_SESSION['deve_cambiare_password']) && $pagina_corrente !== 'cambia_password_obbligatoria.php') {
        header("Location: cambia_password_obbligatoria.php");
        exit;
    }
}

// Invia una notifica ntfy.sh (stesso servizio usato dagli altri script del Mini PC)
function invia_notifica_ntfy($topic, $titolo, $messaggio) {
    $topic = trim((string) $topic);
    if ($topic === '') {
        return false;
    }

    $contesto = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => "Content-Type: text/plain; charset=utf-8\r\n"
                . "Title: " . $titolo . "\r\n"
                . "Priority: urgent\r\n",
            'content' => $messaggio,
            'timeout' => 5,
            'ignore_errors' => true,
        ],
    ]);

    return @file_get_contents("https://ntfy.sh/" . rawurlencode($topic), false, $contesto) !== false;
}
?>
