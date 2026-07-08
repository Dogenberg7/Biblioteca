<?php
session_start();

//importa funzioni
require_once 'functions.php';

//controlla se l'utente è già loggato e in caso reindirizza alla home
if (verify_session()){
    header("Location: home.php");
}

// Controlla se è POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Effettua il login con i valori inseriti nel form e restituisce un array con username e ruolo o null
    $user = login($_POST['username'], $_POST['password']);

    // Imposta la sessione e reindirizza alla home
    if ($user != null){
        $_SESSION['username'] = $user['username'];
        $_SESSION['ruolo'] = $user['ruolo'];
        $_SESSION['last_activity'] = time();
        header("Location: home.php");
    }
}
?>

<!doctype html>
<html lang="it">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Login | Bilioteca BDLab</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    </head>
    <body class="text-center">
        <div class="d-flex align-items-center justify-content-center" style="height: 70vh;">
            <div class="border border-2 rounded-4 bg-light p-2">
            <form class="form-signin" method="POST">
                <h1 class="h3 mb-3 font-weight-normal">Biblioteca - BDLab</h1>
                <h1 class="h4 mb-3 font-weight-normal">Login</h1>

                <label class="visually-hidden" for="username">Username</label>
                <input class="form-control-lg border border-1 rounded-1" type="text" id="username" name="username" placeholder="Username" required autofocus><br>
        
                <label class="visually-hidden" for="password">Password</label>
                <input class="form-control-lg border border-1 rounded-1" type="password" id="password" name="password" placeholder="Password" required><br>

                <button type="submit" class="btn btn-primary mt-2">Login</button>
                <?php if($_SERVER['REQUEST_METHOD'] === 'POST' && $user == null) print("<p style='color:red'>Username e/o password errati</p>");?>
            </form>
            </div>
        </div>
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    </body>
</html>