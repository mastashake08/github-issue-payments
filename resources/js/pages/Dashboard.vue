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
import { Github, DollarSign, Package, Plus, Search, TrendingUp, Users, Wallet } from 'lucide-vue-next';
import { ref, computed } from 'vue';
import { Spinner } from '@/components/ui/spinner';
import { Input } from '@/components/ui/input';

interface BountyStats {
    total_bounties: number;
    open_bounties: number;
    total_value: number;
    my_bounties: number;
}

interface BountyItem {
    id: number;
    title: string;
    repository: string;
    amount_cents: number;
    amount_dollars: string;
    created_at: string;
    creator: {
        name: string;
        github_username: string | null;
    };
    labels: string[];
    github_url: string;
}

interface DashboardProps extends AppPageProps {
    stats: BountyStats;
    recentBounties: BountyItem[];
}

const page = usePage<DashboardProps>();
const user = page.props.auth.user;
const stats = page.props.stats;
const recentBounties = page.props.recentBounties;

const searchQuery = ref('');
const sortBy = ref<'newest' | 'amount' | 'title'>('newest');

const filteredBounties = computed(() => {
    let bounties = [...recentBounties];
    
    // Filter by search query
    if (searchQuery.value) {
        const query = searchQuery.value.toLowerCase();
        bounties = bounties.filter(bounty => 
            bounty.title.toLowerCase().includes(query) ||
            bounty.repository.toLowerCase().includes(query) ||
            bounty.labels.some(label => label.toLowerCase().includes(query))
        );
    }
    
    // Sort
    if (sortBy.value === 'amount') {
        bounties.sort((a, b) => b.amount_cents - a.amount_cents);
    } else if (sortBy.value === 'title') {
        bounties.sort((a, b) => a.title.localeCompare(b.title));
    }
    // 'newest' is already the default order
    
    return bounties;
});

const formatCurrency = (cents: number) => {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD',
    }).format(cents / 100);
};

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

            <!-- Statistics Cards -->
            <div class="grid gap-4 md:grid-cols-3">
                <Card>
                    <CardHeader class="flex flex-row items-center justify-between pb-2">
                        <CardTitle class="text-sm font-medium">Total Bounties</CardTitle>
                        <TrendingUp class="h-4 w-4 text-muted-foreground" />
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold">{{ stats.open_bounties }}</div>
                        <p class="text-xs text-muted-foreground">
                            {{ stats.total_bounties }} total bounties created
                        </p>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader class="flex flex-row items-center justify-between pb-2">
                        <CardTitle class="text-sm font-medium">Total Value</CardTitle>
                        <Wallet class="h-4 w-4 text-muted-foreground" />
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold text-green-500">
                            {{ formatCurrency(stats.total_value) }}
                        </div>
                        <p class="text-xs text-muted-foreground">
                            Available bounty rewards
                        </p>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader class="flex flex-row items-center justify-between pb-2">
                        <CardTitle class="text-sm font-medium">My Bounties</CardTitle>
                        <Users class="h-4 w-4 text-muted-foreground" />
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold">{{ stats.my_bounties }}</div>
                        <p class="text-xs text-muted-foreground">
                            Bounties you've created
                        </p>
                    </CardContent>
                </Card>
            </div>

            <!-- Bounty Browser -->
            <Card>
                <CardHeader>
                    <div class="flex items-center justify-between">
                        <div>
                            <CardTitle>Open Bounties</CardTitle>
                            <CardDescription>
                                Browse and search available bounties
                            </CardDescription>
                        </div>
                        <Button as-child variant="outline" size="sm">
                            <Link :href="issuesIndex().url">
                                View All
                            </Link>
                        </Button>
                    </div>

                    <!-- Search and Sort Controls -->
                    <div class="flex gap-4 pt-4">
                        <div class="relative flex-1">
                            <Search class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                            <Input
                                v-model="searchQuery"
                                placeholder="Search bounties, repositories, or labels..."
                                class="pl-10"
                            />
                        </div>
                        <select
                            v-model="sortBy"
                            class="flex h-10 rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <option value="newest">Newest First</option>
                            <option value="amount">Highest Amount</option>
                            <option value="title">Alphabetical</option>
                        </select>
                    </div>
                </CardHeader>
                <CardContent>
                    <div v-if="filteredBounties.length === 0" class="py-8 text-center text-muted-foreground">
                        <p v-if="searchQuery">No bounties found matching your search.</p>
                        <p v-else>No open bounties available yet.</p>
                    </div>

                    <div v-else class="space-y-4">
                        <div
                            v-for="bounty in filteredBounties"
                            :key="bounty.id"
                            class="flex items-start justify-between border-b pb-4 last:border-0"
                        >
                            <div class="flex-1">
                                <div class="flex items-start gap-2">
                                    <a
                                        :href="bounty.github_url"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="font-semibold hover:underline"
                                    >
                                        {{ bounty.title }}
                                    </a>
                                </div>
                                <div class="mt-1 flex items-center gap-2 text-sm text-muted-foreground">
                                    <span>{{ bounty.repository }}</span>
                                    <span>•</span>
                                    <span>{{ bounty.created_at }}</span>
                                    <span>•</span>
                                    <span>by {{ bounty.creator.github_username || bounty.creator.name }}</span>
                                </div>
                                <div v-if="bounty.labels.length > 0" class="mt-2 flex flex-wrap gap-1">
                                    <Badge
                                        v-for="label in bounty.labels"
                                        :key="label"
                                        variant="secondary"
                                        class="text-xs"
                                    >
                                        {{ label }}
                                    </Badge>
                                </div>
                            </div>
                            <div class="ml-4 flex flex-col items-end">
                                <div class="text-lg font-bold text-green-500">
                                    ${{ bounty.amount_dollars }}
                                </div>
                                <Button as-child size="sm" variant="outline" class="mt-2">
                                    <Link :href="`/bounties/${bounty.id}`">
                                        View Details
                                    </Link>
                                </Button>
                            </div>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>
