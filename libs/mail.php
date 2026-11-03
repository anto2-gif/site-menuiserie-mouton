<?php

/**
 * Classe Mail pour envoyer les emails (devis, confirmations, etc.)
 */
class Mail {
    
    private $headers;
    private $to;
    private $subject;
    private $body;
    
    public function __construct($to, $subject) {
        $this->to = $to;
        $this->subject = $subject;
        $this->headers = "From: contact@menuiserie-mouton.fr\r\n";
        $this->headers .= "Reply-To: contact@menuiserie-mouton.fr\r\n";
        $this->headers .= "Content-Type: text/html; charset=UTF-8\r\n";
        $this->headers .= "X-Mailer: PHP Menuiserie Mouton\r\n";
    }

    /**
     * Envoyer un devis à un client
     */
    public static function envoyerDevis($data) {
        $nom = htmlspecialchars($data['nom'] ?? '');
        $prenom = htmlspecialchars($data['prenom'] ?? '');
        $email = filter_var($data['email'] ?? '', FILTER_VALIDATE_EMAIL) ? $data['email'] : null;
        $phone = htmlspecialchars($data['phone'] ?? '');
        $projet = htmlspecialchars($data['projet'] ?? '');
        $materiau = htmlspecialchars($data['materiau'] ?? '');
        $description = htmlspecialchars($data['description'] ?? '');
        $panier = $data['panier'] ?? [];
        $photos = $data['photos'] ?? [];

        if (!$email) {
            return ['success' => false, 'message' => 'Email invalide'];
        }

        // Email au client
        $mail = new Mail($email, "Menuiserie Mouton - Votre demande de devis");
        $html = self::templateDevisClient($prenom, $nom, $panier, $projet);
        $mail->body = $html;
        $result1 = $mail->send();

        // Email à l'admin
        $mail2 = new Mail('contact@menuiserie-mouton.fr', "Nouveau devis demandé - $prenom $nom");
        $html2 = self::templateDevisAdmin($prenom, $nom, $phone, $email, $projet, $materiau, $description, $panier, $photos);
        $mail2->body = $html2;
        $result2 = $mail2->send();

        return ['success' => ($result1 && $result2), 'message' => 'Devis envoyé avec succès'];
    }

    /**
     * Template email client
     */
    private static function templateDevisClient($prenom, $nom, $panier, $projet) {
        $date = strftime('%d/%m/%Y');
        $panierHtml = '';
        $total = 0;

        if (!empty($panier)) {
            foreach ($panier as $item) {
                $panierHtml .= "
                <tr>
                    <td style='padding: 10px; border-bottom: 1px solid #ddd;'>{$item['name']}</td>
                    <td style='padding: 10px; border-bottom: 1px solid #ddd; text-align: right;'>{$item['qty']} x {$item['prix']}</td>
                </tr>";
                $total += $item['qty'];
            }
        } else {
            $panierHtml = "<tr><td style='padding: 10px; color: #999;'>Panier vide</td></tr>";
        }

        return "
        <!DOCTYPE html>
        <html lang='fr'>
        <head>
            <meta charset='UTF-8'>
            <style>
                body { font-family: DM Sans, sans-serif; color: #2C2B28; line-height: 1.6; }
                .container { max-width: 600px; margin: 0 auto; background: #f7f4ee; padding: 40px; border-radius: 8px; }
                .header { text-align: center; margin-bottom: 30px; border-bottom: 3px solid #C8A96E; padding-bottom: 20px; }
                .header h1 { color: #2C2B28; margin: 0; font-size: 24px; }
                .header p { color: #6B6860; margin: 5px 0 0; }
                .content { background: white; padding: 20px; border-radius: 4px; margin: 20px 0; }
                table { width: 100%; border-collapse: collapse; }
                .footer { text-align: center; color: #9A9890; font-size: 12px; margin-top: 20px; }
                .btn { display: inline-block; padding: 12px 30px; background: #C8A96E; color: white; text-decoration: none; border-radius: 4px; margin-top: 20px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>Menuiserie Mouton</h1>
                    <p>Votre demande de devis a été reçue</p>
                </div>

                <div class='content'>
                    <p>Bonjour <strong>$prenom</strong>,</p>
                    
                    <p>Merci de votre intérêt pour Menuiserie Mouton. Votre demande de devis a bien été enregistrée le <strong>$date</strong>.</p>

                    <h3>📋 Résumé de votre demande</h3>
                    <p><strong>Projet :</strong> $projet</p>
                    <p><strong>Éléments demandés :</strong> $total produit(s)</p>

                    <h3>🏠 Votre panier</h3>
                    <table>
                        $panierHtml
                    </table>

                    <p style='margin-top: 20px; padding-top: 20px; border-top: 1px solid #eee;'>
                        <strong>Emmanuel Mouton</strong> vous recontactera par téléphone ou email sous <strong>24 à 48 heures</strong> maximum pour affiner votre demande et vous proposer un devis détaillé.
                    </p>

                    <p style='color: #6B6860;'>
                        <strong>Prochaines étapes :</strong><br>
                        ✓ Visite de diagnostic (gratuite)<br>
                        ✓ Relevés précis de vos dimensions<br>
                        ✓ Devis personnalisé sous 5 jours<br>
                        ✓ Pose avec garantie 10 ans
                    </p>
                </div>

                <div class='footer'>
                    <p>© 2025 Menuiserie Mouton — Emmanuel Mouton · SIRET : 80889245600013<br>
                    <a href='https://menuiserie-mouton.fr' style='color: #C8A96E; text-decoration: none;'>menuiserie-mouton.fr</a> · 
                    <a href='tel:0235000000' style='color: #C8A96E; text-decoration: none;'>02 35 00 00 00</a></p>
                </div>
            </div>
        </body>
        </html>";
    }

    /**
     * Template email admin
     */
    private static function templateDevisAdmin($prenom, $nom, $phone, $email, $projet, $materiau, $description, $panier, $photos) {
        $date = strftime('%d/%m/%Y à %H:%M');
        $panierHtml = '';

        if (!empty($panier)) {
            foreach ($panier as $item) {
                $panierHtml .= "
                <li><strong>{$item['name']}</strong> (Quantité: {$item['qty']})</li>";
            }
        }

        return "
        <!DOCTYPE html>
        <html lang='fr'>
        <head>
            <meta charset='UTF-8'>
            <style>
                body { font-family: DM Sans, sans-serif; color: #2C2B28; }
                .container { max-width: 700px; background: #f7f4ee; padding: 30px; border-radius: 8px; }
                .header { background: #2C2B28; color: white; padding: 20px; border-radius: 4px; margin-bottom: 20px; }
                .section { background: white; padding: 15px; margin: 10px 0; border-radius: 4px; border-left: 4px solid #C8A96E; }
                .footer { text-align: center; color: #9A9890; font-size: 11px; margin-top: 20px; }
                strong { color: #C8A96E; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h2 style='margin: 0;'>🔔 NOUVEAU DEVIS DEMANDÉ</h2>
                    <p style='margin: 5px 0 0; opacity: 0.9;'>$date</p>
                </div>

                <div class='section'>
                    <h3>👤 Client</h3>
                    <p><strong>Nom :</strong> $prenom $nom<br>
                    <strong>Email :</strong> $email<br>
                    <strong>Téléphone :</strong> $phone</p>
                </div>

                <div class='section'>
                    <h3>🏗️ Projet</h3>
                    <p><strong>Type :</strong> $projet<br>
                    <strong>Matériau :</strong> $materiau<br>
                    <strong>Description :</strong><br>$description</p>
                </div>

                " . (!empty($photos) ? "
                <div class='section'>
                    <h3>📸 Photos jointes</h3>
                    <p>Le client a joint " . count($photos) . " photo(s). Consultez les pièces jointes ou le dossier uploads du serveur.</p>
                </div>
                " : "") . "

                <div class='section'>
                    <h3>🛒 Produits demandés</h3>
                    <ul style='margin: 10px 0; padding-left: 20px;'>
                        $panierHtml
                    </ul>
                </div>

                <div class='section' style='background: #FFF8DC;'>
                    <p style='margin: 0;'>✅ <strong>À faire :</strong> Contacter le client dans les 24h · Préparer visite de diagnostic</p>
                </div>

                <div class='footer'>
                    <p>Menuiserie Mouton — Système de gestion des devis</p>
                </div>
            </div>
        </body>
        </html>";
    }

    /**
     * Envoyer un email générique
     */
    public function send() {
        return mail($this->to, $this->subject, $this->body, $this->headers);
    }
}

?>
