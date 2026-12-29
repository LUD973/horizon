
-- =====================================================================
-- 013 — Console › Visibilité : relevés Google et propositions à valider
-- Non destructive : nouvelles tables uniquement, idempotente (if not exists).
-- seo_snapshots  : un relevé par jour (Search Console), jamais de donnée client.
-- seo_proposals  : changements proposés pour le site. La Console enregistre la
--                  décision du gérant ; elle n'applique rien elle-même.
-- Accès : RLS activée sans politique => seul le serveur (service_role).
-- Retour arrière : drop table public.seo_proposals, public.seo_snapshots;
-- =====================================================================

create table if not exists public.seo_snapshots (
  id uuid primary key default gen_random_uuid(),
  taken_on date not null unique,
  period_start date not null,
  period_end date not null check (period_end >= period_start),
  clicks integer not null default 0 check (clicks >= 0),
  impressions integer not null default 0 check (impressions >= 0),
  position numeric(6,1),
  countries jsonb not null default '[]'::jsonb check (jsonb_typeof(countries) = 'array'), -- [{"name","impressions"}]
  queries jsonb not null default '[]'::jsonb check (jsonb_typeof(queries) = 'array'),     -- [{"q","page","position"}]
  created_at timestamptz not null default now()
);

create table if not exists public.seo_proposals (
  id uuid primary key default gen_random_uuid(),
  title text not null check (length(title) between 1 and 160),
  why text not null default '',
  before_text text not null default '',
  after_text text not null default '',
  url text not null default '',
  status text not null default 'pending' check (status in ('pending', 'approved', 'refused', 'done')),
  decided_at timestamptz,
  decided_by text,
  done_at timestamptz,
  created_at timestamptz not null default now()
);
create index if not exists seo_proposals_status_idx on public.seo_proposals (status, created_at desc);

alter table public.seo_snapshots enable row level security;
alter table public.seo_proposals enable row level security;
revoke all on public.seo_snapshots from anon, authenticated;
revoke all on public.seo_proposals from anon, authenticated;
