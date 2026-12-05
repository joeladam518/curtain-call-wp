import '@testing-library/jest-dom';

if (typeof window !== 'undefined') {
    if (!window.matchMedia) {
        Object.defineProperty(window, 'matchMedia', {
            writable: true,
            value: jest.fn().mockImplementation((query: string) => ({
                matches: false,
                media: query,
                onchange: null,
                addListener: jest.fn(),
                removeListener: jest.fn(),
                addEventListener: jest.fn(),
                removeEventListener: jest.fn(),
                dispatchEvent: jest.fn(),
            })),
        });
    }

    if (typeof window.ResizeObserver === 'undefined') {
        class ResizeObserverMock {
            observe(): void {
                // no-op
            }

            unobserve(): void {
                // no-op
            }

            disconnect(): void {
                // no-op
            }
        }

        Object.defineProperty(window, 'ResizeObserver', {
            writable: true,
            value: ResizeObserverMock,
        });
    }

    if (typeof Element !== 'undefined' && !Element.prototype.scrollIntoView) {
        Element.prototype.scrollIntoView = jest.fn();
    }
}
