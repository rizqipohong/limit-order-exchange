<script setup>
import { computed, ref } from 'vue'

const emit = defineEmits(['submit'])

const side = ref('buy')
const price = ref('95000')
const amount = ref('0.01')

const priceNum = computed(() => Number(price.value || 0))
const amountNum = computed(() => Number(amount.value || 0))
const volumeUsd = computed(() => Math.max(0, priceNum.value * amountNum.value))
const feeAsset = computed(() => Math.max(0, amountNum.value * 0.015))
const receiveAsset = computed(() => Math.max(0, amountNum.value - feeAsset.value))

function send() {
  emit('submit', side.value, price.value, amount.value)
}
</script>

<template>
  <div class="rounded-2xl border border-white/10 bg-white/5 p-4 backdrop-blur">
    <div class="flex items-center justify-between gap-3">
      <div class="text-sm font-semibold text-white/90">Place Limit Order</div>

      <div class="flex rounded-xl bg-black/30 p-1 ring-1 ring-white/10">
        <button
            class="px-3 py-1.5 text-sm rounded-lg transition"
            :class="side === 'buy'
            ? 'bg-emerald-500/20 text-emerald-200 ring-1 ring-emerald-400/30'
            : 'text-white/70 hover:text-white'"
            @click="side='buy'"
            type="button"
        >
          Buy
        </button>
        <button
            class="px-3 py-1.5 text-sm rounded-lg transition"
            :class="side === 'sell'
            ? 'bg-rose-500/20 text-rose-200 ring-1 ring-rose-400/30'
            : 'text-white/70 hover:text-white'"
            @click="side='sell'"
            type="button"
        >
          Sell
        </button>
      </div>
    </div>

    <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
      <div>
        <label class="mb-1 block text-xs font-medium text-white/60">Price (USD)</label>
        <div class="relative">
          <input
              v-model="price"
              inputmode="decimal"
              class="w-full rounded-xl bg-black/30 px-3 py-2.5 text-sm text-white ring-1 ring-white/10
                   placeholder:text-white/30 focus:outline-none focus:ring-2 focus:ring-indigo-500/50"
              placeholder="95000"
          />
          <span class="absolute right-3 top-1/2 -translate-y-1/2 text-xs text-white/40">USD</span>
        </div>
      </div>

      <div>
        <label class="mb-1 block text-xs font-medium text-white/60">Amount</label>
        <div class="relative">
          <input
              v-model="amount"
              inputmode="decimal"
              class="w-full rounded-xl bg-black/30 px-3 py-2.5 text-sm text-white ring-1 ring-white/10
                   placeholder:text-white/30 focus:outline-none focus:ring-2 focus:ring-indigo-500/50"
              placeholder="0.01"
          />
          <span class="absolute right-3 top-1/2 -translate-y-1/2 text-xs text-white/40">Asset</span>
        </div>
      </div>
    </div>

    <div class="mt-3 grid grid-cols-1 gap-2 rounded-xl bg-black/25 p-3 ring-1 ring-white/10 sm:grid-cols-3">
      <div class="text-xs text-white/60">
        Volume
        <div class="mt-1 text-sm font-semibold text-white">
          {{ volumeUsd.toLocaleString(undefined, { maximumFractionDigits: 2 }) }} USD
        </div>
      </div>
      <div class="text-xs text-white/60">
        Fee (1.5% asset)
        <div class="mt-1 text-sm font-semibold text-white">
          {{ feeAsset.toFixed(8) }}
        </div>
      </div>
      <div class="text-xs text-white/60">
        Buyer receives
        <div class="mt-1 text-sm font-semibold text-white">
          {{ receiveAsset.toFixed(8) }}
        </div>
      </div>
    </div>

    <button
        class="mt-4 w-full rounded-xl px-4 py-2.5 text-sm font-semibold text-white
             shadow-lg shadow-black/20 ring-1 ring-white/10 transition
             hover:brightness-110 active:scale-[0.99]"
        :class="side === 'buy'
        ? 'bg-emerald-600 hover:bg-emerald-500'
        : 'bg-rose-600 hover:bg-rose-500'"
        @click="send"
        type="button"
    >
      Place {{ side === 'buy' ? 'Buy' : 'Sell' }} Order
    </button>

    <p class="mt-3 text-[11px] leading-relaxed text-white/50">
      Fee: 1.5% charged in asset from seller (buyer receives amount − fee_asset).
    </p>
  </div>
</template>
