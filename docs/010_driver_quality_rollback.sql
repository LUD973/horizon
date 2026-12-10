-- Retour arrière de la migration 010 (Horizon Driver : charte, qualité, conformité).
-- ATTENTION : supprime les signatures, évaluations, incidents et le journal. À n'utiliser qu'avant toute signature réelle.
drop table if exists public.driver_charter_acceptances cascade;
drop table if exists public.driver_charter_versions cascade;
drop table if exists public.driver_quality_scores cascade;
drop table if exists public.driver_certifications cascade;
drop table if exists public.driver_incidents cascade;
drop table if exists public.driver_training_records cascade;
drop table if exists public.driver_compliance_status cascade;
drop table if exists public.driver_audit_logs cascade;
drop table if exists public.driver_quality_settings cascade;
drop function if exists public.driver_charter_versions_freeze();
drop function if exists public.driver_charter_versions_nodelete();
drop function if exists public.driver_charter_acceptances_immutable();
drop function if exists public.driver_audit_logs_append_only();
delete from public.feature_flags where name = 'driver_certification_enabled';
