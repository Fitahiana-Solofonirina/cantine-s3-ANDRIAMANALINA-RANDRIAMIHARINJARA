<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database;
use App\Dates;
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

// T1 : réservation. T2 : contrôles R1 puis R2 (R3 et R4 viennent avec T3).
// Le montant vaut 0 pour l'instant (le prix arrive au niveau 2).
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
    if ($erreur !== null) {
        afficher($pdo, $erreur, 'erreur', $saisie, $dateJour);
        return;
    }

    $stmt = $pdo->prepare(
        "INSERT INTO reservations (client, menu, couverts, date_debut, date_fin, montant, statut, date_reservation)
         VALUES (:client, :menu, :couverts, :debut, :fin, 0, 'confirmee', :date_jour)"
    );
    $stmt->execute([
        ':client' => $client, ':menu' => $menu, ':couverts' => (int) $couverts,
        ':debut' => $debut, ':fin' => $fin, ':date_jour' => $dateJour,
    ]);
    $id = $pdo->lastInsertId();

    afficher($pdo, "Réservation n°$id enregistrée pour $client.", 'succes', [], $dateJour);
});

// Vos routes sont à ajouter ici, avant Flight::start() (voir ENONCE.md).

Flight::start();
