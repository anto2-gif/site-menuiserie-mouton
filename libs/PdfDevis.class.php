<?php

/**
 * Génération du devis au format PDF.
 *
 * S'appuie sur la bibliothèque FPDF (libs/fpdf/fpdf.php), embarquée dans le
 * projet : aucune installation Composer n'est nécessaire sur l'hébergement.
 *
 * FPDF écrit les polices cœur en WinAnsi : le texte est donc converti de
 * UTF-8 vers CP1252 avant d'être dessiné (accents et symbole € corrects).
 *
 * Utilisation :
 *   require_once Chemins::LIBS . 'PdfDevis.class.php';
 *   (new PdfDevis($demande))->envoyer();
 */
require_once __DIR__ . '/fpdf/fpdf.php';

class PdfDevis extends FPDF
{
    /** Couleur anthracite de la charte */
    private const ANTHRACITE = [44, 43, 40];

    /** Couleur chêne de la charte */
    private const CHENE = [200, 169, 110];

    /** Demande de devis (ligne de la table devis) */
    private object $demande;

    /** Numéro lisible du devis, ex. D-0007 */
    private string $numero;

    /** Lignes du panier, normalisées : nom, quantite, prixUnitaire, total */
    private array $lignes = [];

    /** Total indicatif */
    private float $total = 0.0;

    public function __construct(object $demande)
    {
        parent::__construct('P', 'mm', 'A4');

        $this->demande = $demande;
        $this->numero  = 'D-' . str_pad((string) ($demande->id ?? 0), 4, '0', STR_PAD_LEFT);

        $this->SetMargins(15, 15, 15);
        $this->SetAutoPageBreak(true, 24);
        $this->preparerLignes();

        $this->AddPage();
        $this->entete();
        $this->coordonnees();
        $this->projet();
        $this->tableau();
        $this->mentions();
    }

    #region Préparation des données

    /**
     * Convertit le panier JSON en lignes prêtes à afficher.
     */
    private function preparerLignes(): void
    {
        $items = json_decode((string) ($this->demande->panier_json ?? '[]'), true);

        foreach (is_array($items) ? $items : [] as $item) {
            $nom      = trim((string) ($item['name'] ?? ''));
            $quantite = max(1, (int) ($item['qty'] ?? 1));
            $prix     = $this->prixEnNombre((string) ($item['prix_num'] ?? $item['prix'] ?? ''));

            // Anciennes demandes : le panier ne stockait que l'identifiant,
            // le prix est alors relu dans le catalogue.
            if ($prix <= 0 && !empty($item['id'])) {
                $produit = GestionBoutique::getProduitById((int) $item['id']);
                if (is_array($produit)) {
                    $prix = (float) ($produit['prix_num'] ?? 0);
                }
            }

            if ($nom === '' || $prix <= 0) {
                if ($nom !== '') {
                    $this->lignes[] = ['nom' => $nom, 'quantite' => $quantite, 'prix' => 0.0, 'total' => 0.0];
                }
                continue;
            }

            $this->lignes[] = [
                'nom'      => $nom,
                'quantite' => $quantite,
                'prix'     => $prix,
                'total'    => $prix * $quantite,
            ];
            $this->total += $prix * $quantite;
        }
    }

    /**
     * Extrait un nombre d'une chaîne du type « 650 € » ou « 1 200,50 € ».
     */
    private function prixEnNombre(string $valeur): float
    {
        $nettoye = str_replace([' ', "\u{00A0}", '€', 'EUR'], '', $valeur);
        $nettoye = str_replace(',', '.', $nettoye);
        $nettoye = preg_replace('/[^0-9.]/', '', $nettoye) ?? '';

        return $nettoye === '' ? 0.0 : (float) $nettoye;
    }

    /**
     * Traduit une chaîne UTF-8 pour les polices WinAnsi de FPDF.
     */
    private function t(string $texte): string
    {
        // Les polices cœur de FPDF sont en WinAnsi : les caractères qui n'y
        // existent pas (tirets longs, apostrophes typographiques) sont
        // remplacés avant la conversion, sinon iconv les transforme en « a ».
        $texte = str_replace(
            ['—', '–', '’', '‘', '“', '”', '…'],
            ['-', '-', "'", "'", '"', '"', '...'],
            $texte
        );

        $converti = @iconv('UTF-8', 'CP1252//TRANSLIT', $texte);

        return $converti === false ? $texte : $converti;
    }

    /**
     * Formatage monétaire à la française.
     */
    private function euros(float $montant): string
    {
        return number_format($montant, 0, ',', ' ') . ' €';
    }

    #endregion

    #region Blocs du document

    /**
     * Bandeau d'en-tête aux couleurs du site.
     */
    private function entete(): void
    {
        [$r, $g, $b] = self::ANTHRACITE;
        $this->SetFillColor($r, $g, $b);
        $this->Rect(0, 0, 210, 40, 'F');

        $this->SetTextColor(255, 255, 255);
        $this->SetFont('Helvetica', 'B', 19);
        $this->SetXY(15, 11);
        $this->Cell(120, 9, $this->t('MENUISERIE MOUTON'), 0, 1);

        $this->SetFont('Helvetica', '', 8.5);
        $this->SetTextColor(...self::CHENE);
        $this->SetXY(15, 21);
        $this->Cell(120, 5, $this->t('Fenêtres, portes et volets sur mesure — Normandie'), 0, 1);

        $this->SetTextColor(255, 255, 255);
        $this->SetFont('Helvetica', 'B', 13);
        $this->SetXY(120, 13);
        $this->Cell(75, 7, $this->t('Devis n° ' . $this->numero), 0, 1, 'R');

        $this->SetFont('Helvetica', '', 9);
        $dateDemande = strtotime((string) ($this->demande->created_at ?? 'now')) ?: time();
        $this->SetX(120);
        $this->Cell(75, 5, $this->t('Établi le ' . date('d/m/Y', $dateDemande)), 0, 1, 'R');
    }

    /**
     * Coordonnées du client.
     */
    private function coordonnees(): void
    {
        $demande = $this->demande;

        $this->SetY(48);
        $this->SetTextColor(...self::ANTHRACITE);
        $this->SetFont('Helvetica', 'B', 9);
        $this->Cell(0, 5, $this->t('DEMANDEUR'), 0, 1);

        $this->SetFont('Helvetica', '', 10);
        $nom   = trim((string) ($demande->prenom ?? '') . ' ' . (string) ($demande->nom ?? ''));
        $lignes = array_filter([
            $nom,
            (string) ($demande->email ?? ''),
            (string) ($demande->phone ?? ''),
        ], static fn (string $valeur): bool => trim($valeur) !== '');

        foreach ($lignes as $ligne) {
            $this->Cell(0, 5.5, $this->t($ligne), 0, 1);
        }

        $this->Ln(4);
    }

    /**
     * Objet de la demande et description.
     */
    private function projet(): void
    {
        $demande = $this->demande;

        $this->SetTextColor(...self::ANTHRACITE);
        $this->SetFont('Helvetica', 'B', 9);
        $this->Cell(0, 5, $this->t('OBJET DU PROJET'), 0, 1);

        $this->SetFont('Helvetica', '', 10);
        $objet = trim((string) ($demande->projet ?? '') . (($demande->materiau ?? '') !== '' ? ' — ' . $demande->materiau : ''));
        $this->MultiCell(0, 5.5, $this->t($objet !== '' ? $objet : 'Menuiserie sur mesure'), 0, 'L');

        $description = trim((string) ($demande->description ?? ''));
        if ($description !== '') {
            $this->Ln(1);
            $this->SetTextColor(107, 101, 87);
            $this->MultiCell(0, 5, $this->t($description), 0, 'L');
            $this->SetTextColor(...self::ANTHRACITE);
        }

        $this->Ln(5);
    }

    /**
     * Tableau des menuiseries demandées et total indicatif.
     */
    private function tableau(): void
    {
        $largeurs = [105, 20, 25, 30];

        // En-tête du tableau
        $this->SetFillColor(...self::CHENE);
        $this->SetTextColor(255, 255, 255);
        $this->SetFont('Helvetica', 'B', 9);
        $this->Cell($largeurs[0], 8, $this->t('  Désignation'), 0, 0, 'L', true);
        $this->Cell($largeurs[1], 8, $this->t('Qté'), 0, 0, 'C', true);
        $this->Cell($largeurs[2], 8, $this->t('Prix unit.'), 0, 0, 'R', true);
        $this->Cell($largeurs[3] + 2, 8, $this->t('Total '), 0, 1, 'R', true);

        $this->SetTextColor(...self::ANTHRACITE);
        $this->SetFont('Helvetica', '', 9.5);

        if ($this->lignes === []) {
            $this->Cell(array_sum($largeurs) + 2, 9, $this->t('  Aucun produit sélectionné — devis établi après visite technique.'), 'B', 1, 'L');
        }

        foreach ($this->lignes as $ligne) {
            $y = $this->GetY();
            $this->Cell($largeurs[0], 9, '  ' . $this->t($ligne['nom']), 'B', 0, 'L');
            $this->Cell($largeurs[1], 9, (string) $ligne['quantite'], 'B', 0, 'C');
            $this->Cell($largeurs[2], 9, $this->t($ligne['prix'] > 0 ? $this->euros($ligne['prix']) : 'sur devis'), 'B', 0, 'R');
            $this->Cell($largeurs[3] + 2, 9, $this->t($ligne['total'] > 0 ? $this->euros($ligne['total']) : '—') . ' ', 'B', 1, 'R');
            if ($this->GetY() > 250) {
                $this->AddPage();
            }
            $this->SetY(max($this->GetY(), $y + 9));
        }

        // Total
        $this->Ln(3);
        $this->SetFont('Helvetica', 'B', 10);
        $this->Cell(array_sum($largeurs) - 30, 8, $this->t('Total indicatif (hors pose et options)'), 0, 0, 'R');
        $this->SetTextColor(...self::CHENE);
        $this->Cell(30, 8, $this->t($this->total > 0 ? $this->euros($this->total) : 'sur devis'), 0, 1, 'R');
        $this->SetTextColor(...self::ANTHRACITE);
    }

    /**
     * Mentions et informations de contact.
     */
    private function mentions(): void
    {
        $this->Ln(6);
        $this->SetDrawColor(221, 212, 192);
        $this->Line(15, $this->GetY(), 195, $this->GetY());
        $this->Ln(4);

        $this->SetFont('Helvetica', '', 8);
        $this->SetTextColor(107, 101, 87);

        $mentions = [
            'Les prix indiqués sont indicatifs « à partir de » : le montant définitif est confirmé après prise de mesures sur place.',
            'Devis valable 30 jours. Prestation gratuite et sans engagement.',
            'Un acompte de 30 % est demandé à la commande, le solde à la pose.',
        ];

        foreach ($mentions as $mention) {
            $this->MultiCell(0, 4.6, $this->t('• ' . $mention), 0, 'L');
        }

        $this->Ln(3);
        $this->SetTextColor(...self::ANTHRACITE);
        $this->SetFont('Helvetica', 'B', 8.5);
        $this->Cell(0, 5, $this->t('Menuiserie Mouton — contact@menuiserie-mouton.fr — 02 00 00 00 00'), 0, 1);
        $this->SetFont('Helvetica', '', 8);
        $this->SetTextColor(107, 101, 87);
        $this->Cell(0, 4.5, $this->t('SIRET 000 000 000 00000 — RGE certifié'), 0, 1);
    }

    #endregion

    #region Sortie

    /**
     * Pied de page : pagination discrète.
     */
    public function Footer(): void
    {
        $this->SetY(-16);
        $this->SetFont('Helvetica', '', 8);
        $this->SetTextColor(150, 145, 133);
        $this->Cell(0, 4, $this->t('Devis ' . $this->numero . ' — page ' . $this->PageNo() . '/{nb}'), 0, 0, 'C');
    }

    /**
     * Envoie le PDF au navigateur en téléchargement.
     */
    public function envoyer(): void
    {
        $this->Output('D', 'devis-' . $this->numero . '.pdf');
    }

    #endregion
}
