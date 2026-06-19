-- 003 — order tables: orders, order_items, order_tracking
create table public.orders (
  id uuid primary key default gen_random_uuid(),
  order_number text not null unique default ('LB-' || to_char(now(),'YYYYMMDD') || '-' || substr(gen_random_uuid()::text,1,6)),
  customer_id uuid references public.profiles(id) on delete set null,
  created_by uuid references public.profiles(id) on delete set null,
  status order_status not null default 'pending',
  subtotal numeric(10,2) not null default 0,
  shipping numeric(10,2) not null default 0,
  total numeric(10,2) not null default 0,
  currency text not null default 'ALL',
  shipping_address jsonb,
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now()
);

create table public.order_items (
  id uuid primary key default gen_random_uuid(),
  order_id uuid not null references public.orders(id) on delete cascade,
  product_id uuid references public.products(id) on delete set null,
  name_snapshot text not null,
  unit_price_snapshot numeric(10,2) not null,
  qty int not null check (qty > 0)
);

create table public.order_tracking (
  id uuid primary key default gen_random_uuid(),
  order_id uuid not null references public.orders(id) on delete cascade,
  status order_status not null,
  carrier text,
  tracking_number text,
  note text,
  updated_by uuid references public.profiles(id) on delete set null,
  created_at timestamptz not null default now()
);

create index on public.orders (customer_id);
create index on public.order_items (order_id);
create index on public.order_tracking (order_id);
