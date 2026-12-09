-- =============================================================================
-- 009_membership.sql — Horizon Membership (Private et Corporate)
--
-- Non destructive : uniquement des créations (tables, index, fonctions, vue),
-- l'ajout de la valeur « signature » au statut client, et un jeu de formules
-- en BROUILLON. Aucune formule, remise ni privilège n'est actif après cette
-- migration : l'activation commerciale se fait dans la Console, après validation.
--
-- Règles :
--   * RLS activée partout, sans politique : accès réservé au pont WordPress
--     (clé service_role), comme le reste d'Horizon.
--   * Droits (transferts, heures, surclassements…) gérés par fonctions SQL
--     atomiques : verrou de ligne, clé d'idempotence, jamais de solde négatif.
--   * Versions d'offre figées une fois approuvées : une modification tarifaire
--     ne change jamais un abonnement déjà souscrit.
--   * Les noms suivent l'existant : comptes entreprise = organizations +
--     account_members ; journal = audit_logs.
--   Rollback : 009_membership_rollback.sql (docs).
-- =============================================================================

-- -----------------------------------------------------------------------------
-- Statut client : « signature » remplace « black » (conservé pour compatibilité)
-- -----------------------------------------------------------------------------
alter table public.contacts drop constraint if exists contacts_client_tier_check;
alter table public.contacts add constraint contacts_client_tier_check
  check (client_tier in ('standard','regular','vip','silver','gold','signature','black'));

-- -----------------------------------------------------------------------------
-- Réglages généraux du programme (clé → valeur), modifiables dans la Console
-- -----------------------------------------------------------------------------
create table if not exists public.membership_settings (
  key         text primary key,
  value       jsonb not null,
  updated_at  timestamptz not null default now(),
  updated_by  text
);

-- -----------------------------------------------------------------------------
-- Formules et versions
-- -----------------------------------------------------------------------------
create table if not exists public.membership_plans (
  id                  uuid primary key default gen_random_uuid(),
  code                text not null unique check (code ~ '^[a-z0-9_]{2,40}$'),
  segment             text not null check (segment in ('private','corporate')),
  rank                integer not null default 0,
  name                text not null,
  finish              text not null check (finish in ('silver','gold','navy','black','ivory')),
  status              text not null default 'draft' check (status in ('draft','active','retired')),
  current_version_id  uuid,
  created_at          timestamptz not null default now(),
  updated_at          timestamptz not null default now()
);

create table if not exists public.membership_plan_versions (
  id                 uuid primary key default gen_random_uuid(),
  plan_id            uuid not null references public.membership_plans(id) on delete cascade,
  version            integer not null check (version > 0),
  status             text not null default 'draft' check (status in ('draft','approved','active','archived')),
  price_cents        integer check (price_cents is null or price_cents >= 0),   -- null = sur devis
  price_basis        text not null default 'ttc' check (price_basis in ('ttc','ht')),
  billing_period     text not null default 'month' check (billing_period in ('month','year')),
  joining_fee_cents  integer not null default 0 check (joining_fee_cents >= 0),
  commitment_months  integer not null default 12 check (commitment_months between 0 and 60),
  terms              jsonb not null default '{}'::jsonb,
  note               text,
  created_by         text,
  approved_by        text,
  approved_at        timestamptz,
  created_at         timestamptz not null default now(),
  unique (plan_id, version)
);

do $$ begin
  alter table public.membership_plans
    add constraint membership_plans_current_version_fk
    foreign key (current_version_id) references public.membership_plan_versions(id) on delete set null;
exception when duplicate_object then null; end $$;

-- Une version approuvée est figée (prix, frais, engagement, conditions).
create or replace function public.membership_version_freeze()
returns trigger language plpgsql as $$
begin
  if old.status <> 'draft' and (
       new.price_cents is distinct from old.price_cents
    or new.price_basis is distinct from old.price_basis
    or new.billing_period is distinct from old.billing_period
    or new.joining_fee_cents is distinct from old.joining_fee_cents
    or new.commitment_months is distinct from old.commitment_months
    or new.terms is distinct from old.terms) then
    raise exception 'membership_version_frozen' using errcode = 'P0001';
  end if;
  if old.status = 'archived' and new.status <> 'archived' then
    raise exception 'membership_version_archived' using errcode = 'P0001';
  end if;
  return new;
end $$;
drop trigger if exists trg_membership_version_freeze on public.membership_plan_versions;
create trigger trg_membership_version_freeze before update on public.membership_plan_versions
  for each row execute function public.membership_version_freeze();

-- -----------------------------------------------------------------------------
-- Adhésions (un titulaire : un contact pour le Private, une organisation pour le Corporate)
-- -----------------------------------------------------------------------------
create sequence if not exists public.membership_number_private start 100;
create sequence if not exists public.membership_number_corporate start 100;

create table if not exists public.memberships (
  id               uuid primary key default gen_random_uuid(),
  plan_id          uuid not null references public.membership_plans(id),
  plan_version_id  uuid not null references public.membership_plan_versions(id),
  segment          text not null check (segment in ('private','corporate')),
  contact_id       uuid references public.contacts(id) on delete restrict,
  organization_id  uuid references public.organizations(id) on delete restrict,
  member_number    text not null unique,
  status           text not null default 'pending' check (status in ('pending','active','suspended','cancelled','expired')),
  source           text not null default 'manual' check (source in ('qualification','subscription','manual','bespoke')),
  payment_state    text not null default 'none' check (payment_state in ('none','ok','late','paused','suspended')),
  started_at       timestamptz,
  valid_until      date,
  renews_at        date,
  member_since     integer,
  overrides        jsonb not null default '{}'::jsonb,   -- Bespoke : quotas, remises, politique entreprise
  referent         text,
  cancelled_at     timestamptz,
  created_at       timestamptz not null default now(),
  updated_at       timestamptz not null default now(),
  check ((contact_id is null) <> (organization_id is null)),
  check ((segment = 'private') = (contact_id is not null))
);
create unique index if not exists memberships_one_live_per_holder
  on public.memberships (coalesce(contact_id, organization_id), segment)
  where status in ('pending','active','suspended');
create index if not exists memberships_contact_idx on public.memberships (contact_id);
create index if not exists memberships_org_idx on public.memberships (organization_id);

create table if not exists public.membership_cards (
  id              uuid primary key default gen_random_uuid(),
  membership_id   uuid not null references public.memberships(id) on delete cascade,
  holder_label    text not null,
  finish          text not null,
  issued_at       timestamptz not null default now(),
  revoked_at      timestamptz,
  key_version     integer not null default 1          -- incrémenté pour invalider tous les QR émis
);
create unique index if not exists membership_cards_one_live on public.membership_cards (membership_id) where revoked_at is null;

create table if not exists public.membership_beneficiaries (
  id                    uuid primary key default gen_random_uuid(),
  membership_id         uuid not null references public.memberships(id) on delete cascade,
  contact_id            uuid not null references public.contacts(id) on delete cascade,
  relation              text not null check (relation in ('holder','spouse','child','companion')),
  can_use_entitlements  boolean not null default true,
  can_use_upgrades      boolean not null default true,
  status                text not null default 'active' check (status in ('active','removed')),
  created_at            timestamptz not null default now(),
  unique (membership_id, contact_id)
);

-- -----------------------------------------------------------------------------
-- Droits inclus et mouvements
-- -----------------------------------------------------------------------------
create table if not exists public.membership_entitlements (
  id             uuid primary key default gen_random_uuid(),
  membership_id  uuid not null references public.memberships(id) on delete cascade,
  kind           text not null check (kind in ('transfer_business','dispo_hours','upgrade','greeter','concierge','welcome_upgrade')),
  period_start   date not null,
  period_end     date not null,
  expires_at     date not null,
  granted        numeric(10,2) not null check (granted >= 0),
  reserved       numeric(10,2) not null default 0 check (reserved >= 0),
  consumed       numeric(10,2) not null default 0 check (consumed >= 0),
  created_at     timestamptz not null default now(),
  updated_at     timestamptz not null default now(),
  check (reserved + consumed <= granted),
  check (period_end >= period_start and expires_at >= period_end),
  unique (membership_id, kind, period_start)
);
create index if not exists membership_entitlements_lookup on public.membership_entitlements (membership_id, kind, expires_at);

create table if not exists public.membership_entitlement_transactions (
  id                      uuid primary key default gen_random_uuid(),
  membership_id           uuid not null references public.memberships(id) on delete cascade,
  entitlement_id          uuid references public.membership_entitlements(id) on delete cascade,
  kind                    text not null,
  op                      text not null check (op in ('grant','reserve','consume','release','forfeit','adjust','expire')),
  quantity                numeric(10,2) not null,
  enquiry_id              uuid references public.enquiries(id) on delete set null,
  beneficiary_contact_id  uuid references public.contacts(id) on delete set null,
  idempotency_key         text unique,
  actor                   text,
  note                    text,
  created_at              timestamptz not null default now()
);
create index if not exists membership_tx_enquiry_idx on public.membership_entitlement_transactions (enquiry_id);
create index if not exists membership_tx_membership_idx on public.membership_entitlement_transactions (membership_id, created_at desc);

-- -----------------------------------------------------------------------------
-- Qualification Silver (courses payées, réalisées, intégralement réglées)
-- -----------------------------------------------------------------------------
create table if not exists public.membership_qualifying_rides (
  id            uuid primary key default gen_random_uuid(),
  contact_id    uuid not null references public.contacts(id) on delete cascade,
  enquiry_id    uuid not null unique references public.enquiries(id) on delete cascade,
  service_date  date not null,
  amount_cents  integer not null default 0,
  counted       boolean not null,
  reason        text,
  created_at    timestamptz not null default now()
);
create index if not exists membership_qualifying_contact_idx on public.membership_qualifying_rides (contact_id, service_date desc);

-- -----------------------------------------------------------------------------
-- Remises (par formule, prestation, gamme, destination) et surclassements
-- -----------------------------------------------------------------------------
create table if not exists public.membership_discounts (
  id           uuid primary key default gen_random_uuid(),
  plan_code    text,                                   -- null : toutes les formules
  service      text check (service in ('transfer','dispo','tour','excursion')),
  range_code   text check (range_code in ('c','e','s','v')),
  destination  text,                                   -- route de la grille (airport, ville…) ou null
  pct          numeric(5,2) not null check (pct >= 0 and pct <= 50),
  status       text not null default 'draft' check (status in ('draft','active','disabled')),
  valid_from   date,
  valid_to     date,
  note         text,
  created_at   timestamptz not null default now(),
  updated_at   timestamptz not null default now()
);

create table if not exists public.membership_upgrades (
  id                 uuid primary key default gen_random_uuid(),
  membership_id      uuid not null references public.memberships(id) on delete cascade,
  enquiry_id         uuid not null unique references public.enquiries(id) on delete cascade,
  from_range         text not null,
  to_range           text not null,
  public_from_cents  integer not null,
  public_to_cents    integer not null,
  status             text not null default 'reserved' check (status in ('reserved','confirmed','consumed','released','unavailable')),
  created_at         timestamptz not null default now(),
  updated_at         timestamptz not null default now()
);

-- Registre des avantages : économies du membre ET pilotage financier.
-- La valeur publique d'une prestation incluse n'est jamais un chiffre d'affaires.
create table if not exists public.membership_usages (
  id                      uuid primary key default gen_random_uuid(),
  membership_id           uuid not null references public.memberships(id) on delete cascade,
  enquiry_id              uuid references public.enquiries(id) on delete set null,
  redemption_id           uuid,
  kind                    text not null check (kind in ('discount','included','upgrade','partner')),
  public_value_cents      integer not null default 0,
  paid_cents              integer not null default 0,
  saving_cents            integer not null default 0,
  cost_cents              integer,                      -- coût réellement engagé (jamais montré au client)
  beneficiary_contact_id  uuid references public.contacts(id) on delete set null,
  status                  text not null default 'pending' check (status in ('pending','realized','cancelled')),
  occurred_on             date not null default current_date,
  created_at              timestamptz not null default now(),
  updated_at              timestamptz not null default now(),
  unique (enquiry_id, kind)
);
create index if not exists membership_usages_membership_idx on public.membership_usages (membership_id, occurred_on desc);

-- -----------------------------------------------------------------------------
-- Corporate : autorisations par collaborateur (le rôle de compte reste account_members)
-- -----------------------------------------------------------------------------
create table if not exists public.corporate_permissions (
  id                 uuid primary key default gen_random_uuid(),
  organization_id    uuid not null references public.organizations(id) on delete cascade,
  contact_id         uuid not null references public.contacts(id) on delete cascade,
  membership_role    text not null default 'authorized' check (membership_role in ('company_admin','travel_manager','accounting','authorized','guest')),
  can_book           boolean not null default true,
  can_use_included   boolean not null default false,
  can_use_upgrades   boolean not null default false,
  needs_approval     boolean not null default false,
  allowed_ranges     text[] not null default array['c','e'],
  monthly_cap_cents  integer check (monthly_cap_cents is null or monthly_cap_cents >= 0),
  cost_center        text,
  created_at         timestamptz not null default now(),
  updated_at         timestamptz not null default now(),
  unique (organization_id, contact_id)
);

-- -----------------------------------------------------------------------------
-- Privilèges partenaires
-- -----------------------------------------------------------------------------
create table if not exists public.membership_partners (
  id                   uuid primary key default gen_random_uuid(),
  organization_id      uuid references public.organizations(id) on delete set null,
  name                 text not null,
  category             text not null check (category in ('hotel','restaurant','car_rental','experience','wellness','leisure','business_services','events')),
  logo_url             text,
  photos               jsonb not null default '[]'::jsonb,
  presentation         text,
  address              text,
  city                 text,
  country              text,
  destination          text,
  status               text not null default 'draft' check (status in ('draft','pending','published','archived')),
  agreement_signed_at  date,
  is_demo              boolean not null default false,
  created_at           timestamptz not null default now(),
  updated_at           timestamptz not null default now()
);

create table if not exists public.membership_partner_privileges (
  id                   uuid primary key default gen_random_uuid(),
  partner_id           uuid not null references public.membership_partners(id) on delete cascade,
  title                text not null,
  description          text,
  conditions           text,
  eligible_plan_codes  text[] not null default '{}',
  usage                text not null default 'multiple' check (usage in ('single','multiple')),
  max_uses             integer check (max_uses is null or max_uses > 0),
  valid_from           date,
  valid_to             date,
  availability         text,
  booking_mode         text,
  status               text not null default 'draft' check (status in ('draft','pending','published','archived')),
  approved_by          text,
  approved_at          timestamptz,
  created_at           timestamptz not null default now(),
  updated_at           timestamptz not null default now()
);

-- Jamais publié sans accord signé, ni pour un partenaire de démonstration.
create or replace function public.membership_privilege_guard()
returns trigger language plpgsql as $$
declare p record;
begin
  if new.status = 'published' then
    select status, agreement_signed_at, is_demo into p from public.membership_partners where id = new.partner_id;
    if p.agreement_signed_at is null or p.is_demo or p.status <> 'published' then
      raise exception 'membership_privilege_no_agreement' using errcode = 'P0001';
    end if;
  end if;
  return new;
end $$;
drop trigger if exists trg_membership_privilege_guard on public.membership_partner_privileges;
create trigger trg_membership_privilege_guard before insert or update on public.membership_partner_privileges
  for each row execute function public.membership_privilege_guard();

create or replace function public.membership_partner_guard()
returns trigger language plpgsql as $$
begin
  if new.status = 'published' and (new.agreement_signed_at is null or new.is_demo) then
    raise exception 'membership_partner_no_agreement' using errcode = 'P0001';
  end if;
  return new;
end $$;
drop trigger if exists trg_membership_partner_guard on public.membership_partners;
create trigger trg_membership_partner_guard before insert or update on public.membership_partners
  for each row execute function public.membership_partner_guard();

create table if not exists public.membership_partner_redemptions (
  id             uuid primary key default gen_random_uuid(),
  privilege_id   uuid not null references public.membership_partner_privileges(id) on delete cascade,
  membership_id  uuid not null references public.memberships(id) on delete cascade,
  contact_id     uuid references public.contacts(id) on delete set null,
  token_hash     text not null unique,
  short_code     text not null,
  status         text not null default 'issued' check (status in ('issued','validated','expired','cancelled')),
  issued_at      timestamptz not null default now(),
  expires_at     timestamptz not null,
  validated_at   timestamptz,
  validated_by   text
);
create index if not exists membership_redemptions_member_idx on public.membership_partner_redemptions (membership_id, issued_at desc);
create index if not exists membership_redemptions_code_idx on public.membership_partner_redemptions (short_code) where status = 'issued';

-- -----------------------------------------------------------------------------
-- Facturation des abonnements (aucun prélèvement réel tant que la Console ne l'active pas)
-- -----------------------------------------------------------------------------
create table if not exists public.membership_billing (
  id             uuid primary key default gen_random_uuid(),
  membership_id  uuid not null references public.memberships(id) on delete cascade,
  period_start   date not null,
  period_end     date not null,
  amount_cents   integer not null check (amount_cents >= 0),
  basis          text not null check (basis in ('ttc','ht')),
  status         text not null default 'scheduled' check (status in ('scheduled','paid','failed','refunded','offered','cancelled')),
  provider       text not null default 'manual' check (provider in ('stripe','sepa','invoice','manual')),
  provider_ref   text unique,
  attempts       integer not null default 0,
  paid_at        timestamptz,
  failed_at      timestamptz,
  note           text,
  set_by         text,
  created_at     timestamptz not null default now(),
  updated_at     timestamptz not null default now(),
  unique (membership_id, period_start)
);
create index if not exists membership_billing_status_idx on public.membership_billing (status, period_start);

-- Événements de paiement déjà traités (webhooks rejoués sans effet).
create table if not exists public.membership_billing_events (
  provider_event_id  text primary key,
  type               text not null,
  received_at        timestamptz not null default now()
);

-- -----------------------------------------------------------------------------
-- updated_at
-- -----------------------------------------------------------------------------
do $$ declare t text; begin
  foreach t in array array['membership_plans','memberships','membership_entitlements','membership_discounts','membership_upgrades',
                           'membership_usages','corporate_permissions','membership_partners','membership_partner_privileges','membership_billing']
  loop
    execute format('drop trigger if exists trg_%s_updated_at on public.%I', t, t);
    execute format('create trigger trg_%s_updated_at before update on public.%I for each row execute function public.set_updated_at()', t, t);
  end loop;
end $$;

-- -----------------------------------------------------------------------------
-- RLS : aucune politique → aucun accès anon/authenticated
-- -----------------------------------------------------------------------------
do $$ declare t text; begin
  foreach t in array array['membership_settings','membership_plans','membership_plan_versions','memberships','membership_cards',
                           'membership_beneficiaries','membership_entitlements','membership_entitlement_transactions',
                           'membership_qualifying_rides','membership_discounts','membership_upgrades','membership_usages',
                           'corporate_permissions','membership_partners','membership_partner_privileges',
                           'membership_partner_redemptions','membership_billing','membership_billing_events']
  loop
    execute format('alter table public.%I enable row level security', t);
  end loop;
end $$;

-- -----------------------------------------------------------------------------
-- Soldes disponibles (vue à droits d'appelant : RLS respectée)
-- -----------------------------------------------------------------------------
create or replace view public.membership_balances with (security_invoker = true) as
  select membership_id, kind,
         sum(granted) as granted, sum(reserved) as reserved, sum(consumed) as consumed,
         sum(granted - reserved - consumed) as available,
         min(expires_at) filter (where granted - reserved - consumed > 0) as next_expiry
  from public.membership_entitlements
  where period_start <= current_date and expires_at >= current_date
  group by membership_id, kind;
revoke all on public.membership_balances from anon, authenticated;

-- -----------------------------------------------------------------------------
-- Fonctions atomiques
-- -----------------------------------------------------------------------------

-- Numéro de membre : P-000127 / C-000248
create or replace function public.membership_next_number(p_segment text)
returns text language plpgsql as $$
begin
  if p_segment = 'private' then
    return 'P-' || lpad(nextval('public.membership_number_private')::text, 6, '0');
  elsif p_segment = 'corporate' then
    return 'C-' || lpad(nextval('public.membership_number_corporate')::text, 6, '0');
  end if;
  raise exception 'membership_bad_segment' using errcode = 'P0001';
end $$;

-- Attribution d'un droit pour une période (idempotente).
create or replace function public.membership_grant(
  p_membership uuid, p_kind text, p_qty numeric, p_start date, p_end date, p_expires date, p_key text, p_actor text default null)
returns jsonb language plpgsql as $$
declare e_id uuid;
begin
  if p_key is null or p_key = '' then raise exception 'membership_key_required' using errcode = 'P0001'; end if;
  if exists (select 1 from public.membership_entitlement_transactions where idempotency_key = p_key) then
    return jsonb_build_object('ok', true, 'replay', true);
  end if;
  if p_qty < 0 then raise exception 'membership_bad_quantity' using errcode = 'P0001'; end if;
  insert into public.membership_entitlements (membership_id, kind, period_start, period_end, expires_at, granted)
  values (p_membership, p_kind, p_start, p_end, p_expires, p_qty)
  on conflict (membership_id, kind, period_start) do update
    set granted = public.membership_entitlements.granted + excluded.granted,
        expires_at = greatest(public.membership_entitlements.expires_at, excluded.expires_at)
  returning id into e_id;
  insert into public.membership_entitlement_transactions (membership_id, entitlement_id, kind, op, quantity, idempotency_key, actor)
  values (p_membership, e_id, p_kind, 'grant', p_qty, p_key, p_actor);
  return jsonb_build_object('ok', true, 'entitlement_id', e_id);
end $$;

-- Réservation d'un droit pour une course : solde vérifié sous verrou, période qui expire en premier d'abord.
create or replace function public.membership_reserve(
  p_membership uuid, p_kind text, p_qty numeric, p_enquiry uuid, p_key text,
  p_beneficiary uuid default null, p_actor text default null)
returns jsonb language plpgsql as $$
declare
  m record; e record; left_qty numeric := p_qty; take numeric; n integer := 0; avail numeric;
begin
  if p_key is null or p_key = '' then raise exception 'membership_key_required' using errcode = 'P0001'; end if;
  if p_qty <= 0 then raise exception 'membership_bad_quantity' using errcode = 'P0001'; end if;
  if exists (select 1 from public.membership_entitlement_transactions where idempotency_key = p_key || ':1') then
    select coalesce(sum(available), 0) into avail from public.membership_balances where membership_id = p_membership and kind = p_kind;
    return jsonb_build_object('ok', true, 'replay', true, 'available', avail);
  end if;
  select status, payment_state into m from public.memberships where id = p_membership for update;
  if not found or m.status <> 'active' or m.payment_state in ('paused','suspended') then
    return jsonb_build_object('ok', false, 'code', 'membership_inactive');
  end if;
  for e in
    select id, granted - reserved - consumed as free from public.membership_entitlements
    where membership_id = p_membership and kind = p_kind
      and period_start <= current_date and expires_at >= current_date and granted - reserved - consumed > 0
    order by expires_at, period_start
    for update
  loop
    exit when left_qty <= 0;
    take := least(left_qty, e.free);
    update public.membership_entitlements set reserved = reserved + take where id = e.id;
    n := n + 1;
    insert into public.membership_entitlement_transactions
      (membership_id, entitlement_id, kind, op, quantity, enquiry_id, beneficiary_contact_id, idempotency_key, actor)
    values (p_membership, e.id, p_kind, 'reserve', take, p_enquiry, p_beneficiary, p_key || ':' || n, p_actor);
    left_qty := left_qty - take;
  end loop;
  if left_qty > 0 then
    raise exception 'membership_insufficient' using errcode = 'P0002';   -- annule toute la réservation
  end if;
  select coalesce(sum(available), 0) into avail from public.membership_balances where membership_id = p_membership and kind = p_kind;
  return jsonb_build_object('ok', true, 'available', avail);
exception when sqlstate 'P0002' then
  return jsonb_build_object('ok', false, 'code', 'insufficient');
end $$;

-- Règlement des droits réservés pour une course : consume (course réalisée), release (annulation
-- dans les délais), forfeit (annulation tardive ou absence). Rejouable sans effet.
create or replace function public.membership_settle(p_enquiry uuid, p_action text, p_actor text default null)
returns jsonb language plpgsql as $$
declare r record; done integer := 0;
begin
  if p_action not in ('consume','release','forfeit') then
    raise exception 'membership_bad_action' using errcode = 'P0001';
  end if;
  for r in
    select t.entitlement_id, t.membership_id, t.kind, max(t.beneficiary_contact_id::text)::uuid as who,
           sum(case when t.op = 'reserve' then t.quantity when t.op in ('consume','release','forfeit') then -t.quantity else 0 end) as open_qty
    from public.membership_entitlement_transactions t
    where t.enquiry_id = p_enquiry and t.entitlement_id is not null
    group by t.entitlement_id, t.membership_id, t.kind
  loop
    continue when r.open_qty <= 0;
    perform 1 from public.membership_entitlements where id = r.entitlement_id for update;
    if p_action = 'release' then
      update public.membership_entitlements set reserved = reserved - r.open_qty where id = r.entitlement_id;
    else
      update public.membership_entitlements set reserved = reserved - r.open_qty, consumed = consumed + r.open_qty where id = r.entitlement_id;
    end if;
    insert into public.membership_entitlement_transactions
      (membership_id, entitlement_id, kind, op, quantity, enquiry_id, beneficiary_contact_id, actor)
    values (r.membership_id, r.entitlement_id, r.kind, p_action, r.open_qty, p_enquiry, r.who, p_actor);
    done := done + 1;
  end loop;
  return jsonb_build_object('ok', true, 'settled', done);
end $$;

-- Ajustement manuel du gérant (geste commercial, correction), tracé.
create or replace function public.membership_adjust(p_entitlement uuid, p_delta numeric, p_key text, p_actor text, p_note text)
returns jsonb language plpgsql as $$
declare e record;
begin
  if exists (select 1 from public.membership_entitlement_transactions where idempotency_key = p_key) then
    return jsonb_build_object('ok', true, 'replay', true);
  end if;
  select * into e from public.membership_entitlements where id = p_entitlement for update;
  if not found then return jsonb_build_object('ok', false, 'code', 'not_found'); end if;
  if e.granted + p_delta < e.reserved + e.consumed then
    return jsonb_build_object('ok', false, 'code', 'below_used');
  end if;
  update public.membership_entitlements set granted = granted + p_delta where id = p_entitlement;
  insert into public.membership_entitlement_transactions (membership_id, entitlement_id, kind, op, quantity, idempotency_key, actor, note)
  values (e.membership_id, e.id, e.kind, 'adjust', p_delta, p_key, p_actor, p_note);
  return jsonb_build_object('ok', true);
end $$;

-- Validation d'un justificatif partenaire : une seule fois, avant expiration.
create or replace function public.membership_redeem(p_token_hash text, p_by text)
returns jsonb language plpgsql as $$
declare r record;
begin
  select * into r from public.membership_partner_redemptions where token_hash = p_token_hash for update;
  if not found then return jsonb_build_object('ok', false, 'code', 'unknown'); end if;
  if r.status = 'validated' then return jsonb_build_object('ok', false, 'code', 'already_used', 'validated_at', r.validated_at); end if;
  if r.status <> 'issued' or r.expires_at < now() then
    update public.membership_partner_redemptions set status = 'expired' where id = r.id and status = 'issued';
    return jsonb_build_object('ok', false, 'code', 'expired');
  end if;
  update public.membership_partner_redemptions set status = 'validated', validated_at = now(), validated_by = p_by where id = r.id;
  insert into public.membership_usages (membership_id, redemption_id, kind, beneficiary_contact_id, status)
  values (r.membership_id, r.id, 'partner', r.contact_id, 'realized');
  return jsonb_build_object('ok', true, 'id', r.id);
end $$;

-- Événement de paiement : true la première fois, false s'il a déjà été traité.
create or replace function public.membership_billing_event_once(p_event text, p_type text)
returns boolean language plpgsql as $$
begin
  insert into public.membership_billing_events (provider_event_id, type) values (p_event, p_type);
  return true;
exception when unique_violation then
  return false;
end $$;

do $$ declare f text; begin
  foreach f in array array[
    'membership_next_number(text)',
    'membership_grant(uuid,text,numeric,date,date,date,text,text)',
    'membership_reserve(uuid,text,numeric,uuid,text,uuid,text)',
    'membership_settle(uuid,text,text)',
    'membership_adjust(uuid,numeric,text,text,text)',
    'membership_redeem(text,text)',
    'membership_billing_event_once(text,text)']
  loop
    execute format('revoke all on function public.%s from public, anon, authenticated', f);
    execute format('grant execute on function public.%s to service_role', f);
  end loop;
end $$;

-- -----------------------------------------------------------------------------
-- Réglages et formules d'origine — en BROUILLON (propositions, à valider)
-- -----------------------------------------------------------------------------
insert into public.membership_settings (key, value) values
  ('program', jsonb_build_object(
     'qr_ttl_seconds', 300,
     'min_margin_pct', 20,
     'grace_days', 7,
     'pause_after_days', 7,
     'suspend_after_days', 30,
     'upgrade_paths', jsonb_build_object('c','e','e','s'),
     'upgrade_excluded', jsonb_build_array('v','w','p','g','maybach'),
     'cancel_release_hours', 24,
     'commercial_status', 'draft'))
on conflict (key) do nothing;

do $$
declare
  rec record; pid uuid; vid uuid;
begin
  for rec in select * from (values
    ('private_silver',      'private',   10, 'Silver',    'silver', null::int, 'ttc',
      '{"discount_pct":0,"discount_label":"Offres exclusives ponctuelles","welcome_upgrade":1,"entitlements":{},"beneficiaries":[],
        "qualification":{"rides":6,"window_months":6,"validity_months":12,"renew_rides":6},
        "perks":["Carte digitale Silver","Un surclassement de bienvenue offert","Offres réservées aux membres","Privilèges partenaires","Préférences de voyage mémorisées","Accès aux offres Gold et Signature"]}'::jsonb),
    ('private_gold',        'private',   20, 'Gold',      'gold',   52900, 'ttc',
      '{"discount_pct":7,"discount_label":"Jusqu’à 7 %","beneficiaries":["spouse"],"carry_over_months":3,
        "entitlements":{"transfer_business":{"qty":12,"per":"year"},"upgrade":{"qty":12,"per":"year"},"greeter":{"qty":1,"per":"year"},"concierge":{"qty":6,"per":"month","carry":false}},
        "perks":["Référent personnel dédié","Privilèges partenaires Gold","Extension des privilèges au conjoint","Réservations prioritaires selon disponibilité"]}'::jsonb),
    ('private_signature',   'private',   30, 'Signature', 'black',  125000, 'ttc',
      '{"discount_pct":10,"discount_label":"Jusqu’à 10 %","beneficiaries":["spouse","child"],"carry_over_months":3,
        "entitlements":{"transfer_business":{"qty":12,"per":"year"},"dispo_hours":{"qty":3,"per":"month","carry":true},"upgrade":{"qty":12,"per":"year"},"greeter":{"qty":4,"per":"year"},"concierge":{"qty":15,"per":"month","carry":false}},
        "perks":["Référent personnel proactif","Privilèges partenaires Signature","Extension des privilèges au conjoint et aux enfants","Accès privilégié aux expériences Signature"]}'::jsonb),
    ('corporate_access',    'corporate', 10, 'Access',    'silver', null, 'ht',
      '{"discount_pct":0,"discount_label":"Tarifs préférentiels selon accord commercial","users":null,"entitlements":{},
        "perks":["Compte professionnel","Réservations à la demande","Demandes de devis","Facturation centralisée sous conditions","Tarification selon accords commerciaux","Accès aux offres partenaires disponibles"]}'::jsonb),
    ('corporate_business',  'corporate', 20, 'Business',  'gold',   39000, 'ht',
      '{"discount_pct":5,"discount_label":"Jusqu’à 5 %","users":5,"carry_over_months":3,
        "entitlements":{"transfer_business":{"qty":12,"per":"year"},"concierge":{"qty":5,"per":"month","carry":false}},
        "perks":["Facturation centralisée","Reporting mensuel","Privilèges partenaires professionnels"]}'::jsonb),
    ('corporate_executive', 'corporate', 30, 'Executive', 'navy',   129000, 'ht',
      '{"discount_pct":7,"discount_label":"Jusqu’à 7 %","users":15,"carry_over_months":3,
        "entitlements":{"transfer_business":{"qty":24,"per":"year"},"dispo_hours":{"qty":3,"per":"month","carry":true},"upgrade":{"qty":24,"per":"year"},"greeter":{"qty":2,"per":"year"},"concierge":{"qty":15,"per":"month","carry":false}},
        "perks":["Référent dédié","Reporting et suivi budgétaire","Privilèges partenaires Executive"]}'::jsonb),
    ('corporate_signature', 'corporate', 40, 'Signature', 'black',  269000, 'ht',
      '{"discount_pct":10,"discount_label":"Jusqu’à 10 %","users":30,"carry_over_months":3,
        "entitlements":{"transfer_business":{"qty":48,"per":"year"},"dispo_hours":{"qty":6,"per":"month","carry":true},"upgrade":{"qty":48,"per":"year"},"greeter":{"qty":6,"per":"year"},"concierge":{"qty":30,"per":"month","carry":false}},
        "perks":["Référent dédié","Revue trimestrielle des besoins et dépenses","Privilèges partenaires Signature"]}'::jsonb),
    ('corporate_bespoke',   'corporate', 50, 'Bespoke',   'ivory',  null, 'ht',
      '{"discount_pct":0,"discount_label":"Remises personnalisées selon contrat","users":null,"bespoke":true,"entitlements":{},
        "perks":["Utilisateurs, droits et tarifs sur mesure","Roadshows, navettes, délégations, groupes","Reporting et conditions contractuelles dédiés"]}'::jsonb)
  ) as v(code, segment, rank, name, finish, price, basis, terms)
  loop
    insert into public.membership_plans (code, segment, rank, name, finish, status)
    values (rec.code, rec.segment, rec.rank, rec.name, rec.finish, 'draft')
    on conflict (code) do nothing
    returning id into pid;
    if pid is not null then
      insert into public.membership_plan_versions (plan_id, version, status, price_cents, price_basis, terms, created_by, note)
      values (pid, 1, 'draft', rec.price, rec.basis, rec.terms, 'migration 009', 'Proposition du cahier des charges, à valider avant activation.')
      returning id into vid;
      update public.membership_plans set current_version_id = vid where id = pid;
    end if;
  end loop;
end $$;

-- Remises par défaut : une règle générale par formule, en brouillon.
insert into public.membership_discounts (plan_code, pct, status, note)
select v.code, v.pct, 'draft', 'Règle générale de la formule (cahier des charges).'
from (values ('private_gold', 7), ('private_signature', 10), ('corporate_business', 5),
             ('corporate_executive', 7), ('corporate_signature', 10)) as v(code, pct)
where not exists (select 1 from public.membership_discounts d where d.plan_code = v.code);
