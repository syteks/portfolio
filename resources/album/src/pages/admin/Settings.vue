<script setup>
import { onMounted, reactive, ref } from 'vue';
import { api } from '../../api.js';
import { loadHome, state, toast } from '../../store.js';
import { countries, todayYmd, validFlag } from '../../utils.js';
import MarkdownField from '../../components/MarkdownField.vue';
import DatePicker from '../../components/DatePicker.vue';

const s = reactive({ greeting: '', title: '', subtitle: '', signature: '', ending: '', intro: '', together_since: '' });
const partner = ref(null);
const partnerPassword = ref('');
const timezones = Intl.supportedValuesOf ? Intl.supportedValuesOf('timeZone') : ['America/Bogota'];

onMounted(async () => {
    try {
        const home = await loadHome();
        Object.keys(s).forEach(k => (s[k] = home.settings[k] ?? ''));
        partner.value = (await api('GET', '/users')).users.find(u => u.id !== state.me.id) ?? null;
    } catch (e) { toast(e.message); }
});

async function save() {
    try {
        await api('PUT', '/settings', { ...s, together_since: s.together_since || null });
        await loadHome();
        toast('Saved ♥', 1800);
    } catch (e) { toast(e.message); }
}

async function savePartner() {
    const { name, timezone, city, flag, birthday } = partner.value;
    try {
        partner.value = await api('PUT', `/users/${partner.value.id}`, { name, timezone, city, flag: validFlag(flag), birthday: birthday || null, ...(partnerPassword.value ? { password: partnerPassword.value } : {}) });
        state.other = partner.value;
        partnerPassword.value = '';
        toast('Saved ♥', 1800);
    } catch (e) { toast(e.message); }
}
</script>

<template>
    <div class="ui-head"><div><h1 class="ui-title">Settings</h1><p class="ui-sub">Only you can see this page.</p></div></div>

    <div class="grid gap-6">
        <form class="ui-card ui-stack" @submit.prevent="save">
            <div><h2 class="ui-card__title">Our story</h2><p class="ui-card__desc">The words on the home page. The greeting changes by itself for her birthday, your anniversary, Christmas, New Year and Valentine's.</p></div>
            <div class="ui-field">
                <span class="ui-label">Together since</span>
                <DatePicker v-model="s.together_since" :max="todayYmd()" :clearable="false" label="Together since" />
                <span class="ui-hint">Each yearly album starts on this day.</span>
            </div>
            <div class="grid gap-4 md:grid-cols-2">
                <label class="ui-field"><span class="ui-label">Everyday greeting</span><input v-model="s.greeting" class="ui-input ui-input--hand" maxlength="120"></label>
                <label class="ui-field"><span class="ui-label">Title</span><input v-model="s.title" class="ui-input" maxlength="120"></label>
            </div>
            <label class="ui-field"><span class="ui-label">Subtitle</span><input v-model="s.subtitle" class="ui-input" maxlength="300"></label>
            <div class="ui-field"><span class="ui-label">Intro note</span><MarkdownField v-model="s.intro" :rows="6" /></div>
            <div class="grid gap-4 md:grid-cols-2">
                <label class="ui-field"><span class="ui-label">Ending line</span><input v-model="s.ending" class="ui-input" maxlength="200"></label>
                <label class="ui-field"><span class="ui-label">Signature</span><input v-model="s.signature" class="ui-input ui-input--hand" maxlength="120"></label>
            </div>
            <div class="ui-actions"><button class="ui-btn ui-btn--primary">Save</button></div>
        </form>

        <form v-if="partner" class="ui-card ui-stack" autocomplete="off" @submit.prevent="savePartner">
            <div><h2 class="ui-card__title">Her account</h2><p class="ui-card__desc">{{ partner.email }}</p></div>
            <div class="grid gap-4 md:grid-cols-2">
                <label class="ui-field"><span class="ui-label">Name</span><input v-model="partner.name" class="ui-input" maxlength="60"></label>
                <label class="ui-field"><span class="ui-label">Timezone</span><select v-model="partner.timezone" class="ui-select"><option v-for="tz in timezones" :key="tz" :value="tz">{{ tz.replace(/_/g, ' ') }}</option></select></label>
            </div>
            <div class="grid grid-cols-[1fr_12rem] gap-3">
                <label class="ui-field"><span class="ui-label">City</span><input v-model="partner.city" class="ui-input" maxlength="60"></label>
                <label class="ui-field"><span class="ui-label">Flag</span><select v-model="partner.flag" class="ui-select"><option value="">—</option><option v-for="c in countries" :key="c.code" :value="c.flag">{{ c.flag }} {{ c.name }}</option></select></label>
            </div>
            <div class="ui-field">
                <span class="ui-label">Her birthday</span>
                <DatePicker v-model="partner.birthday" :max="todayYmd()" start-view="years" :start-year="2000" :show-today="false" placeholder="Add her birthday" label="Her birthday" />
                <span class="ui-hint">On that day she gets "Feliz cumpleaños" with confetti 🎂</span>
            </div>
            <label class="ui-field"><span class="ui-label">Reset her password <span class="ui-hint">(optional)</span></span><input v-model="partnerPassword" type="password" autocomplete="new-password" minlength="10" class="ui-input" placeholder="Leave empty to keep it"></label>
            <div class="ui-actions"><button class="ui-btn ui-btn--primary">Save</button></div>
        </form>
        <p v-else class="ui-empty"><b>No partner account yet</b>Create it with <code>php artisan album:user her@email --role=partner</code></p>
    </div>
</template>
