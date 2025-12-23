<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { Separator } from '@/components/ui/separator';
import { dashboard } from '@/routes';
import { index } from '@/routes/issues';
import type { AppPageProps, BreadcrumbItem } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { Calendar, DollarSign, ExternalLink, Tag, User } from 'lucide-vue-next';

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
    github_issue_number: string;
    labels: string[] | null;
    state: string;
    github_created_at: string;
    created_at: string;
    user: {
        id: number;
        name: string;
        email: string;
    };
}

interface Props {
    issue: Issue;
    schemaOrgMetadata: string;
}

const props = defineProps<Props>();

const page = usePage<AppPageProps>();
const auth = page.props.auth;

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: dashboard().url,
    },
    {
        title: 'Issues',
        href: index().url,
    },
    {
        title: props.issue.title,
        href: window.location.pathname,
    },
];

const formatCurrency = (cents: number) => {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD',
    }).format(cents / 100);
};

const formatDate = (dateString: string) => {
    return new Intl.DateTimeFormat('en-US', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
    }).format(new Date(dateString));
};
</script>

<template>
    <Head :title="issue.title" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 overflow-x-auto p-4">
            <!-- Header -->
            <div class="flex items-start justify-between gap-4">
                <div class="flex-1 space-y-2">
                    <div class="flex items-center gap-2">
                        <Badge variant="outline">
                            {{ issue.repository_full_name }}
                        </Badge>
                        <Badge variant="outline">
                            #{{ issue.github_issue_number }}
                        </Badge>
                        <Badge :variant="issue.state === 'open' ? 'default' : 'secondary'">
                            {{ issue.state }}
                        </Badge>
                    </div>
                    <h1 class="text-3xl font-bold tracking-tight">
                        {{ issue.title }}
                    </h1>
                </div>

                <Card class="min-w-[200px]">
                    <CardHeader class="pb-3">
                        <CardTitle class="text-sm font-medium">Bounty Amount</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div class="flex items-center gap-2">
                            <DollarSign class="h-5 w-5 text-green-600 dark:text-green-400" />
                            <span class="text-2xl font-bold">
                                {{ formatCurrency(issue.bounty_amount_cents) }}
                            </span>
                        </div>
                    </CardContent>
                </Card>
            </div>

            <!-- Main Content -->
            <div class="grid gap-6 lg:grid-cols-3">
                <!-- Issue Details -->
                <div class="lg:col-span-2 space-y-6">
                    <Card>
                        <CardHeader>
                            <CardTitle>Description</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <div v-if="issue.body" class="prose dark:prose-invert max-w-none">
                                <p class="whitespace-pre-wrap">{{ issue.body }}</p>
                            </div>
                            <p v-else class="text-muted-foreground">No description provided.</p>
                        </CardContent>
                    </Card>

                    <!-- Labels -->
                    <Card v-if="issue.labels && issue.labels.length > 0">
                        <CardHeader>
                            <CardTitle>Labels</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <div class="flex flex-wrap gap-2">
                                <Badge
                                    v-for="label in issue.labels"
                                    :key="label"
                                    variant="outline"
                                >
                                    <Tag class="mr-1 h-3 w-3" />
                                    {{ label }}
                                </Badge>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Actions -->
                    <div class="flex gap-3">
                        <Button as-child size="lg">
                            <a :href="issue.github_url" target="_blank" rel="noopener noreferrer">
                                <ExternalLink class="mr-2 h-4 w-4" />
                                View on GitHub
                            </a>
                        </Button>
                        <Button variant="outline" size="lg" v-if="auth.user">
                            Claim Bounty
                        </Button>
                    </div>
                </div>

                <!-- Sidebar -->
                <div class="space-y-6">
                    <!-- Bounty Creator -->
                    <Card>
                        <CardHeader>
                            <CardTitle class="text-base">Bounty Creator</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <div class="flex items-center gap-3">
                                <div class="flex h-10 w-10 items-center justify-center rounded-full bg-primary/10">
                                    <User class="h-5 w-5" />
                                </div>
                                <div>
                                    <p class="font-medium">{{ issue.user.name }}</p>
                                    <p class="text-sm text-muted-foreground">{{ issue.user.email }}</p>
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Issue Author -->
                    <Card v-if="issue.github_user_login">
                        <CardHeader>
                            <CardTitle class="text-base">Issue Author</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <div class="flex items-center gap-3">
                                <div class="flex h-10 w-10 items-center justify-center rounded-full bg-secondary">
                                    <User class="h-5 w-5" />
                                </div>
                                <div>
                                    <p class="font-medium">@{{ issue.github_user_login }}</p>
                                    <p class="text-sm text-muted-foreground">GitHub User</p>
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Dates -->
                    <Card>
                        <CardHeader>
                            <CardTitle class="text-base">Timeline</CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-3">
                            <div class="flex items-start gap-2">
                                <Calendar class="mt-0.5 h-4 w-4 text-muted-foreground" />
                                <div class="text-sm">
                                    <p class="font-medium">Created on GitHub</p>
                                    <p class="text-muted-foreground">
                                        {{ formatDate(issue.github_created_at) }}
                                    </p>
                                </div>
                            </div>
                            <Separator />
                            <div class="flex items-start gap-2">
                                <Calendar class="mt-0.5 h-4 w-4 text-muted-foreground" />
                                <div class="text-sm">
                                    <p class="font-medium">Bounty Added</p>
                                    <p class="text-muted-foreground">
                                        {{ formatDate(issue.created_at) }}
                                    </p>
                                </div>
                            </div>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
