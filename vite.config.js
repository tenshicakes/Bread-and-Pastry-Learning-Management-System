import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/css/portal.css',
                'resources/css/auth/auth.css',
                'resources/js/auth/auth.js',
                'resources/css/student/student.css',
                'resources/js/student/student.js',
                'resources/css/teacher/teacher.css',
                'resources/js/teacher/teacher.js',
                'resources/css/admin/admin.css',
                'resources/js/admin/admin.js',
                'resources/css/superadmin/superadmin.css',
                'resources/js/superadmin/superadmin.js',
            ],
            refresh: true,
        }),
    ],
});
