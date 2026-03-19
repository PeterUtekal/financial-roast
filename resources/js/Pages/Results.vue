<script setup>
import { ref, computed } from 'vue'
import { router } from '@inertiajs/vue3'

const props = defineProps({
    roast: {
        type: Object,
        required: true,
    },
})

const copied = ref(false)

const gradeConfig = {
    A: { color: 'text-green-400', bg: 'bg-green-500/10', border: 'border-green-500/30', shadow: 'shadow-green-500/20', label: 'Financial Genius' },
    B: { color: 'text-blue-400', bg: 'bg-blue-500/10', border: 'border-blue-500/30', shadow: 'shadow-blue-500/20', label: 'Pretty Decent' },
    C: { color: 'text-yellow-400', bg: 'bg-yellow-500/10', border: 'border-yellow-500/30', shadow: 'shadow-yellow-500/20', label: 'Room to Improve' },
    D: { color: 'text-orange-400', bg: 'bg-orange-500/10', border: 'border-orange-500/30', shadow: 'shadow-orange-500/20', label: 'Concerning' },
    F: { color: 'text-red-400', bg: 'bg-red-500/10', border: 'border-red-500/30', shadow: 'shadow-red-500/20', label: 'Financial Disaster' },
}

const grade = computed(() => props.roast.grade || 'C')
const config = computed(() => gradeConfig[grade.value] || gradeConfig['C'])

const shareText = computed(() => {
    const r = props.roast
    return `🔥 My Financial Roast Result:\n\nGrade: ${r.grade} — ${r.grade_reason}\n\n"${r.main_roast}"\n\nMy money leaks cost me £${formatNumber(r.monthly_leak_total)}/month 💸\n\nGet your free financial roast 👇`
})

function formatNumber(num) {
    return Number(num || 0).toLocaleString('en-GB', { minimumFractionDigits: 0, maximumFractionDigits: 0 })
}

async function copyToClipboard() {
    try {
        await navigator.clipboard.writeText(shareText.value)
        copied.value = true
        setTimeout(() => { copied.value = false }, 3000)
    } catch (e) {
        // Fallback
        const el = document.createElement('textarea')
        el.value = shareText.value
        document.body.appendChild(el)
        el.select()
        document.execCommand('copy')
        document.body.removeChild(el)
        copied.value = true
        setTimeout(() => { copied.value = false }, 3000)
    }
}

function roastAnother() {
    router.get('/')
}
</script>

<template>
    <div class="min-h-screen bg-gray-950 text-white">
        <!-- Header -->
        <header class="border-b border-gray-800 px-6 py-4">
            <div class="max-w-5xl mx-auto flex items-center justify-between">
                <button
                    @click="roastAnother"
                    class="flex items-center gap-2 text-orange-400 hover:text-orange-300 transition-colors"
                >
                    <span class="text-2xl">🔥</span>
                    <span class="font-bold text-lg">Financial Roast</span>
                </button>
                <div class="flex items-center gap-2 text-xs text-gray-400 bg-gray-800 px-3 py-1.5 rounded-full">
                    <span>🔒</span>
                    <span>Data not stored</span>
                </div>
            </div>
        </header>

        <div class="max-w-3xl mx-auto px-6 py-12">

            <!-- Grade Section -->
            <div class="text-center mb-12">
                <p class="text-gray-400 text-sm uppercase tracking-widest mb-6">Your Financial Health Grade</p>

                <div
                    class="inline-flex flex-col items-center justify-center w-40 h-40 rounded-full border-4 mb-6 shadow-2xl transition-all"
                    :class="[config.bg, config.border, config.shadow]"
                >
                    <span class="text-8xl font-black leading-none" :class="config.color">
                        {{ grade }}
                    </span>
                </div>

                <div>
                    <p class="text-2xl font-bold mb-2" :class="config.color">{{ config.label }}</p>
                    <p class="text-gray-400 max-w-lg mx-auto">{{ roast.grade_reason }}</p>
                </div>
            </div>

            <!-- Monthly Leak Total -->
            <div class="bg-red-950/40 border border-red-800/50 rounded-2xl p-6 text-center mb-8">
                <p class="text-gray-400 text-sm mb-2">Your money leaks cost you</p>
                <p class="text-4xl font-black text-red-400">
                    £{{ formatNumber(roast.monthly_leak_total) }}
                    <span class="text-xl font-medium text-red-500">/month</span>
                </p>
                <p class="text-gray-500 text-sm mt-2">
                    That's £{{ formatNumber(roast.monthly_leak_total * 12) }}/year you could be saving
                </p>
            </div>

            <!-- Main Roast Text -->
            <div class="bg-gray-900 border border-orange-500/20 rounded-2xl p-8 mb-8 relative overflow-hidden">
                <div class="absolute top-0 left-0 right-0 h-px bg-gradient-to-r from-transparent via-orange-500/50 to-transparent"></div>
                <div class="text-4xl mb-4 text-center">🔥</div>
                <blockquote class="text-xl text-gray-200 font-medium text-center leading-relaxed italic">
                    "{{ roast.main_roast }}"
                </blockquote>
            </div>

            <!-- Money Leaks -->
            <div class="mb-8">
                <h2 class="text-xl font-bold text-white mb-4 flex items-center gap-2">
                    <span>💸</span> Your Top Money Leaks
                </h2>
                <div class="space-y-3">
                    <div
                        v-for="(leak, i) in roast.leaks"
                        :key="i"
                        class="flex items-start gap-4 bg-gray-900 border border-gray-800 rounded-xl p-4 hover:border-gray-700 transition-colors"
                    >
                        <div class="text-3xl flex-shrink-0 mt-0.5">{{ leak.icon_emoji }}</div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-start justify-between gap-2 mb-1">
                                <p class="font-semibold text-white">{{ leak.category }}</p>
                                <span class="text-red-400 font-bold text-sm whitespace-nowrap">
                                    £{{ formatNumber(leak.amount) }}/mo
                                </span>
                            </div>
                            <p class="text-gray-400 text-sm">{{ leak.roast_comment }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tips -->
            <div class="mb-8">
                <h2 class="text-xl font-bold text-white mb-4 flex items-center gap-2">
                    <span>💡</span> How to Fix It
                </h2>
                <div class="space-y-3">
                    <div
                        v-for="(tip, i) in roast.tips"
                        :key="i"
                        class="flex items-start gap-4 bg-gray-900 border border-gray-800 rounded-xl p-4"
                    >
                        <div class="w-7 h-7 rounded-full bg-green-500/10 border border-green-500/30 flex items-center justify-center text-green-400 font-bold text-sm flex-shrink-0 mt-0.5">
                            {{ i + 1 }}
                        </div>
                        <p class="text-gray-300">{{ tip }}</p>
                    </div>
                </div>
            </div>

            <!-- Stats Bar -->
            <div class="grid grid-cols-3 gap-4 mb-8">
                <div class="bg-gray-900 border border-gray-800 rounded-xl p-4 text-center">
                    <p class="text-2xl font-bold text-white">{{ roast.transaction_count }}</p>
                    <p class="text-gray-500 text-xs mt-1">Transactions analysed</p>
                </div>
                <div class="bg-gray-900 border border-gray-800 rounded-xl p-4 text-center">
                    <p class="text-2xl font-bold text-white">£{{ formatNumber(roast.monthly_spend) }}</p>
                    <p class="text-gray-500 text-xs mt-1">Monthly spend</p>
                </div>
                <div class="bg-gray-900 border border-gray-800 rounded-xl p-4 text-center">
                    <p class="text-2xl font-bold" :class="config.color">{{ grade }}</p>
                    <p class="text-gray-500 text-xs mt-1">Your grade</p>
                </div>
            </div>

            <!-- Actions -->
            <div class="flex flex-col sm:flex-row gap-3">
                <button
                    @click="copyToClipboard"
                    class="flex-1 py-4 px-6 rounded-xl font-bold text-base transition-all flex items-center justify-center gap-2"
                    :class="copied
                        ? 'bg-green-600 text-white'
                        : 'bg-gray-800 hover:bg-gray-700 text-white border border-gray-700 hover:border-gray-600'"
                >
                    <span>{{ copied ? '✅' : '📋' }}</span>
                    <span>{{ copied ? 'Copied!' : 'Copy My Roast' }}</span>
                </button>

                <button
                    @click="roastAnother"
                    class="flex-1 py-4 px-6 rounded-xl font-bold text-base bg-gradient-to-r from-orange-500 to-red-600 hover:from-orange-400 hover:to-red-500 text-white transition-all flex items-center justify-center gap-2 shadow-lg shadow-orange-500/20"
                >
                    <span>🔥</span>
                    <span>Roast Another Statement</span>
                </button>
            </div>

            <!-- Privacy reminder -->
            <div class="text-center mt-8 p-4 bg-gray-900/50 rounded-xl border border-gray-800">
                <p class="text-gray-600 text-xs">
                    🔒 Your bank statement was processed in memory and has not been stored anywhere.
                    Only anonymised transaction summaries were sent to OpenAI for analysis.
                </p>
            </div>
        </div>
    </div>
</template>
