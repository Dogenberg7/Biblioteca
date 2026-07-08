<?php
session_start();

//importa funzioni
require_once 'functions.php';

// Controlla se l'utente è autenticato e se non lo è reindirizza alla pagina di login
if (!verify_session()) {
    logout();
    header("Location: index.php");
    exit();
}

// Controlla se la pagina è stata raggiunta con un get con id e se non è il caso torna alla home
if (!isset($_GET['id'])){
    header("Location: home.php");
    exit();
}

// Richiede i dati dell'autore
$resource = get_author($_GET['id']);

// Se non ci sono risultati torna alla home (id errato)
if (pg_num_rows($resource) == 0){
    header("Location: home.php");
    exit();
}

// Preleva la prima riga del risultato
$row = pg_fetch_assoc($resource);
?>

<!DOCTYPE html>
<html lang="it">
    <head>
    <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?php print($row['nome']." ".$row['cognome']); ?> | Bilioteca BDLab</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    </head>
    <body>
        <?php
        // includi la navbar
        include_once('navbar.php');
        ?>

        <div class="border border-2 rounded-4 bg-light m-2 p-2">

            <?php
            // Stampa la prima riga della tabella (informazioni sull'autore e sul primo libro)
            printf("<h1 class=\"h3 mb-3 font-weight-normal\">%s %s</h1>",$row['nome'],$row['cognome']);
            printf("<b>ID: </b>%s<br>",$_GET['id']);
            if ($row['data_nascita'] != null) printf("<b>Data di nascita: </b>%s<br>",$row['data_nascita']);
            if ($row['data_morte'] != null) printf("<b>Data di morte: </b>%s<br>",$row['data_morte']);
            if ($row['biografia'] != null) printf("<b>Biografia:</b><br>%s<br>",$row['biografia']);
            if($row['isbn'] != null) printf("
                                        <h1 class=\"h3 my-3 font-weight-normal\">Opere</h1>
                                        <div class=\"container-fluid bg-body-secondary rounded-4\">
                                            <div class=\"row fw-bold\">
                                                <div class=\"col-2\">ISBN</div><div class=\"col-auto\">Titolo</div>
                                            </div>
                                            <div class=\"row border-top border-dark-subtle border-1\">
                                                <div class=\"col-2\"><a href='bookpage.php?isbn=%s'>%s</a></div><div class=\"col-auto\"><a href='bookpage.php?isbn=%s'>%s</a></div>
                                            </div>",
                                        $row['isbn'],$row['isbn'],$row['isbn'],$row['titolo']
                                    );

            // Stampa le altre opere (se presenti)
            while($row = pg_fetch_assoc($resource)){
                printf("
                    <div class=\"row border-top border-dark-subtle border-1\">
                        <div class=\"col-2\"><a href='bookpage.php?isbn=%s'>%s</a></div><div class=\"col-auto\"><a href='bookpage.php?isbn=%s'>%s</a></div>
                    </div>",
                    $row['isbn'],$row['isbn'],$row['isbn'],$row['titolo']
                );
            }
            ?>
        </div>

        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    </body>
</html>