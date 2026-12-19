# KÉLOU HYBRIDE

Plateforme de recherche en traduction automatique
de l'arabe tchadien vers le français.

## Auteur

Brahim Issa Hassaballah.

## Technologies

- Laravel et PHP
- SQLite
- Python et PyTorch
- SentencePiece
- Transformer
- Approche hybride lexique et traduction neuronale

## Version restaurée

Version du 19 décembre 2026.

Cette branche contient le code source restauré,
l'interface graphique et le moteur hybride corrigé.

## Installation indicative

1. Installer PHP, Composer, Node.js et Python.
2. Exécuter `composer install`.
3. Copier `.env.example` vers `.env`.
4. Exécuter `php artisan key:generate`.
5. Créer une base SQLite vide et configurer son chemin.
6. Exécuter `php artisan migrate`.
7. Installer les dépendances Python compatibles.
8. Configurer les ressources scientifiques autorisées.
9. Exécuter `php artisan serve`.

## Confidentialité

Les corpus, bases historiques, checkpoints,
tokenizers et lexiques scientifiques ne sont pas
distribués dans cette branche.

Une sauvegarde privée chiffrée conserve ces ressources.

Le fonctionnement complet du moteur nécessite
la restauration des ressources scientifiques.

## Validation

La plateforme et le moteur hybride ont été testés
dans l'environnement de reconstruction.

Une installation indépendante depuis cette branche
reste à valider.
