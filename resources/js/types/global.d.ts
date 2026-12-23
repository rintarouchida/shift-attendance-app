import type { Auth } from '@/types/auth';

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            /** 公開デモの環境か */
            demo: boolean;
            auth: Auth;
            sidebarOpen: boolean;
            flash: string | null;
            [key: string]: unknown;
        };
    }
}
