## LoginPlus

[comment]: <> (TODO)
[comment]: <> (Meilleure saisie texte + taille & alignement + substitutions)
[comment]: <> (Masquer formulaire preview si LOGINPLUS_HIDE_ALLFORM = 1)
[comment]: <> (Afficher bouton externe preview)
[comment]: <> (Améliorer preview petits écran - smartphone)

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