<script setup lang="ts">
import { Head, Link, router, setLayoutProps, useForm } from '@inertiajs/vue3';
import {
    CalendarClock,
    Crown,
    HeartHandshake,
    Pencil,
    Plus,
    Sparkles,
    Trash2,
    UserMinus,
    UsersRound,
} from '@lucide/vue';
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import ConfirmDialog from '@/components/app/ConfirmDialog.vue';
import EmptyState from '@/components/app/EmptyState.vue';
import PageHeader from '@/components/app/PageHeader.vue';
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
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { Textarea } from '@/components/ui/textarea';
import { formatPlainDate } from '@/lib/people';
import { societyCategoryTone, yearSpan } from '@/lib/societies';
import { members as lookupMembers } from '@/routes/admin/lookup';
import { show as memberShow } from '@/routes/admin/members';
import { destroy, edit, index, show } from '@/routes/admin/societies';
import * as memberRoutes from '@/routes/admin/societies/members';
import * as officeRoutes from '@/routes/admin/societies/offices';
import * as termRoutes from '@/routes/admin/societies/terms';
import type {
    LeadershipTerm,
    MemberSummary,
    SocietyMembership,
    SocietyOffice,
    SocietyRow,
} from '@/types';

const props = defineProps<{
    society: SocietyRow & { createdAt: string | null };
    offices: SocietyOffice[];
    members: SocietyMembership[];
    formerMembers: SocietyMembership[];
    can: { update: boolean; delete: boolean; viewMembers: boolean };
}>();

setLayoutProps({
    breadcrumbs: [
        { title: 'Societies', href: index() },
        { title: props.society.name, href: show(props.society.id) },
    ],
});

const today = new Date().toISOString().slice(0, 10);
const dialogOptions = (close: () => void) => ({
    preserveScroll: true,
    onSuccess: close,
});

// Deleting the society
const deletingSociety = ref(false);
const removeSociety = () => router.delete(destroy(props.society.id).url);

// Memberships
const membershipOpen = ref(false);
const editingMembership = ref<SocietyMembership | null>(null);
const membershipForm = useForm({
    member_id: null as number | null,
    joined_on: '',
    left_on: '',
});

const openMembership = (membership: SocietyMembership | null) => {
    editingMembership.value = membership;
    membershipForm.clearErrors();
    membershipForm.defaults({
        member_id: null,
        joined_on: membership?.joinedOn ?? (membership ? '' : today),
        left_on: membership?.leftOn ?? '',
    });
    membershipForm.reset();
    membershipOpen.value = true;
};

const submitMembership = () => {
    const options = dialogOptions(() => (membershipOpen.value = false));

    if (editingMembership.value) {
        membershipForm
            .transform(({ joined_on, left_on }) => ({ joined_on, left_on }))
            .submit(
                memberRoutes.update({
                    society: props.society.id,
                    membership: editingMembership.value.id,
                }),
                options,
            );
    } else {
        membershipForm
            .transform(({ member_id, joined_on }) => ({ member_id, joined_on }))
            .submit(memberRoutes.store(props.society.id), options);
    }
};

const removingMembership = ref<SocietyMembership | null>(null);
const removeMembership = () => {
    if (removingMembership.value) {
        router.delete(
            memberRoutes.destroy({
                society: props.society.id,
                membership: removingMembership.value.id,
            }).url,
            {
                preserveScroll: true,
                onFinish: () => (removingMembership.value = null),
            },
        );
    }
};

// Offices
const officeOpen = ref(false);
const editingOffice = ref<SocietyOffice | null>(null);
const officeForm = useForm({ title: '' });
const officeError = ref<string | null>(null);

const openOffice = (office: SocietyOffice | null) => {
    editingOffice.value = office;
    officeForm.clearErrors();
    officeForm.defaults({ title: office?.title ?? '' });
    officeForm.reset();
    officeOpen.value = true;
};

const submitOffice = () => {
    const options = dialogOptions(() => (officeOpen.value = false));

    if (editingOffice.value) {
        officeForm.submit(
            officeRoutes.update({
                society: props.society.id,
                position: editingOffice.value.id,
            }),
            options,
        );
    } else {
        officeForm.submit(officeRoutes.store(props.society.id), options);
    }
};

const removingOffice = ref<SocietyOffice | null>(null);
const removeOffice = () => {
    if (removingOffice.value) {
        router.delete(
            officeRoutes.destroy({
                society: props.society.id,
                position: removingOffice.value.id,
            }).url,
            {
                preserveScroll: true,
                onSuccess: () => (officeError.value = null),
                onError: (errors) => (officeError.value = errors.position),
                onFinish: () => (removingOffice.value = null),
            },
        );
    }
};

// Leadership terms
const termOpen = ref(false);
const termOffice = ref<SocietyOffice | null>(null);
const editingTerm = ref<LeadershipTerm | null>(null);
const termForm = useForm({
    society_position_id: null as number | null,
    member_id: null as number | null,
    started_on: '',
    ended_on: '',
    elected_on: '',
    notes: '',
});

const openTerm = (office: SocietyOffice, term: LeadershipTerm | null) => {
    termOffice.value = office;
    editingTerm.value = term;
    termForm.clearErrors();
    termForm.defaults({
        society_position_id: office.id,
        member_id: term?.member.id ?? null,
        started_on: term?.startedOn ?? today,
        ended_on: term?.endedOn ?? '',
        elected_on: term?.electedOn ?? '',
        notes: term?.notes ?? '',
    });
    termForm.reset();
    termOpen.value = true;
};

const submitTerm = () => {
    const options = dialogOptions(() => (termOpen.value = false));

    if (editingTerm.value) {
        termForm
            .transform(({ society_position_id: _, ...data }) => data)
            .submit(
                termRoutes.update({
                    society: props.society.id,
                    term: editingTerm.value.id,
                }),
                options,
            );
    } else {
        termForm
            .transform((data) => data)
            .submit(termRoutes.store(props.society.id), options);
    }
};

const removingTerm = ref<LeadershipTerm | null>(null);
const removeTerm = () => {
    if (removingTerm.value) {
        router.delete(
            termRoutes.destroy({
                society: props.society.id,
                term: removingTerm.value.id,
            }).url,
            {
                preserveScroll: true,
                onFinish: () => (removingTerm.value = null),
            },
        );
    }
};

const memberLink = (member: MemberSummary) =>
    props.can.viewMembers ? memberShow(member.id) : undefined;
</script>

<template>
    <Head :title="society.name" />

    <div class="flex flex-col gap-6 p-4 md:p-6">
        <PageHeader
            :title="society.name"
            :description="society.description ?? undefined"
        >
            <template #actions>
                <Button
                    v-if="can.delete"
                    variant="ghost"
                    class="text-destructive hover:text-destructive"
                    @click="deletingSociety = true"
                >
                    <Trash2 class="size-4" /> Delete
                </Button>
                <Button v-if="can.update" variant="outline" as-child>
                    <Link :href="edit(society.id)">
                        <Pencil class="size-4" /> Edit
                    </Link>
                </Button>
            </template>
        </PageHeader>

        <div
            class="flex flex-wrap items-center gap-x-5 gap-y-2 text-sm text-muted-foreground"
        >
            <StatusBadge :tone="societyCategoryTone[society.category]">{{
                society.categoryLabel
            }}</StatusBadge>
            <StatusBadge v-if="!society.isActive">Inactive</StatusBadge>
            <span class="inline-flex items-center gap-1.5 tabular-nums">
                <UsersRound class="size-4" /> {{ society.membersCount }}
                {{ society.membersCount === 1 ? 'member' : 'members' }}
            </span>
            <span
                v-if="society.patron"
                class="inline-flex items-center gap-1.5"
            >
                <Sparkles class="size-4" /> {{ society.patron }}
            </span>
            <span
                v-if="society.meetingSchedule"
                class="inline-flex items-center gap-1.5"
            >
                <CalendarClock class="size-4" /> {{ society.meetingSchedule }}
            </span>
        </div>

        <Tabs default-value="leadership">
            <TabsList>
                <TabsTrigger value="leadership">Leadership</TabsTrigger>
                <TabsTrigger value="members">
                    Members
                    <span class="text-xs text-muted-foreground tabular-nums">{{
                        members.length
                    }}</span>
                </TabsTrigger>
                <TabsTrigger v-if="formerMembers.length" value="former">
                    Former members
                    <span class="text-xs text-muted-foreground tabular-nums">{{
                        formerMembers.length
                    }}</span>
                </TabsTrigger>
            </TabsList>

            <!-- Leadership -->
            <TabsContent value="leadership" class="flex flex-col gap-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="text-sm text-muted-foreground">
                        Who holds each office today, and everyone who held it
                        before. Appointing someone ends the previous holder's
                        term the day before.
                    </p>
                    <Button
                        v-if="can.update"
                        variant="outline"
                        size="sm"
                        @click="openOffice(null)"
                    >
                        <Plus class="size-4" /> Add office
                    </Button>
                </div>
                <InputError :message="officeError ?? undefined" />

                <EmptyState
                    v-if="offices.length === 0"
                    :icon="Crown"
                    title="No offices"
                    description="Add the society's offices, such as President and Secretary, then record who holds them."
                />

                <div class="grid gap-4 lg:grid-cols-2">
                    <section
                        v-for="office in offices"
                        :key="office.id"
                        class="flex flex-col rounded-xl border bg-card"
                    >
                        <header
                            class="flex items-center gap-2 border-b px-5 py-3"
                        >
                            <h2 class="flex-1 truncate font-semibold">
                                {{ office.title }}
                            </h2>
                            <template v-if="can.update">
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    class="size-7"
                                    :aria-label="`Rename ${office.title}`"
                                    @click="openOffice(office)"
                                >
                                    <Pencil class="size-3.5" />
                                </Button>
                                <Button
                                    v-if="office.terms.length === 0"
                                    variant="ghost"
                                    size="icon"
                                    class="size-7 text-destructive hover:text-destructive"
                                    :aria-label="`Remove ${office.title}`"
                                    @click="removingOffice = office"
                                >
                                    <Trash2 class="size-3.5" />
                                </Button>
                            </template>
                        </header>

                        <div class="flex items-center gap-3 px-5 py-4">
                            <template v-if="office.holder">
                                <MemberAvatar
                                    :name="office.holder.member.name"
                                    :photo-url="office.holder.member.photoUrl"
                                    class="size-10"
                                />
                                <div class="min-w-0 flex-1">
                                    <component
                                        :is="can.viewMembers ? Link : 'p'"
                                        :href="memberLink(office.holder.member)"
                                        class="block truncate font-medium"
                                        :class="
                                            can.viewMembers
                                                ? 'hover:underline'
                                                : ''
                                        "
                                        >{{
                                            office.holder.member.name
                                        }}</component
                                    >
                                    <p class="text-sm text-muted-foreground">
                                        Since
                                        {{
                                            formatPlainDate(
                                                office.holder.startedOn,
                                            )
                                        }}
                                        <template v-if="office.holder.endedOn">
                                            · until
                                            {{
                                                formatPlainDate(
                                                    office.holder.endedOn,
                                                )
                                            }}</template
                                        >
                                    </p>
                                </div>
                            </template>
                            <p
                                v-else
                                class="flex-1 text-sm text-muted-foreground"
                            >
                                Vacant
                            </p>
                            <Button
                                v-if="can.update"
                                size="sm"
                                variant="outline"
                                @click="openTerm(office, null)"
                            >
                                {{ office.holder ? 'Hand over' : 'Appoint' }}
                            </Button>
                        </div>

                        <ol
                            v-if="office.terms.length"
                            class="mx-5 mb-4 flex flex-col gap-2 border-t pt-3"
                        >
                            <li
                                v-for="term in office.terms"
                                :key="term.id"
                                class="group flex items-center gap-2 text-sm"
                            >
                                <span
                                    class="size-2 shrink-0 rounded-full"
                                    :class="
                                        term.isCurrent
                                            ? 'bg-primary'
                                            : 'bg-muted-foreground/40'
                                    "
                                />
                                <span class="truncate">{{
                                    term.member.name
                                }}</span>
                                <span
                                    class="ml-auto shrink-0 text-xs text-muted-foreground tabular-nums"
                                    >{{
                                        yearSpan(term.startedOn, term.endedOn)
                                    }}</span
                                >
                                <template v-if="can.update">
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        class="size-6"
                                        :aria-label="`Edit ${term.member.name}'s term`"
                                        @click="openTerm(office, term)"
                                    >
                                        <Pencil class="size-3" />
                                    </Button>
                                </template>
                            </li>
                        </ol>
                    </section>
                </div>
            </TabsContent>

            <!-- Members -->
            <TabsContent value="members" class="flex flex-col gap-4">
                <div class="flex justify-end">
                    <Button v-if="can.update" @click="openMembership(null)">
                        <Plus class="size-4" /> Add member
                    </Button>
                </div>

                <EmptyState
                    v-if="members.length === 0"
                    :icon="HeartHandshake"
                    title="No members yet"
                    description="Add the parishioners who belong to the society."
                />

                <ul v-else class="divide-y rounded-xl border bg-card">
                    <li
                        v-for="membership in members"
                        :key="membership.id"
                        class="flex items-center gap-3 px-4 py-3"
                    >
                        <MemberAvatar
                            :name="membership.member.name"
                            :photo-url="membership.member.photoUrl"
                            class="size-9"
                        />
                        <div class="min-w-0 flex-1">
                            <component
                                :is="can.viewMembers ? Link : 'p'"
                                :href="memberLink(membership.member)"
                                class="block truncate font-medium"
                                :class="
                                    can.viewMembers ? 'hover:underline' : ''
                                "
                                >{{ membership.member.name }}</component
                            >
                            <p class="text-xs text-muted-foreground">
                                {{ membership.member.memberNo }}
                                <template v-if="membership.joinedOn">
                                    · joined
                                    {{ formatPlainDate(membership.joinedOn) }}
                                </template>
                            </p>
                        </div>
                        <div class="hidden flex-wrap gap-1 sm:flex">
                            <StatusBadge
                                v-for="office in membership.offices"
                                :key="office"
                                tone="primary"
                                >{{ office }}</StatusBadge
                            >
                        </div>
                        <Button
                            v-if="can.update"
                            variant="ghost"
                            size="icon"
                            class="size-8"
                            :aria-label="`Edit ${membership.member.name}'s membership`"
                            @click="openMembership(membership)"
                        >
                            <Pencil class="size-4" />
                        </Button>
                    </li>
                </ul>
            </TabsContent>

            <!-- Former members -->
            <TabsContent value="former">
                <ul class="divide-y rounded-xl border bg-card">
                    <li
                        v-for="membership in formerMembers"
                        :key="membership.id"
                        class="flex items-center gap-3 px-4 py-3"
                    >
                        <MemberAvatar
                            :name="membership.member.name"
                            :photo-url="membership.member.photoUrl"
                            class="size-9 opacity-70"
                        />
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-medium">
                                {{ membership.member.name }}
                            </p>
                            <p class="text-xs text-muted-foreground">
                                {{
                                    yearSpan(
                                        membership.joinedOn,
                                        membership.leftOn,
                                    )
                                }}
                            </p>
                        </div>
                        <Button
                            v-if="can.update"
                            variant="ghost"
                            size="icon"
                            class="size-8"
                            :aria-label="`Edit ${membership.member.name}'s membership`"
                            @click="openMembership(membership)"
                        >
                            <Pencil class="size-4" />
                        </Button>
                    </li>
                </ul>
            </TabsContent>
        </Tabs>
    </div>

    <!-- Membership dialog -->
    <Dialog v-model:open="membershipOpen">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>{{
                    editingMembership
                        ? editingMembership.member.name
                        : 'Add a member'
                }}</DialogTitle>
                <DialogDescription>
                    {{
                        editingMembership
                            ? 'Set the day they left when they stop belonging to the society. Any office they hold ends that day.'
                            : 'Pick a parishioner from the register.'
                    }}
                </DialogDescription>
            </DialogHeader>
            <form
                id="membership-form"
                class="grid gap-4"
                @submit.prevent="submitMembership"
            >
                <div v-if="!editingMembership" class="grid gap-2">
                    <Label for="membership-member">Member</Label>
                    <RecordPicker
                        id="membership-member"
                        v-model="membershipForm.member_id"
                        :url="lookupMembers().url"
                        placeholder="Search members by name or number…"
                        :describe="(item: MemberSummary) => item.memberNo"
                    />
                    <InputError :message="membershipForm.errors.member_id" />
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="membership-joined">Joined</Label>
                        <Input
                            id="membership-joined"
                            v-model="membershipForm.joined_on"
                            type="date"
                            :max="today"
                        />
                        <InputError
                            :message="membershipForm.errors.joined_on"
                        />
                    </div>
                    <div v-if="editingMembership" class="grid gap-2">
                        <Label for="membership-left">Left</Label>
                        <Input
                            id="membership-left"
                            v-model="membershipForm.left_on"
                            type="date"
                        />
                        <InputError :message="membershipForm.errors.left_on" />
                    </div>
                </div>
            </form>
            <DialogFooter>
                <Button
                    v-if="editingMembership"
                    variant="ghost"
                    class="mr-auto text-destructive hover:text-destructive"
                    @click="
                        removingMembership = editingMembership;
                        membershipOpen = false;
                    "
                >
                    <UserMinus class="size-4" /> Remove
                </Button>
                <Button variant="outline" @click="membershipOpen = false"
                    >Cancel</Button
                >
                <Button
                    type="submit"
                    form="membership-form"
                    :disabled="membershipForm.processing"
                >
                    Save
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>

    <!-- Office dialog -->
    <Dialog v-model:open="officeOpen">
        <DialogContent class="sm:max-w-sm">
            <DialogHeader>
                <DialogTitle>{{
                    editingOffice
                        ? `Rename ${editingOffice.title}`
                        : 'Add an office'
                }}</DialogTitle>
                <DialogDescription>
                    Renaming keeps everyone who held the office in its history.
                </DialogDescription>
            </DialogHeader>
            <form
                id="office-form"
                class="grid gap-2"
                @submit.prevent="submitOffice"
            >
                <Label for="office-title">Title</Label>
                <Input
                    id="office-title"
                    v-model="officeForm.title"
                    placeholder="Welfare Officer"
                    required
                />
                <InputError :message="officeForm.errors.title" />
            </form>
            <DialogFooter>
                <Button variant="outline" @click="officeOpen = false"
                    >Cancel</Button
                >
                <Button
                    type="submit"
                    form="office-form"
                    :disabled="officeForm.processing"
                    >Save</Button
                >
            </DialogFooter>
        </DialogContent>
    </Dialog>

    <!-- Term dialog -->
    <Dialog v-model:open="termOpen">
        <DialogContent class="sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>
                    {{
                        editingTerm
                            ? `Edit term as ${termOffice?.title}`
                            : `${termOffice?.holder ? 'Hand over' : 'Appoint'} ${termOffice?.title}`
                    }}
                </DialogTitle>
                <DialogDescription>
                    {{
                        editingTerm
                            ? 'Correct the holder, dates or notes.'
                            : termOffice?.holder
                              ? `${termOffice.holder.member.name}'s term ends the day before the new one starts. To record an earlier holder, set both dates.`
                              : 'Leave the end date empty while the term runs. To record an earlier holder, set both dates.'
                    }}
                </DialogDescription>
            </DialogHeader>
            <form
                id="term-form"
                class="grid gap-4"
                @submit.prevent="submitTerm"
            >
                <div class="grid gap-2">
                    <Label for="term-member">Member</Label>
                    <RecordPicker
                        id="term-member"
                        v-model="termForm.member_id"
                        :url="lookupMembers().url"
                        :initial="editingTerm?.member ?? null"
                        placeholder="Search members by name or number…"
                        :describe="(item: MemberSummary) => item.memberNo"
                    />
                    <InputError :message="termForm.errors.member_id" />
                </div>
                <div class="grid gap-4 sm:grid-cols-3">
                    <div class="grid gap-2">
                        <Label for="term-start">Started</Label>
                        <Input
                            id="term-start"
                            v-model="termForm.started_on"
                            type="date"
                            required
                        />
                    </div>
                    <div class="grid gap-2">
                        <Label for="term-end">Ended</Label>
                        <Input
                            id="term-end"
                            v-model="termForm.ended_on"
                            type="date"
                        />
                    </div>
                    <div class="grid gap-2">
                        <Label for="term-elected">Elected</Label>
                        <Input
                            id="term-elected"
                            v-model="termForm.elected_on"
                            type="date"
                            :max="today"
                        />
                    </div>
                </div>
                <InputError
                    :message="
                        termForm.errors.started_on ??
                        termForm.errors.ended_on ??
                        termForm.errors.elected_on
                    "
                />
                <div class="grid gap-2">
                    <Label for="term-notes">Notes</Label>
                    <Textarea
                        id="term-notes"
                        v-model="termForm.notes"
                        rows="2"
                        placeholder="Elected at the AGM, acting until the next election…"
                    />
                    <InputError :message="termForm.errors.notes" />
                </div>
            </form>
            <DialogFooter>
                <Button
                    v-if="editingTerm"
                    variant="ghost"
                    class="mr-auto text-destructive hover:text-destructive"
                    @click="
                        removingTerm = editingTerm;
                        termOpen = false;
                    "
                >
                    Delete
                </Button>
                <Button variant="outline" @click="termOpen = false"
                    >Cancel</Button
                >
                <Button
                    type="submit"
                    form="term-form"
                    :disabled="termForm.processing"
                    >Save</Button
                >
            </DialogFooter>
        </DialogContent>
    </Dialog>

    <ConfirmDialog
        :open="deletingSociety"
        :title="`Delete ${society.name}?`"
        description="It disappears from the admin and the portal. The audit log keeps a record of it."
        confirm-label="Delete society"
        destructive
        @update:open="deletingSociety = $event"
        @confirm="removeSociety"
    />
    <ConfirmDialog
        :open="removingMembership !== null"
        :title="`Remove ${removingMembership?.member.name} from the society?`"
        description="Use this for a membership entered by mistake. When someone leaves, set the day they left instead, so it stays in the history."
        confirm-label="Remove"
        destructive
        @update:open="(value) => !value && (removingMembership = null)"
        @confirm="removeMembership"
    />
    <ConfirmDialog
        :open="removingOffice !== null"
        :title="`Remove the office of ${removingOffice?.title}?`"
        confirm-label="Remove office"
        destructive
        @update:open="(value) => !value && (removingOffice = null)"
        @confirm="removeOffice"
    />
    <ConfirmDialog
        :open="removingTerm !== null"
        :title="`Delete ${removingTerm?.member.name}'s term?`"
        description="It will be removed from the leadership history. Use this for a term recorded by mistake."
        confirm-label="Delete term"
        destructive
        @update:open="(value) => !value && (removingTerm = null)"
        @confirm="removeTerm"
    />
</template>
