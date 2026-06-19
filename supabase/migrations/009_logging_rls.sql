-- 009 — logging RLS: admins cannot see superadmin audit rows
create policy audit_select on public.audit_log
  for select using (
    public.current_user_role() = 'superadmin'
    or (public.current_user_role() = 'admin' and coalesce(actor_role,'customer') <> 'superadmin')
  );

create policy login_activity_select on public.login_activity
  for select using (user_id = auth.uid() or public.is_staff());
