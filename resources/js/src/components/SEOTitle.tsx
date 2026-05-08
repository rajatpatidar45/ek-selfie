import { useEffect } from 'react';

export interface SEOTitleProps {
    title: string;
}
const SEOTitle = ({ title }: SEOTitleProps) => {
    useEffect(() => {
        const fullTitle = `Selfie-App | ${title}`;
        document.title = fullTitle;

        let ogTitleMeta = document.querySelector('meta[property="og:title"]');
        if (!ogTitleMeta) {
            ogTitleMeta = document.createElement('meta');
            ogTitleMeta.setAttribute('property', 'og:title');
            document.head.appendChild(ogTitleMeta);
        }
        ogTitleMeta.setAttribute('content', fullTitle);
    }, [title]);

    return null;
};

export default SEOTitle;
