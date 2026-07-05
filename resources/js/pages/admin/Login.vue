<script setup>
import { ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useAuth } from '@composables/admin/useAuth';

const { login } = useAuth();
const route = useRoute();
const router = useRouter();

const email = ref('');
const password = ref('');
const error = ref('');
const submitting = ref(false);

const submit = async () => {
  error.value = '';
  submitting.value = true;
  try {
    await login({ email: email.value, password: password.value });
    router.replace(route.query.redirect ?? { name: 'dashboard' });
  } catch (e) {
    error.value = e?.response?.status === 422
      ? 'Those credentials do not match our records.'
      : 'Something went wrong. Please try again.';
  } finally {
    submitting.value = false;
  }
};
</script>

<template>
  <div class="flex min-h-dvh items-center justify-center px-4 py-10 font-mono">
    <div class="w-full max-w-sm rounded-2xl border border-white/10 bg-[#1f2335]/60 p-6 sm:p-8">
      <p class="text-sm text-[#9ece6a]">~/admin $ <span class="text-[#c0caf5]">login</span></p>
      <h1 class="mt-2 text-xl font-bold text-[#c0caf5]">Portfolio Admin</h1>

      <form class="mt-6 space-y-4" @submit.prevent="submit">
        <label class="block">
          <span class="text-xs text-[#565f89]">email</span>
          <input
            v-model="email"
            type="email"
            autocomplete="username"
            required
            class="mt-1 w-full rounded-lg border border-white/10 bg-[#16161e] px-3 py-2.5 text-sm text-[#c0caf5] outline-none focus:border-[#7aa2f7]/60"
          />
        </label>

        <label class="block">
          <span class="text-xs text-[#565f89]">password</span>
          <input
            v-model="password"
            type="password"
            autocomplete="current-password"
            required
            class="mt-1 w-full rounded-lg border border-white/10 bg-[#16161e] px-3 py-2.5 text-sm text-[#c0caf5] outline-none focus:border-[#7aa2f7]/60"
          />
        </label>

        <p v-if="error" class="text-xs text-[#f7768e]">{{ error }}</p>

        <button
          type="submit"
          :disabled="submitting"
          class="w-full rounded-lg border border-[#9ece6a]/50 bg-[#9ece6a]/10 px-4 py-2.5 text-sm text-[#9ece6a] transition-colors hover:bg-[#9ece6a]/20 disabled:opacity-50"
        >
          {{ submitting ? 'Signing in…' : 'Sign in' }}
        </button>
      </form>
    </div>
  </div>
</template>
