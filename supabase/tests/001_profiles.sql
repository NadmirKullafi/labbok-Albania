begin;
select plan(4);

select has_table('public', 'profiles', 'profiles table exists');
select has_type('user_role', 'user_role enum exists');
select col_default_is('public', 'profiles', 'role', 'customer'::text, 'role defaults to customer');

-- inserting an auth user auto-creates a profile
insert into auth.users (id, email) values ('00000000-0000-0000-0000-000000000001', 'a@test.dev');
select is(
  (select role::text from public.profiles where id = '00000000-0000-0000-0000-000000000001'),
  'customer',
  'new auth user gets a customer profile'
);

select finish();
rollback;
