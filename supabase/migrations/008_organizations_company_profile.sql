-- Inscription des entreprises depuis le site (plugin 0.65.0).
-- Un compte créé par une entreprise elle-même est « pending » jusqu'à la validation du gérant.
-- profile : département principal et besoins de déplacement (Domain/CompanyProfile).
alter table public.organizations
  add column if not exists status text not null default 'active',
  add column if not exists profile jsonb not null default '{}'::jsonb,
  add column if not exists validated_at timestamptz;

do $$ begin
  alter table public.organizations
    add constraint organizations_status_check check (status in ('pending', 'active'));
exception when duplicate_object then null; end $$;

create index if not exists organizations_pending_idx on public.organizations (created_at) where status = 'pending';
