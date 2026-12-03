// Exécution locale, DOM et HTTP simulés : aucun accès aux systèmes déployés.
const fs = require('node:fs');
const vm = require('node:vm');
const assert = require('node:assert/strict');
const source = fs.readFileSync(require('node:path').join(__dirname, '../../zuser/monprofil.html'), 'utf8');
const fonction = source.slice(source.indexOf('function tableauEquipes('), source.indexOf('function modifierSaison('));
class Element {
    constructor(tag) { this.tag = tag; this.children = []; this.style = {}; this.selectedIndex = -1; }
    appendChild(element) { this.children.push(element); if (this.tag === 'SELECT' && this.selectedIndex < 0) this.selectedIndex = 0; }
    get options() { return this.children; }
}
let corps = new Element('BODY'), lectures = 0, rafraichissements = 0, requetes = [], erreurs = [];
let donnees = [];
const contexte = {
    console, alert: message => erreurs.push(message),
    document: { createElement: tag => new Element(tag), getElementById: () => null },
    window: { ligueId: 9, tl_horaire_nonDef: 'Non défini', lJSON: {
        Ligue: {ligueId: 9, saisons: [{saisonId: 12, pm: '2026-01-01', dm: '2027-01-01'}]},
        equipes: [{equipeId: 3, nom: 'Zèbres'}, {equipeId: 1, nom: 'Aigles'}, {equipeId: 2, nom: 'Bisons'}]
    }},
    getInfoLigue: () => rafraichissements++,
    XMLHttpRequest: class {
        constructor() { requetes.push(this); }
        open(methode, url) { this.url = url; }
        setRequestHeader() {}
        send(params) { this.params = params; }
    }
};
contexte.$ = selecteur => ({
    modal() { return this; }, text() { return this; },
    empty() { if (selecteur.includes('modal-body')) corps = new Element('BODY'); return this; },
    append() { return this; }, attr() { return this; }, get() { return corps; }
});
contexte.$.ajax = options => {
    lectures++;
    assert.equal(options.data.saisonId, 12);
    return {done(rappel) { rappel(donnees); return this; }, fail() {return this;} };
};
vm.createContext(contexte);
vm.runInContext(fonction, contexte);
const abonnement = (equipeId, nom, finAbon, valide, expire) => ({equipeId, nom, finAbon, valide, expire});
donnees = [abonnement(3, 'Zèbres', '2027-01-01 00:00:00', '1', '0'),
    abonnement(1, 'Aigles', '2026-05-06 12:00:00', '0', '1')];
const cache = JSON.stringify(contexte.window.lJSON);
contexte.tableauEquipes(0);
assert.equal(lectures, 1);
assert.equal(JSON.stringify(contexte.window.lJSON), cache, 'Le tri ne modifie pas le cache');
assert.deepEqual(Array.from(contexte.selEquipes.options, o => o.value), [1, 2]);
assert.equal(contexte.selEquipes.options[0].disabled, true, 'Réabonnement risqué bloqué');
assert.equal(contexte.selEquipes.selectedIndex, 1);
assert.deepEqual(Array.from(contexte.selRetEquipes.options, o => o.value), [3]);
let lignes = contexte.tabAct.children;
assert.equal(lignes[1].children.length, 3);
assert.equal(lignes[2].children.length, 3);
assert.equal(lignes[2].children[1].children[0].textContent, 'Aigles');
assert.equal(lignes[2].children[2].children[0].textContent, '2026-05-06');
assert.equal(lignes[2].children[2].children[0].style.color, 'red');
assert.equal(lignes[3].children[2].children[0].style.color, undefined);
contexte.btnAjEq.onclick();
assert.match(requetes.at(-1).params, /equipeId=2&/);
assert.equal(contexte.btnRetEq.disabled, true);
donnees.push(abonnement(2, 'Bisons', '2027-01-01', 1, 0));
Object.assign(requetes.at(-1), {readyState: 4, status: 200, responseText: '1'}).onreadystatechange();
assert.equal(lectures, 2);
assert.equal(rafraichissements, 1);
assert.deepEqual(Array.from(contexte.selRetEquipes.options, o => o.value), [2, 3]);
assert.equal(contexte.btnAjEq.disabled, true);
contexte.btnRetEq.onclick();
assert.match(requetes.at(-1).params, /equipeId=2&/);
assert.match(requetes.at(-1).params, /dernierMatch=2026-01-01&code=2&/);
donnees = donnees.filter(ligne => ligne.equipeId !== 2);
Object.assign(requetes.at(-1), {readyState: 4, status: 200, responseText: '1'}).onreadystatechange();
assert.equal(lectures, 3);
assert.deepEqual(Array.from(contexte.selRetEquipes.options, o => o.value), [3]);
contexte.btnAjEq.onclick();
Object.assign(requetes.at(-1), {readyState: 4, status: 500, responseText: 'Erreur'}).onreadystatechange();
assert.equal(erreurs.length, 1);
assert.equal(lectures, 4);
contexte.tableauEquipes(0, []);
assert.equal(contexte.btnRetEq.disabled, true);
assert.equal(contexte.selEquipes.options.length, 3);
// Les doublons préexistants restent visibles ; les menus gardent une seule équipe.
contexte.tableauEquipes(0, [donnees[0], donnees[0]]);
assert.equal(contexte.tabAct.children.length, 5);
assert.equal(contexte.selRetEquipes.options.length, 1);
console.log('Vérifications réussies : dates, expiration, tri, filtres, doublons, erreurs et rafraîchissement des deux opérations.');
