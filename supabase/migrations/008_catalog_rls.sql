-- 008 — catalog RLS: admin-only create/delete, sales column restriction
-- INSERT/DELETE: admin or superadmin only
create policy products_insert_admin on public.products
  for insert with check (public.current_user_role() in ('admin','superadmin'));
create policy products_delete_admin on public.products
  for delete using (public.current_user_role() in ('admin','superadmin'));
create policy categories_insert_admin on public.categories
  for insert with check (public.current_user_role() in ('admin','superadmin'));
create policy categories_delete_admin on public.categories
  for delete using (public.current_user_role() in ('admin','superadmin'));
create policy product_images_write_admin on public.product_images
  for all using (public.current_user_role() in ('admin','superadmin'))
  with check (public.current_user_role() in ('admin','superadmin'));

-- UPDATE: any staff may pass RLS; the trigger restricts which columns sales may change
create policy products_update_staff on public.products
  for update using (public.is_staff()) with check (public.is_staff());
create policy categories_update_staff on public.categories
  for update using (public.current_user_role() in ('admin','superadmin'))
  with check (public.current_user_role() in ('admin','superadmin'));

create or replace function public.enforce_sales_columns()
returns trigger language plpgsql security definer set search_path = public as $$
begin
  if public.current_user_role() = 'sales' then
    if (new.name, new.slug, new.description, new.category_id, new.legacy_id, new.is_published)
       is distinct from
       (old.name, old.slug, old.description, old.category_id, old.legacy_id, old.is_published)
    then
      raise exception 'sales may only edit price, offers and inventory';
    end if;
  end if;
  return new;
end;$$;

create trigger enforce_sales_columns
  before update on public.products
  for each row execute function public.enforce_sales_columns();
