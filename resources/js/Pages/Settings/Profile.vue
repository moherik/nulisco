<script setup>
import { computed, onBeforeUnmount, ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Avatar from '@/Components/Ui/Avatar.vue';
import Icon from '@/Components/Ui/Icon.vue';
import PrimaryButton from '@/Components/Ui/PrimaryButton.vue';
import TabBar from '@/Components/Ui/TabBar.vue';
import TextInput from '@/Components/Ui/TextInput.vue';
import Textarea from '@/Components/Ui/Textarea.vue';
import { useRoute } from '@/Composables/useRoute';

const props = defineProps({
    profile: { type: Object, required: true },
    limits: { type: Object, default: () => ({}) },
});

const route = useRoute();

const feedHref = computed(() =>
    route.has('feed') ? route('feed') : route.has('home') ? route('home') : null,
);

const fallbackHref = computed(() => {
    if (route.has('profile.show') && props.profile.username) {
        return route('profile.show', { username: props.profile.username });
    }

    return feedHref.value;
});

const goBack = () => {
    if (typeof window !== 'undefined' && window.history.length > 1) {
        window.history.back();

        return;
    }

    if (fallbackHref.value) {
        router.visit(fallbackHref.value);
    }
};

const tabs = computed(() => [
    { key: 'profile', label: 'Profil', href: route('settings.profile.edit') },
    { key: 'account', label: 'Akun', href: route('settings.account.edit') },
]);

const form = useForm({
    name: props.profile.name ?? '',
    username: props.profile.username ?? '',
    bio: props.profile.bio ?? '',
    website: props.profile.website ?? '',
    avatar: null,
    remove_avatar: false,
});

const fileInput = ref(null);
const previewUrl = ref(null);

const bioMax = computed(() => Number(props.limits.bio_max_chars ?? 300));
const avatarMaxKb = computed(() => Number(props.limits.avatar_max_kb ?? 2048));

const currentAvatar = computed(() => {
    if (previewUrl.value) {
        return previewUrl.value;
    }

    if (form.remove_avatar) {
        return null;
    }

    return props.profile.avatar_url ?? null;
});

const previewUser = computed(() => ({
    name: form.name || props.profile.name,
    avatar_url: currentAvatar.value,
}));

const clearPreview = () => {
    if (previewUrl.value) {
        URL.revokeObjectURL(previewUrl.value);
        previewUrl.value = null;
    }
};

const onFileChange = (event) => {
    const file = event.target.files?.[0] ?? null;

    clearPreview();

    if (file) {
        previewUrl.value = URL.createObjectURL(file);
        form.avatar = file;
        form.remove_avatar = false;
    } else {
        form.avatar = null;
    }
};

const chooseFile = () => {
    fileInput.value?.click();
};

const removeAvatar = () => {
    clearPreview();
    form.avatar = null;
    form.remove_avatar = true;

    if (fileInput.value) {
        fileInput.value.value = '';
    }
};

const submit = () => {
    form.transform((data) => ({ ...data, _method: 'patch' })).post(
        route('settings.profile.update'),
        {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                clearPreview();
                form.avatar = null;
                form.remove_avatar = false;

                if (fileInput.value) {
                    fileInput.value.value = '';
                }
            },
        },
    );
};

onBeforeUnmount(clearPreview);
</script>

<template>
    <AppLayout title="Pengaturan">
        <template #header>
            <div class="flex min-w-0 items-center gap-2">
                <button
                    v-if="fallbackHref"
                    type="button"
                    class="-ml-2 shrink-0 rounded-lg p-2 text-zinc-500 transition hover:bg-zinc-100 hover:text-zinc-900"
                    title="Kembali"
                    @click="goBack"
                >
                    <Icon name="arrow-left" :size="20" />
                </button>
                <h1 class="truncate text-lg font-semibold tracking-tight">Pengaturan</h1>
            </div>
        </template>

        <TabBar :tabs="tabs" active="profile" replace />

        <form class="space-y-6 px-4 py-5" @submit.prevent="submit">
            <section class="space-y-4">
                <h2 class="text-sm font-semibold uppercase tracking-wide text-zinc-500">
                    Foto profil
                </h2>

                <div class="flex items-center gap-4">
                    <Avatar :user="previewUser" :size="72" />

                    <div class="space-y-2">
                        <div class="flex flex-wrap gap-2">
                            <button
                                type="button"
                                class="inline-flex items-center gap-2 rounded-xl border border-zinc-200 bg-white px-3.5 py-2 text-sm font-semibold text-zinc-700 transition hover:bg-zinc-50"
                                @click="chooseFile"
                            >
                                <Icon name="image" :size="16" />
                                Pilih foto
                            </button>
                            <button
                                v-if="currentAvatar"
                                type="button"
                                class="inline-flex items-center gap-2 rounded-xl border border-zinc-200 bg-white px-3.5 py-2 text-sm font-semibold text-red-600 transition hover:bg-red-50"
                                @click="removeAvatar"
                            >
                                <Icon name="trash" :size="16" />
                                Hapus foto
                            </button>
                        </div>

                        <p class="text-xs text-zinc-500">
                            JPG, PNG, atau WebP. Maksimal {{ avatarMaxKb }} KB.
                        </p>
                        <p v-if="form.errors.avatar" class="text-sm text-red-600">
                            {{ form.errors.avatar }}
                        </p>
                    </div>
                </div>

                <input
                    ref="fileInput"
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    class="hidden"
                    @change="onFileChange"
                />
            </section>

            <section class="space-y-4">
                <h2 class="text-sm font-semibold uppercase tracking-wide text-zinc-500">
                    Informasi profil
                </h2>

                <TextInput
                    id="name"
                    v-model="form.name"
                    label="Nama"
                    autocomplete="name"
                    :error="form.errors.name"
                    required
                />

                <TextInput
                    id="username"
                    v-model="form.username"
                    label="Username"
                    autocomplete="username"
                    :error="form.errors.username"
                    hint="Huruf kecil, angka, dan garis bawah. 3-20 karakter."
                    required
                />

                <Textarea
                    id="bio"
                    v-model="form.bio"
                    label="Bio"
                    :rows="3"
                    :maxlength="bioMax"
                    :error="form.errors.bio"
                    :hint="`Maksimal ${bioMax} karakter.`"
                />

                <TextInput
                    id="website"
                    v-model="form.website"
                    label="Website"
                    type="url"
                    placeholder="https://contoh.com"
                    autocomplete="url"
                    :error="form.errors.website"
                    hint="Opsional. Awali dengan http:// atau https://."
                />
            </section>

            <div class="flex items-center justify-end">
                <PrimaryButton :loading="form.processing">Simpan perubahan</PrimaryButton>
            </div>
        </form>
    </AppLayout>
</template>
