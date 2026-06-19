begin;
select plan(1);
insert into auth.users (id,email) values ('66666666-6666-6666-6666-666666666601','usr6@t.dev');

select set_config('request.jwt.claims', json_build_object('sub','66666666-6666-6666-6666-666666666601')::text, true);
set local role authenticated;
select public.log_login_event('login', '203.0.113.5', 'pgTAP');

reset role;
select is((select event from public.login_activity
           where user_id='66666666-6666-6666-6666-666666666601'),
          'login', 'log_login_event records a login row for the caller');
select finish();
rollback;
