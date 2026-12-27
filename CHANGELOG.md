# Changelog

Toutes les modifications notables de MonClubTT sont documentées ici.  
Format : [Keep a Changelog](https://keepachangelog.com/fr/1.0.0/)

---

## [Non publié]

### Corrigé

- **Données FFTT** : quand la FFTT ne répond pas pendant une synchronisation, les joueurs, équipes et résultats déjà enregistrés restent affichés (jusqu'à 30 jours), et l'échec, même partiel, est signalé. Avant, les pages se vidaient jusqu'à la relecture suivante.
- **Calendrier › Import** : si le fichier est vide ou lu en partie, plus aucun événement n'est mis à la corbeille, et un message le dit.
- **Gestion des équipes › Feuilles de match** : un joueur non reconnu sur la feuille, puis ajouté à la main, n'est plus effacé par l'import suivant, et sa rencontre compte pour le brûlage.
- **Gestion des équipes** : la saison commence le 1er juillet, comme dans le reste du plugin. Les équipes préparées en juillet et en août ne disparaissent plus le 1er septembre.
- **Gestion des équipes › Relances** : un joueur qui a répondu pour la phase 1 est de nouveau relancé pour la phase 2.
- **Gestion des équipes › Joueurs** : enregistrer une fiche sans rien changer n'affiche plus d'erreur.
- **Pong** : les scores s'enregistrent aussi quand la page est gardée en cache plus d'un jour.
- **Accessibilité** : les feuilles de match s'ouvrent et le tableau des joueurs se trie au clavier.

## [2.17.2] — 2026-12-07

### Modifié

- **Gestion des équipes › Dates des journées** : un seul champ par journée ouvre un calendrier (flatpickr, en français) : un clic pour un jour, deux clics pour un week-end (« sam. 19 – dim. 20 déc. 2026 »), avec un bouton pour effacer. Remplace les deux champs « 1er jour » / « 2e jour », qui restent affichés si le script ne se charge pas. L'enregistrement ne change pas.

## [2.17.1] — 2026-12-07

### Corrigé

- **Gestion des équipes** : erreur critique sur l'onglet Équipes des réglages, l'application et le lien magique depuis la 2.17.0. La classe des dates de journée n'était pas chargée par le module.

## [2.17.0] — 2026-12-07

### Ajouté

- **Gestion des équipes › Dispos** : une barre de recherche filtre la liste des joueurs à chaque frappe, sans tenir compte des accents ni des majuscules (« helene » trouve « Hélène »). Les sections sans résultat disparaissent, et un indispo trouvé s'affiche même si sa section est repliée. Le bandeau du haut (dispos / places) reste le bilan de toute la journée.
- **Gestion des équipes › Dispos** : chaque joueur limité par le brûlage porte le plus grand numéro d'équipe où il peut encore jouer à la journée affichée (« 🔥 Éq. 2 max »), au titre de la règle 2 ou d'un forfait de la journée précédente. Le plafond qu'imposeraient les compos pas encore validées des journées précédentes est signalé à part (« 🔮 »).
- **Gestion des équipes › Dates des journées** : une journée peut se jouer sur deux jours. À côté de chaque date, un 2e jour facultatif (le dimanche d'un week-end de championnat). L'application, la page du lien magique et l'e-mail affichent « sam. 19 – dim. 20 sept. », les SMS et l'image de partage « samedi 19 et dimanche 20 septembre ». La journée reste la prochaine jusqu'au 2e jour inclus. Le 2e jour est exporté, importé, remis à zéro avec la phase et tracé dans l'historique.
- **Gestion des équipes › Disponibilités** : sur une journée de deux jours, le joueur répond pour chaque jour (deux lignes de boutons sur la page du lien magique, deux cases par journée dans la fiche joueur). Quand les réponses diffèrent, l'application l'indique à côté du joueur (« sam. ✅ · dim. 🚫 ») dans la compo, le choix d'un joueur, la liste des joueurs et l'onglet Dispos. Les compteurs et la ventilation utilisent une dispo d'ensemble : dispo si l'un des jours l'est, sans réponse s'il manque un jour, indispo si les deux le sont. C'est une information : l'application ne vérifie pas le jour où joue chaque équipe.

### Modifié

- **Gestion des équipes** : les dates des journées s'affichent en clair dans l'application et sur la page du lien magique (« sam. 19 sept. ») au lieu du format AAAA-MM-JJ.

### Corrigé

- **Gestion des équipes** : la règle 2 ne compte plus que les rencontres des journées antérieures à celle étudiée. Une rencontre jouée plus tard brûlait rétroactivement le joueur sur une journée déjà passée ; une rencontre dans une équipe sans numéro ne le brûle plus partout.

## [2.16.0] — 2026-11-29

### Ajouté

- **Écran d'accueil › Applis d'équipe** : l'icône porte un bandeau aux couleurs du club avec le nom de l'appli (« ÉQUIPE 3 », « DAMES 1 », ou le `nom_court` du shortcode) : les équipes installées ne se ressemblent plus toutes. Dessinée par le serveur avec GD, à partir du logo du club ou de l'icône du site ; sans GD, rien ne change.
- **Pong › Écran d'accueil** : la page du jeu devient une appli à part (« Pong · nom du club »), installable depuis le menu du navigateur, au lieu d'un simple raccourci.

### Corrigé

- **Écran d'accueil** : une appli d'équipe couvrait tout le site. Le jeu de pong, les articles et la gestion des équipes s'ouvraient dans la fenêtre de l'équipe, et Android y envoyait les liens du site partagés (défis du pong sur WhatsApp, par exemple). Elle ne couvre plus que le dossier de sa page. Les applis déjà installées gardent leur identifiant : le navigateur leur applique la nouvelle portée quand il relit leur manifest.
- **Écran d'accueil** : la taille annoncée de l'icône est la vraie. Une icône du site plus petite que 512 px était annoncée en 192 et en 512 px.
- **Gestion des équipes** : le service worker de l'application ne contrôle plus que sa page. Enregistré sur tout le site, il contrôlait aussi les pages d'équipe et le jeu de pong dans le navigateur de chaque membre de la commission ; l'ancien enregistrement est retiré à la prochaine ouverture de l'application.

## [2.15.0] — 2026-11-27

### Ajouté

- **Pong › Concours du mois** : chaque licencié a une cote pong, qui démarre à ses points FFTT officiels à son premier match classé du mois (licencié du club, mode Classique, contre un joueur du club ou du top 10 mondial). Chaque adversaire a aussi la sienne, une par niveau : ses points FFTT au départ (+300 en Expert, 3 000 pour le top 10 mondial), puis elle évolue avec les résultats de tout le monde et se garde d'un mois à l'autre. Après chaque match, les deux cotes bougent selon le barème FFTT des points classement. Le classement suit la progression depuis le premier match du mois, à partir de 5 matchs ; il s'affiche sous la sélection, avec une explication repliée (« Comment marche le classement ? ») et le champion du mois précédent. Le concours repart à zéro le 1er de chaque mois, son podium entre au palmarès.
- Un match classé est déclaré au serveur dès son lancement : abandonné, il compte comme une défaite au bout de 30 minutes, ou dès le match suivant du même joueur sur le même appareil. Une fin de match plus rapide que les points joués ne le permettent n'est pas acceptée.
- 5 matchs classés par joueur et par jour, les suivants se jouent hors classement : personne ne se connecte, un mauvais plaisant qui perd exprès sous le nom d'un licencié ne peut pas faire chuter sa cote de plus de quelques points par jour.
- **Mon Club TT › Pong › Concours du mois** : nombre de joueurs, retrait d'un joueur (il repart de ses points FFTT) et remise à zéro du mois (les adversaires gardent leur cote).

### Modifié

- **Pong** : les matchs classés se jouent à force égale, comme le défi du jour. L'ajustement de l'adversaire à l'écart de points avec le joueur choisi (±20 %) ne s'applique plus qu'aux visiteurs hors club, au mode Arcade et à l'invité d'un shortcode.

## [2.14.0] — 2026-11-27

### Ajouté

- **Pong › Page 404** : case *Afficher le jeu sur la page 404*, décochée par défaut. Cochée, une adresse introuvable affiche le jeu sous un message « Balle dehors ! », avec un lien vers l'accueil et la recherche, à la place de la page 404 du thème (en-tête et pied du site gardés, statut 404 conservé). Scores et défi du jour comptent ; le partage d'un match n'y est pas proposé.

## [2.13.0] — 2026-11-25

### Sécurité

- **Gestion des équipes** : lire les joueurs (e-mail, téléphone, notes), les disponibilités, les effectifs et les compositions demande désormais le droit *Gérer les équipes* (commission équipe, éditeurs, administrateurs), et non plus d'être simplement connecté. Un compte sans ce droit, un abonné par exemple, se voit refuser l'application.
- **Données FFTT › Connexion** : le mot de passe de l'API n'est plus écrit dans la page. Le champ reste vide et, laissé vide, garde le mot de passe enregistré ; le bouton « œil » le récupère à la demande pour l'afficher (administrateurs).

### Ajouté

- **Réglages › Suppression du plugin** : case *Effacer toutes les données du plugin quand on le supprime*, décochée par défaut. Décochée, supprimer le plugin ne touche à rien ; cochée, la suppression efface réglages et identifiants, gestion des équipes (joueurs, coordonnées, disponibilités, journal, rôle *Membre commission équipe*), calendrier, comité, scores et images du pong. Pages, articles et médiathèque restent.
- **Pong › Prénoms interdits** : liste de termes dans *Mon Club TT › Pong*. Un visiteur hors club dont le prénom en contient un ne peut pas enregistrer son match (tableau, défi du jour, partage), comparaison sans majuscules, accents, espaces, ponctuation, lettres répétées ni chiffres mis pour des lettres ; ajouter un terme retire aussi les entrées existantes.
- **Pong › Parties par adresse IP** : au plus 30 parties enregistrées par heure depuis une même adresse, réglable (0 : sans limite). Au-delà, on joue sans enregistrement jusqu'à l'heure indiquée.

### Corrigé

- **Pong** : la raison d'un match non enregistré s'affiche aussi après une défaite et au défi du jour, qui restait sur « enregistrement… ».

## [2.12.0] — 2026-11-24

### Ajouté

- **Données FFTT** : synchronisation automatique le dimanche à 20 h et le lundi à 6 h, heure du site, par le cron de WordPress : les joueurs de la gestion des équipes suivent. *Connexion* et le widget du tableau de bord affichent les créneaux, le prochain passage et la raison du dernier échec (#58).

## [2.11.0] — 2026-11-24

### Sécurité

- **Gestion des équipes** : la lecture des joueurs (nom, téléphone, e-mail, n° de licence), des disponibilités et des effectifs demande d'être connecté. L'API les servait jusqu'ici à n'importe qui (#55).

### Ajouté

- **Gestion des équipes › rôle Membre commission équipe** (#56) : droit *Gérer les équipes* (`monclubtt_ge_manage_planner`), porté par ce rôle, les administrateurs et les éditeurs ; c'est lui, et non plus `edit_posts`, qu'exigent les écritures de l'API. Un membre de la commission sans droit d'édition WordPress est renvoyé de wp-admin vers l'application et n'a pas de barre d'admin. Les membres et le droit de TT Team Planner sont repris.
- **Gestion des équipes**, rattrapage de TT Team Planner 1.8 à 1.15, oublié à l'intégration (#57) :
  - capitaine de phase par équipe (écran *Effectifs*) et capitaine de la journée (vue *Journée*), marqué sur l'image des compos ; le filtre *Capitaines* des joueurs s'y fonde ;
  - image récapitulant les compos d'une journée, à partager depuis la vue *Journée*, avec les disponibles non placés et le lien de la journée ;
  - brûlage projeté sur les journées pas encore jouées, signalé dans les compos et au choix du joueur ;
  - onglet *Dispos* dans la vue *Journée* ; rappel des règles de brûlage, en version courte ;
  - équipe régionale incomplète signalée (en rouge dans la semaine), annoncée « rencontre perdue » sur l'image, et distinguée d'un forfait ;
  - SMS : confirmation de compo depuis le slot, {nom} et {equipe} dans la demande de dispo, date en toutes lettres ; chaque membre peut modifier ses SMS pour lui-même depuis l'application, ou revenir au modèle du club ;
  - journal des actions (écritures de l'API, réglages modifiés au back-office, tâches automatiques), consultable par les administrateurs.
- **Gestion des équipes › Import / export** : le journal des actions et les SMS personnels des membres sont exportés et importés.

### Corrigé

- **Gestion des équipes** : compteurs de compos (journée affichée, mise à jour sans rechargement, équipes forfait exclues) ; un joueur placé ailleurs quitte son ancien slot ; clic sur la pastille de sélection d'un joueur ; badge et filtre « Brûlés » manuels retirés au profit du brûlage calculé.

## [2.10.1] — 2026-11-24

### Modifié

- **Pong › mode Arcade** : choix du mode en deux boutons distincts, Classique sobre et Arcade façon borne de jeu (dégradé néon, éclair, reflet qui passe) ; choix du coup spécial dans un panneau sombre assorti. Ni reflet ni pulsation quand l'appareil demande de réduire les animations.
- **Pong › mode Arcade** : chaque coup spécial a son picto (flamme, zigzag, fantôme, boomerang, flocon), sur sa carte au choix du coup, sous les scores et en filigrane de l'arrêt sur image.

### Corrigé

- **Démo Playground** : PHP 8.4 dans le blueprint, la version minimale du plugin ; en 8.2, le plugin ne s'activait pas.

## [2.10.0] — 2026-11-23

### Ajouté

- **Pong** : effets à l'impact (étincelles et onde, plus fournies à grande vitesse), secousse de l'écran sur un smash ou un service rapide gagnant, ralenti quand la balle de match passe la raquette, traînée de la balle à grande vitesse. Ni secousse ni ralenti quand l'appareil demande de réduire les animations (#47).
- **Pong › mode Arcade** (#47) : coup spécial choisi par le joueur parmi cinq avant le match (balle de feu, zigzag, balle fantôme, boomerang, glace qui fige l'adversaire une demi-seconde dans un glaçon), coup attitré pour l'adversaire selon son nom, jauge remplie surtout par les effets (lifté, coupé, balle courbée), aussi par les échanges longs et les points gagnés, coup armé par Espace ou un appui sur l'écran, arrêt sur image avec le joueur et le nom du coup en grand. L'adversaire a sa jauge ; tous les coups restent renvoyables. Mode choisi à côté du niveau et gardé sur l'appareil ; hors tableau des meilleurs scores et hors défi du jour ; mentionné dans le texte de partage, et un lien partagé rejoue dans le même mode.

## [2.9.0] — 2026-11-23

### Ajouté

- **Pong › Défi du jour** (#46) : un même adversaire pour tous chaque jour (top 10 mondial et licenciés, changement à minuit heure de Paris), présenté par un écran d'accueil à la première visite de la journée puis par un bandeau. Une manche, niveau Normal, force neutre ; une seule tentative comptée par joueur et par appareil, dès le premier service, les suivantes hors classement. Classement du jour (défaites comprises) par écart de points puis durée du match, avec le vainqueur de la veille ; case « Vider le classement du jour » dans *Mon Club TT › Pong*.

## [2.8.0] — 2026-11-23

### Ajouté

- **Partenaires du club** (*Réglages*) : une ligne par partenaire avec son logo (médiathèque), son nom et un lien facultatif, dans l'ordre choisi (flèches pour réordonner). Aperçu de chaque logo en blanc sur fond marine, tel qu'il s'affichera dans le jeu de pong (#45).
- **Pong** : rangée de séparations bleu marine au fond de l'aire de jeu, derrière l'adversaire, sur toute la largeur. Les 4 panneaux portent les logos des partenaires en blanc, répartis sur la rangée s'ils sont moins nombreux, à tour de rôle d'un match à l'autre s'ils sont plus nombreux, en partant d'un partenaire tiré au hasard à chaque visite ; les panneaux libres affichent le logo du club, ou son nom (#45).

### Modifié

- **Pong** : table vue légèrement inclinée, en relief (bord avant du plateau, filet tendu entre ses poteaux, ombres). La table reste rectangulaire : trajectoires, rebonds sur les bords, effets et commandes inchangés ; la profondeur est seulement tassée pour libérer le haut de l'écran (#45).

- **Pong** : la roue crantée (pause et réglages) passe au milieu du marqueur, entre les deux scores : elle ne cache plus rien sur la table ni sur les séparations (#45).

## [2.7.0] — 2026-11-23

### Modifié

- **Pong** : la balle accélère un peu plus vite au fil de l'échange (+10 % par frappe au lieu de +8 %) et atteint sa vitesse maximale en 8 frappes environ au lieu de 10 ; vitesses de départ et plafonds inchangés (#49).

## [2.6.0] — 2026-11-17

### Ajouté

- **Comité directeur** (menu *Mon Club TT*) : fiche par membre avec prénom, nom, photo (médiathèque, recadrée en rond), poste au bureau (postes courants proposés, champ libre), commissions à cocher et ordre d'affichage. Liste de l'admin avec photo, poste et commissions, filtrable par commission.
- **Commissions** (Communication, Matériel, Équipes…) avec un ordre, pour la pastille des membres qui en ont plusieurs.
- Shortcode **`[monclubtt_comite]`** : le bureau (chacun avec son poste), puis les autres membres (« Commission Communication / Équipes »), en cartes avec nom, photo ronde ou initiales aux couleurs du club ; attributs `partie`, `commission`, `surtitre_bureau`, `titre_bureau`, `surtitre_comite`, `titre_comite`, `niveau`, `photos`, `classe`, `vide`.
- **Shortcodes** (menu *Mon Club TT*) : tous les shortcodes du plugin, avec exemples à copier en un clic, attributs, lien vers les données et slugs disponibles sur le site (séries, catégories, commissions).
- Filtre `monclubtt_get_comite` pour le thème et les autres plugins.

## [2.5.0] — 2026-11-16

### Ajouté

- **Deux modes de partage**, choisis réseau par réseau dans la fenêtre « Publier sur les réseaux » :
  - **Partage manuel** (par défaut, pour tous les comptes, y compris un profil Facebook ou un compte Instagram personnels) : texte prêt à copier (avec le lien de l'article pour Facebook), photos téléchargées prêtes à poster (JPEG 4:5 pour Instagram), bouton « Partager… » du téléphone qui envoie les photos à l'appli Facebook ou Instagram après avoir copié le texte, lien de partage Facebook, ouverture d'Instagram, et « Marquer comme publié » (lien facultatif) pour garder l'historique.
  - **Publication automatique** par l'API de Meta, réservée à une Page Facebook et un compte Instagram professionnel relié : un réseau n'y passe qu'une fois validé par « Tester la connexion » et revient au partage manuel si le jeton expire.
- Réglages *Réseaux sociaux* : les deux modes expliqués, conditions de la publication automatique, mode actuel de chaque réseau (mis à jour après le test). Un compte Instagram inutilisable n'empêche plus de valider la Page Facebook.
- Balises Open Graph sur les articles (titre, extrait, image à la une), pour un bon aperçu du lien partagé sur Facebook ; rien si Yoast, Rank Math, SEOPress, All in One SEO, The SEO Framework, Squirrly ou Jetpack les fournit déjà (filtre `monclubtt_open_graph`).

## [2.4.0] — 2026-11-16

### Ajouté

- **Réseaux sociaux › Créer un article** (#40) : le visuel (JPEG 1080 × 1350) va dans la médiathèque et devient l'image à la une d'un **brouillon**, avec un texte alternatif décrivant le visuel. Titre proposé selon le visuel (« Top Progression – novembre 2026 », « Journée 5 : les perfs du week-end »…), contenu en blocs : la légende en paragraphes, puis les données du visuel en liste (lisibles par les moteurs de recherche et les lecteurs d'écran), puis un lien de fin. Rien n'est publié sans passer par l'éditeur.
- Le visuel figure aussi en entier en tête de l'article (bloc Image) : les thèmes recadrent souvent l'image à la une en paysage, ce qui coupait le visuel 4:5. Sur la page de l'article, l'image à la une est alors masquée pour éviter le doublon ; elle reste affichée dans les listes d'articles et les aperçus.
- La liste « En détail » n'est ajoutée que si elle apporte plus que la légende (perfs, résultats, belles) : pour la Top Progression, les paliers ou les cartons pleins, elle la répétait.
- Réglages des articles en bas de la page *Réseaux sociaux* : page du lien de fin (Inscriptions, Séance d'essai…) et son texte, catégorie par type de visuel.
- Un article par visuel et par période (mois, saison ou week-end, et public pour la progression) : un second clic propose d'ouvrir l'article existant ou d'en créer un autre.
- **Publier un article sur Facebook et Instagram** (#41) : boîte « Réseaux sociaux » dans l'éditeur d'un article publié, bouton « Publier sur les réseaux ». Un onglet par réseau, texte pré-rempli depuis l'article et modifiable (Facebook : texte + lien vers l'article ; Instagram : mention « lien en bio » et compteur de 2 200 caractères), choix de 1 à 10 photos (image à la une et images de l'article) avec aperçu du recadrage 4:5.
- Envoi par l'API Graph de Meta : Facebook (photos envoyées non publiées puis message avec `attached_media`), Instagram (un conteneur par image, carrousel au-delà d'une, attente du statut `FINISHED`, puis `media_publish`).
- Historique sur l'article (réseau, lien vers la publication, date, auteur, erreur) et avertissement si l'article a déjà été publié sur ce réseau.
- Réglages *Connexion Meta* en bas de la page *Réseaux sociaux* (mode expert : app Meta du club) : identifiant de la page, du compte Instagram pro, jeton de page longue durée (non chargé automatiquement), bouton « Tester la connexion », alerte dans l'admin quand le jeton n'est plus valide. Messages d'erreur compréhensibles (jeton expiré, ratio ou format refusé, compte non relié, site non public).
- Taille d'image `monclubtt-instagram` (JPEG 1080 × 1350) ; une image plus ancienne, plus petite ou en PNG est recadrée et convertie à la demande.
- `readme.txt` : section « External services » (API FFTT et API Graph de Meta).

## [2.3.2] — 2026-11-15

### Corrigé

- Appli d'équipe depuis Samsung Internet : l'appli qu'il fabrique est bloquée par Google Play Protect (« Appli non sécurisée bloquée », conçue pour une version plus ancienne d'Android). Le bandeau propose désormais « Ouvrir dans Chrome », qui installe une appli acceptée, au lieu du bouton « Installer ».
- Bandeau sur petit écran : le bouton passe sous le texte au lieu de l'écraser.

## [2.3.1] — 2026-11-15

### Ajouté

- `[monclubtt_dates format="cartes"]` : une carte par date (jours en gros, mois dessous), la prochaine marquée `is-prochain`, et attribut `classe` pour reprendre le style du thème.

## [2.3.0] — 2026-11-15

### Ajouté

- **Appli d'équipe** : sur mobile, une page `[monclubtt_equipe]` peut être ajoutée à l'écran d'accueil. Manifest propre à chaque page (« Équipe 3 » sous l'icône, « Équipe 3 · US Talence » en nom complet, logo carré du club ou icône du site, couleur primaire). Bandeau en bas de page au tutoiement : bouton « Installer » sur Android (Chrome, Edge, Samsung Internet), mode d'emploi sur iPhone et Firefox Android ; jamais sur ordinateur ; fermé, il ne revient pas avant 30 jours.
- Adresse stable `/?monclubtt_appli=M3` vers la page actuelle d'une équipe : l'icône installée survit au changement de phase.
- Attributs `appli="non"`, `nom_appli` et `nom_court` du shortcode `[monclubtt_equipe]`, réglage *Réglages › Écran d'accueil* pour tout désactiver.
- Pages d'équipe : pastille « N nouveaux résultats depuis ta dernière visite » et rencontres surlignées (mémoire du navigateur).

### Modifié

- Classements et résultats de poule : cache de 30 minutes du samedi midi au dimanche soir (au lieu du renouvellement de 8 h et 13 h), pour qu'un résultat saisi le samedi soir apparaisse le soir même.

### Corrigé

- L'icône du menu d'administration garde ses couleurs malgré le svg-painter de WordPress (#36).

## [2.0.0] — 2026-11-13

### ⚠ Changements incompatibles

- PHP 8.4 et WordPress 6.4 minimum.

### Ajouté

- **Gestion des équipes** : l'extension TT Team Planner est intégrée au plugin (menu *Mon Club TT › Gestion des équipes*), avec l'application du staff, la PWA, les liens magiques, les relances par e-mail et l'import des rencontres jouées. Tant que TT Team Planner est actif, elle reste en pause et la page demande de le désactiver.
- Import des données de TT Team Planner : depuis son fichier d'export JSON ou directement depuis ses tables encore présentes sur le site. Export JSON de la gestion des équipes, réimportable.
- Réglage « Nom du club », repris par l'application, ses e-mails et les visuels réseaux sociaux.

### Modifié

- Menu d'administration réorganisé : *Données FFTT* (onglets Joueurs, Équipes et Connexion), *Calendrier*, *Réseaux sociaux*, *Pong*, *Réglages*. Les identifiants de l'API FFTT, la synchronisation et les logs passent dans l'onglet Connexion, l'option « Photos des joueurs » dans l'onglet Joueurs, les réglages du jeu dans *Pong*. *Réglages* ne garde que l'identité du club (logo, couleurs).
- Chaque page enregistre uniquement ses propres réglages.
- Les joueurs de la gestion des équipes sont mis à jour à chaque synchronisation des données FFTT (plus de synchronisation séparée).
- Les anciennes adresses des pages *Joueurs* et *Equipes* redirigent vers l'onglet correspondant.
- Logs de l'API FFTT désactivés par défaut : une case dans l'onglet Connexion les active le temps de diagnostiquer un problème. Les désactiver efface le journal.

## [1.22.2] — 2026-11-12

### Sécurité

- Feuilles de match (action AJAX publique `monclubtt_feuille_match`) : seules les rencontres jouées des poules des équipes du club peuvent être demandées. Un identifiant quelconque était auparavant transmis à l'API FFTT avec les identifiants du club et mis en cache, ce qui permettait à un visiteur de saturer le site et l'accès à l'API (#27).
- Cache de l'API : un appel en échec n'est plus enregistré dans `wp_options`.
- Import du calendrier : réservé aux éditeurs et administrateurs. Un contributeur pouvait publier des événements, modifier ceux des autres (titres, dates, liens) et mettre la saison à la corbeille. Chaque événement existant n'est désormais modifié ou supprimé que si l'utilisateur en a le droit (#28).
- API FFTT : l'initialisation n'a plus lieu à chaque affichage de page, mais seulement avant un vrai appel réseau, au plus une fois par jour (et après une synchronisation ou un changement d'identifiants). Les visiteurs ne déclenchent plus d'écriture dans les logs, qui ne sont plus chargés à chaque requête. Délai de 10 s pour les appels déclenchés par un visiteur (#29).
- Widget « Synchronisation » du tableau de bord réservé aux administrateurs (#30).
- Mot de passe de l'API FFTT masqué par défaut, avec un bouton « œil » pour l'afficher (#30).
- Pages d'équipe générées : identifiants de division et de poule acceptés seulement s'ils sont numériques (#30).

### Ajouté

- Réglage « Matchs partagés du jeu de pong » : supprime les liens de partage et leurs images, par exemple si un nom inapproprié circule (#30).

### Modifié

- Jeu de pong : en IPv6, la limite d'envoi s'applique au préfixe /64 du visiteur, et non plus à chacune de ses adresses (#30).

## [1.22.1] — 2026-11-12

### Corrigé

- Menu *Mon Club TT* : l'entrée des réglages avait disparu et le Calendrier passait en tête. Les réglages reviennent en premier et les entrées du calendrier sont regroupées à la suite.
- Import du calendrier : la case « Vérifier seulement », cochée par défaut, transformait l'import en simple vérification sans rien enregistrer. Elle est remplacée par deux boutons, **Importer** et **Vérifier sans importer**.

## [1.22.0] — 2026-11-12

### Ajouté

- Calendrier du club (*Mon Club TT › Calendrier*) : événements avec dates, horaire, lieu, lien et note, rangés par série (tours du Grand Prix, stages…), par catégorie et par saison. Saisie dans l'admin ou import du tableur de la saison (CSV `;` ou `,`, ou JSON de l'ancien calendrier) ; un nouvel import met à jour les événements déjà importés sans effacer le lieu, le lien ni la note complétés dans l'admin, et peut mettre à la corbeille ceux qui ont disparu du tableur. Un mode « Vérifier seulement » montre le résultat sans rien enregistrer.
- Shortcode `[monclubtt_calendrier]` : agenda de la saison (mois ou liste, filtres par catégorie, période, détail), téléchargement `.ics` et abonnement Apple Calendrier / Outlook / Google Agenda qui suit les changements du club.
- Shortcode `[monclubtt_prochain]` : prochain rendez-vous d'une série, qui passe tout seul au suivant ; en `format="texte"`, un seul champ (date, numéro du tour, « 1er », lieu, lien) à glisser dans le texte d'une page.
- Shortcode `[monclubtt_dates]` : dates de la saison d'une série (prochaine en avant, passées grisées) ; avec plusieurs séries, tableau par mois.
- Flux iCalendar `?monclubtt_calendrier=ics` et filtre `monclubtt_get_evenements` pour les autres plugins.

## [1.21.1] — 2026-10-09

### Modifié

- Liste des joueurs sur mobile : sous 600 px, le tableau à 7 colonnes débordait et faisait défiler toute la page en largeur. Il est remplacé par une carte par joueur avec le classement, les points actuels (mensuels, arrondis à l'entier inférieur) et les progressions du mois et de la saison. Un menu « Trier par » remplace le tri par colonne et le filtre Hommes / Femmes s'applique aussi aux cartes. Le tableau reste inchangé sur ordinateur.

## [1.21.0] — 2026-10-08

### Ajouté

- Jeu de pong : lifté et coupé. Un geste vers l'avant au moment de la frappe (ou la flèche haut) donne du lifté, un geste vers l'arrière (ou la flèche bas) du coupé : la balle accélère ou freine jusqu'à 30 % après son rebond sur la table. Le sillage de la balle est orangé pour le lifté, bleuté pour le coupé, et l'adversaire en fait aussi.
- Jeu de pong : service rapide au bon moment. La première touche lance la balle, qui part seule en fin de lancer ; une seconde touche dans les 100 dernières millisecondes du lancer donne un service rapide, trop tôt un service mou. L'adversaire sert aussi rapide de temps en temps.

## [1.20.3] — 2026-10-08

### Modifié

- Jeu de pong : les victoires des visiteurs hors club entrent désormais au tableau des meilleurs scores, avec la mention « hors club » à côté de leur prénom. Le tableau peut toujours être vidé dans les réglages en cas d'entrée douteuse.

## [1.20.2] — 2026-10-08

### Modifié

- Partage Instagram d'un match de pong : Instagram ne garde que l'image, le texte et le lien du match sont donc copiés dans le presse-papier au clic, avec une aide pour les coller en légende ou dans un sticker « Lien » en story (le lien est affiché si la copie échoue).

## [1.20.1] — 2026-10-08

### Modifié

- Jeu de pong : équilibrage revu. Le niveau Normal est un peu plus exigeant (adversaire plus rapide et plus précis qu'en 1.17.1), le niveau Expert plus abordable (il rate désormais quelques balles, réagit et lit l'effet moins bien, balle un peu moins rapide).
- Jeu de pong : l'effet donné par le joueur est environ un tiers plus fort (courbe plus marquée) ; celui de l'adversaire ne change pas.

## [1.20.0] — 2026-10-08

### Ajouté

- Jeu de pong : sur mobile (écran tactile de 820 px de large au plus), le jeu passe en plein écran au lancement du match, et le quitte au retour au choix de l'adversaire. Pas dès le chargement de la page : les navigateurs ne l'autorisent qu'après un geste du visiteur. Si le visiteur quitte le plein écran lui-même, il n'est plus imposé pendant sa visite.

## [1.19.1] — 2026-10-08

### Corrigé

- Jeu de pong : roue crantée redessinée (6 dents régulières, centre évidé), l'ancienne était déformée.

## [1.19.0] — 2026-10-08

### Modifié

- Jeu de pong : la barre sous la table (changer d'adversaire, plein écran, son, musique) est remplacée par une roue crantée dans le coin haut droit de la table. Elle ouvre un panneau « Pause » qui fige le match : Reprendre, effets sonores, musique, plein écran (avec leur état) et Changer d'adversaire. Touche P ou Échap pour ouvrir ou fermer. La table gagne la hauteur de l'ancienne barre.
- Jeu de pong : contre un joueur du club, la force de l'adversaire dépend de l'écart de points avec le joueur choisi (la médiane du club pour un visiteur) : 5 % par tranche de 150 points, ±20 % au plus, sur sa vitesse et sa précision. Top 10 et invité gardent le niveau de base.

## [1.18.0] — 2026-10-08

### Ajouté

- Jeu de pong : compteurs « parties jouées » (chaque match lancé, « Rejouer » compris) et « parties terminées » (match allé jusqu'au bout), affichés dans les réglages avec le taux de parties terminées et la date de départ, et remise à zéro possible.

## [1.17.1] — 2026-10-07

### Modifié

- Jeu de pong : l'option visiteur passe en haut de l'écran de choix, en un lien discret sous le titre (« Pas du club ? Joue sous ton prénom », ou « Rejoue en tant que … » quand un prénom est déjà retenu) qui déplie le formulaire.
- Jeu de pong : niveau Normal plus abordable. L'adversaire se déplace moins vite, réagit plus tard, lit moins bien l'effet et vise moins juste ; balle un peu plus lente. Le niveau Expert ne change pas.

## [1.17.0] — 2026-10-07

### Ajouté

- Jeu de pong : un visiteur qui n'est pas du club peut jouer sous son prénom (20 caractères au plus), avec un avatar dessiné de joueur ou de joueuse. Son prénom est retenu sur son appareil. Il peut partager ses matchs, mais ses victoires n'entrent pas au tableau des meilleurs scores, réservé aux joueurs du club.

## [1.16.0] — 2026-10-07

### Ajouté

- Réglage « Photos des joueurs » : décoché, plus aucun visage sur le site (podium, jeu de pong et ses images de partage, visuels réseaux sociaux), avatars dessinés pour tous, adversaires du top 10 compris. La page Joueurs de l'administration montre toujours les photos, pour suivre celles qui manquent.
- Réglage « Top 10 mondial dans le jeu de pong » : décoché, on ne joue que contre les joueurs du club (et l'invité d'un shortcode).

## [1.15.1] — 2026-10-05

### Corrigé

- Visuel « Résultats des équipes » : une équipe exempte apparaissait comme un nul 0-0. Elle n'a plus ni résultat ni score, « EXEMPT » remplace l'adversaire, et elle n'entre plus dans le bilan V / N / D ni dans celui du texte de publication.

## [1.15.0] — 2026-10-05

### Modifié

- Visuels réseaux sociaux : un seul format, portrait 4:5 (1080 × 1350), affiché en entier dans le fil Instagram comme dans celui de Facebook. Les formats carré et story disparaissent ; mises en page (podium, listes) adaptées à la nouvelle hauteur.

### Corrigé

- Visuel « Résultats des équipes » : seules 7 équipes s'affichaient. 10 équipes tiennent désormais sur une colonne ; au-delà, la liste passe sur deux colonnes de cartes (adversaire sur une seconde ligne quand la place le permet), 16 équipes en tout, la dernière case annonçant « + N autres équipes » s'il en reste.

## [1.14.0] — 2026-10-05

### Modifié

- Podium Top Progression (page joueurs) et visuel réseaux sociaux du podium : nouveaux joueurs détaillés du pong, en pose de victoire (debout, poing serré, raquette levée), tête photo agrandie d'environ 25 %.
- Raquette plus ovale, dans le jeu de pong aussi.

### Ajouté

- Podium du site : les têtes suivent le curseur (ou le doigt posé sur le podium), pivotent et tournent légèrement vers lui, les pupilles des têtes dessinées suivent aussi ; retour à la pose de repos après 2,5 s sans mouvement. Têtes fixes si l'appareil demande moins d'animations.

## [1.13.0] — 2026-10-05

### Ajouté

- Jeu de pong : champ « Pays » pour chaque adversaire du top 10 (16 sélections proposées, prérempli pour le classement actuel) ; le joueur porte une tenue aux couleurs de sa sélection, inspirée du drapeau (mini-drapeau sur la poitrine). Attribut `adversaire_pays` pour l'adversaire imposé. Sans pays, couleur secondaire du club.

### Modifié

- Jeu de pong : nouveaux personnages, dessinés en position de match (jambes fléchies, contour, ombrage, maillot à liserés, chaussures) avec la raquette tenue dans le poing (plateau à bande de chant, manche évasé, rouge en coup droit, noir en revers). Pose de coup droit ou de revers à chaque frappe, tête agrandie d'environ 30 %, ombre au sol, adversaire derrière la table. Zone de frappe inchangée.
- Les réglages enregistrés avant l'arrivée du champ pays reprennent le pays du joueur par défaut de même nom.

## [1.12.0] — 2026-10-05

### Ajouté

- Jeu de pong : bouton « Plein écran » (API Fullscreen quand le navigateur la permet, sinon le jeu couvre la fenêtre, iPhone compris ; sortie par le même bouton ou Échap).
- Jeu de pong : musique de fond en boucle, réglage « Musique du jeu de pong » (fichier audio de la médiathèque ou adresse d'un fichier MP3/OGG/M4A/WAV). Elle démarre au premier toucher et se coupe avec un bouton ; le choix du visiteur (musique, effets sonores) est mémorisé sur son appareil.

### Modifié

- Jeu de pong : l'écran de jeu (marqueur, table, boutons) tient toujours dans la hauteur visible de la fenêtre (100vh, barres du navigateur mobile déduites) ; marqueur compact quand la fenêtre est basse (téléphone en paysage) ; plein écran, effets sonores et musique en boutons à pictogramme.

## [1.11.0] — 2026-10-04

### Ajouté

- Shortcode `[monclubtt_pong]` : jeu de ping vu du dessus, aux couleurs du club, jouable au doigt sur mobile, à la souris ou au clavier.
  - Choix du joueur parmi les licenciés (têtes détourées, liseré blanc de 6 px), puis de l'adversaire : top 10 mondial messieurs et dames, joueurs du club ou au hasard ; niveaux Normal et Expert. Attribut `adversaire` pour imposer un invité.
  - Raquette = personnage du podium en pose de jeu ; balle qui accélère à chaque frappe et prend une courbe selon le déplacement de la raquette à l'impact.
  - Marqueur à fiches papier, règles du ping (11 points, 2 d'écart, service tous les 2 points), une manche par défaut (`manches` = 1, 3 ou 5), son à chaque point gagné.
  - Tableau des 10 meilleures victoires commun à tous les visiteurs, vidable dans les réglages.
  - Partage en fin de partie (Facebook, Instagram, X, WhatsApp) avec une image Open Graph générée pour chaque match, qui invite à jouer ; le lien partagé ouvre le jeu sur un défi (même adversaire, même niveau, verdict en fin de partie).
- Réglage « Adversaires du jeu de pong » : top 10 mondial messieurs et dames (noms comme sur le site de la WTT, photo de la médiathèque, légende = crédit affiché dans « Crédit photo »).
- Démo WordPress Playground (`demo/playground/`, hors ZIP).

## [1.10.0] — 2026-10-01

### Modifié

- Les photos des joueurs sont inclinées aléatoirement entre -20° et 20° (podium de la liste des joueurs, podium et listes des visuels réseaux sociaux), au lieu d'angles fixes : les visages n'ont plus tous la même orientation.

## [1.9.2] — 2026-09-30

### Corrigé

- Tous les licenciés validés sont affichés : ceux qui n'ont pas encore de points mensuels (nouveaux licenciés, arrivées au club) étaient masqués alors qu'ils ont des points officiels. Leur progression reste vide tant que la FFTT n'a pas de base de comparaison, pour ne pas fausser le Top Progression.
- La bande de stats de la page joueurs indique le nombre de licenciés au lieu des joueurs classés.

## [1.9.1] — 2026-09-30

### Corrigé

- Les joueurs qui n'ont pas repris leur licence pour la saison en cours ne sont plus affichés (liste des joueurs, podium, top progression, synchronisation). Seules les licences validées sont retenues, comme dans l'appli FFTT.

## [1.9.0] — 2026-09-28

### Ajouté

- Filtre `monclubtt_get_feuille_rencontre` : les plugins tiers peuvent lire la feuille de match d'une rencontre (joueurs et parties) depuis le cache, sans appel API supplémentaire. Utilisé par TT Team Planner 1.6.0 pour importer les rencontres jouées.

## [1.8.0] — 2026-09-26

### Modifié

- Les tableaux du site (équipes, rencontres, feuilles de match, joueurs) utilisent les couleurs primaire et secondaire du club au lieu du bleu marine par défaut : en-têtes, légendes, lignes alternées, survol, équipe du club, vainqueurs et couleurs hommes / femmes.

## [1.7.0] — 2026-09-26

### Ajouté

- Visuels réseaux sociaux « Dernier week-end de championnat », calculés à partir des mêmes feuilles de match que les top perfs (aucun appel API supplémentaire hors classements de poule) :
  - **Résultats des équipes** : score, adversaire, bilan V / N / D, et pastille « Leader » pour une équipe en tête de sa poule
  - **Carton plein** : joueurs ayant gagné toutes leurs parties en simple du week-end (2 au minimum), sur deux colonnes pour que tout le monde apparaisse
  - **Victoires à la belle** : parties gagnées en 5 sets avec le détail des sets, remontadas (menés 0-2) puis belles gagnées aux avantages en tête
- Visuel « Nouveaux paliers » du mois : joueurs dont les points mensuels passent une centaine (1600, 1700…), avec leur nouveau classement ; le plancher de 500 pts est ignoré
- Texte de publication pré-rempli pour chaque nouveau visuel

### Modifié

- Les listes des visuels rétrécissent leurs lignes pour tout faire tenir, et signalent « + N autres » au-delà de la taille lisible

---

## [1.6.5] — 2026-09-25

### Retiré

- Écusson du club sur le maillot des joueurs du podium (site et visuels), trop petit pour être lisible. Le logo du club reste affiché dans l'en-tête des visuels réseaux sociaux ; la couleur de maillot est conservée

---

## [1.6.4] — 2026-09-25

### Ajouté

- Réglage « Logo du club » (médiathèque), avec repli sur l'icône du site : écusson sur le maillot des joueurs du podium (site et visuels réseaux sociaux) et logo de l'en-tête des visuels
- Couleur « Maillot des joueurs » dans les couleurs du club, appliquée aux joueurs du podium

---

## [1.6.3] — 2026-09-25

### Modifié

- Les couleurs primaire, secondaire et de fond deviennent des réglages du plugin (« Couleurs du club », page Mon Club TT) ; la page Réseaux sociaux les affiche avec un lien vers les réglages. Les couleurs choisies en 1.6.2 sont reprises
- Le podium « Top Progression » du site utilise les couleurs du club : blocs en couleur primaire, pastilles de gain, bandeau et prénoms féminins en couleur secondaire (le fond reste réservé aux visuels)

---

## [1.6.2] — 2026-09-25

### Ajouté

- Visuels réseaux sociaux : choix des couleurs primaire, secondaire et de fond, enregistrées pour le club (bouton « Couleurs par défaut ») ; texte et teintes déduits automatiquement pour rester lisibles sur fond clair comme foncé
- Top perfs : numéro de journée en accent (« J1 ») et résumé du week-end (perfs, joueurs, points gagnés)

### Modifié

- Nouvelle mise en page des visuels : fond uni, logo cerclé et nom du club, très gros titre, pastille de date prolongée d'un filet, perfs en cartes teintées avec carré de rang, pied avec filet et nom du club

---

## [1.6.1] — 2026-09-25

### Ajouté

- Page Réseaux sociaux : texte de publication pré-rempli d'après le visuel (podium ou liste des perfs), modifiable, avec un bouton pour le copier

---

## [1.6.0] — 2026-09-25

### Ajouté

- Page d'admin « Réseaux sociaux » : génération de visuels prêts à poster (PNG carré 1080 × 1080 ou story 1080 × 1920), dessinés dans le navigateur (canvas, sans GD / Imagick), avec aperçu puis téléchargement
- Visuel « Top Progression » (mois ou saison, filtre Tous / Hommes / Femmes) reprenant le podium du widget, avec les photos détourées des joueurs
- Visuel « Top perfs » du dernier week-end de championnat par équipes : victoires contre mieux classé lues sur les feuilles de match, regroupées par joueur, points gagnés au barème FFTT
- Premiers tests unitaires PHPUnit (`composer test`) sur le calcul des perfs

---

## [1.5.0] — 2026-09-25

### Ajouté

- La page des joueurs est structurée comme un effectif de club : le podium « Top Progression » en tête, puis une bande de stats club (joueurs classés, meilleur classement, progression moyenne, joueurs en hausse sur le mois ; progression moyenne sur la saison hors compétition), puis le tableau triable
- La photo détourée du joueur apparaît en vignette devant son nom dans le tableau (initiales en repli)
- Puces de filtre Tous / Hommes / Femmes sur la liste mixte : elles filtrent le tableau, la bande de stats et le podium

---

## [1.4.0] — 2026-09-25

### Ajouté

- Possibilité d'associer une photo à chaque joueur depuis la liste de l'admin (médiathèque WordPress, indexée par numéro de licence). La photo est réutilisable par les autres composants via le hook `monclubtt_get_joueurs`
- Le widget « Top Progression » pose la photo détourée du joueur en sticker (liseré blanc et ombre portée) à la place de l'avatar dessiné ; repli automatique sur l'avatar dessiné lorsqu'aucune photo n'est associée

---

## [1.3.0] — 2026-09-23

### Corrigé

- Le début de saison était calculé à partir de septembre au lieu du 1er juillet, date réelle de début de saison FFTT

### Ajouté

- Le widget « Top Progression » et les colonnes de progression mensuelle sont masqués en juillet, août et septembre : aucune compétition n'a encore eu lieu depuis le début de saison, ces données n'ont donc pas de sens durant cette période
- Réglage permettant d'exclure manuellement des joueurs (par numéro de licence) de la liste des joueurs : la FFTT ne fournit aucun champ fiable pour détecter qu'un licencié a quitté le club, son API continue de le rattacher au club même après son départ
- Bouton « Retirer de la liste » sur chaque ligne de l'admin Joueurs, pour exclure un joueur en un clic sans éditer les réglages à la main

---

## [1.2.4] — 2026-09-20

### Corrigé

- Lorsqu'une équipe était exempte sur une journée, le nom de l'adversaire manquant s'affichait « Array » (avec un avertissement PHP `Array to string conversion`) au lieu de « Exempt ». L'API FFTT renvoie un élément `<equb/>` vide, que la conversion `json_decode(json_encode($xml), true)` transforme en tableau vide ; `esc_html()` castant son argument en chaîne, ce tableau s'affichait littéralement. Les champs scalaires venant de l'API passent désormais par `monclubtt_api_texte()`, qui les normalise et accepte une valeur de repli
- Dans le classement, un nom d'équipe vide renvoyé par l'API faisait surligner **toutes** les lignes comme étant l'équipe du club : la comparaison `preg_match()` se réduisait à `//`, qui correspond à n'importe quelle chaîne. Elle est remplacée par une recherche de sous-chaîne explicite, sans effet de bord sur un champ vide

---

## [1.2.3] — 2026-09-20

### Corrigé

- Le menu du plugin avait disparu de l'admin en 1.2.2 : la garde anti-redéclaration ajoutée dans cette version était placée *avant* la déclaration de classe. Or PHP lie les classes déclarées au premier niveau d'un fichier dès la compilation, avant d'exécuter la moindre instruction : `class_exists()` était donc toujours vrai et le `return` intervenait avant le `new MonClubTT_Plugin()` de fin de fichier, si bien qu'aucun hook n'était enregistré. Les gardes englobent désormais la déclaration (`if (!class_exists()) { class … }`), seul emplacement qui protège réellement — c'est déjà l'idiome utilisé par `AccesFFTTApi` et `ParametresPlugin`. Même correction sur les six modèles concernés, où la garde était inopérante

---

## [1.2.2] — 2026-09-20

### Corrigé

- La date de « Dernière synchronisation » (widget tableau de bord et page de réglages) ainsi que toutes les dates de « Dernière mise à jour » du cache s'affichaient en UTC et non dans le fuseau horaire du site : décalage de -2h à Paris en été, -1h en hiver. Le formatage passe désormais par `wp_date()`, qui applique l'option « Fuseau horaire » de WordPress (changement d'heure inclus)
- Le délai « il y a X » affiché sous la dernière synchronisation était gonflé du même décalage (`human_time_diff()` comparait un horodatage UTC à un horodatage déjà décalé)

### Modifié

- Toutes les classes et fonctions du plugin sont protégées contre la redéclaration (`class_exists` / `function_exists`) : une seconde copie du plugin présente sur l'installation ne provoque plus d'erreur fatale. Les gardes obsolètes de `MonClubTT_Joueur` et `MonClubTT_Joueurs`, restées sur les anciens noms de classes après le renommage, sont corrigées

---

## [1.2.1] — 2026-09-18

### Corrigé

- La création/suppression en masse des pages d'équipe depuis l'écran admin « Les équipes » ne faisait rien silencieusement : les données d'équipe étaient mal sanitizées (`sanitize_text_field()` appliqué sur des sous-tableaux entiers au lieu de chaque champ), ce qui vidait `iddiv` et faisait ignorer chaque ligne sans remonter d'erreur

---

## [1.2.0] — 2026-07-06

### Corrigé

- Certaines équipes (ex. 2, 3, 4) n'apparaissaient plus dans la synchronisation : les équipes sont désormais dédupliquées par poule (iddiv/idpoule) et non par nom, ce qui évitait qu'une même équipe engagée dans plusieurs épreuves s'écrase elle-même

### Ajouté

- Message clair « Poule indisponible » (avec illustration) affiché lorsque la fédération retire les poules de son API (fin de saison, entre deux phases), au lieu d'un bloc vide
- Le listing des joueurs est trié par défaut par points officiels décroissants

---

## [1.1.0] — 2026-07-03

### Modifié

- Les joueurs sans points mensuels (0) sont désormais exclus de la synchronisation manuelle et des listes front/admin

---

## [1.0.0] — 2026-05-30

Première version stable. Refonte complète du plugin original.

### Ajouté

- **Feuilles de match** — clic sur un résultat pour afficher composition + résultats partie par partie (chargement AJAX, cache 7 jours)
- **Génération automatique de pages WordPress** par équipe depuis l'admin (corbeille réversible, bidirectionnel)
- **Filtre sénior championnat** — seules les équipes de championnat sénior par équipes sont affichées
- **Synchronisation manuelle** avec logs d'API en temps réel dans l'admin
- **Widget tableau de bord** avec bouton de synchronisation rapide
- **Badges de progression** mensuelle et annuelle sur la liste des joueurs
- **Design tableau unifié** — classement, résultats et joueurs partagent le même style
- **Cache transients** avec durées adaptées à chaque type de données
- **Hooks WordPress** pour exposer les données aux autres plugins (`monclubtt_get_joueurs`, `monclubtt_get_equipes`, `monclubtt_get_classement_poule`, `monclubtt_get_rencontres_poule`)
- **AJAX public** pour les feuilles de match (visiteurs non connectés)

### Corrigé

- Shortcodes `[equipe iddiv="" idpoule=""]` vides à cause de sections CDATA non parsées (`LIBXML_NOCDATA`)
- Appels API N+1 remplacés par un seul appel `xml_licence_b.php` par club
- Encodage ISO-8859-1 / UTF-8 des réponses XML FFTT

### Technique

- PHP ≥ 7.4, WordPress ≥ 5.0
- API FFTT Smartping 2.0 (`www.fftt.com`)
- Auth HMAC-SHA1
- jQuery + tablesorter pour le front
