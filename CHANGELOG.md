# Historique des versions

## 1.1.0

- Nouveau module **Paiement** :
  - moyen de paiement **TWINT** au 079 639 54 57 (numéro réglable), sur la page de paiement classique et en blocs, avec les instructions sur la page de remerciement et dans l'e-mail de confirmation ; la commande reste « En attente » jusqu'à réception du paiement ;
  - le **Paiement à la livraison** n'est plus proposé quand la commande est envoyée : il ne reste que la carte de crédit et TWINT (le paiement à la livraison reste possible pour un retrait à l'atelier, si ce mode existe).
- **Délais augmentés d'un jour**, une seule fois, à l'installation de cette version : gravure à l'atelier 2 à 4 → 3 à 5 jours ouvrés, acheminement La Poste 1 à 2 → 2 à 3 jours ouvrés, ainsi que les délais propres à certains produits. Le cache LiteSpeed est vidé ensuite.

## 1.0.1

- Les mises à jour depuis GitHub sont détectées même quand wordpress.org ne répond pas (secours sur la liste des mises à jour de WordPress).

## 1.0.0

Première version de **Ta-gravure outils** : les six extensions séparées réunies en une seule extension modulaire.

- Modules : Charte graphique (1.0.0), Formulaire de contact (1.5.0), E-mails et factures (2.0.1), Personnalisation à graver (2.4.1), Prix dégressifs (1.0.0), Partage social & SEO (1.0.0).
- Chaque module s'active ou se désactive séparément (menu Ta-gravure › Modules) et a ses propres réglages.
- Nouveaux réglages : priorité de la charte, logo et préfixe d'objet des e-mails, nombre maximum de pièces et libellé « Sans gravure », image de partage par défaut, marque et ligne Sitemap du SEO.
- À l'activation, les anciennes extensions séparées sont désactivées automatiquement ; tous les réglages, produits, demandes et paliers sont repris.
- Mises à jour automatiques depuis GitHub (vérification toutes les 6 heures).
