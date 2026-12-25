# Stripe : recharger le solde en points

Chaque utilisateur a un solde en points (**1 point = 1 TND**). Il le recharge par carte sur la page de paiement de Stripe (**1 € = 3 points**), puis l'utilise pour acheter et réserver du matériel. Stripe est utilisé **en mode test** : aucun vrai paiement n'est possible, et l'application refuse une clé réelle (`sk_live_…`).

## 1. Installation

**Chaque membre** : rien à configurer pour Stripe, la clé de test de l'équipe est déjà dans `stripe.php`. Base de données déjà installée → importer `migration_solde.sql` (après `migration_qr_contrats.sql`). Nouvelle base → `schema.sql` puis `seed.sql` suffisent.

**Une seule personne, une seule fois** :

1. Créer un compte gratuit sur https://dashboard.stripe.com/register, réservé à ce projet, et rester en mode test (ou « sandbox »).
2. Ouvrir https://dashboard.stripe.com/test/apikeys et copier la clé secrète (« Secret key », `sk_test_…`).
3. La coller dans `stripe.php` (à la racine du projet), puis commit et push :

```php
'secret_key'     => 'sk_test_...',
```

> ⚠️ Le dépôt est **public** : tout le monde peut lire cette clé, et donc voir les paiements de test du compte (avec les emails utilisés). Aucun vrai argent n'est en jeu avec une clé de test. **Ne mettez jamais une clé réelle (`sk_live_…`)** ni le secret `whsec_…` d'un vrai site dans ce fichier. En cas d'abus, créez une nouvelle clé dans le tableau de bord Stripe et remplacez l'ancienne.

Pour utiliser sa propre clé, un membre peut créer `stripe.local.php` avec le même contenu : il est prioritaire et ignoré par Git.

Sans clé, le site marche normalement ; seule la recharge affiche « pas encore configuré ».

## 2. Tester un paiement

1. Se connecter → **Matériel agricole** → **Mon solde** → choisir un montant → **Payer avec Stripe**.
2. Sur la page de Stripe, utiliser une carte de test de la [liste officielle](https://docs.stripe.com/testing) (par exemple la carte Visa qui réussit toujours), une date d'expiration future et un code à 3 chiffres quelconque.
3. Retour automatique sur **Mon solde** : « Paiement confirmé », les points sont ajoutés.

## 3. Règles

| Moment | Points de l'acheteur | Points du vendeur |
|---|---|---|
| Achat | débités tout de suite | reçus tout de suite, moins 5 % de commission |
| Réservation envoyée ou acceptée | **bloqués** | rien |
| Réservation refusée ou annulée | rendus en entier | rien |
| Matériel marqué « Rendu » | dépensés | reçus, moins 5 % de commission |

- Les commandes passées avant cette mise à jour ne débitent et ne remboursent rien.
- Les points ne sont pas convertibles en argent.
- Taux, commission, montants minimum et maximum : constantes en haut de `Controllers/SoldeController.php`.
- Un compte qui a des points ou un historique ne peut pas être supprimé : l'admin l'archive.

## 4. Comment ça marche

```text
Mon solde ──> recharge.php ──> Stripe (page de paiement) ──> recharge_retour.php ──> Mon solde
                   │                                               │
            recharge « en_attente »            relit le paiement chez Stripe, puis crédite UNE fois
```

- `Controllers/StripeController.php` : appels à l'API Stripe (cURL, sans bibliothèque).
- `Controllers/SoldeController.php` : solde, recharges, historique. `User.solde` est toujours égal à la somme de `MouvementSolde`.
- L'adresse de retour ne prouve rien : le montant, la monnaie et l'état « payé » sont relus auprès de Stripe.
- Si l'utilisateur ferme son navigateur après avoir payé, la recharge est vérifiée et créditée à sa prochaine visite de **Mon solde**.

## 5. Webhook (facultatif en local, conseillé en ligne)

Stripe peut prévenir directement le serveur, même si l'utilisateur ne revient jamais. En ligne : créer dans le tableau de bord un webhook vers `https://<site>/Views/materiel/stripe_webhook.php` avec les événements `checkout.session.completed`, `checkout.session.async_payment_succeeded` et `checkout.session.expired`, puis copier son secret `whsec_…` dans `webhook_secret` du fichier `stripe.local.php` du serveur (pas dans `stripe.php`, qui est public).

En local, avec la [Stripe CLI](https://docs.stripe.com/stripe-cli) (elle affiche le secret `whsec_…`) :

```bash
stripe listen --forward-to localhost/web/AgriTech/Views/materiel/stripe_webhook.php
```
