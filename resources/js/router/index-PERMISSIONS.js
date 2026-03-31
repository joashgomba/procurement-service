import { procurementAccess } from '@/stores/procurementAccess'
import { createRouter, createWebHistory } from 'vue-router'

const AppLayout = () => import('@/layouts/AppLayout.vue')

const Dashboard = () => import('@/views/Dashboard.vue')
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

const router = createRouter({
  history: createWebHistory(),
  routes: [
    {
      path: '/',
      component: AppLayout,
      children: [
        { path: '', name: 'dashboard', component: Dashboard, meta: { permissions: ['dashboard.view'] } },
        { path: 'requisitions', name: 'requisitions', component: Requisitions, meta: { permissions: ['requisitions.view'] } },
        { path: 'rfqs', name: 'rfqs', component: Rfqs, meta: { permissions: ['rfqs.view'] } },
        { path: 'evaluations', name: 'evaluations', component: Evaluations, meta: { permissions: ['evaluations.view'] } },
        { path: 'purchase-orders', name: 'purchase-orders', component: PurchaseOrders, meta: { permissions: ['purchase_orders.view'] } },
        { path: 'receipts', name: 'receipts', component: Receipts, meta: { permissions: ['receipts.view'] } },
        { path: 'payments', name: 'payments', component: Payments, meta: { permissions: ['payments.view'] } },
        { path: 'vendors', name: 'vendors', component: Vendors, meta: { permissions: ['vendors.view'] } },
        { path: 'contracts', name: 'contracts', component: Contracts, meta: { permissions: ['contracts.view'] } },
        { path: 'warehouses', name: 'warehouses', component: Warehouses, meta: { permissions: ['warehouses.view'] } },
        { path: 'inventory', name: 'inventory', component: Inventory, meta: { permissions: ['inventory.view'] } },
        { path: 'budgets', name: 'budgets', component: Budgets, meta: { permissions: ['budgets.view'] } },
        { path: 'assets', name: 'assets', component: Assets, meta: { permissions: ['assets.view'] } },
        { path: 'approvals', name: 'approvals', component: Approvals, meta: { permissions: ['approvals.view'] } },
        { path: 'roles-permissions', name: 'roles-permissions', component: RolesPermissions, meta: { permissions: ['roles_permissions.view'] } },
        { path: 'unauthorized', name: 'unauthorized', component: Unauthorized },
      ],
    },
  ],
})

router.beforeEach(async to => {
  if (!procurementAccess.state.loaded) {
    try {
      await procurementAccess.load()
    } catch {
      if (to.name !== 'unauthorized') return { name: 'unauthorized' }
      return true
    }
  }

  const required = Array.isArray(to.meta?.permissions) ? to.meta.permissions : []
  if (required.length && !procurementAccess.hasAny(required)) {
    return { name: 'unauthorized' }
  }

  return true
})

export default router