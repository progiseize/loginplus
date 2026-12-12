# LoginPlus

**Design :** personnalisez la page de connexion et la page « Mot de passe oublié » de Dolibarr (structure, fond, formes, couleurs, boîte secondaire avec image et texte, logo alternatif). Aperçu en direct dans la page de configuration.

**Mode maintenance :** seuls les administrateurs peuvent se connecter. Les utilisateurs déjà connectés sont déconnectés à leur page suivante.

**Messages d'accueil :** affichez des messages en pop-up lors de la connexion des utilisateurs (tout le monde, groupes, catégories d'utilisateurs ou utilisateurs choisis), avec date d'expiration et affichage forcé optionnel.

Compatible double authentification (TOTP), passkey, captcha, OpenID Connect et Google OAuth.

Nécessite Dolibarr 21 ou supérieur (testé avec Dolibarr 24 et 25), PHP 7.1 ou supérieur.
