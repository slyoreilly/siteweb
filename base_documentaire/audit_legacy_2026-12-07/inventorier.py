from pathlib import Path
import subprocess, json, re, collections

racine = Path(__file__).resolve().parents[2]
sortie = Path(__file__).resolve().parent
commande = ['rg', '--json', '--hidden', '-i', r'TableEvenement|EventTypeDetail|\$tableEvent\b']
for motif in ['**/.git/**', '**/node_modules/**', '**/vendor/**', '**/build/**', '**/dist/**', '**/bin/**', '**/obj/**', '**/*.map', '**/*.log', '**/audit_legacy_2026-12-07/**']:
    commande += ['--glob', '!' + motif]
commande += [str(racine.parent)]
resultat = subprocess.run(commande, capture_output=True, text=True, encoding='utf-8', errors='replace', timeout=180)
references = []
for ligne in resultat.stdout.splitlines():
    objet = json.loads(ligne)
    if objet['type'] != 'match': continue
    valeur = objet['data']
    references.append(dict(fichier=Path(valeur['path']['text']).relative_to(racine.parent).as_posix(), ligne=valeur['line_number'], extrait=valeur['lines']['text'].strip(), occurrences=len(valeur['submatches'])))
(sortie/'references.json').write_text(json.dumps(references, ensure_ascii=False, indent=2), encoding='utf-8')
(sortie/'erreurs_recherche.txt').write_text(resultat.stderr, encoding='utf-8')
texte = ['# Inventaire lexical local', '', 'Recherche : TableEvenement, EventTypeDetail, $tableEvent. Inclut documentation, commentaires, tests et anciennes copies. Les dépendances, .git et sorties de compilation sont exclues. Une référence ne prouve pas une exécution.', '']
for fichier in sorted(set(x['fichier'] for x in references)):
    texte += ['## '+fichier, '', '```text'] + [str(x['ligne'])+': '+x['extrait'] for x in references if x['fichier']==fichier] + ['```', '']
(sortie/'inventaire_references.md').write_text('\n'.join(texte), encoding='utf-8')
fichiers = {racine.parent/x['fichier'] for x in references if x['fichier'].startswith('site-web/') and re.search(r'\.(php|sql)(~|\.old|\.orig)?$',x['fichier'])}
fichiers.update(racine/p for p in ['scriptsphp/monreste.php','intranet/scriptsintranet/setGenerique.php','scriptsphp/setCalendrier.php','scriptsphp/getGenerique.php','intranet/scriptsintranet/getGenerique.php','scriptsphp/getEvaluation.php'])
requetes=[]
for fichier in sorted(fichiers):
    contenu=fichier.read_text(encoding='utf-8',errors='replace')
    for recherche in re.finditer(r'\b(?:SELECT|INSERT\s+(?:IGNORE\s+)?INTO|REPLACE\s+(?:INTO\s+)?|UPDATE|DELETE\s+FROM|LOAD\s+DATA|TRUNCATE\s+TABLE)\b',contenu,re.I):
        debut=recherche.start(); fin=contenu.find(';',debut)
        extrait=contenu[debut:min(fin if fin>=0 else len(contenu),debut+2200)]
        if re.search(r'TableEvenement|\$tableEvent|\$table\b|EventTypeDetail',extrait,re.I):
            requetes.append(dict(fichier=fichier.relative_to(racine).as_posix(),ligne=contenu.count('\n',0,debut)+1,type=recherche.group(0).upper(),extrait=extrait))
(sortie/'candidats_sql.json').write_text(json.dumps(requetes,ensure_ascii=False,indent=2),encoding='utf-8')
print(json.dumps(dict(lignes=len(references),occurrences=sum(x['occurrences'] for x in references),fichiers=len(set(x['fichier'] for x in references)),depots=dict(collections.Counter(x['fichier'].split('/')[0] for x in references)),candidats_sql=len(requetes),types=dict(collections.Counter(x['type'] for x in requetes))),ensure_ascii=False))
for requete in requetes:
    if requete['type']!='SELECT' or re.match(r'SELECT\s+(?:\w+\.)?\*',requete['extrait'],re.I):
        print(requete['fichier'],requete['ligne'],re.sub(r'\s+',' ',requete['extrait'])[:160])
