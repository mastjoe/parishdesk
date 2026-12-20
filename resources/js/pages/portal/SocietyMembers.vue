<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, UserMinus, UserPlus, UsersRound } from '@lucide/vue';
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import EmptyState from '@/components/app/EmptyState.vue';
import RecordPicker from '@/components/app/RecordPicker.vue';
import StatusBadge from '@/components/app/StatusBadge.vue';
import MemberAvatar from '@/components/people/MemberAvatar.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatPlainDate } from '@/lib/people';
import { candidates, index } from '@/routes/portal/societies';
import * as memberRoutes from '@/routes/portal/societies/members';
import type { SocietyMembership, SocietyRow } from '@/types';

/** A parishioner the leader can add, as the candidates search returns them. */
type Candidate = { id: number; name: string; memberNo: string };

const props = defineProps<{
    society: SocietyRow;
    members: SocietyMembership[];
}>();

const today = new Date().toISOString().slice(0, 10);

const adding = ref(false);
const addForm = useForm({ member_id: null as number | null, joined_on: today });

const openAdd = () => {
    addForm.reset();
    addForm.clearErrors();
    adding.value = true;
};

const submitAdd = () =>
    addForm.submit(memberRoutes.store(props.society.id), {
        preserveScroll: true,
        onSuccess: () => (adding.value = false),
    });

const leaving = ref<SocietyMembership | null>(null);
const leaveForm = useForm({ joined_on: '' as string | null, left_on: today });

const openLeave = (membership: SocietyMembership) => {
    leaveForm.clearErrors();
    leaveForm.defaults({ joined_on: membership.joinedOn, left_on: today });
    leaveForm.reset();
    leaving.value = membership;
};

const submitLeave = () => {
    if (leaving.value) {
        leaveForm.submit(
            memberRoutes.update({
                society: props.society.id,
                membership: leaving.value.id,
            }),
            {
                preserveScroll: true,
                onSuccess: () => (leaving.value = null),
            },
        );
    }
};
</script>

<template>
    <Head :title="society.name" />

    <div class="flex flex-col gap-6">
        <Link
            :href="index()"
            class="inline-flex w-fit items-center gap-1.5 text-sm text-muted-foreground hover:text-foreground"
        >
            <ArrowLeft class="size-4" /> My societies
        </Link>

        <section
            class="relative overflow-hidden rounded-2xl bg-primary p-6 text-primary-foreground"
        >
            <div
                class="pointer-events-none absolute -top-12 -right-12 size-44 rounded-full bg-primary-foreground/10"
            />
            <UsersRound class="size-6 opacity-80" />
            <h1 class="mt-3 text-2xl font-semibold tracking-tight">
                {{ society.name }}
            </h1>
            <p class="mt-1 text-sm opacity-80">
                {{ society.membersCount }}
                {{ society.membersCount === 1 ? 'member' : 'members' }} · as a
                leader you keep this list up to date
            </p>
        </section>

        <div class="flex justify-end">
            <Button @click="openAdd">
                <UserPlus class="size-4" /> Add member
            </Button>
        </div>

        <ul v-if="members.length" class="divide-y rounded-2xl border bg-card">
            <li
                v-for="membership in members"
                :key="membership.id"
                class="flex items-center gap-3 px-4 py-3"
            >
                <MemberAvatar
                    :name="membership.member.name"
                    :photo-url="membership.member.photoUrl"
                    class="size-10"
                />
                <div class="min-w-0 flex-1">
                    <p class="truncate font-medium">
                        {{ membership.member.name }}
                    </p>
                    <p class="text-xs text-muted-foreground">
                        <template v-if="membership.joinedOn"
                            >Since
                            {{ formatPlainDate(membership.joinedOn) }}</template
                        >
                        <template v-else>{{
                            membership.member.memberNo
                        }}</template>
                    </p>
                </div>
                <StatusBadge
                    v-for="office in membership.offices"
                    :key="office"
                    tone="primary"
                    class="hidden sm:inline-flex"
                    >{{ office }}</StatusBadge
                >
                <Button
                    v-if="membership.offices.length === 0"
                    variant="ghost"
                    size="icon"
                    class="size-8 text-muted-foreground"
                    :aria-label="`${membership.member.name} has left`"
                    @click="openLeave(membership)"
                >
                    <UserMinus class="size-4" />
                </Button>
            </li>
        </ul>

        <EmptyState
            v-else
            :icon="UsersRound"
            title="No members listed"
            description="Add the parishioners who belong to the society."
            class="bg-card"
        />

        <p class="text-center text-sm text-muted-foreground">
            Changes to the society's officers are made by the parish office.
        </p>
    </div>

    <Dialog v-model:open="adding">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>Add a member</DialogTitle>
                <DialogDescription>
                    Search the parish register by name or member number.
                </DialogDescription>
            </DialogHeader>
            <form id="add-form" class="grid gap-4" @submit.prevent="submitAdd">
                <div class="grid gap-2">
                    <Label for="add-member">Parishioner</Label>
                    <RecordPicker
                        id="add-member"
                        v-model="addForm.member_id"
                        :url="candidates(society.id).url"
                        placeholder="Search by name…"
                        :describe="(item: Candidate) => item.memberNo"
                    />
                    <InputError :message="addForm.errors.member_id" />
                </div>
                <div class="grid gap-2">
                    <Label for="add-joined">Joined</Label>
                    <Input
                        id="add-joined"
                        v-model="addForm.joined_on"
                        type="date"
                        :max="today"
                    />
                    <InputError :message="addForm.errors.joined_on" />
                </div>
            </form>
            <DialogFooter>
                <Button variant="outline" @click="adding = false"
                    >Cancel</Button
                >
                <Button
                    type="submit"
                    form="add-form"
                    :disabled="addForm.processing || !addForm.member_id"
                    >Add</Button
                >
            </DialogFooter>
        </DialogContent>
    </Dialog>

    <Dialog
        :open="leaving !== null"
        @update:open="(value) => !value && (leaving = null)"
    >
        <DialogContent class="sm:max-w-sm">
            <DialogHeader>
                <DialogTitle>Has {{ leaving?.member.name }} left?</DialogTitle>
                <DialogDescription>
                    They stay in the society's history, as a former member.
                </DialogDescription>
            </DialogHeader>
            <form
                id="leave-form"
                class="grid gap-2"
                @submit.prevent="submitLeave"
            >
                <Label for="leave-date">Left on</Label>
                <Input
                    id="leave-date"
                    v-model="leaveForm.left_on"
                    type="date"
                    required
                />
                <InputError
                    :message="
                        leaveForm.errors.left_on ?? leaveForm.errors.joined_on
                    "
                />
            </form>
            <DialogFooter>
                <Button variant="outline" @click="leaving = null"
                    >Cancel</Button
                >
                <Button
                    type="submit"
                    form="leave-form"
                    :disabled="leaveForm.processing"
                    >Record</Button
                >
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
