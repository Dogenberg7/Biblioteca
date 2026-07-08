# Biblioteca
Progetto per l'appello di gennaio 2025 dell'esame di basi di dati.
Simula un'applicazione web per la gestione di una biblioteca, permette a utenti di tipo "lettore" di prenotare libri per il ritiro nelle varie sedi della biblioteca e visualizzare le informazioni sui libri e sugli autori, gli utenti "bibliotecario" possono anche confermare la restituzione dei libri, inserire nuovi utenti, autori e libri e modificarne le informazioni.
# Requisiti
- Docker
- Docker compose
- (facoltativo) interfaccia per DB (es. DBeaver)
# Installazione
1. Clonare la repository.
2. Eseguire nella root della repository ```docker-compose up -d --build```.
3. Eseguire il comando ```docker exec -i postgres_db psql -U camilla_pascucci -d postgres < dump.sql``` per importare il DB di esempio.

L'applicazione dovrebbe essere ora in esecuzione e accessibile a http://localhost:8080
# Connessione al DB
È possibile connettersi al DB con le seguenti credenziali:
```
DB: BD-LAB_20632A_PascucciCamilla
Utente: pascucci_camilla
Password: 20632A
Porta: 5432
```
# Utenti test
Sono già presenti alcuni utenti per testare l'applicazione:
```
Username: Sol_Badguy
Password: User_123
Ruolo: lettore

Username: SuperMario
Password: Admin_123
Ruolo: bibliotecario

Username: CiccioGamer89
Password: Hakuna_Matata89
Ruolo: lettore
```