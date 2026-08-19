<?php
declare(strict_types=1);

$brevoConfig = require 'config.php';

$brevoApiKey = $brevoConfig['brevo_api_key'];

$config = [
    // Clé API Brevo (Paramètres > SMTP & API > API Keys sur brevo.com)
    // Adresse qui reçoit les demandes de collecte
    'recipient_email' => 'ecostar.sarl.ma@gmail.com',
    'recipient_name'  => 'ECOSTAR MAROC',

    'from_email' => 'no-reply@ecostarmaroc.com',
    'from_name'  => 'Site ECOSTAR MAROC',
];
// =========================================================================

function redirectWithStatus(string $status): void
{
    $lang = $_POST['lang'] ?? 'fr';
    $language = $lang === 'ar' ? 'ar.html' : ($lang === 'en' ? 'en.html' : 'index.html');
    header('Location: ' . $language . '?form=' . rawurlencode($status) . '#contact');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectWithStatus('invalid');
}

// Champ piège (honeypot) : s'il est rempli, la demande provient probablement d'un robot.
if (!empty($_POST['website'] ?? '')) {
    redirectWithStatus('success');
}

function cleanField(string $value, int $maxLength): string
{
    $value = trim(strip_tags($value));
    return function_exists('mb_substr')
        ? mb_substr($value, 0, $maxLength, 'UTF-8')
        : substr($value, 0, $maxLength);
}

$name    = cleanField((string) ($_POST['nom'] ?? ''), 120);
$company = cleanField((string) ($_POST['entreprise'] ?? ''), 150);
$phone   = cleanField((string) ($_POST['telephone'] ?? ''), 40);
$city    = cleanField((string) ($_POST['ville'] ?? ''), 100);
$email   = filter_var(trim((string) ($_POST['email'] ?? '')), FILTER_VALIDATE_EMAIL);
$message = cleanField((string) ($_POST['message'] ?? ''), 3000);

if ($name === '' || $phone === '' || $message === '' || $email === false) {
    redirectWithStatus('invalid');
}

// Construction du contenu de l'e-mail (texte brut, échappé pour le HTML)
$textBody = "Nouvelle demande reçue depuis le site ECOSTAR MAROC\n\n"
    . "Nom et prénom : {$name}\n"
    . "Entreprise    : {$company}\n"
    . "Téléphone     : {$phone}\n"
    . "Ville         : {$city}\n"
    . "E-mail        : {$email}\n\n"
    . "Besoin :\n{$message}\n";

$htmlBody = '<h2>Nouvelle demande de collecte - ECOSTAR MAROC</h2>'
    . '<p><strong>Nom et prénom :</strong> ' . htmlspecialchars($name) . '</p>'
    . '<p><strong>Entreprise :</strong> ' . htmlspecialchars($company) . '</p>'
    . '<p><strong>Téléphone :</strong> ' . htmlspecialchars($phone) . '</p>'
    . '<p><strong>Ville :</strong> ' . htmlspecialchars($city) . '</p>'
    . '<p><strong>E-mail :</strong> ' . htmlspecialchars($email) . '</p>'
    . '<p><strong>Besoin :</strong><br>' . nl2br(htmlspecialchars($message)) . '</p>';

// Appel à l'API Brevo (transactional email)
$payload = [
    'sender'      => ['name' => $config['from_name'], 'email' => $config['from_email']],
    'to'          => [['email' => $config['recipient_email'], 'name' => $config['recipient_name']]],
    'replyTo'     => ['email' => $email, 'name' => $name],
    'subject'     => 'Nouvelle demande de collecte - ECOSTAR MAROC',
    'htmlContent' => $htmlBody,
    'textContent' => $textBody,
];

$ch = curl_init('https://api.brevo.com/v3/smtp/email');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE),
    CURLOPT_HTTPHEADER     => [
        'accept: application/json',
        'api-key: ' . $brevoApiKey,
        'content-type: application/json',
    ],
    CURLOPT_TIMEOUT => 15,
]);

$response  = curl_exec($ch);
$httpCode  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

if ($httpCode >= 200 && $httpCode < 300) {
    redirectWithStatus('success');
} else {
    // Log détaillé côté serveur pour diagnostiquer sans exposer l'erreur au visiteur
    error_log('Erreur envoi mail ECOSTAR (Brevo) : HTTP ' . $httpCode . ' - ' . $response . ' - ' . $curlError);
    redirectWithStatus('error');
}
error_log(
    'Erreur envoi mail ECOSTAR (Brevo) : HTTP ' .
    $httpCode . ' - ' . $response . ' - ' . $curlError
);