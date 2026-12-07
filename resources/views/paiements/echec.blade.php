<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl leading-tight" style="color:#bd984e;">
            Paiement non finalisé
        </h2>
    </x-slot>

    <div class="min-h-screen py-10 px-4" style="background:#111111;">
        <div class="max-w-2xl mx-auto">
            <section class="rounded-2xl p-6 sm:p-8" style="background:#1c1c1c;border:1px solid #333;">
                @if ($commande->statut_paiement === 'paye')
                    <div class="p-4 rounded-xl mb-6" style="background:#173d29;color:#8ee0a9;">
                        Cette commande est déjà payée : Stripe a confirmé le paiement.
                    </div>
                @else
                    <div class="p-4 rounded-xl mb-6" style="background:#481f1f;color:#ffaaaa;">
                        <strong>Le paiement a échoué ou a été interrompu.</strong>
                        <p class="mt-2">
                            La commande reste non payée. Ce retour du navigateur ne confirme ni ne modifie son état ; seule la confirmation du webhook Stripe signé peut valider un paiement.
                        </p>
                    </div>
                @endif

                <p class="mb-6" style="color:#ccc;">
                    Commande {{ $commande->numero }} —
                    statut de paiement :
                    {{ str_replace('_', ' ', ucfirst($commande->statut_paiement)) }}.
                </p>

                <div class="flex flex-wrap gap-3">
                    @if ($commande->statut_paiement === 'en_attente')
                        <a href="{{ route('paiements.create', $commande) }}"
                           class="inline-flex items-center px-5 py-3 rounded-xl font-semibold"
                           style="background:#bd984e;color:#111;">
                            Réessayer le paiement
                        </a>
                    @endif

                    <a href="{{ route('panier.index') }}"
                       class="inline-flex items-center px-5 py-3 rounded-xl font-semibold"
                       style="background:#333;color:#fff;border:1px solid #555;">
                        Retour au panier
                    </a>
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
