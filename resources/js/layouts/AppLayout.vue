<template>
  <div class="layout-wrapper layout-content-navbar">
    <div class="layout-container">
      <Sidebar />

      <div class="layout-page">
        <header class="layout-navbar navbar navbar-expand-xl navbar-detached align-items-center bg-navbar-theme px-3">
          <div class="navbar-nav-right d-flex align-items-center w-100">
            <div class="navbar-nav align-items-center flex-grow-1">
              <div class="nav-item d-flex align-items-center w-100">
                <i class="ti ti-search fs-4 lh-0"></i>
                <input type="text" class="form-control border-0 shadow-none" placeholder="Search..." />
              </div>
            </div>

            <div class="navbar-nav flex-row align-items-center ms-auto gap-2">
              <a class="btn btn-sm btn-outline-primary" href="/dev/login">Dev Login</a>
            </div>
          </div>
        </header>

        <div class="content-wrapper">
          <!--  Use container-fluid so content aligns with sidebar and fills width -->
          <div class="container-fluid flex-grow-1 container-p-y">
            <router-view />
          </div>

          <footer class="content-footer footer bg-footer-theme">
            <div class="container-fluid d-flex justify-content-between py-2">
              <div>© {{ new Date().getFullYear() }} Procurement Service</div>
            </div>
          </footer>

          <div class="content-backdrop fade"></div>
        </div>
      </div>
    </div>

    <div class="layout-overlay layout-menu-toggle"></div>
    <div class="drag-target"></div>
  </div>
</template>

<script setup>
import Sidebar from '@/components/layout/Sidebar.vue';
</script>