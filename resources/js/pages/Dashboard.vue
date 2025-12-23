<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { dashboard } from '@/routes';
import { redirect as githubRedirect } from '@/routes/github';
import { index as issuesIndex } from '@/routes/issues';
import type { AppPageProps, BreadcrumbItem } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { Github, DollarSign, Package, Plus } from 'lucide-vue-next';
import PlaceholderPattern from '../components/PlaceholderPattern.vue';
import { ref } from 'vue';
import { Spinner } from '@/components/ui/spinner';

const page = usePage<AppPageProps>();
const user = page.props.auth.user;

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: dashboard().url,
    },
];

const githubLoading = ref(false);

const handleGitHubConnect = async () => {
    githubLoading.value = true;
    try {
        const response = await fetch(githubRedirect().url);
        const data = await response.json();
        window.location.href = data.url;
    } catch (error) {
        console.error('Failed to get GitHub auth URL:', error);
        githubLoading.value = false;
    }
};
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div
            class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4"
        >
            <div class="mb-2">
                <h1 class="text-3xl font-bold tracking-tight">Dashboard</h1>
                <p class="text-muted-foreground">
                    Welcome back, {{ user.name }}!
                </p>
            </div>

            <!-- GitHub Connection Card -->
            <Card v-if="!user.github_id" class="border-2 border-dashed">
                <CardHeader>
                    <div class="flex items-start justify-between">
                        <div class="flex items-center gap-3">
                            <div class="flex h-12 w-12 items-center justify-center rounded-lg bg-primary/10">
                                <Github class="h-6 w-6" />
                            </div>
                            <div>
                                <CardTitle>Connect GitHub Account</CardTitle>
                                <CardDescription>
                                    Import issues and add bounties to your repositories
                                </CardDescription>
                            </div>
                        </div>
                        <Badge variant="secondary">Not Connected</Badge>
                    </div>
                </CardHeader>
                <CardContent>
                    <p class="mb-4 text-sm text-muted-foreground">
                        Connect your GitHub account to start importing issues, managing bounties, and getting paid for solving problems.
                    </p>
                    <Button 
                        @click="handleGitHubConnect"
                        :disabled="githubLoading"
                    >
                        <Spinner v-if="githubLoading" class="mr-2 h-4 w-4" />
                        <Github v-else class="mr-2 h-4 w-4" />
                        Connect GitHub
                    </Button>
                </CardContent>
            </Card>

            <!-- GitHub Connected Card -->
            <Card v-else class="border-green-500/50 bg-green-500/5">
                <CardHeader>
                    <div class="flex items-start justify-between">
                        <div class="flex items-center gap-3">
                            <div class="flex h-12 w-12 items-center justify-center rounded-lg bg-green-500/10">
                                <Github class="h-6 w-6 text-green-600 dark:text-green-400" />
                            </div>
                            <div>
                                <CardTitle>GitHub Connected</CardTitle>
                                <CardDescription>
                                    @{{ user.github_username }}
                                </CardDescription>
                            </div>
                        </div>
                        <Badge variant="default" class="bg-green-600">Connected</Badge>
                    </div>
                </CardHeader>
                <CardContent class="flex gap-2">
                    <Button as-child>
                        <Link href="/github/issues/create">
                            <Plus class="mr-2 h-4 w-4" />
                            Create Issue
                        </Link>
                    </Button>
                    <Button as-child variant="outline">
                        <Link href="/github/import">
                            <Package class="mr-2 h-4 w-4" />
                            Import Issues
                        </Link>
                    </Button>
                    <Button as-child variant="outline">
                        <Link :href="issuesIndex().url">
                            <DollarSign class="mr-2 h-4 w-4" />
                            Browse Bounties
                        </Link>
                    </Button>
                </CardContent>
            </Card>

            <div class="grid auto-rows-min gap-4 md:grid-cols-3">
                <div
                    class="relative aspect-video overflow-hidden rounded-xl border border-sidebar-border/70 dark:border-sidebar-border"
                >
                    <PlaceholderPattern />
                </div>
                <div
                    class="relative aspect-video overflow-hidden rounded-xl border border-sidebar-border/70 dark:border-sidebar-border"
                >
                    <PlaceholderPattern />
                </div>
                <div
                    class="relative aspect-video overflow-hidden rounded-xl border border-sidebar-border/70 dark:border-sidebar-border"
                >
                    <PlaceholderPattern />
                </div>
            </div>
            <div
                class="relative min-h-[100vh] flex-1 rounded-xl border border-sidebar-border/70 md:min-h-min dark:border-sidebar-border"
            >
                <PlaceholderPattern />
            </div>
        </div>
    </AppLayout>
</template>
