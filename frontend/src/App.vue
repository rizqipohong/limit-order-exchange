<script setup>
import { ref, onMounted, computed } from 'vue'
import { api } from './lib/api'
import { makeEcho } from './lib/echo'
import OrderForm from './components/OrderForm.vue'

const email = ref('alice@test.com')
const password = ref('password')
const token = ref(localStorage.getItem('token') || '')
const me = ref(null)

const symbol = ref('BTC')
const orderbook = ref({ buy: [], sell: [] })
const myOrders = ref([])
const balance = ref('0')
const assets = ref([])

const loading = ref(false)
const errorMsg = ref('')

let echo = null

const usdFormatted = computed(() =>
    Number(balance.value || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })
)

const statusLabel = (s) => (s === 1 ? 'Open' : s === 2 ? 'Filled' : 'Cancelled')
const statusClass = (s) =>
    s === 1
        ? 'bg-amber-500/15 text-amber-200 ring-1 ring-amber-400/20'
        : s === 2
            ? 'bg-emerald-500/15 text-emerald-200 ring-1 ring-emerald-400/20'
            : 'bg-white/10 text-white/70 ring-1 ring-white/10'

async function login() {
  errorMsg.value = ''
  loading.value = true
  try {
    const res = await api.post('/api/login', { email: email.value, password: password.value })
    localStorage.setItem('token', res.data.token)
    token.value = res.data.token
    await boot()
  } catch (e) {
    errorMsg.value = e?.response?.data?.message || 'Login failed'
  } finally {
    loading.value = false
  }
}

async function logout() {
  try { await api.post('/api/logout') } catch {}
  localStorage.removeItem('token')
  token.value = ''
  me.value = null
  if (echo) echo.disconnect()
  echo = null
}

async function fetchProfile() {
  const res = await api.get('/api/profile')
  me.value = res.data.user
  balance.value = res.data.balance
  assets.value = res.data.assets
}

async function fetchOrderbook() {
  const res = await api.get('/api/orders', { params: { symbol: symbol.value } })
  orderbook.value = res.data
}

async function fetchMyOrders() {
  const res = await api.get('/api/my-orders')
  myOrders.value = res.data.data
}

async function placeOrder(side, price, amount) {
  errorMsg.value = ''
  loading.value = true
  try {
    await api.post('/api/orders', { symbol: symbol.value, side, price, amount })
    await Promise.all([fetchOrderbook(), fetchMyOrders(), fetchProfile()])
  } catch (e) {
    errorMsg.value = e?.response?.data?.message || e?.response?.data?.errors?.balance?.[0] || 'Order failed'
  } finally {
    loading.value = false
  }
}

async function cancelOrder(id) {
  errorMsg.value = ''
  loading.value = true
  try {
    await api.post(`/api/orders/${id}/cancel`)
    await Promise.all([fetchOrderbook(), fetchMyOrders(), fetchProfile()])
  } catch (e) {
    errorMsg.value = e?.response?.data?.message || 'Cancel failed'
  } finally {
    loading.value = false
  }
}

async function boot() {
  loading.value = true
  try {
    await Promise.all([fetchProfile(), fetchOrderbook(), fetchMyOrders()])

    if (!echo && me.value?.id) {
      echo = makeEcho()
      echo.private(`user.${me.value.id}`)
          .listen('.OrderMatched', async () => {
            await Promise.all([fetchProfile(), fetchOrderbook(), fetchMyOrders()])
          })
    }
  } finally {
    loading.value = false
  }
}

onMounted(async () => {
  if (token.value) await boot()
})
</script>

<template>
  <div class="min-h-screen bg-[#0b1020] text-white">
    <div class="pointer-events-none fixed inset-0 overflow-hidden">
      <div class="absolute -top-24 left-1/2 h-72 w-[38rem] -translate-x-1/2 rounded-full bg-indigo-500/20 blur-3xl"></div>
      <div class="absolute top-48 -left-20 h-64 w-64 rounded-full bg-emerald-500/15 blur-3xl"></div>
      <div class="absolute bottom-0 right-0 h-80 w-80 rounded-full bg-fuchsia-500/10 blur-3xl"></div>
      <div class="absolute inset-0 bg-gradient-to-b from-white/5 to-transparent"></div>
    </div>

    <div class="relative mx-auto max-w-6xl px-6 py-8">
      <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <h1 class="text-3xl font-bold tracking-tight">
            Limit-Order <span class="text-indigo-300">Mini Exchange</span>
          </h1>
          <p class="mt-1 text-sm text-white/60">
            Real-time matching • 1.5% fee • Full match only
          </p>
        </div>

        <div v-if="me" class="flex items-center gap-3">
          <div class="rounded-2xl bg-white/5 px-3 py-2 ring-1 ring-white/10">
            <div class="text-xs text-white/50">Signed in</div>
            <div class="text-sm font-semibold">{{ me.email }}</div>
          </div>
          <button
              class="rounded-xl bg-white/10 px-4 py-2 text-sm font-semibold ring-1 ring-white/10 hover:bg-white/15"
              @click="logout"
          >
            Logout
          </button>
        </div>
      </div>

      <div v-if="!me" class="mt-10 grid place-items-center">
        <div class="w-full max-w-md rounded-3xl bg-white/5 p-6 ring-1 ring-white/10 backdrop-blur">
          <div class="text-lg font-semibold">Login</div>
          <p class="mt-1 text-sm text-white/60">Use seeded users for quick demo.</p>

          <div class="mt-5 space-y-3">
            <div>
              <label class="mb-1 block text-xs font-medium text-white/60">Email</label>
              <input v-model="email"
                     class="w-full rounded-xl bg-black/30 px-3 py-2.5 text-sm text-white ring-1 ring-white/10
                            placeholder:text-white/30 focus:outline-none focus:ring-2 focus:ring-indigo-500/50"
                     placeholder="alice@test.com" />
            </div>

            <div>
              <label class="mb-1 block text-xs font-medium text-white/60">Password</label>
              <input v-model="password"
                     type="password"
                     class="w-full rounded-xl bg-black/30 px-3 py-2.5 text-sm text-white ring-1 ring-white/10
                            placeholder:text-white/30 focus:outline-none focus:ring-2 focus:ring-indigo-500/50"
                     placeholder="password" />
            </div>

            <button
                class="mt-2 w-full rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white
                     shadow-lg shadow-black/20 hover:bg-indigo-500 disabled:opacity-60"
                :disabled="loading"
                @click="login"
            >
              {{ loading ? 'Signing in...' : 'Sign in' }}
            </button>

            <p class="text-xs text-white/50">
              Seeded users: <b class="text-white/70">alice@test.com</b> / <b class="text-white/70">bob@test.com</b> (password)
            </p>

            <p v-if="errorMsg" class="rounded-xl bg-rose-500/10 p-3 text-sm text-rose-200 ring-1 ring-rose-400/20">
              {{ errorMsg }}
            </p>
          </div>
        </div>
      </div>

      <div v-else class="mt-8 grid grid-cols-1 gap-6 lg:grid-cols-12">
        <div class="lg:col-span-5 space-y-6">
          <div class="rounded-3xl bg-white/5 p-5 ring-1 ring-white/10 backdrop-blur">
            <div class="flex items-center justify-between">
              <div>
                <div class="text-sm font-semibold">Wallet</div>
                <div class="mt-1 text-xs text-white/60">Balances update automatically via Pusher</div>
              </div>

              <select
                  v-model="symbol"
                  class="rounded-xl bg-black/30 px-3 py-2 text-sm ring-1 ring-white/10
                       focus:outline-none focus:ring-2 focus:ring-indigo-500/50"
                  @change="fetchOrderbook"
              >
                <option>BTC</option>
                <option>ETH</option>
              </select>
            </div>

            <div class="mt-4 grid grid-cols-2 gap-3">
              <div class="rounded-2xl bg-black/25 p-4 ring-1 ring-white/10">
                <div class="text-xs text-white/60">USD Balance</div>
                <div class="mt-1 text-2xl font-bold tracking-tight">${{ usdFormatted }}</div>
              </div>

              <div class="rounded-2xl bg-black/25 p-4 ring-1 ring-white/10">
                <div class="text-xs text-white/60">Assets</div>
                <div class="mt-2 space-y-1 text-sm">
                  <div v-for="a in assets" :key="a.symbol" class="flex items-center justify-between">
                    <span class="font-semibold">{{ a.symbol }}</span>
                    <span class="text-white/80">
                      {{ a.amount }}
                      <span class="text-white/40"> (locked: {{ a.locked_amount }})</span>
                    </span>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <OrderForm @submit="placeOrder" />

          <p v-if="errorMsg" class="rounded-2xl bg-rose-500/10 p-4 text-sm text-rose-200 ring-1 ring-rose-400/20">
            {{ errorMsg }}
          </p>
        </div>

        <div class="lg:col-span-7 space-y-6">
          <div class="rounded-3xl bg-white/5 p-5 ring-1 ring-white/10 backdrop-blur">
            <div class="flex items-center justify-between">
              <div class="text-sm font-semibold">Orderbook</div>
              <div class="text-xs text-white/60">{{ symbol }}</div>
            </div>

            <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
              <div class="rounded-2xl bg-black/25 ring-1 ring-white/10 overflow-hidden">
                <div class="flex items-center justify-between px-4 py-3">
                  <div class="text-sm font-semibold text-emerald-200">BUY</div>
                  <div class="text-xs text-white/40">best price on top</div>
                </div>
                <div class="px-4 pb-3">
                  <div class="grid grid-cols-3 text-[11px] text-white/45">
                    <div>#</div><div class="text-right">Price</div><div class="text-right">Amount</div>
                  </div>
                  <div class="mt-2 space-y-2">
                    <div
                        v-for="o in orderbook.buy"
                        :key="o.id"
                        class="grid grid-cols-3 items-center rounded-xl bg-white/5 px-3 py-2 ring-1 ring-white/10"
                    >
                      <div class="text-xs text-white/70">#{{ o.id }}</div>
                      <div class="text-right text-xs font-semibold text-white">{{ o.price }}</div>
                      <div class="text-right text-xs text-white/80">{{ o.amount }}</div>
                    </div>
                    <div v-if="!orderbook.buy?.length" class="py-6 text-center text-sm text-white/40">
                      No buy orders
                    </div>
                  </div>
                </div>
              </div>

              <div class="rounded-2xl bg-black/25 ring-1 ring-white/10 overflow-hidden">
                <div class="flex items-center justify-between px-4 py-3">
                  <div class="text-sm font-semibold text-rose-200">SELL</div>
                  <div class="text-xs text-white/40">best price on top</div>
                </div>
                <div class="px-4 pb-3">
                  <div class="grid grid-cols-3 text-[11px] text-white/45">
                    <div>#</div><div class="text-right">Price</div><div class="text-right">Amount</div>
                  </div>
                  <div class="mt-2 space-y-2">
                    <div
                        v-for="o in orderbook.sell"
                        :key="o.id"
                        class="grid grid-cols-3 items-center rounded-xl bg-white/5 px-3 py-2 ring-1 ring-white/10"
                    >
                      <div class="text-xs text-white/70">#{{ o.id }}</div>
                      <div class="text-right text-xs font-semibold text-white">{{ o.price }}</div>
                      <div class="text-right text-xs text-white/80">{{ o.amount }}</div>
                    </div>
                    <div v-if="!orderbook.sell?.length" class="py-6 text-center text-sm text-white/40">
                      No sell orders
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <div class="rounded-3xl bg-white/5 p-5 ring-1 ring-white/10 backdrop-blur">
            <div class="flex items-center justify-between">
              <div class="text-sm font-semibold">My Orders</div>
              <div v-if="loading" class="text-xs text-white/50">Updating...</div>
            </div>

            <div class="mt-4 space-y-3">
              <div
                  v-for="o in myOrders"
                  :key="o.id"
                  class="rounded-2xl bg-black/25 p-4 ring-1 ring-white/10"
              >
                <div class="flex items-start justify-between gap-3">
                  <div>
                    <div class="text-sm font-semibold">
                      <span class="text-white/60">#{{ o.id }}</span>
                      <span
                          class="ml-2 rounded-lg px-2 py-0.5 text-xs font-semibold"
                          :class="o.side === 'buy'
                          ? 'bg-emerald-500/15 text-emerald-200 ring-1 ring-emerald-400/20'
                          : 'bg-rose-500/15 text-rose-200 ring-1 ring-rose-400/20'"
                      >
                        {{ o.side.toUpperCase() }}
                      </span>
                      <span class="ml-2 text-white/80">{{ o.symbol }}</span>
                    </div>
                    <div class="mt-1 text-xs text-white/60">
                      Price: <span class="text-white/80 font-semibold">{{ o.price }}</span>
                      • Amount: <span class="text-white/80 font-semibold">{{ o.amount }}</span>
                    </div>
                  </div>

                  <span class="rounded-lg px-2 py-1 text-xs font-semibold" :class="statusClass(o.status)">
                    {{ statusLabel(o.status) }}
                  </span>
                </div>

                <div class="mt-3 flex justify-end">
                  <button
                      v-if="o.status === 1"
                      class="rounded-xl bg-rose-600 px-4 py-2 text-sm font-semibold text-white
                           hover:bg-rose-500 ring-1 ring-white/10"
                      :disabled="loading"
                      @click="cancelOrder(o.id)"
                  >
                    Cancel
                  </button>
                </div>
              </div>

              <div v-if="!myOrders.length" class="rounded-2xl bg-black/25 p-6 text-center text-white/40 ring-1 ring-white/10">
                No orders yet
              </div>
            </div>
          </div>

        </div>
      </div>
    </div>
  </div>
</template>
