# Vérifier la couverture Monits avant une livraison

Ce paquet compare les services que vous attendez aux moniteurs accessibles dans votre espace [Monits](https://monits.com/). PHP 8.2 ou ultérieur et Composer 2.2 ou ultérieur sont requis. Le [SDK Monits](https://github.com/osmpsas/monits-php) et son transport HTTP s’installent automatiquement.

```sh
composer require osmp/monits-coverage
```

## Essayer la boutique hors ligne

Aucun compte ni jeton n’est nécessaire après installation.

```sh
vendor/bin/monits-coverage --demo
```

```text
[demo] Coverage confirmed for 1 service.
```

Dans cette simulation, le dernier import de la boutique a échoué. Le moniteur de l’import reste actif. La commande confirme donc sa présence avec le code 0. [Monits Health](https://github.com/osmpsas/monits-health-php) permet d’exposer l’état de préparation de l’application. Le SDK seul permet de lire l’incident et son heure d’ouverture.

### Essayer les deux types d’échec

La première commande utilise un manifeste fictif de six lignes. Le code de sortie 1 signale cinq écarts vérifiables.

```sh
vendor/bin/monits-coverage --demo vendor/osmp/monits-coverage/examples/gaps.json
```

```text
[demo] Coverage gaps found (5).
paused  warehouse  33333333-3333-4333-8333-333333333333
missing  returns  55555555-5555-4555-8555-555555555555
unassigned  checkout  -
duplicate_monitor  catalogue  11111111-1111-4111-8111-111111111111
duplicate_service  shop-import  22222222-2222-4222-8222-222222222222
```

La deuxième commande simule un refus de la deuxième page. Le code 2 bloque la livraison. Le diagnostic part sur la sortie d’erreur et seul le JSON apparaît sur la sortie standard.

```sh
vendor/bin/monits-coverage --demo=incomplete --json
```

```json
{"version":1,"source":"demo","result":"incomplete","expected":1,"findings":[],"error":"forbidden"}
```

Le résultat reste indéterminé même si le moniteur de l’import figure déjà sur la première page. Il faut relire l’inventaire complet avant de conclure à une absence.

## Vérifier votre espace

1. Demandez à un administrateur de créer un [jeton API REST](https://monits.com/app/settings/api-tokens) limité à `monitors:read` dans le bon espace. Placez `MONITS_API_TOKEN` dans le gestionnaire de secrets de votre serveur ou de votre CI. Ne copiez jamais sa valeur dans le manifeste.
2. Créez un fichier `services.json` et remplacez l’UUID fictif ci-dessous par celui de la fiche du moniteur. Une valeur `null` explicite permet d’inscrire un nouveau service qui attend son moniteur.
3. Enregistrez le manifeste dans le dépôt de votre projet si ces identifiants peuvent être partagés avec votre équipe.

```json
{
  "version": 1,
  "services": [
    {"service": "shop-import", "monitor_id": "11111111-1111-4111-8111-111111111111"}
  ]
}
```

La commande suivante effectue une lecture réelle. Elle n’écrit rien dans Monits.

```sh
vendor/bin/monits-coverage --json services.json
```

La sortie standard contient un seul objet JSON. Les diagnostics sont envoyés sur la sortie d’erreur. Le code 0 confirme les affectations. Le code 1 signale un UUID absent du périmètre accessible, un moniteur en pause, une affectation en attente ou un doublon dans le manifeste. Le code 2 signale une erreur ou une lecture incomplète. Dans ce dernier cas, aucune absence n’est déduite des résultats partiels.

Chaque service correspond à une affectation. Pour suivre séparément le site et son certificat, utilisez par exemple `shop.http` et `shop.ssl`. Le rapprochement repose exclusivement sur les UUID. Une couverture complète ne garantit ni la disponibilité du service ni la fraîcheur de ses mesures.

La simulation hors ligne ne consomme aucun appel. La lecture réelle est soumise aux conditions et aux limites de votre compte. Consultez les [recettes CI](recipes.md), le [format complet](../README.md) et les [consignes de sécurité](../SECURITY.md).

Édité par [OSMP](https://osmp.com/).
