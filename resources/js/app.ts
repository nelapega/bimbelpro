import { createInertiaApp } from '@inertiajs/vue3';
import type { DefineComponent } from 'vue';
import { initializeTheme } from '@/composables/useAppearance';
import AppLayout from '@/layouts/AppLayout.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { initializeFlashToast } from '@/lib/flashToast';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    resolve: (name) => {
        const pages = import.meta.glob<DefineComponent>('./pages/**/*.vue');
        const exactPath = `./pages/${name}.vue`;
        const matchedPath =
            exactPath in pages
                ? exactPath
                : Object.keys(pages).find(
                    (key) => key.toLowerCase() === exactPath.toLowerCase(),
                );

        if (!matchedPath || !pages[matchedPath]) {
            throw new Error(`Page not found: ${name}`);
        }

        return pages[matchedPath]();
    },
    layout: (name) => {
        switch (true) {
            case name === 'Welcome':
            case name.startsWith('Public/'):
            case name.startsWith('public/'):
            case name.startsWith('admin/'):
            case name.startsWith('Admin/'):
            case name.startsWith('tutor/'):
            case name.startsWith('Tutor/'):
                return null;
            case name.startsWith('auth/'):
                return AuthLayout;
            case name.startsWith('settings/'):
                return [AppLayout, SettingsLayout];
            default:
                return null;
        }
    },
    withApp: (app) => {
        app.directive('focus', {
            mounted: (el: HTMLElement, shouldFocus) => {
                if (shouldFocus.value !== false) {
                    el.focus();
                }
            },
        });
    },
    progress: {
        color: '#4B5563',
    },
});

// This will set light / dark mode on page load...
initializeTheme();

// This will listen for flash toast data from the server...
initializeFlashToast();