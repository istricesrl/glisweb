# GHSA-97jj-33gv-5xf9 — league/commonmark: DisallowedRawHtml bypassed when a disallowed tag name ends the raw-HTML literal: `<script` alone survives the shipped GFM defaults, giving stored XSS to anyone who can post Markdown

| | |
|---|---|
| componente | `league/commonmark` ( Composer ) |
| gravita' | media, CVSS 3.1 6.1 ( `AV:N/AC:L/PR:N/UI:R/S:C/C:L/I:L/A:N` ) |
| versioni affette | da 1.3.0 alla 2.10.1 ( `>=1.3.0, <=2.10.1` ) |
| versioni corrette | 2.10.2 ( la linea 1.x non ha correzione ) |
| pubblicata | 2026-09-21 |
| valutata | 2026-12-15 |
| esito | esposto in teoria ma rischio basso: il lock ha commonmark 1.6.7, ma il framework converte solo la propria documentazione, scritta dagli sviluppatori, mai Markdown di utenti |


riferimenti ufficiali
=====================
- GitHub Advisory Database: <https://github.com/advisories/GHSA-97jj-33gv-5xf9>
- advisory: <https://github.com/thephpleague/commonmark/security/advisories/GHSA-97jj-33gv-5xf9>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-m2dq-1fhr-29b1`
- advisory della libreria: <https://github.com/thephpleague/commonmark/security/advisories/GHSA-97jj-33gv-5xf9>
- advisory precedente sullo stesso filtro: GHSA-4v6x-c7xx-hw9f ( corretta in 2.8.1 )

effetti
=======
XSS memorizzato: il filtro `DisallowedRawHtml` non neutralizza un tag pericoloso ( `<script`, `<iframe` ) quando il nome del tag e' l'ultima cosa del blocco HTML. Il browser lo completa con gli attributi della riga dopo, ed esegue lo script. Vale con le impostazioni GFM predefinite.

come si sfrutta
===============
Chi puo' far convertire del Markdown scrive una riga `<script` da sola e, in un blocco successivo, `<span src="/evil.js">`: l'output e' `<script` + a capo + `<span src=...>`, che il browser legge come `<script src="/evil.js">`. Funziona anche con `<iframe` e `onload`. Serve che qualcuno non fidato possa scrivere Markdown mostrato ad altri.

esposizione del framework
=========================
`docsMarkdown2Html()` ( `_src/_lib/_docs.tools.php` ) usa `GithubFlavoredMarkdownConverter`, ed e' chiamata solo da `_src/_cli/_docs.build.php`, lo script a riga di comando che genera il manuale ( `_src/_sh/_docs.build.sh` ). Il Markdown convertito viene dai file `READ.md`, `USER.md`, dalle quickstart e dalle schede CVE del repository, scritti dagli sviluppatori: nessuna pagina, API o form del framework converte Markdown inserito da utenti. Le schede CVE contengono titoli presi da advisory pubblici: in teoria un titolo malevolo di terzi finirebbe nel manuale, ma e' rivisto prima del commit. Il rischio e' quindi basso.

estensione sui deploy
=====================
Colpiti 13 deploy con commonmark 1.3.0-2.10.1: quasi tutti i deploy, perche' la 2.10.2 e' molto recente. Per la stessa ragione di sopra il Markdown convertito e' quello della documentazione.

come ci siamo protetti
======================
**Nessuna modifica al framework**. Il `composer.json` ammette `^1.6 || ^2.10`: su PHP 7.4 e successivi `composer update` porta alla 2.10.2 ( corretta ), mentre la linea 1.6.x, che e' quella del lock attuale per restare compatibile con PHP 7.3, non ha correzione. Finche' il Markdown e' solo quello della documentazione scritta dagli sviluppatori non serve altro. Regola da tenere: **se mai il framework convertira' Markdown di utenti, va attivato `html_input: strip` o `escape`, oppure si aggiorna alla 2.10.2**.

storia
======
- 2026-12-15: prima valutazione; esposto in teoria ma rischio basso: il lock ha commonmark 1.6.7, ma il framework converte solo la propria documentazione, scritta dagli sviluppatori, mai Markdown di utenti
