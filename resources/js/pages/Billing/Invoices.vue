<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';

interface Invoice {
  id: string;
  number: string;
  status: string;
  total: number;
  currency: string;
  created: number;
  invoice_pdf: string;
}

interface Props {
  invoices: Invoice[];
}

const props = defineProps<Props>();

const formatCurrency = (amount: number, currency: string) => {
  return new Intl.NumberFormat('en-US', {
    style: 'currency',
    currency: currency.toUpperCase(),
  }).format(amount / 100);
};

const formatDate = (timestamp: number) => {
  return new Date(timestamp * 1000).toLocaleDateString('en-US', {
    year: 'numeric',
    month: 'short',
    day: 'numeric',
  });
};

const getStatusColor = (status: string) => {
  switch (status) {
    case 'paid':
      return 'bg-green-500/10 text-green-500';
    case 'open':
      return 'bg-yellow-500/10 text-yellow-500';
    case 'void':
      return 'bg-gray-500/10 text-gray-500';
    case 'uncollectible':
      return 'bg-red-500/10 text-red-500';
    default:
      return 'bg-blue-500/10 text-blue-500';
  }
};
</script>

<template>
  <AppLayout>
    <Head title="Invoices" />

    <div class="mx-auto max-w-5xl space-y-6 p-6">
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-3xl font-bold">Invoices</h1>
          <p class="text-muted-foreground">View and download your billing history</p>
        </div>

        <Button as="a" href="/billing/portal" variant="outline">
          Manage Billing
        </Button>
      </div>

      <Card>
        <CardHeader>
          <CardTitle>Billing History</CardTitle>
          <CardDescription>All your invoices and payments</CardDescription>
        </CardHeader>
        <CardContent>
          <div v-if="invoices.length === 0" class="py-8 text-center text-muted-foreground">
            No invoices yet
          </div>

          <div v-else class="space-y-4">
            <div
              v-for="invoice in invoices"
              :key="invoice.id"
              class="flex items-center justify-between border-b pb-4 last:border-0"
            >
              <div class="flex items-center gap-4">
                <div>
                  <div class="font-medium">{{ invoice.number }}</div>
                  <div class="text-sm text-muted-foreground">
                    {{ formatDate(invoice.created) }}
                  </div>
                </div>
                <Badge :class="getStatusColor(invoice.status)">
                  {{ invoice.status }}
                </Badge>
              </div>

              <div class="flex items-center gap-4">
                <div class="text-right">
                  <div class="font-semibold">
                    {{ formatCurrency(invoice.total, invoice.currency) }}
                  </div>
                </div>
                <Button
                  as="a"
                  :href="`/billing/invoices/${invoice.id}`"
                  variant="outline"
                  size="sm"
                >
                  Download
                </Button>
              </div>
            </div>
          </div>
        </CardContent>
      </Card>
    </div>
  </AppLayout>
</template>
