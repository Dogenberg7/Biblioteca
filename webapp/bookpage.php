<?php
session_start();

//importa funzioni
require_once 'functions.php';

// Controlla se l'utente è autenticato, se non lo è torna alla home
if (!verify_session()) {
    logout();
    header("Location: index.php");
    exit();
}

// Controlla se la pagina è stata raggiunta con un get con isbn, se non è il caso torna alla home
if (!isset($_GET['isbn'])){
    header("Location: bookcatalog.php");
    exit();
}

// Richiede i dati del libro
$resource = get_book($_GET['isbn']);

// Se non ci sono risultati torna alla home (isbn errato)
if (pg_num_rows($resource) == 0){
    header("Location: home.php");
    exit();
}

// Preleva la prima riga del risultato
$row = pg_fetch_assoc($resource);

// richiesta di prestito
if ($_SERVER['REQUEST_METHOD'] === 'POST'){
    $res = get_prestito($_SESSION['username'], $_GET['isbn'], $_POST['address'], $_POST['city']);
}

// se l'utente è un bibliotecario mostra l'elenco delle copie del libro
if ($_SESSION['ruolo'] === 'bibliotecario'){
    $copie = elenco_copie($_GET['isbn']);
}
?>

<!DOCTYPE html>
<html lang="it">
    <head>
    <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?php print($row['titolo']); ?> | Bilioteca BDLab</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    </head>
    <body>
        <?php
        // includi la navbar
        include_once('navbar.php');
        ?>

        <div class="border border-2 rounded-4 bg-light m-2 p-2">

            <?php
            // Stampa la prima riga della tabella (informazioni sul libro e sul primo autore)
            printf("<h1 class=\"h3 mb-3 font-weight-normal\">%s</h1><b>ISBN: </b>%s<br><b>Casa editrice: </b>%s<br><b>Trama:<br></b>%s<br><b>Autori:</b><br><a href='autore.php?id=%s'>%s %s</a><br>",$row['titolo'],$_GET['isbn'],$row['casa_editrice'],$row['trama'],$row['id'],$row['nome'],$row['cognome']);

            // Stampa gli altri autori (se presenti)
            while($row = pg_fetch_assoc($resource)){
                printf("<a href='autore.php?id=%s'>%s %s</a><br>",$row['id'],$row['nome'],$row['cognome']);
            }
            ?>

            <form class="mt-3" method="POST">
                <label for="address">Richiedi un prestito di questo libro:</label>
                <input class="form-control-sm border border-1 rounded-1" type="text" id="address" name="address" placeholder="Indirizzo es: Via Celoria 18">
                <input class="form-control-sm border border-1 rounded-1" type="text" id="city" name="city" placeholder="Città es: Milano">
                <button class="btn btn-primary btn-sm" type="submit">Richiedi</button>
            </form>
            <?php if(isset($res)) print($res); ?>

            <?php
                // se l'utente è un bibliotecario stampa l'elenco delle copie del libro
                if ($_SESSION['ruolo'] === 'bibliotecario'){
                    if (pg_num_rows($copie) == 0){
                        print("Questo libro non ha nessuna copia.");
                    } else {
                        print("
                            <h1 class=\"h3 my-3 font-weight-normal\">Elenco copie</h1>
                            <div class=\"container-fluid text-center bg-body-secondary rounded-4\">
                                <div class=\"row fw-bold\">
                                    <div class=\"col-2\">ID copia</div><div class=\"col-2\">Disponibilità</div><div class=\"col-2\">ID sede</div><div class=\"col-4\">Indirizzo</div><div class=\"col-2\">Città</div>
                                </div>
                            ");
                        while($copia = pg_fetch_assoc($copie)){
                            printf("
                                <div class=\"row border-top border-dark-subtle border-1\">
                                    <div class=\"col-2\">%s</div><div class=\"col-2\">%s</div><div class=\"col-2\">%s</div><div class=\"col-4\">%s</div><div class=\"col-2\">%s</div>
                                </div>",
                                str_pad($copia['id'], 8, "0", STR_PAD_LEFT), $copia['disponibilità'], $copia['sede'], $copia['indirizzo'], $copia['città']
                            );
                        }
                        print("</div");
                    }
                }
            ?>

        </div>
    
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    </body>
</html>