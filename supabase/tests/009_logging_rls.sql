begin;
select plan(2);

insert into auth.users (id,email) values
 ('22222222-2222-2222-2222-2222222222a4','adm4@t.dev'),
 ('11111111-1111-1111-1111-1111111111a4','sa4@t.dev');
update public.profiles set role='admin'      where id='22222222-2222-2222-2222-2222222222a4';
update public.profiles set role='superadmin' where id='11111111-1111-1111-1111-1111111111a4';

-- the audit trigger logged the arrange writes above; clear so we assert on known rows only
delete from public.audit_log;
insert into public.audit_log (actor_role, action, entity_type) values
 ('admin','update','products'), ('superadmin','delete','orders');

-- admin sees only the non-superadmin row
select set_config('request.jwt.claims', json_build_object('sub','22222222-2222-2222-2222-2222222222a4')::text, true);
set local role authenticated;
select is((select count(*)::int from public.audit_log), 1, 'admin sees only non-superadmin audit rows');

-- superadmin sees both
reset role;
select set_config('request.jwt.claims', json_build_object('sub','11111111-1111-1111-1111-1111111111a4')::text, true);
set local role authenticated;
select is((select count(*)::int from public.audit_log), 2, 'superadmin sees all audit rows');

select finish();
rollback;
