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
?>

<!DOCTYPE html>
<html lang="it">
    <head>
    <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Autori | Bilioteca BDLab</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    </head>
    <body>
        <?php
        // includi la navbar
        include_once('navbar.php');
        ?>

        <div class="border border-2 rounded-4 bg-light m-2 p-2">
            <h1 class="h3 mb-3 font-weight-normal">Ricerca Autori</h1>
            <form class="mb-1" method="POST">
                <label for="name">Cerca un autore:</label>
                <input class="form-control-sm border border-1 rounded-1" type="text" id="name" name="name" placeholder="Inserire nome o ID">
                <button class="btn btn-primary btn-sm" type="submit">Cerca</button>
            </form>

            <?php
            // setta il termine di ricerca (di default vuoto per cercare tutti gli autori)
            $item = '';
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $item = $_POST['name'];
            }

            // preleva gli autori filtrati sul termine di ricerca
            $resource = ricerca_autore($item);

            // stampa gli autori
            if(pg_num_rows($resource)>0){
                if ($item != '') printf('Risultati per: "%s" <br>',$item);
                print("
                    <div class=\"container-fluid bg-body-secondary rounded-4\">
                        <div class=\"row fw-bold\">
                            <div class=\"col-2\">ID</div><div class=\"col-auto\">Nome</div>
                        </div>
                ");
            
                // Print
                while($row = pg_fetch_assoc($resource)){
                    $id = $row['id'];
                    $nome = $row['nome'] . (isset($row['cognome']) ? " " . $row['cognome'] : "");
                    printf("
                        <div class=\"row border-top border-dark-subtle border-1\">
                            <div class=\"col-2\"><a href='autore.php?id=%s'>%s</a></div><div class=\"col-auto\"><a href='autore.php?id=%s'>%s</a></div>
                        </div>",
                        $id, $id, $id, $nome
                    );
                }

                print("</div");
            } else{
                printf("Nessun risultato per: %s", $item);
            }
        
            ?>
        </div>

        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    </body>
</html>