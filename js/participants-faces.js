/**
 * js/participants-faces.js — GREFFE : type de cible modifiable sur chaque ligne de la page Participants d'IANSEO
 * (Partecipants/index.php), comme la classe : un clic sur la cellule ouvre une liste des types de cible autorisés
 * pour la division et la classe de l'archer (getTargets() d'IANSEO). Ajouté par menu.php du module quand l'option
 * est activée (page Paramètres) ; le fichier d'IANSEO n'est pas modifié. Enregistrement : participants-faces.php.
 */
(function () {
    'use strict';
    var me = document.currentScript, api = me && me.getAttribute('data-api');
    if (!api) return;
    // Colonnes du tableau d'IANSEO (RowNodes, Partecipants/Fun_index_edit.js), avec des valeurs de secours.
    function col(name, def) { return (window.RowNodes && typeof window.RowNodes[name] === 'number') ? window.RowNodes[name] : def; }
    var data = null, loading = null;

    function load() {
        if (data) return Promise.resolve(data);
        if (!loading) {
            loading = fetch(api + '?do=list', {credentials: 'same-origin'}).then(function (r) { return r.json(); })
                .then(function (d) { if (d.error) throw new Error(d.msg); data = d; return d; })
                .catch(function (e) { loading = null; throw e; });
        }
        return loading;
    }
    /** Texte brut d'un nom venu d'IANSEO (entités HTML décodées, jamais interprété comme HTML). */
    function plain(s) { return new DOMParser().parseFromString('<b>' + String(s) + '</b>', 'text/html').body.textContent; }
    function text(td) { return (td && td.textContent || '').trim(); }

    function open(td, tr) {
        // Une seule liste par cellule, posée dès le clic (le chargement de la liste est asynchrone).
        if (td.getAttribute('data-eng-open')) return;
        td.setAttribute('data-eng-open', '1');
        var id = tr.id.split('_')[2];
        var div = text(tr.cells[col('enDivision', 14)]), cls = text(tr.cells[col('enClass', 16)]);
        var current = text(td);   // nom affiché : la cellule ne contient que du texte à ce moment
        // Fin de l'édition : la cellule ne garde que le nom du type de cible (jamais le contenu de la liste).
        function finish(name) { td.textContent = name; td.removeAttribute('data-eng-open'); }
        load().then(function (d) {
            var list = (d.faces[div] || {})[cls];
            if (!list || !Object.keys(list).length) { td.title = 'Aucun type de cible prévu pour ' + div + ' ' + cls; finish(current); return; }
            var sel = document.createElement('select');
            Object.keys(list).forEach(function (k) {
                var o = document.createElement('option');
                o.value = k; o.textContent = plain(list[k]);
                if (o.textContent === current || (+k === ((d.entries[id] || {}).face))) o.selected = true;
                sel.appendChild(o);
            });
            var state = 'open';   // open → saving → done : un seul dénouement, quel que soit l'ordre des événements
            function cancel() { if (state !== 'open') return; state = 'done'; finish(current); }
            sel.addEventListener('keydown', function (ev) { if (ev.key === 'Escape') cancel(); });
            sel.addEventListener('blur', cancel);   // ignoré pendant l'enregistrement
            sel.addEventListener('change', function () {
                if (state !== 'open') return;
                state = 'saving';   // la liste n'est pas désactivée : désactiver un champ actif déclenche « blur »
                var body = new URLSearchParams({do: 'set', id: id, face: sel.value, eng_token: d.token});
                fetch(api, {method: 'POST', body: body, credentials: 'same-origin'}).then(function (r) { return r.json(); })
                    .then(function (r) {
                        if (r.error) throw new Error(r.msg);
                        if (d.entries[id]) d.entries[id].face = r.face;
                        state = 'done';
                        finish(plain(r.name));
                    })
                    .catch(function (e) { state = 'done'; finish(current); alert('Type de cible non enregistré : ' + e.message); });
            });
            td.textContent = '';
            td.appendChild(sel);
            sel.focus();
        }).catch(function (e) { finish(current); alert('Types de cible indisponibles : ' + e.message); });
    }

    function faceCell(ev) {
        var td = ev.target.closest && ev.target.closest('td');
        var tr = td && td.parentNode;
        if (!tr || !/^row_\d+_\d+$/.test(tr.id || '') || td.cellIndex !== col('enTargetface_name', 18)) return null;
        return [td, tr];
    }
    document.addEventListener('click', function (ev) { var c = faceCell(ev); if (c) open(c[0], c[1]); });
    // Le double-clic d'une ligne ouvre la fiche de l'archer : pas sur la cellule du type de cible.
    document.addEventListener('dblclick', function (ev) { if (faceCell(ev)) ev.stopPropagation(); }, true);
    var st = document.createElement('style');
    st.textContent = 'tr[id^="row_"] > td:nth-child(' + (col('enTargetface_name', 18) + 1) + '){cursor:pointer;text-decoration:underline dotted}';
    document.head.appendChild(st);
})();
