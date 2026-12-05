import type { SVGAttributes } from 'react';

export default function AppLogoIcon(props: SVGAttributes<SVGElement>) {
    return (
        <svg
            {...props}
            viewBox="0 0 40 40"
            fill="none"
            xmlns="http://www.w3.org/2000/svg"
            aria-hidden="true"
        >
            <circle cx="27" cy="8.5" r="3.8" fill="currentColor" />
            <path
                d="M23.4 14.1 19.1 22.7l-5.7 5.3-4.8.7"
                stroke="currentColor"
                strokeWidth="3.2"
                strokeLinecap="round"
                strokeLinejoin="round"
            />
            <path
                d="m19.1 22.7 6.3 5.2-.7 5.6"
                stroke="currentColor"
                strokeWidth="3.2"
                strokeLinecap="round"
                strokeLinejoin="round"
            />
            <path
                d="m23.4 16 5.8 2.2 4.1-1.2"
                stroke="currentColor"
                strokeWidth="3.2"
                strokeLinecap="round"
                strokeLinejoin="round"
            />
            <path
                d="m22.2 17.3-5.7-4.2-4.6 1.4"
                stroke="currentColor"
                strokeWidth="3.2"
                strokeLinecap="round"
                strokeLinejoin="round"
            />
            <path
                d="M7.5 11.2h6.2M4.8 16.2h5.1"
                stroke="currentColor"
                strokeWidth="2.2"
                strokeLinecap="round"
                opacity=".5"
            />
        </svg>
    );
}
