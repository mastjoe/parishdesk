<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { HeartHandshake, Plus, UsersRound } from '@lucide/vue';
import { computed, ref } from 'vue';
import EmptyState from '@/components/app/EmptyState.vue';
import OptionSelect from '@/components/app/OptionSelect.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import SearchInput from '@/components/app/SearchInput.vue';
import StatusBadge from '@/components/app/StatusBadge.vue';
import MemberAvatar from '@/components/people/MemberAvatar.vue';
import { Button } from '@/components/ui/button';
import { societyCategoryTone } from '@/lib/societies';
import { create, index, show } from '@/routes/admin/societies';
import type { Option, SocietyRow } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Societies', href: index() }],
    },
});

const props = defineProps<{
    societies: SocietyRow[];
    categories: Option[];
    can: { create: boolean };
}>();

// Societies are few and all loaded at once, so they are filtered in place.
const search = ref('');
const category = ref<string | null>(null);

const filtered = computed(() => {
    const words = search.value.toLowerCase().split(/\s+/).filter(Boolean);

    return props.societies.filter((society) => {
        if (category.value && society.category !== category.value) {
            return false;
        }

        const haystack = [
            society.name,
            society.categoryLabel,
            society.patron,
            ...society.leaders.map((leader) => leader.member.name),
        ]
            .join(' ')
            .toLowerCase();

        return words.every((word) => haystack.includes(word));
    });
});
</script>

<template>
    <Head title="Societies" />

    <div class="flex flex-col gap-6 p-4 md:p-6">
        <PageHeader
            title="Societies"
            description="Pious societies, choirs, councils and committees, their members and their leaders."
        >
            <template #actions>
                <Button v-if="can.create" as-child>
                    <Link :href="create()">
                        <Plus class="size-4" /> New society
                    </Link>
                </Button>
            </template>
        </PageHeader>

        <EmptyState
            v-if="societies.length === 0"
            :icon="HeartHandshake"
            title="No societies yet"
            description="Add the parish societies, choirs and councils to keep their members and the history of their leaders."
        />

        <template v-else>
            <div class="flex flex-col gap-3 sm:flex-row">
                <SearchInput
                    v-model="search"
                    class="flex-1"
                    placeholder="Search by name, patron or leader…"
                />
                <OptionSelect
                    v-model="category"
                    :options="categories"
                    none-label="All categories"
                    placeholder="All categories"
                    class="sm:w-56"
                />
            </div>

            <div
                v-if="filtered.length"
                class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3"
            >
                <Link
                    v-for="society in filtered"
                    :key="society.id"
                    :href="show(society.id)"
                    class="group flex flex-col gap-4 rounded-xl border bg-card p-5 transition-shadow hover:shadow-md"
                    :class="society.isActive ? '' : 'opacity-70'"
                >
                    <div class="flex items-start gap-3">
                        <span
                            class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary"
                        >
                            <HeartHandshake class="size-5" />
                        </span>
                        <div class="min-w-0 flex-1 space-y-1">
                            <p
                                class="truncate font-semibold group-hover:underline"
                            >
                                {{ society.name }}
                            </p>
                            <div class="flex flex-wrap gap-1">
                                <StatusBadge
                                    :tone="
                                        societyCategoryTone[society.category]
                                    "
                                    >{{ society.categoryLabel }}</StatusBadge
                                >
                                <StatusBadge v-if="!society.isActive"
                                    >Inactive</StatusBadge
                                >
                            </div>
                        </div>
                    </div>

                    <ul
                        v-if="society.leaders.length"
                        class="flex flex-col gap-2"
                    >
                        <li
                            v-for="leader in society.leaders.slice(0, 3)"
                            :key="leader.office"
                            class="flex items-center gap-2 text-sm"
                        >
                            <MemberAvatar
                                :name="leader.member.name"
                                :photo-url="leader.member.photoUrl"
                                class="size-6"
                            />
                            <span class="truncate">{{
                                leader.member.name
                            }}</span>
                            <span
                                class="ml-auto shrink-0 text-xs text-muted-foreground"
                                >{{ leader.office }}</span
                            >
                        </li>
                    </ul>
                    <p v-else class="text-sm text-muted-foreground">
                        No officers recorded
                    </p>

                    <p
                        class="mt-auto flex items-center gap-1.5 border-t pt-3 text-sm text-muted-foreground tabular-nums"
                    >
                        <UsersRound class="size-4" />
                        {{ society.membersCount }}
                        {{ society.membersCount === 1 ? 'member' : 'members' }}
                    </p>
                </Link>
            </div>

            <p v-else class="py-10 text-center text-sm text-muted-foreground">
                No societies match your search.
            </p>
        </template>
    </div>
</template>
