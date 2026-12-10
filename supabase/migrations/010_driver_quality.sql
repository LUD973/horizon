-- =====================================================================
-- 010 — Horizon Driver : charte d'engagement, qualité, conformité
-- Non destructive : nouvelles tables uniquement, idempotente (if not exists).
-- Accès : RLS activée sans politique => seul le serveur (service_role,
-- extension WordPress) lit et écrit. Un chauffeur n'accède qu'à ses propres
-- données, à travers l'API de l'extension (lien signé du chauffeur).
-- Les identifiants chauffeurs sont ceux de la liste de la Maison (texte court).
-- Certification interne : préparée (table + feature flag désactivé), non utilisée.
-- =====================================================================

-- Versions de la charte : une version publiée n'est jamais modifiée.
create table if not exists public.driver_charter_versions (
  id uuid primary key default gen_random_uuid(),
  version text not null unique,
  status text not null default 'draft' check (status in ('draft', 'published', 'archived')),
  content jsonb not null,                 -- { fr: {...}, en: {...}, pt: {...}, es: {...} }
  changes jsonb not null default '{}'::jsonb, -- principales modifications, par langue
  published_at timestamptz,
  deadline_at timestamptz,                -- date limite de signature (facultative)
  block_after_deadline boolean not null default false,
  created_by text,
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now()
);

create or replace function public.driver_charter_versions_freeze() returns trigger
language plpgsql set search_path = public as $$
begin
  if old.status <> 'draft' and (new.content is distinct from old.content or new.version is distinct from old.version) then
    raise exception 'Une version publiée de la charte ne peut pas être modifiée : créez une nouvelle version.';
  end if;
  if old.status = 'published' and new.status = 'draft' then
    raise exception 'Une version publiée ne peut pas redevenir un brouillon.';
  end if;
  new.updated_at := now();
  return new;
end $$;
drop trigger if exists trg_driver_charter_versions_freeze on public.driver_charter_versions;
create trigger trg_driver_charter_versions_freeze before update on public.driver_charter_versions
  for each row execute function public.driver_charter_versions_freeze();

create or replace function public.driver_charter_versions_nodelete() returns trigger
language plpgsql set search_path = public as $$
begin
  if old.status <> 'draft' then
    raise exception 'Une version publiée de la charte ne peut pas être supprimée.';
  end if;
  return old;
end $$;
drop trigger if exists trg_driver_charter_versions_nodelete on public.driver_charter_versions;
create trigger trg_driver_charter_versions_nodelete before delete on public.driver_charter_versions
  for each row execute function public.driver_charter_versions_nodelete();

-- Signatures : preuves d'acceptation, jamais modifiées ni écrasées.
create table if not exists public.driver_charter_acceptances (
  id uuid primary key default gen_random_uuid(),
  driver_id text not null,
  version_id uuid not null references public.driver_charter_versions(id),
  version text not null,
  lang text not null check (lang in ('fr', 'en', 'pt', 'es')),
  full_name text not null,
  company text,
  checks jsonb not null,                  -- les 4 cases, telles que cochées
  content_hash text not null,             -- SHA-256 du texte présenté
  signature_file text,                    -- fichier privé (image de la signature manuscrite)
  signature_hash text,
  ip_hash text,
  user_agent text,
  client_time text,                       -- heure affichée sur l'appareil, pour information
  signed_at timestamptz not null default now()  -- horodatage serveur
);
create index if not exists driver_charter_acceptances_driver on public.driver_charter_acceptances (driver_id, signed_at desc);
create index if not exists driver_charter_acceptances_version on public.driver_charter_acceptances (version_id);

create or replace function public.driver_charter_acceptances_immutable() returns trigger
language plpgsql set search_path = public as $$
begin
  raise exception 'Une signature de charte ne peut être ni modifiée ni supprimée.';
end $$;
drop trigger if exists trg_driver_charter_acceptances_immutable on public.driver_charter_acceptances;
create trigger trg_driver_charter_acceptances_immutable before update or delete on public.driver_charter_acceptances
  for each row execute function public.driver_charter_acceptances_immutable();

-- Évaluations qualité (score sur 100, barème modifiable dans la Console).
create table if not exists public.driver_quality_scores (
  id uuid primary key default gen_random_uuid(),
  driver_id text not null,
  mission_ref text,
  source text not null default 'maison' check (source in ('maison', 'client', 'mystery', 'audit')),
  ratings jsonb not null,                 -- { ponctualite: 1-5, satisfaction: 1-5, ... }
  weights jsonb not null,                 -- barème appliqué au moment de l'évaluation
  total numeric(5,1) not null check (total between 0 and 100),
  comment text,
  created_by text,
  created_at timestamptz not null default now()
);
create index if not exists driver_quality_scores_driver on public.driver_quality_scores (driver_id, created_at desc);

-- Certification interne : préparée pour plus tard (feature flag driver_certification_enabled = false).
create table if not exists public.driver_certifications (
  id uuid primary key default gen_random_uuid(),
  driver_id text not null,
  level text not null,
  validated_by text,                      -- toujours une décision humaine
  validated_at timestamptz,
  note text,
  created_at timestamptz not null default now()
);

-- Incidents et manquements.
create table if not exists public.driver_incidents (
  id uuid primary key default gen_random_uuid(),
  driver_id text not null,
  mission_ref text,
  occurred_at timestamptz not null,
  severity text not null check (severity in ('minor', 'major', 'critical')),
  nature text not null,
  description text not null,
  evidence text,
  status text not null default 'open' check (status in ('open', 'awaiting_driver', 'under_review', 'contested', 'closed')),
  driver_observations text,
  driver_observed_at timestamptz,
  contested boolean not null default false,
  decision text,
  decided_by text,
  decided_at timestamptz,
  created_by text,
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now()
);
create index if not exists driver_incidents_driver on public.driver_incidents (driver_id, occurred_at desc);

-- Formations.
create table if not exists public.driver_training_records (
  id uuid primary key default gen_random_uuid(),
  driver_id text not null,
  module_code text not null,
  title text not null,
  url text,
  status text not null default 'assigned' check (status in ('assigned', 'completed', 'validated')),
  assigned_at timestamptz not null default now(),
  completed_at timestamptz,
  validated_by text,
  note text
);
create unique index if not exists driver_training_records_unique on public.driver_training_records (driver_id, module_code);

-- Conformité : suspension des nouvelles attributions (décision humaine, contrôlée côté serveur).
create table if not exists public.driver_compliance_status (
  driver_id text primary key,
  suspended boolean not null default false,
  suspended_reason text,
  suspended_at timestamptz,
  suspended_by text,
  reactivated_at timestamptz,
  reactivated_by text,
  updated_at timestamptz not null default now()
);

-- Journal d'audit (chaque décision, signature, modification).
create table if not exists public.driver_audit_logs (
  id bigint generated always as identity primary key,
  driver_id text,
  entity text not null,
  entity_id text,
  action text not null,
  actor text not null,
  details jsonb not null default '{}'::jsonb,
  at timestamptz not null default now()
);
create index if not exists driver_audit_logs_driver on public.driver_audit_logs (driver_id, at desc);

create or replace function public.driver_audit_logs_append_only() returns trigger
language plpgsql set search_path = public as $$
begin
  raise exception 'Le journal d''audit est en ajout seul.';
end $$;
drop trigger if exists trg_driver_audit_logs_append_only on public.driver_audit_logs;
create trigger trg_driver_audit_logs_append_only before update or delete on public.driver_audit_logs
  for each row execute function public.driver_audit_logs_append_only();

-- Réglages (barème du score, nombre minimal d'évaluations, modules de formation).
create table if not exists public.driver_quality_settings (
  key text primary key,
  value jsonb not null,
  updated_by text,
  updated_at timestamptz not null default now()
);
insert into public.driver_quality_settings (key, value) values
  ('weights', '{"ponctualite":20,"satisfaction":20,"securite":20,"presentation":15,"standards":10,"communication":10,"conformite":5}'::jsonb),
  ('min_evaluations', '3'::jsonb),
  ('trainings', '[{"code":"standards","title":"Les standards de service de la Maison","url":""},{"code":"accueil","title":"Accueil aéroport et gare","url":""},{"code":"confidentialite","title":"Discrétion et confidentialité","url":""}]'::jsonb)
on conflict (key) do nothing;

-- Feature flag : certification interne désactivée (décision explicite de la direction requise).
insert into public.feature_flags (name, enabled, config)
select 'driver_certification_enabled', false, '{}'::jsonb
where not exists (select 1 from public.feature_flags where name = 'driver_certification_enabled');

-- Sécurité : RLS activée, aucune politique (accès serveur uniquement).
alter table public.driver_charter_versions enable row level security;
alter table public.driver_charter_acceptances enable row level security;
alter table public.driver_quality_scores enable row level security;
alter table public.driver_certifications enable row level security;
alter table public.driver_incidents enable row level security;
alter table public.driver_training_records enable row level security;
alter table public.driver_compliance_status enable row level security;
alter table public.driver_audit_logs enable row level security;
alter table public.driver_quality_settings enable row level security;
revoke all on public.driver_charter_versions, public.driver_charter_acceptances, public.driver_quality_scores, public.driver_certifications,
  public.driver_incidents, public.driver_training_records, public.driver_compliance_status, public.driver_audit_logs, public.driver_quality_settings
  from anon, authenticated;
