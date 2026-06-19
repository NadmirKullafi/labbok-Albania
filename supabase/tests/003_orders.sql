begin;
select plan(4);
select has_table('public','orders','orders exists');
select has_table('public','order_items','order_items exists');
select has_table('public','order_tracking','order_tracking exists');
select col_default_is('public','orders','currency','ALL'::text,'currency defaults to ALL');
select finish();
rollback;
