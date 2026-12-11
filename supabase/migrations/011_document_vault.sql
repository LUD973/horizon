-- =====================================================================
-- 011 — Classeur des pièces : chauffeurs, clients, sociétés, partenaires
-- Non destructive : nouvelles tables uniquement, idempotente (if not exists).
-- Les fichiers restent dans le dossier privé du site (fcp-private/classeur) ;
-- la base en tient le registre : titulaire, catégorie, validité, empreinte,
-- qui a déposé, qui a validé, jusqu'à quand le garder.
-- Rien n'est effacé en silence : une pièce remplacée est archivée ; une pièce
-- arrivée au terme de sa durée de conservation est proposée « à détruire »,
-- et seule la Maison confirme sa destruction (tracée dans le journal).
-- Accès : RLS activée sans politique => seul le serveur (service_role).
-- =====================================================================

create table if not exists public.vault_documents (
  id uuid primary key default gen_random_uuid(),
  owner_kind text not null check (owner_kind in ('driver', 'client', 'company', 'partner')),
  owner_id text not null,                 -- identifiant chauffeur, contact ou organisation
  owner_name text not null default '',    -- nom au moment du dépôt (lisible dans les archives)
  category text not null,                 -- catalogue de l'extension (permis, facture, contrat…)
  title text not null default '',
  file text not null,                     -- nom du fichier dans le dossier privé
  mime text not null default '',
  size_bytes integer not null default 0,
  sha256 text not null,                   -- empreinte : prouve que la pièce n'a pas changé
  status text not null default 'current' check (status in ('pending', 'current', 'archived', 'refused', 'destroyed')),
  doc_date date,                          -- date du document (facture, contrat…)
  valid_until date,                       -- fin de validité (permis, assurance, attestation…)
  source text not null default 'console' check (source in ('console', 'driver_app', 'client_space', 'system', 'import')),
  uploaded_by text not null default '',
  uploaded_at timestamptz not null default now(),
  validated_by text,
  validated_at timestamptz,
  archived_at timestamptz,
  refused_reason text,
  note text,
  keep_until date,                        -- conservation : calculée selon la catégorie
  legal_hold boolean not null default false, -- litige ou contrôle en cours : jamais proposée à la destruction
  destroyed_at timestamptz,
  destroyed_by text,
  updated_at timestamptz not null default now()
);

create index if not exists vault_documents_owner_idx on public.vault_documents (owner_kind, owner_id, status);
create index if not exists vault_documents_valid_idx on public.vault_documents (valid_until) where status = 'current';
create index if not exists vault_documents_keep_idx on public.vault_documents (keep_until) where status <> 'destroyed';

-- Une pièce enregistrée ne change jamais de contenu : seuls son état et ses dates évoluent.
create or replace function public.vault_documents_guard() returns trigger
language plpgsql set search_path = public as $$
begin
  if new.file is distinct from old.file or new.sha256 is distinct from old.sha256
     or new.owner_kind is distinct from old.owner_kind or new.owner_id is distinct from old.owner_id then
    raise exception 'Une pièce du classeur ne peut pas être remplacée : déposez une nouvelle pièce.';
  end if;
  if old.status = 'destroyed' then
    raise exception 'Une pièce détruite ne peut plus être modifiée.';
  end if;
  new.updated_at := now();
  return new;
end $$;
drop trigger if exists trg_vault_documents_guard on public.vault_documents;
create trigger trg_vault_documents_guard before update on public.vault_documents
  for each row execute function public.vault_documents_guard();

-- Pas de suppression de ligne : la destruction est un état, gardé comme trace.
create or replace function public.vault_documents_nodelete() returns trigger
language plpgsql set search_path = public as $$
begin
  raise exception 'Le registre du classeur ne se supprime pas : utilisez la destruction tracée.';
end $$;
drop trigger if exists trg_vault_documents_nodelete on public.vault_documents;
create trigger trg_vault_documents_nodelete before delete on public.vault_documents
  for each row execute function public.vault_documents_nodelete();

-- Journal du classeur : dépôt, validation, refus, archivage, téléchargement, export, destruction.
create table if not exists public.vault_events (
  id bigserial primary key,
  document_id uuid references public.vault_documents(id),
  owner_kind text,
  owner_id text,
  action text not null,
  actor text not null default '',
  details jsonb not null default '{}'::jsonb,
  at timestamptz not null default now()
);
create index if not exists vault_events_owner_idx on public.vault_events (owner_kind, owner_id, at desc);

create or replace function public.vault_events_append_only() returns trigger
language plpgsql set search_path = public as $$
begin
  raise exception 'Le journal du classeur ne peut être ni modifié ni effacé.';
end $$;
drop trigger if exists trg_vault_events_append_only on public.vault_events;
create trigger trg_vault_events_append_only before update or delete on public.vault_events
  for each row execute function public.vault_events_append_only();

-- Fin de relation (chauffeur parti, client inactif, partenariat terminé) : point de départ des durées « après la relation ».
create table if not exists public.vault_relations (
  owner_kind text not null check (owner_kind in ('driver', 'client', 'company', 'partner')),
  owner_id text not null,
  ended_on date,
  updated_by text,
  updated_at timestamptz not null default now(),
  primary key (owner_kind, owner_id)
);

alter table public.vault_documents enable row level security;
alter table public.vault_events enable row level security;
alter table public.vault_relations enable row level security;
revoke all on public.vault_documents from anon, authenticated;
revoke all on public.vault_events from anon, authenticated;
revoke all on public.vault_relations from anon, authenticated;
revoke all on sequence public.vault_events_id_seq from anon, authenticated;
