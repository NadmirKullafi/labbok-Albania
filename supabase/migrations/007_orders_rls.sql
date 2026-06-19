-- 007 — orders RLS: own/staff access, superadmin-only delete
-- orders
create policy orders_select on public.orders
  for select using (customer_id = auth.uid() or public.is_staff());
create policy orders_insert on public.orders
  for insert with check (customer_id = auth.uid() or public.is_staff());
create policy orders_update_staff on public.orders
  for update using (public.is_staff()) with check (public.is_staff());
create policy orders_delete_sa on public.orders
  for delete using (public.current_user_role() = 'superadmin');

-- order_items: visible/insertable with the parent order
create policy order_items_select on public.order_items
  for select using (exists (select 1 from public.orders o
     where o.id = order_id and (o.customer_id = auth.uid() or public.is_staff())));
create policy order_items_write_staff on public.order_items
  for all using (public.is_staff()) with check (public.is_staff());

-- order_tracking: customer reads own order's timeline; staff manage
create policy order_tracking_select on public.order_tracking
  for select using (exists (select 1 from public.orders o
     where o.id = order_id and (o.customer_id = auth.uid() or public.is_staff())));
create policy order_tracking_write_staff on public.order_tracking
  for all using (public.is_staff()) with check (public.is_staff());
