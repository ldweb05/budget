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

// Validazione del link a un documento esterno (Paperless-ngx, Google Drive):
// restituisce null se vuoto, false se non valido, altrimenti l'URL ripulito.
function normalizza_link_documento($valore) {
    $valore = trim((string) $valore);
    if ($valore === '') {
        return null;
    }
    if (strlen($valore) > 1000) {
        return false;
    }
    $schema = strtolower((string) parse_url($valore, PHP_URL_SCHEME));
    if (!in_array($schema, ['http', 'https'], true) || filter_var($valore, FILTER_VALIDATE_URL) === false) {
        return false;
    }
    return $valore;
}

function data_scadenza_valida($valore) {
    $valore = trim((string) $valore);
    $data = DateTimeImmutable::createFromFormat('Y-m-d', $valore);
    return ($data && $data->format('Y-m-d') === $valore) ? $valore : false;
}

// Aggiunge $mesi mesi a $data_base (formato Y-m-d) senza l'overflow di strtotime
// sui mesi corti (es. 31 gennaio + 1 mese NON deve diventare marzo): se il giorno
// non esiste nel mese di destinazione, usa l'ultimo giorno disponibile.
function aggiungi_mesi_sicuro($data_base, $mesi) {
    $data = DateTimeImmutable::createFromFormat('Y-m-d', $data_base);
    if (!$data) {
        return false;
    }
    $giorno = (int) $data->format('j');
    $primo_del_mese = $data->modify('first day of this month')->modify("+$mesi month");
    $ultimo_giorno_mese = (int) $primo_del_mese->format('t');
    $giorno_finale = min($giorno, $ultimo_giorno_mese);
    return $primo_del_mese->modify('+' . ($giorno_finale - 1) . ' day')->format('Y-m-d');
}
?>
