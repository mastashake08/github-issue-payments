<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { dashboard } from '@/routes';
import { redirect as githubRedirect } from '@/routes/github';
import type { AppPageProps, BreadcrumbItem } from '@/types';
import { Head, router, Link } from '@inertiajs/vue3';
import { Github, ExternalLink, DollarSign } from 'lucide-vue-next';
import { ref, watch } from 'vue';
import { Spinner } from '@/components/ui/spinner';

interface GitHubIssue {
    number: number;
    title: string;
    state: string;
    html_url: string;
}

interface Repository {
    id: number;
    name: string;
    full_name: string;
    description: string | null;
    html_url: string;
    open_issues_count: number;
}

interface Props {
    repositories: Repository[];
    hasGithubAccount: boolean;
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: dashboard().url,
    },
    {
        title: 'Import from GitHub',
        href: window.location.pathname,
    },
];

const selectedRepo = ref<string>('');
const bountyAmount = ref<string>('');
const issueNumber = ref<string>('');
const githubLoading = ref(false);
const issues = ref<GitHubIssue[]>([]);
const loadingIssues = ref(false);

// Fetch issues when repository changes
watch(selectedRepo, async (newRepo) => {
    if (!newRepo) {
        issues.value = [];
        issueNumber.value = '';
        return;
    }
    
    loadingIssues.value = true;
    issueNumber.value = '';
    
    try {
        const [owner, repo] = newRepo.split('/');
        
        // Get CSRF token from meta tag or cookie
        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ||
                     document.cookie.split('; ').find(row => row.startsWith('XSRF-TOKEN='))?.split('=')[1];
        
        const response = await fetch('/github/import/fetch-issues', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': token || '',
            },
            body: JSON.stringify({ owner, repo }),
        });
        
        const data = await response.json();
        issues.value = data.issues || [];
    } catch (error) {
        console.error('Failed to fetch issues:', error);
        issues.value = [];
    } finally {
        loadingIssues.value = false;
    }
});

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

const formatCurrency = (cents: number) => {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD',
    }).format(cents / 100);
};

const importIssue = () => {
    if (!selectedRepo.value || !issueNumber.value || !bountyAmount.value) {
        return;
    }

    const [owner, repo] = selectedRepo.value.split('/');

    router.post('/github/import/issue', {
        github_repo_owner: owner,
        github_repo_name: repo,
        github_issue_number: issueNumber.value,
        bounty_amount_cents: parseInt(bountyAmount.value) * 100,
    });
};
</script>

<template>
    <Head title="Import from GitHub" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 overflow-x-auto p-4">
            <div>
                <h1 class="text-3xl font-bold tracking-tight">Import Issues from GitHub</h1>
                <p class="text-muted-foreground">
                    Connect your GitHub account and import issues to add bounties
                </p>
            </div>

            <!-- GitHub Connection Status -->
            <Alert v-if="!hasGithubAccount" variant="default">
                <Github class="h-4 w-4" />
                <AlertDescription class="flex items-center justify-between">
                    <span>Connect your GitHub account to import issues from your repositories.</span>
                    <Button 
                        size="sm" 
                        class="ml-4"
                        @click="handleGitHubConnect"
                        :disabled="githubLoading"
                    >
                        <Spinner v-if="githubLoading" class="mr-2 h-4 w-4" />
                        <Github v-else class="mr-2 h-4 w-4" />
                        Connect GitHub
                    </Button>
                </AlertDescription>
            </Alert>

            <Alert v-else variant="default">
                <Github class="h-4 w-4" />
                <AlertDescription>
                    GitHub account connected successfully! You can now import issues.
                </AlertDescription>
            </Alert>

            <!-- Import Form -->
            <Card v-if="hasGithubAccount">
                <CardHeader>
                    <CardTitle>Import Issue with Bounty</CardTitle>
                    <CardDescription>
                        Select a repository and issue number to add a bounty
                    </CardDescription>
                </CardHeader>
                <CardContent class="space-y-4">
                    <div class="space-y-2">
                        <Label for="repository">Repository</Label>
                        <select
                            id="repository"
                            v-model="selectedRepo"
                            class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background file:border-0 file:bg-transparent file:text-sm file:font-medium placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <option value="">Select a repository</option>
                            <option
                                v-for="repo in repositories"
                                :key="repo.id"
                                :value="repo.full_name"
                            >
                                {{ repo.full_name }} ({{ repo.open_issues_count }} open issues)
                            </option>
                        </select>
                    </div>

                    <div class="space-y-2">
                        <Label for="issue-number">Issue</Label>
                        <Select v-model="issueNumber" :disabled="!selectedRepo || loadingIssues || issues.length === 0">
                            <SelectTrigger>
                                <SelectValue 
                                    :placeholder="loadingIssues ? 'Loading issues...' : issues.length === 0 ? 'No open issues found' : 'Select an issue'" 
                                />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="issue in issues"
                                    :key="issue.number"
                                    :value="String(issue.number)"
                                >
                                    #{{ issue.number }} - {{ issue.title }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <div class="space-y-2">
                        <Label for="bounty-amount">Bounty Amount (USD)</Label>
                        <div class="flex items-center gap-2">
                            <DollarSign class="h-5 w-5 text-muted-foreground" />
                            <Input
                                id="bounty-amount"
                                v-model="bountyAmount"
                                type="number"
                                step="10"
                                min="0"
                                placeholder="e.g., 100"
                            />
                        </div>
                        <p class="text-sm text-muted-foreground">
                            Minimum: $0 (no bounty)
                        </p>
                    </div>

                    <Button
                        @click="importIssue"
                        :disabled="!selectedRepo || !issueNumber || !bountyAmount"
                        class="w-full"
                    >
                        Import Issue
                    </Button>
                </CardContent>
            </Card>

            <!-- Repositories List -->
            <div v-if="hasGithubAccount && repositories.length > 0">
                <h2 class="mb-4 text-2xl font-bold">Your Repositories</h2>
                <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                    <Card v-for="repo in repositories" :key="repo.id">
                        <CardHeader>
                            <CardTitle class="text-base">{{ repo.name }}</CardTitle>
                            <CardDescription class="line-clamp-2">
                                {{ repo.description || 'No description' }}
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <div class="flex items-center justify-between">
                                <span class="text-sm text-muted-foreground">
                                    {{ repo.open_issues_count }} open issues
                                </span>
                                <Button as-child variant="outline" size="sm">
                                    <a :href="repo.html_url" target="_blank" rel="noopener noreferrer">
                                        <ExternalLink class="h-4 w-4" />
                                    </a>
                                </Button>
                            </div>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
