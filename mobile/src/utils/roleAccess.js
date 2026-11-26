const ROLE_PAGES = {
  receptionist: [
    { name: 'index', label: 'Dashboard', icon: 'home' },
    { name: 'patients', label: 'Patients', icon: 'people' },
    { name: 'orders', label: 'Lab Orders', icon: 'list' },
    { name: 'tests', label: 'Test Catalog', icon: 'flask' },
    { name: 'invoices', label: 'Billing', icon: 'cash' },
    { name: 'reports', label: 'Reports', icon: 'bar-chart' },
  ],
  technician: [
    { name: 'index', label: 'Dashboard', icon: 'home' },
    { name: 'orders', label: 'Worklist', icon: 'list' },
    { name: 'tests', label: 'Test Catalog', icon: 'flask' },
    { name: 'results', label: 'Enter Results', icon: 'create' },
  ],
  pathologist: [
    { name: 'index', label: 'Dashboard', icon: 'home' },
    { name: 'verify-results', label: 'Verify Results', icon: 'checkmark-circle' },
    { name: 'reports', label: 'Reports', icon: 'bar-chart' },
  ],
  doctor: [
    { name: 'index', label: 'Dashboard', icon: 'home' },
    { name: 'orders', label: 'My Orders', icon: 'list' },
    { name: 'patients', label: 'Patient History', icon: 'people' },
    { name: 'tests', label: 'Test Catalog', icon: 'flask' },
    { name: 'view-results', label: 'Verified Results', icon: 'document-text' },
  ],
  admin: [
    { name: 'index', label: 'Dashboard', icon: 'home' },
    { name: 'users', label: 'User Management', icon: 'people' },
    { name: 'settings', label: 'System Settings', icon: 'settings' },
    { name: 'tests', label: 'Test Catalog', icon: 'flask' },
    { name: 'invoices', label: 'Finance', icon: 'cash' },
    { name: 'reports', label: 'Reports', icon: 'bar-chart' },
  ],
};

export const normalizeRole = (role) => {
  const value = String(role || '').trim().toLowerCase().replace(/[\s-]+/g, '_');
  if (['lab_technician', 'laboratory_technician', 'medical_laboratory_scientist'].includes(value)) {
    return 'technician';
  }
  if (['senior_lab_physician', 'lab_pathologist'].includes(value)) {
    return 'pathologist';
  }
  return value;
};

export const getRolePages = (role) => ROLE_PAGES[normalizeRole(role)] || [];

export const canAccessMobilePage = (role, page) =>
  page === 'profile' || getRolePages(role).some((item) => item.name === page);

export const getRoleTitle = (role) => {
  const normalized = normalizeRole(role);
  return normalized ? normalized.replace(/_/g, ' ').replace(/\b\w/g, (letter) => letter.toUpperCase()) : 'Staff';
};
