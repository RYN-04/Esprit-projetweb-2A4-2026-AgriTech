<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';

// Balance in points (RM27-RM32): 1 point = 1 TND. User.solde is always the sum of the user's MouvementSolde rows:
// it is only changed by mouvement(), inside the transaction of the top-up or of the order.
class SoldeController
{
    public const POINTS_PAR_EURO = 3;       // RM27: change the rate here
    public const COMMISSION_POURCENT = 5;   // RM30: kept by AgriTech when a seller is paid
    public const EURO_MIN = 5;
    public const EURO_MAX = 10000;

    public const TYPES = [
        'recharge'      => 'Recharge',
        'achat'         => 'Achat',
        'reservation'   => 'Réservation (points bloqués)',
        'remboursement' => 'Remboursement',
        'vente'         => 'Vente',
    ];

    public static function commission(float $montant): float
    {
        return round($montant * self::COMMISSION_POURCENT / 100, 2);
    }

    // Balance of a user; null if the migration was not imported yet
    public function getSolde(int $idUser): ?float
    {
        try {
            $query = config::getConnexion()->prepare('SELECT solde FROM User WHERE id_user = :id');
            $query->execute(['id' => $idUser]);
            return (float) $query->fetchColumn();
        } catch (PDOException $e) {
            error_log('AgriTech - solde : ' . $e->getMessage());
            return null;
        }
    }

    // Points of a buyer held by reservations that are not finished
    public function getBloque(int $idUser): float
    {
        $query = config::getConnexion()->prepare(
            "SELECT COALESCE(SUM(quantite * prix_unitaire), 0) FROM CommandeMateriel WHERE id_user = :id AND paiement = 'bloque'"
        );
        $query->execute(['id' => $idUser]);
        return (float) $query->fetchColumn();
    }

    // Locks the accounts of an order until the end of the transaction, always in the same order (no deadlock
    // between two farmers who buy from each other at the same time).
    public function verrouiller(int ...$idUsers): void
    {
        sort($idUsers);
        $query = config::getConnexion()->prepare('SELECT id_user FROM User WHERE id_user = :id FOR UPDATE');
        foreach (array_unique($idUsers) as $id) {
            $query->execute(['id' => $id]);
            $query->closeCursor();
        }
    }

    // Changes a balance and writes the line of the history. $montant < 0 = debit.
    // Returns false (nothing changed) if the balance is too low. Must run inside a transaction.
    public function mouvement(int $idUser, string $type, float $montant, string $libelle, ?int $idCommande = null, ?int $idRecharge = null): bool
    {
        $db = config::getConnexion();
        if (!$db->inTransaction()) {
            throw new LogicException('mouvement() doit être appelé dans une transaction');
        }
        $points = number_format($montant, 2, '.', '');
        // the condition is in the UPDATE: two orders at the same time can never make the balance negative
        $update = $db->prepare('UPDATE User SET solde = solde + :m WHERE id_user = :id AND solde + :m2 >= 0');
        $update->execute(['m' => $points, 'm2' => $points, 'id' => $idUser]);
        if ($update->rowCount() === 0) {
            return false;
        }
        $insert = $db->prepare('INSERT INTO MouvementSolde (id_user, id_commande, id_recharge, type, montant, solde_apres, libelle)
                                SELECT id_user, :commande, :recharge, :type, :montant, solde, :libelle FROM User WHERE id_user = :id');
        $insert->execute([
            'commande' => $idCommande,
            'recharge' => $idRecharge,
            'type'     => $type,
            'montant'  => $points,
            'libelle'  => mb_substr($libelle, 0, 255),
            'id'       => $idUser,
        ]);
        return true;
    }

    // ===============================================================
    // Top-ups (Stripe)
    // ===============================================================

    // Same rule as Views/materiel/materiel.js, form "recharge": whole number of euros. null = invalid.
    public function parseEuros(string $raw): ?int
    {
        return preg_match('/^\d{1,5}$/', $raw) === 1 && (int) $raw >= self::EURO_MIN && (int) $raw <= self::EURO_MAX ? (int) $raw : null;
    }

    public function creerRecharge(int $idUser, int $euros): int
    {
        $db = config::getConnexion();
        $db->prepare('INSERT INTO RechargeStripe (id_user, montant_eur, points) VALUES (:user, :eur, :points)')
           ->execute(['user' => $idUser, 'eur' => $euros, 'points' => $euros * self::POINTS_PAR_EURO]);
        return (int) $db->lastInsertId();
    }

    public function attacherSession(int $idRecharge, string $session): void
    {
        config::getConnexion()->prepare('UPDATE RechargeStripe SET session_stripe = :s WHERE id_recharge = :id')
            ->execute(['s' => $session, 'id' => $idRecharge]);
    }

    public function abandonner(int $idRecharge): void
    {
        config::getConnexion()->prepare("UPDATE RechargeStripe SET statut = 'abandonnee' WHERE id_recharge = :id AND statut = 'en_attente'")
            ->execute(['id' => $idRecharge]);
    }

    public function getRechargeBySession(string $session): ?array
    {
        $query = config::getConnexion()->prepare('SELECT * FROM RechargeStripe WHERE session_stripe = :s');
        $query->execute(['s' => $session]);
        return $query->fetch() ?: null;
    }

    // Applies the state of a Checkout Session READ FROM STRIPE (never from the browser). Can be called several times,
    // even at the same moment (return page + webhook): the points are credited only once (RM28).
    // Returns 'payee', 'en_attente', 'abandonnee', 'introuvable' or 'incoherente'.
    public function traiterSession(array $session): string
    {
        $db = config::getConnexion();
        $db->beginTransaction();
        try {
            $query = $db->prepare('SELECT * FROM RechargeStripe WHERE session_stripe = :s FOR UPDATE');
            $query->execute(['s' => (string) ($session['id'] ?? '')]);
            $recharge = $query->fetch();
            if (!$recharge) {
                $db->rollBack();
                return 'introuvable';
            }
            if ($recharge['statut'] === 'payee') {
                $db->rollBack();
                return 'payee';
            }
            if (($session['payment_status'] ?? '') !== 'paid') {
                $statut = ($session['status'] ?? '') === 'expired' ? 'abandonnee' : 'en_attente';
                $db->prepare('UPDATE RechargeStripe SET statut = :s WHERE id_recharge = :id')
                   ->execute(['s' => $statut, 'id' => (int) $recharge['id_recharge']]);
                $db->commit();
                return $statut;
            }
            $centimes = (int) round((float) $recharge['montant_eur'] * 100);
            if ((int) ($session['amount_total'] ?? -1) !== $centimes || ($session['currency'] ?? '') !== 'eur'
                || (string) ($session['client_reference_id'] ?? '') !== (string) $recharge['id_recharge']) {
                $db->rollBack();
                error_log('AgriTech - recharge ' . $recharge['id_recharge'] . ' : la session Stripe ne correspond pas');
                return 'incoherente';
            }
            $db->prepare("UPDATE RechargeStripe SET statut = 'payee', date_paiement = NOW() WHERE id_recharge = :id")
               ->execute(['id' => (int) $recharge['id_recharge']]);
            $libelle = 'Recharge par carte (' . number_format((float) $recharge['montant_eur'], 2, ',', ' ') . ' €)';
            if (!$this->mouvement((int) $recharge['id_user'], 'recharge', (float) $recharge['points'], $libelle, null, (int) $recharge['id_recharge'])) {
                throw new RuntimeException('Crédit impossible');
            }
            $db->commit();
            return 'payee';
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    // Asks Stripe about the unfinished top-ups of a user: a payment whose return page never opened
    // (browser closed, connection lost) is credited here. Returns the number of top-ups credited.
    public function verifierEnAttente(int $idUser, StripeController $stripe): int
    {
        if (!$stripe->estConfigure()) {
            return 0;
        }
        $query = config::getConnexion()->prepare("SELECT session_stripe FROM RechargeStripe
            WHERE id_user = :id AND statut = 'en_attente' AND session_stripe IS NOT NULL ORDER BY id_recharge DESC LIMIT 5");
        $query->execute(['id' => $idUser]);
        $payees = 0;
        foreach ($query->fetchAll(PDO::FETCH_COLUMN) as $session) {
            try {
                $payees += $this->traiterSession($stripe->lireSession($session)) === 'payee' ? 1 : 0;
            } catch (RuntimeException $e) {
                error_log('AgriTech - Stripe : ' . $e->getMessage());
                break; // Stripe does not answer: try again at the next visit
            }
        }
        return $payees;
    }

    public function countEnAttente(int $idUser): int
    {
        $query = config::getConnexion()->prepare("SELECT COUNT(*) FROM RechargeStripe WHERE id_user = :id AND statut = 'en_attente' AND session_stripe IS NOT NULL");
        $query->execute(['id' => $idUser]);
        return (int) $query->fetchColumn();
    }

    // ===============================================================
    // Lists
    // ===============================================================

    // History, latest first. $idUser = null: everybody (admin). Filters: type, q (user name / email or label).
    public function listMouvements(?int $idUser, array $filters = [], int $limit = 200): array
    {
        $where = [];
        $params = [];
        if ($idUser !== null) {
            $where[] = 's.id_user = :moi';
            $params['moi'] = $idUser;
        }
        $type = (string) ($filters['type'] ?? '');
        if (array_key_exists($type, self::TYPES)) {
            $where[] = 's.type = :type';
            $params['type'] = $type;
        }
        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            $where[] = "(s.libelle LIKE :q1 OR u.email LIKE :q2 OR CONCAT(u.prenom, ' ', u.nom) LIKE :q3)";
            $params['q1'] = $params['q2'] = $params['q3'] = '%' . addcslashes($q, '%_\\') . '%';
        }
        $sql = 'SELECT s.*, u.prenom, u.nom, u.email FROM MouvementSolde s JOIN User u ON u.id_user = s.id_user'
             . (count($where) > 0 ? ' WHERE ' . implode(' AND ', $where) : '')
             . ' ORDER BY s.date_mouvement DESC, s.id_mouvement DESC LIMIT ' . max(1, min($limit, 500));
        $query = config::getConnexion()->prepare($sql);
        $query->execute($params);
        return $query->fetchAll();
    }

    // Admin counters
    public function getStats(): array
    {
        $row = config::getConnexion()->query("SELECT
            (SELECT COALESCE(SUM(montant_eur), 0) FROM RechargeStripe WHERE statut = 'payee') AS euros,
            (SELECT COALESCE(SUM(solde), 0) FROM User) AS soldes,
            (SELECT COALESCE(SUM(quantite * prix_unitaire), 0) FROM CommandeMateriel WHERE paiement = 'bloque') AS bloques,
            (SELECT COALESCE(SUM(commission), 0) FROM CommandeMateriel) AS commissions")->fetch();
        return array_map('floatval', $row);
    }

    // RM32: an account with points, a history or a reservation holding points cannot be deleted (archive it)
    public function aDesPoints(int $idUser): bool
    {
        $query = config::getConnexion()->prepare("SELECT EXISTS (SELECT 1 FROM MouvementSolde WHERE id_user = :a)
            OR EXISTS (SELECT 1 FROM CommandeMateriel c JOIN Materiel m ON m.id_materiel = c.id_materiel
                       WHERE c.paiement = 'bloque' AND (c.id_user = :b OR m.id_user = :c))");
        $query->execute(['a' => $idUser, 'b' => $idUser, 'c' => $idUser]);
        return (bool) $query->fetchColumn();
    }
}
