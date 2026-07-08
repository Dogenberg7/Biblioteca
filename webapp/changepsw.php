<?php
session_start();

//importa funzioni
require_once 'functions.php';

// Controlla se l'utente è autenticato, se non lo è torna al login
if (!verify_session()) {
    logout();
    header("Location: index.php");
    exit();
}

// tenta il cambio di password con i dati del form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $res = change_psw($_SESSION['username'],$_POST['password-old'],$_POST['password-new'],$_POST['password-conf'],);
}
?>

<!DOCTYPE html>
<html lang="it">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Modifica password | Biblioteca BDLab</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    </head>
    <body>
        <?php
        // includi la navbar
        include_once('navbar.php');
        ?>

        <div class="border border-2 rounded-4 bg-light m-2 p-2">
            <h1 class="h3 mb-3 font-weight-normal">Modifica password</h1> 
            <form action="changepsw.php" method="POST">
                <label class="visually-hidden" for="password-old">Vecchia password:</label>
                <input class="form-control-sm border border-1 rounded-1" type="password" id="password-old" name="password-old" placeholder="Inserire vecchia password" required><br>
        
                <label class="visually-hidden" for="password-new">Nuova password:</label>
                <input class="form-control-sm border border-1 rounded-1" type="password" id="password-new" name="password-new" placeholder="Inserire nuova password" required><br>

                <label class="visually-hidden" for="password-conf">Conferma password:</label>
                <input class="form-control-sm border border-1 rounded-1" type="password" id="password-conf" name="password-conf" placeholder="Conferma password" required><br>

                <button class="btn btn-primary mt-2" type="submit">Conferma</button>
            </form>
            <?php
                // stampa l'esito del cambio di password
                if($_SERVER['REQUEST_METHOD'] === 'POST') {
                    foreach ($res as $val){
                        print($val);
                    }
                }
            ?>
        </div>

        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    </body>
</html>