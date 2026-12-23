# Revue — Personne 3 : Notes & Absences

## Fichiers à relire (8)

- `notes/saisie.php`
- `notes/import.php`
- `notes/export.php`
- `absences/saisie.php`
- `absences/liste.php`
- `scripts/remplir_notes.php`
- `includes/notes_utils.php`
- `includes/releve_html.php`

## Focus principal

Logique métier (note retenue, moyenne pondérée, décision, mentions, classement),
import/export CSV, droits enseignant, absences, notification e-mail.

## Dépendances

Dépend des personnes 1 et 2. Fournit `calculer_releve()` et `releve_html.php` à la
personne 4.
