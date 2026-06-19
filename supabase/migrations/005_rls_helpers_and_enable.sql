-- 005 — RLS helper functions, enable RLS, baseline read policies
create or replace function public.current_user_role()
returns user_role
language sql stable security definer set search_path = public
as $$ select role from public.profiles where id = auth.uid(); $$;

create or replace function public.is_staff()
returns boolean
language sql stable security definer set search_path = public
as $$ select coalesce(public.current_user_role() in ('sales','admin','superadmin'), false); $$;

alter table public.profiles        enable row level security;
alter table public.categories      enable row level security;
alter table public.products        enable row level security;
alter table public.product_images  enable row level security;
alter table public.orders          enable row level security;
alter table public.order_items     enable row level security;
alter table public.order_tracking  enable row level security;
alter table public.audit_log       enable row level security;
alter table public.login_activity  enable row level security;

-- profiles: read own; staff read all
create policy profiles_select_self on public.profiles
  for select using (id = auth.uid() or public.is_staff());
create policy profiles_update_self on public.profiles
  for update using (id = auth.uid()) with check (id = auth.uid());

-- catalog: everyone (incl. anon) reads catalog
create policy categories_read on public.categories for select using (true);
create policy products_read on public.products for select using (true);
create policy product_images_read on public.product_images for select using (true);
