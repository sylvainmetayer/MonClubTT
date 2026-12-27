# Guide de diagnostic - Problème de synchronisation MonClubTT

## Symptôme
Les listings de joueurs et équipes sont vides après synchronisation.

## Architecture du système

MonClubTT utilise **WordPress Transients** (cache temporaire) au lieu d'une base de données persistante :
- Les données sont stockées dans `wp_options` via `set_transient()`
- Le cache se renouvelle à 8 h et à 13 h (heure du site) ; celui des résultats de poule ne dure que 30 minutes du samedi midi au dimanche soir
- La synchronisation se lance **à la main** (bouton de l'onglet *Connexion*, widget du tableau de bord) et **automatiquement** le dimanche à 20 h et le lundi à 6 h (heure du site), par le cron de WordPress
- Le cron de WordPress ne tourne que lorsque le site reçoit une visite : sur un site peu fréquenté, le passage automatique peut être retardé

## Étapes de diagnostic

### 1. Vérifier la configuration API FFTT

Dans WordPress Admin > Mon Club TT > Données FFTT, onglet *Connexion* :
- **ID Application** : doit être fourni par la FFTT (format: `AM001`)
- **Mot de passe** : clé API fournie par la FFTT
- **Numéro de club** : numéro du club à synchroniser (8 chiffres)

⚠️ **Si l'un de ces paramètres est vide, la synchronisation échouera immédiatement**

### 2. Lancer la synchronisation manuelle

1. Aller dans WordPress Admin > Mon Club TT > Données FFTT, onglet *Connexion*
2. Cliquer sur "Synchroniser les données"
3. Observer le message de retour :
   - ✅ **Succès** : affiche le nombre de joueurs et équipes récupérés
   - ❌ **Erreur** : affiche le message d'erreur détaillé

Le même onglet affiche la date de la dernière synchronisation et la prochaine synchronisation automatique. Si le dernier passage automatique a échoué, sa date et son message d'erreur apparaissent en rouge au même endroit.

### 3. Lire les étapes franchies

La réponse de la synchronisation manuelle contient la liste des étapes franchies, y compris en cas d'échec. Elle se lit dans les outils de développement du navigateur (F12), onglet *Réseau*, sur la requête `admin-ajax.php` (action `monclubtt_sync`), dans le champ `debug` :

```
"debug": [
  "Numéro de club: 08350194",
  "ID Application: configuré",
  "Cache joueurs effacé",
  "Joueurs récupérés: 25",
  "Cache équipes effacé",
  "Équipes M récupérées: 3",
  "Équipes F récupérées: 1"
]
```

La dernière ligne présente indique où la synchronisation s'est arrêtée.

### 4. Activer les logs de l'API FFTT

Le plugin n'écrit pas dans les logs PHP. Les appels à l'API se consultent dans l'admin :

1. Dans l'onglet *Connexion*, section "Logs de l'API FFTT", cocher "Enregistrer les appels à l'API FFTT" puis cliquer sur "Enregistrer"
2. Relancer la synchronisation
3. Consulter le détail des appels dans la même section, le plus récent en premier

À savoir :
- seuls les 50 derniers logs sont conservés ; le bouton "Effacer les logs" les supprime, désactiver l'option aussi
- les identifiants sont masqués dans les URL (`[REDACTED]`)
- seuls les appels lancés par un administrateur ou par la synchronisation automatique sont enregistrés, pas ceux des visiteurs du site
- l'option est à désactiver une fois le diagnostic terminé

**Messages possibles :**
- `Appel API: …` : URL appelée
- `HTTP 200 | Type: … | Taille: … octets` : diagnostic de la réponse
- `Réponse OK (HTTP 200)` : appel réussi
- `Erreur HTTP : …` : problème de connexion réseau du serveur
- `Code HTTP XXX` : l'API FFTT a retourné une erreur
- `RÉPONSE VIDE de l'API FFTT` : **l'API retourne du vide (identifiants probablement invalides)**
- `Erreur parsing XML` : la réponse de l'API est invalide (sauf pour `xml_initialisation.php`, dont les erreurs sont ignorées)

### 5. Cas d'erreur courants

| Erreur | Cause | Solution |
|--------|-------|----------|
| `Numéro de club non configuré` | Paramètre manquant | Remplir le numéro de club dans l'admin |
| `Identifiants API FFTT non configurés` | ID/Mot de passe vide | Demander les identifiants à la FFTT |
| `RÉPONSE VIDE de l'API FFTT` | **Identifiants API invalides** | **Vérifier l'ID application et le mot de passe** auprès de la FFTT |
| `Aucune donnée récupérée` | Identifiants invalides ou club inexistant | Vérifier les identifiants API et le numéro de club |
| `Erreur HTTP : …` | Problème réseau | Vérifier la connexion internet du serveur |
| `Code HTTP 401` | Identifiants invalides | Vérifier l'ID et le mot de passe API |
| `Code HTTP 500` | Erreur serveur FFTT | Réessayer plus tard |

## Flux de synchronisation

```
1. Clic sur "Synchroniser les données", ou passage du cron
   (dimanche 20 h, lundi 6 h)
   ↓
2. Vérification des paramètres (club, ID app, mot de passe)
   ↓
3. Effacement du cache existant (delete_transient)
   ↓
4. Appel API FFTT pour récupérer :
   - Liste des licenciés du club
   - Équipes masculines et féminines
   - Pour chaque équipe : classement et rencontres de la poule
   ↓
5. Stockage dans les transients WordPress (set_transient)
   ↓
6. Enregistrement du timestamp de sync
   ↓
7. Synchro manuelle : retour JSON avec résultats + étapes franchies
   Synchro automatique : résultat gardé pour l'admin, créneau replanifié
```

## Où regarder dans le code

| Fichier | Rôle |
|---------|------|
| `models/SynchroFFTTWP.php` | Synchronisation complète (`lancer()`), planification et passage du cron |
| `models/SynchroFFTT.php` | Créneaux de la synchronisation automatique |
| `models/AccesFFTTApi.php` | Appels à l'API FFTT, cache, logs de l'API |
| `mon-club-tt.php` (`handle_ajax_sync()`) | Réponse à la synchronisation manuelle |
| `views/admin/donnees-connexion.php` | Onglet *Connexion* : identifiants, bouton, logs |

Voir aussi [API-FFTT.md](API-FFTT.md) pour le détail de l'API et [ADMINISTRATION.md](ADMINISTRATION.md) pour les durées de cache.
