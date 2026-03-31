import { procurementAccess } from '@/stores/procurementAccess'

const baseMenu = [
  { heading: 'Procurement' },

  { title: 'Dashboard', icon: 'ti ti-smart-home', to: { name: 'dashboard' }, permission: 'dashboard.view' },

  { section: 'Sourcing' },
  { title: 'Requisitions', icon: 'ti ti-file-description', to: { name: 'requisitions' }, permission: 'requisitions.view' },
  { title: 'RFQs & Bidding', icon: 'ti ti-gavel', to: { name: 'rfqs' }, permission: 'rfqs.view' },
  { title: 'Bid Evaluation', icon: 'ti ti-checklist', to: { name: 'evaluations' }, permission: 'evaluations.view' },

  { section: 'Purchasing' },
  { title: 'Purchase Orders', icon: 'ti ti-shopping-cart', to: { name: 'purchase-orders' }, permission: 'purchase_orders.view' },
  { title: 'Goods Receipt & QC', icon: 'ti ti-truck-delivery', to: { name: 'receipts' }, permission: 'receipts.view' },
  { title: 'Payments', icon: 'ti ti-credit-card', to: { name: 'payments' }, permission: 'payments.view' },

  { section: 'Master Data' },
  { title: 'Vendors', icon: 'ti ti-building-store', to: { name: 'vendors' }, permission: 'vendors.view' },
  { title: 'Contracts', icon: 'ti ti-file-text', to: { name: 'contracts' }, permission: 'contracts.view' },

  { section: 'Inventory' },
  { title: 'Warehouses', icon: 'ti ti-building-warehouse', to: { name: 'warehouses' }, permission: 'warehouses.view' },
  { title: 'Inventory', icon: 'ti ti-box', to: { name: 'inventory' }, permission: 'inventory.view' },

  { section: 'Finance Controls' },
  { title: 'Budgets', icon: 'ti ti-wallet', to: { name: 'budgets' }, permission: 'budgets.view' },
  { title: 'Fixed Assets', icon: 'ti ti-building', to: { name: 'assets' }, permission: 'assets.view' },

  { section: 'Governance' },
  { title: 'Approvals', icon: 'ti ti-stamp', to: { name: 'approvals' }, permission: 'approvals.view' },
  { title: 'Roles & Permissions', icon: 'ti ti-lock-access', to: { name: 'roles-permissions' }, permission: 'roles_permissions.view' },
]

export default baseMenu.filter(item => !item.permission || procurementAccess.has(item.permission))
