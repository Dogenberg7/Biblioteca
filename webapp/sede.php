<?php
session_start();

//importa funzioni
require_once 'functions.php';

// Controlla se l'utente è autenticato e se non lo è torna al login
if (!verify_session()) {
    logout();
    header("Location: index.php");
    exit();
}

// siccome la pagina è accessibile solo ai bibliotecari controlla se l'utente lo è e in caso non lo sia torna alla home
if ($_SESSION['ruolo'] !== 'bibliotecario'){
    header("Location: home.php");
    exit();
}

// Controlla se la pagina è stata raggiunta con un get con id, se non lo è torna alla home
if (!isset($_GET['id'])){
    header("Location: home.php");
    exit();
}

// Richiede le statistiche della sede
$resource = sede_stats($_GET['id']);

// Se non ci sono risultati torna alla home (id errato)
if (pg_num_rows($resource) == 0){
    header("Location: home.php");
    exit();
}

// preleva le statistiche
$stats = pg_fetch_assoc($resource);

// Richiede i prestiti in ritardo
$resource = ritardi_sede($_GET['id']);
?>

<!DOCTYPE html>
<html lang="it">
    <head>
    <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?php print($stats['indirizzo'].", ".$stats['città']); ?> | Bilioteca BDLab</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    </head>
    <body>
        <?php
        // includi la navbar
        include_once('navbar.php');
        ?>

        <div class="border border-2 rounded-4 bg-light m-2 p-2">

            <?php
            // Stampa le statistiche
            printf("<h1 class=\"h3 mb-3 font-weight-normal\">%s, %s</h1>",$stats['indirizzo'],$stats['città']);
            printf("<b>ID: </b>%s<br>",$_GET['id']);
            printf("<b>Numero ISBN gestiti: </b>%s<br>",$stats['nisbn']);
            printf("<b>Numero copie gestite: </b>%s<br>",$stats['ncopie']);
            printf("<b>Numero prestiti in corso: </b>%s<br>",$stats['nprestiti']);
            if(pg_num_rows($resource) > 0) print("
                                        <h1 class=\"h3 my-3 font-weight-normal\">Prestiti in ritardo</h1>
                                        <div class=\"container-fluid bg-body-secondary rounded-4\">
                                            <div class=\"row fw-bold\">
                                                <div class=\"col-2\">Prestito</div><div class=\"col-2\">Copia</div><div class=\"col-2\">ISBN</div><div class=\"col-4\">Titolo</div><div class=\"col-2\">Utente</div>
                                            </div>
                                        ");

            // Stampa i prestiti in ritardo (se presenti)
            while($row = pg_fetch_assoc($resource)){
                printf("
                    <div class=\"row border-top border-dark-subtle border-1\">
                        <div class=\"col-2\">%s</div><div class=\"col-2\">%s</div><div class=\"col-2\">%s</div><div class=\"col-4\">%s</div><div class=\"col-2\">%s</div>
                    </div>",
                    $row['prestito'], $row['copia'], $row['isbn'], $row['titolo'], $row['utente']
                );
            }
            ?>
        </div>

        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    </body>
</html>