<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { Badge } from '@/components/ui/badge';
import { dashboard } from '@/routes';
import { redirect as githubRedirect } from '@/routes/github';
import type { BreadcrumbItem } from '@/types';
import { Head, router } from '@inertiajs/vue3';
import { Github, Plus, X, DollarSign } from 'lucide-vue-next';
import { ref, watch } from 'vue';
import { Spinner } from '@/components/ui/spinner';

interface Repository {
    id: number;
    name: string;
    full_name: string;
    description: string | null;
    html_url: string;
    open_issues_count: number;
}

interface Label {
    id: number;
    name: string;
    color: string;
    description: string | null;
}

interface Collaborator {
    id: number;
    login: string;
    avatar_url: string;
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
        title: 'Create Issue',
        href: window.location.pathname,
    },
];

const selectedRepo = ref<string>('');
const title = ref<string>('');
const body = ref<string>('');
const bountyAmount = ref<string>('');
const githubLoading = ref(false);
const loading = ref(false);
const availableLabels = ref<Label[]>([]);
const selectedLabels = ref<string[]>([]);
const availableCollaborators = ref<Collaborator[]>([]);
const selectedAssignees = ref<string[]>([]);
const loadingLabels = ref(false);
const loadingCollaborators = ref(false);

// Fetch labels and collaborators when repository changes
watch(selectedRepo, async (newRepo) => {
    if (!newRepo) {
        availableLabels.value = [];
        selectedLabels.value = [];
        availableCollaborators.value = [];
        selectedAssignees.value = [];
        return;
    }
    
    const [owner, repo] = newRepo.split('/');
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    
    // Fetch labels
    loadingLabels.value = true;
    try {
        const labelsResponse = await fetch('/github/issues/fetch-labels', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': token,
            },
            body: JSON.stringify({ owner, repo }),
        });
        
        const labelsData = await labelsResponse.json();
        availableLabels.value = labelsData.labels || [];
    } catch (error) {
        console.error('Failed to fetch labels:', error);
    } finally {
        loadingLabels.value = false;
    }

    // Fetch collaborators
    loadingCollaborators.value = true;
    try {
        const collabResponse = await fetch('/github/issues/fetch-collaborators', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': token,
            },
            body: JSON.stringify({ owner, repo }),
        });
        
        const collabData = await collabResponse.json();
        availableCollaborators.value = collabData.collaborators || [];
    } catch (error) {
        console.error('Failed to fetch collaborators:', error);
    } finally {
        loadingCollaborators.value = false;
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

const toggleLabel = (labelName: string) => {
    const index = selectedLabels.value.indexOf(labelName);
    if (index > -1) {
        selectedLabels.value.splice(index, 1);
    } else {
        selectedLabels.value.push(labelName);
    }
};

const toggleAssignee = (username: string) => {
    const index = selectedAssignees.value.indexOf(username);
    if (index > -1) {
        selectedAssignees.value.splice(index, 1);
    } else {
        selectedAssignees.value.push(username);
    }
};

const createIssue = () => {
    if (!selectedRepo.value || !title.value) {
        return;
    }

    loading.value = true;

    const [owner, repo] = selectedRepo.value.split('/');

    router.post('/github/issues', {
        owner,
        repo,
        title: title.value,
        body: body.value,
        labels: selectedLabels.value,
        assignees: selectedAssignees.value,
        bounty_amount_cents: bountyAmount.value ? parseInt(bountyAmount.value) * 100 : 0,
    }, {
        onFinish: () => {
            loading.value = false;
        },
    });
};
</script>

<template>
    <Head title="Create GitHub Issue" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 overflow-x-auto p-4">
            <div>
                <h1 class="text-3xl font-bold tracking-tight">Create GitHub Issue</h1>
                <p class="text-muted-foreground">
                    Create a new issue directly on GitHub with optional bounty
                </p>
            </div>

            <!-- GitHub Connection Status -->
            <Alert v-if="!hasGithubAccount" variant="default">
                <Github class="h-4 w-4" />
                <AlertDescription class="flex items-center justify-between">
                    <span>Connect your GitHub account to create issues.</span>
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

            <!-- Create Issue Form -->
            <Card v-if="hasGithubAccount">
                <CardHeader>
                    <CardTitle>New Issue</CardTitle>
                    <CardDescription>
                        Fill in the details to create a new issue on GitHub
                    </CardDescription>
                </CardHeader>
                <CardContent class="space-y-6">
                    <!-- Repository Selection -->
                    <div class="space-y-2">
                        <Label for="repository">Repository *</Label>
                        <select
                            id="repository"
                            v-model="selectedRepo"
                            class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <option value="">Select a repository</option>
                            <option
                                v-for="repo in repositories"
                                :key="repo.id"
                                :value="repo.full_name"
                            >
                                {{ repo.full_name }}
                            </option>
                        </select>
                    </div>

                    <!-- Issue Title -->
                    <div class="space-y-2">
                        <Label for="title">Title *</Label>
                        <Input
                            id="title"
                            v-model="title"
                            placeholder="Brief description of the issue"
                            maxlength="255"
                        />
                    </div>

                    <!-- Issue Body -->
                    <div class="space-y-2">
                        <Label for="body">Description</Label>
                        <Textarea
                            id="body"
                            v-model="body"
                            placeholder="Detailed description, steps to reproduce, expected behavior..."
                            rows="8"
                        />
                    </div>

                    <!-- Labels -->
                    <div v-if="selectedRepo" class="space-y-2">
                        <Label>Labels</Label>
                        <div v-if="loadingLabels" class="flex items-center gap-2 text-sm text-muted-foreground">
                            <Spinner class="h-4 w-4" />
                            Loading labels...
                        </div>
                        <div v-else-if="availableLabels.length === 0" class="text-sm text-muted-foreground">
                            No labels available
                        </div>
                        <div v-else class="flex flex-wrap gap-2">
                            <Badge
                                v-for="label in availableLabels"
                                :key="label.id"
                                :class="[
                                    'cursor-pointer transition-all',
                                    selectedLabels.includes(label.name) 
                                        ? 'ring-2 ring-offset-2' 
                                        : 'opacity-60 hover:opacity-100'
                                ]"
                                :style="{ backgroundColor: '#' + label.color }"
                                @click="toggleLabel(label.name)"
                            >
                                {{ label.name }}
                                <X v-if="selectedLabels.includes(label.name)" class="ml-1 h-3 w-3" />
                            </Badge>
                        </div>
                    </div>

                    <!-- Assignees -->
                    <div v-if="selectedRepo" class="space-y-2">
                        <Label>Assignees</Label>
                        <div v-if="loadingCollaborators" class="flex items-center gap-2 text-sm text-muted-foreground">
                            <Spinner class="h-4 w-4" />
                            Loading collaborators...
                        </div>
                        <div v-else-if="availableCollaborators.length === 0" class="text-sm text-muted-foreground">
                            No collaborators available
                        </div>
                        <div v-else class="flex flex-wrap gap-2">
                            <Badge
                                v-for="collab in availableCollaborators"
                                :key="collab.id"
                                variant="outline"
                                :class="[
                                    'cursor-pointer transition-all',
                                    selectedAssignees.includes(collab.login)
                                        ? 'border-primary bg-primary/10'
                                        : 'hover:border-primary/50'
                                ]"
                                @click="toggleAssignee(collab.login)"
                            >
                                <img
                                    :src="collab.avatar_url"
                                    :alt="collab.login"
                                    class="mr-1 h-4 w-4 rounded-full"
                                />
                                {{ collab.login }}
                                <X v-if="selectedAssignees.includes(collab.login)" class="ml-1 h-3 w-3" />
                            </Badge>
                        </div>
                    </div>

                    <!-- Bounty Amount -->
                    <div class="space-y-2">
                        <Label for="bounty">Bounty Amount (Optional)</Label>
                        <div class="flex items-center gap-2">
                            <DollarSign class="h-5 w-5 text-muted-foreground" />
                            <Input
                                id="bounty"
                                v-model="bountyAmount"
                                type="number"
                                step="10"
                                min="0"
                                placeholder="e.g., 100"
                            />
                        </div>
                        <p class="text-sm text-muted-foreground">
                            Add a bounty to incentivize developers. Includes $1.00 service fee.
                        </p>
                    </div>

                    <!-- Submit Button -->
                    <Button
                        @click="createIssue"
                        :disabled="!selectedRepo || !title || loading"
                        class="w-full"
                    >
                        <Spinner v-if="loading" class="mr-2 h-4 w-4" />
                        <Plus v-else class="mr-2 h-4 w-4" />
                        Create Issue on GitHub
                    </Button>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>
