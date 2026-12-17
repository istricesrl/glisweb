#!/usr/bin/env python3
"""valida-todo.py — controlla la forma del TODO.md di un deploy glisweb, e delle cartelle delle voci.

Nato il 17/12/2026 dalla valutazione di OpenSpec ( VALUTAZIONE-OPENSPEC.md, P5 ), sul modello di
`openspec validate --strict`: i controlli che prima erano sparsi fra la diagnosi del triage, i grep
a mano e normalizza-urgenze.py stanno in uno script solo, con un codice d'uscita. Le regole sono
in ../riferimenti/cinque-file.md; qui si misurano. Solo lettura: non corregge niente.

Cosa guarda:
  ✗ bloccante   — i conteggi sbagliano in silenzio, o c'è un rischio vero:
                  marcatore non canonico, voce rientrata o senza `- `, terna dei flag mancante,
                  `[=]` senza data, scadenza tassativa passata e aperta, segreto in chiaro,
                  passo di un var/todo/*/compiti.md scritto `- [ ]` ( lo conterebbe chi fa grep '^- \\[' ),
                  due voci aperte che rimandano alla stessa cartella ( l'id non è più unico )
  ⚠ da guardare — può essere voluto, va giudicato:
                  `[v]` o `[x]` ancora nel TODO.md, intestazione che è un contenitore e non
                  un'area, rimando a una cartella var/ che non esiste, voce senza definizione di
                  fatto che non passa il test ( verbo senza punto d'arrivo, oppure voce con la
                  cartella ), cartella della voce senza proposta.md o con un nome che non è
                  var/todo/AAAAMMGG-<id>/
  ·  informazione — voci senza `( aperta GG/MM/AAAA )`: le vecchie non si ridatano a tappeto

La definizione di fatto implicita non si può riconoscere con uno script: l'avviso esce solo sui
casi sospetti, e la decisione resta a chi legge.

Uso:  valida-todo.py [cartella-del-deploy]   ( senza argomento risale dalla cwd )
      valida-todo.py -v                      ( tutte le righe di ogni problema, non solo le prime )
      valida-todo.py --passi                 ( l'avanzamento delle voci con la cartella, e basta )
Exit: 0 tutto a posto, 1 solo avvisi, 2 almeno un bloccante.
"""
import collections, datetime, os, re, sys

OGGI = datetime.date.today()
DETTAGLIO = 8

RE_VOCE = re.compile(r'^- \[(.)\] ')
RE_APERTA = re.compile(r'^- \[[ =?]\] ')
RE_FLAG = re.compile(r'^- \[.\] \([-!]{3}\)')
RE_QUASI = re.compile(r'^(\s+- \[.\]|\[.\]\s|-\[.\]|- \[.\]\S)')
RE_NOTA = re.compile(r'^(--|  )')
RE_TITOLO = re.compile(r'^#{1,6} |^[=-]{3,}\s*$')
RE_DATA = re.compile(r'(?<![\d/])\d{1,2}/\d{1,2}(/\d{2,4})?(?![\d/])|\b20\d\d-\d\d-\d\d\b')
RE_APERTA_IL = re.compile(r'\( aperta \d{2}/\d{2}/\d{4} \)')
RE_SCAD_T = re.compile(r'\( scad!: (\d{2})/(\d{2})/(\d{4}) \)')
RE_FATTO = re.compile(r'^--\s*fatto quando\s*:', re.I)
RE_TODO = re.compile(r'\bvar/todo/([^/\s`)]+)/')               # la cartella di una voce
RE_NOME_TODO = re.compile(r'^\d{8}-[a-z0-9][a-z0-9-]*$')        # var/todo/AAAAMMGG-<id>/
RE_VAR = re.compile(r'\bvar/([a-z0-9][a-z0-9.-]*)/')            # ogni altro rimando a var/
RE_SEGRETO = re.compile(r'\b(password|passwd|pwd|pass|token|secret|api[_-]?key)\s*[:=]\s*(?!\.\.\.|…|<)\S{6,}', re.I)
RE_CONTENITORE = re.compile(r'(\d{1,2}/\d{1,2}|\b20\d\d-\d\d-\d\d\b|da classificare|arrivat[oaie]|whatsapp|'
                            r'\bmail\b|da chiudere|\bgiro\b)', re.I)
# i verbi che non hanno un punto d'arrivo ( cinque-file.md, "Quando è fatta" )
VAGHI = ('sistemare', 'sistema', 'migliorare', 'rivedere', 'gestire', 'verificare', 'valutare',
         'controllare', 'capire', 'approfondire', 'ottimizzare', 'analizzare', 'studiare',
         'pensare', 'ragionare', 'guardare', 'vedere')
RE_PASSO = re.compile(r'^(\d+(?:\.\d+)*)\.?\s+\[([ vx])\]\s')


def trova_deploy(partenza):
    d = os.path.abspath(partenza)
    while d != '/':
        if os.path.isfile(os.path.join(d, 'TODO.md')) and os.path.isdir(os.path.join(d, 'dev')):
            return d
        d = os.path.dirname(d)
    return None


def voci(righe):
    """( indice, riga, note ) di ogni voce a colonna 1, con l'intestazione dell'area."""
    area, out = '', []
    for i, r in enumerate(righe):
        if RE_TITOLO.match(r):
            area = r if r.startswith('#') else (righe[i - 1] if i else '')
            continue
        if not RE_VOCE.match(r):
            continue
        note = []
        for s in righe[i + 1:]:
            if RE_NOTA.match(s) and s.strip():
                note.append(s)
            else:
                break
        out.append((i, r, note, area))
    return out


def testo_voce(r):
    """Il testo della voce senza marcatore, flag e campi fissi."""
    t = re.sub(r'^- \[.\] (\([-!]{3}\)\s*)?', '', r)
    t = re.sub(r'\( (scad!?|aperta|avvisare|declassata)[^)]*\)', '', t)
    return re.sub(r'[*_`]', '', t).strip().lower()


def cartelle_della_voce(r, note):
    """I nomi delle cartelle in var/todo/ a cui la voce rimanda."""
    return sorted(set(RE_TODO.findall('\n'.join([r] + note))))


def altri_rimandi(r, note):
    """Le cartelle di var/ fuori da var/todo/ a cui la voce rimanda ( le analisi di prima )."""
    return sorted(set(c for c in RE_VAR.findall('\n'.join([r] + note)) if c != 'todo'))


def passi(cartella):
    p = os.path.join(cartella, 'compiti.md')
    if not os.path.isfile(p):
        return None
    fatti = totale = 0
    for l in open(p, encoding='utf-8', errors='replace'):
        m = RE_PASSO.match(l)
        if m:
            totale += 1
            fatti += m.group(2) != ' '
    return fatti, totale


def main():
    args = [a for a in sys.argv[1:] if not a.startswith('-')]
    tutto = '-v' in sys.argv
    solo_passi = '--passi' in sys.argv
    root = trova_deploy(args[0] if args else os.getcwd())
    if not root:
        print('non trovo un deploy ( TODO.md accanto a dev/ ) risalendo da %s' % (args[0] if args else os.getcwd()))
        return 2
    righe = open(os.path.join(root, 'TODO.md'), encoding='utf-8', errors='replace').read().split('\n')
    elenco = voci(righe)
    var = os.path.join(root, 'var')
    todo = os.path.join(var, 'todo')

    if solo_passi:
        for i, r, note, _ in elenco:
            if not RE_APERTA.match(r):
                continue
            for c in cartelle_della_voce(r, note):
                p = passi(os.path.join(todo, c))
                if p:
                    print('%5d  passi %d/%d  %s  %s' % (i + 1, p[0], p[1], c, r[:70]))
        return 0

    problemi = collections.OrderedDict()

    def dì(liv, cosa, i, testo):
        problemi.setdefault((liv, cosa), []).append('%5s  %s' % (i + 1 if i is not None else '', testo[:110]))

    # --- righe che sembrano voci ma i conteggi non vedono
    for i, r in enumerate(righe):
        if RE_QUASI.match(r):
            dì('✗', 'voce che i conteggi non vedono ( rientrata, senza "- " o senza spazio dopo il marcatore )', i, r)

    usate = collections.defaultdict(list)
    for i, r, note, area in elenco:
        m = RE_VOCE.match(r)
        marc = m.group(1)
        blocco = '\n'.join([r] + note)
        if marc not in ' =?vx':
            dì('✗', 'marcatore non canonico ( sono cinque: [ ] [=] [?] [v] [x] )', i, r)
            continue
        if marc in 'vx':
            dì('⚠', 'voce chiusa ancora nel TODO.md ( va traslocata nel DONE.md )', i, r)
            continue
        if not RE_FLAG.match(r):
            dì('✗', 'voce aperta senza la terna dei flag subito dopo il marcatore', i, r)
        if marc == '=' and not RE_DATA.search(blocco):
            dì('✗', '[=] senza la data da cui si aspetta', i, r)
        for g, me, a in RE_SCAD_T.findall(r):
            try:
                if datetime.date(int(a), int(me), int(g)) <= OGGI:
                    dì('✗', 'scadenza tassativa passata ( o oggi ) e voce aperta', i, r)
            except ValueError:
                dì('✗', 'scadenza con una data che non esiste', i, r)
        if RE_SEGRETO.search(blocco):
            dì('✗', 'segreto in chiaro: va nel READ.md §2, nella voce resta il rimando', i, r)
        if not RE_APERTA_IL.search(r):
            dì('·', 'voci senza "( aperta GG/MM/AAAA )"', i, r)
        if area and area.startswith('#') and RE_CONTENITORE.search(area):
            dì('⚠', 'voce in un contenitore e non in un\'area: %s' % area.strip()[:60], i, r)
        cartelle = cartelle_della_voce(r, note)
        for c in cartelle:
            usate[c].append(i)
            d = os.path.join(todo, c)
            if not RE_NOME_TODO.match(c):
                dì('⚠', 'cartella della voce con un nome che non è AAAAMMGG-<id>', i, 'var/todo/%s/  ← %s' % (c, r))
            if not os.path.isdir(d):
                dì('⚠', 'rimando a una cartella var/ che non esiste', i, 'var/todo/%s/  ← %s' % (c, r))
            elif not os.path.isfile(os.path.join(d, 'proposta.md')):
                dì('⚠', 'cartella della voce senza proposta.md', i, 'var/todo/%s/' % c)
        for c in altri_rimandi(r, note):
            if not os.path.isdir(os.path.join(var, c)) and not os.path.isfile(os.path.join(var, c)):
                dì('⚠', 'rimando a una cartella var/ che non esiste', i, 'var/%s/  ← %s' % (c, r))
        if marc != '?' and not any(RE_FATTO.match(n) for n in note):
            t = testo_voce(r)
            vago = t.split(' ', 1)[0] in VAGHI
            con_piano = bool(cartelle)
            if vago or con_piano:
                dì('⚠', 'senza "-- fatto quando:" e il testo non basta ( %s )' % ('verbo senza punto d\'arrivo' if vago else 'voce con la cartella'), i, r)

    for c, ii in usate.items():
        if len(ii) > 1:
            dì('✗', 'più voci aperte rimandano alla stessa cartella: l\'id non è unico', ii[0],
               'var/todo/%s/  ← righe %s' % (c, ', '.join(str(x + 1) for x in ii)))

    # --- i compiti.md: i passi non devono essere contati come voci
    if os.path.isdir(todo):
        for c in sorted(os.listdir(todo)):
            p = os.path.join(todo, c, 'compiti.md')
            if os.path.isfile(p):
                for n, l in enumerate(open(p, encoding='utf-8', errors='replace'), 1):
                    if re.match(r'^\s*- \[', l):
                        dì('✗', 'passo scritto "- [ ]" in un compiti.md ( si scrive "1.1 [ ] testo" )', None,
                           'var/todo/%s/compiti.md:%d  %s' % (c, n, l.strip()))

    aperte = sum(1 for _, r, _, _ in elenco if RE_APERTA.match(r))
    print('valida-todo %s — %d voci aperte' % (os.path.join(root, 'TODO.md'), aperte))
    n = collections.Counter()
    for (liv, cosa), dett in sorted(problemi.items(), key=lambda kv: '✗⚠·'.index(kv[0][0])):
        n[liv] += 1
        if liv == '·':
            print('·  %d %s' % (len(dett), cosa))
            continue
        print('%s  %s: %d' % (liv, cosa, len(dett)))
        mostra = dett if tutto else dett[:DETTAGLIO]
        for d in mostra:
            print('      ' + d)
        if len(dett) > len(mostra):
            print('      … e altre %d ( -v per tutte )' % (len(dett) - len(mostra)))
    if not n['✗'] and not n['⚠']:
        print('✓  la forma del TODO.md è a posto')
    print('esito: %d bloccanti, %d da guardare' % (n['✗'], n['⚠']))
    return 2 if n['✗'] else (1 if n['⚠'] else 0)


if __name__ == '__main__':
    sys.exit(main())
