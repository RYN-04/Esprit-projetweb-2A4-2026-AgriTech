<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Models/CommandeMateriel.php';
require_once __DIR__ . '/../Models/NotificationMateriel.php';
require_once __DIR__ . '/MaterielController.php';
require_once __DIR__ . '/NotificationMaterielController.php';
require_once __DIR__ . '/SoldeController.php';

// SQL queries + validation + business rules of the shop (RM10–RM16):
// a farmer buys or reserves another farmer's material, the stock goes down in the same transaction
// as the order, and the owner is notified (new order, low stock, out of stock, cancellation).
// Prepared statements only. validate() returns [field => message] (empty array = valid).
class CommandeMaterielController
{
    public const TYPES = ['achat' => 'Achat', 'reservation' => 'Réservation'];
    // Reservation life cycle: en_cours (waiting for the seller) -> confirmee (accepted) -> terminee (returned),
    // or refusee (seller) / annulee (buyer or admin). Refused, cancelled and returned give the stock back. Achat = confirmee.
    public const STATUTS = [
        'en_cours'  => 'En attente',
        'confirmee' => 'Confirmée',
        'terminee'  => 'Terminée (rendu)',
        'refusee'   => 'Refusée',
        'annulee'   => 'Annulée',
    ];
    // Points of the buyer (RM29-RM31): achat = paye at once; reservation = bloque, then paye (returned) or rembourse
    public const PAIEMENTS = ['bloque' => 'Points bloqués', 'paye' => 'Payé', 'rembourse' => 'Remboursé'];
    // Reservations that still hold units of the stock
    public const STATUTS_ACTIFS = ['en_cours', 'confirmee'];
    public const RESERVATION_MAX_JOURS = 90; // RM14

    // Sortable columns of the admin list: URL key => SQL expression (never user input)
    private const SORT_COLUMNS = [
        'date'     => 'c.date_commande',
        'materiel' => 'm.nom',
        'acheteur' => 'a.nom',
        'montant'  => '(c.quantite * c.prix_unitaire)',
        'statut'   => 'c.statut',
    ];

    // ===============================================================
    // Validation (same rules as Views/materiel/materiel.js, form "commande")
    // ===============================================================

    // Last accepted reservation date (today + 90 days)
    public function dateReservationMax(): string
    {
        return (new DateTimeImmutable('today'))->modify('+' . self::RESERVATION_MAX_JOURS . ' days')->format('Y-m-d');
    }

    // $materiel = row of getMaterielById(). $data keys: type_commande, quantite, date_reservation (raw strings).
    // Key '_global' = the order is impossible whatever is typed (own item, unavailable).
    public function validate(array $materiel, int $idAcheteur, array $data): array
    {
        $mc = new MaterielController();
        $errors = [];

        // RM10: never your own material (any role), the seller's account must be active
        if ((int) $materiel['id_user'] === $idAcheteur) {
            return ['_global' => 'Vous ne pouvez pas commander votre propre matériel.'];
        }
        if (($materiel['statut_user'] ?? 'actif') !== 'actif' || !$mc->estDisponible($materiel)) {
            // RM13: out of stock, broken or under repair
            return ['_global' => "Ce matériel n'est pas disponible pour le moment."];
        }

        // RM11: the action must be allowed by the listing's mode
        $type = (string) ($data['type_commande'] ?? '');
        if (!array_key_exists($type, self::TYPES)) {
            $errors['type_commande'] = 'Choisissez « Acheter » ou « Réserver ».';
        } elseif ($type === 'achat' && !$mc->peutAcheter($materiel)) {
            $errors['type_commande'] = "Ce matériel n'est pas en vente : il peut seulement être réservé.";
        } elseif ($type === 'reservation' && !$mc->peutReserver($materiel)) {
            $errors['type_commande'] = 'Ce matériel ne peut pas être réservé : il est seulement en vente.';
        }

        // RM12: whole number between 1 and the current stock
        $stock = (int) $materiel['quantite'];
        if ($mc->parseEntier((string) ($data['quantite'] ?? ''), 1, $stock) === null) {
            $errors['quantite'] = 'La quantité doit être un nombre entier entre 1 et ' . $stock . ' (stock disponible).';
        }

        // RM29: the balance must cover the whole order (checked again, atomically, in passerCommande)
        if (!isset($errors['quantite'])) {
            $manque = round((float) $materiel['prix'] * (int) $data['quantite'] - ((new SoldeController())->getSolde($idAcheteur) ?? 0), 2);
            if ($manque > 0) {
                $errors['quantite'] = 'Solde insuffisant : il vous manque ' . number_format($manque, 2, ',', ' ') . ' points.';
            }
        }

        // RM14: reservation date between today and today + 90 days
        if ($type === 'reservation') {
            $date = (string) ($data['date_reservation'] ?? '');
            if ($date === '') {
                $errors['date_reservation'] = 'La date de réservation est obligatoire.';
            } elseif (!$mc->isValidDate($date)) {
                $errors['date_reservation'] = 'Date invalide.';
            } elseif ($date < date('Y-m-d')) {
                $errors['date_reservation'] = 'La date de réservation ne peut pas être dans le passé.';
            } elseif ($date > $this->dateReservationMax()) {
                $errors['date_reservation'] = 'La réservation est possible au maximum ' . self::RESERVATION_MAX_JOURS . ' jours à l\'avance.';
            }
        }
        return $errors;
    }

    // ===============================================================
    // Order (RM12, RM15) and cancellation (RM16)
    // ===============================================================

    // Places the order in ONE transaction: lock the accounts and the material row, check the stock again, lower it,
    // insert the order, move the points, notify the owner. $prixAffiche = unit price the buyer saw (null = not checked).
    // Returns 'ok', 'stock' (not enough left), 'prix' (changed meanwhile), 'solde' (too low), 'indisponible' or 'introuvable'.
    public function passerCommande(CommandeMateriel $commande, ?float $prixAffiche = null): string
    {
        $db = config::getConnexion();
        $solde = new SoldeController();
        $vendeur = $db->prepare('SELECT id_user FROM Materiel WHERE id_materiel = :id');
        $vendeur->execute(['id' => $commande->getIdMateriel()]);
        $idVendeur = (int) $vendeur->fetchColumn();
        $db->beginTransaction();
        try {
            $solde->verrouiller($commande->getIdUser(), $idVendeur);
            // FOR UPDATE: a second buyer waits here until this order is finished, so the stock can never go negative
            $query = $db->prepare('SELECT m.*, u.statut AS statut_user FROM Materiel m JOIN User u ON u.id_user = m.id_user
                                   WHERE m.id_materiel = :id FOR UPDATE');
            $query->execute(['id' => $commande->getIdMateriel()]);
            $materiel = $query->fetch();
            if (!$materiel) {
                $db->rollBack();
                return 'introuvable';
            }
            $mc = new MaterielController();
            $autorise = $commande->getTypeCommande() === 'achat' ? $mc->peutAcheter($materiel) : $mc->peutReserver($materiel);
            if (!$autorise || $materiel['statut_user'] !== 'actif' || (int) $materiel['id_user'] === $commande->getIdUser()) {
                $db->rollBack();
                return 'indisponible';
            }
            // The buyer pays the price they saw: if the seller just changed it, they must confirm again
            if ($prixAffiche !== null && abs($prixAffiche - (float) $materiel['prix']) >= 0.005) {
                $db->rollBack();
                return 'prix';
            }
            $ancien = (int) $materiel['quantite'];
            if ($commande->getQuantite() > $ancien) {
                $db->rollBack();
                return 'stock';
            }

            $update = $db->prepare('UPDATE Materiel SET quantite = quantite - :q WHERE id_materiel = :id AND quantite >= :q2');
            $update->execute(['q' => $commande->getQuantite(), 'q2' => $commande->getQuantite(), 'id' => $commande->getIdMateriel()]);
            if ($update->rowCount() === 0) {
                $db->rollBack();
                return 'stock';
            }

            // The price is copied from the listing at order time (never from the form)
            $commande->setPrixUnitaire((float) $materiel['prix']);
            $commande->setStatut($commande->getTypeCommande() === 'achat' ? 'confirmee' : 'en_cours');
            $estAchat = $commande->getTypeCommande() === 'achat';
            $total = round($commande->getPrixUnitaire() * $commande->getQuantite(), 2);
            $commission = $estAchat ? SoldeController::commission($total) : 0.0;
            $insert = $db->prepare('INSERT INTO CommandeMateriel (id_materiel, id_user, type_commande, quantite, prix_unitaire, date_reservation, statut, paiement, commission)
                                    VALUES (:materiel, :user, :type, :quantite, :prix, :date, :statut, :paiement, :commission)');
            $insert->execute([
                'materiel' => $commande->getIdMateriel(),
                'user'     => $commande->getIdUser(),
                'type'     => $commande->getTypeCommande(),
                'quantite' => $commande->getQuantite(),
                'prix'     => number_format($commande->getPrixUnitaire(), 2, '.', ''),
                'date'     => $commande->getTypeCommande() === 'reservation' ? $commande->getDateReservation() : null,
                'statut'   => $commande->getStatut(),
                'paiement'   => $estAchat ? 'paye' : 'bloque',
                'commission' => number_format($commission, 2, '.', ''),
            ]);
            $idCommande = (int) $db->lastInsertId();

            // RM29: the buyer pays now. Purchase: the seller receives the points at once; reservation: they are held.
            $objet = $commande->getQuantite() . ' × « ' . $materiel['nom'] . ' »';
            if (!$solde->mouvement($commande->getIdUser(), $estAchat ? 'achat' : 'reservation', -$total,
                ($estAchat ? 'Achat de ' : 'Réservation de ') . $objet, $idCommande)) {
                $db->rollBack();
                return 'solde';
            }
            if ($estAchat) {
                $this->payerVendeur($idCommande, (int) $materiel['id_user'], $total, $commission, 'Vente de ' . $objet);
            }

            // RM15: notifications for the owner
            $nouveau = $ancien - $commande->getQuantite();
            $owner = (int) $materiel['id_user'];
            $idMat = (int) $materiel['id_materiel'];
            $nom = $materiel['nom'];
            $notif = new NotificationMaterielController();
            if ($commande->getTypeCommande() === 'achat') {
                $texte = ' a acheté ' . $commande->getQuantite() . ' × « ' . $nom . ' ». Vous recevez ' . number_format($total - $commission, 2, ',', ' ') . ' points.';
            } else {
                $texte = ' demande à réserver ' . $commande->getQuantite() . ' × « ' . $nom . ' » pour le '
                       . date('d/m/Y', strtotime((string) $commande->getDateReservation())) . ' : acceptez ou refusez dans « Commandes reçues ».';
            }
            $notif->addNotification(new NotificationMateriel(null, $owner, $idMat, 'commande', $this->nomUtilisateur($commande->getIdUser()) . $texte));
            if ($nouveau === 0) {
                $notif->addNotification(new NotificationMateriel(null, $owner, $idMat, 'rupture',
                    'Rupture de stock : « ' . $nom . ' » n\'est plus disponible (0 en stock).'));
            } elseif ($nouveau <= (int) $materiel['seuil_alerte'] && $ancien > (int) $materiel['seuil_alerte']) {
                $notif->addNotification(new NotificationMateriel(null, $owner, $idMat, 'stock_bas',
                    'Stock bas : il reste ' . $nouveau . ' « ' . $nom . ' » (seuil d\'alerte : ' . (int) $materiel['seuil_alerte'] . ').'));
            }

            $db->commit();
            return 'ok';
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    // RM30: gives the points of an order to the seller, minus the commission. Inside the caller's transaction.
    private function payerVendeur(int $idCommande, int $idVendeur, float $total, float $commission, string $libelle): void
    {
        $libelle .= ' (commission ' . SoldeController::COMMISSION_POURCENT . ' % : ' . number_format($commission, 2, ',', ' ') . ')';
        if (!(new SoldeController())->mouvement($idVendeur, 'vente', $total - $commission, $libelle, $idCommande)) {
            throw new RuntimeException('Paiement du vendeur impossible (commande ' . $idCommande . ')');
        }
    }

    // RM31: gives the held points back to the buyer (refused or cancelled). Nothing to do for an order older than the balance.
    // Returns the number of points refunded. $commande = the row locked by the caller's transaction.
    private function rembourser(array $commande): float
    {
        if ($commande['paiement'] !== 'bloque') {
            return 0.0;
        }
        $total = round((float) $commande['prix_unitaire'] * (int) $commande['quantite'], 2);
        config::getConnexion()->prepare("UPDATE CommandeMateriel SET paiement = 'rembourse' WHERE id_commande = :id")
            ->execute(['id' => (int) $commande['id_commande']]);
        if (!(new SoldeController())->mouvement((int) $commande['id_user'], 'remboursement', $total,
            'Remboursement : ' . (int) $commande['quantite'] . ' × « ' . $commande['nom_materiel'] . ' »', (int) $commande['id_commande'])) {
            throw new RuntimeException('Remboursement impossible (commande ' . $commande['id_commande'] . ')');
        }
        return $total;
    }

    // Locks the buyer and the seller of an order before the order itself (same order as passerCommande)
    private function verrouillerComptes(int $idCommande): void
    {
        $query = config::getConnexion()->prepare('SELECT c.id_user, m.id_user AS id_vendeur FROM CommandeMateriel c
                                                  JOIN Materiel m ON m.id_materiel = c.id_materiel WHERE c.id_commande = :id');
        $query->execute(['id' => $idCommande]);
        $row = $query->fetch();
        if ($row) {
            (new SoldeController())->verrouiller((int) $row['id_user'], (int) $row['id_vendeur']);
        }
    }

    // RM16: the buyer can cancel a reservation while its date is not passed. One that the seller never answered can
    // be cancelled even later: otherwise the points of the buyer would stay blocked.
    public function peutAnnuler(array $commande): bool
    {
        return $commande['type_commande'] === 'reservation'
            && ($commande['statut'] === 'en_cours'
                || ($commande['statut'] === 'confirmee' && (string) $commande['date_reservation'] >= date('Y-m-d')));
    }

    // RM19: the seller answers a waiting reservation (accept only while the date is not passed)
    public function peutAccepter(array $commande): bool
    {
        return $commande['type_commande'] === 'reservation' && $commande['statut'] === 'en_cours'
            && (string) $commande['date_reservation'] >= date('Y-m-d');
    }

    public function peutRefuser(array $commande): bool
    {
        return $commande['type_commande'] === 'reservation' && $commande['statut'] === 'en_cours';
    }

    // RM20: an accepted reservation is marked « rendu » from its date on (the material came back)
    public function peutTerminer(array $commande): bool
    {
        return $commande['type_commande'] === 'reservation' && $commande['statut'] === 'confirmee'
            && (string) $commande['date_reservation'] <= date('Y-m-d');
    }

    // The seller ($idVendeur, owner of the material — in the SQL WHERE) answers a reservation:
    // 'accepter' -> confirmee; 'refuser' -> refusee + stock back; 'rendu' -> terminee + stock back. The buyer is notified.
    // Returns 'confirmee', 'refusee', 'terminee', 'introuvable' or 'impossible'.
    public function repondreReservation(int $idCommande, int $idVendeur, string $action): string
    {
        $cible = ['accepter' => 'confirmee', 'refuser' => 'refusee', 'rendu' => 'terminee'][$action] ?? null;
        if ($cible === null) {
            return 'impossible';
        }
        $db = config::getConnexion();
        $db->beginTransaction();
        try {
            $this->verrouillerComptes($idCommande);
            $query = $db->prepare('SELECT c.*, m.nom AS nom_materiel FROM CommandeMateriel c
                                   JOIN Materiel m ON m.id_materiel = c.id_materiel
                                   WHERE c.id_commande = :id AND m.id_user = :vendeur FOR UPDATE');
            $query->execute(['id' => $idCommande, 'vendeur' => $idVendeur]);
            $commande = $query->fetch();
            if (!$commande) {
                $db->rollBack();
                return 'introuvable';
            }
            $possible = ['confirmee' => $this->peutAccepter($commande), 'refusee' => $this->peutRefuser($commande),
                         'terminee' => $this->peutTerminer($commande)][$cible];
            if (!$possible) {
                $db->rollBack();
                return 'impossible';
            }

            $db->prepare('UPDATE CommandeMateriel SET statut = :statut WHERE id_commande = :id')
               ->execute(['statut' => $cible, 'id' => $idCommande]);
            if ($cible !== 'confirmee') {
                // refused or returned: the units are available again
                $db->prepare('UPDATE Materiel SET quantite = quantite + :q WHERE id_materiel = :id')
                   ->execute(['q' => (int) $commande['quantite'], 'id' => (int) $commande['id_materiel']]);
            }

            $vendeur = $this->nomUtilisateur($idVendeur);
            $objet = (int) $commande['quantite'] . ' × « ' . $commande['nom_materiel'] . ' »';
            $rembourse = $cible === 'refusee' ? $this->rembourser($commande) : 0.0;
            if ($cible === 'terminee' && $commande['paiement'] === 'bloque') {
                // RM30: the reservation is over, the held points go to the seller
                $total = round((float) $commande['prix_unitaire'] * (int) $commande['quantite'], 2);
                $commission = SoldeController::commission($total);
                $db->prepare("UPDATE CommandeMateriel SET paiement = 'paye', commission = :c WHERE id_commande = :id")
                   ->execute(['c' => number_format($commission, 2, '.', ''), 'id' => $idCommande]);
                $this->payerVendeur($idCommande, $idVendeur, $total, $commission, 'Réservation terminée : ' . $objet);
            }
            $messages = [
                'confirmee' => ['confirmation', $vendeur . ' a accepté votre réservation de ' . $objet . ' pour le ' . date('d/m/Y', strtotime((string) $commande['date_reservation'])) . '. Votre contrat PDF est disponible dans « Mes commandes ».'],
                'refusee'   => ['refus', $vendeur . ' a refusé votre réservation de ' . $objet . '.' . $this->texteRembourse($rembourse)],
                'terminee'  => ['retour', $vendeur . ' a marqué comme rendu le matériel réservé : ' . $objet . '. Réservation terminée.'],
            ];
            (new NotificationMaterielController())->addNotification(new NotificationMateriel(
                null, (int) $commande['id_user'], (int) $commande['id_materiel'], $messages[$cible][0], $messages[$cible][1]
            ));

            $db->commit();
            return $cible;
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    // $idAcheteur = the buyer cancelling their own reservation; null = admin (any reservation waiting or accepted).
    // Stock restored + owner notified (+ buyer notified when the admin cancels).
    // Returns 'annulee', 'introuvable' or 'impossible'.
    public function annulerReservation(int $idCommande, ?int $idAcheteur): string
    {
        $db = config::getConnexion();
        $db->beginTransaction();
        try {
            $this->verrouillerComptes($idCommande);
            $sql = 'SELECT c.*, m.nom AS nom_materiel, m.id_user AS id_proprietaire
                    FROM CommandeMateriel c JOIN Materiel m ON m.id_materiel = c.id_materiel
                    WHERE c.id_commande = :id';
            $params = ['id' => $idCommande];
            if ($idAcheteur !== null) {
                $sql .= ' AND c.id_user = :moi';
                $params['moi'] = $idAcheteur;
            }
            $query = $db->prepare($sql . ' FOR UPDATE');
            $query->execute($params);
            $commande = $query->fetch();
            if (!$commande) {
                $db->rollBack();
                return 'introuvable';
            }
            $possible = $idAcheteur === null
                ? $commande['type_commande'] === 'reservation' && in_array($commande['statut'], self::STATUTS_ACTIFS, true)
                : $this->peutAnnuler($commande);
            if (!$possible) {
                $db->rollBack();
                return 'impossible';
            }

            $db->prepare("UPDATE CommandeMateriel SET statut = 'annulee' WHERE id_commande = :id")->execute(['id' => $idCommande]);
            $db->prepare('UPDATE Materiel SET quantite = quantite + :q WHERE id_materiel = :id')
               ->execute(['q' => (int) $commande['quantite'], 'id' => (int) $commande['id_materiel']]);

            $rembourse = $this->rembourser($commande);
            $notif = new NotificationMaterielController();
            $qui = $idAcheteur === null ? "L'administrateur" : $this->nomUtilisateur((int) $commande['id_user']);
            $texte = ' a annulé la réservation de ' . (int) $commande['quantite'] . ' × « ' . $commande['nom_materiel'] . ' ». Le stock a été rendu.';
            $notif->addNotification(new NotificationMateriel(null, (int) $commande['id_proprietaire'], (int) $commande['id_materiel'], 'annulation', $qui . $texte));
            if ($idAcheteur === null) {
                $notif->addNotification(new NotificationMateriel(null, (int) $commande['id_user'], (int) $commande['id_materiel'], 'annulation',
                    "L'administrateur a annulé votre réservation de " . (int) $commande['quantite'] . ' × « ' . $commande['nom_materiel'] . ' ».' . $this->texteRembourse($rembourse)));
            }

            $db->commit();
            return 'annulee';
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    private function texteRembourse(float $points): string
    {
        return $points > 0 ? ' ' . number_format($points, 2, ',', ' ') . ' points vous ont été rendus.' : '';
    }

    private function nomUtilisateur(int $idUser): string
    {
        $query = config::getConnexion()->prepare('SELECT prenom, nom FROM User WHERE id_user = :id');
        $query->execute(['id' => $idUser]);
        $u = $query->fetch();
        return $u ? $u['prenom'] . ' ' . $u['nom'] : 'Un agriculteur';
    }

    // ===============================================================
    // Lists (JOIN Materiel + CategorieMateriel + User)
    // ===============================================================

    private const SELECT_LIST = 'SELECT c.id_commande, c.id_materiel, c.id_user, c.type_commande, c.quantite, c.prix_unitaire,
                       (c.quantite * c.prix_unitaire) AS montant, c.date_commande, c.date_reservation, c.statut, c.paiement, c.commission,
                       m.nom AS nom_materiel, m.id_user AS id_proprietaire, cat.nom_categorie,
                       a.prenom AS prenom_acheteur, a.nom AS nom_acheteur, a.email AS email_acheteur,
                       p.prenom AS prenom_proprietaire, p.nom AS nom_proprietaire, p.email AS email_proprietaire
                FROM CommandeMateriel c
                JOIN Materiel m ON m.id_materiel = c.id_materiel
                JOIN CategorieMateriel cat ON cat.id_categorie = m.id_categorie
                JOIN User a ON a.id_user = c.id_user
                JOIN User p ON p.id_user = m.id_user';

    // WHERE built from the filters (invalid values ignored). Keys: type, statut, q (material, buyer or owner name)
    private function buildWhere(array $where, array $params, array $filters): array
    {
        $type = (string) ($filters['type'] ?? '');
        if (array_key_exists($type, self::TYPES)) {
            $where[] = 'c.type_commande = :type';
            $params['type'] = $type;
        }
        $statut = (string) ($filters['statut'] ?? '');
        if (array_key_exists($statut, self::STATUTS)) {
            $where[] = 'c.statut = :statut';
            $params['statut'] = $statut;
        }
        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            $where[] = '(m.nom LIKE :q1 OR CONCAT(a.prenom, \' \', a.nom) LIKE :q2 OR CONCAT(p.prenom, \' \', p.nom) LIKE :q3)';
            $params['q1'] = $params['q2'] = $params['q3'] = '%' . addcslashes($q, '%_\\') . '%';
        }
        return [count($where) > 0 ? ' WHERE ' . implode(' AND ', $where) : '', $params];
    }

    private function run(array $where, array $params, array $filters, string $sort = '', string $dir = 'desc'): array
    {
        [$whereSql, $params] = $this->buildWhere($where, $params, $filters);
        $order = isset(self::SORT_COLUMNS[$sort])
            ? self::SORT_COLUMNS[$sort] . ' ' . ($dir === 'asc' ? 'ASC' : 'DESC') . ', c.id_commande DESC'
            : 'c.date_commande DESC, c.id_commande DESC';
        $query = config::getConnexion()->prepare(self::SELECT_LIST . $whereSql . ' ORDER BY ' . $order);
        $query->execute($params);
        return $query->fetchAll();
    }

    // One order with its material, buyer and seller (null if not found). The caller checks who may see it.
    public function getCommandeById(int $id): ?array
    {
        return $this->run(['c.id_commande = :id'], ['id' => $id], [])[0] ?? null;
    }

    // RM23: a contract exists for a purchase, and for a reservation once the seller has accepted it
    public function aContrat(array $commande): bool
    {
        return in_array($commande['statut'], ['confirmee', 'terminee'], true);
    }

    // RM25: contracts of a user, as buyer or seller (deleting the account would delete them)
    public function countContratsUtilisateur(int $idUser): int
    {
        $sql = "SELECT COUNT(*) FROM CommandeMateriel c JOIN Materiel m ON m.id_materiel = c.id_materiel
                WHERE (c.id_user = :acheteur OR m.id_user = :vendeur) AND c.statut IN ('confirmee', 'terminee')";
        $query = config::getConnexion()->prepare($sql);
        $query->execute(['acheteur' => $idUser, 'vendeur' => $idUser]);
        return (int) $query->fetchColumn();
    }

    // My purchases and reservations
    public function listAchats(int $idUser, array $filters = []): array
    {
        return $this->run(['c.id_user = :moi'], ['moi' => $idUser], $filters);
    }

    // Orders received on my materials
    public function listVentes(int $idUser, array $filters = []): array
    {
        return $this->run(['m.id_user = :moi'], ['moi' => $idUser], $filters);
    }

    // Admin: every order
    public function listAll(array $filters = [], string $sort = '', string $dir = 'desc'): array
    {
        return $this->run([], [], $filters, $sort, $dir);
    }

    // Counters. $idVendeur = null: whole shop (admin); otherwise orders received by this farmer.
    public function getStats(?int $idVendeur = null): array
    {
        $sql = "SELECT COALESCE(SUM(c.type_commande = 'achat' AND c.statut = 'confirmee'), 0) AS achats,
                       COALESCE(SUM(c.type_commande = 'reservation' AND c.statut IN ('en_cours', 'confirmee')), 0) AS reservations,
                       COALESCE(SUM(c.type_commande = 'reservation' AND c.statut = 'en_cours'), 0) AS a_traiter,
                       COALESCE(SUM(c.statut IN ('annulee', 'refusee')), 0) AS annulees,
                       COALESCE(SUM(CASE WHEN c.statut NOT IN ('annulee', 'refusee') THEN c.quantite * c.prix_unitaire END), 0) AS montant
                FROM CommandeMateriel c JOIN Materiel m ON m.id_materiel = c.id_materiel";
        $params = [];
        if ($idVendeur !== null) {
            $sql .= ' WHERE m.id_user = :moi';
            $params['moi'] = $idVendeur;
        }
        $query = config::getConnexion()->prepare($sql);
        $query->execute($params);
        $row = $query->fetch() ?: [];
        return [
            'achats'       => (int) ($row['achats'] ?? 0),
            'reservations' => (int) ($row['reservations'] ?? 0),
            'a_traiter'    => (int) ($row['a_traiter'] ?? 0),
            'annulees'     => (int) ($row['annulees'] ?? 0),
            'montant'      => (float) ($row['montant'] ?? 0),
        ];
    }
}
