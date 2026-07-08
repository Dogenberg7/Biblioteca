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

// siccome la pagina è accessibile solo ai bibliotecari controlla se l'utente lo è e in caso non lo sia torna alla home
if ($_SESSION['ruolo'] !== 'bibliotecario'){
    header("Location: home.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="it">
    <head>
    <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Sedi | Bilioteca BDLab</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    </head>
    <body>
        <?php
        // includi la navbar
        include_once('navbar.php');
        ?>

        <div class="border border-2 rounded-4 bg-light m-2 p-2">
            <h1 class="h3 mb-3 font-weight-normal">Ricerca Sedi</h1>
            <form class="mb-1" method="POST">
                <div class="row">
                    <label for="id" class="col-2 col-form-label">Ricerca per ID:</label>
                    <div class="col-4"><input class="form-control-sm border border-1 rounded-1" type="text" id="id" name="id" placeholder="Inserire ID"></div>
                </div>
                <div class="row">
                    <div class="col-3">Ricerca per indirizzo e città:</div>
                </div>
                <div class="row">
                    <label for="indirizzo" class="col-2 col-form-label">Indirizzo:</label>
                    <div class="col-4"><input class="form-control-sm border border-1 rounded-1" type="text" id="indirizzo" name="indirizzo" placeholder="Inserire indirizzo"></div>
                </div>
                <div class="row">
                    <label for="città" class="col-2 col-form-label">Città:</label>
                    <div class="col-4"><input class="form-control-sm border border-1 rounded-1" type="text" id="città" name="città" placeholder="Inserire città"></div>
                </div>
                    <button class="btn btn-primary btn-sm" type="submit">Cerca</button>
            </form>

            <?php
            // setta i termini di ricerca (di default vuoti)
            $id = '';
            $indirizzo = '';
            $città = '';
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $id = $_POST['id'];
                $indirizzo = $_POST['indirizzo'];
                $città = $_POST['città'];
            }
        
            // preleva le sedi in base ai termini di ricerca
            $resource = ricerca_sede($id, $indirizzo, $città);

            // stampa le sedi trovate
            if(pg_num_rows($resource)>0){
                if ($id!='' || $indirizzo!='' || $città!='')printf('Risultati per: "%s" <br>',($id !== '' ? $id : $indirizzo . " " . $città));
                print("
                    <div class=\"container-fluid bg-body-secondary rounded-4\">
                        <div class=\"row fw-bold\">
                            <div class=\"col-2\">ID</div><div class=\"col-auto\">Indirizzo</div>
                        </div>
                ");
            
                // Print
                while($row = pg_fetch_assoc($resource)){
                    $id = $row['id'];
                    $indirizzo = $row['indirizzo'] . ", " . $row['città'];
                    printf("
                        <div class=\"row border-top border-dark-subtle border-1\">
                            <div class=\"col-2\"><a href='sede.php?id=%s'>%s</a></div><div class=\"col-auto\"><a href='sede.php?id=%s'>%s</a></div>
                        </div>",
                        $id, $id, $id, $indirizzo
                    );
                }

                print("</div");
            } else {
                printf('Nessun risultato per: "%s"',($id !== '' ? $id : $indirizzo . " " . $città));
            }
        
            ?>
        </div>

        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    </body>
</html>