-- 006 — profiles role-change hierarchy + last-superadmin guards

-- Staff may update OTHER profiles (role assignment); the trigger below enforces
-- the hierarchy. Combined (OR) with profiles_update_self from migration 005,
-- so customers can still edit their own row only.
create policy profiles_update_staff on public.profiles
  for update using (public.current_user_role() in ('admin','superadmin'))
  with check (public.current_user_role() in ('admin','superadmin'));

create or replace function public.enforce_role_change()
returns trigger
language plpgsql security definer set search_path = public
as $$
declare actor user_role := public.current_user_role();
begin
  -- Hierarchy checks apply only to authenticated app users. The service role /
  -- SQL Editor (no JWT, auth.uid() is null) is trusted for setup & bootstrap.
  if auth.uid() is not null then
    -- admins may not modify other admin/superadmin accounts at all
    if actor = 'admin' and old.role in ('admin','superadmin') and old.id <> auth.uid() then
      raise exception 'admins cannot modify admin or superadmin accounts';
    end if;

    if new.role is distinct from old.role then
      if actor = 'admin' then
        if new.role in ('admin','superadmin') then
          raise exception 'admins may only manage the sales role';
        end if;
      elsif actor <> 'superadmin' then
        raise exception 'insufficient privilege to change roles';
      end if;
    end if;
  end if;

  -- last-superadmin guard always applies (demotion path)
  if old.role = 'superadmin' and new.role <> 'superadmin' then
    if (select count(*) from public.profiles where role='superadmin' and id <> old.id) = 0 then
      raise exception 'cannot remove the last superadmin';
    end if;
  end if;
  return new;
end;
$$;

create trigger enforce_role_change
  before update on public.profiles
  for each row execute function public.enforce_role_change();

-- block deleting the last superadmin too
create or replace function public.protect_last_superadmin_delete()
returns trigger language plpgsql security definer set search_path = public as $$
begin
  if old.role='superadmin' and
     (select count(*) from public.profiles where role='superadmin' and id <> old.id) = 0 then
    raise exception 'cannot delete the last superadmin';
  end if;
  return old;
end;$$;

create trigger protect_last_superadmin
  before delete on public.profiles
  for each row execute function public.protect_last_superadmin_delete();
