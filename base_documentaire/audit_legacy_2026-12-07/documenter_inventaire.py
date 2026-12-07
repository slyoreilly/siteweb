from pathlib import Path
import json,re,subprocess,collections,hashlib
racine=Path(__file__).resolve().parents[2]; sortie=Path(__file__).resolve().parent
requetes=json.loads((sortie/'candidats_sql.json').read_text(encoding='utf-8'))
references=json.loads((sortie/'references.json').read_text(encoding='utf-8'))
php=r'C:\Users\HP\AppData\Local\Temp\sportif-php-tw287gs9\php\php.exe'
commentaires={}
for fichier in set(x['fichier'] for x in requetes):
    if '.php' not in fichier: continue
    code='foreach(token_get_all(file_get_contents($argv[1])) as $t){if(is_array($t)&&($t[0]===T_COMMENT||$t[0]===T_DOC_COMMENT)){echo $t[2].":".($t[2]+substr_count($t[1],"\n"))."\n";}}'
    resultat=subprocess.run([php,'-n','-r',code,str(racine/fichier)],capture_output=True,text=True)
    commentaires[fichier]=[tuple(map(int,x.split(':'))) for x in resultat.stdout.splitlines() if re.fullmatch(r'\d+:\d+',x)]
texte=['# Revue des candidats SQL','','Les 463 amorces sont des candidats lexicaux, pas 463 requêtes exécutées : sous-requêtes, messages d’erreur, commentaires et fixtures sont conservés. Le statut commentaire PHP est établi par token_get_all, sans exécuter les applications. Les requêtes dynamiques de publication sont détaillées dans le rapport.','']
compteur=collections.Counter()
for q in requetes:
    fichier=q['fichier']; ligne=q['ligne']; extrait=q['extrait']
    commentaire=any(a<=ligne<=b for a,b in commentaires.get(fichier,[]))
    if fichier.startswith('test/'): statut='Fixture/test local : ne pas assimiler à un writer déployé.'
    elif commentaire: statut='Commentaire PHP : inactif dans cet état.'
    elif fichier.endswith(('.old','.orig','~')) or '.old.php' in fichier: statut='Copie historique : disponibilité sur le serveur inconnue ; mêmes effets si exécutée.'
    elif q['type'] in ['UPDATE','DELETE FROM'] and re.search(r'TableEvenement|\$tableEvent|\$table\b',extrait,re.I): statut='Élevé après publication si cible publiée : mutation/suppression hors journal ; compatible avec la seule colonne nullable.'
    elif q['type']=='INSERT INTO' and re.search(r'TableEvenement|\$tableEvent|\$table\b',extrait,re.I): statut='Liste de colonnes ou SET : compatible avec ajout nullable ; nouvelle ligne non marquée. Si recréation, perte de provenance et de références à examiner avec la suppression correspondante.'
    elif fichier in ['scriptsphp/getGenerique.php','scriptsphp/monreste.php']: statut='Modéré dès migration si TableEvenement0 demandée : sérialisation de ligne entière, champ supplémentaire exposé.'
    elif fichier in ['stats2/setMAJBut.php','stats2/setMAJFus.php'] and q['type']=='SELECT': statut='Modéré dès migration : ligne complète reprise dans une réponse de correction (voir rapport).'
    elif fichier=='api/lib/matchs_lecture_sportive.php' and ligne==18: statut='Ligne native renvoyée entièrement : nouveau champ exposé quand cette route est déployée.'
    else: statut='Lecture/contrôle de schéma/catalogue : consommation par noms, comptage ou projection ; pas de casse de largeur établie. Voir distinctions et exceptions dans le rapport.'
    compteur['commentaires' if commentaire else 'autres']+=1
    texte += [f'## {fichier}:{ligne} — {q["type"]}','','**Analyse :** '+statut,'','```sql',extrait,'```','']
(sortie/'revue_sql.md').write_text('\n'.join(texte).replace('463 amorces',str(len(requetes))+' amorces').replace('463 requêtes',str(len(requetes))+' requêtes'),encoding='utf-8')
historique=[]
for revision in ['a47ee66','ddfaf94']:
    resultat=subprocess.run(['git','grep','-n','-i','-E',r'TableEvenement|\$tableEvent',revision,'--','*.php','*.sql','*.js','*.html'],cwd=racine,capture_output=True,text=True,encoding='utf-8',errors='replace')
    lignes=resultat.stdout.splitlines()
    historique += ['## '+revision,'',f'{len(lignes)} lignes de références directes ou alias. Recherche sans checkout.','', '```text']+lignes+['```','']
(sortie/'historique.md').write_text('# Références dans les instantanés historiques locaux\n\n'+'\n'.join(historique),encoding='utf-8')
empreintes=[]
for fichier in sorted(set(x['fichier'] for x in references if x['fichier'].startswith('site-web/')) | {'site-web/scriptsphp/getGenerique.php','site-web/scriptsphp/monreste.php'}):
    p=racine.parent/fichier
    if p.is_file(): empreintes.append(dict(fichier=fichier,sha256=hashlib.sha256(p.read_bytes()).hexdigest()))
(sortie/'empreintes_sources.json').write_text(json.dumps(empreintes,ensure_ascii=False,indent=2),encoding='utf-8')
print('Amorces',len(requetes),'statuts',dict(compteur),'empreintes',len(empreintes))
print('Références site-web',sum(x['occurrences'] for x in references if x['fichier'].startswith('site-web/')),'lignes',sum(x['fichier'].startswith('site-web/') for x in references),'fichiers',len(set(x['fichier'] for x in references if x['fichier'].startswith('site-web/'))))
