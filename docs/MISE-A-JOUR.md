# Mettre à jour FoveaDesk

La mise à jour se lance sur le serveur, jamais depuis le navigateur. Elle prend une version publiée dans le dépôt Git (une étiquette `v…`).

## Première fois : raccorder le site

```bash
bin/foveadesk-maj raccorder v1.0.0 --depot https://github.com/<compte>/<depot>.git --url https://support.exemple.fr
```

La commande compare tous les fichiers du site à cette version. S'ils ne correspondent pas, elle liste les écarts et n'enregistre rien.

## Ensuite

```bash
bin/foveadesk-maj etat
bin/foveadesk-maj essai
bin/foveadesk-maj installer
```

- `etat` donne la version installée et la dernière version publiée.
- `essai` montre ce qui changerait, sans modifier le site.
- `installer` demande confirmation, puis :
  1. met le site en maintenance ;
  2. sauvegarde la base et les fichiers concernés dans `~/.foveadesk/sauvegardes` ;
  3. copie les fichiers de la nouvelle version ;
  4. adapte la base ;
  5. contrôle l'accueil, la connexion et la base de connaissances, puis rouvre le site.

Si une étape échoue ou si la commande est interrompue, les fichiers et la base d'avant sont rétablis. Si même ce retour échoue, le site reste en maintenance et la commande indique où est la sauvegarde.

## À savoir

- Pendant la maintenance, le site et son API répondent 503.
- `.env`, `storage`, `bootstrap/cache` et `public/uploads` ne sont jamais remplacés.
- Un fichier retouché directement sur le site bloque la mise à jour : reporter d'abord la retouche dans le dépôt.
- Les 5 dernières sauvegardes sont gardées. Elles contiennent les données des clients : ne pas les partager.
- Lancer la commande avec un compte qui peut écrire dans le dossier du site.
- Si le serveur s'arrête en pleine mise à jour, le retour automatique ne peut pas se faire : le site peut rester en maintenance, et il faut rétablir la sauvegarde à la main.

## Publier une version

Créer une étiquette sur la branche principale, puis l'envoyer :

```bash
git tag v1.0.1
git push origin v1.0.1
```

## Reprendre un correctif de Faveo

```bash
git remote add faveo https://github.com/faveosuite/faveo-helpdesk.git
git fetch faveo
git log --oneline 6568aa45f..faveo/development
git cherry-pick -x <commit>
```

Reprendre les correctifs un par un, après relecture. Une fusion complète écraserait des changements propres à FoveaDesk.
