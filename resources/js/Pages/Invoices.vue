<script setup>
  import { ref, computed, onMounted, onBeforeUnmount } from 'vue'
  import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
  import { Head, router, Link } from '@inertiajs/vue3'
  import InvoicePaymentModal from '@/Pages/Invoices/InvoicePaymentModal.vue'
  
  const props = defineProps({
    invoices: Array,
    filters: Object,
  })
  
  /** Filters */
  const filters = ref({
    company: props.filters?.company ?? '',
    client: props.filters?.client ?? '',
    invoice_date: props.filters?.invoice_date ?? '',
  })
  
  function search() {
    router.get(route('invoices.index'), filters.value, { preserveState: true, replace: true })
  }
  
  function reset() {
    filters.value = { company: '', client: '', invoice_date: '' }
    search()
  }
  
  /** Pagination */
  const currentPage = ref(1)
  const ROW_HEIGHT = 44
  const HEADER_HEIGHT = 44
  const ROWS = 11
  const rowsPerPage = ROWS
  
  const totalPages = computed(() => Math.ceil(props.invoices.length / rowsPerPage))
  
  const paginatedInvoices = computed(() => {
    const start = (currentPage.value - 1) * rowsPerPage
    return props.invoices.slice(start, start + rowsPerPage)
  })
  
  const tableHeight = computed(() => HEADER_HEIGHT + Math.min(paginatedInvoices.value.length, ROWS) * ROW_HEIGHT)
  
  /** Totals */
  const totalWithout = inv => inv.items?.reduce((s, i) => s + i.price * i.quantity, 0) || 0
  const totalPvn = inv => inv.items?.reduce((s, i) => s + i.price * i.quantity * (i.pvn / 100), 0) || 0
  const totalWith = inv => totalWithout(inv) + totalPvn(inv)
  
  const downloadPdf = id => window.open(route('invoices.pdf', id), '_blank')
  
  const prevPage = () => currentPage.value > 1 && currentPage.value--
  const nextPage = () => currentPage.value < totalPages.value && currentPage.value++
  const goToPage = p => (currentPage.value = p)
  
  /** Actions dropdown */
  const openActionId = ref(null)
  function toggleActions(id) { openActionId.value = openActionId.value === id ? null : id }
  function closeActions() { openActionId.value = null }
  function onDocClick(e) { if (!e.target.closest('[data-actions-root]')) closeActions() }
  function onDocKeydown(e) { if (e.key === 'Escape') closeActions() }
  onMounted(() => { document.addEventListener('click', onDocClick); document.addEventListener('keydown', onDocKeydown) })
  onBeforeUnmount(() => { document.removeEventListener('click', onDocClick); document.removeEventListener('keydown', onDocKeydown) })
  
  /** Payment Modal */
  const payModalInvoice = ref(null)
  function openPayModal(invoice) { payModalInvoice.value = invoice }
  function closePayModal() { payModalInvoice.value = null }
  
  /** Update Paid amount after payment */
  function onInvoicePaid({ invoiceId, amount }) {
    const inv = props.invoices.find(i => i.id === invoiceId)
    if (inv) inv.paid_amount = (inv.paid_amount || 0) + amount
  }
  </script>
  
  <template>
  <AuthenticatedLayout>
    <Head title="Invoices" />
  
    <template #header>
      <h2 class="text-xl font-semibold text-gray-800">Invoices</h2>
    </template>
  
    <div class="flex-1 flex justify-center pt-12 overflow-hidden">
      <div class="w-full max-w-6xl bg-white p-6 shadow rounded flex flex-col">
  
        <!-- HEADER + BUTTONS -->
        <div class="flex justify-between items-center mb-4">
          <h3 class="text-lg font-semibold">Invoice List</h3>
          <div class="flex items-center gap-2">
            <Link :href="route('invoices.create')" class="px-4 py-1.5 bg-gray-800 text-white rounded hover:bg-gray-700">+ Create Invoice</Link>
            <a href="/invoices/send" class="px-4 py-1.5 bg-white border border-gray-300 text-gray-800 rounded hover:bg-gray-50">Send</a>
          </div>
        </div>
  
        <!-- FILTERS -->
        <div class="flex gap-3 mb-4 flex-wrap">
          <input v-model="filters.company" @input="search" placeholder="Company" class="border rounded px-2 py-1 text-sm w-40" />
          <input v-model="filters.client" @input="search" placeholder="Client" class="border rounded px-2 py-1 text-sm w-40" />
          <input type="date" v-model="filters.invoice_date" @change="search" class="border rounded px-2 py-1 text-sm" />
          <button @click="reset" class="px-3 py-1 text-sm bg-gray-200 rounded hover:bg-gray-300">Reset</button>
        </div>
  
        <!-- TABLE -->
        <div class="border rounded overflow-hidden" :style="{ height: tableHeight + 'px' }">
          <table class="w-full text-sm border-collapse text-center table-fixed">
            <thead class="bg-gray-100 border-b h-[44px]">
              <tr>
                <th class="border px-3 py-2">ID</th>
                <th class="border px-3 py-2">Company</th>
                <th class="border px-3 py-2">Client</th>
                <th class="border px-3 py-2">Invoice Date</th>
                <th class="border px-3 py-2">Payment Date</th>
                <th class="border px-3 py-2">Paid</th>
                <th class="border px-3 py-2">Remaining</th>
                <th class="border px-3 py-2">Sum</th>
                <th class="border px-3 py-2">PVN</th>
                <th class="border px-3 py-2">Total</th>
                <th class="border px-3 py-2 w-32">Actions</th>
              </tr>
            </thead>
  
            <tbody>
              <tr v-for="inv in paginatedInvoices" :key="inv.id" class="h-[44px] hover:bg-gray-50">
                <td class="border px-3 align-middle">{{ inv.id }}</td>
                <td class="border px-3 align-middle truncate">{{ inv.company_name }}</td>
                <td class="border px-3 align-middle truncate">{{ inv.client_name }}</td>
                <td class="border px-3 align-middle">{{ inv.invoice_date }}</td>
                <td class="border px-3 align-middle">{{ inv.payment_date }}</td>
                <td class="border px-3 align-middle">{{ (inv.paid_amount || 0).toFixed(2) }} €</td>
                <td class="border px-3 align-middle">{{ (totalWith(inv) - (inv.paid_amount || 0)).toFixed(2) }} €</td>
                <td class="border px-3 align-middle">{{ totalWithout(inv).toFixed(2) }} €</td>
                <td class="border px-3 align-middle">{{ totalPvn(inv).toFixed(2) }} €</td>
                <td class="border px-3 align-middle font-semibold">{{ totalWith(inv).toFixed(2) }} €</td>
  
                <!-- ACTIONS DROPDOWN -->
                <td class="border px-3 align-middle">
                  <div class="relative inline-flex justify-center" data-actions-root>
                    <button type="button" @click.stop="toggleActions(inv.id)" class="inline-flex items-center justify-center w-9 h-9 rounded-md border border-gray-200 bg-white hover:bg-gray-50 text-gray-700" :aria-expanded="openActionId === inv.id" aria-haspopup="menu">
                      <svg class="w-5 h-5" viewBox="0 0 20 20" fill="currentColor"><path d="M6 10a2 2 0 11-4 0 2 2 0 014 0zm8 0a2 2 0 11-4 0 2 2 0 014 0zm6 0a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                    </button>
  
                    <div v-if="openActionId === inv.id" class="absolute right-0 top-full mt-2 w-40 rounded-md border border-gray-200 bg-white shadow-lg z-50 overflow-hidden" role="menu">
                      <button type="button" @click="downloadPdf(inv.id); closeActions()" class="w-full text-left px-3 py-2 text-sm hover:bg-gray-50 flex items-center gap-2 justify-center" role="menuitem">PDF</button>
                      <Link :href="route('invoices.edit', inv.id)" @click="closeActions" class="w-full text-left px-3 py-2 text-sm hover:bg-gray-50 flex items-center gap-2 justify-center" role="menuitem">Edit</Link>
                      <button type="button" @click="openPayModal(inv); closeActions()" class="w-full text-left px-3 py-2 text-sm hover:bg-gray-50 flex items-center gap-2 justify-center" role="menuitem">Pay</button>
                      <a :href="`/invoices/send?invoice_id=${inv.id}`" @click="closeActions" class="w-full text-left px-3 py-2 text-sm hover:bg-gray-50 flex items-center gap-2 justify-center" role="menuitem">Send</a>
                    </div>
                  </div>
                </td>
              </tr>
  
              <tr v-if="!paginatedInvoices.length">
                <td colspan="11" class="py-4 text-gray-400">No invoices found</td>
              </tr>
            </tbody>
          </table>
        </div>
  
        <!-- PAGINATION -->
        <div v-if="totalPages > 1" class="pt-4 flex justify-center gap-1 text-sm">
          <button @click="prevPage" :disabled="currentPage === 1" class="px-2 py-1 border rounded disabled:opacity-40">&lt;</button>
          <button v-for="p in totalPages" :key="p" @click="goToPage(p)" class="px-3 py-1 border rounded" :class="p === currentPage ? 'bg-gray-800 text-white border-gray-800' : 'hover:bg-gray-100'">{{ p }}</button>
          <button @click="nextPage" :disabled="currentPage === totalPages" class="px-2 py-1 border rounded disabled:opacity-40">&gt;</button>
        </div>
  
      </div>
    </div>
  
    <!-- PAYMENT MODAL -->
    <InvoicePaymentModal
      :show="!!payModalInvoice"
      :invoice="payModalInvoice"
      :total="payModalInvoice ? totalWith(payModalInvoice) : 0"
      @close="closePayModal"
      @paid="onInvoicePaid"
    />
  </AuthenticatedLayout>
  </template>
  
  <style scoped>
  .input { border: 1px solid #ccc; padding: 6px; border-radius: 6px; }
  .label { font-weight: 600; margin-bottom: 4px; display: block; }
  </style>
  