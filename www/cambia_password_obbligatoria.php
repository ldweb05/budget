<?php
include 'config.php';
include 'db.php';

if (session_status() == PHP_SESSION_NONE) {
    session_name('budget_sid');
    session_start();
}

if (!isset($_SESSION['loggato']) || $_SESSION['loggato'] !== true) {
    header("Location: login.php");
    exit;
}

// Se non e' richiesto il cambio obbligatorio, non c'e' motivo di stare su questa pagina
if (empty($_SESSION['deve_cambiare_password'])) {
    header("Location: index.php");
    exit;
}

$errore = '';
$utente_id = intval($_SESSION['utente_id'] ?? 0);

if (isset($_POST['cambia_password'])) {
    $nuova_password = trim($_POST['nuova_password'] ?? '');
    $conferma_password = trim($_POST['conferma_password'] ?? '');

    if ($nuova_password === '' || $nuova_password !== $conferma_password) {
        $errore = 'Le due password non coincidono.';
    } else {
        $password_hash = password_hash($nuova_password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE utenti SET password_hash = ?, deve_cambiare_password = 0 WHERE id = ? AND attivo = 1");
        $stmt->bind_param("si", $password_hash, $utente_id);
        $stmt->execute();
        $stmt->close();

        $_SESSION['deve_cambiare_password'] = false;
        header("Location: index.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cambia password - Budget</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 font-sans flex items-center justify-center min-h-screen px-4">

    <div class="w-full max-w-md bg-white p-4 sm:p-6 rounded-2xl shadow-md border border-gray-200">
        <div class="text-center mb-6">
            <div class="text-4xl mb-2">🔑</div>
            <h1 class="text-xl font-bold text-gray-700 tracking-wide">CAMBIO PASSWORD OBBLIGATORIO</h1>
            <p class="text-xs text-gray-400">Hai effettuato l'accesso con una password temporanea: impostane una nuova per continuare</p>
        </div>

        <?php if (!empty($errore)): ?>
            <div class="bg-red-50 text-red-600 text-xs p-3 rounded-xl mb-4 font-semibold border border-red-100 text-center">
                <?php echo htmlspecialchars($errore); ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="space-y-4">
            <div>
                <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Nuova password</label>
                <input type="password" name="nuova_password" required autofocus autocomplete="new-password" class="w-full px-3 py-2.5 border rounded-xl bg-gray-50 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Ripeti password</label>
                <input type="password" name="conferma_password" required autocomplete="new-password" class="w-full px-3 py-2.5 border rounded-xl bg-gray-50 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <button type="submit" name="cambia_password" class="w-full bg-[#12A0D7] text-white font-semibold py-3 rounded-xl text-sm shadow-sm hover:opacity-95 transition mt-2">
                Imposta nuova password
            </button>
        </form>
    </div>

</body>
</html>
