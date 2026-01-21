<script setup>
    import { ref, watch, computed } from 'vue'
    import Modal from '@/Components/Modal.vue'
    import axios from 'axios'
    
    const props = defineProps({
      show: Boolean,
      invoice: Object,
      total: Number
    })
    
    const emit = defineEmits(['close', 'paid'])
    
    const form = ref({
      payment_type: 'half_paid',
      amount: 0,
      payment_date: new Date().toISOString().substr(0, 10),
    })
    
    // Сброс формы при открытии модалки
    watch(() => props.show, val => {
      if (val && props.invoice) {
        form.value = {
          payment_type: 'half_paid',
          amount: 0,
          payment_date: new Date().toISOString().substr(0, 10),
        }
      }
    })
    
    // Остаток к оплате
    const remaining = computed(() => {
      const paid = props.invoice?.paid_amount || 0
      return props.total - paid
    })
    
    // Если выбрана оплата полностью, сумма = оставшаяся
    watch(() => form.value.payment_type, val => {
      if (val === 'paid') {
        form.value.amount = remaining.value
      }
    })
    
    function close() {
      emit('close')
    }
    
    // Функция оплаты через axios
    function pay() {
      if (!props.invoice) return
    
      const amount = form.value.amount
    
      if (!amount || amount <= 0) {
        alert('Enter a valid amount')
        return
      }
    
      if (amount > remaining.value) {
        alert('Cannot pay more than remaining amount')
        return
      }
    
      axios.post(`/invoices/${props.invoice.id}/pay`, {
        amount,
        payment_date: form.value.payment_date
      })
      .then(res => {
        // Обновляем таблицу в родителе
        emit('paid', { invoiceId: props.invoice.id, amount })
        close()
      })
      .catch(err => {
        alert(err.response?.data?.error || 'Error paying invoice')
      })
    }
    </script>
    
    <template>
      <Modal :show="show" @close="close">
        <div class="p-6">
          <h2 class="text-lg font-medium text-gray-900">Add Payment</h2>
          <p class="text-sm text-gray-500 mb-4">
            Invoice #{{ invoice?.id }} — {{ invoice?.client_name }}
          </p>
    
          <label class="label">Payment Type</label>
          <select v-model="form.payment_type" class="input w-full mb-4 text-center">
            <option value="half_paid">Partial Payment</option>
            <option value="paid">Full Payment</option>
          </select>
    
          <div>
            <label class="label">Amount</label>
            <input
              type="number"
              v-model.number="form.amount"
              class="input w-full mb-1"
              min="0"
              :max="remaining"
            />
            <p class="text-sm text-gray-500">Remaining: {{ remaining.toFixed(2) }} €</p>
          </div>
    
          <label class="label mt-3">Payment Date</label>
          <input type="date" v-model="form.payment_date" class="input w-full mb-4"/>
    
          <div class="flex justify-end gap-3">
            <button @click="close" class="px-4 py-2 bg-gray-300 rounded hover:bg-gray-400">
              Cancel
            </button>
            <button @click="pay" class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700">
              Pay
            </button>
          </div>
        </div>
      </Modal>
    </template>
    
    <style scoped>
    .input { border: 1px solid #ccc; padding: 6px; border-radius: 6px; }
    .label { font-weight: 600; margin-bottom: 4px; display: block; }
    </style>
    