-- Encaissements saisis dans la Console (virement, espèces, terminal de paiement…) :
-- le fournisseur « manual » s'ajoute à Stripe. Aucune donnée existante n'est modifiée.
alter table public.payments drop constraint if exists payments_provider_check;
alter table public.payments add constraint payments_provider_check check (provider in ('stripe', 'manual'));
