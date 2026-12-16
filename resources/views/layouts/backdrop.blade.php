<div
  x-show="$store.sidebar.isMobileOpen"
  @click="$store.sidebar.setMobileOpen(false)"
  class="fixed inset-0 z-[99990] h-screen w-full bg-gray-900/50 xl:hidden"
  style="display: none;"
></div>
