<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { BookHeart, Plus } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import OptionSelect from '@/components/app/OptionSelect.vue';
import StatusBadge from '@/components/app/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { formatDayDate, formatRelative } from '@/lib/format';
import { massOptionsOn } from '@/lib/masses';
import { massIntentionTone } from '@/lib/sacraments';
import { destroy, store } from '@/routes/portal/intentions';
import type { MassIntentionRow, MassScheduleRow, Option } from '@/types';

const props = defineProps<{
    intentions: MassIntentionRow[];
    masses: MassScheduleRow[];
    types: Option[];
    today: string;
    currency: string;
}>();

const asking = ref(props.intentions.length === 0);

const form = useForm({
    type: 'thanksgiving' as string | null,
    intention: '',
    mass_date: '',
    mass_schedule_id: null as string | null,
    stipend: '',
});

const massOptions = computed(() => massOptionsOn(props.masses, form.mass_date));

watch(
    () => form.mass_date,
    () => (form.mass_schedule_id = massOptions.value[0]?.value ?? null),
);

const submit = () =>
    form.post(store().url, {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            asking.value = false;
        },
    });

const withdraw = (intention: MassIntentionRow) =>
    router.delete(destroy(intention.id).url, { preserveScroll: true });

const when = (intention: MassIntentionRow) =>
    intention.mass
        ? `${formatDayDate(intention.massDate)}, ${intention.mass.time} Mass`
        : formatDayDate(intention.massDate);
</script>

<template>
    <Head title="Mass intentions" />

    <div class="flex flex-col gap-6">
        <section
            class="flex flex-wrap items-center gap-4 rounded-2xl border bg-card p-5"
        >
            <div
                class="flex size-12 items-center justify-center rounded-xl bg-primary/10 text-primary"
            >
                <BookHeart class="size-6" />
            </div>
            <div class="min-w-0 flex-1">
                <h1 class="text-xl font-semibold tracking-tight">
                    Mass intentions
                </h1>
                <p class="text-sm text-muted-foreground">
                    Ask for a Mass to be offered for your intention. The parish
                    office confirms the Mass.
                </p>
            </div>
            <Button v-if="!asking" size="sm" @click="asking = true">
                <Plus class="size-4" /> Book an intention
            </Button>
        </section>

        <form
            v-if="asking"
            class="grid gap-4 rounded-2xl border bg-card p-5 sm:grid-cols-2"
            @submit.prevent="submit"
        >
            <h2 class="font-semibold sm:col-span-2">Book an intention</h2>
            <div class="grid gap-2">
                <Label for="type">For</Label>
                <OptionSelect id="type" v-model="form.type" :options="types" />
                <InputError :message="form.errors.type" />
            </div>
            <div class="grid gap-2">
                <Label for="stipend"
                    >Stipend you will give ({{ currency }}, optional)</Label
                >
                <Input
                    id="stipend"
                    v-model="form.stipend"
                    type="number"
                    min="0"
                    step="0.01"
                />
                <InputError :message="form.errors.stipend" />
            </div>
            <div class="grid gap-2 sm:col-span-2">
                <Label for="intention">Intention</Label>
                <Textarea
                    id="intention"
                    v-model="form.intention"
                    rows="2"
                    placeholder="e.g. Thanksgiving for my mother's 70th birthday"
                />
                <InputError :message="form.errors.intention" />
            </div>
            <div class="grid gap-2">
                <Label for="mass_date">Preferred date</Label>
                <Input
                    id="mass_date"
                    v-model="form.mass_date"
                    type="date"
                    :min="today"
                    required
                />
                <InputError :message="form.errors.mass_date" />
            </div>
            <div class="grid gap-2">
                <Label for="mass_schedule_id">Preferred Mass</Label>
                <OptionSelect
                    id="mass_schedule_id"
                    v-model="form.mass_schedule_id"
                    :options="massOptions"
                    none-label="Any Mass that day"
                />
                <p
                    v-if="form.mass_date && massOptions.length === 0"
                    class="text-xs text-muted-foreground"
                >
                    There is no regular Mass on that day. The office will
                    suggest one.
                </p>
                <InputError :message="form.errors.mass_schedule_id" />
            </div>
            <div class="flex justify-end gap-2 sm:col-span-2">
                <Button
                    v-if="intentions.length"
                    variant="outline"
                    type="button"
                    @click="asking = false"
                    >Cancel</Button
                >
                <Button type="submit" :disabled="form.processing"
                    >Send to parish office</Button
                >
            </div>
        </form>

        <section v-if="intentions.length" class="flex flex-col gap-3">
            <h2 class="font-semibold">My intentions</h2>
            <article
                v-for="intention in intentions"
                :key="intention.id"
                class="flex flex-col gap-2 rounded-2xl border bg-card p-4"
            >
                <div class="flex flex-wrap items-start gap-2">
                    <p class="flex-1 font-medium">{{ intention.intention }}</p>
                    <StatusBadge :tone="massIntentionTone[intention.status]">{{
                        intention.statusLabel
                    }}</StatusBadge>
                </div>
                <p class="text-sm text-muted-foreground">
                    {{ intention.typeLabel }} · {{ when(intention) }}
                    <template v-if="intention.stipend">
                        · {{ intention.stipend }}</template
                    >
                </p>
                <p class="text-xs text-muted-foreground tabular-nums">
                    {{ intention.intentionNo }} · sent
                    {{ formatRelative(intention.createdAt) }}
                </p>
                <p
                    v-if="
                        intention.status === 'cancelled' &&
                        intention.cancelReason
                    "
                    class="rounded-lg bg-muted px-3 py-2 text-sm"
                >
                    {{ intention.cancelReason }}
                </p>
                <div v-if="intention.status === 'requested'">
                    <Button
                        size="sm"
                        variant="ghost"
                        @click="withdraw(intention)"
                        >Withdraw</Button
                    >
                </div>
            </article>
        </section>
    </div>
</template>
