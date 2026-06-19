-- 010 — audit trigger with field-level before/after diffs
create or replace function public.fn_audit()
returns trigger language plpgsql security definer set search_path = public as $$
declare
  v_changes jsonb := '{}'::jsonb;
  v_entity_id uuid;
  k text;
  old_j jsonb;
  new_j jsonb;
begin
  old_j := case when tg_op <> 'INSERT' then to_jsonb(old) else '{}'::jsonb end;
  new_j := case when tg_op <> 'DELETE' then to_jsonb(new) else '{}'::jsonb end;

  if tg_op = 'UPDATE' then
    for k in select jsonb_object_keys(new_j) loop
      if new_j->k is distinct from old_j->k then
        v_changes := v_changes || jsonb_build_object(k, jsonb_build_object('old', old_j->k, 'new', new_j->k));
      end if;
    end loop;
  elsif tg_op = 'INSERT' then
    v_changes := jsonb_build_object('_new', new_j);
  else
    v_changes := jsonb_build_object('_old', old_j);
  end if;

  v_entity_id := coalesce((new_j->>'id')::uuid, (old_j->>'id')::uuid);

  insert into public.audit_log (actor_id, actor_role, action, entity_type, entity_id, changes)
  values (auth.uid(), public.current_user_role(), lower(tg_op), tg_table_name, v_entity_id, v_changes);

  return coalesce(new, old);
end;$$;

create trigger audit_products       after insert or update or delete on public.products       for each row execute function public.fn_audit();
create trigger audit_categories     after insert or update or delete on public.categories     for each row execute function public.fn_audit();
create trigger audit_orders         after insert or update or delete on public.orders         for each row execute function public.fn_audit();
create trigger audit_order_items    after insert or update or delete on public.order_items    for each row execute function public.fn_audit();
create trigger audit_order_tracking after insert or update or delete on public.order_tracking for each row execute function public.fn_audit();
create trigger audit_profiles       after insert or update or delete on public.profiles       for each row execute function public.fn_audit();
