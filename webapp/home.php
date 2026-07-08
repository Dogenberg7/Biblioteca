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
        <title>Dashboard | Biblioteca BDLab</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    </head>
    <body>
        <?php
            // includi la navbar
            include_once('navbar.php');
        ?>

        <div class="border border-2 rounded-4 bg-light m-2 p-2">
            <h1 class="h2 font-weight-normal">Benvenut* nella web app della biblioteca!</h1>
            <div class="pb-2">Usa la barra di navigazione per accedere alle varie sezioni.</div>
            <div class="pb-2">Home porta a questa pagina.</div>
            <div class="pb-2">
                Ricerca libro porta al catalogo dei libri, qui puoi inserire il titolo di un libro o il suo codice ISBN per cercare libri nella biblioteca.<br>
                Puoi cliccare i link per raggiungere la pagina del libro.<br>
                Sulla pagina del libro puoi visualizzarne le informazioni, accedere alle pagine degli autori e richiedere prestiti.<br>
                Per richiedere un prestito premi il pulsante sulla pagina del libro, puoi anche inserire una sede specifica, per esempio Indirizzo: Via Celoria 18 Città: Milano, se non è disponibile una copia nella sede specificata riceverai un'avviso e se vuoi potrai comunque richiederlo in altre sedi.
            </div>
            <div class="pb-2">
                Ricerca autori porta all'elenco degli autori, qui puoi inserire il nome e/o il cognome di un autore o il suo codice per cercare gli autori registrati nella biblioteca.<br>
                Puoi cliccare i link per raggiungere la pagina dell'autore.<br>
                Sulla pagina di un autore puoi visualizzarne le informazioni e accedere alle pagine delle sue opere.<br>
            <div class="pb-2">Profilo permette di visualizzare le informazioni del tuo account: username, nome, cognome, codice fiscale, categoria e ritardi. È possibile anche modificare la password e visualizzare lo storico dei propri prestiti.</div>
            <div>Logout termina la sessione e riporta alla pagina di login.</div>

            <?php
                // se l'utente è un bibliotecario stampa istruzioni aggiuntive
                if ($_SESSION['ruolo']=='bibliotecario'){
                    print('
                        <h1 class="h4 font-weight-normal pt-2">In quanto bibliotecario:</h1>
                        <div class="pb-2">
                            Hai accesso alla pagina Ricerca sedi, questa permette di cercare una sede per ID o per Indirizzo e/o città.<br>
                            Da qui si può accedere alla pagina di una sede e visualizzarne le statistiche e i prestiti in corso in ritardo.
                        </div>
                        <div class="pb-2">
                            Hai accesso alla pagina Gestione biblioteca.<br>
                            Questa pagina contiene diversi drop-down con un form ciascuno.
                            Ogni form mostra un messaggio di conferma o un elenco di errori che indicano cosa non è valido nei dati inseriti dopo l\'invio in base all\'esito dell\'operazione.
                        </div>
                        <h1 class="h5 font-weight-normal">Modifica la disponibilità di un libro:</h1>
                        <div class="pb-2">
                            Permette di modificare la disponibilità della copia di cui si inserisce l\'ID.<br>
                            Impostare una copia da \'prestata\' a \'disponibile\' ne causa la restituzione.<br>
                            Impostare una copia a \'rimossa\' ne rimuove la sede e rende la copia impossibile da prestare (operazione irreversibile).<br>
                            Se una copia \'prestata\' viene \'rimossa\' il prestito viene chiuso e la data di restituzione settata al 31/12/9999, causando l\'aggiunta di un ritardo e rendendo il prestito facilmente riconoscibile come causa della rimozione<br>
                            l\'opzione \'in restauro\' è utilizzabile quando la copia è temporaneamente non disponibile, di solito perchè appunto in restauro.
                        </div>
                        <h1 class="h5 font-weight-normal">Crea una nuova utenza:</h1>
                        <div class="pb-2">
                            Crea una nuova utenza utilizzando i dati inseriti.
                        </div>
                        <h1 class="h5 font-weight-normal">Modifica categoria:</h1>
                        <div class="pb-2">
                            Modifica la categoria dell\'utente inserito.
                        </div>
                        <h1 class="h5 font-weight-normal">Reset ritardi:</h1>
                        <div class="pb-2">
                            Azzera i ritardi dell\'utente inserito.
                        </div>
                        <h1 class="h5 font-weight-normal">Proroga prestito:</h1>
                        <div class="pb-2">
                            Proroga il prestito di cui si è inserito l\'ID per la durata inserita se non è già in ritardo.
                        </div>
                        <h1 class="h5 font-weight-normal">Inserimenti/modifiche:</h1>
                        <div class="pb-2">
                            Questa sezione permette di inserire e modificare elementi, quando segnalato, lasciare il campo ID vuoto per l\'inserimento, riempirlo per la modifica.<br>
                            Per la modifica lasciare vuoti i campi che non si desidera modificare.
                        </div>
                        <h1 class="h5 font-weight-normal">Sedi:</h1>
                        <div class="pb-2">
                            Inserisce/modifica una sede.
                        </div>
                        <h1 class="h5 font-weight-normal">Autori:</h1>
                        <div class="pb-2">
                            Inserisce/modifica un autore.
                        </div>
                        <h1 class="h5 font-weight-normal">Libri:</h1>
                        <div class="pb-2">
                            Inserisce/modifica un libro (è sempre necessario inserire il codice ISBN.
                        </div>
                        <h1 class="h5 font-weight-normal">Copie:</h1>
                        <div class="pb-2">
                            Inserisce/modifica una copia di un libro
                        </div>
                    ');
                }
            ?>
        </div>

        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    </body>
</html>