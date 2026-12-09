-- Tests de la migration 009 (à lancer sur une base locale ou de recette, jamais en production).
-- psql "$DATABASE_URL" -v ON_ERROR_STOP=1 -f supabase/tests/009_membership_test.sql
-- Tout se passe dans une transaction annulée à la fin.
begin;

do $$
declare
  c uuid; o uuid; e1 uuid; e2 uuid; m uuid; mc uuid; v uuid; r jsonb; n text; ok boolean; p uuid; pr uuid; avail numeric;
begin
  insert into public.contacts (first_name, last_name, email) values ('Test', 'Membre', 'membre.test@example.invalid') returning id into c;
  insert into public.organizations (name) values ('Maison Test') returning id into o;
  insert into public.enquiries (contact_id, category, subcategory, status, source) values (c, 'mobility', 'transfer', 'new', 'espace') returning id into e1;
  insert into public.enquiries (contact_id, category, subcategory, status, source) values (c, 'mobility', 'transfer', 'new', 'espace') returning id into e2;

  -- Numéros de membre
  n := public.membership_next_number('private');
  assert n ~ '^P-[0-9]{6}$', 'numéro Private';
  assert public.membership_next_number('corporate') ~ '^C-[0-9]{6}$', 'numéro Corporate';

  -- Adhésion Corporate Signature active
  select current_version_id into v from public.membership_plans where code = 'corporate_signature';
  insert into public.memberships (plan_id, plan_version_id, segment, organization_id, member_number, status, payment_state, started_at, member_since)
  select id, v, 'corporate', o, public.membership_next_number('corporate'), 'active', 'ok', now(), 2027 from public.membership_plans where code = 'corporate_signature'
  returning id into mc;

  -- Une seule adhésion vivante par titulaire
  begin
    insert into public.memberships (plan_id, plan_version_id, segment, organization_id, member_number, status)
    select id, v, 'corporate', o, 'C-DOUBLON', 'pending' from public.membership_plans where code = 'corporate_signature';
    raise exception 'doublon accepté';
  exception when unique_violation then null; end;

  -- 48 transferts et 48 surclassements
  r := public.membership_grant(mc, 'transfer_business', 48, current_date, current_date + 364, current_date + 364, 'g-t-1');
  r := public.membership_grant(mc, 'upgrade', 48, current_date, current_date + 364, current_date + 364, 'g-u-1');
  r := public.membership_grant(mc, 'upgrade', 48, current_date, current_date + 364, current_date + 364, 'g-u-1');   -- rejoué
  select available into avail from public.membership_balances where membership_id = mc and kind = 'upgrade';
  assert avail = 48, 'attribution idempotente';

  -- Cas 3 du cahier des charges : transfert inclus + surclassement
  r := public.membership_reserve(mc, 'transfer_business', 1, e1, 'res-e1-t');
  assert (r->>'ok')::boolean and (r->>'available')::numeric = 47, 'réservation transfert';
  r := public.membership_reserve(mc, 'upgrade', 1, e1, 'res-e1-u');
  r := public.membership_reserve(mc, 'upgrade', 1, e1, 'res-e1-u');   -- double clic
  assert (r->>'replay')::boolean, 'réservation rejouée';
  select available into avail from public.membership_balances where membership_id = mc and kind = 'upgrade';
  assert avail = 47, 'pas de double consommation';

  -- Course réalisée : consommation, puis règlement rejoué sans effet
  r := public.membership_settle(e1, 'consume');
  assert (r->>'settled')::int = 2, 'deux droits consommés';
  r := public.membership_settle(e1, 'consume');
  assert (r->>'settled')::int = 0, 'consommation idempotente';
  assert (select consumed from public.membership_entitlements where membership_id = mc and kind = 'transfer_business') = 1, 'consommé = 1';
  assert (select reserved from public.membership_entitlements where membership_id = mc and kind = 'transfer_business') = 0, 'réservé = 0';

  -- Annulation dans les délais : droit restitué
  r := public.membership_reserve(mc, 'transfer_business', 1, e2, 'res-e2-t');
  r := public.membership_settle(e2, 'release');
  select available into avail from public.membership_balances where membership_id = mc and kind = 'transfer_business';
  assert avail = 47, 'droit restitué';

  -- Solde insuffisant : rien n'est réservé
  r := public.membership_reserve(mc, 'greeter', 1, e2, 'res-e2-g');
  assert not (r->>'ok')::boolean and r->>'code' = 'insufficient', 'greeter absent';
  r := public.membership_grant(mc, 'greeter', 1, current_date, current_date + 364, current_date + 364, 'g-g-1');
  r := public.membership_reserve(mc, 'greeter', 2, e2, 'res-e2-g2');
  assert r->>'code' = 'insufficient', 'quantité supérieure au solde';
  assert (select reserved from public.membership_entitlements where membership_id = mc and kind = 'greeter') = 0, 'aucune réservation partielle';

  -- Adhésion suspendue : aucun droit utilisable
  update public.memberships set payment_state = 'paused' where id = mc;
  r := public.membership_reserve(mc, 'transfer_business', 1, e2, 'res-e2-t2');
  assert r->>'code' = 'membership_inactive', 'paiement en pause';
  update public.memberships set payment_state = 'ok' where id = mc;

  -- Report limité : la période qui expire en premier est utilisée d'abord
  r := public.membership_grant(mc, 'dispo_hours', 3, current_date - 60, current_date - 31, current_date + 30, 'g-h-old');
  r := public.membership_grant(mc, 'dispo_hours', 3, current_date - 30, current_date, current_date + 60, 'g-h-new');
  r := public.membership_reserve(mc, 'dispo_hours', 4, e2, 'res-e2-h');
  assert (select reserved from public.membership_entitlements where membership_id = mc and kind = 'dispo_hours' and period_start = current_date - 60) = 3, 'ancienne période d’abord';
  assert (r->>'available')::numeric = 2, '6 − 4 = 2 heures';

  -- Ajustement sous le consommé refusé
  r := public.membership_adjust((select id from public.membership_entitlements where membership_id = mc and kind = 'transfer_business'), -48, 'adj-1', 'test', 'trop');
  assert r->>'code' = 'below_used', 'ajustement refusé';

  -- Version approuvée figée
  update public.membership_plan_versions set status = 'approved' where id = v;
  begin
    update public.membership_plan_versions set price_cents = 1 where id = v;
    raise exception 'version modifiée';
  exception when sqlstate 'P0001' then
    if sqlerrm <> 'membership_version_frozen' then raise; end if;
  end;

  -- Privilège : jamais publié sans accord
  insert into public.membership_partners (name, category) values ('Partenaire test', 'hotel') returning id into p;
  begin
    insert into public.membership_partner_privileges (partner_id, title, status) values (p, 'Départ tardif', 'published');
    raise exception 'privilège publié sans accord';
  exception when sqlstate 'P0001' then null; end;
  update public.membership_partners set agreement_signed_at = current_date, status = 'published' where id = p;
  insert into public.membership_partner_privileges (partner_id, title, status, usage) values (p, 'Départ tardif', 'published', 'single') returning id into pr;

  -- Justificatif validé une seule fois
  insert into public.membership_partner_redemptions (privilege_id, membership_id, token_hash, short_code, expires_at)
  values (pr, mc, 'hash-1', '4831', now() + interval '5 minutes');
  r := public.membership_redeem('hash-1', 'partenaire');
  assert (r->>'ok')::boolean, 'validation';
  r := public.membership_redeem('hash-1', 'partenaire');
  assert r->>'code' = 'already_used', 'pas de seconde validation';
  insert into public.membership_partner_redemptions (privilege_id, membership_id, token_hash, short_code, expires_at)
  values (pr, mc, 'hash-2', '9999', now() - interval '1 second');
  r := public.membership_redeem('hash-2', 'partenaire');
  assert r->>'code' = 'expired', 'justificatif expiré';

  -- Webhook rejoué
  ok := public.membership_billing_event_once('evt_1', 'invoice.paid');
  assert ok, 'premier événement';
  ok := public.membership_billing_event_once('evt_1', 'invoice.paid');
  assert not ok, 'événement rejoué ignoré';

  raise notice 'Tous les tests 009 passent.';
end $$;

rollback;
