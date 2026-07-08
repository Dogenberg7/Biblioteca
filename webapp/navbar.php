<div class="container-fluid mt-2 text-center">
    <h2> Laboratorio BD - Biblioteca Web App</h2>
    <nav class="navbar navbar-expand bg-dark-subtle rounded-4">
        <div class="container-fluid">
            <ul class="navbar-nav mb-lg-0">
                <li class="nav-item border-start border-end border-2">
                  <a class="nav-link" href="home.php">Home</a>
                </li>
                <li class="nav-item border-end border-2">
                  <a class="nav-link" href="bookcatalog.php">Ricerca libro</a>
                </li>
                <li class="nav-item  border-end border-2">
                  <a class="nav-link" href="ricercaautori.php">Ricerca autori</a>
                </li>
                <?php
                // Parti della navbar solo per bibliotecari
                if($_SESSION['ruolo'] == 'bibliotecario'){
                  print('
                    <li class="nav-item  border-end border-2">
                      <a class="nav-link" href="ricercasedi.php">Ricerca sedi</a>
                    </li>
                    <li class="nav-item  border-end border-2">
                      <a class="nav-link" href="gestione.php">Gestione biblioteca</a>
                    </li>'
                  );
                }
                ?>
                <li class="nav-item  border-end border-2">
                  <a class="nav-link" href="profile.php">Profilo</a>
                </li>
            </ul>
            <span>
              <ul class="navbar-nav mb-lg-0">
                <li class="navbar-text border-start border-2 ps-2">
                  Benvenut* <?php print($_SESSION['username']); ?>
                </li>
                <li class="nav-item border-end border-2">
                  <a class="nav-link" href="logout.php">Logout</a>
                </li>
              </ul>
            </span>
        </div>
    </nav>
</div> 