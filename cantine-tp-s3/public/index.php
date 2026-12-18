<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database;
use App\Dates;
use App\Disponibilite;
use App\Prix;
use App\Validation;

Flight::set('flight.views.path', __DIR__ . '/../views');

// Page d'accueil : formulaire de réservation et liste des réservations.
Flight::route('GET /', function () {
    $pdo = Database::connexion();

    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => null,        // texte affiché en haut de page
        'type' => 'succes',       // 'succes' ou 'erreur'
        'saisie' => [],           // valeurs à remettre dans le formulaire
        'dateJour' => '2026-03-02',
    ]);
});

/**
 * Réaffiche la page avec un message (mêmes variables que la route GET /).
 */
function afficher(PDO $pdo, string $message, string $type, array $saisie, string $dateJour): void
{
    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => $message,
        'type' => $type,
        'saisie' => $saisie,
        'dateJour' => $dateJour,
    ]);
}

// Réservation : contrôles R1, R2, R3, R4 dans cet ordre, puis calcul du montant (R5, R6, R7).
Flight::route('POST /reserver', function () {
    $pdo = Database::connexion();
    $d = Flight::request()->data->getData();

    $client = trim((string) ($d['client'] ?? ''));
    $menu = (string) ($d['menu'] ?? '');
    $couverts = trim((string) ($d['couverts'] ?? ''));
    $debut = trim((string) ($d['date_debut'] ?? ''));
    $fin = trim((string) ($d['date_fin'] ?? ''));
    $dateJour = trim((string) ($d['date_jour'] ?? ''));
    $saisie = ['client' => $client, 'menu' => $menu, 'couverts' => $couverts, 'date_debut' => $debut, 'date_fin' => $fin];

    $erreur = Validation::r1($pdo, $client, $couverts, $menu) ?? Validation::r2($debut, $fin);
    if ($erreur === null && Dates::valide($dateJour) === null) {
        $erreur = 'R2 : la date du jour doit être au format AAAA-MM-JJ et exister.';
    }
    if ($erreur === null) {
        $erreur = Disponibilite::r3($dateJour, $debut);
    }

    // Contrôle R4 et enregistrement dans la même transaction : pas de place prise entre les deux.
    $pdo->exec('BEGIN IMMEDIATE');
    try {
        $erreur ??= Disponibilite::r4($pdo, $debut, $fin, (int) $couverts);

        if ($erreur !== null) {
            $pdo->exec('ROLLBACK');
            afficher($pdo, $erreur, 'erreur', $saisie, $dateJour);
            return;
        }

        $stmt = $pdo->prepare('SELECT prix FROM menus WHERE code = :code');
        $stmt->execute([':code' => $menu]);
        $nbJours = Dates::ecart($debut, $fin) + 1;
        $montant = Prix::montant((int) $stmt->fetchColumn(), (int) $couverts, $nbJours, Dates::ecart($dateJour, $debut));

        $stmt = $pdo->prepare(
            "INSERT INTO reservations (client, menu, couverts, date_debut, date_fin, montant, statut, date_reservation)
             VALUES (:client, :menu, :couverts, :debut, :fin, :montant, 'confirmee', :date_jour)"
        );
        $stmt->execute([
            ':client' => $client, ':menu' => $menu, ':couverts' => (int) $couverts,
            ':debut' => $debut, ':fin' => $fin, ':montant' => $montant, ':date_jour' => $dateJour,
        ]);
        $id = $pdo->lastInsertId();
        $pdo->exec('COMMIT');
    } catch (Throwable $e) {
        $pdo->exec('ROLLBACK');
        throw $e;
    }

    $montantTexte = number_format($montant, 0, '', ' ');
    afficher($pdo, "Réservation n°$id enregistrée pour $client : montant $montantTexte Ar.", 'succes', [], $dateJour);
});

// Vos routes sont à ajouter ici, avant Flight::start() (voir ENONCE.md).

Flight::start();
