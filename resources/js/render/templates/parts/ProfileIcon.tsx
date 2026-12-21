type Props = { url: string | null; size: number };

/** Round profile icon; neutral circle while there is none. */
export function ProfileIcon({ url, size }: Props) {
    const box = {
        width: `${size}em`,
        height: `${size}em`,
        borderRadius: '50%',
        flex: 'none',
        display: 'block',
        border: '0.1em solid var(--w-accent)',
        boxSizing: 'border-box',
    } as const;

    return url ? (
        <img src={url} alt="" style={{ ...box, objectFit: 'cover' }} />
    ) : (
        <span aria-hidden="true" style={{ ...box, background: 'rgba(127,127,127,.35)' }} />
    );
}
