<img src="public/lb-faveo/media/images/foveadesk.png" alt="FoveaDesk" width="360">

# FoveaDesk

Outil de tickets de support open source, en français, pour les petites équipes informatiques.

FoveaDesk est un **fork indépendant basé sur [Faveo Helpdesk Community](https://github.com/faveosuite/faveo-helpdesk) 2.0.3**. Il n'est ni édité, ni approuvé, ni soutenu par Ladybird Web Solution, éditeur de Faveo. « Faveo » appartient à son propriétaire et n'est cité ici que pour indiquer l'origine du code.

## Ce que FoveaDesk ajoute

- Interface, messages et rapports traduits en français.
- Visibilité des tickets par département et par équipe, contrôlée aussi pour l'API.
- Affectation d'un ticket à une équipe, avec e-mail à ses membres.
- Statistiques par agent et par département, avec export CSV.
- Assistance IA réglable dans l'interface (clé chiffrée) et suggestion en note privée.
- Jeu de modèles d'e-mail au choix par département.
- Alertes de supervision : court message au client, diagnostic en note interne.
- Liens de suivi courts et signés, images des messages protégées.
- Relève des e-mails plus sûre : encodages gérés, nouvel essai et alerte en cas d'échec.

La liste des changements est dans [NOTICE.md](NOTICE.md).

## Prérequis

PHP 8.2, MySQL 8, Apache ou nginx, et une tâche planifiée qui lance `php artisan schedule:run` chaque minute.

## Installation

1. Créer une base MySQL vide et rendre le dossier du site accessible en écriture au serveur web.
2. Ouvrir `/step1` sur le site, sans créer de fichier `.env` : l'assistant le crée, prépare la base et le compte administrateur.
3. Configurer la messagerie dans le panneau d'administration et, si besoin, ajouter à `.env` les réglages ci-dessous.

## Mise à jour

`bin/foveadesk-maj` sauvegarde le site, installe la dernière version publiée, contrôle le résultat et revient en arrière en cas d’échec. Voir [le mode d’emploi](docs/MISE-A-JOUR.md).

## Réglages propres à FoveaDesk

| Variable de `.env` | Rôle |
|---|---|
| `FOVEADESK_ALERT_EMAIL` | Adresse prévenue quand un e-mail reçu n'a pas pu être enregistré |
| `FOVEADESK_ALERT_DEPARTMENT` | Numéro du département des alertes de supervision |
| `FOVEADESK_MAIL_LOGO` | Logo joint aux e-mails, dans le dossier `public` |
| `FOVEADESK_ICON` | Icône de l'onglet du navigateur, dans le dossier `public` |
| `FOVEADESK_HTTPS` | Liens du site en `https` : `true` par défaut, réglé par l'installateur selon l'adresse utilisée |


## Licence

[Open Software License 3.0](LICENSE), comme Faveo Helpdesk. Les mentions d'auteur d'origine sont conservées.
