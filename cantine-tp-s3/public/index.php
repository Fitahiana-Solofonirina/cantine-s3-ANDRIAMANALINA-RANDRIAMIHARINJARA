<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database;

Flight::set('flight.views.path', __DIR__ . '/../views');

Flight::route('POST /reserver', function () {
    $pdo = Database::connexion();
    $donnees = Flight::request()->data;

    $client    = trim((string) ($donnees['client'] ?? ''));
    $menu      = (string) ($donnees['menu'] ?? '');
    $couverts  = trim((string) ($donnees['couverts'] ?? ''));
    $dateDebut = trim((string) ($donnees['date_debut'] ?? ''));
    $dateFin   = trim((string) ($donnees['date_fin'] ?? ''));
    $dateJour  = trim((string) ($donnees['date_jour'] ?? ''));

    $saisie = [
        'client' => $client,
        'menu' => $menu,
        'couverts' => $couverts,
        'date_debut' => $dateDebut,
        'date_fin' => $dateFin,
    ];

    // Fonction hampisehoana indray ny pejy
    $afficher = function (string $message, string $type, array $saisie) use ($pdo, $dateJour) {
        Flight::render('accueil', [
            'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
            'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
            'message' => $message,
            'type' => $type,
            'saisie' => $saisie,
            'dateJour' => $dateJour,
        ]);
    };

    // ---- R1 : saisies correctes  ----

        // ---- R1 : saisies correctes ----
    $longueurNom = mb_strlen($client);
    if ($longueurNom < 1 || $longueurNom > 40) {
        $afficher('R1 : le nom du client doit avoir de 1 à 40 caractères.', 'erreur', $saisie);
        return;
    }

    if (!preg_match('/^[0-9]+$/', $couverts) || (int) $couverts < 1 || (int) $couverts > 50) {
        $afficher('R1 : les couverts par jour doivent être un entier de 1 à 50.', 'erreur', $saisie);
        return;
    }

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM menus WHERE code = ?');
    $stmt->execute([$menu]);
    if ((int) $stmt->fetchColumn() === 0) {
        $afficher('R1 : ce menu n\'existe pas.', 'erreur', $saisie);
        return;
    }

    // ---- R2 : ho soratana eto ----
    // ---- R3 : ho soratana eto ----
    // ---- R4 : ho soratana eto ----

    // Marina daholo: tehirizina (montant = 0 amin'izao fotoana izao)
    $insert = $pdo->prepare(
        "INSERT INTO reservations
         (client, menu, couverts, date_debut, date_fin, montant, statut, date_reservation)
         VALUES (?, ?, ?, ?, ?, 0, 'confirmee', ?)"
    );
    $insert->execute([$client, $menu, (int) $couverts, $dateDebut, $dateFin, $dateJour]);

    $afficher('Réservation enregistrée.', 'succes', []);
});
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

// Vos routes sont à ajouter ici, avant Flight::start() (voir ENONCE.md).

Flight::start();
