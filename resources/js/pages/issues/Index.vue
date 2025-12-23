<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { dashboard } from '@/routes';
import { show } from '@/routes/issues';
import type { AppPageProps, BreadcrumbItem } from '@/types';
import { Head, Link } from '@inertiajs/vue3';
import { DollarSign, ExternalLink, Tag } from 'lucide-vue-next';

interface Issue {
    id: number;
    title: string;
    body: string | null;
    bounty_amount_cents: number;
    bounty_amount_dollars: number;
    github_repo_owner: string;
    github_repo_name: string;
    repository_full_name: string;
    github_url: string;
    github_user_login: string | null;
    labels: string[] | null;
    state: string;
    created_at: string;
    user: {
        id: number;
        name: string;
    };
}

interface Props extends AppPageProps {
    issues: Issue[];
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: dashboard().url,
    },
    {
        title: 'Issues',
        href: show().url,
    },
];

const formatCurrency = (cents: number) => {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD',
    }).format(cents / 100);
};
</script>

<template>
    <Head title="Browse Issues" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 overflow-x-auto p-4">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold tracking-tight">Issues with Bounties</h1>
                    <p class="text-muted-foreground">
                        Browse open issues with active bounties from developers around the world
                    </p>
                </div>
                <Button v-if="auth.user" as-child>
                    <Link href="/issues/create">Create Issue Bounty</Link>
                </Button>
            </div>

            <div v-if="issues.length === 0" class="flex flex-col items-center justify-center py-12">
                <p class="text-muted-foreground">No issues with bounties found.</p>
            </div>

            <div v-else class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                <Card v-for="issue in issues" :key="issue.id" class="flex flex-col">
                    <CardHeader>
                        <div class="flex items-start justify-between gap-2">
                            <CardTitle class="line-clamp-2 text-lg">
                                {{ issue.title }}
                            </CardTitle>
                            <Badge variant="secondary" class="shrink-0">
                                <DollarSign class="mr-1 h-3 w-3" />
                                {{ formatCurrency(issue.bounty_amount_cents) }}
                            </Badge>
                        </div>
                        <CardDescription>
                            {{ issue.repository_full_name }}
                        </CardDescription>
                    </CardHeader>
                    <CardContent class="flex flex-1 flex-col gap-4">
                        <p v-if="issue.body" class="line-clamp-3 text-sm text-muted-foreground">
                            {{ issue.body }}
                        </p>

                        <div v-if="issue.labels && issue.labels.length > 0" class="flex flex-wrap gap-2">
                            <Badge
                                v-for="label in issue.labels.slice(0, 3)"
                                :key="label"
                                variant="outline"
                                class="text-xs"
                            >
                                <Tag class="mr-1 h-3 w-3" />
                                {{ label }}
                            </Badge>
                        </div>

                        <div class="mt-auto flex items-center justify-between pt-4">
                            <span class="text-sm text-muted-foreground">
                                by {{ issue.user.name }}
                            </span>
                            <div class="flex gap-2">
                                <Button as-child variant="outline" size="sm">
                                    <a :href="issue.github_url" target="_blank" rel="noopener noreferrer">
                                        <ExternalLink class="mr-2 h-4 w-4" />
                                        GitHub
                                    </a>
                                </Button>
                                <Button as-child size="sm">
                                    <Link :href="show(issue.id).url">View Details</Link>
                                </Button>
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </div>
    </AppLayout>
</template>
