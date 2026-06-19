begin;
select plan(5);
select has_table('public','categories','categories exists');
select has_table('public','products','products exists');
select has_table('public','product_images','product_images exists');
select col_type_is('public','products','price','numeric(10,2)','price is numeric(10,2)');
select col_default_is('public','products','stock_qty', 0, 'stock defaults to 0');
select finish();
rollback;
