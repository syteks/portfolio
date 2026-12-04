<script setup>
import { reactive } from 'vue';
import { api } from '../../api.js';
import { state, toast } from '../../store.js';
import { countries, todayYmd, validFlag } from '../../utils.js';
import DatePicker from '../../components/DatePicker.vue';

const timezones = Intl.supportedValuesOf ? Intl.supportedValuesOf('timeZone') : [state.me.timezone];
const profile = reactive({ name: state.me.name, timezone: state.me.timezone, city: state.me.city, flag: validFlag(state.me.flag), birthday: state.me.birthday ?? '' });
const pw = reactive({ current: '', password: '', password_confirmation: '' });

async function saveProfile() {
    try { state.me = await api('PUT', '/account', { ...profile, birthday: profile.birthday || null }); toast('Saved ♥', 1800); } catch (e) { toast(e.message); }
}

async function savePassword() {
    try {
        await api('PUT', '/account/password', { ...pw });
        Object.assign(pw, { current: '', password: '', password_confirmation: '' });
        toast('Password changed ✓');
    } catch (e) { toast(e.message); }
}
</script>

<template>
    <div class="ui-head"><div><h1 class="ui-title">My account</h1><p class="ui-sub">Signed in as {{ state.me.email }}</p></div></div>

    <div class="grid gap-6 xl:grid-cols-2">
        <form class="ui-card ui-stack" @submit.prevent="saveProfile">
            <h2 class="ui-card__title">Profile</h2>
            <label class="ui-field"><span class="ui-label">Name</span><input v-model="profile.name" class="ui-input" maxlength="60" required></label>
            <label class="ui-field">
                <span class="ui-label">Timezone</span>
                <select v-model="profile.timezone" class="ui-select"><option v-for="tz in timezones" :key="tz" :value="tz">{{ tz.replace(/_/g, ' ') }}</option></select>
                <span class="ui-hint">Used for your clock on the home page.</span>
            </label>
            <div class="grid grid-cols-[1fr_12rem] gap-3">
                <label class="ui-field"><span class="ui-label">City</span><input v-model="profile.city" class="ui-input" maxlength="60" placeholder="Bogotá"></label>
                <label class="ui-field"><span class="ui-label">Flag</span><select v-model="profile.flag" class="ui-select"><option value="">—</option><option v-for="c in countries" :key="c.code" :value="c.flag">{{ c.flag }} {{ c.name }}</option></select></label>
            </div>
            <div class="ui-field">
                <span class="ui-label">Birthday</span>
                <DatePicker v-model="profile.birthday" :max="todayYmd()" start-view="years" :start-year="2000" :show-today="false" placeholder="Add your birthday" label="Birthday" />
                <span class="ui-hint">On that day the page wishes you a happy birthday 🎂</span>
            </div>
            <div class="ui-actions"><button class="ui-btn ui-btn--primary">Save profile</button></div>
        </form>

        <form class="ui-card ui-stack" @submit.prevent="savePassword">
            <div><h2 class="ui-card__title">Password</h2><p class="ui-card__desc">At least 10 characters.</p></div>
            <label class="ui-field"><span class="ui-label">Current password</span><input v-model="pw.current" type="password" autocomplete="current-password" class="ui-input" required></label>
            <label class="ui-field"><span class="ui-label">New password</span><input v-model="pw.password" type="password" autocomplete="new-password" minlength="10" class="ui-input" required></label>
            <label class="ui-field"><span class="ui-label">Repeat new password</span><input v-model="pw.password_confirmation" type="password" autocomplete="new-password" class="ui-input" required></label>
            <div class="ui-actions"><button class="ui-btn ui-btn--primary">Change password</button></div>
        </form>
    </div>
</template>
