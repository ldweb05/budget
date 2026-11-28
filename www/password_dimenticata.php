<?php
include 'config.php';
include 'db.php';

$inviato = false;

if (isset($_POST['richiedi_reset'])) {
    $username = trim($_POST['username'] ?? '');

    $stmt = $conn->prepare("SELECT id, ntfy_topic FROM utenti WHERE username = ? AND attivo = 1 LIMIT 1");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $utente = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($utente && !empty($utente['ntfy_topic'])) {
        $nuova_password = 'B' . bin2hex(random_bytes(5));
        $password_hash = password_hash($nuova_password, PASSWORD_DEFAULT);

        $upd = $conn->prepare("UPDATE utenti SET password_hash = ?, deve_cambiare_password = 1 WHERE id = ?");
        $upd->bind_param("si", $password_hash, $utente['id']);
        $upd->execute();
        $upd->close();

        invia_notifica_ntfy(
            $utente['ntfy_topic'],
            'Budget - Nuova password temporanea',
            "Nuova password: $nuova_password\nAccedi e cambiala subito, te lo chiedera' l'app in automatico."
        );
    }

    // Messaggio sempre uguale, per non rivelare se l'utente esiste o ha il recupero configurato
    $inviato = true;
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Password dimenticata - Budget</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 font-sans flex items-center justify-center min-h-screen px-4">

    <div class="w-full max-w-md bg-white p-4 sm:p-6 rounded-2xl shadow-md border border-gray-200">
        <div class="text-center mb-6">
            <div class="text-4xl mb-2">📳</div>
            <h1 class="text-xl font-bold text-gray-700 tracking-wide">PASSWORD DIMENTICATA</h1>
            <p class="text-xs text-gray-400">Ti mandiamo una nuova password temporanea tramite notifica ntfy</p>
        </div>

        <?php if ($inviato): ?>
            <div class="bg-green-50 text-green-700 text-xs p-3 rounded-xl mb-4 font-semibold border border-green-100 text-center">
                Se l'account esiste e ha il recupero via notifica configurato, riceverai a breve una nuova password sul tuo dispositivo.
            </div>
        <?php else: ?>
            <form method="POST" class="space-y-4">
                <div>
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Utente</label>
                    <input type="text" name="username" required autofocus class="w-full px-3 py-2.5 border rounded-xl bg-gray-50 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <button type="submit" name="richiedi_reset" class="w-full bg-[#12A0D7] text-white font-semibold py-3 rounded-xl text-sm shadow-sm hover:opacity-95 transition mt-2">
                    Invia nuova password
                </button>
            </form>
        <?php endif; ?>

        <p class="text-center mt-4">
            <a href="login.php" class="text-xs text-gray-400 hover:text-gray-600 underline">← Torna al login</a>
        </p>
    </div>

</body>
</html>
