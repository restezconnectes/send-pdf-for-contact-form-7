# Mise à jour de mPDF

Le dossier `vendor/` est généré par Composer :

    cd mpdf
    composer update --no-dev --no-scripts
    patch -p1 -d vendor/mpdf/mpdf < patches/mpdf-wpcf7pdf.patch
    php patches/scope-psr.php.txt

`config.platform.php = 8.2.0` dans composer.json garantit que les dépendances
restent compatibles avec le minimum PHP du plugin.

## Ne rien ajouter dans vendor/

- Les polices du plugin sont dans `/fonts` et déclarées dans `classes/mpdf-fonts.php`.
- Le mapping japonais (polices IPA) est géré par `WPCF7PDF_LanguageToFont` (même fichier).

## Correctifs locaux (mpdf-wpcf7pdf.patch)

Deux correctifs non intégrés en amont (toujours nécessaires en mPDF 8.3.2), repris de l'ancienne version embarquée :

1. `src/Tag/BlockTag.php` : `isset()` sur `cell[row][col]['s']` (évite un warning
   "Undefined array key" en PHP 8 dans les tableaux).
2. `src/Mpdf.php` `_getObjAttr()` : `explode(..., 3)` au lieu de `2`.

Vérifier à chaque mise à jour s'ils sont toujours nécessaires.

## Isolation des bibliothèques PSR (scope-psr.php.txt) — OBLIGATOIRE

`psr/log` et `psr/http-message` existent en versions incompatibles entre elles. Si un autre plugin charge
sa propre version de `Psr\Log\LoggerInterface` avant mPDF, le site plante (E_COMPILE_ERROR
"Declaration of Psr\Log\AbstractLogger::emergency(...) must be compatible with ...").

Le script renomme les espaces de noms `Psr\Log` et `Psr\Http\Message` en `WPCF7PDF\Vendor\Psr\...`
dans tout `vendor/` (y compris les tables d'autoload Composer). Il est idempotent : à relancer après chaque
`composer update`. Extension `.php.txt` pour qu'il ne soit ni exécutable via le web ni analysé par Plugin Check
(c'est un outil de développement, pas du code du plugin).

Vérification : `grep -rn 'namespace Psr' vendor/` ne doit rien renvoyer.
