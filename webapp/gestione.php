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

    // se l'utente non è un bibliotecario torna alla home
    if ($_SESSION['ruolo'] !== 'bibliotecario'){
        header("Location: home.php");
        exit();
    }

    // Gestione dei vari form, ogni funzione restituisce un array di errori o messaggi di successo.
    if($_SERVER['REQUEST_METHOD'] === 'POST'){
        if (isset($_POST['form'])){
            switch ($_POST['form']){
                case 'Disponibilità':
                    // Form gestione disponibilità
                    $res = set_disponibilità($_POST['id'], $_POST['disponibilità']);
                    break;
                case 'CreaUtente':
                    // Form creazione utente
                    $res = create_user($_POST['cf'], $_POST['nome'], $_POST['cognome'], $_POST['username'], $_POST['password'], $_POST['passwordconf']);
                    break;
                case 'Categoria':
                    // Form modifica categoria
                    $res = set_category($_POST['username'], $_POST['categoria']);
                    break;
                case 'ResetRitardi':
                    // Form reset ritardi
                    $res = reset_late_returns($_POST['username']);
                    break;
                case 'Proroga':
                    // Form proroga prestiti
                    $res = delay_return_limit($_POST['id'], $_POST['months'], $_POST['days']);
                    break;
                case 'Sedi':
                    // form inserimento/modifica sedi
                    $res = locations_mngr($_POST['id'], $_POST['indirizzo'], $_POST['città']);
                    break;
                case 'Autori':
                    // form inserimento/modifica autori
                    $res = authors_mngr($_POST['id'], $_POST['nome'], $_POST['cognome'], array('day' => $_POST['giornon'], 'month' => $_POST['mesen'], 'year' => $_POST['annon']), array('day' => $_POST['giornom'], 'month' => $_POST['mesem'], 'year' => $_POST['annom']), $_POST['biografia']);
                    break;
                case 'Libri':
                    // form inserimento/modifica libri
                    $res = books_mngr($_POST['isbn'], isset($_POST['new']) ? true : false, $_POST['titolo'], $_POST['casaeditrice'], $_POST['autori'], $_POST['trama'], isset($_POST['delete']) ? true : false);
                    break;
                case 'Copie':
                    // form inserimento/modifica copie
                    $res = copies_mngr($_POST['id'], $_POST['isbn'], $_POST['sede']);
                    break;
            }
        }
    }
?>

<!DOCTYPE html>
<html lang="it">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Gestione biblioteca | Biblioteca BDLab</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    </head>
    <body>
        <?php
            // includi la navbar
            include_once('navbar.php');
        ?>

        <div class="border border-2 rounded-4 bg-light m-2 p-2">
            <div class="container-fluid">

                <?php
                // stampa esito delle operazioni
                if (isset($res)){
                    print("<div class=\"row\"><div class=\"border border-2 rounded-4 bg-light p-2 mb-2 col-12\">");
                    foreach($res as $val) print($val);
                    print("</div></div>");
                }
                ?>

                <h1 class="row h3 font-weight-normal">Gestione disponibilità</h1>
                <div class="row">
                    <button class="btn btn-primary my-2 ms-2 col-4" data-bs-toggle="collapse" href="#BookAvailability" type="button">Modifica la disponibilità di un libro</button>
                </div>
                <div class="row">
                    <div class="border border-2 rounded-4 bg-light p-2 mb-2 collapse col-12" id="BookAvailability">
                        <div>Gestisci la disponibilità di un libro, inserendo id della copia e disponibilità.</div>
                        <form method="POST">
                            <input type="hidden" name="form" value="Disponibilità">
                            <div class="row">
                                <label for="id" class="col-2 col-form-label">ID copia:</label>
                                <div class="col-3"><input class="form-control-sm border border-1 rounded-1" type="text" id="id" name="id" placeholder="Inserire ID copia" required></div>
                                <div class="col-3">
                                    <select class="form-select form-select-sm" name="disponibilità" required aria-describedby="disponibilità">
                                        <option disabled selected value>-- Selezionare Disponibilità --</option>
                                        <option value="disponibile">Disponibile</option>
                                        <option value="in restauro">In restauro</option>
                                        <option value="rimosso">Rimossa definitivamente</option>
                                    </select>
                                </div>
                                <span id="disponibilità" class="col-3 form-text"> Una copia rimossa definitivamente non può più essere modificata in alcun modo.</span>
                            </div>
                            <button class="btn btn-primary btn-sm" type="submit">Conferma</button>
                        </form>
                    </div>
                </div>

                <h1 class="row h3 mt-3 font-weight-normal">Gestione utenti</h1>
                <div class="row">
                    <button class="btn btn-primary my-2 ms-2 col-4" data-bs-toggle="collapse" href="#CreateUser" type="button">Crea una nuova utenza</button>
                </div>
                <div class="row">
                    <div class="border border-2 rounded-4 bg-light p-2 mb-2 collapse col-12" id="CreateUser">
                        <div>Crea un nuovo utente inserendo codice fiscale, nome, cognome, username e password (con conferma).</div>
                        <form method="POST">
                            <input type="hidden" name="form" value="CreaUtente">
                            <div class="row">
                                <label for="cf" class="col-2 col-form-label">Codice fiscale:</label>
                                <div class="col-10"><input class="form-control-sm border border-1 rounded-1" type="text" id="cf" name="cf" placeholder="Inserire codice fiscale" required></div>
                            </div>
                            <div class="row">
                                <label for="nome" class="col-2 col-form-label">Nome:</label>
                                <div class="col-10"><input class="form-control-sm border border-1 rounded-1" type="text" id="nome" name="nome" placeholder="Inserire nome" required></div>
                            </div>
                            <div class="row">
                                <label for="cognome" class="col-2 col-form-label">Cognome:</label>
                                <div class="col-10"><input class="form-control-sm border border-1 rounded-1" type="text" id="cognome" name="cognome" placeholder="Inserire cognome" required></div>
                            </div>
                            <div class="row">
                                <label for="username" class="col-2 col-form-label">Username:</label>
                                <div class="col-10"><input class="form-control-sm border border-1 rounded-1" type="text" id="username" name="username" placeholder="Inserire username" required></div>
                            </div>
                            <div class="row">
                                <label for="password" class="col-2 col-form-label">Password:</label>
                                <div class="col-10"><input class="form-control-sm border border-1 rounded-1" type="password" id="password" name="password" placeholder="Inserire password" required></div>
                            </div>
                            <div class="row">
                                <label for="passwordconf" class="col-2 col-form-label">Conferma password:</label>
                                <div class="col-10"><input class="form-control-sm border border-1 rounded-1" type="password" id="passwordconf" name="passwordconf" placeholder="Conferma password" required></div>
                            </div>
                            <button class="btn btn-primary btn-sm" type="submit">Conferma</button>
                        </form>
                    </div>
                </div>

                <div class="row">
                    <button class="btn btn-primary my-2 ms-2 col-4" data-bs-toggle="collapse" href="#ChangeCategory" type="button">Modifica categoria</button>
                </div>
                <div class="row">
                    <div class="border border-2 rounded-4 bg-light p-2 mb-2 collapse col-12" id="ChangeCategory">
                        <div>Modifica la categoria dell'utente selezionato.</div>
                        <form method="POST">
                            <input type="hidden" name="form" value="Categoria">
                            <div class="row">
                                <label for="username" class="col-2 col-form-label">Username:</label>
                                <div class="col-3"><input class="form-control-sm border border-1 rounded-1" type="text" id="username" name="username" placeholder="Inserire username" required></div>
                                <div class="col-3">
                                    <select class="form-select form-select-sm" name="categoria" required>
                                        <option disabled selected value>-- Selezionare categoria --</option>
                                        <option value="FALSE">Base</option>
                                        <option value="TRUE">Premium</option>
                                    </select>
                                </div>
                            </div>
                            <button class="btn btn-primary btn-sm" type="submit">Conferma</button>
                        </form>
                    </div>
                </div>

                <div class="row">
                    <button class="btn btn-primary my-2 ms-2 col-4" data-bs-toggle="collapse" href="#ResetLate" type="button">Reset ritardi</button>
                </div>
                <div class="row">
                    <div class="border border-2 rounded-4 bg-light p-2 mb-2 collapse col-12" id="ResetLate">
                        <div>Azzera i ritardi dell'utente selezionato.</div>
                        <form method="POST">
                            <input type="hidden" name="form" value="ResetRitardi">
                            <div class="row">
                                <label for="username" class="col-2 col-form-label">Username:</label>
                                <div class="col-3"><input class="form-control-sm border border-1 rounded-1" type="text" id="username" name="username" placeholder="Inserire username" required></div>
                            </div>
                            <button class="btn btn-primary btn-sm" type="submit">Conferma</button>
                        </form>
                    </div>
                </div>

                <div class="row">
                    <button class="btn btn-primary my-2 ms-2 col-4" data-bs-toggle="collapse" href="#DelayRestitution" type="button">Proroga prestito</button>
                </div>
                <div class="row">
                    <div class="border border-2 rounded-4 bg-light p-2 mb-2 collapse col-12" id="DelayRestitution">
                        <div>Proroga un prestito (a patto che non sia già in ritardo), inserire l'id del prestito e la durata della proroga.</div>
                        <form method="POST">
                            <input type="hidden" name="form" value="Proroga">
                            <div class="row">
                                <label for="id" class="col-2 col-form-label">ID prestito:</label>
                                <div class="col-3"><input class="form-control-sm border border-1 rounded-1" type="text" id="id" name="id" placeholder="Inserire ID prestito" required></div>
                                <label for="proroga" class="col-2 col-form-label">Durata proroga:</label>
                                <div class="col-3">
                                    <div class="input-group input-group-sm" id="proroga" name="prg">
                                        <input type="text" class="form-control" name="months" placeholder="Mesi">
                                        <span class="input-group-text" id="months">mesi</span>
                                        <input type="text" class="form-control" name="days" placeholder="Giorni">
                                        <span class="input-group-text" id="days">giorni</span>
                                    </div>
                                </div>
                            </div>
                            <button class="btn btn-primary btn-sm" type="submit">Conferma</button>
                        </form>
                    </div>
                </div>

                <h1 class="row h3 mt-3 font-weight-normal">Inserimenti/modifiche</h1>
                <div>Quando indicato lasciare i campi vuoti per nuovi inserimenti, riempirli per la modifica.<br>In caso di modifica riempire solo i campi da modificare.</div>
                <div class="row">
                    <button class="btn btn-primary my-2 ms-2 col-4" data-bs-toggle="collapse" href="#Locations" type="button">Sedi</button>
                </div>
                <div class="row">
                    <div class="border border-2 rounded-4 bg-light p-2 mb-2 collapse col-12" id="Locations">
                        <div>Gestione delle sedi.</div>
                        <form method="POST">
                            <input type="hidden" name="form" value="Sedi">
                            <div class="row">
                                <label for="id" class="col-2 col-form-label">ID sede:</label>
                                <div class="col-10"><input class="form-control-sm border border-1 rounded-1" type="text" id="id" name="id" placeholder="Inserire ID sede" aria-describedby="sede"><span id="sede" class="form-text"> Lasciare vuoto per inserimento.</span></div>
                            </div>
                            <div class="row">
                                <label for="indirizzo" class="col-2 col-form-label">Indirizzo:</label>
                                <div class="col-10"><input class="form-control-sm border border-1 rounded-1" type="text" id="indirizzo" name="indirizzo" placeholder="es: Via Celoria 18"></div>
                            </div>
                            <div class="row">
                                <label for="città" class="col-2 col-form-label">Città:</label>
                                <div class="col-10"><input class="form-control-sm border border-1 rounded-1" type="text" id="città" name="città" placeholder="es: Milano"></div>
                            </div>
                            <div class="row">
                                <span class="col-auto form-text">Riempire sia Indirizzo che Città per l'inserimento.</span>
                            </div>
                            <button class="btn btn-primary btn-sm" type="submit">Conferma</button>
                        </form>
                    </div>
                </div>

                <div class="row">
                    <button class="btn btn-primary my-2 ms-2 col-4" data-bs-toggle="collapse" href="#Authors" type="button">Autori</button>
                </div>
                <div class="row">
                    <div class="border border-2 rounded-4 bg-light p-2 mb-2 collapse col-12" id="Authors">
                        <div>Gestione degli autori.</div>
                        <form method="POST">
                            <input type="hidden" name="form" value="Autori">
                            <div class="row">
                                <label for="id" class="col-2 col-form-label">ID autore:</label>
                                <div class="col-10"><input class="form-control-sm border border-1 rounded-1" type="text" id="id" name="id" placeholder="Inserire ID autore" aria-describedby="autore"><span id="autore" class="form-text"> Lasciare vuoto per inserimento.</span></div>
                            </div>
                            <div class="row">
                                <label for="nome" class="col-2 col-form-label">Nome:</label>
                                <div class="col-10"><input class="form-control-sm border border-1 rounded-1" type="text" id="nome" name="nome" placeholder="Inserire nome autore"></div>
                            </div>
                            <div class="row">
                                <label for="cognome" class="col-2 col-form-label">Cognome:</label>
                                <div class="col-10"><input class="form-control-sm border border-1 rounded-1" type="text" id="cognome" name="cognome" placeholder="Inserire cognome autore"></div>
                            </div>
                            <div class="row">
                                <label for="nascita" class="col-2 col-form-label">Data di nascita:</label>
                                <div class="col-4">
                                    <div class="input-group input-group-sm" id="nascita">
                                        <span class="input-group-text">giorno</span>
                                        <input type="text" class="form-control" name="giornon" placeholder="dd">
                                        <span class="input-group-text">mese</span>
                                        <input type="text" class="form-control" name="mesen" placeholder="mm">
                                        <span class="input-group-text">anno</span>
                                        <input type="text" class="form-control" name="annon" placeholder="yyyy">
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <label for="morte" class="col-2 col-form-label">Data di morte:</label>
                                <div class="col-4">
                                    <div class="input-group input-group-sm" id="morte">
                                        <span class="input-group-text">giorno</span>
                                        <input type="text" class="form-control" name="giornom" placeholder="dd">
                                        <span class="input-group-text">mese</span>
                                        <input type="text" class="form-control" name="mesem" placeholder="mm">
                                        <span class="input-group-text">anno</span>
                                        <input type="text" class="form-control" name="annom" placeholder="yyyy">
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <label for="biografia" class="col-2 col-form-label">Biografia:</label>
                                <div class="col-10"><textarea class="form-control-sm border border-1 rounded-1" type="text" id="biografia" name="biografia" placeholder="Inserire biografia"></textarea></div>
                            </div>
                            <div class="row">
                                <span class="col-auto form-text">Riempire almeno il nome per l'inserimento.</span>
                            </div>
                            <button class="btn btn-primary btn-sm" type="submit">Conferma</button>
                        </form>
                    </div>
                </div>

                <div class="row">
                    <button class="btn btn-primary my-2 ms-2 col-4" data-bs-toggle="collapse" href="#Books" type="button">Libri</button>
                </div>
                <div class="row">
                    <div class="border border-2 rounded-4 bg-light p-2 mb-2 collapse col-12" id="Books">
                        <div>Gestione libri.</div>
                        <form method="POST">
                            <input type="hidden" name="form" value="Libri">
                            <div class="row">
                                <label for="isbn" class="col-2 col-form-label">ISBN:</label>
                                <div class="col-3"><input class="form-control-sm border border-1 rounded-1" type="text" id="isbn" name="isbn" placeholder="Inserire ISBN" required></div>
                                <div class="col-2 form-check">
                                    <input class="form-check-input" type="checkbox" value="t" name="new" id="new">
                                    <label class="form-check-label" for="new">Nuovo inserimento</label>
                                </div>
                            </div>
                            <div class="row">
                                <label for="titolo" class="col-2 col-form-label">Titolo:</label>
                                <div class="col-10"><input class="form-control-sm border border-1 rounded-1" type="text" id="titolo" name="titolo" placeholder="Inserire titolo"></div>
                            </div>
                            <div class="row">
                                <label for="casaeditrice" class="col-2 col-form-label">Casa editrice:</label>
                                <div class="col-10"><input class="form-control-sm border border-1 rounded-1" type="text" id="casaeditrice" name="casaeditrice" placeholder="Inserire casa editrice"></div>
                            </div>
                            <div class="row">
                                <label for="autori" class="col-2 col-form-label">Autori:</label>
                                <div class="col-3"><input class="form-control-sm border border-1 rounded-1" type="text" id="autori" name="autori" placeholder="Inserire ID autori"></div>
                                <div class="col-2 form-check">
                                    <input class="form-check-input" type="checkbox" value="t" name="delete" id="delete">
                                    <label class="form-check-label" for="delete">Rimuovi autori</label>
                                </div>
                            </div>
                            <div class="row">
                                <label for="trama" class="col-2 col-form-label">Trama:</label>
                                <div class="col-10"><textarea class="form-control-sm border border-1 rounded-1" type="text" id="trama" name="trama" placeholder="Inserire trama"></textarea></div>
                            </div>
                            <div class="row">
                                <span id="autori" class="col-auto form-text">Usare la checkbox "Nuovo inserimento" per inserire un libro nel database.<br>Ogni libro deve avere almeno un titolo e un autore, è possibile aggiungerne diversi alla volta inserendo gli ID separati da spazi.<br>es. 00000001 00000002 ...<br>È possibile rimuovere gli autori elencati tramite la checkbox "Rimuovi autori".</span>
                            </div>
                            <button class="btn btn-primary btn-sm" type="submit">Conferma</button>
                        </form>
                    </div>
                </div>

                <div class="row">
                    <button class="btn btn-primary my-2 ms-2 col-4" data-bs-toggle="collapse" href="#Copies" type="button">Copie</button>
                </div>
                <div class="row">
                    <div class="border border-2 rounded-4 bg-light p-2 mb-2 collapse col-12" id="Copies">
                        <div>Gestione Copie.</div>
                        <form method="POST">
                            <input type="hidden" name="form" value="Copie">
                            <div class="row">
                                <label for="id" class="col-2 col-form-label">ID copia:</label>
                                <div class="col-10"><input class="form-control-sm border border-1 rounded-1" type="text" id="id" name="id" placeholder="Inserire ID copia" aria-describedby="copia"><span id="copia" class="form-text"> Lasciare vuoto per inserimento.</span></div>
                            </div>
                            <div class="row">
                                <label for="isbn" class="col-2 col-form-label">ISBN:</label>
                                <div class="col-10"><input class="form-control-sm border border-1 rounded-1" type="text" id="isbn" name="isbn" placeholder="Inserire ISBN"></div>
                            </div>
                            <div class="row">
                                <label for="sede" class="col-2 col-form-label">ID sede:</label>
                                <div class="col-10"><input class="form-control-sm border border-1 rounded-1" type="text" id="sede" name="sede" placeholder="Inserire ID sede"></div>
                            </div>
                            <div class="row">
                                <span class="col-auto form-text">Riempire sia ISBN che ID sede per l'inserimento.</span>
                            </div>
                            <button class="btn btn-primary btn-sm" type="submit">Conferma</button>
                        </form>
                    </div>
                </div>

            </div>
        </div>

        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    </body>
</html>