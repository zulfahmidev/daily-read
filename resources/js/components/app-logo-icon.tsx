import { SVGAttributes, useId } from 'react';

/** Daily Read mark: a sun rising over an open book. */
export default function AppLogoIcon(props: SVGAttributes<SVGElement>) {
    const id = useId();

    return (
        <svg viewBox="0 0 512 512" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" {...props}>
            <defs>
                <linearGradient id={id} x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0" stopColor="#FDBA74" />
                    <stop offset="0.5" stopColor="#F97316" />
                    <stop offset="1" stopColor="#E11D48" />
                </linearGradient>
            </defs>
            <rect width="512" height="512" rx="116" fill={`url(#${id})`} />
            <g fill="#FFFFFF">
                <circle cx="256" cy="206" r="54" />
                <g stroke="#FFFFFF" strokeWidth="18" strokeLinecap="round" opacity="0.9">
                    <line x1="256" y1="104" x2="256" y2="124" />
                    <line x1="160" y1="150" x2="174" y2="164" />
                    <line x1="352" y1="150" x2="338" y2="164" />
                    <line x1="128" y1="236" x2="148" y2="236" />
                    <line x1="384" y1="236" x2="364" y2="236" />
                </g>
                <path d="M100 296c54-26 110-26 156 8 46-34 102-34 156-8v104c-54-24-110-24-156 8-46-32-102-32-156-8z" />
            </g>
            <path d="M256 304v104" stroke="#F97316" strokeWidth="10" strokeLinecap="round" />
        </svg>
    );
}
