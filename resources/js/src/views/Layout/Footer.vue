<template>
    <div class="footer_screen px-4 py-2">
         <span>© {{ new Date().getFullYear() }} {{ siteName }}.</span>
    </div>
</template>

<script setup>
import { useBranding, loadBranding } from '../../branding'
import { onMounted } from 'vue'

const { siteName } = useBranding()
onMounted(() => loadBranding())
</script>