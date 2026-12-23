<?php
/**
 * send_mail.php
 * Envoi du code de vérification par SMTP avec PHPMailer.
 * Ne jamais exposer les réglages SMTP à l'utilisateur : message d'erreur générique.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

/**
 * Envoie le code de vérification à l'adresse e-mail de l'utilisateur.
 * @return bool true en cas de succès, false en cas d'échec
 */
function sendVerificationCode($toEmail, $code)
{
    // Conserve la dernière erreur pour test_mail.php (usage développeur uniquement)
    $GLOBALS['mailError'] = '';

    $mail = new PHPMailer(true);

    try {
        // --- Paramètres SMTP (SSL sur le port 465) ---
        $mail->isSMTP();
        $mail->Host       = MAIL_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = MAIL_USER;
        $mail->Password   = MAIL_PASS;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS; // SSL, et non STARTTLS
        $mail->Port       = MAIL_PORT;
        $mail->CharSet    = 'UTF-8';

        // --- Expéditeur et destinataire ---
        $mail->setFrom(MAIL_FROM, MAIL_FROM_NAME);
        $mail->addAddress($toEmail);

        // --- Contenu en français ---
        $mail->isHTML(true);
        $mail->Subject = 'Réinitialisation du mot de passe — code de vérification';
        $mail->Body = '
        <div lang="fr" style="font-family: Tahoma, Arial, sans-serif; text-align: left; max-width:600px; margin:0 auto; background:#f8fafc; padding:24px; border-radius:12px;">
          <h2 style="color:#1e40af; text-align:left;">École Supérieure de Technologie — Dakhla</h2>
          <p>Bonjour,</p>
          <p>Vous avez demandé la réinitialisation de votre mot de passe. Votre code de vérification est :</p>
          <div style="background:#ffffff; padding:22px; text-align:center; margin:22px 0; border-radius:10px; direction:ltr;">
            <span style="font-size:46px; font-weight:bold; letter-spacing:14px; color:#1e40af;">' . htmlspecialchars($code, ENT_QUOTES, 'UTF-8') . '</span>
          </div>
          <p><strong>Ce code est valable 15 minutes.</strong></p>
          <p>Si vous n\'êtes pas à l\'origine de cette demande, ignorez cet e-mail.</p>
          <hr>
          <p style="color:#64748b; font-size:12px; text-align:left;">Université Ibn Zohr — Agadir</p>
        </div>';
        $mail->AltBody = "Code de vérification : $code (valable 15 minutes)";

        $mail->send();
        return true;

    } catch (Exception $e) {
        // Ne pas exposer les détails SMTP à l'utilisateur : on les journalise seulement
        $GLOBALS['mailError'] = $mail->ErrorInfo;
        error_log('SMTP Error: ' . $mail->ErrorInfo);
        return false;
    }
}

/**
 * Prévient un étudiant qu'une nouvelle note est disponible.
 * @return bool
 */
function sendGradeNotification($toEmail, $prenom, $module, $valeur, $semestre)
{
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = MAIL_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = MAIL_USER;
        $mail->Password   = MAIL_PASS;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port       = MAIL_PORT;
        $mail->CharSet    = 'UTF-8';
        $mail->setFrom(MAIL_FROM, MAIL_FROM_NAME);
        $mail->addAddress($toEmail);
        $mail->isHTML(true);
        $mail->Subject = 'Nouvelle note disponible — ' . $module;
        $mail->Body = '<div style="font-family:Arial,sans-serif;max-width:600px;margin:auto;padding:20px;">'
            . '<h2 style="color:#a33a3a;">École Supérieure de Technologie — Dakhla</h2>'
            . '<p>Bonjour ' . htmlspecialchars((string)$prenom, ENT_QUOTES, 'UTF-8') . ',</p>'
            . '<p>Une nouvelle note a été publiée :</p>'
            . '<p><strong>' . htmlspecialchars((string)$module, ENT_QUOTES, 'UTF-8') . '</strong> — '
            . htmlspecialchars((string)$semestre, ENT_QUOTES, 'UTF-8') . ' : '
            . htmlspecialchars((string)($valeur + 0), ENT_QUOTES, 'UTF-8') . ' / 20</p>'
            . '<p>Connectez-vous à votre espace pour consulter votre relevé.</p>'
            . '</div>';
        $mail->AltBody = 'Nouvelle note : ' . $module . ' (' . $semestre . ') : ' . $valeur . '/20';
        $mail->send();
        return true;
    } catch (\Throwable $e) {
        // L'échec de la notification ne doit jamais bloquer l'enregistrement de la note
        error_log('SMTP notification error: ' . $mail->ErrorInfo);
        return false;
    }
}
