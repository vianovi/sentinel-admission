import { useState, useCallback } from "react";

/**
 * Browser-scoped store for dashboard filters. It survives Inertia navigation,
 * refreshes, and switching tabs, but is never sent to the server automatically.
 */
const memoryStore = new Map<string, unknown>();

function readStored<T>(key: string, defaultValue: T | (() => T)): T {
    if (memoryStore.has(key)) return memoryStore.get(key) as T;
    try {
        if (typeof window === "undefined") {
            return typeof defaultValue === "function" ? (defaultValue as () => T)() : defaultValue;
        }
        const stored = window.localStorage.getItem(`sentinel:filter:${key}`);
        if (stored !== null) {
            const value = JSON.parse(stored) as T;
            memoryStore.set(key, value);
            return value;
        }
    } catch {
        // Storage can be unavailable in private/restricted browser contexts.
    }
    return typeof defaultValue === "function" ? (defaultValue as () => T)() : defaultValue;
}

function writeStored<T>(key: string, value: T): void {
    memoryStore.set(key, value);
    try {
        if (typeof window === "undefined") return;
        window.localStorage.setItem(`sentinel:filter:${key}`, JSON.stringify(value));
    } catch {
        // In-memory state still preserves the setting during SPA navigation.
    }
}

export function useSessionState<T>(
    key: string,
    defaultValue: T | (() => T)
): [T, (value: T | ((prev: T) => T)) => void, () => void] {
    const [state, setState] = useState<T>(() => {
        return readStored(key, defaultValue);
    });

    const setSessionState = useCallback(
        (value: T | ((prev: T) => T)) => {
            setState((prev) => {
                const next = typeof value === "function" ? (value as (prev: T) => T)(prev) : value;
                writeStored(key, next);
                return next;
            });
        },
        [key]
    );

    const resetSessionState = useCallback(() => {
        const def = typeof defaultValue === "function" ? (defaultValue as () => T)() : defaultValue;
        writeStored(key, def);
        setState(def);
    }, [key, defaultValue]);

    return [state, setSessionState, resetSessionState];
}

/** Clear all in-memory filter states (useful on explicit logout or full reset) */
export function clearSessionStates(): void {
    memoryStore.clear();
    try {
        if (typeof window === "undefined") return;
        Object.keys(window.localStorage)
            .filter((key) => key.startsWith("sentinel:filter:"))
            .forEach((key) => window.localStorage.removeItem(key));
    } catch {
        // Ignore unavailable storage.
    }
}
