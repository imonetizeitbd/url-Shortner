<?php
declare(strict_types=1);

/*
 * ShortLink by Monir Hasan
 * Sales Manager & Affiliate Specialist at iMonetizeit
 * Updates: https://monirimonetizeit.com/index.php
 * Copyright (c) 2026 Monir Hasan. All rights reserved.
 */

header('Content-Type: text/html; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), geolocation=(), microphone=()');

$directory = str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php')));
$basePath = ($directory === '.' || $directory === '/') ? '' : rtrim($directory, '/');
$frontendConfig = [
    'apiBase' => $basePath . '/api',
    'basePath' => $basePath,
];
?>
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Create short, easy-to-share links with custom aliases and downloadable QR codes.">
    <meta name="author" content="Monir Hasan">
    <meta name="copyright" content="Monir Hasan. All rights reserved.">
    <meta name="theme-color" id="themeColor" content="#f8fafc">
    <title>ShortLink by Monir Hasan — Simple URL Shortener</title>

    <script>
        // Apply the saved theme before rendering to prevent a light-mode flash.
        (function () {
            var dark = false;
            try {
                var saved = localStorage.getItem('shortlink.theme');
                dark = saved === 'dark' || (!saved && window.matchMedia('(prefers-color-scheme: dark)').matches);
            } catch (error) {
                dark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            }
            document.documentElement.classList.toggle('dark', dark);
        }());
    </script>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'ui-sans-serif', 'system-ui', '-apple-system', 'BlinkMacSystemFont', 'Segoe UI', 'sans-serif']
                    }
                }
            }
        };
    </script>
    <script src="https://cdn.jsdelivr.net/npm/qrcode@1.5.1/build/qrcode.min.js" defer></script>
    <style>
        [hidden] { display: none !important; }
        .background-grid {
            background-image: linear-gradient(rgba(100, 116, 139, .07) 1px, transparent 1px),
                linear-gradient(90deg, rgba(100, 116, 139, .07) 1px, transparent 1px);
            background-size: 32px 32px;
            mask-image: linear-gradient(to bottom, black, transparent 80%);
            -webkit-mask-image: linear-gradient(to bottom, black, transparent 80%);
        }
        #qrCode canvas { display: block; width: 176px; height: 176px; }
    </style>
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-900 antialiased transition-colors duration-200 dark:bg-slate-950 dark:text-slate-100">
    <div class="pointer-events-none fixed inset-0 overflow-hidden" aria-hidden="true">
        <div class="background-grid absolute inset-0"></div>
        <div class="absolute -left-32 -top-32 h-96 w-96 rounded-full bg-indigo-300/30 blur-3xl dark:bg-indigo-600/10"></div>
        <div class="absolute -right-40 top-24 h-[28rem] w-[28rem] rounded-full bg-violet-300/20 blur-3xl dark:bg-violet-600/10"></div>
    </div>

    <div class="relative">
        <header class="mx-auto flex max-w-5xl items-center justify-between px-4 py-6 sm:px-6">
            <a href="./" class="group flex items-center gap-2.5 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-4 dark:focus:ring-offset-slate-950" aria-label="ShortLink home">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-600 to-violet-600 text-white shadow-lg shadow-indigo-600/20 transition-transform group-hover:scale-105">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"></path>
                        <path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"></path>
                    </svg>
                </span>
                <span class="flex flex-col leading-none">
                    <span class="text-xl font-bold tracking-tight">Short<span class="text-indigo-600 dark:text-indigo-400">Link</span></span>
                    <span class="mt-1 text-[10px] font-medium tracking-normal text-slate-400 dark:text-slate-500">by Monir Hasan</span>
                </span>
            </a>

            <button id="themeToggle" type="button" class="flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 bg-white/80 text-slate-600 shadow-sm transition hover:border-indigo-300 hover:text-indigo-600 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:border-slate-800 dark:bg-slate-900/80 dark:text-slate-300 dark:hover:border-indigo-700 dark:hover:text-indigo-400 dark:focus:ring-offset-slate-950" aria-label="Switch color theme">
                <svg id="themeMoon" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
                </svg>
                <svg id="themeSun" class="hidden h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="4"></circle>
                    <path d="M12 2v2M12 20v2M4.93 4.93l1.42 1.42M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.42-1.42M17.66 6.34l1.41-1.41"></path>
                </svg>
            </button>
        </header>

        <main class="mx-auto max-w-4xl px-4 pb-16 pt-8 sm:px-6 sm:pt-14">
            <noscript>
                <div class="mb-6 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800 dark:border-amber-900 dark:bg-amber-950/50 dark:text-amber-200">
                    JavaScript is required to create links and view recent-link statistics. Existing short links continue to work.
                </div>
            </noscript>

            <section class="mb-10 text-center">
                <div class="mb-5 inline-flex items-center gap-2 rounded-full border border-indigo-100 bg-indigo-50/80 px-3.5 py-1.5 text-xs font-semibold text-indigo-700 dark:border-indigo-900/70 dark:bg-indigo-950/60 dark:text-indigo-300">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M13 2 3 14h9l-1 8 10-12h-9l1-8z"></path>
                    </svg>
                    Fast, simple, and database-free
                </div>
                <h1 class="mx-auto max-w-3xl text-4xl font-extrabold tracking-tight text-slate-950 dark:text-white sm:text-5xl lg:text-6xl">
                    Make every link
                    <span class="bg-gradient-to-r from-indigo-600 to-violet-500 bg-clip-text text-transparent dark:from-indigo-400 dark:to-violet-400">short and memorable.</span>
                </h1>
                <p class="mx-auto mt-5 max-w-2xl text-base leading-7 text-slate-600 dark:text-slate-400 sm:text-lg">
                    Turn long URLs into clean links in one click. Add a custom alias, track visits, and share a QR code.
                </p>
            </section>

            <section class="rounded-3xl border border-white/80 bg-white/80 p-5 shadow-2xl shadow-slate-200/60 backdrop-blur-xl dark:border-slate-800/80 dark:bg-slate-900/75 dark:shadow-black/20 sm:p-8" aria-labelledby="shortenerHeading">
                <h2 id="shortenerHeading" class="sr-only">Create a short link</h2>
                <form id="shortenForm" novalidate>
                    <label for="longUrl" class="mb-2.5 block text-sm font-semibold text-slate-700 dark:text-slate-200">Paste your long URL</label>
                    <div class="flex flex-col gap-3 sm:flex-row">
                        <div class="relative min-w-0 flex-1">
                            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-slate-400">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"></path>
                                    <path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"></path>
                                </svg>
                            </div>
                            <input id="longUrl" name="url" type="url" inputmode="url" autocomplete="url" maxlength="2048" required placeholder="https://example.com/your-very-long-url" class="block w-full rounded-2xl border border-slate-200 bg-white py-3.5 pl-12 pr-4 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 hover:border-slate-300 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-700 dark:bg-slate-950/70 dark:text-white dark:placeholder:text-slate-500 dark:hover:border-slate-600 dark:focus:border-indigo-500" aria-describedby="urlHelp formError">
                        </div>
                        <button id="submitButton" type="submit" class="inline-flex min-h-[50px] items-center justify-center gap-2 rounded-2xl bg-gradient-to-r from-indigo-600 to-violet-600 px-6 py-3.5 text-sm font-semibold text-white shadow-lg shadow-indigo-600/20 transition hover:-translate-y-0.5 hover:from-indigo-500 hover:to-violet-500 hover:shadow-xl hover:shadow-indigo-600/25 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 disabled:translate-y-0 disabled:cursor-not-allowed disabled:opacity-60 dark:focus:ring-offset-slate-900">
                            <svg id="submitSpinner" class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true" hidden>
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4z"></path>
                            </svg>
                            <span id="submitLabel">Shorten Now</span>
                            <svg id="submitArrow" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M5 12h14M13 6l6 6-6 6"></path>
                            </svg>
                        </button>
                    </div>
                    <p id="urlHelp" class="mt-2.5 text-xs text-slate-500 dark:text-slate-400">Only valid http:// and https:// addresses are accepted.</p>

                    <div class="mt-4">
                        <button id="customToggle" type="button" class="inline-flex items-center gap-1.5 rounded-lg text-sm font-medium text-indigo-600 transition hover:text-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:text-indigo-400 dark:focus:ring-offset-slate-900" aria-expanded="false" aria-controls="customPanel">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                                <path d="M12 5v14M5 12h14"></path>
                            </svg>
                            <span id="customToggleLabel">Add a custom alias</span>
                            <span class="font-normal text-slate-400">(optional)</span>
                        </button>

                        <div id="customPanel" class="mt-4 rounded-2xl border border-slate-200 bg-slate-50/80 p-4 dark:border-slate-800 dark:bg-slate-950/40" hidden>
                            <label for="customAlias" class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-300">Custom alias</label>
                            <div class="flex w-full items-stretch overflow-hidden rounded-xl border border-slate-200 bg-white transition focus-within:border-indigo-500 focus-within:ring-4 focus-within:ring-indigo-500/10 dark:border-slate-700 dark:bg-slate-900">
                                <span id="aliasPrefix" class="flex max-w-[55%] items-center truncate border-r border-slate-200 bg-slate-50 px-3 text-xs text-slate-500 dark:border-slate-700 dark:bg-slate-800/70 dark:text-slate-400 sm:max-w-none sm:text-sm">/</span>
                                <input id="customAlias" name="alias" type="text" minlength="3" maxlength="32" pattern="[a-z0-9_-]{3,32}" autocapitalize="none" autocomplete="off" spellcheck="false" placeholder="my-offer" class="min-w-0 flex-1 border-0 bg-transparent px-3 py-3 text-sm text-slate-900 outline-none placeholder:text-slate-400 dark:text-white dark:placeholder:text-slate-500" aria-describedby="aliasHelp formError">
                            </div>
                            <p id="aliasHelp" class="mt-2 text-xs leading-5 text-slate-500 dark:text-slate-400">Use 3–32 lowercase letters, numbers, hyphens, or underscores. Leave blank for a random 5-character code.</p>
                        </div>
                    </div>

                    <div id="formError" class="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700 dark:border-rose-900/70 dark:bg-rose-950/40 dark:text-rose-300" role="alert" hidden></div>
                </form>

                <section id="resultPanel" class="mt-8 border-t border-slate-200 pt-8 outline-none dark:border-slate-800" tabindex="-1" aria-labelledby="resultHeading" hidden>
                    <div class="flex items-start justify-between gap-4">
                        <div class="flex items-center gap-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-600 dark:bg-emerald-950 dark:text-emerald-400">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="m5 12 4 4L19 6"></path>
                                </svg>
                            </span>
                            <div>
                                <h3 id="resultHeading" class="font-semibold text-slate-900 dark:text-white">Your short link is ready</h3>
                                <p id="resultCreated" class="mt-0.5 text-xs text-slate-500 dark:text-slate-400"></p>
                            </div>
                        </div>
                        <button id="shortenAnother" type="button" class="shrink-0 rounded-lg px-2 py-1 text-xs font-medium text-slate-500 transition hover:bg-slate-100 hover:text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-white">Shorten another</button>
                    </div>

                    <div class="mt-6 grid gap-6 md:grid-cols-[minmax(0,1fr)_auto] md:items-center">
                        <div class="min-w-0">
                            <div class="rounded-2xl border border-indigo-100 bg-indigo-50/60 p-4 dark:border-indigo-900/60 dark:bg-indigo-950/30 sm:p-5">
                                <a id="resultUrl" href="#" target="_blank" rel="noopener noreferrer nofollow" class="block break-all text-xl font-bold leading-8 text-indigo-700 transition hover:text-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:text-indigo-300 sm:text-2xl"></a>
                                <button id="copyResult" type="button" class="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-slate-900 sm:w-auto">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <rect width="14" height="14" x="8" y="8" rx="2" ry="2"></rect>
                                        <path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"></path>
                                    </svg>
                                    <span data-copy-label>Copy short URL</span>
                                </button>
                            </div>
                            <div class="mt-4 min-w-0">
                                <p class="text-xs font-medium uppercase tracking-wide text-slate-400 dark:text-slate-500">Original URL</p>
                                <a id="resultOriginal" href="#" target="_blank" rel="noopener noreferrer nofollow" class="mt-1 block truncate text-sm text-slate-500 transition hover:text-indigo-600 focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:text-slate-400 dark:hover:text-indigo-400"></a>
                            </div>
                        </div>

                        <div class="mx-auto text-center">
                            <div class="rounded-2xl bg-white p-3 shadow-sm ring-1 ring-slate-200 dark:ring-slate-700">
                                <div id="qrCode" class="flex h-[176px] w-[176px] items-center justify-center overflow-hidden"></div>
                                <p id="qrMessage" class="max-w-[176px] px-2 text-xs leading-5 text-slate-500" hidden></p>
                            </div>
                            <a id="qrDownload" href="#" download="shortlink-qr.png" aria-disabled="true" tabindex="-1" class="pointer-events-none mt-3 inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold text-indigo-600 opacity-50 transition hover:bg-indigo-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:text-indigo-400 dark:hover:bg-indigo-950/50">
                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"></path>
                                </svg>
                                Download PNG
                            </a>
                        </div>
                    </div>
                </section>
            </section>

            <section class="mt-8 rounded-3xl border border-white/80 bg-white/75 shadow-xl shadow-slate-200/50 backdrop-blur-xl dark:border-slate-800/80 dark:bg-slate-900/70 dark:shadow-black/10" aria-labelledby="recentHeading">
                <div class="flex flex-col gap-4 border-b border-slate-200/80 p-5 dark:border-slate-800 sm:flex-row sm:items-center sm:justify-between sm:px-7">
                    <div>
                        <div class="flex flex-wrap items-center gap-2.5">
                            <h2 id="recentHeading" class="text-lg font-bold text-slate-900 dark:text-white">Recent links</h2>
                            <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-medium text-slate-500 dark:bg-slate-800 dark:text-slate-400">Only on this device</span>
                        </div>
                        <p id="statsStatus" class="mt-1 text-xs text-slate-500 dark:text-slate-400">Click counts refresh every 30 seconds.</p>
                    </div>
                    <button id="refreshStats" type="button" class="inline-flex self-start items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-600 shadow-sm transition hover:border-indigo-300 hover:text-indigo-600 focus:outline-none focus:ring-2 focus:ring-indigo-500 disabled:cursor-not-allowed disabled:opacity-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:border-indigo-700 dark:hover:text-indigo-400 sm:self-auto">
                        <svg id="refreshIcon" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M20 11a8.1 8.1 0 0 0-15.5-2M4 4v5h5M4 13a8.1 8.1 0 0 0 15.5 2M20 20v-5h-5"></path>
                        </svg>
                        Refresh counts
                    </button>
                </div>

                <div id="recentEmpty" class="px-6 py-12 text-center">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400 dark:bg-slate-800 dark:text-slate-500">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="9"></circle>
                            <path d="M12 7v5l3 2"></path>
                        </svg>
                    </div>
                    <h3 class="mt-4 text-sm font-semibold text-slate-700 dark:text-slate-200">No recent links yet</h3>
                    <p class="mx-auto mt-1.5 max-w-sm text-sm leading-6 text-slate-500 dark:text-slate-400">Links you create will appear here with their latest click counts.</p>
                </div>
                <div id="recentList" class="divide-y divide-slate-100 px-5 dark:divide-slate-800 sm:px-7" hidden></div>
                <div class="border-t border-slate-100 px-5 py-3 text-center text-[11px] leading-5 text-slate-400 dark:border-slate-800 dark:text-slate-500 sm:px-7">
                    Recent links are stored in this browser. Removing an entry does not disable the short link.
                </div>
            </section>
        </main>

        <footer class="mx-auto max-w-5xl px-4 pb-8 sm:px-6">
            <div class="rounded-3xl border border-white/80 bg-white/70 p-5 shadow-lg shadow-slate-200/40 backdrop-blur-xl dark:border-slate-800/80 dark:bg-slate-900/60 dark:shadow-black/10 sm:p-6">
                <div class="flex flex-col items-center justify-between gap-5 text-center md:flex-row md:text-left">
                    <div>
                        <p class="text-sm font-bold text-slate-900 dark:text-white">Monir Hasan</p>
                        <p class="mt-1 text-xs leading-5 text-slate-500 dark:text-slate-400">Sales Manager &amp; Affiliate Specialist at <span class="font-semibold text-indigo-600 dark:text-indigo-400">iMonetizeit</span></p>
                        <p class="mt-2 text-[11px] text-slate-400 dark:text-slate-500">&copy; <?php echo gmdate('Y'); ?> Monir Hasan. All rights reserved.</p>
                    </div>

                    <nav class="flex flex-wrap items-center justify-center gap-1.5" aria-label="Monir Hasan's profiles">
                        <a href="https://gravatar.com/imonetizeitbd" target="_blank" rel="noopener noreferrer" class="rounded-lg px-2.5 py-1.5 text-xs font-medium text-slate-500 transition hover:bg-indigo-50 hover:text-indigo-600 focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:text-slate-400 dark:hover:bg-indigo-950/50 dark:hover:text-indigo-400">Gravatar</a>
                        <a href="https://github.com/imonetizeitbd" target="_blank" rel="noopener noreferrer" class="rounded-lg px-2.5 py-1.5 text-xs font-medium text-slate-500 transition hover:bg-indigo-50 hover:text-indigo-600 focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:text-slate-400 dark:hover:bg-indigo-950/50 dark:hover:text-indigo-400">GitHub</a>
                        <a href="https://www.crunchbase.com/person/monir-hasan-d607" target="_blank" rel="noopener noreferrer" class="rounded-lg px-2.5 py-1.5 text-xs font-medium text-slate-500 transition hover:bg-indigo-50 hover:text-indigo-600 focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:text-slate-400 dark:hover:bg-indigo-950/50 dark:hover:text-indigo-400">Crunchbase</a>
                        <a href="https://www.google.com/search?kgmid=/g/11nr27v1wt" target="_blank" rel="noopener noreferrer" aria-label="Monir Hasan on Google Knowledge Panel" class="rounded-lg px-2.5 py-1.5 text-xs font-medium text-slate-500 transition hover:bg-indigo-50 hover:text-indigo-600 focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:text-slate-400 dark:hover:bg-indigo-950/50 dark:hover:text-indigo-400">Knowledge Panel</a>
                    </nav>
                </div>

                <div class="mt-5 flex flex-col items-center justify-between gap-3 border-t border-slate-200/80 pt-4 text-center dark:border-slate-800 sm:flex-row sm:text-left">
                    <p class="text-[11px] text-slate-400 dark:text-slate-500">No database. No sign-up. Just shorter links.</p>
                    <a href="https://monirimonetizeit.com/index.php" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 rounded-xl bg-indigo-50 px-3.5 py-2 text-xs font-semibold text-indigo-700 transition hover:bg-indigo-100 focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:bg-indigo-950/60 dark:text-indigo-300 dark:hover:bg-indigo-950">
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M20 11a8.1 8.1 0 0 0-15.5-2M4 4v5h5M4 13a8.1 8.1 0 0 0 15.5 2M20 20v-5h-5"></path>
                        </svg>
                        URL Shortener updates
                    </a>
                </div>
            </div>
        </footer>
    </div>

    <div id="toastContainer" class="pointer-events-none fixed left-4 right-4 top-4 z-50 flex flex-col items-end gap-3 sm:left-auto sm:w-96" aria-live="polite" aria-atomic="false"></div>

    <script>
        window.SHORTLINK_CONFIG = <?php echo json_encode(
            $frontendConfig,
            JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR
        ); ?>;
    </script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            'use strict';

            const config = window.SHORTLINK_CONFIG || {};
            const API_BASE = typeof config.apiBase === 'string' ? config.apiBase : '/api';
            const BASE_PATH = typeof config.basePath === 'string' ? config.basePath : '';
            const STORAGE_KEY = 'shortlink.recent.v1';
            const MAX_RECENT_LINKS = 20;
            const copyTimers = new WeakMap();

            const elements = {
                form: document.getElementById('shortenForm'),
                url: document.getElementById('longUrl'),
                alias: document.getElementById('customAlias'),
                submit: document.getElementById('submitButton'),
                submitLabel: document.getElementById('submitLabel'),
                submitSpinner: document.getElementById('submitSpinner'),
                submitArrow: document.getElementById('submitArrow'),
                formError: document.getElementById('formError'),
                customToggle: document.getElementById('customToggle'),
                customToggleLabel: document.getElementById('customToggleLabel'),
                customPanel: document.getElementById('customPanel'),
                result: document.getElementById('resultPanel'),
                resultUrl: document.getElementById('resultUrl'),
                resultOriginal: document.getElementById('resultOriginal'),
                resultCreated: document.getElementById('resultCreated'),
                copyResult: document.getElementById('copyResult'),
                shortenAnother: document.getElementById('shortenAnother'),
                qrCode: document.getElementById('qrCode'),
                qrMessage: document.getElementById('qrMessage'),
                qrDownload: document.getElementById('qrDownload'),
                recentEmpty: document.getElementById('recentEmpty'),
                recentList: document.getElementById('recentList'),
                refreshStats: document.getElementById('refreshStats'),
                refreshIcon: document.getElementById('refreshIcon'),
                statsStatus: document.getElementById('statsStatus'),
                themeToggle: document.getElementById('themeToggle'),
                themeMoon: document.getElementById('themeMoon'),
                themeSun: document.getElementById('themeSun'),
                themeColor: document.getElementById('themeColor'),
                toastContainer: document.getElementById('toastContainer')
            };

            let recentLinks = loadRecentLinks();
            let currentShortUrl = '';
            let statsInFlight = false;
            let qrGeneration = 0;
            let storageWarningShown = false;

            function createElement(tag, className, text) {
                const node = document.createElement(tag);
                if (className) node.className = className;
                if (text !== undefined) node.textContent = text;
                return node;
            }

            function safeHttpUrl(value) {
                if (typeof value !== 'string' || value.length > 2048) return null;
                try {
                    const parsed = new URL(value);
                    return (parsed.protocol === 'http:' || parsed.protocol === 'https:') ? value : null;
                } catch (error) {
                    return null;
                }
            }

            function validCode(value) {
                return typeof value === 'string' && /^[a-z0-9_-]{1,32}$/.test(value);
            }

            function shortUrlFor(code) {
                return window.location.origin + BASE_PATH + '/' + code;
            }

            function formatDate(value) {
                const date = new Date(value);
                if (Number.isNaN(date.getTime())) return 'Recently created';
                return new Intl.DateTimeFormat(undefined, {
                    dateStyle: 'medium',
                    timeStyle: 'short'
                }).format(date);
            }

            function formatClicks(value) {
                const count = Number.isFinite(Number(value)) ? Math.max(0, Number(value)) : 0;
                return new Intl.NumberFormat().format(count) + (count === 1 ? ' click' : ' clicks');
            }

            function showToast(message, type) {
                const toast = createElement('div', 'pointer-events-auto flex w-full items-start gap-3 rounded-2xl border bg-white/95 p-4 shadow-xl backdrop-blur transition-all duration-200 dark:bg-slate-900/95');
                const colors = type === 'error'
                    ? 'border-rose-200 text-rose-800 dark:border-rose-900 dark:text-rose-200'
                    : 'border-emerald-200 text-emerald-800 dark:border-emerald-900 dark:text-emerald-200';
                toast.className += ' ' + colors;
                toast.setAttribute('role', type === 'error' ? 'alert' : 'status');

                const marker = createElement('span', 'mt-1 h-2.5 w-2.5 shrink-0 rounded-full ' + (type === 'error' ? 'bg-rose-500' : 'bg-emerald-500'));
                marker.setAttribute('aria-hidden', 'true');
                const text = createElement('p', 'min-w-0 flex-1 text-sm leading-5', message);
                const close = createElement('button', '-mr-1 -mt-1 rounded-lg px-2 py-1 text-lg leading-none text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:hover:bg-slate-800 dark:hover:text-slate-200', '×');
                close.type = 'button';
                close.setAttribute('aria-label', 'Dismiss notification');

                let removalTimer;
                const remove = function () {
                    window.clearTimeout(removalTimer);
                    toast.classList.add('translate-x-3', 'opacity-0');
                    window.setTimeout(function () { toast.remove(); }, 200);
                };
                close.addEventListener('click', remove);
                removalTimer = window.setTimeout(remove, type === 'error' ? 6500 : 4000);

                toast.append(marker, text, close);
                elements.toastContainer.appendChild(toast);
            }

            // Local history is validated before rendering because localStorage is user-editable.
            function loadRecentLinks() {
                try {
                    const stored = JSON.parse(localStorage.getItem(STORAGE_KEY) || '[]');
                    if (!Array.isArray(stored)) return [];
                    return stored.slice(0, MAX_RECENT_LINKS).map(function (item) {
                        if (!item || !validCode(item.code)) return null;
                        const originalUrl = safeHttpUrl(item.original_url);
                        if (!originalUrl) return null;
                        return {
                            code: item.code,
                            original_url: originalUrl,
                            created_at: typeof item.created_at === 'string' ? item.created_at : '',
                            clicks: Number.isFinite(Number(item.clicks)) ? Math.max(0, Number(item.clicks)) : null
                        };
                    }).filter(Boolean);
                } catch (error) {
                    return [];
                }
            }

            function saveRecentLinks() {
                try {
                    localStorage.setItem(STORAGE_KEY, JSON.stringify(recentLinks));
                } catch (error) {
                    if (!storageWarningShown) {
                        showToast('Browser storage is unavailable. Recent links will last only for this visit.', 'error');
                        storageWarningShown = true;
                    }
                }
            }

            function addRecentLink(link) {
                recentLinks = recentLinks.filter(function (item) { return item.code !== link.code; });
                recentLinks.unshift(link);
                recentLinks = recentLinks.slice(0, MAX_RECENT_LINKS);
                saveRecentLinks();
                renderRecentLinks();
            }

            function renderRecentLinks() {
                elements.recentList.replaceChildren();
                const hasLinks = recentLinks.length > 0;
                elements.recentEmpty.hidden = hasLinks;
                elements.recentList.hidden = !hasLinks;
                elements.refreshStats.disabled = !hasLinks;

                recentLinks.forEach(function (link) {
                    const row = createElement('article', 'flex flex-col gap-4 py-5 sm:flex-row sm:items-center sm:justify-between');
                    const info = createElement('div', 'min-w-0 flex-1');
                    const shortUrl = shortUrlFor(link.code);
                    const shortLink = createElement('a', 'block truncate text-sm font-semibold text-indigo-600 transition hover:text-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:text-indigo-400', shortUrl);
                    shortLink.href = shortUrl;
                    shortLink.target = '_blank';
                    shortLink.rel = 'noopener noreferrer nofollow';
                    shortLink.title = shortUrl;

                    const original = createElement('a', 'mt-1 block truncate text-xs text-slate-500 transition hover:text-indigo-600 focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:text-slate-400 dark:hover:text-indigo-400', link.original_url);
                    original.href = link.original_url;
                    original.target = '_blank';
                    original.rel = 'noopener noreferrer nofollow';
                    original.title = link.original_url;

                    const meta = createElement('div', 'mt-2.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] text-slate-400 dark:text-slate-500');
                    const clicks = createElement('span', 'inline-flex items-center gap-1.5 font-medium text-slate-500 dark:text-slate-400', link.clicks === null ? 'Clicks unavailable' : formatClicks(link.clicks));
                    const clickDot = createElement('span', 'h-1.5 w-1.5 rounded-full bg-emerald-400');
                    clickDot.setAttribute('aria-hidden', 'true');
                    clicks.prepend(clickDot);
                    const created = createElement('span', '', formatDate(link.created_at));
                    meta.append(clicks, created);
                    info.append(shortLink, original, meta);

                    const actions = createElement('div', 'flex shrink-0 items-center gap-2');
                    const copyButton = createElement('button', 'inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600 transition hover:border-indigo-300 hover:text-indigo-600 focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:border-indigo-700 dark:hover:text-indigo-400');
                    copyButton.type = 'button';
                    const copyLabel = createElement('span', '', 'Copy');
                    copyLabel.setAttribute('data-copy-label', '');
                    copyButton.appendChild(copyLabel);
                    copyButton.setAttribute('aria-label', 'Copy ' + shortUrl);
                    copyButton.addEventListener('click', function () { copyWithFeedback(shortUrl, copyButton); });

                    const removeButton = createElement('button', 'rounded-lg px-2.5 py-2 text-xs font-medium text-slate-400 transition hover:bg-rose-50 hover:text-rose-600 focus:outline-none focus:ring-2 focus:ring-rose-500 dark:text-slate-500 dark:hover:bg-rose-950/40 dark:hover:text-rose-400', 'Remove');
                    removeButton.type = 'button';
                    removeButton.setAttribute('aria-label', 'Remove ' + shortUrl + ' from recent links');
                    removeButton.title = 'Remove from this browser';
                    removeButton.addEventListener('click', function () {
                        recentLinks = recentLinks.filter(function (item) { return item.code !== link.code; });
                        saveRecentLinks();
                        renderRecentLinks();
                        elements.statsStatus.textContent = 'Click counts refresh every 30 seconds.';
                        showToast('Removed from recent links. The short link remains active.', 'success');
                    });

                    actions.append(copyButton, removeButton);
                    row.append(info, actions);
                    elements.recentList.appendChild(row);
                });
            }

            async function apiRequest(url, options) {
                let response;
                try {
                    response = await fetch(url, Object.assign({
                        credentials: 'same-origin',
                        headers: { 'Accept': 'application/json' }
                    }, options || {}));
                } catch (error) {
                    throw new Error('Unable to reach the server. Check your connection and try again.');
                }

                let payload;
                try {
                    payload = await response.json();
                } catch (error) {
                    throw new Error('The server returned an unexpected response. Check the setup and try again.');
                }

                if (!response.ok || !payload.success) {
                    const apiError = new Error(payload && payload.error && payload.error.message
                        ? payload.error.message
                        : 'The request could not be completed. Please try again.');
                    if (payload && payload.error) {
                        apiError.code = payload.error.code;
                        apiError.field = payload.error.field;
                    }
                    throw apiError;
                }
                return payload;
            }

            async function refreshStats(manual) {
                if (statsInFlight || recentLinks.length === 0) return;
                statsInFlight = true;
                elements.refreshStats.disabled = true;
                elements.refreshIcon.classList.add('animate-spin');
                elements.statsStatus.textContent = 'Refreshing click counts…';

                try {
                    const codes = recentLinks.map(function (link) { return link.code; }).join(',');
                    const payload = await apiRequest(API_BASE + '/stats?codes=' + encodeURIComponent(codes), {
                        method: 'GET',
                        cache: 'no-store'
                    });
                    const stats = payload.data && payload.data.links ? payload.data.links : {};

                    recentLinks = recentLinks.map(function (link) {
                        const update = stats[link.code];
                        if (!update) return link;
                        return {
                            code: link.code,
                            original_url: safeHttpUrl(update.original_url) || link.original_url,
                            created_at: typeof update.created_at === 'string' && update.created_at ? update.created_at : link.created_at,
                            clicks: Number.isFinite(Number(update.clicks)) ? Math.max(0, Number(update.clicks)) : link.clicks
                        };
                    });
                    saveRecentLinks();
                    renderRecentLinks();
                    elements.statsStatus.textContent = 'Counts updated just now · refreshes every 30 seconds.';
                    if (manual) showToast('Click counts are up to date.', 'success');
                } catch (error) {
                    elements.statsStatus.textContent = 'Could not refresh counts. Try again shortly.';
                    if (manual) showToast(error.message, 'error');
                } finally {
                    statsInFlight = false;
                    elements.refreshIcon.classList.remove('animate-spin');
                    elements.refreshStats.disabled = recentLinks.length === 0;
                }
            }

            function clearFormError() {
                elements.formError.hidden = true;
                elements.formError.textContent = '';
                elements.url.removeAttribute('aria-invalid');
                elements.alias.removeAttribute('aria-invalid');
            }

            function showFieldError(message, field) {
                clearFormError();
                elements.formError.textContent = message;
                elements.formError.hidden = false;
                const input = field === 'alias' ? elements.alias : elements.url;
                input.setAttribute('aria-invalid', 'true');
                input.focus();
            }

            function validateForm() {
                clearFormError();
                const url = elements.url.value.trim();
                const alias = elements.alias.value.trim();

                if (!url) {
                    showFieldError('Please paste a URL to shorten.', 'url');
                    return null;
                }
                if (url.length > 2048 || /[\x00-\x1F\x7F]/.test(url) || !safeHttpUrl(url)) {
                    showFieldError('Enter a valid URL beginning with http:// or https://.', 'url');
                    return null;
                }
                if (alias && !/^[a-z0-9_-]{3,32}$/.test(alias)) {
                    showFieldError('Use 3–32 lowercase letters, numbers, hyphens, or underscores for the custom alias.', 'alias');
                    return null;
                }
                return { url: url, alias: alias };
            }

            function setLoading(loading) {
                elements.submit.disabled = loading;
                elements.submitLabel.textContent = loading ? 'Shortening…' : 'Shorten Now';
                elements.submitSpinner.hidden = !loading;
                elements.submitArrow.hidden = loading;
                elements.form.setAttribute('aria-busy', loading ? 'true' : 'false');
            }

            function toggleCustomAlias(forceOpen) {
                const open = typeof forceOpen === 'boolean' ? forceOpen : elements.customPanel.hidden;
                elements.customPanel.hidden = !open;
                elements.customToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                elements.customToggleLabel.textContent = open ? 'Hide custom alias' : 'Add a custom alias';
                if (open) elements.alias.focus();
            }

            function disableQrDownload(disabled) {
                elements.qrDownload.classList.toggle('pointer-events-none', disabled);
                elements.qrDownload.classList.toggle('opacity-50', disabled);
                elements.qrDownload.setAttribute('aria-disabled', disabled ? 'true' : 'false');
                if (disabled) {
                    elements.qrDownload.removeAttribute('href');
                    elements.qrDownload.setAttribute('tabindex', '-1');
                } else {
                    elements.qrDownload.removeAttribute('tabindex');
                }
            }

            async function generateQrCode(shortUrl, code) {
                const generation = ++qrGeneration;
                elements.qrCode.replaceChildren();
                elements.qrMessage.textContent = 'Generating QR code…';
                elements.qrMessage.hidden = false;
                disableQrDownload(true);

                if (!window.QRCode) {
                    elements.qrMessage.textContent = 'QR code unavailable. Check your connection and try again.';
                    return;
                }

                try {
                    const canvas = document.createElement('canvas');
                    canvas.setAttribute('role', 'img');
                    canvas.setAttribute('aria-label', 'QR code for ' + shortUrl);
                    await window.QRCode.toCanvas(canvas, shortUrl, {
                        width: 176,
                        margin: 2,
                        errorCorrectionLevel: 'M',
                        color: { dark: '#0f172a', light: '#ffffff' }
                    });
                    if (generation !== qrGeneration) return;
                    elements.qrCode.replaceChildren(canvas);
                    elements.qrMessage.hidden = true;

                    const downloadUrl = await window.QRCode.toDataURL(shortUrl, {
                        width: 512,
                        margin: 3,
                        errorCorrectionLevel: 'M',
                        color: { dark: '#0f172a', light: '#ffffff' }
                    });
                    if (generation !== qrGeneration) return;
                    elements.qrDownload.href = downloadUrl;
                    elements.qrDownload.download = 'shortlink-' + code + '.png';
                    disableQrDownload(false);
                } catch (error) {
                    if (generation !== qrGeneration) return;
                    elements.qrMessage.textContent = 'The QR code could not be generated. You can still copy and share your link.';
                    elements.qrMessage.hidden = false;
                }
            }

            function showResult(link) {
                currentShortUrl = shortUrlFor(link.code);
                elements.resultUrl.textContent = currentShortUrl;
                elements.resultUrl.href = currentShortUrl;
                elements.resultOriginal.textContent = link.original_url;
                elements.resultOriginal.href = link.original_url;
                elements.resultOriginal.title = link.original_url;
                elements.resultCreated.textContent = formatDate(link.created_at);
                elements.result.hidden = false;
                generateQrCode(currentShortUrl, link.code);
                elements.result.focus({ preventScroll: true });
                elements.result.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }

            async function copyText(text) {
                if (navigator.clipboard && window.isSecureContext) {
                    await navigator.clipboard.writeText(text);
                    return;
                }

                // Fallback for HTTP installations and older mobile browsers.
                const textarea = document.createElement('textarea');
                textarea.value = text;
                textarea.setAttribute('readonly', '');
                textarea.style.position = 'fixed';
                textarea.style.left = '-9999px';
                textarea.style.opacity = '0';
                document.body.appendChild(textarea);
                textarea.focus();
                textarea.select();
                textarea.setSelectionRange(0, textarea.value.length);
                const copied = document.execCommand('copy');
                textarea.remove();
                if (!copied) throw new Error('Copy failed');
            }

            async function copyWithFeedback(text, button) {
                try {
                    await copyText(text);
                    const label = button.querySelector('[data-copy-label]');
                    if (!button.dataset.copyOriginal) button.dataset.copyOriginal = label.textContent;
                    const originalText = button.dataset.copyOriginal;
                    window.clearTimeout(copyTimers.get(button));
                    label.textContent = 'Copied!';
                    button.classList.add('!border-emerald-500', '!bg-emerald-600', '!text-white');
                    showToast('Short URL copied to your clipboard.', 'success');
                    const timer = window.setTimeout(function () {
                        label.textContent = originalText;
                        button.classList.remove('!border-emerald-500', '!bg-emerald-600', '!text-white');
                    }, 2000);
                    copyTimers.set(button, timer);
                } catch (error) {
                    showToast('Could not copy automatically. Select the short URL and copy it manually.', 'error');
                }
            }

            function updateThemeButton() {
                const dark = document.documentElement.classList.contains('dark');
                elements.themeMoon.classList.toggle('hidden', dark);
                elements.themeSun.classList.toggle('hidden', !dark);
                elements.themeToggle.setAttribute('aria-label', dark ? 'Switch to light mode' : 'Switch to dark mode');
                elements.themeColor.content = dark ? '#0f172a' : '#f8fafc';
            }

            elements.themeToggle.addEventListener('click', function () {
                const dark = !document.documentElement.classList.contains('dark');
                document.documentElement.classList.toggle('dark', dark);
                try { localStorage.setItem('shortlink.theme', dark ? 'dark' : 'light'); } catch (error) { /* Theme still works for this page. */ }
                updateThemeButton();
            });

            window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', function (event) {
                let hasSavedTheme = false;
                try { hasSavedTheme = localStorage.getItem('shortlink.theme') !== null; } catch (error) { /* Use the system setting. */ }
                if (!hasSavedTheme) {
                    document.documentElement.classList.toggle('dark', event.matches);
                    updateThemeButton();
                }
            });

            elements.customToggle.addEventListener('click', function () { toggleCustomAlias(); });
            elements.url.addEventListener('input', clearFormError);
            elements.alias.addEventListener('input', clearFormError);
            elements.copyResult.addEventListener('click', function () {
                if (currentShortUrl) copyWithFeedback(currentShortUrl, elements.copyResult);
            });
            elements.refreshStats.addEventListener('click', function () { refreshStats(true); });

            elements.shortenAnother.addEventListener('click', function () {
                elements.form.reset();
                clearFormError();
                elements.result.hidden = true;
                currentShortUrl = '';
                qrGeneration++;
                toggleCustomAlias(false);
                elements.url.focus();
            });

            elements.form.addEventListener('submit', async function (event) {
                event.preventDefault();
                const input = validateForm();
                if (!input) {
                    showToast(elements.formError.textContent, 'error');
                    return;
                }

                setLoading(true);
                try {
                    const payload = await apiRequest(API_BASE + '/shorten', {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify(input)
                    });
                    const link = payload.data || {};
                    const originalUrl = safeHttpUrl(link.original_url);
                    if (!validCode(link.code) || !originalUrl) {
                        throw new Error('The server returned invalid link data. Please try again.');
                    }

                    const recentLink = {
                        code: link.code,
                        original_url: originalUrl,
                        created_at: typeof link.created_at === 'string' ? link.created_at : new Date().toISOString(),
                        clicks: 0
                    };
                    addRecentLink(recentLink);
                    showResult(recentLink);
                    elements.form.reset();
                    clearFormError();
                    toggleCustomAlias(false);
                    showToast('Your short link has been created.', 'success');
                } catch (error) {
                    if (error.field === 'url' || error.field === 'alias') {
                        showFieldError(error.message, error.field);
                    }
                    showToast(error.message || 'Unable to connect to the server. Please try again.', 'error');
                } finally {
                    setLoading(false);
                }
            });

            document.getElementById('aliasPrefix').textContent = window.location.host + BASE_PATH + '/';
            updateThemeButton();
            renderRecentLinks();
            refreshStats(false);

            window.setInterval(function () {
                if (document.visibilityState === 'visible') refreshStats(false);
            }, 30000);
            document.addEventListener('visibilitychange', function () {
                if (document.visibilityState === 'visible') refreshStats(false);
            });
        });
    </script>
</body>
</html>
