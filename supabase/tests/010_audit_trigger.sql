begin;
select plan(2);

insert into auth.users (id,email) values ('22222222-2222-2222-2222-2222222222a5','adm5@t.dev');
update public.profiles set role='admin' where id='22222222-2222-2222-2222-2222222222a5';
insert into public.products (id,name,slug,price) values ('bbbbbbbb-bbbb-bbbb-bbbb-bbbbbbbbbb02','A','a',5);

select set_config('request.jwt.claims', json_build_object('sub','22222222-2222-2222-2222-2222222222a5')::text, true);
set local role authenticated;
update public.products set price = 9 where id='bbbbbbbb-bbbb-bbbb-bbbb-bbbbbbbbbb02';

reset role;
select is((select count(*)::int from public.audit_log
           where entity_type='products' and action='update'
             and entity_id='bbbbbbbb-bbbb-bbbb-bbbb-bbbbbbbbbb02'),
          1, 'product update writes one audit row');
select is((select changes->'price'->>'new' from public.audit_log
           where entity_id='bbbbbbbb-bbbb-bbbb-bbbb-bbbbbbbbbb02' and action='update'),
          '9.00', 'audit captures new price value');

select finish();
rollback;
