<?php
// Costanti DB
define ("myhost", "db");
define ("myport", "5432");
define ("myuser", "webapp" /*"camilla_pascucci"*/);
define ("mypsw", "Webapp_123"/*"20632A"*/);
define ("mydb", "BD-LAB_20632A_PascucciCamilla");

// Costante timeout della sessione
define('session_timeout', 1200);

// Connette al DB della biblioteca
function connectDB(){
    $connection = "host=".myhost." dbname=".mydb." port=".myport." user=".myuser." password=".mypsw;
    return pg_connect($connection);
}

// Chiude una connessione
function disconnectDB($db) {
    return pg_close($db);
}

// Controlla che la lunghezza e i caratteri dello username siano validi, ritorna true o una stringa di errore
function check_usrnm($username){
    if(strlen($username) < 3 || strlen($username) > 20 || !preg_match('/^[\p{L}\p{N}_-]+$/u',$username)){
        return "<p style=\"color:red;\">Lo username deve contenere minimo 3 caratteri, massimo 20 e solo lettere (anche con accenti e segni diacritici) maiuscole, minuscole, numeri e i simboli _ e -.</p>";
    }
    return true;
}

// Controlla che la password sia valida, ritorna true o un array di stringhe contenenti gli errori
function check_psw($password){
    // Array stringhe di errore
    $error = [];

    // Controllo lunghezza minima
    if(strlen($password)<8){
        $error[] = "<p style=\"color:red;\">La password contiene meno di 8 caratteri</p>";
    }

    // Controllo lunghezza massima, 128 è un buon limite in caso si usi un password generator, avere un limite massimo riduce le operazioni necessarie per il confronto
    if(strlen($password)>128){
        $error[] = "<p style=\"color:red;\">La password contiene più di 128 caratteri</p>";
    }

    // Controlli con espressioni regolari
    // Almeno una minuscola
    if (!preg_match('/[a-z]/', $password)) {
        $error[] = "<p style=\"color:red;\">La password non contiene una lettera minuscola (a-z)</p>";
    }

    // Almeno una maiuscola
    if (!preg_match('/[A-Z]/', $password)) {
        $error[] = "<p style=\"color:red;\">La password non contiene una lettera maiuscola (A-Z)</p>";
    }

    // Almeno un numero
    if (!preg_match('/[0-9]/', $password)) {
        $error[] = "<p style=\"color:red;\">La password non contiene un numero (0-9)</p>";
    }

    // Almeno un simbolo tra ~`!@#$%^&*()_-+={[}]|\:;"'<,>.?/ (la regex usa escaping per caratteri speciali)
    if (!preg_match('/[~`!@#\$%\^&\*\(\)_\-\+=\{\[\}\]\|\\:;\"\'<,>\.\?\/]/', $password)){
        $error[] = "<p style=\"color:red;\">La password non contiene un simbolo tra ~`!@#\$%^&*()_-+={[}]|\:;\"'<,>.?/</p>";
    }

    // Aggiungere eventuali altri controlli

    /*
        Limitare i caratteri ammessi non è strettamente necessario dato che
        la password inserita nel DB sarà un hash e verrà inserita
        tramite query parametrizzate con pg_prepare e pg_execute, non
        si rischia quindi sql injection, inoltre permettere altri caratteri
        aumenta la sicurezza della password, sono ammessi anche spazi
        per parmettere oltre a password anche passphrase che possono
        essere più sicure.
    */

    if (empty($error)) return true;

    return $error;
}

// Dati username e password restituisce null se errati o un array con username e ruolo
function login($username,$password){
    $logged = null;

    // Controllo se la password e lo username rispettano il formato (risparmia operazioni sul DB, particolarmente utile per attacchi DDoS)
    if (!(check_usrnm($username) === true && check_psw($password) === true)){
        return $logged;
    }

    // Preparo ed eseguo la query
    $db = connectDB();

    // Preleva username e ruolo se username e md5 della password coincidono con quelli di una riga della tabella utente
    $sql = "SELECT u.username, u.ruolo
	        FROM utente u
	        WHERE u.username = $1
		        AND u.password = $2;";

    $result = pg_prepare($db, "login", $sql);
    $result = pg_execute($db, "login", array($username, md5($password)));

    // Se ci sono risultati restitusco i valori trovati
    if($row = pg_fetch_assoc($result)){
    	$logged = array('username'=>$row['username'], 'ruolo'=>$row['ruolo']);
    }

    disconnectDB($db);
    
    return $logged;
}

// Distrugge la sessione e reindirizza alla pagina di login
function logout(){
    session_unset(); // Rimuove tutte le variabili di sessione
    session_destroy(); // Distrugge la sessione
    // Gestire reindirizzamento fuori dalla funzione
}

// Verifica la validità della sessione
function verify_session(){
    // Controlla che lo username sia settato (quindi se esiste una sessione) e se la sessione è scaduta
    if (!isset($_SESSION['username']) || time() - $_SESSION['last_activity'] > session_timeout) {
        return false;
    }

    // Se la sessione è valida aggiorna last activity resettando il timeout della sessione
    $_SESSION['last_activity'] = time();

    return true;
}

// Preleva le informazioni dell'utente per mostrarle nel profilo
function get_user($username){
    $db = connectDB();

    // Preleva username, codice fiscale, nome, cognome, categoria e ritardi dell'utente
    $sql = "SELECT
                username,
                codice_fiscale,
                nome,
                cognome,
                categoria,
                ritardi
            FROM utente
            WHERE username = $1;";

    $resource = pg_prepare($db, "get_user", $sql);
    $resource = pg_execute($db, "get_user", array($username));

    $row = pg_fetch_assoc($resource);

    disconnectDB($db);

    return $row;
}

// Modifica la password
function change_psw($username, $o_psw, $n_psw, $c_psw){
    $error = [];
    // Verifica che la password vecchia corrisponda al pattern, se non corrisponde allora è per forza errata
    if(check_psw($o_psw) !== true){
        $error[] = "<p style=\"color:red;\">Password errata.</p>";
    }

    // Verifica che la password nuova corrisponda al pattern
    $check = check_psw($n_psw);
    if($check !== true){
        foreach($check as $val){
            $error[] = $val;
        }
    }

    // Controlla che password nuova e la conferma coincidano
    if ($n_psw !== $c_psw){
        $error[] = "<p style=\"color:red;\">Le password non coincidono.</p>";
    }

    // Se ci sono errori la funzione termina e restituisce l'array degli errori
    if (!empty($error)) return $error;
    
    $db = connectDB();

    // Aggiorna la password dell'utente se coincide con quella vecchia
    $sql = "UPDATE utente
            SET password = $1 -- $1 = new_password
            WHERE username = $2 -- $2 = in_username
	        AND password = $3; -- $3 = old_password";

    $resource = pg_prepare($db, "change_psw", $sql);
    $resource = pg_execute($db, "change_psw", array(md5($n_psw), $username, md5($o_psw)));
    
    // Analizza il risultato per comunicare se l'operazione è andata a buon fine
    $res = pg_affected_rows($resource);

    disconnectDB($db);

    if($res === 1){
        return array("<p style=\"color:green;\">Password modificata con successo.</p>");
    } else{
        return array("<p style=\"color:red;\">Password errata.</p>");
    }
}

// Dato un termine di ricerca restituisce isbn e titolo di tutti i libri che contengono il termine nell'isbn o nel titolo
function ricerca_libro($search_term){
    $db = connectDB();

    $sql = "SELECT l.isbn, l.titolo
	        FROM libro l
	        WHERE LOWER(l.titolo) LIKE '%' || $1 || '%' 
		        OR LOWER(l.isbn) LIKE '%' || $1 || '%'
	        ORDER BY titolo, isbn;";
            
    $resource = pg_prepare($db, "ricerca", $sql);
    $resource = pg_execute($db, "ricerca", array(strtolower($search_term)));
  
    disconnectDB($db);
  
    return $resource;
}

// Dato un termine di ricerca restituisce id formattato, nome e cognome di tutti gli autori che contengono il termine nell'id o in <nome cognome>
function ricerca_autore($search_term){
    $db = connectDB();
  
    $sql = "SELECT
                LPAD(a.id::TEXT,8,'0')::VARCHAR AS id,
                a.nome,
                a.cognome
	        FROM autore a
	        WHERE LOWER(a.nome || COALESCE(' ' || a.cognome, '')) LIKE '%' || $1 || '%' 
		        OR LPAD(a.id::TEXT,8,'0') LIKE '%' || $1 || '%'
	        ORDER BY nome, cognome;";
              
    $resource = pg_prepare($db, "ricerca", $sql);
    $resource = pg_execute($db, "ricerca", array(strtolower($search_term)));
    
    disconnectDB($db);
    
    return $resource;
}

// Dato un id o un indirizzo e/o città restituisce id formattato, indirizzo e città di tutte le sedi per cui l'id inserito è una sottostringa dell'id o hanno l'indirizzo e/o la città inseriti
function ricerca_sede($id, $indirizzo, $città){
    $db = connectDB();
  
    $sql = "SELECT
                LPAD(s.id::TEXT,8,'0')::VARCHAR AS id,
                s.indirizzo,
                s.città
	        FROM sede s
	        WHERE LPAD(s.id::TEXT,8,'0') LIKE '%' || NULLIF($1,'') || '%' 
		        OR ($1 = '' 
                    AND LOWER(s.indirizzo) LIKE '%' || $2 || '%' 
                    AND LOWER(s.città) LIKE '%' || $3 || '%'
                )
	        ORDER BY città, indirizzo;";
              
    $resource = pg_prepare($db, "ricerca", $sql);
    $resource = pg_execute($db, "ricerca", array($id, strtolower($indirizzo), strtolower($città)));
    
    disconnectDB($db);
    
    return $resource;
}

// Dato un id di una sede ne restituisce le statistiche
function sede_stats($id){
    $db = connectDB();

    // Preleva indirizzo, città e numero di ISBN, copie e prestiti in corso gestiti dalla sede
    $sql = "SELECT
		        s.indirizzo,
		        s.città,
		        COUNT(DISTINCT c.libro) AS nisbn,
		        COUNT(DISTINCT c.id) AS ncopie,
		        COUNT(p.id) AS nprestiti
	        FROM sede s
	        LEFT JOIN copia c
                ON c.sede = s.id
	        LEFT JOIN prestito p
                ON p.copia = c.id 
                    AND p.data_restituzione IS NULL
	        WHERE s.id = $1
	        GROUP BY s.indirizzo, s.città;";

    $resource = pg_prepare($db, "stats", $sql);
    $resource = pg_execute($db, "stats", array($id));

    disconnectDB($db);

    return $resource;
}

// Dato un id di una sede ne restituisce i prestiti in corso attualmente in ritardo
function ritardi_sede($id){
    $db = connectDB();

    // Per ogni prestito preleva id del prestito formattato, id della copia formattato, ISBN del libro, titolo del libro e username dell'utente che ha richiesto il prestito
    $sql = "SELECT
		        LPAD(p.id::TEXT,8,'0')::VARCHAR AS prestito,
		        LPAD(c.id::TEXT,8,'0')::VARCHAR AS copia,
		        l.isbn,
		        l.titolo,
		        u.username AS utente
	        FROM copia c
	        JOIN libro l
                ON c.libro = l.isbn
	        JOIN sede s
                ON c.sede = s.id
	        JOIN prestito p
                ON p.copia = c.id
	        JOIN utente u
                ON u.codice_fiscale = p.lettore
	        WHERE LPAD(s.id::TEXT,8,'0') = LPAD($1,8,'0')
		        AND p.data_inizio + p.limite_restituzione < CURRENT_DATE
		        AND data_restituzione IS NULL;";

    $resource = pg_prepare($db, "ritardi", $sql);
    $resource = pg_execute($db, "ritardi", array($id));

    disconnectDB($db);

    return $resource;
}

// Dato un isbn ne restituisce una tabella con titolo, trama, casa editrice e id, nome e cognome di ogni autore
function get_book($isbn){
    $db = connectDB();

    $sql = "SELECT
                l.titolo,
                l.trama,
                l.casa_editrice,
                LPAD(a.id::TEXT, 8, '0')::VARCHAR AS id,
                a.nome,
                a.cognome
	        FROM libro l
	        JOIN scritto_da sd
                ON l.isbn = sd.libro
	        JOIN autore a
                ON a.id = sd.autore
	        WHERE LOWER(l.isbn) = LOWER($1);";

    $resource = pg_prepare($db, "libro", $sql);
    $resource = pg_execute($db, "libro", array($isbn));

    disconnectDB($db);

    return $resource;
}

// Dato l'id di un autore ne restituisce nome, cognome, nascita, morte, biografia e isbn e titolo delle opere
function get_author($id){
    $db = connectDB();

    $sql = "SELECT
                a.nome,
                a.cognome,
                TO_CHAR(a.data_nascita,'DD/MM/YYYY') AS data_nascita,
                TO_CHAR(a.data_morte,'DD/MM/YYYY') AS data_morte,
                a.biografia,
                l.isbn,
                l.titolo 
	        FROM libro l
	        JOIN scritto_da sd
                ON l.isbn = sd.libro
	        RIGHT JOIN autore a
                ON a.id = sd.autore
	        WHERE LPAD(a.id::TEXT,8,'0')::CHAR(8) = $1;";

    $resource = pg_prepare($db, "autore", $sql);
    $resource = pg_execute($db, "autore", array($id));

    disconnectDB($db);

    return $resource;
}

// Controlla se l'utente può richiedere un prestito, se può cerca le copie del libro disponibili,
// se esiste una copia disponibile del libro nella sede specificata (o una qualsiasi se la sede non è specificata)
// concede il prestito, restituisce una stringa con un messaggio di conferma o in caso di fallimento la ragione
function get_prestito($username, $isbn, $addr, $city){
    $db = connectDB();

    // Controlla se l'utente può richiedere un prestito (può quando prestiti in corso < limite della sua categoria e numero ritardi < 5)
    $sql = "SELECT can_prestito($1);";

    $resource = pg_prepare($db, "can_prestito", $sql);
    $resource = pg_execute($db, "can_prestito", array($username));

    $row = pg_fetch_assoc($resource);

    // 't' = può richiederlo, se non è 't' viene restituita la ragione
    if ($row['can_prestito'] != 't'){
        disconnectDB($db);
        return "<p style=\"color:red;\">" . $row['can_prestito'] . "</p>";
    }

    // Trova le copie disponibili
    $sql = "SELECT *
            FROM get_copie($1, $2, $3)
            WHERE disponibilità = 'disponibile';";

    $resource = pg_prepare($db, "get_copia", $sql);
    $resource = pg_execute($db, "get_copia", array($isbn, $addr, $city));

    // Controlla se ci sono copie disponibili
    if(pg_num_rows($resource) == 0){
        disconnectDB($db);
        return "<p style=\"color:red;\">Siamo spiacenti, al momento nessuna copia del libro selezionato è disponibile.</p>";
    }

    // Controlla la prima copia, get_copia le ordina in modo che se viene specificata una sede ed esiste una copia in quella sede allora
    // le copie in quella sede saranno i primi risultati, se non viene specificata una sede tutte le copie saranno segnate come nella
    // sede specificata, se non esiste una copia nella sede specificata lo comunica e chiede di controllare che la sede sia giusta, provare in un'altra sede o non specificare una sede
    $row = pg_fetch_assoc($resource);

    if ($row['sede_specificata'] === 'f'){
        disconnectDB($db);
        return "<p style=\"color:red;\">Siamo spiacenti, al momento nessuna copia del libro selezionato è disponibile nella sede in " . $addr . ", " . $city . ", è tuttavia disponibile in altre sedi, la preghiamo di verificare la correttezza della sede inserita, provare in un'altra o richiedere un prestito in una sede non specificata.</p>";
    }

    // Richiede il prestito della prima copia restituita
    $sql = "SELECT new_prestito($1, $2::INT);";

    $resource = pg_prepare($db, "prestito", $sql);
    $resource = pg_execute($db, "prestito", array($username, $row['id']));

    $row = pg_fetch_assoc($resource);

    // Restituisce un messaggio di conferma con la data del limite di restituzione
    if($row['new_prestito'] === 't'){
        $limite = new DateTime();
        $limite->modify('+1 month');

        disconnectDB($db);
        return "<p style=\"color:green;\">Prestito creato con successo, limite di restituzione: " . $limite->format('d-m-Y') . "</p>";
    } else {
        disconnectDB($db);
        return "<p style=\"color:red;\">Qualcosa è andato storto...</p>";
    }
}

// Restituisce lo storico dei prestiti, filtrato per username e ordinato per id del prestiti discendente in modo che i prestiti
// più recenti (e quindi probabilmente in corso) siano in cima
function storico_prestiti($username){
    $db = connectDB();

    // Preleva per ogni prestito id del prestito (solo per ordinare), codice fiscale, username, ID della copia formattato, titolo, date di inizio, limite e restituzione formattate
    $sql = "SELECT
                p.id,
                u.codice_fiscale AS lettore_cf,
                u.username AS lettore_usr,
                LPAD(c.id::TEXT, 8, '0') AS id_copia,
                l.isbn AS isbn_copia,
                l.titolo AS titolo_copia,
                TO_CHAR(p.data_inizio,'DD/MM/YYYY') AS inizio,
                TO_CHAR((p.data_inizio + p.limite_restituzione)::DATE,'DD/MM/YYYY') AS limite,
                TO_CHAR(p.data_restituzione,'DD/MM/YYYY') AS restituzione
	        FROM prestito p
	        JOIN copia c
                ON p.copia = c.id
	        JOIN libro l
                ON c.libro = l.isbn
	        JOIN utente u
                ON p.lettore = u.codice_fiscale 
            WHERE u.username = $1
            ORDER BY p.id DESC;";

    $resource = pg_prepare($db, "storico", $sql);
    $resource = pg_execute($db, "storico", array($username));

    disconnectDB($db);

    return $resource;
}

// Restituisce tutte le copie di un libro
function elenco_copie($isbn){
    $db = connectDB();

    $sql = "SELECT *
            FROM get_copie($1,'','')
            ORDER BY id;";

    $resource = pg_prepare($db, "get_copie", $sql);
    $resource = pg_execute($db, "get_copie", array($isbn));

    disconnectDB($db);

    return $resource;
}

// Funzioni per la gestione della biblioteca, le operazioni sul DB sono precedute da numerosi controlli sugli argomenti
// per verificarne la validità, ogni volta che viene incontrato un errore la sua stringa di errore viene aggiunta a $error
// alla fine dei controlli se $error ha elementi la funzione termina restituendolo, in questo modo posso mostrare tutti gli
// errori commessi in una volta sola invece di far ripetere tutto all'utente e mostrare un errore alla volta.
// È facilmente intuibile cosa verifichi ogni controllo leggendo la rispettiva stringa di errore.
// Se $error è vuoto eseguo le operazioni sul DB, queste effettuano ulteriori controlli (per esempio per evitare duplicati
// o modifiche a elementi inesistenti) e restituiscono una stringa di errore o di conferma che viene poi restituita dalla
// funzione per mostrare ulteriori errori o il successo dell'operazione.

// Imposta la disponibilità di una copia (impostare da 'prestato' a 'disponibile' per effettuare la restituzione)
function set_disponibilità($id, $disponibilità){
    $error = [];

    // Controlli sugli attributi
    // Validità dell'ID
    if (strlen($id) > 8 || !preg_match('/^[0-9]+$/', $id)){
        $error[] = "<p style=\"color:red;\">ID copia non valido.</p>";
    }

    if (!empty($error)) return $error;

    // Operazioni su DB
    $db = connectDB();

    // Una copia rimossa non può essere ripristinata quindi filtro sulle copie non rimosse
    $sql = "UPDATE copia
            SET disponibilità = $1
            WHERE id = $2::INT
                AND disponibilità != 'rimosso';";

    $resource = pg_prepare($db, "set_disponibilità", $sql);
    $resource = pg_execute($db, "set_disponibilità", array($disponibilità, $id));

    disconnectDB($db);

    // Esito operazione
    if (pg_affected_rows($resource) == 0){
        return array("<p style=\"color:red;\">Copia " . $id . " inesistente o rimossa definitivamente.</p>");
    }

    return array("<p style=\"color:green;\">Disponibilità della copia " . $id . " impostata su: " . $disponibilità . ".</p>");
}

// Creazione di un utente
function create_user($cf, $nome, $cognome, $username, $password, $passwordconf){
    $error = [];

    // Controlli sugli attributi
    // Validità dello username
    $check = check_usrnm($username);
    if ($check !== true) $error[] = $check;

    // Validità della password
    $check = check_psw($password);
    if($check !== true){
        foreach($check as $val){
            $error[] = $val;
        }
    }

    // Verifico che la password e la conferma coincidano
    if ($password != $passwordconf) $error[] = "<p style=\"color:red;\">Le password non coincidono.</p>";

    // Validità del codice fiscale
    $cf = strtolower($cf);
    if (strlen($cf) != 16 || !preg_match('/^[a-z0-9]+$/', $cf)) $error[] = "<p style=\"color:red;\">Codice fiscale non valido.</p>";

    // lunghezza del nome
    if (strlen($nome) > 20) $error[] = "<p style=\"color:red;\">Nome troppo lungo.</p>";
    if (!preg_match('/^[\p{L}\s\'-]+$/u', $nome)) $error[] = "<p style=\"color:red;\">Il nome contiene caratteri non validi.</p>";

    // lunghezza del cognome
    if (strlen($cognome) > 20) $error[] = "<p style=\"color:red;\">Cognome troppo lungo.</p>";
    if (!preg_match('/^[\p{L}\s\'-_]+$/u', $cognome)) $error[] = "<p style=\"color:red;\">Il cognome contiene caratteri non validi.</p>";

    // se ci sono errori termino la funzione e li comunico
    if (!empty($error)) return $error;

    // Operazioni su DB
    $db = connectDB();

    // Anche se categoria, ruolo e ritardi hanno dei default per sicurezza li inserisco esplicitamente
    $sql = "INSERT INTO utente(
                codice_fiscale,
                nome,
                cognome,
                username,
                password,
                categoria,
                ruolo,
                ritardi
            )
            VALUES(
                $1,
                $2,
                $3,
                $4,
                $5,
                FALSE,
                'lettore',
                0
            );";

    $resource = pg_prepare($db, "create_usr", $sql);
    $resource = @pg_execute($db, "create_usr", array($cf,$nome,$cognome,$username,md5($password)));

    // Esito operazione
    if ($resource === false){
        if (str_contains(pg_last_error($db),"utente_username_key")){
            $error = array("<p style=\"color:red;\">Username già in uso.</p>");
        } else if (str_contains(pg_last_error($db),"utente_pkey")){
            $error = array("<p style=\"color:red;\">Codice fiscale già in uso.</p>");
        }
    } else {
        $error = array("<p style=\"color:green;\">Utente " . $username . " inserito con successo.</p>");
    }

    disconnectDB($db);

    return $error;
}

// Modifica la categoria dell'utente inserito
function set_category($username, $category){
    // Controlli sugli attributi
    // validità dello username
    $check = check_usrnm($username);
    if ($check !== true) return array($check);    

    $db = connectDB();

    $sql = "UPDATE utente
            SET categoria = $1
            WHERE username = $2;";

    $resource = pg_prepare($db, "set_cat", $sql);
    $resource = pg_execute($db, "set_cat", array($category, $username));

    disconnectDB($db);

    // esito
    if (pg_affected_rows($resource) == 0){
        return array("<p style=\"color:red;\">Utente non trovato.</p>");
    }

    return array("<p style=\"color:green;\">Categoria dell'utente " . $username . " impostata con successo a " . (($category === 'TRUE') ? "premium" : "base") . ".</p>");
}

// Resetta i ritardi dell'utente inserito
function reset_late_returns($username){
    // validità dello username
    $check = check_usrnm($username);
    if (!($check === true)) return array($check);    

    $db = connectDB();

    $sql = "UPDATE utente
            SET ritardi = 0
            WHERE username = $1;";

    $resource = pg_prepare($db, "reset", $sql);
    $resource = pg_execute($db, "reset", array($username));

    disconnectDB($db);

    // esito
    if (pg_affected_rows($resource) == 0){
        return array("<p style=\"color:red;\">Utente non trovato.</p>");
    }

    return array("<p style=\"color:green;\">Azzerati i ritardi dell'utente " . $username . " con successo.</p>");
}

// Proroga un prestito non in ritardo
function delay_return_limit($id, $months, $days){
    $error = [];

    // validità id prestito
    if (strlen($id) > 8 || !preg_match('/^[0-9]+$/', $id)){
        $error[] = "<p style=\"color:red;\">ID prestito non valido.</p>";
    }

    // controllo che i valori inseriti per l'intervallo di tempo della proroga siano numeri
    if (!(preg_match('/^[0-9]+$/', $months) && preg_match('/^[0-9]+$/', $days))){
        $error[] = "<p style=\"color:red;\">Intervallo di tempo non valido.</p>";
    }    

    if(!empty($error)) return $error;

    $db = connectDB();

    $sql = "SELECT proroga_prestito(LPAD($1,8,'0'), $2);";

    $resource = pg_prepare($db, "proroga", $sql);
    $resource = pg_execute($db, "proroga", array($id, $months . ' months ' . $days . ' days'));

    disconnectDB($db);

    // esito
    $res = pg_fetch_assoc($resource);

    if (!($res['proroga_prestito'] === 'Prestito prorogato con successo.')){
        return array("<p style=\"color:red;\">" . $res['proroga_prestito'] . "</p>");
    }

    return array("<p style=\"color:green;\">Prestito prorogato con successo.</p>");
}

// Gestione sedi
function locations_mngr($id, $indirizzo, $città){
    // Rendo indirizzo e città minuscoli per rendere più difficile l'inserimento di duplicati
    $indirizzo = strtolower($indirizzo);
    $città = strtolower($città);

    // Controllo valori in input
    $error = [];

    // validità id
    if (!($id === '') && (strlen($id) > 8 || !preg_match('/^[0-9]+$/', $id))){
        $error[] = "<p style=\"color:red;\">ID sede non valido.</p>";
    }
    
    // controllo che se è un inserimento indirizzo e città siano stati compilati
    if ($id === '' && ($indirizzo === '' || $città === '')){
        $error[] = "<p style=\"color:red;\">Riempire indirizzo e città per l'inserimento.</p>";
    }

    // controllo che se è una modifica ci sia effettivamente qualcosa da modificare
    if (!($id === '') && $indirizzo === '' && $città === ''){
        $error[] = "<p style=\"color:red;\">Riempire almeno un campo per la modifica.</p>";
    }

    // lunghezza indirizzo
    if (strlen($indirizzo) > 100){
        $error[] = "<p style=\"color:red;\">Indirizzo troppo lungo.</p>";
    }

    // lunghezza città
    if (strlen($città) > 30){
        $error[] = "<p style=\"color:red;\">Nome della città troppo lungo.</p>";
    }

    // se ci sono errori termino la funzione e li comunico
    if (!empty($error)) return $error;

    // Tentativo di query
    $db = connectDB();

    $sql = "SELECT gestione_sedi($1, $2, $3);";

    $resource = pg_prepare($db, "sedi", $sql);
    $resource = pg_execute($db, "sedi", array($id, $indirizzo, $città));

    disconnectDB($db);

    // esito
    $res = pg_fetch_assoc($resource);

    if (str_contains($res['gestione_sedi'], "siste")){
        return array("<p style=\"color:red;\">" . $res['gestione_sedi'] . "</p>");
    }

    return array("<p style=\"color:green;\">" . $res['gestione_sedi'] . "</p>");
}

// Gestione autori
function authors_mngr($id, $nome, $cognome, $nascita, $morte, $biografia){
    // Controllo valori in input
    $error = [];

    // validità id
    if (!($id === '') && (strlen($id) > 8 || !preg_match('/^[0-9]+$/', $id))){
        $error[] = "<p style=\"color:red;\">ID autore non valido.</p>";
    }

    // lunghezza minima nome
    if (!($nome === '' ) && strlen($nome) < 3){
        $error[] = "<p style=\"color:red;\">Nome troppo corto.</p>";
    }

    // lunghezza massima nome
    if (strlen($nome) > 20){
        $error[] = "<p style=\"color:red;\">Nome troppo lungo.</p>";
    }

    // controllo che i caratteri del nome siano validi
    if (!($nome === '') && !preg_match('/^[\p{L}\s\'-_]+$/u', $nome)){
        $error[] = "<p style=\"color:red;\">Il nome contiene caratteri non validi.</p>";
    }

    // lunghezza massima cognome
    if (strlen($cognome) > 20){
        $error[] = "<p style=\"color:red;\">Cognome troppo lungo.</p>";
    }

    // controllo che i caratteri del cognome siano validi
    if (!($cognome === '') && !preg_match('/^[\p{L}\s\'-_]+$/u', $cognome)){
        $error[] = "<p style=\"color:red;\">Il cognome contiene caratteri non validi.</p>";
    }

    // lunghezza massima biografia
    if (strlen($biografia) > 2000){
        $error[] = "<p style=\"color:red;\">Biografia troppo lunga.</p>";
    }

    // Controlli sulle date, se inserite e valide vengono convertite in date, se non inserite in ''
    // nascita
    $empty = 0;
    foreach ($nascita as $val){
        if ($val === ''){
            $empty++;
        }
    }
    if ($empty != 3 && !checkdate((int) $nascita['month'], (int) $nascita['day'], (int) $nascita['year'])){
        $error[] = "<p style=\"color:red;\">Inserire una data di nascita valida.</p>";
    } else {
        $nascita = $nascita['year'] . '-' . $nascita['month'] . '-' . $nascita['day'];
    }
    if ($empty == 3) $nascita = '';

    // morte
    $empty = 0;
    foreach ($morte as $val){
        if ($val === ''){
            $empty++;
        }
    }
    if ($empty != 3 && !checkdate((int) $morte['month'], (int) $morte['day'], (int) $morte['year'])){
        $error[] = "<p style=\"color:red;\">Inserire una data di morte valida.</p>";
    } else{
        $morte = $morte['year'] . '-' . $morte['month'] . '-' . $morte['day'];
    }
    if ($empty == 3) $morte = '';

    // se è un inserimento il nome deve essere compilato
    if ($id === '' && $nome === ''){
        $error[] = "<p style=\"color:red;\">Riempire almeno il nome per un nuovo inserimento.</p>";
    }

    // verifico in caso di modifica che ci sia qualcosa da modificare
    if(!($id === '') && $nome === '' && $cognome === '' && $nascita === '' && $morte === '' && $biografia === ''){
        $error[] = "<p style=\"color:red;\">Riempire almeno un valore per una modifica.</p>";
    }

    // Se ci sono errori termino la funzione e li comunico
    if (!empty($error)) return $error;

    // Tentativo di query
    $db = connectDB();

    $sql = "SELECT gestione_autori($1, $2, $3, $4, $5, $6);";

    $resource = pg_prepare($db, "autore", $sql);
    $resource = pg_execute($db, "autore", array($id, $nome, $cognome, $nascita, $morte, $biografia));

    disconnectDB($db);

    // esito
    $res = pg_fetch_assoc($resource);

    if ($res['gestione_autori'] === 't'){
        return array("<p style=\"color:green;\">Operazione eseguita con successo.</p>");
    }

    return array("<p style=\"color:red;\">" . $res['gestione_autori'] . "</p>");
}

function books_mngr($isbn, $new, $titolo, $casa_editrice, $autori, $trama, $del){
    $error = [];

    // controllo che l'utente non voglia rimuovere autori durante l'inserimento
    if($new && $del){
        $error[] = "<p style=\"color:red;\">Non è possibile rimuovere autori all'inserimento del libro.</p>";
    }

    // controllo che vengano aggiunti autori durante l'inserimento
    if ($new && $autori === ''){
        $error[] = "<p style=\"color:red;\">È necessario almeno un autore per l'inserimento del libro.</p>";
    }

    // controllo che il titolo sia compilato durante l'inserimento
    if ($new && $titolo === ''){
        $error[] = "<p style=\"color:red;\">Riempire il titolo per l'inserimento del libro.</p>";
    }

    // controllo che la casa editrice sia compilata durante l'inserimento
    if ($new && $casa_editrice === ''){
        $error[] = "<p style=\"color:red;\">Riempire la casa editrice per l'inserimento del libro.</p>";
    }

    // Verifico che l'ISBN rispetti il pattern (spiegato meglio nella documentazione della tabella libro)
    if(!((strlen($isbn) == 10 && preg_match('/^[0-9]{9}[0-9X]$/', $isbn)) || (strlen($isbn) == 13 && preg_match('/^97[89][0-9]{10}$/', $isbn)))){
        $error[] = "<p style=\"color:red;\">ISBN non valido.</p>";
    }

    // controllo la lunghezza del titolo
    if ($titolo !== ''){
        if (strlen($titolo) < 3){
            $error[] = "<p style=\"color:red;\">Titolo troppo corto.</p>";
        }
        if (strlen($titolo) > 100){
            $error[] = "<p style=\"color:red;\">Titolo troppo lungo.</p>";
        }
    }

    // controllo la lunghezza della casa editrice
    if ($casa_editrice !== ''){
        if (strlen($casa_editrice) < 3){
            $error[] = "<p style=\"color:red;\">Nome casa editrice troppo corto.</p>";
        }
        if (strlen($casa_editrice) > 50){
            $error[] = "<p style=\"color:red;\">Nome casa editrice troppo lungo.</p>";
        }
    }

    // controllo che gli id degli autori rispettino il pattern e se corretti li preparo per l'inserimento
    if ($autori !== ''){
        $autori = explode(" ", $autori);
        foreach($autori as $val){
            if (strlen($val) > 8 || !preg_match('/^[0-9]+$/', $val)){
                if (!isset($error['id'])){
                    $error['id'] = "<p style=\"color:red;\">Inseriti ID autori non validi:";
                }
                $error['id'] = $error['id'] . "<br>" . $val;
            }
        }
        if (isset($error['id'])){
            $error['id'] = $error['id'] . "</p>";
        } else{
            $autori = '{' . implode(',', $autori) . '}';
        }
    } else {
        $autori = '{}';
    }

    // controllo la lunghezza della trama
    if ($trama !== '' && strlen($trama) > 2000){
        $error[] = "<p style=\"color:red;\">Trama troppo lunga.</p>";
    }

    // se ci sono errori termino la funzione e li comunico
    if (!empty($error)) return $error;

    // Tentativo query
    $db = connectDB();

    $sql = "SELECT gestione_libri($1, $2, $3, $4, $5, $6, $7);";

    $resource = pg_prepare($db, "libro", $sql);
    $resource = pg_execute($db, "libro", array($isbn, $titolo, $casa_editrice, $trama, $autori, $new ? 't' : 'f', $del ? 't' : 'f'));

    disconnectDB($db);

    // esito
    $res = pg_fetch_assoc($resource);
    $res = $res['gestione_libri'];

    if ($res !== 't'){
        return array("<p style=\"color:red;\">" . $res . "</p>");
    }

    return array("<p style=\"color:green;\">Operazione effettuata con successo.</p>");
}

function copies_mngr($id, $isbn, $sede){
    $error = [];

    // validità id
    if ($id !== '' && (strlen($id) > 8 || !preg_match('/^[0-9]+$/', $id))){
        $error[] = "<p style=\"color:red;\">ID copia non valido.</p>";
    }

    // validità ISBN
    if($isbn !== '' && !((strlen($isbn) == 10 && preg_match('/^[0-9]{9}[0-9X]$/', $isbn)) || (strlen($isbn) == 13 && preg_match('/^97[89][0-9]{10}$/', $isbn)))){
        $error[] = "<p style=\"color:red;\">ISBN non valido.</p>";
    }

    // validità id sede
    if ($sede !== '' && (strlen($sede) > 8 || !preg_match('/^[0-9]+$/', $sede))){
        $error[] = "<p style=\"color:red;\">ID sede non valido.</p>";
    }

    // controllo che i campi isbn e sede siano stati compilati per l'inserimento
    if ($id === '' && ($isbn === '' || $sede === '')){
        $error[] = "<p style=\"color:red;\">Riempire sia ISBN che sede per inserire una copia.</p>";
    }

    // se ci sono errori termino la funzione e li comunico
    if (!empty($error)) return $error;

    // Tentativo query
    $db = connectDB();

    $sql = "SELECT gestione_copie($1, $2, $3);";

    $resource = pg_prepare($db, "copie", $sql);
    $resource = pg_execute($db, "copie", array($id, $isbn, $sede));

    disconnectDB($db);

    // esito
    $res = pg_fetch_assoc($resource);
    $res = $res['gestione_copie'];

    if ($res !== 't'){
        return array("<p style=\"color:red;\">" . $res . "</p>");
    }

    return array("<p style=\"color:green;\">Operazione effettuata con successo.</p>");
}