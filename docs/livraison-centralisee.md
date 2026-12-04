# Livraison centralisée

## Mise en service

Appliquer uniquement les migrations additives depuis la racine du dépôt :

```powershell
php artisan migrate
```

Ne pas utiliser `migrate:fresh`. La migration ajoute les métadonnées produit, les destinations, les tarifs manuels, les colis et l'historique sans supprimer les commandes ni les paiements existants. Les commandes historiques restent en mode `legacy`.

Les paramètres initiaux sont :

```dotenv
DELIVERY_FREE_THRESHOLD_EUR=150
DELIVERY_ORIGIN_CODE=MQ
DELIVERY_TIMEZONE=America/Martinique
STRIPE_CURRENCY=eur
```

`DELIVERY_FREE_THRESHOLD_EUR` sert à initialiser le seuil persistant à la première migration; ensuite, la valeur enregistrée en base et modifiée dans **Administration → Tarifs livraison** est prioritaire. Le seuil s'applique au sous-total des produits en EUR, une seule fois, hors transport, douane et taxes. Le paiement livraison est bloqué si `STRIPE_CURRENCY` n'est pas `eur`, car aucun fournisseur FX fiable n'est branché.

## Destinations et tarifs

Toutes les destinations européennes et caribéennes initiales sont enregistrées comme inactives. Un pays/territoire n'est proposé au checkout que si l'administrateur l'active et qu'un tarif actif correspondant existe. Les tarifs présents dans l'interface sont explicitement des **grilles manuelles Marketplace** (forfait + prix/kg + marge), par destination, commune facultative, tranche de poids, jours, heure limite, capacité quotidienne et délai estimé. La capacité doit être définie; une zone ou une tranche sans capacité et horaires configurés n'est pas considérée disponible.

L'origine configurée par défaut est la Martinique (`MQ`). Il n'y a pas de couverture préchargée, aucun transporteur n'est activé, et aucune API de La Poste/Colissimo, Chronopost, DHL, UPS ou FedEx n'est actuellement implémentée ou appelée. Il n'existe donc pas de variable de clé transporteur à renseigner dans cette version; inventer des noms de secrets donnerait une fausse impression de connexion. Il faut un contrat/compte transporteur et un adaptateur officiel testé avant toute intégration réelle. Les notifications de transit, incident, remise et retour sont pour l'instant saisies manuellement par un administrateur; aucun test de tarif HTTP transporteur ou contrôle live n'a été exécuté.

## Produits, commandes et colis

Les commerçants doivent renseigner le poids (g), les dimensions unitaires (cm), le délai de préparation et la compatibilité express sur chaque produit avant qu'un devis puisse être obtenu. L'express requiert chaque article compatible, une capacité disponible, un jour de service, une heure limite non dépassée et un délai de préparation cohérent avec le délai minimum configuré. Le délai proposé est au minimum un jour; aucun jour même n'est promis.

Un colis provisoire est créé par boutique lors de la commande, avec ses lignes/quantités et son poids cumulé; ses dimensions restent vides jusqu'au colisage physique, car la Marketplace ne suppose pas qu'une boîte unique convienne. Un administrateur peut diviser les quantités, saisir les mesures réelles et recalculer le tarif manuel avant le paiement. Le recalcul est refusé après création d'une session Stripe ou après paiement. Le tarif manuel est calculé au poids total et n'est pas un devis dimensionnel transporteur.

Le commerçant ne voit que ses lignes et colis. Il peut passer ses colis de l'attente à la préparation puis « prêt à récupérer ». La confirmation de récupération physique, le colisage, le tracking et les jalons transport restent réservés aux administrateurs. Les frais de livraison sont une ligne Stripe distincte, stockée séparément et exclue du calcul de commission et des transferts aux boutiques. La confirmation de livraison client/admin et les transferts Stripe existants conservent leurs protections et clés d'idempotence.

## Configuration et vérification

1. Après migration, un admin configure une grille manuelle réelle dans `/admin/livraisons/configuration`; cela active explicitement la destination.
2. Les marchands complètent les dimensions et poids de leurs produits.
3. Le checkout calcule un devis serveur; le navigateur n'envoie ni prix ni tarif. Le serveur compare le panier et le devis affiché avant de créer la commande, puis revalide le tarif, la disponibilité, le montant et l'expiration avant Stripe.
4. Les tests `DeliveryWorkflowTest` vérifient les seuils 100/149,99/150/200 en normal/express pour Martinique, Europe et Caraïbes, l'incompatibilité express, les délais de préparation, le blocage sans tarif, les frais/commissions, les commandes multi-boutiques, le split de colis, le contrôle pickup et l'idempotence de transfert.
