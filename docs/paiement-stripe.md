# Configuration des paiements Stripe

## Variables d'environnement

Configurer les variables suivantes dans l'environnement de l'application ou dans le gestionnaire de secrets de l'hébergeur :

```dotenv
STRIPE_KEY=pk_test_...
STRIPE_SECRET=sk_test_...
STRIPE_WEBHOOK_SECRET=whsec_...
STRIPE_CURRENCY=eur
STRIPE_PLATFORM_FEE_PERCENT=10
```

Les clés `pk_`, `sk_` et `whsec_` doivent toutes provenir du même mode Stripe (test ou production). Ne pas publier de clé secrète dans le dépôt. Après mise à jour des secrets, vider le cache de configuration de Laravel ou redémarrer l'application selon l'hébergeur.

## Endpoint webhook du Dashboard

Dans **Stripe Dashboard → Développeurs → Webhooks**, créer un endpoint vers l'URL publique de l'application suivie de `/stripe/webhook`, par exemple `https://votre-domaine.example/stripe/webhook`. Sélectionner ces événements :

- `checkout.session.completed`
- `checkout.session.async_payment_succeeded`

Copier le secret de signature propre à cet endpoint dans `STRIPE_WEBHOOK_SECRET`. Créer et configurer séparément l'endpoint de test et celui de production. Les paiements Checkout sont créés sur le compte de la plateforme ; les transferts Stripe Connect restent différés jusqu'à la confirmation de livraison.

Le webhook signé est la source de vérité pour le statut payé. Le retour navigateur de Checkout affiche l'état enregistré, mais ne peut pas marquer une commande payée. Le traitement vérifie également l'identifiant de session, la commande, le montant, la devise et l'idempotence de chaque événement.
