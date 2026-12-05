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

`DELIVERY_FREE_THRESHOLD_EUR` sert à initialiser le seuil persistant à la première migration; ensuite, la valeur enregistrée en base et modifiée dans **Administration → Tarifs livraison** est prioritaire. Le seuil s'applique au sous-total des produits converti en EUR, une seule fois, hors transport, douane et taxes. Les seuils sont convertis avec le taux quotidien de référence de la Banque centrale européenne lorsque `fx_enabled` est activé dans l'administration. Le taux, sa date, sa source et la devise de paiement sont enregistrés avec la commande. Devises non couvertes, taux trop anciens et indisponibilité BCE bloquent la création du devis; aucune conversion approximative n'est utilisée.

## Destinations et tarifs

Toutes les destinations européennes et caribéennes initiales sont enregistrées comme inactives. Un pays/territoire n'est proposé au checkout que si l'administrateur l'active et qu'un tarif actif correspondant existe. Les tarifs présents dans l'interface sont explicitement des **grilles manuelles Marketplace** (forfait + prix/kg + marge), par destination, commune facultative, tranche de poids, jours, heure limite, capacité quotidienne et délai estimé. La capacité doit être définie; une zone ou une tranche sans capacité et horaires configurés n'est pas considérée disponible.

L'origine configurée par défaut est la Martinique (`MQ`). Il n'y a pas de couverture préchargée et aucun provider n'est activé par défaut. Un adaptateur FedEx Rate API est disponible, fondé sur OAuth Client Credentials et `POST /rate/v1/rates/quotes` (FedEx Express, codes `FDXE`). Il recherche un tarif de compte pour chaque colis dimensionné et n'accepte que les services sélectionnés par l'admin; FedEx présente ses réponses comme des estimations. Les tarifs sans réponse valide, sans credentials ou sans taux de change sont refusés. Les services La Poste/Colissimo, Chronopost, DHL et UPS ne sont pas intégrés.

Les appels réels FedEx restent désactivés tant qu'un administrateur ne les active pas avec des credentials correspondants au mode sélectionné. Ne pas renseigner ou committer de secrets dans le dépôt. Pré-requis FedEx : compte/projet développeur, droits Rates and Transit Times, numéro de compte rattaché au projet, et données d'expédition réelles. Variables :

| Variable | Usage |
|---|---|
| `FEDEX_SANDBOX_CLIENT_ID`, `FEDEX_SANDBOX_CLIENT_SECRET`, `FEDEX_SANDBOX_ACCOUNT_NUMBER` | OAuth et compte sandbox |
| `FEDEX_PRODUCTION_CLIENT_ID`, `FEDEX_PRODUCTION_CLIENT_SECRET`, `FEDEX_PRODUCTION_ACCOUNT_NUMBER` | OAuth et compte de production |
| `DELIVERY_FEDEX_ORIGIN_POSTAL_CODE`, `DELIVERY_FEDEX_ORIGIN_CITY` | Adresse d'origine réelle du compte |
| `DELIVERY_FEDEX_PICKUP_TYPE` | Valeur FedEx PickupType, par exemple `DROPOFF_AT_FEDEX_LOCATION` ou `USE_SCHEDULED_PICKUP` |
| `DELIVERY_ECB_FX_ENABLED` | Repli de configuration pour l'activation du fournisseur BCE; la valeur admin persistée prévaut |
| `DELIVERY_FX_MAX_AGE_HOURS` | Âge maximal du taux BCE (défaut 120 heures) |

Le panneau admin affiche si les champs d'environnement sont présents sans révéler leurs valeurs. Il configure le mode sandbox/production, la marge, et les services FedEx normaux/express; les codes doivent être ceux disponibles dans le compte et testés contre les destinations réelles. Les identifiants sandbox et production sont distincts. Il ne faut passer en production qu'après validation du projet et de l'origine dans le portail FedEx. Aucune validation live ou disponibilité de comptes n'est revendiquée par ce dépôt. Les notifications de transit, incident, remise et retour sont saisies manuellement par un administrateur; l'API de suivi n'est pas implémentée.

## Produits, commandes et colis

Les commerçants doivent renseigner le poids (g), les dimensions unitaires (cm), le délai de préparation et la compatibilité express sur chaque produit avant qu'un devis puisse être obtenu. L'express requiert chaque article compatible, une capacité disponible, un jour de service, une heure limite non dépassée et un délai de préparation cohérent avec le délai minimum configuré. Le délai proposé est au minimum un jour; aucun jour même n'est promis.

Un colis provisoire est créé par boutique lors de la commande, avec ses lignes/quantités et son poids cumulé; ses dimensions restent vides jusqu'au colisage physique, car la Marketplace ne suppose pas qu'une boîte unique convienne. Un administrateur peut diviser les quantités, saisir les mesures réelles et recalculer le tarif manuel avant le paiement. Le recalcul est refusé après création d'une session Stripe ou après paiement. Le tarif manuel est calculé au poids total et n'est pas un devis dimensionnel transporteur.

Le commerçant ne voit que ses lignes et colis. Il peut passer ses colis de l'attente à la préparation puis « prêt à récupérer ». La confirmation de récupération physique, le colisage, le tracking et les jalons transport restent réservés aux administrateurs. Les frais de livraison sont une ligne Stripe distincte, stockée séparément et exclue du calcul de commission et des transferts aux boutiques. La confirmation de livraison client/admin et les transferts Stripe existants conservent leurs protections et clés d'idempotence.

## Configuration et vérification

1. Après migration, un admin configure une grille manuelle réelle dans `/admin/livraisons/configuration`; cela active explicitement la destination.
2. Les marchands complètent les dimensions et poids de leurs produits.
3. Le checkout calcule un devis serveur; le navigateur n'envoie ni prix ni tarif. Le serveur compare le panier et le devis affiché avant de créer la commande, puis revalide le tarif, la disponibilité, le montant et l'expiration avant Stripe.
4. Les tests `DeliveryWorkflowTest` couvrent les seuils 100/149,99/150/200 en normal/express pour Martinique, Europe et Caraïbes, l'incompatibilité express, les délais de préparation, le blocage sans tarif, les frais/commissions, les commandes multi-boutiques, le split de colis, le contrôle pickup et l'idempotence de transfert. Les tests d'adaptateur doivent simuler les réponses HTTP uniquement dans l'environnement de test. L'activation n'établit pas à elle seule une connexion live.
