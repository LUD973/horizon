-- 006 · Passagers d'une réservation faite par un tiers.
-- L'e-mail devient facultatif : un passager peut avoir son compte Mon espace
-- avec son seul téléphone. L'unicité sur lower(email) reste en place
-- (plusieurs NULL ne sont pas en conflit).
-- À appliquer seulement avec l'accord de Ludovic, puis passer
-- ContactRepository::$emailOptional à true.
alter table public.contacts alter column email drop not null;
create index if not exists contacts_phone_idx on public.contacts (phone);
