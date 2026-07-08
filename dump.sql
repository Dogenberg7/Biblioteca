--
-- PostgreSQL database cluster dump
--

SET default_transaction_read_only = off;

SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;

--
-- Roles
--

CREATE ROLE camilla_pascucci;
ALTER ROLE camilla_pascucci WITH SUPERUSER INHERIT CREATEROLE CREATEDB LOGIN REPLICATION BYPASSRLS PASSWORD 'SCRAM-SHA-256$4096:ynj6+hpMGs0AxFNK5szRkA==$V28C+6JNYPB2f1FNjEU4ukOIDu3pRiiDGYH9ZtqT2T0=:5VK3Q4kzLra3Wos+B5KfkC+P1fi0t/VOtaFCvK+7lRU=';
CREATE ROLE webapp;
ALTER ROLE webapp WITH NOSUPERUSER INHERIT NOCREATEROLE NOCREATEDB LOGIN NOREPLICATION NOBYPASSRLS PASSWORD 'SCRAM-SHA-256$4096:TgYcq8tWbyB6Ii+mPOrJZw==$khZKAM5/M0kDl5ZLMfZCPpxvZKoqBX6Exreoqb9RqyA=:LRryOcJ6KRtb42FeduFGIWcUxUykgiPxZIzg1JIA4uQ=';

--
-- User Configurations
--








--
-- Databases
--

--
-- Database "template1" dump
--

\connect template1

--
-- PostgreSQL database dump
--

-- Dumped from database version 15.10 (Debian 15.10-1.pgdg120+1)
-- Dumped by pg_dump version 15.10 (Debian 15.10-1.pgdg120+1)

SET statement_timeout = 0;
SET lock_timeout = 0;
SET idle_in_transaction_session_timeout = 0;
SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
SELECT pg_catalog.set_config('search_path', '', false);
SET check_function_bodies = false;
SET xmloption = content;
SET client_min_messages = warning;
SET row_security = off;

--
-- PostgreSQL database dump complete
--

--
-- Database "BD-LAB_20632A_PascucciCamilla" dump
--

--
-- PostgreSQL database dump
--

-- Dumped from database version 15.10 (Debian 15.10-1.pgdg120+1)
-- Dumped by pg_dump version 15.10 (Debian 15.10-1.pgdg120+1)

SET statement_timeout = 0;
SET lock_timeout = 0;
SET idle_in_transaction_session_timeout = 0;
SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
SELECT pg_catalog.set_config('search_path', '', false);
SET check_function_bodies = false;
SET xmloption = content;
SET client_min_messages = warning;
SET row_security = off;

--
-- Name: BD-LAB_20632A_PascucciCamilla; Type: DATABASE; Schema: -; Owner: camilla_pascucci
--

CREATE DATABASE "BD-LAB_20632A_PascucciCamilla" WITH TEMPLATE = template0 ENCODING = 'UTF8' LOCALE_PROVIDER = libc LOCALE = 'en_US.utf8';


ALTER DATABASE "BD-LAB_20632A_PascucciCamilla" OWNER TO camilla_pascucci;

\connect -reuse-previous=on "dbname='BD-LAB_20632A_PascucciCamilla'"

SET statement_timeout = 0;
SET lock_timeout = 0;
SET idle_in_transaction_session_timeout = 0;
SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
SELECT pg_catalog.set_config('search_path', '', false);
SET check_function_bodies = false;
SET xmloption = content;
SET client_min_messages = warning;
SET row_security = off;

--
-- Name: can_prestito(character varying); Type: FUNCTION; Schema: public; Owner: camilla_pascucci
--

CREATE FUNCTION public.can_prestito(in_username character varying) RETURNS character varying
    LANGUAGE plpgsql
    AS $$
DECLARE
	curr_prestiti INT;
	usr_categoria BOOLEAN;
	usr_ritardi INT;
BEGIN
	SELECT COUNT(*)
	INTO curr_prestiti
	FROM utente u
	JOIN prestito p ON u.codice_fiscale = p.lettore
	WHERE u.username = in_username AND p.data_restituzione IS NULL;

	SELECT ritardi, categoria
	INTO usr_ritardi, usr_categoria
	FROM utente
	WHERE username = in_username;
	
	IF usr_ritardi >= 5 THEN
		RETURN 'Numero di ritardi eccessivo';
	ELSIF (usr_categoria::INT * 2 + 3) <= curr_prestiti THEN
		RETURN 'Numero di prestiti in corso eccessivo';
	ELSE
		RETURN 't';
	END IF;
END;
$$;


ALTER FUNCTION public.can_prestito(in_username character varying) OWNER TO camilla_pascucci;

--
-- Name: gestione_autori(character varying, character varying, character varying, character varying, character varying, character varying); Type: FUNCTION; Schema: public; Owner: camilla_pascucci
--

CREATE FUNCTION public.gestione_autori(in_id character varying, in_nome character varying, in_cognome character varying, in_nascita character varying, in_morte character varying, in_bio character varying) RETURNS character varying
    LANGUAGE plpgsql
    AS $$
DECLARE
	nascita DATE;
	morte DATE;
BEGIN
	IF in_id = '' THEN
		IF (in_nascita != '' AND in_morte != '') AND in_nascita::DATE > in_morte::DATE THEN
			RETURN 'La data di morte precede quella di nascita.';
		END IF;
		
		INSERT INTO autore(nome, cognome, data_nascita, data_morte, biografia)
		VALUES (
			in_nome,
			NULLIF(in_cognome,''),
			NULLIF(in_nascita,'')::DATE,
			NULLIF(in_morte,'')::DATE,
			NULLIF(in_bio,'')
		);
	ELSE
		PERFORM id
		FROM autore
		WHERE id = in_id::INT;
		IF NOT FOUND THEN
			RETURN 'Autore inesistente.';
		END IF;
		
		SELECT COALESCE(NULLIF(in_nascita,'')::DATE, data_nascita), COALESCE(NULLIF(in_morte,'')::DATE, data_morte)
		INTO nascita, morte
		FROM autore
		WHERE id = in_id::INT;
		IF (nascita IS NOT NULL AND morte IS NOT NULL) AND nascita > morte THEN
			RETURN 'La data di morte precede quella di nascita.';
		END IF;
		
		UPDATE autore
		SET nome = COALESCE(NULLIF(in_nome,''), nome),
			cognome = COALESCE(NULLIF(in_cognome,''), cognome),
			data_nascita = COALESCE(NULLIF(in_nascita,'')::DATE, data_nascita),
			data_morte = COALESCE(NULLIF(in_morte,'')::DATE, data_morte),
			biografia = COALESCE(NULLIF(in_bio,''), biografia)
		WHERE id = in_id::INT;
	END IF;
	RETURN 't';
END;
$$;


ALTER FUNCTION public.gestione_autori(in_id character varying, in_nome character varying, in_cognome character varying, in_nascita character varying, in_morte character varying, in_bio character varying) OWNER TO camilla_pascucci;

--
-- Name: gestione_copie(character varying, character varying, character varying); Type: FUNCTION; Schema: public; Owner: camilla_pascucci
--

CREATE FUNCTION public.gestione_copie(in_id character varying, in_isbn character varying, in_sede character varying) RETURNS character varying
    LANGUAGE plpgsql
    AS $$
DECLARE
	updated INT;
BEGIN
	IF in_isbn != '' THEN
		PERFORM isbn
		FROM libro
		WHERE isbn = in_isbn;
		IF NOT FOUND THEN
			RETURN 'Libro inesistente.';
		END IF;
	END IF;
	
	IF in_sede != '' THEN
		PERFORM id
		FROM sede
		WHERE id = in_sede::INT;
		IF NOT FOUND THEN
			RETURN 'Sede inesistente.';
		END IF;
	END IF;
	
	IF in_id = '' THEN
		INSERT INTO copia(libro, sede)
		VALUES(
			in_isbn,
			in_sede::INT
		);
	ELSE
		IF (SELECT disponibilità FROM copia c WHERE c.id = in_id::INT) = 'rimosso' THEN
			RETURN 'Copia rimossa definitivamente';
		END IF;

		UPDATE copia
		SET libro = COALESCE(NULLIF(in_isbn,''), libro),
			sede = COALESCE(NULLIF(in_sede,'')::INT, sede)
		WHERE id = in_id::INT;
		
		GET DIAGNOSTICS updated = ROW_COUNT;
		IF updated = 0 THEN
			RETURN 'ID copia inesistente.';
		END IF;
	END IF;
	RETURN 't';
END;
$$;


ALTER FUNCTION public.gestione_copie(in_id character varying, in_isbn character varying, in_sede character varying) OWNER TO camilla_pascucci;

--
-- Name: gestione_libri(character varying, character varying, character varying, character varying, character varying[], boolean, boolean); Type: FUNCTION; Schema: public; Owner: camilla_pascucci
--

CREATE FUNCTION public.gestione_libri(in_isbn character varying, in_titolo character varying, in_casa_editrice character varying, in_trama character varying, in_autori character varying[], new boolean, del boolean) RETURNS character varying
    LANGUAGE plpgsql
    AS $$
DECLARE
	in_autore VARCHAR;
	no_autore VARCHAR := 'Autori non trovati:';
	dup_autore VARCHAR := 'Autori già presenti:';
BEGIN
	PERFORM isbn
	FROM libro
	WHERE isbn = in_isbn;
	IF FOUND AND new THEN
		RETURN 'ISBN già utilizzato';
	ELSIF NOT FOUND AND NOT new THEN
		RETURN 'Libro inesistente';
	END IF;
	FOREACH in_autore IN ARRAY in_autori LOOP
		PERFORM id
		FROM autore
		WHERE id = in_autore::INT;
		IF NOT FOUND THEN
			no_autore := no_autore || '<br>' || LPAD(in_autore,8,'0');
		END IF;
		PERFORM libro
		FROM scritto_da
		WHERE libro = in_isbn AND autore = in_autore::INT;
		IF FOUND AND NOT del THEN
			dup_autore := dup_autore || '<br>' || LPAD(in_autore,8,'0');
		END IF;
	END LOOP;
	IF LENGTH(no_autore) > 20 AND LENGTH(dup_autore) > 20 THEN
		RETURN no_autore || '<br>' || dup_autore;
	ELSIF LENGTH(no_autore) > 20 THEN
		RETURN no_autore;
	ELSIF LENGTH(dup_autore) > 20 THEN
		RETURN dup_autore;
	END IF;
	IF del AND (SELECT COUNT(*) FROM scritto_da WHERE libro = in_isbn) <= ARRAY_LENGTH(in_autori,1) THEN
		RETURN 'Numero di autori da rimuovere uguale o superiore a quello degli autori del libro.';
	END IF;

	IF new THEN
		INSERT INTO libro(isbn, titolo, casa_editrice, trama)
		VALUES(
			in_isbn,
			in_titolo,
			in_casa_editrice,
			NULLIF(in_trama,'')
		);
	ELSE
		UPDATE libro
		SET titolo = COALESCE(NULLIF(in_titolo,''), titolo),
			casa_editrice = COALESCE(NULLIF(in_casa_editrice,''), casa_editrice),
			trama = COALESCE(NULLIF(in_trama,''), trama)
		WHERE isbn = in_isbn;
	END IF;
	FOREACH in_autore IN ARRAY in_autori LOOP
		IF del THEN
			DELETE FROM scritto_da WHERE libro = in_isbn AND autore = in_autore::INT;
		ELSE
			INSERT INTO scritto_da(libro, autore)
			VALUES (
				in_isbn,
				in_autore::INT
			);
		END IF;
	END LOOP;
	RETURN 't';
END;
$$;


ALTER FUNCTION public.gestione_libri(in_isbn character varying, in_titolo character varying, in_casa_editrice character varying, in_trama character varying, in_autori character varying[], new boolean, del boolean) OWNER TO camilla_pascucci;

--
-- Name: gestione_sedi(character varying, character varying, character varying); Type: FUNCTION; Schema: public; Owner: camilla_pascucci
--

CREATE FUNCTION public.gestione_sedi(in_id character varying, in_indirizzo character varying, "in_città" character varying) RETURNS character varying
    LANGUAGE plpgsql
    AS $$
BEGIN
	PERFORM id
	FROM sede
	WHERE LOWER(indirizzo) = LOWER(in_indirizzo) AND LOWER(città) = LOWER(in_città);
	IF FOUND THEN
		RETURN E'Esiste già una sede all\'indirizzo indicato.';
	END IF;
	
	IF in_id = '' THEN
		INSERT INTO sede(indirizzo, città) VALUES(in_indirizzo, in_città);
		RETURN 'Nuova sede inserita con successo.';
	ELSE
		PERFORM id
		FROM sede
		WHERE LPAD(id::TEXT,8,'0') = LPAD(in_id,8,'0');
		IF FOUND THEN
			IF in_indirizzo != '' THEN
				UPDATE sede SET indirizzo = in_indirizzo WHERE LPAD(id::TEXT,8,'0') = LPAD(in_id,8,'0');
			END IF;
		
			IF in_città != '' THEN
				UPDATE sede SET città = in_città WHERE LPAD(id::TEXT,8,'0') = LPAD(in_id,8,'0');
			END IF;
		
			RETURN 'Sede modificata con successo.';
		ELSE
			RETURN 'Sede inesistente.';
		END IF;
	END IF;
END;
$$;


ALTER FUNCTION public.gestione_sedi(in_id character varying, in_indirizzo character varying, "in_città" character varying) OWNER TO camilla_pascucci;

--
-- Name: get_autore(character); Type: FUNCTION; Schema: public; Owner: camilla_pascucci
--

CREATE FUNCTION public.get_autore(in_id character) RETURNS TABLE(nome character varying, cognome character varying, data_nascita text, data_morte text, biografia character varying, isbn character varying, titolo character varying)
    LANGUAGE plpgsql
    AS $$
BEGIN
	RETURN QUERY
	SELECT a.nome, a.cognome, TO_CHAR(a.data_nascita,'DD/MM/YYYY'), TO_CHAR(a.data_morte,'DD/MM/YYYY'), a.biografia, l.isbn, l.titolo 
	FROM libro l
	JOIN scritto_da sd ON l.isbn = sd.libro
	JOIN autore a ON a.id = sd.autore
	WHERE LPAD(a.id::TEXT,8,'0')::CHAR(8) = in_id;
END;
$$;


ALTER FUNCTION public.get_autore(in_id character) OWNER TO camilla_pascucci;

--
-- Name: get_copie(character varying, character varying, character varying); Type: FUNCTION; Schema: public; Owner: camilla_pascucci
--

CREATE FUNCTION public.get_copie(in_isbn character varying, in_indirizzo character varying, "in_città" character varying) RETURNS TABLE(id integer, libro character varying, titolo character varying, "disponibilità" character varying, sede text, indirizzo character varying, "città" character varying, sede_specificata boolean)
    LANGUAGE plpgsql
    AS $$
BEGIN
	RETURN QUERY
	SELECT c.id, l.isbn, l.titolo, c.disponibilità, LPAD(s.id::TEXT,8,'0'), s.indirizzo, s.città, (((LOWER(s.indirizzo) = LOWER(in_indirizzo) AND LOWER(s.città) = LOWER(in_città)) OR (in_indirizzo = '' AND in_città = '')) AND s.id IS NOT NULL) AS sede_specificata
	FROM libro l
	JOIN copia c ON l.isbn = c.libro
	LEFT JOIN sede s ON c.sede = s.id
	WHERE l.isbn = in_isbn
	ORDER BY sede_specificata DESC;
END;
$$;


ALTER FUNCTION public.get_copie(in_isbn character varying, in_indirizzo character varying, "in_città" character varying) OWNER TO camilla_pascucci;

--
-- Name: new_prestito(character varying, integer); Type: FUNCTION; Schema: public; Owner: camilla_pascucci
--

CREATE FUNCTION public.new_prestito(in_username character varying, in_copia integer) RETURNS boolean
    LANGUAGE plpgsql
    AS $$
DECLARE
	cf CHAR(16);
BEGIN
	IF (SELECT disponibilità = 'disponibile' FROM copia WHERE id = in_copia) THEN
		SELECT codice_fiscale INTO cf
		FROM utente u
		WHERE u.username = in_username;
	
		INSERT INTO prestito(lettore, copia)
		VALUES(cf, in_copia);

		UPDATE copia
		SET disponibilità = 'prestato'
		WHERE id = in_copia;

		RETURN TRUE;
	ELSE
		RETURN FALSE;
	END IF;
END;
$$;


ALTER FUNCTION public.new_prestito(in_username character varying, in_copia integer) OWNER TO camilla_pascucci;

--
-- Name: proroga_prestito(character, interval); Type: FUNCTION; Schema: public; Owner: camilla_pascucci
--

CREATE FUNCTION public.proroga_prestito(in_prestito character, proroga interval) RETURNS character varying
    LANGUAGE plpgsql
    AS $$
BEGIN
	PERFORM id
	FROM prestito
	WHERE LPAD(id::TEXT,8,'0') = in_prestito
		AND data_inizio + limite_restituzione >= CURRENT_DATE;
	IF FOUND THEN
		UPDATE prestito
		SET limite_restituzione = limite_restituzione + proroga
		WHERE LPAD(id::TEXT,8,'0') = in_prestito;
		
		RETURN 'Prestito prorogato con successo.';
	ELSE
		PERFORM id
		FROM prestito
		WHERE LPAD(id::TEXT,8,'0') = in_prestito;
		IF FOUND THEN
			RETURN 'Prestito già in ritardo.';
		ELSE
			RETURN 'Prestito non trovato.';
		END IF;
	END IF;
END;
$$;


ALTER FUNCTION public.proroga_prestito(in_prestito character, proroga interval) OWNER TO camilla_pascucci;

--
-- Name: trigger_restituzione(); Type: FUNCTION; Schema: public; Owner: camilla_pascucci
--

CREATE FUNCTION public.trigger_restituzione() RETURNS trigger
    LANGUAGE plpgsql
    AS $$
BEGIN
	IF OLD.disponibilità = 'prestato' AND (NEW.disponibilità = 'disponibile' OR NEW.disponibilità = 'in restauro') THEN		
		UPDATE utente
		SET ritardi = ritardi + 1
		WHERE codice_fiscale = (
			SELECT lettore
			FROM prestito
			WHERE copia = NEW.id
				AND data_restituzione IS NULL
				AND CURRENT_DATE > (data_inizio + limite_restituzione)
		);
		UPDATE prestito
		SET data_restituzione = CURRENT_DATE
		WHERE copia = NEW.id AND data_restituzione IS NULL;
	ELSIF NEW.disponibilità = 'rimosso' THEN
		UPDATE copia
		SET sede = NULL
		WHERE NEW.id = copia.id;
		
		IF OLD.disponibilità = 'prestato' THEN
			UPDATE utente
			SET ritardi = ritardi + 1
			WHERE codice_fiscale = (
				SELECT lettore
				FROM prestito
				WHERE copia = NEW.id
					AND data_restituzione IS NULL
			);
			
			UPDATE prestito
			SET data_restituzione = '9999-12-31'
			WHERE copia = NEW.id AND data_restituzione IS NULL;
		END IF;
	END IF;
	
	RETURN NEW;
END;
$$;


ALTER FUNCTION public.trigger_restituzione() OWNER TO camilla_pascucci;

SET default_tablespace = '';

SET default_table_access_method = heap;

--
-- Name: autore; Type: TABLE; Schema: public; Owner: camilla_pascucci
--

CREATE TABLE public.autore (
    id integer NOT NULL,
    nome character varying(20) NOT NULL,
    cognome character varying(20),
    data_nascita date,
    data_morte date,
    biografia character varying(2000),
    CONSTRAINT morte_dopo_nascita CHECK (((data_nascita IS NULL) OR (data_morte IS NULL) OR (data_morte > data_nascita))),
    CONSTRAINT nome_len CHECK ((length((nome)::text) >= 3))
);


ALTER TABLE public.autore OWNER TO camilla_pascucci;

--
-- Name: autore_id_seq; Type: SEQUENCE; Schema: public; Owner: camilla_pascucci
--

CREATE SEQUENCE public.autore_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER TABLE public.autore_id_seq OWNER TO camilla_pascucci;

--
-- Name: autore_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: camilla_pascucci
--

ALTER SEQUENCE public.autore_id_seq OWNED BY public.autore.id;


--
-- Name: copia; Type: TABLE; Schema: public; Owner: camilla_pascucci
--

CREATE TABLE public.copia (
    id integer NOT NULL,
    libro character varying(13) NOT NULL,
    sede integer,
    "disponibilità" character varying(15) DEFAULT 'disponibile'::character varying NOT NULL,
    CONSTRAINT "valid_disponibilità" CHECK ((("disponibilità")::text = ANY ((ARRAY['disponibile'::character varying, 'prestato'::character varying, 'in restauro'::character varying, 'rimosso'::character varying])::text[])))
);


ALTER TABLE public.copia OWNER TO camilla_pascucci;

--
-- Name: copia_id_seq; Type: SEQUENCE; Schema: public; Owner: camilla_pascucci
--

CREATE SEQUENCE public.copia_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER TABLE public.copia_id_seq OWNER TO camilla_pascucci;

--
-- Name: copia_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: camilla_pascucci
--

ALTER SEQUENCE public.copia_id_seq OWNED BY public.copia.id;


--
-- Name: libro; Type: TABLE; Schema: public; Owner: camilla_pascucci
--

CREATE TABLE public.libro (
    isbn character varying(13) NOT NULL,
    titolo character varying(100) NOT NULL,
    casa_editrice character varying(50) NOT NULL,
    trama character varying(2000),
    CONSTRAINT casa_editrice_len CHECK ((length((casa_editrice)::text) >= 3)),
    CONSTRAINT formato_isbn CHECK ((((length((isbn)::text) = 10) AND ((isbn)::text ~ '^[0-9]{9}[0-9X]$'::text)) OR ((length((isbn)::text) = 13) AND ((isbn)::text ~ '^97[89][0-9]{10}$'::text)))),
    CONSTRAINT titolo_len CHECK ((length((titolo)::text) >= 3))
);


ALTER TABLE public.libro OWNER TO camilla_pascucci;

--
-- Name: prestito; Type: TABLE; Schema: public; Owner: camilla_pascucci
--

CREATE TABLE public.prestito (
    id integer NOT NULL,
    lettore character varying(16) NOT NULL,
    copia integer NOT NULL,
    data_inizio date DEFAULT CURRENT_DATE NOT NULL,
    limite_restituzione interval DEFAULT '1 mon'::interval NOT NULL,
    data_restituzione date,
    CONSTRAINT data_minima CHECK ((data_inizio >= '2020-01-01'::date)),
    CONSTRAINT restituzione_dopo_inizio CHECK (((data_restituzione IS NULL) OR (data_restituzione >= data_inizio)))
);


ALTER TABLE public.prestito OWNER TO camilla_pascucci;

--
-- Name: prestito_id_seq; Type: SEQUENCE; Schema: public; Owner: camilla_pascucci
--

CREATE SEQUENCE public.prestito_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER TABLE public.prestito_id_seq OWNER TO camilla_pascucci;

--
-- Name: prestito_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: camilla_pascucci
--

ALTER SEQUENCE public.prestito_id_seq OWNED BY public.prestito.id;


--
-- Name: scritto_da; Type: TABLE; Schema: public; Owner: camilla_pascucci
--

CREATE TABLE public.scritto_da (
    libro character varying(13) NOT NULL,
    autore integer NOT NULL
);


ALTER TABLE public.scritto_da OWNER TO camilla_pascucci;

--
-- Name: sede; Type: TABLE; Schema: public; Owner: camilla_pascucci
--

CREATE TABLE public.sede (
    id integer NOT NULL,
    indirizzo character varying(100) NOT NULL,
    "città" character varying(30) NOT NULL
);


ALTER TABLE public.sede OWNER TO camilla_pascucci;

--
-- Name: sede_id_seq; Type: SEQUENCE; Schema: public; Owner: camilla_pascucci
--

CREATE SEQUENCE public.sede_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER TABLE public.sede_id_seq OWNER TO camilla_pascucci;

--
-- Name: sede_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: camilla_pascucci
--

ALTER SEQUENCE public.sede_id_seq OWNED BY public.sede.id;


--
-- Name: utente; Type: TABLE; Schema: public; Owner: camilla_pascucci
--

CREATE TABLE public.utente (
    codice_fiscale character(16) NOT NULL,
    nome character varying(20),
    cognome character varying(20),
    username character varying(20) NOT NULL,
    password text NOT NULL,
    ruolo character varying(13) DEFAULT 'lettore'::character varying NOT NULL,
    categoria boolean DEFAULT false NOT NULL,
    ritardi smallint DEFAULT 0 NOT NULL,
    CONSTRAINT cf_chars CHECK ((codice_fiscale ~ '^[a-z0-9]+$'::text)),
    CONSTRAINT cognome_chars CHECK (((cognome)::text ~ '^[a-zA-Z]+$'::text)),
    CONSTRAINT nome_chars CHECK (((nome)::text ~ '^[a-zA-Z]+$'::text)),
    CONSTRAINT ritardi_pos CHECK ((ritardi >= 0)),
    CONSTRAINT user_chars CHECK (((username)::text ~ '^[a-zA-Z0-9_-]+$'::text)),
    CONSTRAINT user_len CHECK ((length((username)::text) >= 3)),
    CONSTRAINT valid_role CHECK (((ruolo)::text = ANY ((ARRAY['bibliotecario'::character varying, 'lettore'::character varying])::text[])))
);


ALTER TABLE public.utente OWNER TO camilla_pascucci;

--
-- Name: autore id; Type: DEFAULT; Schema: public; Owner: camilla_pascucci
--

ALTER TABLE ONLY public.autore ALTER COLUMN id SET DEFAULT nextval('public.autore_id_seq'::regclass);


--
-- Name: copia id; Type: DEFAULT; Schema: public; Owner: camilla_pascucci
--

ALTER TABLE ONLY public.copia ALTER COLUMN id SET DEFAULT nextval('public.copia_id_seq'::regclass);


--
-- Name: prestito id; Type: DEFAULT; Schema: public; Owner: camilla_pascucci
--

ALTER TABLE ONLY public.prestito ALTER COLUMN id SET DEFAULT nextval('public.prestito_id_seq'::regclass);


--
-- Name: sede id; Type: DEFAULT; Schema: public; Owner: camilla_pascucci
--

ALTER TABLE ONLY public.sede ALTER COLUMN id SET DEFAULT nextval('public.sede_id_seq'::regclass);


--
-- Data for Name: autore; Type: TABLE DATA; Schema: public; Owner: camilla_pascucci
--

COPY public.autore (id, nome, cognome, data_nascita, data_morte, biografia) FROM stdin;
2	Franco	Ferrari	1946-11-22	2023-08-05	Fu professore di letteratura greca alla Scuola Normale di Pisa per vent'anni, dal 1981 al 2000, e all'Università dell'Aquila nel Dipartimento di culture comparate, dal 2001 al 2012. Traduttore di testi greci sia di poesia (Omero, Saffo, Teognide, Pindaro, Eschilo, Sofocle, Euripide, Menandro) sia di prosa (Platone, Senofonte), curò anche il Romanzo di Esopo.
3	CiccioGamer89	\N	1989-01-27	\N	CiccioGamer, nome d'arte di Mirko Alessandrini (Roma, 27 gennaio 1989), e noto anche come CiccioGamer89 o semplicemente Ciccio, è uno youtuber italiano e fratello dello youtuber J0k3R. È il sedicesimo youtuber italiano per numero di iscritti.
1	Omero	\N	\N	\N	Omero (in greco antico: Ὅμηρος?, Hómēros, pronuncia: ['home:ros]; fl. VIII secolo a.C.) è stato un poeta greco antico storicamente identificato come l'autore dell'Iliade e dell'Odissea, i due massimi poemi epici della letteratura greca. Nell'antichità gli furono attribuite anche altre opere, tra cui i cosiddetti Inni omerici, i poemetti giocosi Batracomiomachia e Margite e diversi poemi del ciclo epico. L'effettiva paternità della sua opera fu già posta in dubbio nei tempi antichi (dal III sec. a.C., presso la scuola filologica di Alessandria d'Egitto). In epoca moderna, a partire dalla seconda metà del Seicento, si iniziò a mettere in discussione l'esistenza stessa del poeta, inaugurando la cosiddetta questione omerica.
4	Douglas	Adams	1952-03-11	2001-05-11	Douglas Noël Adams (Cambridge, 11 marzo 1952 – Santa Barbara, 11 maggio 2001) è stato uno scrittore, sceneggiatore e umorista britannico. È ricordato in particolare per la serie di romanzi Guida galattica per gli autostoppisti, nata nel 1978 come radio commedia della BBC, prima di diventare una trilogia di cinque romanzi, che ha venduto più di 15 milioni di copie, oltre ad essere anche una serie televisiva, fumetto, gioco per computer e fino a diventare nel 2005 un film.
5	Eoin	Colfer	1965-05-14	\N	È stato insegnante per quindici anni e ha vissuto in vari paesi (Tunisia, Italia e Arabia Saudita). Dopo anni passati all'estero è tornato a stabilirsi nella sua città natale. Ha iniziato a scrivere fin da ragazzo, preparando la trama di alcune commedie (costringendo i compagni a recitarle); il primo successo è arrivato con Benny e Omar, ma ha acquisito una certa notorietà solo dopo la pubblicazione della serie di libri Artemis Fowl. La casa di produzione Walt Disney Pictures ha realizzato un film tratto dalla serie, con il titolo Artemis Fowl e che racconta la storia di Artemis Fowl e Artemis Fowl: L'incidente artico,\r\n\r\nNel 2004 vince il Premio Cento con La lista dei desideri.\r\n\r\nNel settembre del 2008 gli è stato dato l'incarico di scrivere il sesto volume della serie della Guida galattica per gli autostoppisti, ideata dallo scomparso Douglas Adams. E un'altra cosa... è stato dato alle stampe nell'ottobre del 2009 in coincidenza con il trentesimo anniversario dalla prima edizione della Guida. 
\.


--
-- Data for Name: copia; Type: TABLE DATA; Schema: public; Owner: camilla_pascucci
--

COPY public.copia (id, libro, sede, "disponibilità") FROM stdin;
4	9788891808561	1	disponibile
7	9788891808561	1	disponibile
8	9788891808561	1	disponibile
10	9788804671138	2	disponibile
11	9788804671138	2	disponibile
12	9788804671138	2	disponibile
13	9788804680598	1	disponibile
14	9788804680598	1	disponibile
15	9788804680598	2	disponibile
16	9788804680598	2	disponibile
17	9788804680598	2	disponibile
18	9788804680598	3	disponibile
19	9788804680598	3	disponibile
59	9788804730590	2	disponibile
60	9788804730590	1	disponibile
2	9788891808561	1	disponibile
61	9788804730590	4	disponibile
62	9788804730590	3	disponibile
23	9788804734369	2	disponibile
29	9788804734369	2	disponibile
30	9788804734369	3	disponibile
32	9788804734369	1	disponibile
22	9788804734369	3	prestato
58	9788804730590	1	prestato
54	9788804734390	3	prestato
1	9788891808561	\N	rimosso
9	9788891808561	3	in restauro
20	9788804730590	2	disponibile
5	9788891808561	3	disponibile
6	9788891808561	3	disponibile
21	9788804734369	1	disponibile
25	9788804734383	2	disponibile
24	9788804734383	2	disponibile
3	9788891808561	1	disponibile
26	9788804734369	4	disponibile
27	9788804734369	4	disponibile
28	9788804734369	4	disponibile
31	9788804734369	1	disponibile
33	9788804734383	1	disponibile
34	9788804734383	2	disponibile
35	9788804734383	3	disponibile
36	9788804734383	4	disponibile
37	9788804734383	4	disponibile
38	9788804734383	1	disponibile
39	9788804600091	1	disponibile
40	9788804600091	1	disponibile
41	9788804600091	2	disponibile
42	9788804600091	1	disponibile
43	9788804600091	3	disponibile
44	9788804600091	3	disponibile
45	9788804734376	1	disponibile
46	9788804734376	2	disponibile
47	9788804734376	4	disponibile
48	9788804734376	4	disponibile
49	9788804734376	2	disponibile
50	9788804671138	4	disponibile
51	9788804671138	4	disponibile
52	9788804734390	1	disponibile
53	9788804734390	2	disponibile
55	9788804734390	4	disponibile
56	9788804734390	2	disponibile
57	9788804734390	1	disponibile
\.


--
-- Data for Name: libro; Type: TABLE DATA; Schema: public; Owner: camilla_pascucci
--

COPY public.libro (isbn, titolo, casa_editrice, trama) FROM stdin;
9788804671138	Odissea	Mondadori	Questo racconto parla dei viaggi di Ulisse durante il ritorno dalla guerra di Troia.
9788891808561	Io, Me e Me Stesso	Mondadori	Hakuna matata, ragazzi. Siete pronti a esclamare “babbabiaa” leggendo le pagine di questo libro? Qui ho raccolto i miei pensieri, i miei segreti e i consigli da condividere con voi che mi supportate ogni giorno. Buona lettura e un abbraccio dal vostro CiccioGamer89.
9788804734369	Guida galattica per gli autostoppisti	Mondadori	Lontano, nei dimenticati spazi non segnati sulle carte del limite estremo e poco à la page della Spirale Ovest della Galassia, c'è un piccolo e insignificante sole giallo. A orbitargli intorno, alla distanza di centoquarantanove milioni di chilometri, c'è un piccolo, trascurabilissimo pianeta azzurro-verde. Quel pianeta sta per essere distrutto, per lasciare il posto a una gigantesca circonvallazione iperspaziale...
9788804730590	Ristorante al termine dell'Universo	Mondadori	Una gigantesca autostrada cosmica sta per essere costruita nei pressi del sistema solare. Un'uscita secondaria è prevista nei pressi di un piccolo pianeta azzurro-verde, abitato da primitive forme di vita intelligenti, discendenti dalle scimmie. Un pianeta vecchio e inutile, insomma, che va rimosso. Viene a saperlo Ford Prefect, un alieno in incognito sulla Terra. Che fare? Abbandonare al più presto il pianeta in demolizione alla ricerca di lidi più sicuri. E così, in compagnia dell'amico umano Arthur Dent, dell'ex presidente della galassia Zaphod Beeblebrox, del lunatico androide Marvin e della sensuale profuga Trillian, Ford inizia le sue peregrinazioni attraverso l'universo.
9788804680598	Iliade	Mondadori	Uno dei più antichi poemi greci, narra le vicende della guerra di Troia.
9788804734376	La vita, l'Universo e tutto quanto	Mondadori	Gli abitanti meccanici del pianeta Krikkit sono stufi di guardare il cielo stellato sopra le loro teste, con tutto quell'inutile, monotono scintillio. Così decidono, semplicemente, di distruggerlo, facendo scomparire l'intero universo. Solo cinque individui possono opporsi ai loro folli piani: il terrestre Arthur Dent, il suo inseparabile amico alieno Ford Prefect, l'indomabile Slartibartfast, il mostruoso Zaphod Beeblebrox e la sensualissima Trillian.
9788804734383	Addio, e grazie per tutto il pesce	Mondadori	"La vita, l'Universo e tutto quanto", il terzo volume della saga "Guida galattica per gli autostoppisti", si concludeva con il protagonista, Arthur Dent, in possesso del prezioso Messaggio Finale di Dio alle Sue Creature. Ma, avendolo sbadatamente dimenticato, Arthur ricorre a ogni espediente per cercare di ricordarselo. Tutto si rivela inutile: il Messaggio è proprio dimenticato. "Addio, e grazie per tutto il pesce", quarto episodio dell'epopea, ci riserva la sorpresa di un'inaspettata ricomparsa. Infatti, dopo Otto anni di folle girovagare per lo spazio, Arthur e i suoi compagni tornano sulla Terra, decisi a trovare, oltre al messaggio divino, la risposta a due altri quesiti di primaria importanza...
9788804734390	Praticamente innocuo	Mondadori	Ormai la Terra è stata demolita dai Vogons per fare posto a una nuova circonvallazione iperspaziale: era stato scritto nei primi quattro capitoli della saga iniziata con la "Guida galattica per gli autostoppisti", unica "trilogia in cinque parti" della storia della letteratura. Ma le geniali e pazzesche avventure del terrestre Arthur Dent e del suo amico alieno Ford Prefect non sono ancora finite. L'irriverente e demenziale umorismo di Douglas Adams non si ferma, ed ecco allora il quinto capitolo degli esuli delle galassie.
9788804600091	E Un'Altra Cosa	Mondadori	Douglas Adams è morto prima di riuscire a scrivere il sesto episodio della Guida galattica per autostoppisti. Ma ora l'acclamato autore di bestseller Eoin Colfer è stato incaricato di rimettere in moto l'esilarante e scombinata banda di viaggiatori dello spazio. Arthur Dent, il leggendario protagonista della serie, ha ormai viaggiato in lungo e in largo per tutto lo spazio, avanti e indietro nel tempo. È saltato per aria, è stato riassemblato per bene, è entrato e uscito da cupe prigioni, è stato insultato più del necessario e - come c'era da aspettarsi - non è riuscito nemmeno lontanamente ad afferrare il senso della vita, dell'universo e di tutto il resto. Ora Arthur è tornato sulla Terra, lieto di pregustare finalmente una buona tazza di tè. Tuttavia la sua speranza è destinata a evaporare insieme agli oceani terrestri, perché il suo pianeta sta per saltare per aria, un'altra volta... In questo irresistibile romanzo, che è il sesto della trilogia (gasp!!!) della Guida galattica, incontrerete - tra l'altro - un pantheon di divinità disoccupate, un alieno verde in preda alle pene d'amore, un Presidente Galattico rinnegato e almeno un grosso pezzo di formaggio.
9788804530213	Artemis Fowl	Mondadori Ragazzi	Chi è Artemis Fowl? Un genio? Certo, visto che gioca con la tecnologia come altri giocherebbero con i soldatini. Un criminale? Indubbiamente, non a caso discende da un'illustre stirpe di malfattori. Ma Artemis è soprattutto colui che ha ideato il colpo più audace di questo secolo: impadronirsi dell'oro che il Piccolo Popolo custodisce gelosamente da millenni. Questo, dunque, è il racconto della sua guerra privata con fate, folletti, gnomi e troll e, soprattutto, con la superpoliziotta elfica Spinella Tappo.
\.


--
-- Data for Name: prestito; Type: TABLE DATA; Schema: public; Owner: camilla_pascucci
--

COPY public.prestito (id, lettore, copia, data_inizio, limite_restituzione, data_restituzione) FROM stdin;
2	psccll99b48h501m	2	2024-12-24	1 mon	2024-12-25
3	psccll99b48h501m	3	2024-12-24	00:00:00	2024-12-25
1	psccll99b48h501m	1	2024-12-24	1 mon	2024-12-25
4	psccll99b48h501m	1	2024-12-25	1 mon	2024-12-25
5	psccll99b48h501m	1	2024-12-25	1 mon	9999-12-31
6	psccll99b48h501m	9	2024-12-25	1 mon	2025-01-01
9	blsfrc93p05d643d	22	2025-01-07	1 mon	2025-01-07
12	blsfrc93p05d643d	5	2024-12-02	1 mon	2025-01-07
11	blsfrc93p05d643d	6	2024-10-23	1 mon	2025-01-07
10	blsfrc93p05d643d	21	2024-11-07	1 mon	2025-01-07
14	blsfrc93p05d643d	21	2024-06-27	1 mon	2025-01-07
13	blsfrc93p05d643d	22	2024-08-15	1 mon	2025-01-07
15	blsfrc93p05d643d	22	2025-01-09	1 mon	2025-01-09
16	blsfrc93p05d643d	22	2025-01-09	1 mon	2025-01-09
7	psccll99b48h501m	3	2024-10-02	2 mons	2025-01-09
8	psccll99b48h501m	23	2025-01-05	2 mons	2025-01-09
20	psccll99b48h501m	22	2025-01-09	1 mon	2025-01-09
18	psccll99b48h501m	23	2025-01-09	1 mon	2025-01-09
17	psccll99b48h501m	29	2025-01-09	1 mon	2025-01-09
19	psccll99b48h501m	30	2025-01-09	1 mon	2025-01-09
21	psccll99b48h501m	32	2025-01-09	1 mon	2025-01-09
22	lssmrk89a27h501c	22	2024-11-18	1 mon	\N
23	lssmrk89a27h501c	58	2024-12-03	1 mon	\N
24	psccll99b48h501m	54	2024-11-29	1 mon	\N
\.


--
-- Data for Name: scritto_da; Type: TABLE DATA; Schema: public; Owner: camilla_pascucci
--

COPY public.scritto_da (libro, autore) FROM stdin;
9788891808561	3
9788804671138	1
9788804680598	1
9788804680598	2
9788804734369	4
9788804730590	4
9788804734376	4
9788804734383	4
9788804734390	4
9788804600091	5
9788804530213	5
\.


--
-- Data for Name: sede; Type: TABLE DATA; Schema: public; Owner: camilla_pascucci
--

COPY public.sede (id, indirizzo, "città") FROM stdin;
2	via bogliasco 38	roma
3	via celoria 18	milano
1	via osvaldo paniccia 2	milano
4	via roma 32	sanremo
\.


--
-- Data for Name: utente; Type: TABLE DATA; Schema: public; Owner: camilla_pascucci
--

COPY public.utente (codice_fiscale, nome, cognome, username, password, ruolo, categoria, ritardi) FROM stdin;
blsfrc93p05d643d	Federico	Bulsaro	Sol_Badguy	33f5b4c440a77f3743eb7545bae37805	lettore	f	0
rssmra05m14f205l	Mario	Rossi	SuperMario	928685e214fa387530cc8e14d09a1858	bibliotecario	f	0
1234567890123456	Luigi	Verdi	Luigino	33f5b4c440a77f3743eb7545bae37805	lettore	f	0
psccll99b48h501m	Camilla	Pascucci	Dogenberg	8f480de3d5b4b25ac72bcccb01f20e4e	bibliotecario	t	0
lssmrk89a27h501c	Mirko	Alessandrini	CiccioGamer89	3da1fda0f3e7fb8a338df7960a47f3bc	lettore	f	4
\.


--
-- Name: autore_id_seq; Type: SEQUENCE SET; Schema: public; Owner: camilla_pascucci
--

SELECT pg_catalog.setval('public.autore_id_seq', 5, true);


--
-- Name: copia_id_seq; Type: SEQUENCE SET; Schema: public; Owner: camilla_pascucci
--

SELECT pg_catalog.setval('public.copia_id_seq', 62, true);


--
-- Name: prestito_id_seq; Type: SEQUENCE SET; Schema: public; Owner: camilla_pascucci
--

SELECT pg_catalog.setval('public.prestito_id_seq', 24, true);


--
-- Name: sede_id_seq; Type: SEQUENCE SET; Schema: public; Owner: camilla_pascucci
--

SELECT pg_catalog.setval('public.sede_id_seq', 4, true);


--
-- Name: autore autore_pkey; Type: CONSTRAINT; Schema: public; Owner: camilla_pascucci
--

ALTER TABLE ONLY public.autore
    ADD CONSTRAINT autore_pkey PRIMARY KEY (id);


--
-- Name: copia copia_pkey; Type: CONSTRAINT; Schema: public; Owner: camilla_pascucci
--

ALTER TABLE ONLY public.copia
    ADD CONSTRAINT copia_pkey PRIMARY KEY (id);


--
-- Name: libro libro_pkey; Type: CONSTRAINT; Schema: public; Owner: camilla_pascucci
--

ALTER TABLE ONLY public.libro
    ADD CONSTRAINT libro_pkey PRIMARY KEY (isbn);


--
-- Name: prestito prestito_pkey; Type: CONSTRAINT; Schema: public; Owner: camilla_pascucci
--

ALTER TABLE ONLY public.prestito
    ADD CONSTRAINT prestito_pkey PRIMARY KEY (id);


--
-- Name: scritto_da scritto_da_pkey; Type: CONSTRAINT; Schema: public; Owner: camilla_pascucci
--

ALTER TABLE ONLY public.scritto_da
    ADD CONSTRAINT scritto_da_pkey PRIMARY KEY (libro, autore);


--
-- Name: sede sede_indirizzo_città_key; Type: CONSTRAINT; Schema: public; Owner: camilla_pascucci
--

ALTER TABLE ONLY public.sede
    ADD CONSTRAINT "sede_indirizzo_città_key" UNIQUE (indirizzo, "città");


--
-- Name: sede sede_pkey; Type: CONSTRAINT; Schema: public; Owner: camilla_pascucci
--

ALTER TABLE ONLY public.sede
    ADD CONSTRAINT sede_pkey PRIMARY KEY (id);


--
-- Name: utente utente_pkey; Type: CONSTRAINT; Schema: public; Owner: camilla_pascucci
--

ALTER TABLE ONLY public.utente
    ADD CONSTRAINT utente_pkey PRIMARY KEY (codice_fiscale);


--
-- Name: utente utente_username_key; Type: CONSTRAINT; Schema: public; Owner: camilla_pascucci
--

ALTER TABLE ONLY public.utente
    ADD CONSTRAINT utente_username_key UNIQUE (username);


--
-- Name: copia restituzione_trigger; Type: TRIGGER; Schema: public; Owner: camilla_pascucci
--

CREATE TRIGGER restituzione_trigger AFTER UPDATE OF "disponibilità" ON public.copia FOR EACH ROW EXECUTE FUNCTION public.trigger_restituzione();


--
-- Name: copia copia_libro_fkey; Type: FK CONSTRAINT; Schema: public; Owner: camilla_pascucci
--

ALTER TABLE ONLY public.copia
    ADD CONSTRAINT copia_libro_fkey FOREIGN KEY (libro) REFERENCES public.libro(isbn) ON UPDATE CASCADE;


--
-- Name: copia copia_sede_fkey; Type: FK CONSTRAINT; Schema: public; Owner: camilla_pascucci
--

ALTER TABLE ONLY public.copia
    ADD CONSTRAINT copia_sede_fkey FOREIGN KEY (sede) REFERENCES public.sede(id) ON UPDATE CASCADE;


--
-- Name: prestito prestito_copia_fkey; Type: FK CONSTRAINT; Schema: public; Owner: camilla_pascucci
--

ALTER TABLE ONLY public.prestito
    ADD CONSTRAINT prestito_copia_fkey FOREIGN KEY (copia) REFERENCES public.copia(id) ON UPDATE CASCADE;


--
-- Name: prestito prestito_lettore_fkey; Type: FK CONSTRAINT; Schema: public; Owner: camilla_pascucci
--

ALTER TABLE ONLY public.prestito
    ADD CONSTRAINT prestito_lettore_fkey FOREIGN KEY (lettore) REFERENCES public.utente(codice_fiscale) ON UPDATE CASCADE;


--
-- Name: scritto_da scritto_da_autore_fkey; Type: FK CONSTRAINT; Schema: public; Owner: camilla_pascucci
--

ALTER TABLE ONLY public.scritto_da
    ADD CONSTRAINT scritto_da_autore_fkey FOREIGN KEY (autore) REFERENCES public.autore(id) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- Name: scritto_da scritto_da_libro_fkey; Type: FK CONSTRAINT; Schema: public; Owner: camilla_pascucci
--

ALTER TABLE ONLY public.scritto_da
    ADD CONSTRAINT scritto_da_libro_fkey FOREIGN KEY (libro) REFERENCES public.libro(isbn) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- Name: FUNCTION can_prestito(in_username character varying); Type: ACL; Schema: public; Owner: camilla_pascucci
--

GRANT ALL ON FUNCTION public.can_prestito(in_username character varying) TO webapp;


--
-- Name: FUNCTION gestione_autori(in_id character varying, in_nome character varying, in_cognome character varying, in_nascita character varying, in_morte character varying, in_bio character varying); Type: ACL; Schema: public; Owner: camilla_pascucci
--

GRANT ALL ON FUNCTION public.gestione_autori(in_id character varying, in_nome character varying, in_cognome character varying, in_nascita character varying, in_morte character varying, in_bio character varying) TO webapp;


--
-- Name: FUNCTION gestione_copie(in_id character varying, in_isbn character varying, in_sede character varying); Type: ACL; Schema: public; Owner: camilla_pascucci
--

GRANT ALL ON FUNCTION public.gestione_copie(in_id character varying, in_isbn character varying, in_sede character varying) TO webapp;


--
-- Name: FUNCTION gestione_libri(in_isbn character varying, in_titolo character varying, in_casa_editrice character varying, in_trama character varying, in_autori character varying[], new boolean, del boolean); Type: ACL; Schema: public; Owner: camilla_pascucci
--

GRANT ALL ON FUNCTION public.gestione_libri(in_isbn character varying, in_titolo character varying, in_casa_editrice character varying, in_trama character varying, in_autori character varying[], new boolean, del boolean) TO webapp;


--
-- Name: FUNCTION gestione_sedi(in_id character varying, in_indirizzo character varying, "in_città" character varying); Type: ACL; Schema: public; Owner: camilla_pascucci
--

GRANT ALL ON FUNCTION public.gestione_sedi(in_id character varying, in_indirizzo character varying, "in_città" character varying) TO webapp;


--
-- Name: FUNCTION get_autore(in_id character); Type: ACL; Schema: public; Owner: camilla_pascucci
--

GRANT ALL ON FUNCTION public.get_autore(in_id character) TO webapp;


--
-- Name: FUNCTION get_copie(in_isbn character varying, in_indirizzo character varying, "in_città" character varying); Type: ACL; Schema: public; Owner: camilla_pascucci
--

GRANT ALL ON FUNCTION public.get_copie(in_isbn character varying, in_indirizzo character varying, "in_città" character varying) TO webapp;


--
-- Name: FUNCTION new_prestito(in_username character varying, in_copia integer); Type: ACL; Schema: public; Owner: camilla_pascucci
--

GRANT ALL ON FUNCTION public.new_prestito(in_username character varying, in_copia integer) TO webapp;


--
-- Name: FUNCTION proroga_prestito(in_prestito character, proroga interval); Type: ACL; Schema: public; Owner: camilla_pascucci
--

GRANT ALL ON FUNCTION public.proroga_prestito(in_prestito character, proroga interval) TO webapp;


--
-- Name: FUNCTION trigger_restituzione(); Type: ACL; Schema: public; Owner: camilla_pascucci
--

GRANT ALL ON FUNCTION public.trigger_restituzione() TO webapp;


--
-- Name: TABLE autore; Type: ACL; Schema: public; Owner: camilla_pascucci
--

GRANT SELECT,INSERT ON TABLE public.autore TO webapp;


--
-- Name: COLUMN autore.nome; Type: ACL; Schema: public; Owner: camilla_pascucci
--

GRANT UPDATE(nome) ON TABLE public.autore TO webapp;


--
-- Name: COLUMN autore.cognome; Type: ACL; Schema: public; Owner: camilla_pascucci
--

GRANT UPDATE(cognome) ON TABLE public.autore TO webapp;


--
-- Name: COLUMN autore.data_nascita; Type: ACL; Schema: public; Owner: camilla_pascucci
--

GRANT UPDATE(data_nascita) ON TABLE public.autore TO webapp;


--
-- Name: COLUMN autore.data_morte; Type: ACL; Schema: public; Owner: camilla_pascucci
--

GRANT UPDATE(data_morte) ON TABLE public.autore TO webapp;


--
-- Name: COLUMN autore.biografia; Type: ACL; Schema: public; Owner: camilla_pascucci
--

GRANT UPDATE(biografia) ON TABLE public.autore TO webapp;


--
-- Name: SEQUENCE autore_id_seq; Type: ACL; Schema: public; Owner: camilla_pascucci
--

GRANT ALL ON SEQUENCE public.autore_id_seq TO webapp;


--
-- Name: TABLE copia; Type: ACL; Schema: public; Owner: camilla_pascucci
--

GRANT SELECT,INSERT ON TABLE public.copia TO webapp;


--
-- Name: COLUMN copia.libro; Type: ACL; Schema: public; Owner: camilla_pascucci
--

GRANT UPDATE(libro) ON TABLE public.copia TO webapp;


--
-- Name: COLUMN copia.sede; Type: ACL; Schema: public; Owner: camilla_pascucci
--

GRANT UPDATE(sede) ON TABLE public.copia TO webapp;


--
-- Name: COLUMN copia."disponibilità"; Type: ACL; Schema: public; Owner: camilla_pascucci
--

GRANT UPDATE("disponibilità") ON TABLE public.copia TO webapp;


--
-- Name: SEQUENCE copia_id_seq; Type: ACL; Schema: public; Owner: camilla_pascucci
--

GRANT ALL ON SEQUENCE public.copia_id_seq TO webapp;


--
-- Name: TABLE libro; Type: ACL; Schema: public; Owner: camilla_pascucci
--

GRANT SELECT,INSERT ON TABLE public.libro TO webapp;


--
-- Name: COLUMN libro.titolo; Type: ACL; Schema: public; Owner: camilla_pascucci
--

GRANT UPDATE(titolo) ON TABLE public.libro TO webapp;


--
-- Name: COLUMN libro.casa_editrice; Type: ACL; Schema: public; Owner: camilla_pascucci
--

GRANT UPDATE(casa_editrice) ON TABLE public.libro TO webapp;


--
-- Name: COLUMN libro.trama; Type: ACL; Schema: public; Owner: camilla_pascucci
--

GRANT UPDATE(trama) ON TABLE public.libro TO webapp;


--
-- Name: TABLE prestito; Type: ACL; Schema: public; Owner: camilla_pascucci
--

GRANT SELECT,INSERT ON TABLE public.prestito TO webapp;


--
-- Name: COLUMN prestito.limite_restituzione; Type: ACL; Schema: public; Owner: camilla_pascucci
--

GRANT UPDATE(limite_restituzione) ON TABLE public.prestito TO webapp;


--
-- Name: COLUMN prestito.data_restituzione; Type: ACL; Schema: public; Owner: camilla_pascucci
--

GRANT UPDATE(data_restituzione) ON TABLE public.prestito TO webapp;


--
-- Name: SEQUENCE prestito_id_seq; Type: ACL; Schema: public; Owner: camilla_pascucci
--

GRANT ALL ON SEQUENCE public.prestito_id_seq TO webapp;


--
-- Name: TABLE scritto_da; Type: ACL; Schema: public; Owner: camilla_pascucci
--

GRANT SELECT,INSERT,DELETE ON TABLE public.scritto_da TO webapp;


--
-- Name: TABLE sede; Type: ACL; Schema: public; Owner: camilla_pascucci
--

GRANT SELECT,INSERT ON TABLE public.sede TO webapp;


--
-- Name: COLUMN sede.indirizzo; Type: ACL; Schema: public; Owner: camilla_pascucci
--

GRANT UPDATE(indirizzo) ON TABLE public.sede TO webapp;


--
-- Name: COLUMN sede."città"; Type: ACL; Schema: public; Owner: camilla_pascucci
--

GRANT UPDATE("città") ON TABLE public.sede TO webapp;


--
-- Name: SEQUENCE sede_id_seq; Type: ACL; Schema: public; Owner: camilla_pascucci
--

GRANT ALL ON SEQUENCE public.sede_id_seq TO webapp;


--
-- Name: TABLE utente; Type: ACL; Schema: public; Owner: camilla_pascucci
--

GRANT SELECT,INSERT ON TABLE public.utente TO webapp;


--
-- Name: COLUMN utente.password; Type: ACL; Schema: public; Owner: camilla_pascucci
--

GRANT UPDATE(password) ON TABLE public.utente TO webapp;


--
-- Name: COLUMN utente.categoria; Type: ACL; Schema: public; Owner: camilla_pascucci
--

GRANT UPDATE(categoria) ON TABLE public.utente TO webapp;


--
-- Name: COLUMN utente.ritardi; Type: ACL; Schema: public; Owner: camilla_pascucci
--

GRANT UPDATE(ritardi) ON TABLE public.utente TO webapp;


--
-- PostgreSQL database dump complete
--

--
-- Database "postgres" dump
--

\connect postgres

--
-- PostgreSQL database dump
--

-- Dumped from database version 15.10 (Debian 15.10-1.pgdg120+1)
-- Dumped by pg_dump version 15.10 (Debian 15.10-1.pgdg120+1)

SET statement_timeout = 0;
SET lock_timeout = 0;
SET idle_in_transaction_session_timeout = 0;
SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
SELECT pg_catalog.set_config('search_path', '', false);
SET check_function_bodies = false;
SET xmloption = content;
SET client_min_messages = warning;
SET row_security = off;

--
-- PostgreSQL database dump complete
--

--
-- PostgreSQL database cluster dump complete
--

