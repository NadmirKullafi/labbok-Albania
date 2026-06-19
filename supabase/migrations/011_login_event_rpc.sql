-- 011 — login-activity RPC
create or replace function public.log_login_event(
  p_event text, p_ip text default null, p_user_agent text default null)
returns void
language plpgsql security definer set search_path = public as $$
begin
  if p_event not in ('login','logout','failed','2fa_challenge') then
    raise exception 'invalid login event: %', p_event;
  end if;
  if auth.uid() is null then
    raise exception 'must be authenticated to log a login event';
  end if;
  insert into public.login_activity (user_id, event, ip, user_agent)
  values (auth.uid(), p_event, nullif(p_ip,'')::inet, p_user_agent);
end;$$;

grant execute on function public.log_login_event(text, text, text) to authenticated;
