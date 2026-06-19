begin;
select plan(3);

-- arrange: one SA, one admin, one customer (owner insert bypasses RLS)
insert into auth.users (id,email) values
 ('11111111-1111-1111-1111-111111111111','sa@t.dev'),
 ('22222222-2222-2222-2222-222222222222','adm@t.dev'),
 ('33333333-3333-3333-3333-333333333333','cust@t.dev');
update public.profiles set role='superadmin' where id='11111111-1111-1111-1111-111111111111';
update public.profiles set role='admin'      where id='22222222-2222-2222-2222-222222222222';

-- act as admin: promoting a customer to 'sales' is allowed
select set_config('request.jwt.claims', json_build_object('sub','22222222-2222-2222-2222-222222222222')::text, true);
set local role authenticated;
select lives_ok($$ update public.profiles set role='sales' where id='33333333-3333-3333-3333-333333333333' $$,
  'admin may promote customer to sales');

-- act as admin: promoting to 'admin' is rejected
select throws_ok($$ update public.profiles set role='admin' where id='33333333-3333-3333-3333-333333333333' $$,
  'P0001', null, 'admin may not grant admin role');

-- act as superadmin: demoting the last SA is rejected
reset role;
select set_config('request.jwt.claims', json_build_object('sub','11111111-1111-1111-1111-111111111111')::text, true);
set local role authenticated;
select throws_ok($$ update public.profiles set role='admin' where id='11111111-1111-1111-1111-111111111111' $$,
  'P0001', null, 'cannot demote the last superadmin');

select finish();
rollback;
