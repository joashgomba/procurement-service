import { createRouter, createWebHistory } from 'vue-router'

const AppLayout = () => import('@/layouts/AppLayout.vue')

const Dashboard = () => import('@/views/Dashboard.vue')

// Create these views if missing (or adjust names):
const Requisitions = () => import('@/views/Requisitions.vue')
const Rfqs = () => import('@/views/Rfqs.vue')
const Evaluations = () => import('@/views/Evaluations.vue')
const PurchaseOrders = () => import('@/views/PurchaseOrders.vue')
const Receipts = () => import('@/views/Receipts.vue')
const Payments = () => import('@/views/Payments.vue')
const Vendors = () => import('@/views/Vendors.vue')
const Contracts = () => import('@/views/Contracts.vue')
const Warehouses = () => import('@/views/Warehouses.vue')
const Inventory = () => import('@/views/Inventory.vue')
const Budgets = () => import('@/views/Budgets.vue')
const Assets = () => import('@/views/Assets.vue')
const Approvals = () => import('@/views/Approvals.vue')
const RolesPermissions = () => import('@/views/RolesPermissions.vue')
const Unauthorized = () => import('@/views/Unauthorized.vue')

export default createRouter({
  history: createWebHistory(),
  routes: [
    {
      path: '/',
      component: AppLayout,
      children: [
        { path: '', name: 'dashboard', component: Dashboard },
        { path: 'requisitions', name: 'requisitions', component: Requisitions },
        { path: 'rfqs', name: 'rfqs', component: Rfqs },
        { path: 'evaluations', name: 'evaluations', component: Evaluations },
        { path: 'purchase-orders', name: 'purchase-orders', component: PurchaseOrders },
        { path: 'receipts', name: 'receipts', component: Receipts },
        { path: 'payments', name: 'payments', component: Payments },
        { path: 'vendors', name: 'vendors', component: Vendors },
        { path: 'contracts', name: 'contracts', component: Contracts },
        { path: 'warehouses', name: 'warehouses', component: Warehouses },
        { path: 'inventory', name: 'inventory', component: Inventory },
        { path: 'budgets', name: 'budgets', component: Budgets },
        { path: 'assets', name: 'assets', component: Assets },
        { path: 'approvals', name: 'approvals', component: Approvals},
        { path: 'roles-permissions', name: 'roles-permissions', component: RolesPermissions},
        { path: 'unauthorized', name: 'unauthorized', component: Unauthorized },
      ],
    },
  ],
})