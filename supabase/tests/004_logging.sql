begin;
select plan(3);
select has_table('public','audit_log','audit_log exists');
select has_table('public','login_activity','login_activity exists');
select has_column('public','audit_log','changes','audit_log has changes jsonb');
select finish();
rollback;
