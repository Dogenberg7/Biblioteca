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
?>

<!DOCTYPE html>
<html lang="it">
    <head>
    <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Catalogo | Bilioteca BDLab</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    </head>
    <body>
        <?php
        // includi la navbar
        include_once('navbar.php');
        ?>

        <div class="border border-2 rounded-4 bg-light m-2 p-2">
            <h1 class="h3 mb-3 font-weight-normal">Ricerca Libri</h1>
            <form class="mb-1" method="POST">
                <label for="title">Cerca un libro:</label>
                <input class="form-control-sm border border-1 rounded-1" type="text" id="title" name="title" placeholder="Inserire titolo o ISBN">
                <button class="btn btn-primary btn-sm" type="submit">Cerca</button>
            </form>

            <?php
            $item = '';
            // se post setto $item al termine di ricerca inserito
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $item = $_POST['title'];
            }

            // prelevo i risultati filtrati sul termine di ricerca (se non inserito li prende tutti)
            $resource = ricerca_libro($item);

            // mostra i risultati
            if(pg_num_rows($resource)>0){
                if ($item!='') printf('Risultati per: "%s" <br>',$item);
                print("
                    <div class=\"container-fluid bg-body-secondary rounded-4\">
                        <div class=\"row fw-bold\">
                            <div class=\"col-2\">ISBN</div><div class=\"col-auto\">Titolo</div>
                        </div>
                ");
            
                // Print
                while($row = pg_fetch_assoc($resource)){
                    printf("
                        <div class=\"row border-top border-dark-subtle border-1\">
                            <div class=\"col-2\"><a href='bookpage.php?isbn=%s'>%s</a></div><div class=\"col-auto\"><a href='bookpage.php?isbn=%s'>%s</a></div>
                        </div>",
                        $row['isbn'], $row['isbn'], $row['isbn'], $row['titolo']
                    );
                }

                print("</div");
            } else {
                printf('Nessun risultato per: "%s"',$item);
            }
        
            ?>
        </div>

        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    </body>
</html>