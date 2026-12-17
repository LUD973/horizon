-- 012 — Fixe le search_path des fonctions du schéma public (avis de sécurité Supabase 0011
-- « function_search_path_mutable », contrôle du 17 décembre 2026).
--
-- Sans search_path fixé, une fonction résout ses tables selon le chemin de la session qui l'appelle.
-- On le fige sur public (où sont les tables qu'elles utilisent), puis pg_temp en dernier.
-- Le comportement ne change pas : seules les références non qualifiées sont verrouillées sur public.
-- Aucune donnée n'est modifiée.

alter function public.set_updated_at() set search_path = public, pg_temp;
alter function public.next_enquiry_reference(integer) set search_path = public, pg_temp;
alter function public.assign_enquiry_reference() set search_path = public, pg_temp;
alter function public.purge_audit_ip(integer) set search_path = public, pg_temp;
