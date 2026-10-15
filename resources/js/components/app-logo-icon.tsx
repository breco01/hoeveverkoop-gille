
import type { SVGAttributes } from 'react';

export default function AppLogoIcon(props: SVGAttributes<SVGElement>) {
    return (
        <svg
            {...props}
            viewBox="0 0 40 40"
            xmlns="http://www.w3.org/2000/svg"
            fill="none"
        >
            <path
                d="M20 5C12 5 7 12 7 20C7 29 12 35 21 35C29 35 34 29 33 20C32 11 27 5 20 5Z"
                fill="currentColor"
            />

            <g fill="none" stroke="black" strokeWidth="1.8" strokeLinecap="round">
                <path d="M14 14L15 15" />
                <path d="M24 12L25 13" />
                <path d="M19 23L20 24" />
                <path d="M27 27L28 28" />
                <path d="M12 27L13 28" />
            </g>
        </svg>
    );
}
