-- TulongGIS — Owner-Authorized Maintenance: Update Coordinator Display Identity
-- Updates adminpogi's full_name to 'Barangay Coordinator' (initials BC), preserving credentials and role.

SET search_path = public;

UPDATE public.staff_users
SET full_name = 'Barangay Coordinator',
    updated_at = now()
WHERE username = 'adminpogi'
  AND role = 'coordinator';
