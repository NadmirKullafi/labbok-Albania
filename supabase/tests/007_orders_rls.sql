begin;
select plan(3);

insert into auth.users (id,email) values
 ('22222222-2222-2222-2222-2222222222a2','adm2@t.dev'),
 ('11111111-1111-1111-1111-1111111111a2','sa2@t.dev');
update public.profiles set role='admin'      where id='22222222-2222-2222-2222-2222222222a2';
update public.profiles set role='superadmin' where id='11111111-1111-1111-1111-1111111111a2';
insert into public.orders (id, total) values ('dddddddd-dddd-dddd-dddd-dddddddddd01', 100);

-- admin can read the order
select set_config('request.jwt.claims', json_build_object('sub','22222222-2222-2222-2222-2222222222a2')::text, true);
set local role authenticated;
select is( (select count(*)::int from public.orders), 1, 'admin reads all orders');

-- admin DELETE removes 0 rows (blocked by RLS)
delete from public.orders where id='dddddddd-dddd-dddd-dddd-dddddddddd01';
select is( (select count(*)::int from public.orders), 1, 'admin delete is blocked by RLS');

-- superadmin DELETE succeeds
reset role;
select set_config('request.jwt.claims', json_build_object('sub','11111111-1111-1111-1111-1111111111a2')::text, true);
set local role authenticated;
delete from public.orders where id='dddddddd-dddd-dddd-dddd-dddddddddd01';
select is( (select count(*)::int from public.orders), 0, 'superadmin delete succeeds');

select finish();
rollback;
