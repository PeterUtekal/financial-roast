<script setup>
import { ref, computed } from 'vue'
import { router, usePage } from '@inertiajs/vue3'

const page = usePage()
const error = computed(() => page.props.error)

const file = ref(null)
const isDragging = ref(false)
const isLoading = ref(false)
const loadingMessage = ref('')
const fileInputRef = ref(null)

const loadingMessages = [
    '🔍 Reading your transactions...',
    '🤔 Counting your coffee habits...',
    '😬 Finding the subscriptions you forgot...',
    '🔥 Roasting your spending...',
    '💸 Calculating your money leaks...',
    '🎯 Preparing your roast...',
]

let messageInterval = null

function onFileChange(e) {
    const selected = e.target.files[0]
    if (selected) {
        file.value = selected
    }
}

function onDrop(e) {
    isDragging.value = false
    const dropped = e.dataTransfer.files[0]
    if (dropped && dropped.name.match(/\.(csv|txt)$/i)) {
        file.value = dropped
    }
}

function onDragOver(e) {
    isDragging.value = true
}

function onDragLeave() {
    isDragging.value = false
}

function triggerFileInput() {
    fileInputRef.value?.click()
}

function startLoadingMessages() {
    let i = 0
    loadingMessage.value = loadingMessages[0]
    messageInterval = setInterval(() => {
        i = (i + 1) % loadingMessages.length
        loadingMessage.value = loadingMessages[i]
    }, 2000)
}

function stopLoadingMessages() {
    if (messageInterval) {
        clearInterval(messageInterval)
        messageInterval = null
    }
}

async function submit() {
    if (!file.value || isLoading.value) return

    isLoading.value = true
    startLoadingMessages()

    const formData = new FormData()
    formData.append('statement', file.value)

    router.post('/roast', formData, {
        forceFormData: true,
        onFinish: () => {
            isLoading.value = false
            stopLoadingMessages()
        },
        onError: () => {
            isLoading.value = false
            stopLoadingMessages()
        },
    })
}
</script>

<template>
    <div class="min-h-screen bg-gray-950 text-white">
        <!-- Header -->
        <header class="border-b border-gray-800 px-6 py-4">
            <div class="max-w-5xl mx-auto flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="text-2xl">🔥</span>
                    <span class="font-bold text-lg text-orange-400">Financial Roast</span>
                </div>
                <div class="flex items-center gap-2 text-xs text-gray-400 bg-gray-800 px-3 py-1.5 rounded-full">
                    <span>🔒</span>
                    <span>We never store your data</span>
                </div>
            </div>
        </header>

        <!-- Hero -->
        <section class="max-w-4xl mx-auto px-6 pt-20 pb-12 text-center">
            <div class="inline-flex items-center gap-2 bg-orange-500/10 border border-orange-500/30 text-orange-400 text-sm px-4 py-2 rounded-full mb-8">
                <span>✨</span>
                <span>Free • No signup • Results in 60 seconds</span>
            </div>

            <h1 class="text-5xl md:text-7xl font-black mb-6 leading-tight">
                Free Financial
                <span class="text-transparent bg-clip-text bg-gradient-to-r from-orange-400 to-red-500">
                    Roast 🔥
                </span>
            </h1>

            <p class="text-xl md:text-2xl text-gray-400 mb-4 max-w-2xl mx-auto leading-relaxed">
                Upload your bank statement.<br>
                <span class="text-white font-medium">We'll find your money leaks in 60 seconds.</span>
            </p>

            <p class="text-gray-500 text-sm mb-12">
                Gordon Ramsay meets your bank account. Brutal. Honest. Actually helpful.
            </p>

            <!-- Error -->
            <div v-if="error" class="mb-6 bg-red-900/30 border border-red-700 text-red-300 px-4 py-3 rounded-xl text-sm max-w-lg mx-auto">
                ⚠️ {{ error }}
            </div>

            <!-- Upload Box -->
            <div class="max-w-lg mx-auto">
                <div
                    class="border-2 border-dashed rounded-2xl p-10 transition-all cursor-pointer"
                    :class="isDragging
                        ? 'border-orange-400 bg-orange-500/10'
                        : file
                            ? 'border-green-500 bg-green-500/10'
                            : 'border-gray-700 bg-gray-900 hover:border-gray-600'"
                    @click="triggerFileInput"
                    @drop.prevent="onDrop"
                    @dragover.prevent="onDragOver"
                    @dragleave="onDragLeave"
                >
                    <input
                        ref="fileInputRef"
                        type="file"
                        accept=".csv,.txt"
                        class="hidden"
                        @change="onFileChange"
                    />

                    <div v-if="!file" class="text-center">
                        <div class="text-5xl mb-4">📄</div>
                        <p class="text-gray-300 font-medium mb-1">Drop your bank statement here</p>
                        <p class="text-gray-500 text-sm">or click to browse</p>
                        <p class="text-gray-600 text-xs mt-3">CSV files only • Max 5MB</p>
                    </div>

                    <div v-else class="text-center">
                        <div class="text-5xl mb-3">✅</div>
                        <p class="text-green-400 font-medium">{{ file.name }}</p>
                        <p class="text-gray-500 text-xs mt-1">
                            {{ (file.size / 1024).toFixed(1) }} KB
                        </p>
                        <p class="text-gray-600 text-xs mt-2">Click to change file</p>
                    </div>
                </div>

                <!-- Submit -->
                <button
                    @click.stop="submit"
                    :disabled="!file || isLoading"
                    class="w-full mt-4 py-4 px-6 rounded-xl font-bold text-lg transition-all"
                    :class="file && !isLoading
                        ? 'bg-gradient-to-r from-orange-500 to-red-600 hover:from-orange-400 hover:to-red-500 text-white shadow-lg shadow-orange-500/25 hover:shadow-orange-500/40 hover:-translate-y-0.5 transform'
                        : 'bg-gray-800 text-gray-600 cursor-not-allowed'"
                >
                    <span v-if="isLoading" class="flex items-center justify-center gap-3">
                        <svg class="animate-spin h-5 w-5" viewBox="0 0 24 24" fill="none">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"/>
                        </svg>
                        {{ loadingMessage }}
                    </span>
                    <span v-else>🔥 Roast My Finances</span>
                </button>

                <!-- Privacy note -->
                <p class="text-center text-gray-600 text-xs mt-4">
                    🔒 Your data is processed in memory and never stored. We send anonymised transaction data to OpenAI for analysis.
                </p>
            </div>
        </section>

        <!-- How it works -->
        <section class="max-w-4xl mx-auto px-6 py-16 border-t border-gray-800">
            <h2 class="text-center text-2xl font-bold text-gray-300 mb-12">How it works</h2>
            <div class="grid md:grid-cols-3 gap-8">
                <div class="text-center">
                    <div class="w-14 h-14 rounded-2xl bg-orange-500/10 border border-orange-500/20 flex items-center justify-center text-2xl mx-auto mb-4">
                        📤
                    </div>
                    <h3 class="font-bold text-white mb-2">1. Upload</h3>
                    <p class="text-gray-500 text-sm">Export your bank statement as CSV and upload it. Supports all major UK banks.</p>
                </div>
                <div class="text-center">
                    <div class="w-14 h-14 rounded-2xl bg-orange-500/10 border border-orange-500/20 flex items-center justify-center text-2xl mx-auto mb-4">
                        🤖
                    </div>
                    <h3 class="font-bold text-white mb-2">2. Analyse</h3>
                    <p class="text-gray-500 text-sm">Our AI scans your transactions, spots patterns, and identifies your biggest money leaks.</p>
                </div>
                <div class="text-center">
                    <div class="w-14 h-14 rounded-2xl bg-orange-500/10 border border-orange-500/20 flex items-center justify-center text-2xl mx-auto mb-4">
                        🔥
                    </div>
                    <h3 class="font-bold text-white mb-2">3. Get Roasted</h3>
                    <p class="text-gray-500 text-sm">Receive your personalised financial roast with brutal honesty and actionable tips.</p>
                </div>
            </div>
        </section>

        <!-- FAQ / Supported banks -->
        <section class="max-w-4xl mx-auto px-6 py-12 border-t border-gray-800">
            <h2 class="text-center text-xl font-bold text-gray-400 mb-8">Supported formats</h2>
            <div class="flex flex-wrap justify-center gap-3">
                <span v-for="bank in ['Monzo', 'Starling', 'Barclays', 'HSBC', 'Lloyds', 'NatWest', 'Santander', 'Halifax', 'Chase UK', 'Revolut', 'Most CSVs']"
                    :key="bank"
                    class="bg-gray-800 text-gray-400 text-sm px-4 py-2 rounded-full border border-gray-700">
                    {{ bank }}
                </span>
            </div>
            <p class="text-center text-gray-600 text-xs mt-6">
                Export → Account → Download Statement → CSV format
            </p>
        </section>

        <!-- Footer -->
        <footer class="border-t border-gray-800 py-8 text-center text-gray-600 text-sm">
            <p>Built for brutal honesty. No data stored. Ever.</p>
        </footer>
    </div>
</template>
