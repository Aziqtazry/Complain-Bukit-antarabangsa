-- Run as the database owner after creating a LOGIN role named bukit_portal
-- and running the Laravel migrations.
BEGIN;

GRANT CONNECT ON DATABASE postgres TO bukit_portal;
GRANT USAGE ON SCHEMA public TO bukit_portal;
GRANT SELECT, INSERT ON public.complaints, public.complaint_updates TO bukit_portal;
GRANT UPDATE (status, updated_at) ON public.complaints TO bukit_portal;
GRANT USAGE ON SEQUENCE public.complaints_id_seq, public.complaint_updates_id_seq TO bukit_portal;

GRANT SELECT ON public.users TO bukit_portal;
GRANT UPDATE (password, remember_token, must_change_password, updated_at) ON public.users TO bukit_portal;

GRANT SELECT, INSERT, UPDATE, DELETE ON public.email_verifications,
    public.sessions, public.cache, public.cache_locks TO bukit_portal;

DO $policies$
DECLARE
    app_table text;
BEGIN
    FOREACH app_table IN ARRAY ARRAY[
        'complaints', 'complaint_updates', 'users', 'email_verifications', 'sessions', 'cache', 'cache_locks'
    ] LOOP
        IF NOT EXISTS (
            SELECT 1 FROM pg_policies
            WHERE schemaname = 'public' AND tablename = app_table AND policyname = 'bukit_portal_access'
        ) THEN
            EXECUTE format(
                'CREATE POLICY bukit_portal_access ON public.%I TO bukit_portal USING (true) WITH CHECK (true)',
                app_table
            );
        END IF;
    END LOOP;
END
$policies$;

COMMIT;