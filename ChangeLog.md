## LoginPlus

[comment]: <> (TODO)
[comment]: <> (Meilleure saisie texte + taille & alignement + substitutions)

### 3.2.2
* FIX - Champs encadrés : le code de sécurité a son icône dans le champ et la même hauteur que les autres champs

### 3.2.1
* FIX - Vue mobile : la position, la largeur et l'espace avec le bord ne s'appliquent plus sur mobile (boîte flottante sur la largeur de l'écran, panneau fixe sur tout l'écran), champs centrés sur toute la largeur de la boîte, en 16 px pour éviter le zoom du téléphone

### 3.2.0
* NEW - Texte de l'encart mis en forme : gras, italique, souligné, barré, liens, listes (éditeur simple dans le studio, aussi dans l'aperçu avec les raccourcis clavier) ; les textes existants gardent leurs retours à la ligne

### 3.1.0
* NEW - Nouvelle interface d'administration : une page à trois onglets (Page de connexion, Maintenance, Messages d'accueil) avec l'état de chaque partie
* NEW - Page de connexion : aperçu en direct de la vraie page (même feuille de styles), écrans Connexion / Mot de passe oublié / Code de vérification / Erreur / Maintenance, tailles ordinateur / tablette / mobile
* NEW - Clic sur une partie de l'aperçu pour ouvrir ses réglages, un seul enregistrement (Ctrl+S) avec le nombre de réglages modifiés
* NEW - Réglages exposés : masquer le formulaire (connexion externe uniquement), afficher la version de Dolibarr, aperçu du bouton de connexion externe
* NEW - Maintenance : confirmation avant activation, aperçu de la page de connexion pendant la maintenance
* NEW - Messages d'accueil : liste filtrée (en cours, période terminée) avec recherche, édition à côté de la liste, lectures par utilisateur (lus / pas encore lus / affichages), aperçu de la fenêtre
* NEW - Images au format WebP acceptées
* NEW - Boîte flottante : placement à gauche, au centre ou à droite de la page (distance avec le bord réglable de 20 à 160 px, de 0 à 160 px pour le panneau fixe)
* NEW - Édition directe dans l'aperçu : glisser la boîte pour la placer, poignées pour l'espace avec le bord, l'arrondi et la largeur du panneau, textes de l'encart modifiables sur place, image déposée sur le logo, l'encart ou le fond
* NEW - Couleurs du formulaire simplifiées : fond de la boîte, couleur principale et texte (clair ou foncé automatiquement selon le fond), les autres couleurs en découlent, boutons de connexion externe compris ; détail de chaque couleur repliable, une couleur modifiée à la main n'est plus recalculée (bouton « Recalculer »)
* NEW - Champs du formulaire encadrés (plus grands, icône dans le champ) ou avec un trait en bas
* NEW - Formes de fond regroupées par famille, avec leur orientation
* NEW - Pipette pour prendre une couleur à l'écran (Chrome, Edge)
* FIX - Panneau fixe collé au bord : pas d'arrondi du côté collé, aucun arrondi s'il est centré
* FIX - Champs de la page de connexion : seul le trait du bas change de couleur au focus, sans cadre ajouté par le thème
* FIX - Panneau fixe : la position « Centre » centre bien le panneau
* FIX - « Libellés au-dessus » : le libellé est bien affiché au-dessus du champ, et non à sa gauche
* FIX - Feuilles de styles et scripts du module rechargés par le navigateur après une mise à jour (numéro de version dans l'adresse)
* MAJ - Police Sora embarquée dans le module (licence SIL OFL) : plus d'appel à Google Fonts, ni dans l'administration ni sur la page de connexion
* FIX - Modification d'un message réservée à son auteur et aux administrateurs (contrôle côté serveur)
* FIX - Envoi d'image refusé par Dolibarr (antivirus, droits) correctement signalé
* REMOVE - Anciennes feuilles de styles et images de l'administration, traductions inutilisées

### 3.0.0
* MAJ - Compatibilité Dolibarr 24 et 25 (Dolibarr 21 minimum)
* NEW - Double authentification du cœur (TOTP, Dolibarr 25) : saisie du code, annulation et soumission automatique
* NEW - Connexion par passkey (Dolibarr 25)
* NEW - Captcha : gestion des captchas du cœur (standard et modules de captcha)
* NEW - Œil d'affichage du mot de passe, autocomplétion des champs (gestionnaires de mots de passe)
* NEW - Lien vers le centre d'aide, contenu de la page d'accueil ($main_home) et hooks getLoginPageExtraContent / getPasswordForgottenPageExtraContent
* NEW - Retour automatique au template du cœur si la personnalisation est désactivée ou si seule l'authentification OpenID Connect est active
* NEW - Traduction anglaise complète, libellés du module, des droits et des menus traduits
* MAJ - La page « Mot de passe oublié » utilise directement le template du module : plus de copie dans le thème (suppression possible de l'ancienne copie)
* MAJ - Mode maintenance géré par le hook llxHeader (le trigger est supprimé), déconnexion avec jeton CSRF
* MAJ - Messages d'accueil : destinataires calculés en PHP (plus de fonctions JSON SQL, compatible MariaDB / PostgreSQL), index sur l'entité
* MAJ - Templates réécrits : variables CSS, échappement systématique, plus de $conf->global
* FIX - Bouton Google OAuth (valeur attendue par le cœur)
* FIX - Page « Mot de passe oublié » : identifiant conservé, lien de retour, champs désactivés selon le mode d'authentification
* FIX - Filtrage des paramètres de configuration (couleurs hexadécimales, entiers bornés, valeurs autorisées)
* FIX - Option OpenID Connect : image du bouton et gestion de l'erreur invalid_grant
* REMOVE - Google Analytics / Adsense de la page de connexion
* REMOVE - Code mort (anciens thèmes prédéfinis, onglets)

### 2.0.2
* FIX - Sécurité : messages d'accueil, identifiants convertis en entiers et valeurs échappées dans toutes les requêtes SQL
* FIX - Sécurité : un utilisateur ne peut marquer comme lus que les messages qui lui sont destinés (jeton CSRF vérifié)
* FIX - Sécurité : messages limités à l'entité courante (lecture, modification, suppression)
* FIX - Sécurité : échappement des messages, titres et textes affichés (pages de connexion, administration, pop-up)
* FIX - Sécurité : seules des couleurs hexadécimales sont injectées dans le CSS des pages de connexion
* FIX - Sécurité : la suppression d'image ne peut vider que les constantes d'image du module
* FIX - Suppression de constantes de test écrites par index.php

### 2.0.1
* NEW - Soumission automatique TwoFactor à la saisie
* REMOVE - Fichiers js obsolètes

### 2.0.0
* MAJ - Upload plus simple des images (dossier medias)
* MAJ - Nouvelles options de personnalisation
* MAJ - Pages admins améliorées
* MAJ - Paramètres supplémentaires pour copier et supprimer le tpl passwordforgotten
* NEW - Nouvelle page de personnalisation - Preview
* NEW - Logo Alternatif
* NEW - Compatible OpenID Connect && Google OAuth
* NEW - Personnalisation des boutons externes 
* NEW - LOGINPLUS_HIDE_ALLFORM = 1 pour masquer complètement les champs du formulaires
* REMOVE - Suppression des templates avec Copyright
* REMOVE - Onglet Documentation - obsolète

### 1.5.4
* FIX - Correction erreur log trigger 
* FIX - Correction erreur log loginplusAdminPrepareHead

### 1.5.3
* MAJ - Mise à jour de la page admin "Apparence"
* MAJ - Conversion $conf->global en getDolGlobal(Int|String)
* FIX - Correction des erreurs de logs loginMsg::getUserMsgs()

### 1.5.2 (24/05/2023) 
* MAJ - Mise à jour Descripteur module
* FIX - Remove skeleton call
* MAJ - Add DOLPGS CSS

### 1.5.1 (11/02/2023) 
* FIX - Correction PHP 8 
* FIX - Corrections Multicompany (On ne peut plus selectionner les utilisateurs des autre entités depuis l'entité maitre, car les messages ne se voyaient pas. Possibilité de dev pour que cela fonctionne, a l'ajout d'un nouveau message, laisser la possibilité de voir tout les users de chaque entité et verifier les entités a l'ajout du message. Le dupliquer avec l'entité de chaque user si besoin.)

### 1.5 (01/12/2022) 
* NEW - Mode maintenance 
* FIX - Correction css 

### 1.4.4 (08/09/2022) 
* FIX - Correction CSRF / token 

### 1.4.3 (01/06/2022) 
* NEW - Affichage mises à jour pages modules

### 1.4.2 (29/03/2022)
* FIX - Heure d'été

### 1.4.1 (21/03/2022)
* FIX - Compatibilité Captcha
* FIX - Corrections morelogincontent & Google Analytics

### 1.4 (04/03/2022)
* FIX - Gestions des droits - Accès aux menus correspondants sur le module Progiseize
* FIX - Gestion des message - Les non-admins ne peuvent plus supprimer les messages des admins

### 1.3 (11/02/2022)
* MAJ - Ajouts de traductions (Complet)
* FIX - Corrections modèles prédéfinis
* FIX - Corrections Page mot de passe oublié

### 1.2 (18/01/2022)
* NEW - Ajout de l'auteur du message
* NEW - Division des droits (Configuration + Gestion des messages)
* FIX - Corrections date d'expiration, fonctionne maintenant avec tous les types de messages
* MAJ - Modification des messages d'accueil
* MAJ - Simplification interface
* MAJ - Ajouts de traductions (Incomplet)

### 1.1 (11/01/2022)
* NEW - Ajout d'une fonctionnalité "Message d'accueil"
* NEW - Modèles prédéfinis
* MAJ - Mise à jour et clarification de l'interface
* FIX - Mise à jour de sécurité

### 1.0 (01/12/2021)
* Module permettant de modifier l'apparence de la page d'authentification de Dolibarr.
* Compatible TwoFactor.