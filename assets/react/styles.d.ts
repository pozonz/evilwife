declare module '*.less' {}
declare module '*.css' {}
declare module '../../../library/redactor/redactor.js';
declare module '../../../library/redactor/redactor.css';

interface RedactorStatic {
    (element: HTMLElement, options?: object): unknown;
    (element: HTMLElement, method: 'destroy'): void;
}

interface Window {
    Redactor: RedactorStatic;
}
