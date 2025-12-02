<?php
session_start();
require_once 'mailer_config.php';

$message = '';
$error = '';

// Traitement du formulaire de test
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $testType = $_POST['test_type'] ?? '';
    $recipient = $_POST['recipient'] ?? '';
    
    if (!filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
        $error = "Adresse email invalide.";
    } else {
        $sent = false;
        
        switch ($testType) {
            case 'welcome':
                $template = EmailTemplates::welcomeEmail('Test User', $recipient, 'MotDePasse123');
                $sent = sendEmailSimple($recipient, $template['subject'], $template['body']);
                break;
                
            case 'payslip':
                $template = EmailTemplates::payslipEmail('Test User', 9, 2024, 3442.00);
                $sent = sendEmailSimple($recipient, $template['subject'], $template['body']);
                break;
                
            case 'leave':
                $template = EmailTemplates::leaveApprovedEmail('Test User', '2024-09-15', '2024-09-30');
                $sent = sendEmailSimple($recipient, $template['subject'], $template['body']);
                break;
                
            case 'simple':
                $subject = "Test Email - RH Manager";
                $body = "<h2>Test Email</h2><p>Ceci est un email de test envoyé depuis RH Manager.</p>";
                $sent = sendEmailSimple($recipient, $subject, $body);
                break;
        }
        
        if ($sent) {
            $message = "Email envoyé avec succès à $recipient";
        } else {
            $error = "Erreur lors de l'envoi de l'email. Vérifiez votre configuration SMTP.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Test Email - RH Manager</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-50">
    <div class="min-h-screen py-12 px-4">
        <div class="max-w-2xl mx-auto">
            <div class="bg-white rounded-xl shadow-lg p-8">
                <div class="mb-8">
                    <h1 class="text-3xl font-bold text-gray-800">Test d'envoi d'emails</h1>
                    <p class="text-gray-600 mt-2">Testez la configuration SMTP Gmail</p>
                </div>

                <!-- Instructions de configuration -->
                <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-6">
                    <h3 class="font-bold text-blue-900 mb-2">
                        <i class="fas fa-info-circle mr-2"></i>Configuration requise
                    </h3>
                    <ol class="list-decimal list-inside text-sm text-blue-800 space-y-1">
                        <li>Activez la validation en 2 étapes sur votre compte Google</li>
                        <li>Générez un mot de passe d'application : 
                            <a href="https://myaccount.google.com/apppasswords" target="_blank" class="underline">
                                myaccount.google.com/apppasswords
                            </a>
                        </li>
                        <li>Modifiez le fichier <code class="bg-blue-100 px-1">mailer_config.php</code> avec vos identifiants</li>
                    </ol>
                </div>

                <?php if ($message): ?>
                    <div class="mb-6 p-4 bg-green-100 border border-green-400 text-green-700 rounded-lg">
                        <i class="fas fa-check-circle mr-2"></i>
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="mb-6 p-4 bg-red-100 border border-red-400 text-red-700 rounded-lg">
                        <i class="fas fa-exclamation-circle mr-2"></i>
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" class="space-y-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Email destinataire</label>
                        <input type="email" name="recipient" required
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                               placeholder="destinataire@example.com"
                               value="<?php echo htmlspecialchars($_POST['recipient'] ?? ''); ?>">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Type de test</label>
                        <select name="test_type" required
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            <option value="simple">Email simple</option>
                            <option value="welcome">Email de bienvenue</option>
                            <option value="payslip">Email de fiche de paie</option>
                            <option value="leave">Email de congé approuvé</option>
                        </select>
                    </div>

                    <div class="flex justify-between pt-6">
                        <a href="dashboard.php" class="px-6 py-3 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300">
                            <i class="fas fa-arrow-left mr-2"></i>Retour
                        </a>
                        <button type="submit" class="px-6 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                            <i class="fas fa-paper-plane mr-2"></i>Envoyer le test
                        </button>
                    </div>
                </form>
            </div>

            <!-- Statut de configuration -->
            <div class="mt-6 bg-white rounded-xl shadow-lg p-6">
                <h3 class="font-bold text-gray-800 mb-4">Statut de configuration</h3>
                <div class="space-y-2">
                    <div class="flex items-center">
                        <?php if (MailerConfig::SMTP_USERNAME != 'votre.email@gmail.com'): ?>
                            <i class="fas fa-check-circle text-green-500 mr-2"></i>
                            <span class="text-green-700">Email configuré : <?php echo MailerConfig::SMTP_USERNAME; ?></span>
                        <?php else: ?>
                            <i class="fas fa-times-circle text-red-500 mr-2"></i>
                            <span class="text-red-700">Email non configuré</span>
                        <?php endif; ?>
                    </div>
                    <div class="flex items-center">
                        <?php if (function_exists('mail')): ?>
                            <i class="fas fa-check-circle text-green-500 mr-2"></i>
                            <span class="text-green-700">Fonction mail() disponible</span>
                        <?php else: ?>
                            <i class="fas fa-times-circle text-red-500 mr-2"></i>
                            <span class="text-red-700">Fonction mail() non disponible</span>
                        <?php endif; ?>
                    </div>
                    <div class="flex items-center">
                        <?php if (file_exists(__DIR__ . '/PHPMailer/src/PHPMailer.php')): ?>
                            <i class="fas fa-check-circle text-green-500 mr-2"></i>
                            <span class="text-green-700">PHPMailer installé</span>
                        <?php else: ?>
                            <i class="fas fa-info-circle text-yellow-500 mr-2"></i>
                            <span class="text-yellow-700">PHPMailer non installé (utilisation de mail() simple)</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>