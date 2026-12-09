-- Retour arrière de 009_membership.sql (supprime TOUTES les données Membership).
-- À n'exécuter que sur décision du gérant, après export des tables membership_*.
begin;
drop view if exists public.membership_balances;
drop function if exists public.membership_next_number(text);
drop function if exists public.membership_grant(uuid,text,numeric,date,date,date,text,text);
drop function if exists public.membership_reserve(uuid,text,numeric,uuid,text,uuid,text);
drop function if exists public.membership_settle(uuid,text,text);
drop function if exists public.membership_adjust(uuid,numeric,text,text,text);
drop function if exists public.membership_redeem(text,text);
drop function if exists public.membership_billing_event_once(text,text);
drop table if exists public.membership_billing_events, public.membership_billing, public.membership_partner_redemptions,
  public.membership_partner_privileges, public.membership_partners, public.corporate_permissions, public.membership_usages,
  public.membership_upgrades, public.membership_discounts, public.membership_qualifying_rides,
  public.membership_entitlement_transactions, public.membership_entitlements, public.membership_beneficiaries,
  public.membership_cards, public.memberships cascade;
alter table if exists public.membership_plans drop constraint if exists membership_plans_current_version_fk;
drop table if exists public.membership_plan_versions, public.membership_plans, public.membership_settings cascade;
drop function if exists public.membership_version_freeze();
drop function if exists public.membership_privilege_guard();
drop function if exists public.membership_partner_guard();
drop sequence if exists public.membership_number_private, public.membership_number_corporate;
update public.contacts set client_tier = 'black' where client_tier = 'signature';
alter table public.contacts drop constraint if exists contacts_client_tier_check;
alter table public.contacts add constraint contacts_client_tier_check check (client_tier in ('standard','regular','vip','silver','gold','black'));
commit;
