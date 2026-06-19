begin;
select plan(3);

insert into auth.users (id,email) values
 ('55555555-5555-5555-5555-555555555501','sal1@t.dev'),
 ('22222222-2222-2222-2222-2222222222a3','adm3@t.dev');
update public.profiles set role='sales' where id='55555555-5555-5555-5555-555555555501';
update public.profiles set role='admin' where id='22222222-2222-2222-2222-2222222222a3';
insert into public.products (id,name,slug,price) values
 ('bbbbbbbb-bbbb-bbbb-bbbb-bbbbbbbbbb01','P','p',10);

-- sales may update price
select set_config('request.jwt.claims', json_build_object('sub','55555555-5555-5555-5555-555555555501')::text, true);
set local role authenticated;
select lives_ok($$ update public.products set price=12 where id='bbbbbbbb-bbbb-bbbb-bbbb-bbbbbbbbbb01' $$,
  'sales may change price');

-- sales may NOT update name
select throws_ok($$ update public.products set name='X' where id='bbbbbbbb-bbbb-bbbb-bbbb-bbbbbbbbbb01' $$,
  'P0001', null, 'sales may not change name');

-- sales may NOT insert a product (RLS WITH CHECK violation raises 42501)
select throws_ok($$ insert into public.products (name,slug,price) values ('Z','z',1) $$,
  '42501', null, 'sales insert blocked by RLS');

select finish();
rollback;
