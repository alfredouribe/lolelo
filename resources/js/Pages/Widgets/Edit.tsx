import { Head } from '@inertiajs/react';

import WidgetEditor from '@/Components/widgets/WidgetEditor';
import { useT } from '@/i18n';
import AppLayout from '@/Layouts/AppLayout';
import type { WidgetFormPageData } from '@/types/generated';

/** Page `Widgets/Edit` (004). */
export default function Edit(props: WidgetFormPageData) {
    const t = useT();

    return (
        <AppLayout>
            <Head title={t('editor.editTitle')} />
            <WidgetEditor {...props} />
        </AppLayout>
    );
}
