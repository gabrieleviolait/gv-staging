# GV Staging — 1.0.0

Plugin WordPress per creare ambienti di staging indipendenti a livello di file e prefisso database, direttamente dal pannello di amministrazione. Autore: Gabriele Viola · https://www.gabrieleviola.it/

**Stato:** prima release candidata al collaudo. Contiene un motore reale di clonazione e gestione; non è stata eseguita una prova end-to-end con WordPress e MySQL/MariaDB reali. Non installare per la prima volta sul sito di produzione. Fare prima una prova con dati fittizi su XAMPP o su un sito sacrificabile e conservare un backup esterno.

## Requisiti

- WordPress single-site 6.4+, PHP 7.4+ (sintassi e test CLI verificati con PHP 8.4).
- Apache 2.4 (o ambiente realmente compatibile con le direttive Apache), `mod_auth_basic`, `mod_authn_file`, `mod_authz_user`, `mod_headers`, `mod_rewrite` per permalink non semplici, `AllowOverride All` o autorizzazioni equivalenti.
- PHP deve poter scrivere nella directory WordPress; il server deve poter effettuare richieste HTTP di loopback all'URL del sito. HTTPS obbligatorio per i siti non localhost; non disabilitare la verifica del certificato. PHP deve poter generare hash bcrypt.
- MySQL/MariaDB con privilegi SELECT, CREATE, INSERT, UPDATE, DELETE, DROP e supporto GET_LOCK; il database deve essere dedicato al sito, con tabelle dal prefisso standard. Lo spazio libero deve essere sufficiente per un'altra copia dei dati e dei file.
- Home e Site URL uguali. Layout standard `wp-content/plugins`, `themes`, `uploads`, senza symlink nelle directory principali. Multisite, installazioni con percorsi personalizzati, database drop-in e viste con prefisso sorgente non supportati.
- La procedura non richiede SSH, WP-CLI né un servizio esterno. Nginx puro, hosting con regole .htaccess ignorate, cache/proxy che non rispettano Basic Auth, o loopback bloccati non sono supportati da questa versione. La verifica iniziale blocca la copia se le prove falliscono.

## Installazione passo per passo

1. Aprire il pannello WordPress originale. In XAMPP, avviare Apache e MySQL e visitare, ad esempio, `http://localhost/wordpress/wp-admin/`.
2. Aprire Plugin > Aggiungi plugin > Carica plugin e selezionare `gv-staging-1.0.0.zip` (senza decomprimerlo).
3. Installare e attivare. Aprire **GV Staging** nel menu laterale.
4. Verificare i requisiti. Digitare un nome semplice, ad esempio `test-tema`. Generare una password HTTP lunga e conservarla in un password manager. L'utente HTTP è sempre `staging`.
5. Confermare le precauzioni e fare clic su **Crea staging**. Prima di copiare dati, il plugin verifica accesso negato senza credenziali, accesso autorizzato a file statico e PHP, header no-store, nuovamente accesso negato e protezione dei file di controllo. Se il controllo non riesce, non copia il sito.
6. Tenere aperta la pagina. La copia si divide in richieste AJAX successive, con contatori per file, byte, tabelle e righe; il progresso dei file è indeterminato perché non è eseguita una scansione preliminare completa. Se si chiude la scheda tra richieste, riaprire GV Staging e premere Riprendi. Una richiesta interrotta durante una modifica viene marcata fallita: eliminare e ricreare.
7. Quando lo stato è Pronto, scegliere **Apri staging** o **Dashboard WordPress**. Inserire utente HTTP `staging` e la password scelta, quindi accedere con le credenziali WordPress già presenti nel sito originale. La barra amministrativa arancione segnala l'ambiente di test.
8. I plugin ordinari sono inizialmente disattivati: riattivare solo quelli necessari, uno per volta, dopo aver verificato le loro integrazioni. Controllare anche il tema attivo. Il sito potrebbe apparire diverso o mostrare errori fino alla riattivazione delle dipendenze.
9. Fare i test (tema, aggiornamenti manuali, layout, contenuti, compatibilità). Le modifiche non vengono replicate nel sito originale. Terminato il lavoro, tornare alla dashboard originale e premere **Elimina clone**, confermando l'operazione.

## Cosa viene copiato

- File core WordPress e cartelle standard di plugin, temi, media e traduzioni. Non viene clonata indiscriminatamente tutta la root del sito.
- Tabelle di base che iniziano con il prefisso del sito originale, incluse tabelle plugin. Ogni ambiente usa un prefisso casuale `gvs_<id>_`; viene controllata l'assenza di collisioni. Se un secondo WordPress con prefisso sovrapposto viene riconosciuto, la copia si blocca. Usare comunque un DB dedicato al sito: non tutte le tabelle estranee sono riconoscibili automaticamente.
- URL testuali esatti, varianti JSON con slash escapati e URL percent-encoded; riscrittura byte-aware di stringhe serializzate PHP, array, oggetti standard e riferimenti senza deserializzare o eseguire classi. Formati ambigui e serializzazioni personalizzate contenenti URL causano un errore invece di essere riscritti alla cieca. I GUID WordPress dei post vengono conservati.
- Nuovo wp-config.php con prefisso e URL dedicati, nuove chiavi di autenticazione, indicazione ambiente `staging` e cache persistente esclusa. Le sessioni WordPress e le application password copiate vengono rimosse; gli account e le password WordPress restano copiati.

## Protezioni e limiti importanti

- HTTP Basic in Apache, password bcrypt non salvata in chiaro nelle opzioni WordPress. Non è previsto il recupero della password tramite interfaccia: eliminare e ricreare in caso di smarrimento (oppure gestire manualmente `.htpasswd` come amministratore del server).
- I file nascosti, symlink, configurazioni locali, file di log noti, MU-plugin e drop-in originali non vengono copiati. Sono esclusi i tipi di file eseguibili più comuni dentro uploads. Cartelle personalizzate fuori dal layout standard non sono clonate. Alcuni plugin potrebbero richiedere file esclusi.
- MU-plugin dedicato: disattiva `wp_mail`, blocca le richieste tramite API HTTP WordPress, imposta noindex/nofollow/noarchive, invia header anti-cache e mostra indicatore di staging. WP-Cron automatico e l'accesso diretto a wp-cron.php sono disabilitati; gli aggiornamenti automatici sono spenti. Alcune funzionalità REST, aggiornamenti e integrazioni non funzioneranno intenzionalmente. I job di plugin già presenti in tabelle dedicate non vengono eliminati: non riattivare indiscriminatamente scheduler o integrazioni.
- I filtri non sono una sandbox: plugin, temi e script PHP possono usare cURL, socket, SMTP, credenziali del database, connessioni dirette e accessi al filesystem aggirando questi controlli. La protezione HTTP non sostituisce firewall, isolamento a livello di account, rete e database. Le credenziali DB sono condivise con il sito sorgente: non concedere accesso al clone a persone non fidate e non usarlo per eseguire codice non attendibile. Non è un clone sanitizzato: dati personali, hash utenti, token e segreti plugin possono essere presenti. Verificare le policy GDPR e l'accesso ai dati.
- La clonazione avviene a blocchi, non con una snapshot transazionale globale. Durante il processo sospendere scritture, aggiornamenti, modifiche, ordini e job del sorgente per ridurre inconsistenze. Tabelle senza chiave primaria sono segnalate; il motore usa OFFSET (su tabelle enormi può essere lento). Non replica trigger, viste, foreign key o procedure, né schemi esterni. Non è un sistema di backup/disaster recovery.
- I percorsi hardcoded assoluti, domini alternativi (es. HTTP vs HTTPS), URL relativi, dati cifrati/compressi/base64 e configurazioni proprietarie non vengono riscritti in modo generale. Rivedere i riferimenti al sito live prima di usare il clone. I plugin che dipendono da licenze o servizi esterni possono non funzionare. Con permalink particolari, configurare regole Apache per il clone o scegliere permalink semplici nel clone.
- Dopo la creazione, verificare da una finestra privata che pagine, immagini e file statici richiedano autenticazione. Verificare l'esclusione del percorso da CDN/cache. Non eliminare o sovrascrivere `.htaccess`, `.htpasswd` o il MU-plugin di protezione; una modifica successiva della configurazione web può invalidare la protezione. HTTP su localhost è accettato soltanto per test locali; non esporre XAMPP alla rete pubblica.
- Elimina clone verifica percorso, marker di proprietà e prefisso e rimuove anche le nuove tabelle individuate con quel prefisso. Non rimuove dati scritti fuori dal prefisso da codice personalizzato. Se lo stato viene perso, il marker alterato o l'ultima richiesta interrotta durante la rimozione, può servire pulizia manuale da parte di un amministratore. Non cancellare tabelle o directory senza verificare il loro esatto prefisso/percorso.
- La disattivazione o disinstallazione di GV Staging sul sito sorgente non cancella automaticamente i cloni. Eliminarli prima dalla dashboard. Non è implementato un push staging → produzione, sincronizzazione incrementale, aggiornamento in-place o rollback della produzione: queste operazioni possono sovrascrivere dati reali e richiedono un progetto e collaudo separati. Per ricreare una copia aggiornata, eliminare il clone precedente (perdendo le sue modifiche) o crearne uno nuovo.

## Collaudo consigliato prima della pubblicazione

Usare un WordPress locale sacrificabile con alcuni post, immagini, plugin, un tema e dati serializzati. Creare un backup esterno. Verificare che un visitatore senza credenziali riceva HTTP 401 sia per la homepage sia per un'immagine, e che wp-config.php non sia accessibile nemmeno con credenziali HTTP. Aprire il clone, modificare un post e un'immagine; verificare che il sito originale non cambi. Provare plugin, login e permalink. Verificare blocco mail e richieste HTTP WordPress, cron e noindex. Creare una tabella con il prefisso del clone, eliminarlo dalla dashboard e verificare che le tabelle e i file originali siano intatti. Ripetere su Apache/Linux e XAMPP/Windows e testare errori e interruzioni.

### Test inclusi

`php tests/run.php` esegue test CLI su riscrittura di dati serializzati, URL, copia a blocchi, esclusioni, rimozione sicura dei file e percorso non valido. Non simula un database reale e non sostituisce il collaudo di integrazione. Risultato in questa build: 18 test superati; lint PHP e controllo sintassi JavaScript superati. PHP 8.4.24. Non sono disponibili in questo ambiente MySQL/MariaDB e l'estensione PHP mysqli; non dichiarato compatibile con specifici hosting o certificato per produzione.

## Riferimenti ufficiali

- https://make.wordpress.org/hosting/handbook/reliability/staging/
- https://developer.wordpress.org/advanced-administration/wordpress/wp-config/
- https://developer.wordpress.org/advanced-administration/upgrade/migrating/
- https://developer.wordpress.org/apis/security/nonces/

Licenza GPL-2.0-or-later. Nessun servizio di telemetria, nessuna dipendenza esterna, nessuna chiamata a servizi del produttore. Le richieste HTTP di preflight sono dirette al sito stesso.
