# NOTES du binôme

## Le binôme

|            | Nom et prénom                         | Numéro d'étudiant | Identifiant GitHub ou GitLab |
| ---------- | ------------------------------------- | ----------------- | ---------------------------- |
| Étudiant A | ANDRIAMANALINA Solofonirina Fitahiana | 5022              | Fitahiana-Solofonirina       |
| Étudiant B | RANDRIAMIHARINJARA sanda              | 4730              | wero949                      |

Adresse du dépôt public : 

---

## Aide-mémoire

### Flight : lire un formulaire et réafficher la page

```php
Flight::route('POST /reserver', function () {
    $donnees = Flight::request()->data->getData();   // tableau : nom du champ => valeur
    $client = $donnees['client'] ?? '';              // '' si le champ est absent

    // ... contrôles, enregistrement ...

    Flight::render('accueil', [
        // mêmes clés que dans la route GET / : reservations, menus, message, type, saisie, dateJour
    ]);
});

Flight::route('POST /annuler/@id', function (string $id) {
    // $id vient de l'adresse : /annuler/6 donne '6'
});
```

### PDO : requête préparée

```php
$pdo = Database::connexion();

$stmt = $pdo->prepare('SELECT prix FROM menus WHERE code = :code');
$stmt->execute([':code' => $menu]);
$prix = $stmt->fetchColumn();        // false si aucune ligne

$stmt = $pdo->prepare('SELECT * FROM reservations WHERE id = :id');
$stmt->execute([':id' => $id]);
$ligne = $stmt->fetch();             // tableau, ou false si aucune ligne
```

- `INSERT` et `UPDATE` : même principe, avec `execute([...])`. `$pdo->lastInsertId()` donne le numéro créé.
- `SUM(colonne)` additionne, `COALESCE(SUM(colonne), 0)` donne 0 quand il n'y a aucune ligne.
- Les dates `AAAA-MM-JJ` se comparent comme du texte : `'2026-03-10' <= '2026-03-12'` est vrai, en PHP comme en SQL.

### Dates en PHP

```php
// Écart en jours entre deux dates (négatif si la seconde est avant la première)
$a = new DateTime('2026-03-02');
$b = new DateTime('2026-03-10');
$ecart = (int) $a->diff($b)->format('%r%a');      // 8

// Vérifier qu'une date existe vraiment
$d = DateTime::createFromFormat('!Y-m-d', $texte);
$valide = $d !== false && $d->format('Y-m-d') === $texte;   // 2026-02-30 : faux

// Passer au jour suivant
$jour = new DateTime('2026-03-10');
$jour->modify('+1 day');                           // 2026-03-11
```

### Argent : entiers seulement

```php
$dixPourCent = intdiv($montant * 10, 100);   // division entière : pas de virgule
```

Pour l'arrondi à la centaine supérieure, les résultats à obtenir sont : 4 950 → 5 000, 5 000 → 5 000, 5 001 → 5 100.
Cherchez une méthode avec `intdiv` ou avec `%` (le reste de la division), puis vérifiez-la sur ces trois valeurs.

---

## Nos décisions

- Les règles sont dans `src/`, un fichier par tâche pour limiter les conflits Git : `Dates.php` (outils de dates), `Validation.php` (R1, R2), `Disponibilite.php` (R3, R4), `Prix.php` (R5, R6, R7), `Annulation.php` (R8). Les routes sont dans `public/index.php`.
- Chaque contrôle renvoie `null` si tout va bien, sinon le message d'erreur qui commence par le numéro de la règle. La route appelle les contrôles dans l'ordre R1, R2, R3, R4 et s'arrête au premier refus.
- Le contrôle R4 et l'insertion se font dans la même transaction (`BEGIN IMMEDIATE`) : deux demandes simultanées ne peuvent pas dépasser 120 couverts.
- Une date du jour invalide est refusée avec un message R2 (réservation) ou R8 (annulation).
- L'argent est en entiers : `intdiv` pour les 10 %, et l'arrondi à la centaine supérieure se fait par `intdiv($montant + 99, 100) * 100`.

---

## Réponses aux questions de réflexion

### Niveau 1

1. Les contrôles du navigateur (champ « nombre », champ « date ») ne servent qu'au confort de l'utilisateur. Rien ne garantit qu'ils s'appliquent : on peut envoyer une requête sans passer par le formulaire (curl, un autre programme), désactiver ou modifier la page, ou utiliser un vieux navigateur. Le serveur doit donc tout revérifier lui-même, sinon des données fausses entreraient dans la base.
2. La règle est appliquée dans la requête SQL de `Disponibilite::couvertsReserves` : la condition `statut = 'confirmee'` écarte les réservations annulées de la somme des couverts. Si on l'oubliait, Mme Hanta verrait des demandes refusées avec « plus assez de places » alors que la cuisine est libre : par exemple le cas N1-22, où l'annulation de la réservation n°4 libère 50 couverts le 2026-03-10, serait refusé à tort.
3. Avec un ordre fixe, le message d'erreur est toujours le même pour une même saisie, et le premier refus s'affiche seul. Les contrôles les plus simples passent avant ceux qui en dépendent : R3 et R4 calculent avec des dates, ce qui n'a de sens que si R2 les a validées. Exemple : un client qui demande « abc » couverts, du 2026-04-12 au 2026-04-11, viole R1 et R2. C'est R1 qui s'affiche, car il est contrôlé en premier.

### Niveau 2

1. 
2. 
3. 
