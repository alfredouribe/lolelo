import { Head } from '@inertiajs/react';

import WidgetEditor from '@/Components/widgets/WidgetEditor';
import { useT } from '@/i18n';
import AppLayout from '@/Layouts/AppLayout';
import type { WidgetFormPageData } from '@/types/generated';

/** Page `Widgets/Create` (004). */
export default function Create(props: WidgetFormPageData) {
    const t = useT();

    return (
        <AppLayout>
            <Head title={t('editor.createTitle')} />
            <WidgetEditor {...props} />
        </AppLayout>
    );
}
