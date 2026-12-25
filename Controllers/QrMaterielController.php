<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/MaterielController.php';
require_once __DIR__ . '/CommandeMaterielController.php';

// QR codes of the shop (RM21-RM24): secret code of each material and each deal, text stored in the QR code,
// verification of a scanned text (real, changed since, cancelled or fake).
//
// Each material / deal has a random code (Materiel.code_qr, CommandeMateriel.code_qr) that cannot be guessed.
// The QR code holds this code AND the details: a real code copied with other details is detected too.
class QrMaterielController
{
    public const TITRE_MATERIEL = 'AgriTech - Matériel';
    public const TITRE_CONTRAT = 'AgriTech - Contrat';
    public const CONTENU_MAX = 3000;

    // 32 characters without I, L, O, U (easy to confuse when typed by hand): 16 characters = 80 random bits
    private const ALPHABET = '0123456789ABCDEFGHJKMNPQRSTVWXYZ';
    private const LONGUEUR = 16;

    // Contract details that can never change after the deal: a difference means the QR code was forged.
    // (names of people and materials can be edited later: a difference is only reported)
    private const CONTRAT_FIXES = ['Contrat', 'Type', 'Quantité', 'Prix unitaire', 'Montant', 'Date', 'Réservé pour le'];

    // ===============================================================
    // Codes
    // ===============================================================

    public function getCodeMateriel(int $idMateriel): ?string
    {
        return $this->codePour(
            'SELECT code_qr FROM Materiel WHERE id_materiel = :id',
            'UPDATE Materiel SET code_qr = :code WHERE id_materiel = :id AND code_qr IS NULL',
            $idMateriel
        );
    }

    public function getCodeCommande(int $idCommande): ?string
    {
        return $this->codePour(
            'SELECT code_qr FROM CommandeMateriel WHERE id_commande = :id',
            'UPDATE CommandeMateriel SET code_qr = :code WHERE id_commande = :id AND code_qr IS NULL',
            $idCommande
        );
    }

    // The code is created the first time it is needed, so rows older than this feature get one too.
    // "AND code_qr IS NULL" + re-read: two simultaneous requests end up with the same code.
    // null = row not found, or migration_qr_contrats.sql not imported yet.
    private function codePour(string $select, string $update, int $id): ?string
    {
        try {
            $db = config::getConnexion();
            $query = $db->prepare($select);
            $query->execute(['id' => $id]);
            $code = $query->fetchColumn();
            if ($code === null) {
                $db->prepare($update)->execute(['code' => $this->nouveauCode(), 'id' => $id]);
                $query->execute(['id' => $id]);
                $code = $query->fetchColumn();
            }
            return is_string($code) ? $code : null;
        } catch (PDOException $e) {
            error_log('AgriTech - code QR : ' . $e->getMessage());
            return null;
        }
    }

    private function nouveauCode(): string
    {
        $code = '';
        for ($i = 0; $i < self::LONGUEUR; $i++) {
            $code .= self::ALPHABET[random_int(0, 31)];
        }
        return $code;
    }

    // ABCD1234EFGH5678 -> ABCD-1234-EFGH-5678
    public function formatCode(string $code): string
    {
        return implode('-', str_split($code, 4));
    }

    // Typed or scanned code -> 16 characters, null if it does not look like a code
    private function normaliserCode(string $code): ?string
    {
        $code = strtoupper((string) preg_replace('/[\s\-]+/', '', $code));
        return preg_match('/^[' . self::ALPHABET . ']{' . self::LONGUEUR . '}$/', $code) === 1 ? $code : null;
    }

    // ===============================================================
    // Text of the QR codes (readable with any phone)
    // ===============================================================

    // $m = row of MaterielController::getMaterielById(). null: no code available.
    public function texteMateriel(array $m): ?string
    {
        $code = $this->getCodeMateriel((int) $m['id_materiel']);
        return $code === null ? null : $this->texte(self::TITRE_MATERIEL, $code, $this->detailsMateriel($m));
    }

    // $c = row of CommandeMaterielController::getCommandeById()
    public function texteContrat(array $c): ?string
    {
        $code = $this->getCodeCommande((int) $c['id_commande']);
        return $code === null ? null : $this->texte(self::TITRE_CONTRAT, $code, $this->detailsContrat($c));
    }

    // The stock is not included: it changes with every order
    public function detailsMateriel(array $m): array
    {
        return array_map([$this, 'nettoyer'], [
            'Matériel'  => $m['nom'],
            'Catégorie' => $m['nom_categorie'],
            'État'      => $m['etat'],
            'Prix'      => $this->prix($m['prix']),
            'Mode'      => MaterielController::MODES[$m['mode_offre']] ?? $m['mode_offre'],
            'Acquis le' => date('d/m/Y', strtotime($m['date_acquisition'])),
            'Vendeur'   => $m['prenom_user'] . ' ' . $m['nom_user'],
        ]);
    }

    public function detailsContrat(array $c): array
    {
        $details = [
            'Contrat'       => $this->numeroContrat((int) $c['id_commande']),
            'Type'          => CommandeMaterielController::TYPES[$c['type_commande']],
            'Matériel'      => $c['nom_materiel'],
            'Quantité'      => (string) (int) $c['quantite'],
            'Prix unitaire' => $this->prix($c['prix_unitaire']),
            'Montant'       => $this->prix($c['montant']),
            'Vendeur'       => $c['prenom_proprietaire'] . ' ' . $c['nom_proprietaire'],
            'Acheteur'      => $c['prenom_acheteur'] . ' ' . $c['nom_acheteur'],
            'Date'          => date('d/m/Y', strtotime($c['date_commande'])),
        ];
        if ($c['date_reservation'] !== null) {
            $details['Réservé pour le'] = date('d/m/Y', strtotime($c['date_reservation']));
        }
        return array_map([$this, 'nettoyer'], $details);
    }

    public function numeroContrat(int $idCommande): string
    {
        return 'CT-' . str_pad((string) $idCommande, 6, '0', STR_PAD_LEFT);
    }

    private function prix($value): string
    {
        return number_format((float) $value, 2, ',', ' ') . ' TND';
    }

    // One line per detail: no line break inside a value, and a length that keeps the QR code easy to scan
    private function nettoyer(string $value): string
    {
        return trim(mb_substr(trim((string) preg_replace('/\s+/u', ' ', $value)), 0, 80));
    }

    private function texte(string $titre, string $code, array $details): string
    {
        $lignes = [$titre, 'Code : ' . $this->formatCode($code)];
        foreach ($details as $label => $value) {
            $lignes[] = $label . ' : ' . $value;
        }
        return implode("\n", $lignes);
    }

    // Reads the text of a QR code: ['titre', 'code' (null if missing), 'details' [label => value]]
    private function lire(string $contenu): array
    {
        $lignes = preg_split('/\R/u', trim($contenu)) ?: [];
        $titre = trim((string) array_shift($lignes));
        $details = [];
        foreach ($lignes as $ligne) {
            [$label, $value] = array_pad(explode(' : ', $ligne, 2), 2, '');
            $label = trim($label);
            // a repeated line is kept under another name, so that it is reported as a difference
            $details[isset($details[$label]) ? $label . ' (en double)' : $label] = trim($value);
        }
        $code = $this->normaliserCode($details['Code'] ?? '');
        unset($details['Code']);
        return ['titre' => $titre, 'code' => $code, 'details' => $details];
    }

    // ===============================================================
    // Verification
    // ===============================================================

    // Same rules as Views/materiel/qr.js. '' = valid.
    public function validateContenu(string $contenu): string
    {
        if ($contenu === '') {
            return 'Scannez un QR code, choisissez une image ou saisissez un code.';
        }
        if (mb_strlen($contenu) > self::CONTENU_MAX) {
            return 'Ce contenu est trop long pour être un QR code AgriTech.';
        }
        return '';
    }

    // $contenu = full text of a scanned QR code, or only the code typed by hand.
    // Returns: statut  'valide' | 'attention' (real, but details differ from the database) | 'expire' (cancelled deal) | 'faux'
    //          titre, message, type ('materiel' | 'contrat' | null), id,
    //          details (always the OFFICIAL values of the database), differences [label => [qr, official]]
    public function verifier(string $contenu): array
    {
        $codeSeul = $this->normaliserCode($contenu);
        if ($codeSeul !== null) {
            $lu = ['titre' => null, 'code' => $codeSeul, 'details' => null];
        } else {
            $lu = $this->lire($contenu);
            if ($lu['code'] === null || !in_array($lu['titre'], [self::TITRE_MATERIEL, self::TITRE_CONTRAT], true)) {
                return $this->resultat('faux', 'QR code non reconnu', "Ce QR code n'a pas été créé par AgriTech.");
            }
        }

        if ($lu['titre'] !== self::TITRE_CONTRAT) {
            $id = $this->chercher('SELECT id_materiel FROM Materiel WHERE code_qr = :code', $lu['code']);
            $materiel = $id === null ? null : (new MaterielController())->getMaterielById($id);
            if ($materiel !== null) {
                return $this->verifierMateriel($materiel, $lu['details']);
            }
        }
        if ($lu['titre'] !== self::TITRE_MATERIEL) {
            $id = $this->chercher('SELECT id_commande FROM CommandeMateriel WHERE code_qr = :code', $lu['code']);
            $commande = $id === null ? null : (new CommandeMaterielController())->getCommandeById($id);
            if ($commande !== null) {
                return $this->verifierContrat($commande, $lu['details']);
            }
        }
        return $this->resultat('faux', 'QR code non valide',
            "Ce code n'existe pas dans AgriTech : le QR code est faux, ou l'annonce a été supprimée. Ne vous y fiez pas.");
    }

    private function verifierMateriel(array $m, ?array $lus): array
    {
        $details = $this->detailsMateriel($m);
        $differences = $this->comparer($details, $lus);
        $id = (int) $m['id_materiel'];
        if ((int) $m['archive'] === 1) {
            return $this->resultat('expire', 'Matériel retiré', "Ce matériel existe, mais son annonce est archivée : il n'est plus proposé dans la boutique.", 'materiel', $id, $details, $differences);
        }
        if ($m['statut_user'] !== 'actif') {
            return $this->resultat('expire', 'Matériel retiré', "Ce matériel existe, mais le compte du vendeur est désactivé : il n'est plus proposé.", 'materiel', $id, $details);
        }
        if (count($differences) > 0) {
            return $this->resultat('attention', 'Matériel authentique, mais informations différentes',
                "Le code est vrai, mais le QR code ne contient pas les mêmes informations qu'AgriTech : l'annonce a été modifiée depuis, ou le QR code a été falsifié. Seules les informations officielles ci-dessous comptent.",
                'materiel', $id, $details, $differences);
        }
        return $this->resultat('valide', 'Matériel valide', 'Ce matériel est bien enregistré dans AgriTech. Vérifiez que les informations ci-dessous correspondent au matériel devant vous.', 'materiel', $id, $details);
    }

    private function verifierContrat(array $c, ?array $lus): array
    {
        $cc = new CommandeMaterielController();
        $details = $this->detailsContrat($c);
        $differences = $this->comparer($details, $lus);
        $id = (int) $c['id_commande'];
        $ajouts = array_diff_key($lus ?? [], $details); // lines that AgriTech never writes
        if (count($ajouts) > 0 || count(array_intersect(array_keys($differences), self::CONTRAT_FIXES)) > 0) {
            return $this->resultat('faux', 'Contrat falsifié', "Le code existe, mais les informations du QR code ont été modifiées. Ne vous fiez pas à ce contrat : voici les informations officielles.", 'contrat', $id, $details, $differences);
        }
        $details['Statut'] = CommandeMaterielController::STATUTS[$c['statut']];
        if (!$cc->aContrat($c)) {
            return $this->resultat('expire', 'Contrat non valable', 'Cette transaction existe, mais elle est « ' . mb_strtolower($details['Statut']) . " » : le contrat n'a aucune valeur.", 'contrat', $id, $details, $differences);
        }
        if (count($differences) > 0) {
            return $this->resultat('attention', 'Contrat authentique, mais noms différents',
                "La transaction est vraie, mais un nom a changé dans AgriTech depuis la création du contrat, ou le QR code a été falsifié. Seules les informations officielles ci-dessous comptent.",
                'contrat', $id, $details, $differences);
        }
        $message = $c['statut'] === 'terminee'
            ? 'Cette réservation a bien eu lieu et elle est terminée : le matériel a été rendu au vendeur.'
            : 'Cette transaction est bien enregistrée et confirmée dans AgriTech. Vérifiez que les informations ci-dessous sont celles du contrat.';
        return $this->resultat('valide', 'Contrat valide', $message, 'contrat', $id, $details);
    }

    // [label => [value in the QR code, official value]]. $lus = null: code typed by hand, nothing to compare.
    private function comparer(array $officiels, ?array $lus): array
    {
        if ($lus === null) {
            return [];
        }
        $differences = [];
        foreach ($officiels + $lus as $label => $value) {
            $qr = $lus[$label] ?? '';
            $officiel = $officiels[$label] ?? '';
            if ($qr !== $officiel) {
                $differences[$label] = [$qr, $officiel];
            }
        }
        return $differences;
    }

    private function chercher(string $sql, string $code): ?int
    {
        try {
            $query = config::getConnexion()->prepare($sql);
            $query->execute(['code' => $code]);
            $id = $query->fetchColumn();
            return $id === false ? null : (int) $id;
        } catch (PDOException $e) {
            error_log('AgriTech - vérification QR : ' . $e->getMessage());
            return null;
        }
    }

    private function resultat(string $statut, string $titre, string $message, ?string $type = null, ?int $id = null, array $details = [], array $differences = []): array
    {
        return ['statut' => $statut, 'titre' => $titre, 'message' => $message, 'type' => $type, 'id' => $id, 'details' => $details, 'differences' => $differences];
    }
}
