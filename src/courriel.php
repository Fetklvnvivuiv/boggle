<?php
// src/courriel.php : envoi des courriels du site
// En local (MAIL_MODE=smtp) : PHPMailer + serveur SMTP de l'université (annexe 1).
// En ligne (MAIL_MODE=api)  : relais d'envoi du prof, obligatoire car Render bloque le SMTP.
//   Avec le relais, on ne choisit pas le texte : on donne un TYPE de message et ses paramètres.
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config/config.php';

/** Envoie le lien de réinitialisation du mot de passe. */
function envoyer_lien_reinitialisation(string $email, string $lien): bool
{
    if (config('MAIL_MODE') === 'api') {
        return envoyer_par_relais(['type' => 'password_reset', 'to' => $email, 'link' => $lien]);
    }

    $texte = "Bonjour,\n\n"
           . "Pour choisir un nouveau mot de passe sur Boggle en ligne, ouvrez ce lien.\n"
           . "Il est valable 30 minutes et ne fonctionne qu'une seule fois :\n\n"
           . $lien . "\n\n"
           . "Si vous n'êtes pas à l'origine de cette demande, ignorez ce courriel : "
           . "votre mot de passe reste inchangé.";
    return envoyer_par_smtp($email, 'Réinitialisation de votre mot de passe', $texte);
}

/** Prévient le joueur que son mot de passe vient d'être modifié. */
function envoyer_confirmation_changement(string $email): bool
{
    if (config('MAIL_MODE') === 'api') {
        return envoyer_par_relais(['type' => 'password_changed', 'to' => $email]);
    }

    $texte = "Bonjour,\n\n"
           . "Le mot de passe de votre compte Boggle en ligne vient d'être modifié.\n"
           . "Si vous n'êtes pas à l'origine de ce changement, faites immédiatement "
           . "une demande de réinitialisation depuis la page « Mot de passe oublié ».";
    return envoyer_par_smtp($email, 'Votre mot de passe a été modifié', $texte);
}

/** En local : envoi par PHPMailer et le serveur SMTP de l'université. */
function envoyer_par_smtp(string $destinataire, string $sujet, string $texte): bool
{
    $mail = new PHPMailer(true);   // true : les erreurs lèvent des exceptions
    try {
        $mail->isSMTP();
        $mail->Host = config('SMTP_HOST');
        $mail->SMTPAuth = true;
        $mail->Username = config('SMTP_USER');   // prenom.nom@edu.univ-eiffel.fr
        $mail->Password = config('SMTP_PASS');   // jamais écrit dans le code
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;   // SSL/TLS
        $mail->Port = (int) config('SMTP_PORT');
        $mail->CharSet = 'UTF-8';

        $mail->setFrom(config('SMTP_USER'), 'Boggle en ligne');
        $mail->addAddress($destinataire);
        $mail->Subject = $sujet;
        $mail->Body = $texte;

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log('Envoi SMTP impossible : ' . $mail->ErrorInfo);   // jamais affiché au joueur
        return false;
    }
}

/** En ligne : envoi par le relais du prof (documentation de la page API relais). */
function envoyer_par_relais(array $donnees): bool
{
    // la clé est lue dans l'environnement de Render, jamais écrite dans le code
    $cle = config('RELAY_API_KEY');
    if ($cle === null || $cle === '') {
        error_log('Relais : variable RELAY_API_KEY absente');
        return false;
    }

    $corps = json_encode($donnees, JSON_UNESCAPED_SLASHES);

    $ch = curl_init('https://tfressin.fr/elearning/api/v1/send');
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $corps);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $cle,
        'Content-Type: application/json',
    ]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);   // 10 secondes au plus : un relais lent ne bloque pas le site
    $reponse = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);

    // 202 = courriel accepté. Le journal ne reçoit que le code : jamais le lien ni l'adresse.
    if ($reponse === false || $code !== 202) {
        // la réponse du relais ne contient qu'un code d'erreur (ex. {"error":"forbidden"}), jamais l'adresse ni le lien
        error_log('Relais : code ' . $code . ' ' . $reponse);
        return false;
    }
    return true;
}