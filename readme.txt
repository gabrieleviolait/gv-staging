=== GV Staging ===
Contributors: gabrieleviolait
Tags: staging, development, clone, testing
Requires at least: 6.4
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Crea copie di staging protette in sottocartelle, con prefisso DB dedicato e dashboard a blocchi.

== Description ==

Prima release candidata al collaudo. Richiede WordPress single-site, layout standard, Apache con autenticazione Basic e mod_headers, accesso loopback e permessi DB/filesystem. Nessun push in produzione. Consulta README.md per requisiti, procedure, limitazioni e test.

== Installation ==

1. Caricare il file ZIP dal menu Plugin > Aggiungi plugin > Carica plugin.
2. Attivare GV Staging e aprire la relativa voce nel menu amministrativo.
3. Verificare requisiti e backup, scegliere nome e password HTTP, creare il clone.
4. Attendere lo stato Pronto mantenendo aperta la dashboard e accedere al clone.

== Changelog ==

= 1.0.0 =
* Prima versione: clonazione a blocchi, riscrittura URL e serializzazione, protezione Apache, configurazione staging, guardia MU-plugin, eliminazione controllata e dashboard.
