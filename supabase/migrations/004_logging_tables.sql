-- 004 — logging tables: audit_log, login_activity
create table public.audit_log (
  id uuid primary key default gen_random_uuid(),
  actor_id uuid references public.profiles(id) on delete set null,
  actor_role user_role,
  action text not null check (action in ('insert','update','delete')),
  entity_type text not null,
  entity_id uuid,
  changes jsonb,
  created_at timestamptz not null default now()
);

create table public.login_activity (
  id uuid primary key default gen_random_uuid(),
  user_id uuid references public.profiles(id) on delete cascade,
  event text not null check (event in ('login','logout','failed','2fa_challenge')),
  ip inet,
  user_agent text,
  created_at timestamptz not null default now()
);

create index on public.audit_log (entity_type, entity_id);
create index on public.audit_log (actor_role);
create index on public.login_activity (user_id);
