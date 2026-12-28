# Module Drones — règles métier et tests

Installation : base neuve → `schema.sql` ; base existante → `migration_drone_avance.sql` (une seule fois).
PHP 8.1 minimum, extensions `curl` (ou `openssl`) et `mbstring`. Internet requis pour la carte, la météo et les graphiques.

## Règles métier
| Code | Règle |
|---|---|
| RD1 | Nom de drone unique ; un drone qui a des missions ne peut pas être supprimé |
| RD2 | Un drone fait au plus une mission non annulée par jour |
| RD3 | Planifiée : date aujourd'hui ou future ; En cours : aujourd'hui ; Terminée : date passée ou aujourd'hui |
| RD4 | Agriculteur : Planifiée → En cours / Terminée / Annulée ; En cours → Terminée / Annulée ; Terminée et Annulée sont définitives |
| RD5 | Drone en maintenance ou hors service : pas de mission active |
| RD6 | Le type de mission et la surface doivent respecter les capacités du drone |
| RD7 | Au seuil de missions terminées, le drone passe « En maintenance » ; l'admin clique « Réviser » |
| RD8 | Surface, durée et météo sont calculées par le serveur (estimations) |
| RD9 | Un traitement par mission terminée liée à une plante (les règles RP du module Plantes s'appliquent) |

Météo : [Open-Meteo](https://open-meteo.com) (gratuit pour un usage non commercial), 15 jours. Vol déconseillé si vent > 30 km/h
(19 en pulvérisation), rafales > 45 km/h, pluie > 60 % ou température extrême. L'avis n'empêche pas l'enregistrement.

## À tester sur la machine de validation
- [ ] Carte : dessiner une parcelle, surface et durée affichées
- [ ] Météo : mission dans les 15 jours avec une zone dessinée
- [ ] Deux missions, même drone, même jour : la seconde est refusée
- [ ] Recommandation, calendrier, statistiques, PDF, vérification du code
- [ ] Mission terminée avec plante → « Signaler un problème » → traitement dans Plantes

## Fiche drone
Photo (JPG, PNG, WebP, 2 Mo max, dans `Views/uploads/drones/`), type d'usage (fiche et filtre ; les missions autorisées
restent fixées par « Types de mission »), description, page « Notre flotte » et compteurs.
Base existante : importer `migration_drone_fiche.sql` une fois. Démonstration (Falcon 1 à 4) : `seed.sql`.
