import { fireEvent, render, screen } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';

import FieldsChecklist from '../FieldsChecklist';

vi.mock('@inertiajs/react', () => import('@/test/inertia'));

describe('FieldsChecklist', () => {
    const all = ['emblem', 'rank', 'lp', 'streak'] as const;

    it('reorders checked fields with the arrow buttons', () => {
        const onChange = vi.fn();
        render(<FieldsChecklist all={[...all]} value={['emblem', 'rank']} onChange={onChange} />);

        fireEvent.click(screen.getByRole('button', { name: 'Subir Rango' }));
        expect(onChange).toHaveBeenCalledWith(['rank', 'emblem']);

        expect((screen.getByRole('button', { name: 'Subir Emblema' }) as HTMLButtonElement).disabled).toBe(true);
    });

    it('toggles fields and keeps at least one', () => {
        const onChange = vi.fn();
        const { rerender } = render(<FieldsChecklist all={[...all]} value={['emblem', 'rank']} onChange={onChange} />);

        fireEvent.click(screen.getByLabelText('Racha'));
        expect(onChange).toHaveBeenLastCalledWith(['emblem', 'rank', 'streak']);

        fireEvent.click(screen.getByLabelText('Rango'));
        expect(onChange).toHaveBeenLastCalledWith(['emblem']);

        rerender(<FieldsChecklist all={[...all]} value={['emblem']} onChange={onChange} />);
        expect((screen.getByLabelText('Emblema') as HTMLInputElement).disabled).toBe(true);
    });
});
