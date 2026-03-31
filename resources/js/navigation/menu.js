
export default [
  { heading: 'Procurement' },

  { title: 'Dashboard', icon: 'ti ti-smart-home', to: { name: 'dashboard' } },

  { section: 'Sourcing' },
  { title: 'Requisitions', icon: 'ti ti-file-description', to: { name: 'requisitions' } },
  { title: 'RFQs & Bidding', icon: 'ti ti-gavel', to: { name: 'rfqs' } },
  { title: 'Bid Evaluation', icon: 'ti ti-checklist', to: { name: 'evaluations' } },

  { section: 'Purchasing' },
  { title: 'Purchase Orders', icon: 'ti ti-shopping-cart', to: { name: 'purchase-orders' } },
  { title: 'Goods Receipt & QC', icon: 'ti ti-truck-delivery', to: { name: 'receipts' } },
  { title: 'Payments', icon: 'ti ti-credit-card', to: { name: 'payments' } },

  { section: 'Master Data' },
  { title: 'Vendors', icon: 'ti ti-building-store', to: { name: 'vendors' } },

  { title: 'Contracts', icon: 'ti ti-file-text', to: { name: 'contracts' } },

  { section: 'Inventory' },


  { title: 'Warehouses', icon: 'ti ti-building-warehouse', to: { name: 'warehouses' } },


  { title: 'Inventory', icon: 'ti ti-box', to: { name: 'inventory' } },

  { section: 'Finance Controls' },


  { title: 'Budgets', icon: 'ti ti-wallet', to: { name: 'budgets' } },




  { section: 'Governance' },
  { title: 'Approvals', icon: 'ti ti-checklist', to: { name: 'approvals' } },
  { title: 'Roles & Permissions', icon: 'ti ti-lock-access', to: { name: 'roles-permissions' }},
]