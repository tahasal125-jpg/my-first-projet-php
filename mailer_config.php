<?php
// Configuration SMTP Gmail
// IMPORTANT: Pour utiliser Gmail SMTP, vous devez :
// 1. Activer la validation en 2 étapes sur votre compte Google
// 2. Générer un mot de passe d'application : https://myaccount.google.com/apppasswords
// 3. Utiliser ce mot de passe d'application à la place de votre mot de passe Gmail

class MailerConfig {
    // Configuration SMTP
    const SMTP_HOST = 'smtp.gmail.com';
    const SMTP_PORT = 587; // ou 465 pour SSL
    const SMTP_ENCRYPTION = 'tls'; // ou 'ssl'
    const SMTP_AUTH = true;
    
    // Identifiants Gmail
    const SMTP_USERNAME = 'tahasalmi57@gmail.com'; // Remplacez par votre email Gmail
    const SMTP_PASSWORD = 'lnlhrydnbunydtbl'; // Remplacez par votre mot de passe d'application
    const FROM_EMAIL = 'tahasalmi57@gmail.com'; // Email de l'expéditeur
    const FROM_NAME = 'RH Manager'; // Nom de l'expéditeur
    
    // Options supplémentaires
    const DEBUG = false; // Mettre à true pour déboguer
    const CHARSET = 'UTF-8';
}

// Fonction pour envoyer un email simple avec PHP mail() (alternative si PHPMailer n'est pas installé)
function sendEmailSimple($to, $subject, $message, $headers = '') {
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= 'From: ' . MailerConfig::FROM_NAME . ' <' . MailerConfig::FROM_EMAIL . '>' . "\r\n";
    
    return mail($to, $subject, $message, $headers);
}

// Fonction pour envoyer un email avec PHPMailer (recommandé)
function sendEmailPHPMailer($to, $subject, $body, $altBody = '') {
    // Vérifier si PHPMailer est installé
    $phpmailerPath = __DIR__ . '/PHPMailer/src/PHPMailer.php';
    if (!file_exists($phpmailerPath)) {
        // Si PHPMailer n'est pas installé, utiliser la fonction mail() simple
        return sendEmailSimple($to, $subject, $body);
    }
    
    require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
    require_once __DIR__ . '/PHPMailer/src/SMTP.php';
    require_once __DIR__ . '/PHPMailer/src/Exception.php';
    
    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
    
    try {
        // Configuration du serveur
        $mail->isSMTP();
        $mail->Host       = MailerConfig::SMTP_HOST;
        $mail->SMTPAuth   = MailerConfig::SMTP_AUTH;
        $mail->Username   = MailerConfig::SMTP_USERNAME;
        $mail->Password   = MailerConfig::SMTP_PASSWORD;
        $mail->SMTPSecure = MailerConfig::SMTP_ENCRYPTION;
        $mail->Port       = MailerConfig::SMTP_PORT;
        
        // Désactiver la vérification SSL en développement (à retirer en production)
        $mail->SMTPOptions = array(
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            )
        );
        
        // Destinataires
        $mail->setFrom(MailerConfig::FROM_EMAIL, MailerConfig::FROM_NAME);
        $mail->addAddress($to);
        $mail->addReplyTo(MailerConfig::FROM_EMAIL, MailerConfig::FROM_NAME);
        
        // Contenu
        $mail->isHTML(true);
        $mail->CharSet = MailerConfig::CHARSET;
        $mail->Subject = $subject;
        $mail->Body    = $body;
        $mail->AltBody = $altBody ?: strip_tags($body);
        
        // Debug
        if (MailerConfig::DEBUG) {
            $mail->SMTPDebug = 2;
        }
        
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Erreur d'envoi d'email: {$mail->ErrorInfo}");
        return false;
    }
}

// Templates d'emails
class EmailTemplates {
    
    // Template pour l'email de bienvenue
    public static function welcomeEmail($name, $email, $password) {
        $subject = "Bienvenue sur RH Manager";
        $body = "
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #10b981; color: white; padding: 20px; text-align: center; border-radius: 10px 10px 0 0; }
                .content { background: #f9f9f9; padding: 20px; border: 1px solid #ddd; border-radius: 0 0 10px 10px; }
                .button { display: inline-block; padding: 10px 20px; background: #10b981; color: white; text-decoration: none; border-radius: 5px; margin: 10px 0; }
                .footer { text-align: center; margin-top: 20px; color: #666; font-size: 12px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>Bienvenue sur RH Manager</h1>
                </div>
                <div class='content'>
                    <h2>Bonjour $name,</h2>
                    <p>Votre compte a été créé avec succès sur RH Manager.</p>
                    <p><strong>Vos identifiants de connexion :</strong></p>
                    <ul>
                        <li>Email : $email</li>
                        <li>Mot de passe : $password</li>
                    </ul>
                    <p>Pour des raisons de sécurité, nous vous recommandons de changer votre mot de passe lors de votre première connexion.</p>
                    <a href='http://localhost/taha/' class='button'>Se connecter</a>
                </div>
                <div class='footer'>
                    <p>© 2024 RH Manager - Tous droits réservés</p>
                </div>
            </div>
        </body>
        </html>
        ";
        
        return ['subject' => $subject, 'body' => $body];
    }
    
    // Template pour l'email de réinitialisation de mot de passe
    public static function passwordResetEmail($name, $resetLink) {
        $subject = "Réinitialisation de votre mot de passe";
        $body = "
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #ef4444; color: white; padding: 20px; text-align: center; border-radius: 10px 10px 0 0; }
                .content { background: #f9f9f9; padding: 20px; border: 1px solid #ddd; border-radius: 0 0 10px 10px; }
                .button { display: inline-block; padding: 10px 20px; background: #ef4444; color: white; text-decoration: none; border-radius: 5px; margin: 10px 0; }
                .footer { text-align: center; margin-top: 20px; color: #666; font-size: 12px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>Réinitialisation du mot de passe</h1>
                </div>
                <div class='content'>
                    <h2>Bonjour $name,</h2>
                    <p>Vous avez demandé la réinitialisation de votre mot de passe.</p>
                    <p>Cliquez sur le bouton ci-dessous pour créer un nouveau mot de passe :</p>
                    <a href='$resetLink' class='button'>Réinitialiser mon mot de passe</a>
                    <p><small>Ce lien expirera dans 1 heure.</small></p>
                    <p>Si vous n'avez pas demandé cette réinitialisation, ignorez cet email.</p>
                </div>
                <div class='footer'>
                    <p>© 2024 RH Manager - Tous droits réservés</p>
                </div>
            </div>
        </body>
        </html>
        ";
        
        return ['subject' => $subject, 'body' => $body];
    }
    
    // Template pour l'envoi de fiche de paie
    public static function payslipEmail($name, $month, $year, $netSalary) {
        $months = ['', 'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 
                  'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];
        $monthName = $months[$month];
        
        $subject = "Votre fiche de paie - $monthName $year";
        $body = "
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #6366f1; color: white; padding: 20px; text-align: center; border-radius: 10px 10px 0 0; }
                .content { background: #f9f9f9; padding: 20px; border: 1px solid #ddd; border-radius: 0 0 10px 10px; }
                .info-box { background: white; padding: 15px; border-radius: 5px; margin: 10px 0; }
                .button { display: inline-block; padding: 10px 20px; background: #6366f1; color: white; text-decoration: none; border-radius: 5px; margin: 10px 0; }
                .footer { text-align: center; margin-top: 20px; color: #666; font-size: 12px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>Fiche de Paie</h1>
                </div>
                <div class='content'>
                    <h2>Bonjour $name,</h2>
                    <p>Votre fiche de paie pour le mois de <strong>$monthName $year</strong> est disponible.</p>
                    <div class='info-box'>
                        <p><strong>Période :</strong> $monthName $year</p>
                        <p><strong>Net à payer :</strong> " . number_format($netSalary, 2, ',', ' ') . " €</p>
                    </div>
                    <p>Vous pouvez consulter et télécharger votre fiche de paie en vous connectant à votre espace employé.</p>
                    <a href='http://localhost/taha/dashboard.php' class='button'>Accéder à mon espace</a>
                </div>
                <div class='footer'>
                    <p>© 2024 RH Manager - Tous droits réservés</p>
                    <p>Cet email contient des informations confidentielles.</p>
                </div>
            </div>
        </body>
        </html>
        ";
        
        return ['subject' => $subject, 'body' => $body];
    }
    
    // Template pour notification de congé approuvé
    public static function leaveApprovedEmail($name, $startDate, $endDate) {
        $subject = "Votre demande de congé a été approuvée";
        $body = "
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #10b981; color: white; padding: 20px; text-align: center; border-radius: 10px 10px 0 0; }
                .content { background: #f9f9f9; padding: 20px; border: 1px solid #ddd; border-radius: 0 0 10px 10px; }
                .success-box { background: #d1fae5; border: 1px solid #10b981; padding: 15px; border-radius: 5px; margin: 10px 0; }
                .footer { text-align: center; margin-top: 20px; color: #666; font-size: 12px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>✓ Congé Approuvé</h1>
                </div>
                <div class='content'>
                    <h2>Bonjour $name,</h2>
                    <p>Bonne nouvelle ! Votre demande de congé a été approuvée.</p>
                    <div class='success-box'>
                        <p><strong>Période de congé :</strong></p>
                        <p>Du " . date('d/m/Y', strtotime($startDate)) . " au " . date('d/m/Y', strtotime($endDate)) . "</p>
                    </div>
                    <p>Profitez bien de votre congé !</p>
                </div>
                <div class='footer'>
                    <p>© 2024 RH Manager - Tous droits réservés</p>
                </div>
            </div>
        </body>
        </html>
        ";
        
        return ['subject' => $subject, 'body' => $body];
    }
}
?>