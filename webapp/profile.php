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

    // preleva i dati dell'utente
    $user = get_user($_SESSION['username']);

    // preleva lo storico dei prestiti dell'utente
    $storico = storico_prestiti($_SESSION['username']);
?>

<!DOCTYPE html>
<html lang="it">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?php print($_SESSION['username']); ?> | Biblioteca BDLab</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    </head>
    <body>
        <?php
            // includi la navbar
            include_once('navbar.php');
        ?>

        <div class="border border-2 rounded-4 bg-light m-2 p-2">
            <?php
            // stampa i dati dell'utente
            printf("
                <h1 class=\"h3 mb-3 font-weight-normal\">%s</h1>
                <div><b>Nome: </b>%s</div>
                <div><b>Cognome: </b>%s</div>
                <div><b>Codice fiscale: </b>%s</div>
                <div><b>Categoria: </b>%s</div>
                <div><b>Restituzioni in ritardo: </b>%s</div>
                <div><a href=\"changepsw.php\">Modifica password</a></div>
                ",$user['username'], $user['nome'], $user['cognome'], strtoupper($user['codice_fiscale']), ($user['categoria'] === 't') ? 'Premium' : 'Base', $user['ritardi']);

            // stampa lo storico dei prestiti
            if(pg_num_rows($storico)>0){
                print("
                    <h1 class=\"h3 my-3 font-weight-normal\">Storico dei prestiti</h1>
                    <div class=\"container-fluid text-center bg-body-secondary rounded-4\">
                        <div class=\"row fw-bold\">
                            <div class=\"col-2\">ISBN</div><div class=\"col-2\">Copia</div><div class=\"col-2\">Titolo</div><div class=\"col-2\">Inizio</div><div class=\"col-2\">Limite</div><div class=\"col-2\">Stato restituzione</div></b>
                        </div>
                ");
                
                while($row = pg_fetch_assoc($storico)){
                    printf("
                        <div class=\"row border-top border-dark-subtle border-1\">
                            <div class=\"col-2\">%s</div><div class=\"col-2\">%s</div><div class=\"col-2\">%s</div><div class=\"col-2\">%s</div><div class=\"col-2\">%s</div><div class=\"col-2\">%s</div>
                        </div>
                        ", $row['isbn_copia'], $row['id_copia'], $row['titolo_copia'], $row['inizio'], $row['limite'], ($row['restituzione'] === '31/12/9999') ? 'smarrita': ((is_null($row['restituzione'])) ? 'in corso' : $row['restituzione'])
                    );
                }

                print("
                    </div>
                ");
            }
            ?>
        </div>

        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    </body>
</html>