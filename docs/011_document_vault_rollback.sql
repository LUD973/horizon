-- Annulation de 011 (classeur). À n'utiliser qu'avant toute mise en service réelle :
-- le registre des pièces serait perdu (les fichiers restent dans le dossier privé du site).
drop trigger if exists trg_vault_documents_nodelete on public.vault_documents;
drop trigger if exists trg_vault_documents_guard on public.vault_documents;
drop trigger if exists trg_vault_events_append_only on public.vault_events;
drop table if exists public.vault_events;
drop table if exists public.vault_relations;
drop table if exists public.vault_documents;
drop function if exists public.vault_documents_guard();
drop function if exists public.vault_documents_nodelete();
drop function if exists public.vault_events_append_only();
