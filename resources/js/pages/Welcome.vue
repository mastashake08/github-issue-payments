<script setup lang="ts">
import { dashboard, login, register } from '@/routes';
import { Head, Link } from '@inertiajs/vue3';
import { Github, DollarSign, Zap, Shield, Code2, TrendingUp } from 'lucide-vue-next';

withDefaults(
    defineProps<{
        canRegister: boolean;
    }>(),
    {
        canRegister: true,
    },
);
</script>

<template>
    <Head title="Welcome to GitHub Issue Payments" />
    
    <div class="relative min-h-screen bg-black text-white overflow-hidden">
        <!-- Animated grid background -->
        <div class="absolute inset-0 bg-[linear-gradient(to_right,#0a0a0a_1px,transparent_1px),linear-gradient(to_bottom,#0a0a0a_1px,transparent_1px)] bg-[size:4rem_4rem] [mask-image:radial-gradient(ellipse_80%_50%_at_50%_0%,#000_70%,transparent_110%)]" />
        
        <!-- Green glow effects -->
        <div class="absolute top-0 left-1/4 w-96 h-96 bg-green-500/20 rounded-full blur-[128px]" />
        <div class="absolute bottom-0 right-1/4 w-96 h-96 bg-emerald-500/20 rounded-full blur-[128px]" />
        
        <!-- Content -->
        <div class="relative z-10">
            <!-- Navigation -->
            <nav class="container mx-auto px-6 py-8">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-gradient-to-br from-green-500 to-emerald-600">
                            <Github class="h-6 w-6" />
                        </div>
                        <span class="text-xl font-bold bg-gradient-to-r from-green-400 to-emerald-500 bg-clip-text text-transparent">
                            Issue Payments
                        </span>
                    </div>
                    
                    <div class="flex items-center gap-4">
                        <Link
                            v-if="$page.props.auth.user"
                            :href="dashboard()"
                            class="relative group px-6 py-2.5 rounded-lg bg-white/5 backdrop-blur-sm border border-white/10 hover:bg-white/10 hover:border-green-500/50 transition-all duration-300"
                        >
                            <span class="relative z-10">Dashboard</span>
                        </Link>
                        <template v-else>
                            <Link
                                :href="login()"
                                class="px-6 py-2.5 rounded-lg bg-white/5 backdrop-blur-sm border border-white/10 hover:bg-white/10 hover:border-green-500/50 transition-all duration-300"
                            >
                                Log in
                            </Link>
                            <Link
                                v-if="canRegister"
                                :href="register()"
                                class="px-6 py-2.5 rounded-lg bg-gradient-to-r from-green-500 to-emerald-600 hover:from-green-600 hover:to-emerald-700 font-medium transition-all duration-300 shadow-lg shadow-green-500/25"
                            >
                                Get Started
                            </Link>
                        </template>
                    </div>
                </div>
            </nav>

            <!-- Hero Section -->
            <div class="container mx-auto px-6 pt-20 pb-32">
                <div class="max-w-5xl mx-auto text-center">
                    <div class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-green-500/10 border border-green-500/20 backdrop-blur-sm mb-8">
                        <Zap class="h-4 w-4 text-green-400" />
                        <span class="text-sm text-green-400 font-medium">Powered by Stripe Global Payouts</span>
                    </div>
                    
                    <h1 class="text-6xl md:text-7xl lg:text-8xl font-bold mb-6 leading-tight">
                        <span class="block">Turn GitHub Issues</span>
                        <span class="block bg-gradient-to-r from-green-400 via-emerald-500 to-green-600 bg-clip-text text-transparent">
                            Into Bounties
                        </span>
                    </h1>
                    
                    <p class="text-xl text-gray-400 mb-12 max-w-2xl mx-auto leading-relaxed">
                        Connect your repositories, place bounties on issues, and pay developers worldwide
                        for solving your problems. Fast, secure, and transparent.
                    </p>
                    
                    <div class="flex flex-col sm:flex-row items-center justify-center gap-4 mb-16">
                        <Link
                            :href="register()"
                            class="group relative px-8 py-4 rounded-lg bg-gradient-to-r from-green-500 to-emerald-600 hover:from-green-600 hover:to-emerald-700 font-semibold text-lg transition-all duration-300 shadow-2xl shadow-green-500/50 hover:shadow-green-500/75 hover:scale-105"
                        >
                            <span class="flex items-center gap-2">
                                <Github class="h-5 w-5" />
                                Start with GitHub
                            </span>
                        </Link>
                        <a
                            href="#features"
                            class="px-8 py-4 rounded-lg bg-white/5 backdrop-blur-sm border border-white/10 hover:bg-white/10 hover:border-green-500/50 font-semibold text-lg transition-all duration-300"
                        >
                            Learn More
                        </a>
                    </div>
                    
                    <!-- Stats -->
                    <div class="grid grid-cols-3 gap-8 max-w-3xl mx-auto">
                        <div class="relative group">
                            <div class="absolute inset-0 bg-gradient-to-r from-green-500/20 to-emerald-500/20 rounded-2xl blur-xl group-hover:blur-2xl transition-all duration-300" />
                            <div class="relative p-6 rounded-2xl bg-black/40 backdrop-blur-xl border border-white/10">
                                <div class="text-3xl font-bold text-green-400 mb-2">$0</div>
                                <div class="text-sm text-gray-400">Total Bounties</div>
                            </div>
                        </div>
                        <div class="relative group">
                            <div class="absolute inset-0 bg-gradient-to-r from-green-500/20 to-emerald-500/20 rounded-2xl blur-xl group-hover:blur-2xl transition-all duration-300" />
                            <div class="relative p-6 rounded-2xl bg-black/40 backdrop-blur-xl border border-white/10">
                                <div class="text-3xl font-bold text-green-400 mb-2">0</div>
                                <div class="text-sm text-gray-400">Issues Solved</div>
                            </div>
                        </div>
                        <div class="relative group">
                            <div class="absolute inset-0 bg-gradient-to-r from-green-500/20 to-emerald-500/20 rounded-2xl blur-xl group-hover:blur-2xl transition-all duration-300" />
                            <div class="relative p-6 rounded-2xl bg-black/40 backdrop-blur-xl border border-white/10">
                                <div class="text-3xl font-bold text-green-400 mb-2">0</div>
                                <div class="text-sm text-gray-400">Developers Paid</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Features Section -->
            <div id="features" class="container mx-auto px-6 py-20">
                <div class="max-w-6xl mx-auto">
                    <div class="text-center mb-16">
                        <h2 class="text-4xl md:text-5xl font-bold mb-4">
                            How It <span class="bg-gradient-to-r from-green-400 to-emerald-500 bg-clip-text text-transparent">Works</span>
                        </h2>
                        <p class="text-xl text-gray-400">Simple, secure, and designed for developers</p>
                    </div>
                    
                    <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-6">
                        <!-- Feature 1 -->
                        <div class="group relative">
                            <div class="absolute inset-0 bg-gradient-to-br from-green-500/10 to-emerald-500/10 rounded-2xl blur-xl group-hover:blur-2xl transition-all duration-300" />
                            <div class="relative h-full p-8 rounded-2xl bg-black/40 backdrop-blur-xl border border-white/10 hover:border-green-500/50 transition-all duration-300">
                                <div class="flex h-14 w-14 items-center justify-center rounded-xl bg-gradient-to-br from-green-500/20 to-emerald-600/20 border border-green-500/30 mb-6">
                                    <Github class="h-7 w-7 text-green-400" />
                                </div>
                                <h3 class="text-xl font-bold mb-3">Connect GitHub</h3>
                                <p class="text-gray-400 leading-relaxed">
                                    Sign in with GitHub OAuth and sync your repositories instantly. We handle all the API integration.
                                </p>
                            </div>
                        </div>

                        <!-- Feature 2 -->
                        <div class="group relative">
                            <div class="absolute inset-0 bg-gradient-to-br from-green-500/10 to-emerald-500/10 rounded-2xl blur-xl group-hover:blur-2xl transition-all duration-300" />
                            <div class="relative h-full p-8 rounded-2xl bg-black/40 backdrop-blur-xl border border-white/10 hover:border-green-500/50 transition-all duration-300">
                                <div class="flex h-14 w-14 items-center justify-center rounded-xl bg-gradient-to-br from-green-500/20 to-emerald-600/20 border border-green-500/30 mb-6">
                                    <DollarSign class="h-7 w-7 text-green-400" />
                                </div>
                                <h3 class="text-xl font-bold mb-3">Set Bounties</h3>
                                <p class="text-gray-400 leading-relaxed">
                                    Choose any issue and attach a bounty amount. Your funds are held securely until the work is complete.
                                </p>
                            </div>
                        </div>

                        <!-- Feature 3 -->
                        <div class="group relative">
                            <div class="absolute inset-0 bg-gradient-to-br from-green-500/10 to-emerald-500/10 rounded-2xl blur-xl group-hover:blur-2xl transition-all duration-300" />
                            <div class="relative h-full p-8 rounded-2xl bg-black/40 backdrop-blur-xl border border-white/10 hover:border-green-500/50 transition-all duration-300">
                                <div class="flex h-14 w-14 items-center justify-center rounded-xl bg-gradient-to-br from-green-500/20 to-emerald-600/20 border border-green-500/30 mb-6">
                                    <Code2 class="h-7 w-7 text-green-400" />
                                </div>
                                <h3 class="text-xl font-bold mb-3">Developers Solve</h3>
                                <p class="text-gray-400 leading-relaxed">
                                    Developers find issues with bounties, submit pull requests, and get their solutions reviewed.
                                </p>
                            </div>
                        </div>

                        <!-- Feature 4 -->
                        <div class="group relative">
                            <div class="absolute inset-0 bg-gradient-to-br from-green-500/10 to-emerald-500/10 rounded-2xl blur-xl group-hover:blur-2xl transition-all duration-300" />
                            <div class="relative h-full p-8 rounded-2xl bg-black/40 backdrop-blur-xl border border-white/10 hover:border-green-500/50 transition-all duration-300">
                                <div class="flex h-14 w-14 items-center justify-center rounded-xl bg-gradient-to-br from-green-500/20 to-emerald-600/20 border border-green-500/30 mb-6">
                                    <Shield class="h-7 w-7 text-green-400" />
                                </div>
                                <h3 class="text-xl font-bold mb-3">Secure Payments</h3>
                                <p class="text-gray-400 leading-relaxed">
                                    Powered by Stripe with global payout support. Pay developers anywhere in the world, instantly.
                                </p>
                            </div>
                        </div>

                        <!-- Feature 5 -->
                        <div class="group relative">
                            <div class="absolute inset-0 bg-gradient-to-br from-green-500/10 to-emerald-500/10 rounded-2xl blur-xl group-hover:blur-2xl transition-all duration-300" />
                            <div class="relative h-full p-8 rounded-2xl bg-black/40 backdrop-blur-xl border border-white/10 hover:border-green-500/50 transition-all duration-300">
                                <div class="flex h-14 w-14 items-center justify-center rounded-xl bg-gradient-to-br from-green-500/20 to-emerald-600/20 border border-green-500/30 mb-6">
                                    <TrendingUp class="h-7 w-7 text-green-400" />
                                </div>
                                <h3 class="text-xl font-bold mb-3">SEO Optimized</h3>
                                <p class="text-gray-400 leading-relaxed">
                                    Schema.org metadata ensures your bounties appear in search engines for maximum visibility.
                                </p>
                            </div>
                        </div>

                        <!-- Feature 6 -->
                        <div class="group relative">
                            <div class="absolute inset-0 bg-gradient-to-br from-green-500/10 to-emerald-500/10 rounded-2xl blur-xl group-hover:blur-2xl transition-all duration-300" />
                            <div class="relative h-full p-8 rounded-2xl bg-black/40 backdrop-blur-xl border border-white/10 hover:border-green-500/50 transition-all duration-300">
                                <div class="flex h-14 w-14 items-center justify-center rounded-xl bg-gradient-to-br from-green-500/20 to-emerald-600/20 border border-green-500/30 mb-6">
                                    <Zap class="h-7 w-7 text-green-400" />
                                </div>
                                <h3 class="text-xl font-bold mb-3">Real-time Sync</h3>
                                <p class="text-gray-400 leading-relaxed">
                                    Webhooks keep your issues synchronized with GitHub automatically. No manual updates needed.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- CTA Section -->
            <div class="container mx-auto px-6 py-20">
                <div class="max-w-4xl mx-auto relative">
                    <div class="absolute inset-0 bg-gradient-to-r from-green-500/20 via-emerald-500/20 to-green-500/20 rounded-3xl blur-3xl" />
                    <div class="relative p-12 md:p-16 rounded-3xl bg-black/60 backdrop-blur-xl border border-green-500/30 text-center">
                        <h2 class="text-4xl md:text-5xl font-bold mb-6">
                            Ready to <span class="bg-gradient-to-r from-green-400 to-emerald-500 bg-clip-text text-transparent">Get Started?</span>
                        </h2>
                        <p class="text-xl text-gray-400 mb-8 max-w-2xl mx-auto">
                            Join the future of open source collaboration. Connect your GitHub account and start placing bounties in minutes.
                        </p>
                        <div class="flex flex-col sm:flex-row items-center justify-center gap-4">
                            <Link
                                :href="register()"
                                class="group relative px-8 py-4 rounded-lg bg-gradient-to-r from-green-500 to-emerald-600 hover:from-green-600 hover:to-emerald-700 font-semibold text-lg transition-all duration-300 shadow-2xl shadow-green-500/50 hover:shadow-green-500/75 hover:scale-105"
                            >
                                <span class="flex items-center gap-2">
                                    <Github class="h-5 w-5" />
                                    Sign up with GitHub
                                </span>
                            </Link>
                            <Link
                                :href="login()"
                                class="px-8 py-4 rounded-lg bg-white/5 backdrop-blur-sm border border-white/10 hover:bg-white/10 hover:border-green-500/50 font-semibold text-lg transition-all duration-300"
                            >
                                Already have an account?
                            </Link>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <footer class="container mx-auto px-6 py-12 border-t border-white/10">
                <div class="flex flex-col md:flex-row items-center justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-gradient-to-br from-green-500 to-emerald-600">
                            <Github class="h-5 w-5" />
                        </div>
                        <span class="font-semibold text-gray-400">GitHub Issue Payments</span>
                    </div>
                    <p class="text-sm text-gray-500">
                        © 2025 Built with Laravel + Vue + Inertia
                    </p>
                </div>
            </footer>
        </div>
    </div>
</template>
