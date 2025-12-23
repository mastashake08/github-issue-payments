<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { ref } from 'vue';

interface Transaction {
  id: string;
  type: string;
  amount: number;
  created: number;
  description: string;
}

interface Props {
  balance: number;
  transactions: Transaction[];
}

const props = defineProps<Props>();

const addAmount = ref(5000); // Default $50
const loading = ref(false);

const formatCurrency = (cents: number) => {
  return new Intl.NumberFormat('en-US', {
    style: 'currency',
    currency: 'USD',
  }).format(cents / 100);
};

const handleAddFunds = async () => {
  if (addAmount.value < 500) {
    alert('Minimum amount is $5.00');
    return;
  }

  loading.value = true;

  try {
    const response = await fetch('/balance/add', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content || '',
      },
      body: JSON.stringify({ amount: addAmount.value }),
    });

    const data = await response.json();
    
    if (data.url) {
      window.location.href = data.url;
    }
  } catch (error) {
    console.error('Error:', error);
    alert('Failed to initiate checkout');
    loading.value = false;
  }
};

const formatDate = (timestamp: number) => {
  return new Date(timestamp * 1000).toLocaleDateString('en-US', {
    year: 'numeric',
    month: 'short',
    day: 'numeric',
  });
};
</script>

<template>
  <AppLayout>
    <Head title="Balance" />

    <div class="mx-auto max-w-5xl space-y-6 p-6">
      <div>
        <h1 class="text-3xl font-bold">Account Balance</h1>
        <p class="text-muted-foreground">Manage your funds for creating bounties</p>
      </div>

      <div class="grid gap-6 md:grid-cols-2">
        <!-- Current Balance -->
        <Card>
          <CardHeader>
            <CardTitle>Current Balance</CardTitle>
            <CardDescription>Available funds for bounties</CardDescription>
          </CardHeader>
          <CardContent>
            <div class="text-4xl font-bold text-green-500">
              {{ formatCurrency(balance) }}
            </div>
            <p class="mt-2 text-sm text-muted-foreground">
              Includes $1.00 service fee per bounty
            </p>
          </CardContent>
        </Card>

        <!-- Add Funds -->
        <Card>
          <CardHeader>
            <CardTitle>Add Funds</CardTitle>
            <CardDescription>Minimum $5.00 required</CardDescription>
          </CardHeader>
          <CardContent class="space-y-4">
            <div class="space-y-2">
              <Label for="amount">Amount (USD)</Label>
              <Input
                id="amount"
                v-model.number="addAmount"
                type="number"
                min="500"
                step="100"
                placeholder="5000"
              />
              <p class="text-sm text-muted-foreground">
                Enter amount in cents (e.g., 5000 = $50.00)
              </p>
            </div>

            <Button
              @click="handleAddFunds"
              :disabled="loading || addAmount < 500"
              class="w-full"
            >
              <span v-if="loading">Processing...</span>
              <span v-else>Add {{ formatCurrency(addAmount) }}</span>
            </Button>
          </CardContent>
        </Card>
      </div>

      <!-- Recent Transactions -->
      <Card>
        <CardHeader>
          <CardTitle>Recent Transactions</CardTitle>
          <CardDescription>Your balance activity</CardDescription>
        </CardHeader>
        <CardContent>
          <div v-if="transactions.length === 0" class="py-8 text-center text-muted-foreground">
            No transactions yet
          </div>

          <div v-else class="space-y-4">
            <div
              v-for="transaction in transactions"
              :key="transaction.id"
              class="flex items-center justify-between border-b pb-4 last:border-0"
            >
              <div>
                <div class="font-medium">{{ transaction.description }}</div>
                <div class="text-sm text-muted-foreground">
                  {{ formatDate(transaction.created) }}
                </div>
              </div>
              <div
                :class="[
                  'font-semibold',
                  transaction.amount > 0 ? 'text-green-500' : 'text-red-500',
                ]"
              >
                {{ transaction.amount > 0 ? '+' : '' }}{{ formatCurrency(transaction.amount) }}
              </div>
            </div>
          </div>
        </CardContent>
      </Card>
    </div>
  </AppLayout>
</template>
