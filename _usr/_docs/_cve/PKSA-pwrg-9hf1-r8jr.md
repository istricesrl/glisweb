# PKSA-pwrg-9hf1-r8jr — grpc/grpc: gRPC PHP: bundled CA store trusts compromised eMudhra intermediate CAs

| | |
|---|---|
| componente | `grpc/grpc` ( Composer ) |
| gravita' | non indicata dall'advisory ( nessun CVE, nessun CVSS ) |
| versioni affette | fino alla 1.84.0 ( `<1.84.1` ) |
| versioni corrette | 1.84.1 |
| pubblicata | 2026-10-28 |
| valutata | 2026-12-15 |
| esito | non esposto: grpc/grpc non e' nel lock di glisweb e il framework non usa gRPC; restano deploy che lo portano come dipendenza |


riferimenti ufficiali
=====================
- advisory: <https://github.com/grpc/grpc/security/advisories/GHSA-gvrc-7wf9-p7hg>
- Packagist / FriendsOfPHP security advisories: chiave `PKSA-pwrg-9hf1-r8jr`
- advisory GitHub dell'estensione: <https://github.com/grpc/grpc/security/advisories/GHSA-gvrc-7wf9-p7hg>
- Packagist: <https://packagist.org/api/security-advisories/?packages[]=grpc/grpc>

effetti
=======
L'estensione gRPC per PHP porta un archivio di certificati di CA radice che si fida di alcune CA intermedie di eMudhra compromesse. Un attaccante che possieda un certificato emesso da quelle CA puo' farsi accettare come server legittimo nelle connessioni gRPC.

come si sfrutta
===============
Man in the middle su una connessione gRPC TLS: con un certificato rilasciato dalle CA intermedie compromesse, il client lo considera valido. Non indicato altro dall'advisory.

esposizione del framework
=========================
`grpc/grpc` non e' in `composer.json` ne' nel `composer.lock`, e `grep` su `_src/` e `_mod/` non trova uso di gRPC. Il framework non apre connessioni gRPC.

estensione sui deploy
=====================
Colpiti 12 deploy che hanno grpc/grpc < 1.84.1 come dipendenza indiretta di librerie per servizi Google.

come ci siamo protetti
======================
**Nessuna modifica al framework**. Dove c'e' la libreria si aggiorna alla 1.84.1; la parte nativa ( estensione PECL `grpc` ) va aggiornata a parte, perche' il pacchetto Composer da solo non basta se il bundle di CA e' quello dell'estensione compilata.

storia
======
- 2026-12-15: prima valutazione; non esposto: grpc/grpc non e' nel lock di glisweb e il framework non usa gRPC; restano deploy che lo portano come dipendenza
