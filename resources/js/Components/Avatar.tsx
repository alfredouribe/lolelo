type Props = { name: string; url: string | null; size?: number };

/** Google avatar, or the user's initials when Google gave none (001 edge case). */
export default function Avatar({ name, url, size = 32 }: Props) {
    const initials =
        name
            .trim()
            .split(/\s+/)
            .slice(0, 2)
            .map((part) => part.charAt(0).toUpperCase())
            .join('') || '?';

    if (url) {
        return (
            <img
                src={url}
                alt=""
                width={size}
                height={size}
                referrerPolicy="no-referrer"
                className="rounded-full object-cover"
                style={{ width: size, height: size }}
            />
        );
    }

    return (
        <span
            aria-hidden="true"
            className="inline-flex items-center justify-center rounded-full bg-amber-600 text-xs font-semibold text-white"
            style={{ width: size, height: size }}
        >
            {initials}
        </span>
    );
}
