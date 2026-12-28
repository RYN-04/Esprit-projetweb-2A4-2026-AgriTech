// Carte, surface, météo et recommandation d'une mission. PHP refait tous les contrôles.
document.addEventListener('DOMContentLoaded', function () {
  var bloc = document.querySelector('.mission-champs');
  if (!bloc) { return; }
  var form = bloc.closest('form');
  var champ = function (nom) { return form.querySelector('[name="' + nom + '"]'); };
  var zone = champ('polygone');
  var meteo = bloc.querySelector('.meteo');
  var mesure = bloc.querySelector('.mesure');
  var reco = bloc.querySelector('.reco');
  var minParHa = { 'Surveillance': 1.5, 'Cartographie': 2.5, 'Pulvérisation': 6 };
  var points = [];
  try { points = JSON.parse(zone.value || '[]'); } catch (e) { points = []; }
  if (!Array.isArray(points)) { points = []; }

  function centre() {
    var s = points.reduce(function (a, p) { return [a[0] + p[0], a[1] + p[1]]; }, [0, 0]);
    return [s[0] / points.length, s[1] / points.length];
  }

  // Même formule que Services/ZoneGeo.php
  function surfaceHa() {
    if (points.length < 3) { return 0; }
    var mLat = 111320, mLng = 111320 * Math.cos(centre()[0] * Math.PI / 180), aire = 0;
    points.forEach(function (a, i) {
      var b = points[(i + 1) % points.length];
      aire += (a[1] * mLng) * (b[0] * mLat) - (b[1] * mLng) * (a[0] * mLat);
    });
    return Math.round(Math.abs(aire) / 2 / 100) / 100;
  }

  function appeler(params) {
    return fetch(bloc.dataset.api + '?' + new URLSearchParams(params), { credentials: 'same-origin' })
      .then(function (r) { if (!r.ok) { throw new Error(r.status); } return r.json(); });
  }

  var attente;
  function chargerMeteo() {
    clearTimeout(attente);
    meteo.textContent = '';
    meteo.className = 'meteo';
    var date = champ('date_mission').value;
    if (points.length < 3 || !date) { return; }
    attente = setTimeout(function () {
      var c = centre();
      meteo.textContent = 'Chargement de la météo…';
      appeler({ action: 'meteo', lat: c[0].toFixed(6), lng: c[1].toFixed(6), date: date, type: champ('type_mission').value })
        .then(function (d) {
          if (!d.meteo) { meteo.textContent = 'Météo indisponible (prévisions sur 15 jours seulement).'; return; }
          var classes = { 'Vol favorable': 'ok', 'Prudence': 'attention', 'Vol déconseillé': 'danger' };
          meteo.className = 'meteo ' + classes[d.meteo.avis];
          meteo.textContent = d.meteo.avis + ' — ' + d.meteo.resume;
        })
        .catch(function () { meteo.textContent = 'Météo indisponible.'; });
    }, 400);
  }

  var carte = null, calque = null;
  function dessiner() {
    zone.value = points.length ? JSON.stringify(points) : '';
    var ha = surfaceHa();
    mesure.textContent = points.length >= 3
      ? 'Surface : ' + ha.toFixed(2) + ' ha — durée estimée : ' + (Math.ceil(ha * minParHa[champ('type_mission').value]) + 5) + ' min' + (ha > 1000 ? ' — zone trop grande (1000 ha maximum) : zoomez avant de dessiner.' : '')
      : (points.length ? points.length + ' point(s) : il en faut au moins 3.' : '');
    if (calque) {
      calque.clearLayers();
      if (points.length >= 3) { L.polygon(points, { color: '#2E7D32' }).addTo(calque); }
      points.forEach(function (p) { L.circleMarker(p, { radius: 5, color: '#1B4332' }).addTo(calque); });
    }
    chargerMeteo();
  }

  var zoneCarte = bloc.querySelector('.carte');
  if (window.L) {
    carte = L.map(zoneCarte).setView([36.8, 10.18], 8); // Tunisie
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19, attribution: '&copy; contributeurs OpenStreetMap'
    }).addTo(carte);
    calque = L.layerGroup().addTo(carte);
    if (points.length) { carte.fitBounds(points, { maxZoom: 17 }); }
    carte.on('click', function (e) {
      if (points.length >= 50) { return; }
      points.push([+e.latlng.lat.toFixed(6), +e.latlng.lng.toFixed(6)]);
      dessiner();
    });
  } else {
    zoneCarte.textContent = 'Carte indisponible (connexion internet requise).';
  }

  bloc.querySelectorAll('[data-carte]').forEach(function (bouton) {
    bouton.addEventListener('click', function () {
      var action = bouton.dataset.carte;
      if (action === 'annuler') { points.pop(); dessiner(); }
      if (action === 'effacer') { points = []; dessiner(); }
      if (action === 'position' && carte && navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(function (p) {
          carte.setView([p.coords.latitude, p.coords.longitude], 16);
        });
      }
    });
  });

  bloc.querySelector('[data-recommander]').addEventListener('click', function () {
    var date = champ('date_mission').value;
    if (!date) { reco.textContent = "Choisissez d'abord la date."; return; }
    appeler({ action: 'reco', type: champ('type_mission').value, surface: surfaceHa(), date: date, id: bloc.dataset.mission })
      .then(function (d) {
        reco.textContent = d.drones.length ? '' : 'Aucun drone compatible et libre à cette date.';
        d.drones.forEach(function (drone, i) {
          var b = document.createElement('button');
          b.type = 'button';
          b.className = 'petit';
          b.textContent = (i === 0 ? '★ ' : '') + drone.nom_drone + ' (max ' + parseFloat(drone.surface_max_ha) + ' ha)';
          b.addEventListener('click', function () { champ('id_drone').value = drone.id_drone; });
          reco.appendChild(b);
        });
      })
      .catch(function () { reco.textContent = 'Recommandation indisponible.'; });
  });

  champ('date_mission').addEventListener('change', chargerMeteo);
  champ('type_mission').addEventListener('change', dessiner);

  // Contrôles de cohérence (après validation.js)
  form.addEventListener('submit', function (event) {
    var d = new Date();
    var aujourdhui = [d.getFullYear(), String(d.getMonth() + 1).padStart(2, '0'), String(d.getDate()).padStart(2, '0')].join('-');
    var date = champ('date_mission').value, statut = champ('statut') ? champ('statut').value : 'Planifiée';
    var erreurs = [];
    if (points.length > 0 && (points.length < 3 || surfaceHa() <= 0 || surfaceHa() > 1000)) {
      erreurs.push([mesure, 'Zone invalide : 3 points au minimum, 1000 ha au maximum.']);
    }
    if (date && statut === 'Planifiée' && date < aujourdhui) {
      erreurs.push([champ('date_mission'), 'Une mission planifiée ne peut pas être dans le passé.']);
    } else if (date && statut === 'En cours' && date !== aujourdhui) {
      erreurs.push([champ('statut'), 'Une mission ne peut être « En cours » que le jour même.']);
    } else if (date && statut === 'Terminée' && date > aujourdhui) {
      erreurs.push([champ('statut'), 'Une mission ne peut pas être « Terminée » avant sa date.']);
    }
    erreurs.forEach(function (e) { showFieldError(e[0], e[1]); });
    if (erreurs.length) { event.preventDefault(); }
  });

  dessiner();
});
