# Bootstrapping the first Superadmin

Roles are assigned through the hierarchy enforced in the database, but the very
first Superadmin must be set by hand once (there is no one above them to do it).

1. Register normally on the site with the email that should own the store
   (this creates an `auth.users` row and a `profiles` row with role `customer`).
2. In the Supabase dashboard → **SQL Editor**, run:

   ```sql
   update public.profiles
   set role = 'superadmin'
   where email = 'you@yourdomain.com';
   ```

3. Confirm:

   ```sql
   select email, role from public.profiles where role = 'superadmin';
   ```

From then on, that Superadmin creates Admins (and other Superadmins); Admins
create Sales. The database blocks demoting or deleting the **last** Superadmin,
so always keep at least two before removing one.
